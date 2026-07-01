document.addEventListener('DOMContentLoaded', () => {
    // State management
    let apiKey = localStorage.getItem('gemini_api_key') || '';
    let galleryItems = [];

    // Elements
    const apiKeyInput = document.getElementById('apiKeyInput');
    const saveApiKeyBtn = document.getElementById('saveApiKeyBtn');
    const testApiKeyBtn = document.getElementById('testApiKeyBtn');
    const keyStatusText = document.getElementById('keyStatusText');
    const keyStatusIcon = document.getElementById('keyStatusIcon');
    const keyWarning = document.getElementById('keyWarning');

    // Tab buttons and panes
    const mainTabs = document.querySelectorAll('[data-bs-toggle="pill"]');
    const galleryContainer = document.getElementById('galleryContainer');
    const resultsContainer = document.getElementById('resultsContainer');
    const searchResultsTab = document.getElementById('pills-results-tab');

    // Index forms
    const indexForm = document.getElementById('indexForm');
    const itemTypeRadio = document.getElementsByName('item_type');
    const textInputGroup = document.getElementById('textInputGroup');
    const imageInputGroup = document.getElementById('imageInputGroup');
    const dropzone = document.getElementById('dropzone');
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const previewImg = document.getElementById('previewImg');
    const removeFileBtn = document.getElementById('removeFileBtn');

    // Search forms
    const searchForm = document.getElementById('searchForm');
    const queryTypeRadio = document.getElementsByName('query_type');
    const searchTextInput = document.getElementById('searchTextInput');
    const searchImageGroup = document.getElementById('searchImageGroup');
    const searchDropzone = document.getElementById('searchDropzone');
    const searchQueryFileInput = document.getElementById('searchQueryFileInput');
    const searchQueryPreview = document.getElementById('searchQueryPreview');
    const searchPreviewImg = document.getElementById('searchPreviewImg');
    const searchRemoveFileBtn = document.getElementById('searchRemoveFileBtn');

    // Initialize API Key UI
    if (apiKey) {
        apiKeyInput.value = apiKey;
        updateKeyStatus('Saved', 'success');
        keyWarning.classList.add('d-none');
    } else {
        updateKeyStatus('Not Configured', 'warning');
        keyWarning.classList.remove('d-none');
    }

    // Load initial gallery list
    loadGallery();

    // Event Listeners
    saveApiKeyBtn.addEventListener('click', () => {
        const key = apiKeyInput.value.trim();
        if (!key) {
            Swal.fire('Error', 'Please enter a valid API key', 'error');
            return;
        }
        localStorage.setItem('gemini_api_key', key);
        apiKey = key;
        updateKeyStatus('Saved & Configured', 'success');
        keyWarning.classList.add('d-none');
        Swal.fire({
            icon: 'success',
            title: 'Key Saved',
            text: 'API Key saved securely in your browser.',
            timer: 2000,
            showConfirmButton: false
        });
        loadGallery();
    });

    testApiKeyBtn.addEventListener('click', () => {
        const key = apiKeyInput.value.trim();
        if (!key) {
            Swal.fire('Error', 'Please enter an API key first.', 'error');
            return;
        }
        updateKeyStatus('Testing...', 'info');
        
        fetch('api/multimodal.php', {
            method: 'POST',
            headers: {
                'X-Gemini-Key': key,
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ action: 'check_key' })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                updateKeyStatus('Working & Active', 'success');
                Swal.fire('Connection Active', data.message, 'success');
            } else {
                updateKeyStatus('Invalid Key', 'danger');
                Swal.fire('Connection Failed', data.message || 'Verification failed.', 'error');
            }
        })
        .catch(err => {
            updateKeyStatus('Connection Error', 'danger');
            Swal.fire('Error', 'Could not contact backend API.', 'error');
        });
    });

    // Helper to update API Key status UI
    function updateKeyStatus(text, type) {
        keyStatusText.textContent = text;
        keyStatusText.className = `badge bg-${type} ms-2`;
        if (type === 'success') {
            keyStatusIcon.className = 'bi bi-check-circle-fill text-success';
        } else if (type === 'warning' || type === 'info') {
            keyStatusIcon.className = 'bi bi-exclamation-circle-fill text-warning';
        } else {
            keyStatusIcon.className = 'bi bi-x-circle-fill text-danger';
        }
    }

    // Toggle forms based on input type
    itemTypeRadio.forEach(radio => {
        radio.addEventListener('change', (e) => {
            if (e.target.value === 'text') {
                textInputGroup.classList.remove('d-none');
                imageInputGroup.classList.add('d-none');
                document.getElementById('textContent').required = true;
                fileInput.required = false;
            } else {
                textInputGroup.classList.add('d-none');
                imageInputGroup.classList.remove('d-none');
                document.getElementById('textContent').required = false;
                fileInput.required = true;
            }
        });
    });

    queryTypeRadio.forEach(radio => {
        radio.addEventListener('change', (e) => {
            if (e.target.value === 'text') {
                searchTextInput.classList.remove('d-none');
                searchImageGroup.classList.add('d-none');
                document.getElementById('queryText').required = true;
                searchQueryFileInput.required = false;
            } else {
                searchTextInput.classList.add('d-none');
                searchImageGroup.classList.remove('d-none');
                document.getElementById('queryText').required = false;
                searchQueryFileInput.required = true;
            }
        });
    });

    // Drag and Drop for Upload Indexing
    dropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (e.dataTransfer.files.length > 0) {
            handleSelectedFile(e.dataTransfer.files[0]);
        }
    });

    fileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleSelectedFile(e.target.files[0]);
        }
    });

    removeFileBtn.addEventListener('click', () => {
        fileInput.value = '';
        filePreview.classList.add('d-none');
        dropzone.querySelector('.dropzone-prompt').classList.remove('d-none');
    });

    function handleSelectedFile(file) {
        if (!file.type.startsWith('image/')) {
            Swal.fire('Invalid File', 'Please select an image file (PNG, JPG, WEBP, etc.)', 'error');
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            previewImg.src = e.target.result;
            filePreview.classList.remove('d-none');
            dropzone.querySelector('.dropzone-prompt').classList.add('d-none');
        };
        reader.readAsDataURL(file);
    }

    // Drag and Drop for Search Queries
    searchDropzone.addEventListener('dragover', (e) => {
        e.preventDefault();
        searchDropzone.classList.add('dragover');
    });

    searchDropzone.addEventListener('dragleave', () => {
        searchDropzone.classList.remove('dragover');
    });

    searchDropzone.addEventListener('drop', (e) => {
        e.preventDefault();
        searchDropzone.classList.remove('dragover');
        if (e.dataTransfer.files.length > 0) {
            handleSearchSelectedFile(e.dataTransfer.files[0]);
        }
    });

    searchQueryFileInput.addEventListener('change', (e) => {
        if (e.target.files.length > 0) {
            handleSearchSelectedFile(e.target.files[0]);
        }
    });

    searchRemoveFileBtn.addEventListener('click', () => {
        searchQueryFileInput.value = '';
        searchQueryPreview.classList.add('d-none');
        searchDropzone.querySelector('.dropzone-prompt').classList.remove('d-none');
    });

    function handleSearchSelectedFile(file) {
        if (!file.type.startsWith('image/')) {
            Swal.fire('Invalid File', 'Please select an image file to query.', 'error');
            return;
        }
        const reader = new FileReader();
        reader.onload = (e) => {
            searchPreviewImg.src = e.target.result;
            searchQueryPreview.classList.remove('d-none');
            searchDropzone.querySelector('.dropzone-prompt').classList.add('d-none');
        };
        reader.readAsDataURL(file);
    }

    // Handle Upload Form Submission
    indexForm.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!apiKey) {
            Swal.fire('API Key Required', 'Please input and save a Gemini API Key to index items.', 'warning');
            return;
        }

        const formData = new FormData(indexForm);
        formData.append('action', 'add');
        
        // Show loading state
        const submitBtn = indexForm.querySelector('button[type="submit"]');
        const spinner = submitBtn.querySelector('.spinner-border');
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');

        fetch('api/multimodal.php', {
            method: 'POST',
            headers: {
                'X-Gemini-Key': apiKey
            },
            body: formData
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(err => { throw new Error(err.error || 'Server error') });
            }
            return res.json();
        })
        .then(data => {
            if (data.success) {
                Swal.fire('Indexed!', data.message, 'success');
                indexForm.reset();
                filePreview.classList.add('d-none');
                dropzone.querySelector('.dropzone-prompt').classList.remove('d-none');
                loadGallery();
            } else {
                Swal.fire('Error', data.error || 'Failed to index item.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error', err.message || 'An error occurred while indexing.', 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
        });
    });

    // Handle Search Form Submission
    searchForm.addEventListener('submit', (e) => {
        e.preventDefault();
        if (!apiKey) {
            Swal.fire('API Key Required', 'Please configure your Gemini API key in the settings panel.', 'warning');
            return;
        }

        const formData = new FormData(searchForm);
        formData.append('action', 'search');

        // Show loading state
        const submitBtn = searchForm.querySelector('button[type="submit"]');
        const spinner = submitBtn.querySelector('.spinner-border');
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');

        fetch('api/multimodal.php', {
            method: 'POST',
            headers: {
                'X-Gemini-Key': apiKey
            },
            body: formData
        })
        .then(res => {
            if (!res.ok) {
                return res.json().then(err => { throw new Error(err.error || 'Server error') });
            }
            return res.json();
        })
        .then(data => {
            if (data.success) {
                renderSearchResults(data.results);
                // Switch tab to Results
                searchResultsTab.click();
            } else {
                Swal.fire('Search Failed', data.error || 'Vector similarity search failed.', 'error');
            }
        })
        .catch(err => {
            Swal.fire('Error', err.message || 'An error occurred during search.', 'error');
        })
        .finally(() => {
            submitBtn.disabled = false;
            spinner.classList.add('d-none');
        });
    });

    // Load items from database
    function loadGallery() {
        galleryContainer.innerHTML = `
            <div class="col-12 text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="mt-2 text-muted">Loading visual vector gallery...</p>
            </div>
        `;

        fetch('api/multimodal.php?action=list')
        .then(res => res.json())
        .then(data => {
            galleryItems = data.items || [];
            renderGallery(galleryItems);
        })
        .catch(err => {
            galleryContainer.innerHTML = `
                <div class="col-12 text-center py-5">
                    <i class="bi bi-exclamation-triangle text-danger fs-1"></i>
                    <p class="mt-2 text-danger">Failed to load database content.</p>
                </div>
            `;
        });
    }

    // Render Gallery UI
    function renderGallery(items) {
        galleryContainer.innerHTML = '';
        if (items.length === 0) {
            galleryContainer.innerHTML = `
                <div class="col-12 text-center py-5">
                    <i class="bi bi-images fs-1 text-muted"></i>
                    <h5 class="mt-3 text-muted">The gallery is empty</h5>
                    <p class="text-muted small">Upload files or write snippets on the left to index multimodal content.</p>
                </div>
            `;
            return;
        }

        items.forEach(item => {
            const col = document.createElement('div');
            col.className = 'col-md-6 col-lg-4 mb-4';

            let mediaHTML = '';
            if (item.type === 'image') {
                mediaHTML = `
                    <div class="gallery-media-wrapper">
                        <img src="${item.content}" class="gallery-img-preview" alt="${item.title}">
                    </div>
                `;
            } else {
                mediaHTML = `
                    <div class="gallery-text-wrapper bg-dark p-3 rounded">
                        <p class="small text-light mb-0 text-truncate-multiline">${escapeHTML(item.content)}</p>
                    </div>
                `;
            }

            col.innerHTML = `
                <div class="card gallery-card h-100 border-0 shadow">
                    ${mediaHTML}
                    <div class="card-body d-flex flex-column justify-content-between p-3">
                        <div>
                            <h6 class="card-title text-truncate mb-1 text-white">${escapeHTML(item.title)}</h6>
                            <span class="badge bg-secondary mb-2">${item.type.toUpperCase()}</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mt-3 border-top pt-2">
                            <span class="text-muted small-time">${formatDate(item.created_at)}</span>
                            <button class="btn btn-sm btn-outline-danger delete-item-btn" data-id="${item.id}">
                                <i class="bi bi-trash-fill"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;

            // Delete action
            col.querySelector('.delete-item-btn').addEventListener('click', () => {
                deleteItem(item.id);
            });

            galleryContainer.appendChild(col);
        });
    }

    // Render Similarity Search Results
    function renderSearchResults(results) {
        resultsContainer.innerHTML = '';
        if (results.length === 0) {
            resultsContainer.innerHTML = `
                <div class="col-12 text-center py-5">
                    <i class="bi bi-search fs-1 text-muted"></i>
                    <h5 class="mt-3 text-muted">No matches found</h5>
                    <p class="text-muted small">Add items to your gallery database before running vector searches.</p>
                </div>
            `;
            return;
        }

        results.forEach(result => {
            const col = document.createElement('div');
            col.className = 'col-md-6 col-lg-4 mb-4';

            let mediaHTML = '';
            if (result.type === 'image') {
                mediaHTML = `
                    <div class="gallery-media-wrapper">
                        <img src="${result.content}" class="gallery-img-preview" alt="${result.title}">
                    </div>
                `;
            } else {
                mediaHTML = `
                    <div class="gallery-text-wrapper bg-dark p-3 rounded">
                        <p class="small text-light mb-0 text-truncate-multiline">${escapeHTML(result.content)}</p>
                    </div>
                `;
            }

            // Get match score classification
            let badgeClass = 'bg-danger';
            if (result.score >= 85) {
                badgeClass = 'bg-success shadow-glow-success';
            } else if (result.score >= 70) {
                badgeClass = 'bg-primary shadow-glow-primary';
            } else if (result.score >= 50) {
                badgeClass = 'bg-warning text-dark';
            }

            col.innerHTML = `
                <div class="card gallery-card h-100 border-0 shadow">
                    ${mediaHTML}
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h6 class="card-title text-truncate mb-0 text-white" style="max-width: 60%;">${escapeHTML(result.title)}</h6>
                            <span class="badge ${badgeClass}">${result.score}% Match</span>
                        </div>
                        <div class="progress progress-sm mb-3">
                            <div class="progress-bar ${result.score >= 85 ? 'bg-success' : result.score >= 70 ? 'bg-primary' : 'bg-warning'}" 
                                 role="progressbar" style="width: ${result.score}%" aria-valuenow="${result.score}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                        <div class="d-flex justify-content-between align-items-center text-muted border-top pt-2">
                            <span class="small-time font-monospace text-uppercase">${result.type}</span>
                            <span class="small-time">Score: ${result.similarity.toFixed(4)}</span>
                        </div>
                    </div>
                </div>
            `;

            resultsContainer.appendChild(col);
        });
    }

    // Delete item handler
    function deleteItem(id) {
        Swal.fire({
            title: 'Delete from Index?',
            text: "This removes the vector embedding and the file permanently.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, Delete!'
        }).then((result) => {
            if (result.isConfirmed) {
                fetch('api/multimodal.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json'
                    },
                    body: JSON.stringify({ action: 'delete', id: id })
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: 'Removed!',
                            text: data.message,
                            icon: 'success',
                            timer: 1500,
                            showConfirmButton: false
                        });
                        loadGallery();
                        // Reset search container if it had matches
                        resultsContainer.innerHTML = `
                            <div class="col-12 text-center py-5">
                                <p class="text-muted">Search results cleared because database changed. Search again.</p>
                            </div>
                        `;
                    } else {
                        Swal.fire('Error', data.error || 'Failed to delete.', 'error');
                    }
                })
                .catch(err => {
                    Swal.fire('Error', 'Request failed.', 'error');
                });
            }
        });
    }

    // Helper functions
    function escapeHTML(str) {
        return str.replace(/[&<>'"]/g, 
            tag => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                "'": '&#39;',
                '"': '&quot;'
            }[tag] || tag)
        );
    }

    function formatDate(dateStr) {
        if (!dateStr) return '';
        const d = new Date(dateStr.replace(' ', 'T')); // SQLite timezone format fix
        return d.toLocaleDateString(undefined, {month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit'});
    }
});
