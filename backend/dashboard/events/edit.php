<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']); // Only admin and editor can edit events

$repository = new EventRepository(Database::connection());
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('warning', 'Invalid event selected.');
    header('Location: /backend/dashboard/events/index.php');
    exit;
}

$item = $repository->find($id);

if (!$item) {
    setFlash('warning', 'Event not found.');
    header('Location: /backend/dashboard/events/index.php');
    exit;
}

$pageTitle = 'Edit Event';
$errors = [];

// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $oldCoverImage = $item['cover_image'] ?? '';
    $coverImage = $oldCoverImage;
    $images = $item['images'] ?? [];
    $videos = $item['videos'] ?? [];

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    // Function to validate extension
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

    // Existing images
    if (isset($_POST['existing_images']) && is_array($_POST['existing_images'])) {
        $existingImages = [];
        foreach ($_POST['existing_images'] as $imagePath) {
            $imagePath = trim($imagePath);
            if ($imagePath !== '') {
                foreach ($images as $img) {
                    if (isset($img['path']) && $img['path'] === $imagePath) {
                        $existingImages[] = $img;
                        break;
                    }
                }
            }
        }
        $images = $existingImages;
    } else {
        $images = [];
    }

    // New images
    if (isset($_FILES['new_images']) && is_array($_FILES['new_images']['error'])) {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        foreach ($_FILES['new_images']['error'] as $key => $error) {
            if ($error === UPLOAD_ERR_OK) {
                $fileTmpName = $_FILES['new_images']['tmp_name'][$key];
                $fileSize = $_FILES['new_images']['size'][$key];
                $fileName = $_FILES['new_images']['name'][$key];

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

    // Existing videos
    if (isset($_POST['existing_videos']) && is_array($_POST['existing_videos'])) {
        $existingVideos = [];
        foreach ($_POST['existing_videos'] as $videoJson) {
            $video = json_decode($videoJson, true);
            if ($video) {
                $existingVideos[] = $video;
            }
        }
        $videos = $existingVideos;
    } else {
        $videos = [];
    }

    // New video URLs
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

    // New video files
    if (isset($_FILES['new_video_files']) && is_array($_FILES['new_video_files']['error'])) {
        $allowedExtensions = ['mp4', 'webm', 'ogg', 'mov'];
        foreach ($_FILES['new_video_files']['error'] as $key => $error) {
            if ($error === UPLOAD_ERR_OK) {
                $fileTmpName = $_FILES['new_video_files']['tmp_name'][$key];
                $fileSize = $_FILES['new_video_files']['size'][$key];
                $fileName = $_FILES['new_video_files']['name'][$key];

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

    // Update database if no errors
    if (!$errors) {
        $updateData = [
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'cover_image' => $coverImage,
            'images' => $images,
            'videos' => $videos,
        ];

        $updated = $repository->update($id, $updateData);
        if ($updated) {
            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            LogService::logUpdate('events', $id);

            setFlash('success', 'Event updated successfully.');
            header('Location: /backend/dashboard/events/index.php');
            exit;
        }

        setFlash('danger', 'Unable to update event.');
    }

    // Update current values
    $item['title'] = $title;
    $item['description'] = $description;
    $item['cover_image'] = $coverImage;
    $item['images'] = $images;
    $item['videos'] = $videos;
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div class="page-header">
        <h2 class="h4 mb-0"><i class="bi bi-calendar-event me-2" style="color: var(--primary-color);"></i>Edit event</h2>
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
            <p class="loading-text mt-4">Updating Event...</p>
            <p class="loading-subtext">Please wait while we process your request</p>
        </div>
    </div>
    
    <div class="card-body">
        <form method="post" enctype="multipart/form-data" id="event-form">
            <!-- Title -->
            <div class="mb-3">
                <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
                <input type="text" name="title" id="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars((string)$item['title']) ?>" required>
                <?php if (isset($errors['title'])): ?>
                    <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Description -->
            <div class="mb-3">
                <label for="description" class="form-label">Description</label>
                <textarea name="description" id="description" class="form-control" rows="6"><?= htmlspecialchars((string)($item['description'] ?? '')) ?></textarea>
            </div>

            <!-- Cover Image -->
            <div class="mb-3">
                <label for="cover_image" class="form-label">Cover Image / Thumbnail</label>
                <?php if (!empty($item['cover_image'])): ?>
                    <div class="current-item-display mb-3">
                        <p class="small text-muted mb-2"><i class="bi bi-image me-1"></i>Current Cover:</p>
                        <img src="<?= htmlspecialchars($item['cover_image']) ?>" class="img-thumbnail" style="max-width: 300px; max-height: 300px;">
                    </div>
                <?php endif; ?>
                <input type="file" name="cover_image" id="cover_image" class="form-control">
                <div class="form-text">Leave empty to keep current cover. Allowed: JPG, PNG, GIF, WebP. Max size: 20MB</div>
                <div id="cover-preview" class="preview-container" style="display:none;">
                    <p class="small text-muted mb-2">New Cover Preview:</p>
                    <img id="cover-preview-img" src="" class="img-thumbnail" style="max-width: 300px; max-height: 300px;">
                </div>
            </div>

            <!-- Existing Images -->
            <div class="mb-3">
                <label class="form-label">Existing Images</label>
                <?php if (!empty($item['images'])): ?>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <?php foreach ($item['images'] as $image): ?>
                            <?php if (isset($image['path'])): ?>
                                <div class="position-relative preview-container">
                                    <input type="checkbox" name="existing_images[]" value="<?= htmlspecialchars($image['path']) ?>" checked class="position-absolute top-0 end-0 m-2">
                                    <img src="<?= htmlspecialchars($image['path']) ?>" class="img-thumbnail" style="max-width: 150px; max-height: 150px; object-fit: cover;">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <p class="small text-muted">Uncheck images to remove them</p>
                <?php else: ?>
                    <p class="text-muted small">No existing images</p>
                <?php endif; ?>
            </div>

            <!-- New Images -->
            <div class="mb-3">
                <label for="new_images" class="form-label">Add New Images</label>
                <input type="file" name="new_images[]" id="new_images" class="form-control" multiple>
                <div class="form-text">Allowed: JPG, PNG, GIF, WebP. Max size per image: 20MB</div>
                <div id="new-images-preview" class="mt-3 d-flex flex-wrap gap-2"></div>
            </div>

            <!-- Existing Videos -->
            <div class="mb-3">
                <label class="form-label">Existing Videos</label>
                <?php if (!empty($item['videos'])): ?>
                    <?php foreach ($item['videos'] as $video): ?>
                        <div class="preview-container mb-2 d-flex align-items-center gap-2">
                            <input type="checkbox" name="existing_videos[]" value="<?= htmlspecialchars(json_encode($video)) ?>" checked>
                            <?php if (isset($video['type']) && isset($video['url'])): ?>
                                <span class="badge <?= $video['type']==='youtube'?'bg-danger':($video['type']==='facebook'?'bg-primary':'bg-secondary') ?>"><?= ucfirst($video['type']) ?></span>
                                <a href="<?= htmlspecialchars($video['url']) ?>" target="_blank"><?= htmlspecialchars($video['url']) ?></a>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <p class="small text-muted">Uncheck videos to remove them</p>
                <?php else: ?>
                    <p class="text-muted small">No existing videos</p>
                <?php endif; ?>
            </div>

            <!-- New Video URLs -->
            <div class="mb-3">
                <label class="form-label">Add New Video URLs</label>
                <div id="video-urls-container">
                    <div class="input-group mb-2">
                        <input type="url" name="video_urls[]" class="form-control" placeholder="Enter video URL">
                        <button type="button" class="btn btn-outline-danger" onclick="this.closest('.input-group').remove()">Remove</button>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary" onclick="addVideoUrl()">Add another URL</button>
            </div>

            <!-- New Video Files -->
            <div class="mb-3">
                <label for="new_video_files" class="form-label">Upload New Video Files</label>
                <input type="file" name="new_video_files[]" id="new_video_files" class="form-control" multiple>
                <div class="form-text">Allowed: MP4, WebM, OGG, MOV. Max size: 500MB</div>
            </div>

            <div class="form-actions d-flex justify-content-end gap-2">
                <a href="/backend/dashboard/events/index.php" class="btn btn-outline-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary">Update Event</button>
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

// Cover image preview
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

// New images preview
document.getElementById('new_images').addEventListener('change', function(e){
    const container = document.getElementById('new-images-preview');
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
