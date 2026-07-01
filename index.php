<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Gemini Multimodal Vector Search Sandbox</title>
  <meta name="author" content="Vivek Chandra Pandey" />
  <!-- Bootstrap 5 CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Custom Styling -->
  <link rel="stylesheet" href="public/css/style.css">
</head>
<body>

  <div class="container py-4">
    <!-- Header -->
    <header class="d-flex flex-wrap justify-content-between align-items-center pb-3 mb-4 border-bottom border-secondary border-opacity-25">
      <div class="d-flex align-items-center">
        <i class="bi bi-eye-fill fs-2 me-3 header-glow" style="color: #00f2fe;"></i>
        <div>
          <h3 class="mb-0 text-white font-weight-bold">Gemini <span class="header-glow">Multimodal</span> Lens</h3>
          <p class="text-muted small mb-0">Cross-Modal Vector Search & Indexing Engine (gemini-embedding-2)</p>
        </div>
      </div>
      <div class="d-none d-md-block">
        <span class="badge bg-dark border border-secondary border-opacity-50 py-2 px-3 rounded-pill text-muted">
          SQLite Backend • Pure PHP & JS
        </span>
      </div>
    </header>

    <!-- API Key Collapsible Drawer -->
    <div class="mb-4">
      <div class="config-header d-flex justify-content-between align-items-center" data-bs-toggle="collapse" data-bs-target="#configDrawer" aria-expanded="false" aria-controls="configDrawer">
        <div class="d-flex align-items-center">
          <i id="keyStatusIcon" class="bi bi-exclamation-circle-fill text-warning me-2"></i>
          <span class="fw-medium text-white">Gemini API Configuration</span>
          <span id="keyStatusText" class="badge bg-warning ms-2">Not Configured</span>
        </div>
        <i class="bi bi-chevron-down text-muted"></i>
      </div>
      
      <div class="collapse mt-2" id="configDrawer">
        <div class="glass-panel p-3">
          <div id="keyWarning" class="alert alert-warning border-0 bg-warning bg-opacity-10 text-warning d-none" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> An API Key is required to compute embeddings using Gemini models.
          </div>
          <div class="row g-2 align-items-center">
            <div class="col-sm-8 col-md-9">
              <div class="input-group">
                <span class="input-group-text bg-dark border-secondary border-opacity-50 text-muted"><i class="bi bi-key-fill"></i></span>
                <input type="password" class="form-control" id="apiKeyInput" placeholder="Paste your AI Studio API Key (AIzaSy...)">
              </div>
            </div>
            <div class="col-sm-4 col-md-3 d-flex gap-2">
              <button class="btn btn-primary-glow w-100 py-2 text-dark" id="saveApiKeyBtn">Save</button>
              <button class="btn btn-outline-secondary w-100 py-2 text-light" id="testApiKeyBtn">Test</button>
            </div>
          </div>
          <div class="form-text text-muted mt-2">
            Your key is saved locally in your browser's local storage and is never uploaded anywhere except to the Google API endpoint.
          </div>
        </div>
      </div>
    </div>

    <!-- Main Workspace -->
    <div class="row g-4">
      
      <!-- Left Column: Sandbox Operations (Upload & Search inputs) -->
      <div class="col-lg-5">
        <div class="glass-panel h-100">
          
          <!-- Operation Tabs -->
          <ul class="nav nav-pills nav-pills-custom mb-4" id="pills-tab" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
              <button class="nav-link w-100 active" id="pills-search-tab" data-bs-toggle="pill" data-bs-target="#pills-search" type="button" role="tab" aria-controls="pills-search" aria-selected="true">
                <i class="bi bi-search me-2"></i>Search Index
              </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
              <button class="nav-link w-100" id="pills-upload-tab" data-bs-toggle="pill" data-bs-target="#pills-upload" type="button" role="tab" aria-controls="pills-upload" aria-selected="false">
                <i class="bi bi-cloud-arrow-up-fill me-2"></i>Index Item
              </button>
            </li>
          </ul>

          <div class="tab-content" id="pills-tabContent">
            
            <!-- Sub-tab 1: Search Form -->
            <div class="tab-pane fade show active" id="pills-search" role="tabpanel" aria-labelledby="pills-search-tab">
              <h5 class="text-white mb-3"><i class="bi bi-search me-2 text-primary"></i>Cross-Modal Search</h5>
              <p class="text-muted small">Query the database using text or an image. The engine will retrieve matches across both modalities using shared embedding dimensions.</p>
              
              <form id="searchForm">
                <!-- Query Type Selector -->
                <div class="segmented-control mb-4">
                  <div class="segmented-item">
                    <input type="radio" name="search_type" id="query_text_btn" value="text" checked>
                    <label for="query_text_btn"><i class="bi bi-text-paragraph me-2"></i>Text Description</label>
                  </div>
                  <div class="segmented-item">
                    <input type="radio" name="search_type" id="query_image_btn" value="image">
                    <label for="query_image_btn"><i class="bi bi-image me-2"></i>Image Query</label>
                  </div>
                </div>

                <!-- Text Query Input -->
                <div id="searchTextInput" class="mb-4">
                  <label class="form-label text-muted small">Natural Language Query</label>
                  <textarea name="query_text" id="queryText" rows="3" class="form-control" placeholder="Describe what you want to find (e.g. 'a blue sky', 'yellow fruits', 'a codebase written in PHP')" required></textarea>
                </div>

                <!-- Image Query Input (Hidden by default) -->
                <div id="searchImageGroup" class="mb-4 d-none">
                  <label class="form-label text-muted small">Upload Query Image</label>
                  <div class="dropzone" id="searchDropzone">
                    <div class="dropzone-prompt">
                      <i class="bi bi-image-fill mb-2"></i>
                      <p class="mb-1 text-white fw-medium">Drag & drop query image here</p>
                      <p class="text-muted small">or click to browse local files</p>
                    </div>
                    <input type="file" id="searchQueryFileInput" name="file" accept="image/*" class="position-absolute top-0 start-0 opacity-0 w-100 h-100 cursor-pointer">
                    <div id="searchQueryPreview" class="file-preview d-none">
                      <img id="searchPreviewImg" src="" alt="Query Preview">
                      <button type="button" id="searchRemoveFileBtn" class="remove-file-btn"><i class="bi bi-x"></i></button>
                    </div>
                  </div>
                </div>

                <button type="submit" class="btn btn-primary-glow w-100 text-dark">
                  <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                  <i class="bi bi-search me-2"></i>Query Vector Database
                </button>
              </form>
            </div>

            <!-- Sub-tab 2: Index / Upload Form -->
            <div class="tab-pane fade" id="pills-upload" role="tabpanel" aria-labelledby="pills-upload-tab">
              <h5 class="text-white mb-3"><i class="bi bi-file-earmark-medical me-2 text-primary"></i>Index New Content</h5>
              <p class="text-muted small">Embed and index text passages or images to SQLite. Once indexed, they can be searched immediately.</p>
              
              <form id="indexForm">
                <!-- Item Type Selector -->
                <div class="segmented-control mb-4">
                  <div class="segmented-item">
                    <input type="radio" name="type" id="type_image" value="image" checked>
                    <label for="type_image"><i class="bi bi-image me-2"></i>Image File</label>
                  </div>
                  <div class="segmented-item">
                    <input type="radio" name="type" id="type_text" value="text">
                    <label for="type_text"><i class="bi bi-file-text me-2"></i>Text Snippet</label>
                  </div>
                </div>

                <!-- Shared: Title -->
                <div class="mb-3">
                  <label class="form-label text-muted small">Item Title / Name</label>
                  <input type="text" name="title" class="form-control" placeholder="e.g. Red Rose, Sunset at beach, PHP info" required>
                </div>

                <!-- Text Content Input (Hidden by default) -->
                <div id="textInputGroup" class="mb-4 d-none">
                  <label class="form-label text-muted small">Text Content to Index</label>
                  <textarea name="text_content" id="textContent" rows="4" class="form-control" placeholder="Enter paragraph or notes..."></textarea>
                </div>

                <!-- Image Content Input -->
                <div id="imageInputGroup" class="mb-4">
                  <label class="form-label text-muted small">Select Image</label>
                  <div class="dropzone" id="dropzone">
                    <div class="dropzone-prompt">
                      <i class="bi bi-cloud-arrow-up-fill mb-2"></i>
                      <p class="mb-1 text-white fw-medium">Drag & drop gallery image here</p>
                      <p class="text-muted small">Supports PNG, JPG, WEBP, HEIC</p>
                    </div>
                    <input type="file" id="fileInput" name="file" accept="image/*" class="position-absolute top-0 start-0 opacity-0 w-100 h-100 cursor-pointer" required>
                    <div id="filePreview" class="file-preview d-none">
                      <img id="previewImg" src="" alt="Upload Preview">
                      <button type="button" id="removeFileBtn" class="remove-file-btn"><i class="bi bi-x"></i></button>
                    </div>
                  </div>
                </div>

                <button type="submit" class="btn btn-primary-glow w-100 text-dark">
                  <span class="spinner-border spinner-border-sm d-none me-2" role="status" aria-hidden="true"></span>
                  <i class="bi bi-cloud-arrow-up-fill me-2"></i>Generate Embedding & Save
                </button>
              </form>
            </div>

          </div>

        </div>
      </div>

      <!-- Right Column: Database Output & Ranked Matches -->
      <div class="col-lg-7">
        <div class="glass-panel h-100 d-flex flex-column" style="min-height: 500px;">
          
          <!-- Results & Database tabs -->
          <ul class="nav nav-pills nav-pills-custom mb-4" id="results-tab-pill" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
              <button class="nav-link w-100 active" id="pills-gallery-tab" data-bs-toggle="pill" data-bs-target="#pills-gallery" type="button" role="tab" aria-controls="pills-gallery" aria-selected="true">
                <i class="bi bi-images me-2"></i>Vector Gallery
              </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
              <button class="nav-link w-100" id="pills-results-tab" data-bs-toggle="pill" data-bs-target="#pills-results" type="button" role="tab" aria-controls="pills-results" aria-selected="false">
                <i class="bi bi-radar me-2"></i>Ranked Matches
              </button>
            </li>
          </ul>

          <div class="tab-content flex-grow-1" id="results-tab-pillContent">
            
            <!-- Tab Pane: Gallery list -->
            <div class="tab-pane fade show active" id="pills-gallery" role="tabpanel" aria-labelledby="pills-gallery-tab">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white mb-0"><i class="bi bi-grid-fill text-primary me-2"></i>Index Gallery</h5>
                <span class="text-muted small">Items in SQLite DB</span>
              </div>
              
              <!-- Gallery Grid -->
              <div class="row" id="galleryContainer">
                <!-- Populated dynamically via JS -->
              </div>
            </div>

            <!-- Tab Pane: Search Matches -->
            <div class="tab-pane fade" id="pills-results" role="tabpanel" aria-labelledby="pills-results-tab">
              <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="text-white mb-0"><i class="bi bi-radar text-primary me-2"></i>Query Matches</h5>
                <span class="text-muted small">Similarity Rankings</span>
              </div>
              
              <!-- Results Grid -->
              <div class="row" id="resultsContainer">
                <div class="col-12 text-center py-5">
                  <i class="bi bi-search fs-1 text-muted"></i>
                  <h5 class="mt-3 text-muted">Awaiting Search Query</h5>
                  <p class="text-muted small">Fill in the Search form on the left to display vector rankings.</p>
                </div>
              </div>
            </div>

          </div>

        </div>
      </div>

    </div>

    <!-- Footer -->
    <footer class="text-center">
      <p>&copy; <script>document.write(new Date().getFullYear())</script> Vivek Chandra Pandey. Powered by Google Gemini-Embedding-2 & PHP Client.</p>
    </footer>
  </div>

  <!-- SweetAlert 2 -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Bootstrap Bundle JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
  <!-- Main Multimodal Controller -->
  <script src="public/js/multimodal.js"></script>
</body>
</html>
