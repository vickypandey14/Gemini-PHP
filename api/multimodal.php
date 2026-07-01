<?php

declare(strict_types=1);

// Allow CORS requests
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Gemini-Key');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../vendor/autoload.php';

use GeminiAPI\Client;
use GeminiAPI\Resources\Parts\TextPart;
use GeminiAPI\Resources\Parts\ImagePart;
use GeminiAPI\Enums\MimeType;
use GeminiAPI\Enums\TaskType;

// Helpers to get API Key and parameters
function getApiKey(): string {
    $apiKey = getenv('GEMINI_API_KEY') ?: '';
    if (empty($apiKey)) {
        if (isset($_SERVER['HTTP_X_GEMINI_KEY'])) {
            $apiKey = $_SERVER['HTTP_X_GEMINI_KEY'];
        } elseif (isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $apiKey = str_replace('Bearer ', '', $_SERVER['HTTP_AUTHORIZATION']);
        }
    }
    return trim($apiKey);
}

function getMimeTypeEnum(string $mimeStr): ?MimeType {
    return match (strtolower($mimeStr)) {
        'image/png' => MimeType::IMAGE_PNG,
        'image/jpeg', 'image/jpg' => MimeType::IMAGE_JPEG,
        'image/webp' => MimeType::IMAGE_WEBP,
        'image/heic' => MimeType::IMAGE_HEIC,
        'image/heif' => MimeType::IMAGE_HEIF,
        default => null
    };
}

function getDB(): PDO {
    $dbPath = __DIR__ . '/../database.sqlite';
    $db = new PDO('sqlite:' . $dbPath);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create schema
    $db->exec("CREATE TABLE IF NOT EXISTS gallery_items (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        type TEXT NOT NULL, -- 'image' or 'text'
        title TEXT NOT NULL,
        content TEXT NOT NULL, -- file path for images, or raw text content
        embedding TEXT NOT NULL, -- JSON array of floats
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    
    return $db;
}

// Compute Cosine Similarity between two arrays of floats
function cosineSimilarity(array $a, array $b): float {
    $dot = 0.0;
    $magA = 0.0;
    $magB = 0.0;
    $count = count($a);
    for ($i = 0; $i < $count; $i++) {
        $valA = (float) $a[$i];
        $valB = (float) ($b[$i] ?? 0.0);
        $dot += $valA * $valB;
        $magA += $valA * $valA;
        $magB += $valB * $valB;
    }
    if ($magA == 0.0 || $magB == 0.0) {
        return 0.0;
    }
    return $dot / (sqrt($magA) * sqrt($magB));
}

// Parse input
$action = $_POST['action'] ?? '';
$apiKey = getApiKey();

// Fallback to JSON payload if POST is empty
if (empty($action) && empty($_POST)) {
    $json = json_decode(file_get_contents('php://input'), true);
    if (is_array($json)) {
        $action = $json['action'] ?? '';
        if (empty($apiKey)) {
            $apiKey = $json['apiKey'] ?? '';
        }
    }
}

// Ensure database is initialized
try {
    $db = getDB();
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Process action
switch ($action) {
    case 'check_key':
        if (empty($apiKey)) {
            echo json_encode(['success' => false, 'message' => 'API Key is empty']);
            break;
        }
        try {
            $client = (new Client($apiKey))->withV1BetaVersion();
            // Try to generate a small embedding to verify key
            $client->embeddingModel('gemini-embedding-2-preview')
                ->withTaskType(TaskType::SEMANTIC_SIMILARITY)
                ->embedContent(new TextPart('test'));
            echo json_encode(['success' => true, 'message' => 'API Key is valid and working!']);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        break;

    case 'list':
        try {
            $stmt = $db->query("SELECT id, type, title, content, created_at FROM gallery_items ORDER BY id DESC");
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['items' => $items]);
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to fetch items: ' . $e->getMessage()]);
        }
        break;

    case 'add':
        if (empty($apiKey)) {
            http_response_code(400);
            echo json_encode(['error' => 'API Key is required to generate embeddings. Please set it in the config panel.']);
            exit;
        }
        
        $type = $_POST['type'] ?? '';
        $title = trim($_POST['title'] ?? '');
        
        if (empty($title)) {
            http_response_code(400);
            echo json_encode(['error' => 'Title is required.']);
            exit;
        }

        try {
            $client = (new Client($apiKey))->withV1BetaVersion();
            $vector = null;
            $content = '';

            if ($type === 'image') {
                if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                    http_response_code(400);
                    echo json_encode(['error' => 'No image file uploaded or upload error occurred.']);
                    exit;
                }

                $mimeStr = $_FILES['file']['type'];
                $mimeType = getMimeTypeEnum($mimeStr);
                if (!$mimeType) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Unsupported image type. Use PNG, JPEG, WEBP, or HEIC.']);
                    exit;
                }

                // Save file to uploads folder
                $uploadDir = __DIR__ . '/../public/uploads';
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0777, true);
                }

                $extension = pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION);
                $filename = uniqid('img_', true) . '.' . ($extension ?: 'jpg');
                $targetFile = $uploadDir . '/' . $filename;

                if (!move_uploaded_file($_FILES['file']['tmp_name'], $targetFile)) {
                    http_response_code(500);
                    echo json_encode(['error' => 'Failed to save uploaded image. Check folder permissions.']);
                    exit;
                }

                $content = 'public/uploads/' . $filename;
                
                // Get image binary and encode in base64
                $imageData = base64_encode(file_get_contents($targetFile));
                $imagePart = new ImagePart($mimeType, $imageData);

                // Call Gemini Multimodal Embedding
                $response = $client->embeddingModel('gemini-embedding-2-preview')
                    ->withTaskType(TaskType::RETRIEVAL_DOCUMENT)
                    ->embedContent($imagePart);

                $vector = $response->embedding->values;

            } elseif ($type === 'text') {
                $textContent = trim($_POST['text_content'] ?? '');
                if (empty($textContent)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Text content cannot be empty.']);
                    exit;
                }

                $content = $textContent;

                // Call Gemini Text Embedding
                $response = $client->embeddingModel('gemini-embedding-2-preview')
                    ->withTaskType(TaskType::RETRIEVAL_DOCUMENT)
                    ->embedContent(new TextPart($textContent));

                $vector = $response->embedding->values;

            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid item type. Must be "image" or "text".']);
                exit;
            }

            if (empty($vector)) {
                throw new Exception('Failed to generate embedding vector from Gemini API.');
            }

            // Save to database
            $stmt = $db->prepare("INSERT INTO gallery_items (type, title, content, embedding) VALUES (?, ?, ?, ?)");
            $stmt->execute([$type, $title, $content, json_encode($vector)]);

            echo json_encode([
                'success' => true,
                'message' => 'Item indexed successfully!',
                'id' => $db->lastInsertId(),
                'type' => $type,
                'title' => $title,
                'content' => $content
            ]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to index item: ' . $e->getMessage()]);
        }
        break;

    case 'search':
        if (empty($apiKey)) {
            http_response_code(400);
            echo json_encode(['error' => 'API Key is required to perform vector search. Please set it in the config panel.']);
            exit;
        }

        $searchType = $_POST['search_type'] ?? '';
        
        // Fallback for JSON
        if (empty($searchType) && isset($json)) {
            $searchType = $json['search_type'] ?? '';
        }

        try {
            $client = (new Client($apiKey))->withV1BetaVersion();
            $queryVector = null;

            if ($searchType === 'text') {
                $queryText = $_POST['query_text'] ?? '';
                if (empty($queryText) && isset($json)) {
                    $queryText = $json['query_text'] ?? '';
                }

                if (empty($queryText)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Search query text is empty.']);
                    exit;
                }

                // Embed search query
                $response = $client->embeddingModel('gemini-embedding-2-preview')
                    ->withTaskType(TaskType::RETRIEVAL_QUERY)
                    ->embedContent(new TextPart($queryText));

                $queryVector = $response->embedding->values;

            } elseif ($searchType === 'image') {
                if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
                    http_response_code(400);
                    echo json_encode(['error' => 'No query image uploaded.']);
                    exit;
                }

                $mimeStr = $_FILES['file']['type'];
                $mimeType = getMimeTypeEnum($mimeStr);
                if (!$mimeType) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Unsupported image type for query.']);
                    exit;
                }

                $imageData = base64_encode(file_get_contents($_FILES['file']['tmp_name']));
                $imagePart = new ImagePart($mimeType, $imageData);

                // Embed query image
                $response = $client->embeddingModel('gemini-embedding-2-preview')
                    ->withTaskType(TaskType::RETRIEVAL_QUERY)
                    ->embedContent($imagePart);

                $queryVector = $response->embedding->values;

            } else {
                http_response_code(400);
                echo json_encode(['error' => 'Invalid search type. Must be "image" or "text".']);
                exit;
            }

            if (empty($queryVector)) {
                throw new Exception('Failed to generate query embedding vector.');
            }

            // Fetch all stored gallery items
            $stmt = $db->query("SELECT id, type, title, content, embedding, created_at FROM gallery_items");
            $storedItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $results = [];
            foreach ($storedItems as $item) {
                $storedVector = json_decode($item['embedding'], true);
                if (!is_array($storedVector)) {
                    continue;
                }

                $similarity = cosineSimilarity($queryVector, $storedVector);

                // Scale score to [0, 100]% range for better display
                // Cosine similarity ranges from -1 to 1 (or 0 to 1 for normalized positive vectors)
                $scorePercentage = round((($similarity + 1) / 2) * 100, 2);

                $results[] = [
                    'id' => $item['id'],
                    'type' => $item['type'],
                    'title' => $item['title'],
                    'content' => $item['content'],
                    'similarity' => $similarity,
                    'score' => $scorePercentage,
                    'created_at' => $item['created_at']
                ];
            }

            // Sort by similarity descending
            usort($results, function($a, $b) {
                return $b['similarity'] <=> $a['similarity'];
            });

            // Limit results to top 12
            $results = array_slice($results, 0, 12);

            echo json_encode([
                'success' => true,
                'results' => $results
            ]);

        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Vector search failed: ' . $e->getMessage()]);
        }
        break;

    case 'delete':
        $id = intval($_POST['id'] ?? 0);
        
        // Fallback for JSON
        if ($id === 0 && isset($json)) {
            $id = intval($json['id'] ?? 0);
        }

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['error' => 'Invalid item ID.']);
            exit;
        }

        try {
            // Find item first to delete image if exists
            $stmt = $db->prepare("SELECT type, content FROM gallery_items WHERE id = ?");
            $stmt->execute([$id]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($item) {
                if ($item['type'] === 'image') {
                    $filePath = __DIR__ . '/../' . $item['content'];
                    if (file_exists($filePath)) {
                        unlink($filePath);
                    }
                }
                
                $stmt = $db->prepare("DELETE FROM gallery_items WHERE id = ?");
                $stmt->execute([$id]);
                
                echo json_encode(['success' => true, 'message' => 'Item deleted successfully.']);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Item not found.']);
            }
        } catch (Exception $e) {
            http_response_code(500);
            echo json_encode(['error' => 'Failed to delete item: ' . $e->getMessage()]);
        }
        break;

    default:
        http_response_code(400);
        echo json_encode(['error' => 'Invalid or missing action.']);
        break;
}
