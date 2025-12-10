<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']); // Only admin and editor can create events

$pageTitle = 'Add Event';
$repository = new EventRepository(Database::connection());
$errors = [];

// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $coverImage = '';
    $images = [];
    $videos = [];

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    // Function to validate file extension
    function isValidExtension(string $fileName, array $allowedExtensions): bool {
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        return in_array($ext, $allowedExtensions, true);
    }

    // Handle cover image upload
    if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['cover_image'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

        if (!isValidExtension($file['name'], $allowedExtensions)) {
            $errors['cover_image'] = 'Invalid file type. Allowed: JPG, PNG, GIF, WebP.';
        } elseif ($fileSize > 20 * 1024 * 1024) {
            $errors['cover_image'] = 'File size exceeds 20MB.';
        } else {
            $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $uniqueFileName = uniqid('event_cover_', true) . '.' . $fileExtension;
            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($fileTmpName, $targetPath)) {
                $coverImage = '/backend/dashboard/uploads/' . $uniqueFileName;
            } else {
                $errors['cover_image'] = 'Failed to upload cover image.';
            }
        }
    }

    // Handle multiple images upload
    if (isset($_FILES['images']) && is_array($_FILES['images']['error'])) {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        foreach ($_FILES['images']['error'] as $key => $error) {
            if ($error === UPLOAD_ERR_OK) {
                $fileTmpName = $_FILES['images']['tmp_name'][$key];
                $fileSize = $_FILES['images']['size'][$key];
                $fileName = $_FILES['images']['name'][$key];

                if (isValidExtension($fileName, $allowedExtensions) && $fileSize <= 20 * 1024 * 1024) {
                    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $uniqueFileName = uniqid('event_image_', true) . '.' . $fileExtension;
                    $targetPath = $uploadDir . $uniqueFileName;

                    if (move_uploaded_file($fileTmpName, $targetPath)) {
                        $images[] = ['path' => '/backend/dashboard/uploads/' . $uniqueFileName];
                    }
                }
            }
        }
    }

    // Handle video URLs
    if (isset($_POST['video_urls']) && is_array($_POST['video_urls'])) {
        foreach ($_POST['video_urls'] as $url) {
            $url = trim($url);
            if ($url !== '') {
                if (preg_match('/(youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)/', $url)) {
                    preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $url, $matches);
                    $videoId = $matches[1] ?? null;
                    if ($videoId) {
                        $videos[] = ['type' => 'youtube', 'url' => 'https://www.youtube.com/watch?v=' . $videoId];
                    }
                } elseif (preg_match('/(facebook\.com|fb\.watch)/', $url)) {
                    $videos[] = ['type' => 'facebook', 'url' => $url];
                } else {
                    $videos[] = ['type' => 'url', 'url' => $url];
                }
            }
        }
    }

    // Handle video file uploads
    if (isset($_FILES['video_files']) && is_array($_FILES['video_files']['error'])) {
        $allowedExtensions = ['mp4', 'webm', 'ogg', 'mov'];
        foreach ($_FILES['video_files']['error'] as $key => $error) {
            if ($error === UPLOAD_ERR_OK) {
                $fileTmpName = $_FILES['video_files']['tmp_name'][$key];
                $fileSize = $_FILES['video_files']['size'][$key];
                $fileName = $_FILES['video_files']['name'][$key];

                if (isValidExtension($fileName, $allowedExtensions) && $fileSize <= 500 * 1024 * 1024) {
                    $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
                    $uniqueFileName = uniqid('event_video_', true) . '.' . $fileExtension;
                    $targetPath = $uploadDir . $uniqueFileName;

                    if (move_uploaded_file($fileTmpName, $targetPath)) {
                        $videos[] = ['type' => 'file', 'path' => '/backend/dashboard/uploads/' . $uniqueFileName];
                    }
                }
            }
        }
    }

    // Save to database
    if (!$errors && $title !== '') {
        $record = $repository->create([
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'cover_image' => $coverImage !== '' ? $coverImage : null,
            'images' => $images,
            'videos' => $videos,
        ]);

        // Log the action
        require_once __DIR__ . '/../../api/LogService.php';
        $recordId = isset($record['id']) ? (int)$record['id'] : null;
        LogService::logCreate('events', $recordId);

        setFlash('success', 'Event created successfully.');
        header('Location: /backend/dashboard/events/index.php');
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="page-header">
        <h2 class="h4 mb-0"><i class="bi bi-calendar-event me-2" style="color: var(--primary-color);"></i>Add new event</h2>
    </div>
    <a href="/backend/dashboard/events/index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-2"></i>Back to list
    </a>
</div>

<div class="card form-card position-relative">
    <!-- Loading Overlay -->
    <div id="form-loading-overlay" class="form-loading-overlay" style="display: none;">
        <div class="loading-content">
            <div class="loading-spinner">
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
                <div class="spinner-ring"></div>
            </div>
            <p class="loading-text mt-4">Creating Event...</p>
            <p class="loading-subtext">Please wait while we process your request</p>
        </div>
    </div>
    
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" id="event-form">
            <div class="mb-3">
                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" id="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                <?php if (isset($errors['title'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea name="description" id="description" class="form-control" rows="6"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
            </div>

            <div class="mb-3">
                <label for="cover_image" class="form-label">Cover Image / Thumbnail</label>
                <input type="file" name="cover_image" id="cover_image" class="form-control <?= isset($errors['cover_image']) ? 'is-invalid' : '' ?>" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                <div class="form-text">Accepted: JPG, PNG, GIF, WebP. Max 20MB.</div>
                <div id="cover-preview" class="preview-container" style="display:none;">
                    <p class="small text-muted mb-2">Cover Preview:</p>
                    <img id="cover-preview-img" src="" class="img-thumbnail" style="max-width:300px; max-height:300px;">
                </div>
            </div>

            <div class="mb-3">
                <label for="images" class="form-label">Event Images</label>
                <input type="file" name="images[]" id="images" class="form-control" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" multiple>
                <div class="form-text">Multiple images allowed. Max 20MB each.</div>
                <div id="images-preview" class="mt-3 d-flex flex-wrap gap-3"></div>
            </div>

            <div class="mb-3">
                <label class="form-label">Video URLs (YouTube, Facebook, or direct)</label>
                <div id="video-urls-container">
                    <div class="input-group mb-2">
                        <input type="url" name="video_urls[]" class="form-control" placeholder="Enter video URL">
                        <button type="button" class="btn btn-outline-danger" onclick="this.closest('.input-group').remove()">Remove</button>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addVideoUrl()">Add another URL</button>
            </div>

            <div class="mb-3">
                <label for="video_files" class="form-label">Upload Video Files</label>
                <input type="file" name="video_files[]" id="video_files" class="form-control" accept="video/mp4,video/webm,video/ogg,video/mov" multiple>
                <div class="form-text">Accepted: MP4, WebM, OGG, MOV. Max 500MB each.</div>
            </div>

            <div class="form-actions d-flex justify-content-end gap-2">
                <a href="/backend/dashboard/events/index.php" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Create Event</button>
            </div>
        </form>
    </div>
</div>

<style>
/* Loading Overlay Styles */
.form-loading-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(5px);
    -webkit-backdrop-filter: blur(5px);
    z-index: 1051; /* Above sidebar (1050) to cover everything */
    display: flex;
    align-items: center;
    justify-content: center;
    animation: fadeIn 0.3s ease-in-out;
}

.form-loading-overlay .loading-content {
    background: white;
    border-radius: 1rem;
    box-shadow: 0 10px 40px rgba(0, 0, 0, 0.1);
    padding: 3rem;
    min-width: 300px;
    text-align: center;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}


.loading-spinner {
    position: relative;
    width: 80px;
    height: 80px;
    margin: 0 auto;
}

.spinner-ring {
    position: absolute;
    width: 100%;
    height: 100%;
    border: 4px solid transparent;
    border-top-color: var(--primary-color, #ad1d37);
    border-radius: 50%;
    animation: spin 1.2s cubic-bezier(0.5, 0, 0.5, 1) infinite;
}

.spinner-ring:nth-child(1) {
    animation-delay: -0.45s;
    border-top-color: var(--primary-color, #ad1d37);
    opacity: 1;
}

.spinner-ring:nth-child(2) {
    animation-delay: -0.3s;
    border-top-color: #213468;
    opacity: 0.8;
    width: 70px;
    height: 70px;
    top: 5px;
    left: 5px;
}

.spinner-ring:nth-child(3) {
    animation-delay: -0.15s;
    border-top-color: var(--primary-color, #ad1d37);
    opacity: 0.6;
    width: 60px;
    height: 60px;
    top: 10px;
    left: 10px;
}

.spinner-ring:nth-child(4) {
    border-top-color: #213468;
    opacity: 0.4;
    width: 50px;
    height: 50px;
    top: 15px;
    left: 15px;
}

@keyframes spin {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
}

.loading-text {
    font-size: 1.25rem;
    font-weight: 600;
    color: #333;
    margin: 0;
}

.loading-subtext {
    font-size: 0.9rem;
    color: #6c757d;
    margin: 0.5rem 0 0 0;
}

.card.form-card {
    position: relative;
}
</style>

<script>
function addVideoUrl() {
    const container = document.getElementById('video-urls-container');
    const div = document.createElement('div');
    div.className = 'input-group mb-2';
    div.innerHTML = `<input type="url" name="video_urls[]" class="form-control" placeholder="Enter video URL">
                     <button type="button" class="btn btn-outline-danger" onclick="this.closest('.input-group').remove()">Remove</button>`;
    container.appendChild(div);
}

// Form submission with loading overlay
document.getElementById('event-form').addEventListener('submit', function(e) {
    const form = this;
    const overlay = document.getElementById('form-loading-overlay');
    
    // Check if form is valid before showing loading
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    // Show loading overlay
    overlay.style.display = 'flex';
});

// Cover preview
document.getElementById('cover_image').addEventListener('change', function(e){
    const file = e.target.files[0];
    if(file){
        const reader = new FileReader();
        reader.onload = function(e){
            const preview = document.getElementById('cover-preview');
            const img = document.getElementById('cover-preview-img');
            img.src = e.target.result;
            preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
    }
});

// Images preview
document.getElementById('images').addEventListener('change', function(e){
    const container = document.getElementById('images-preview');
    container.innerHTML = '';
    Array.from(e.target.files).forEach(file=>{
        const reader = new FileReader();
        reader.onload = function(e){
            const div = document.createElement('div');
            div.className = 'preview-container';
            div.innerHTML = `<img src="${e.target.result}" class="img-thumbnail" style="max-width:150px; max-height:150px; object-fit:cover;">`;
            container.appendChild(div);
        };
        reader.readAsDataURL(file);
    });
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
