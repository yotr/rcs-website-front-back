<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']); // Only admin and editor can create experiences

$pageTitle = 'Add Experience';
$repository = new ExperienceRepository(Database::connection());
$errors = [];

// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Helper function to check valid extensions
function isValidExtension(string $fileName, array $allowedExtensions): bool {
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    return in_array($ext, $allowedExtensions, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $videoUrl = trim((string)($_POST['video_url'] ?? ''));
    $videoType = '';
    $thumbnail = '';

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    // Handle video URL or file
    $videoUrlUpdated = false;

    if ($videoUrl !== '') {
        if (preg_match('/(youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)/', $videoUrl)) {
            preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/|youtube\.com\/embed\/)([a-zA-Z0-9_-]+)/', $videoUrl, $matches);
            $videoId = $matches[1] ?? null;
            if ($videoId) {
                $videoUrl = 'https://www.youtube.com/watch?v=' . $videoId;
                $videoType = 'youtube';
                $videoUrlUpdated = true;
            } else {
                $errors['video_url'] = 'Invalid YouTube URL format.';
            }
        } elseif (preg_match('/(facebook\.com|fb\.watch)/', $videoUrl)) {
            $videoType = 'facebook';
            $videoUrlUpdated = true;
        } else {
            $videoType = 'url';
            $videoUrlUpdated = true;
        }
    }

    // Video file upload
    if (isset($_FILES['video_file']) && $_FILES['video_file']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['video_file'];
        $fileSize = $file['size'];
        $allowedExtensions = ['mp4','webm','ogg','mov'];

        if (!isValidExtension($file['name'], $allowedExtensions)) {
            $errors['video_file'] = 'Invalid video file type. Allowed: MP4, WebM, OGG, MOV.';
        } elseif ($fileSize > 500 * 1024 * 1024) {
            $errors['video_file'] = 'Video file exceeds 500MB.';
        } else {
            $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $uniqueFileName = uniqid('experience_video_', true) . '.' . $fileExtension;
            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $videoUrl = '/backend/dashboard/uploads/' . $uniqueFileName;
                $videoType = 'file';
                $videoUrlUpdated = true;
            } else {
                $errors['video_file'] = 'Failed to upload video file.';
            }
        }
    }

    if (!$videoUrlUpdated) {
        $errors['video_url'] = 'Please provide either a video URL or upload a video file.';
    }

    // Thumbnail upload
    if (isset($_FILES['thumbnail']) && $_FILES['thumbnail']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['thumbnail'];
        $fileSize = $file['size'];
        $allowedExtensions = ['jpg','jpeg','png','gif','webp'];

        if (!isValidExtension($file['name'], $allowedExtensions)) {
            $errors['thumbnail'] = 'Invalid file type. Allowed: JPG, PNG, GIF, WebP.';
        } elseif ($fileSize > 20 * 1024 * 1024) {
            $errors['thumbnail'] = 'Thumbnail exceeds 20MB.';
        } else {
            $fileExtension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $uniqueFileName = uniqid('experience_thumb_', true) . '.' . $fileExtension;
            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $thumbnail = '/backend/dashboard/uploads/' . $uniqueFileName;
            } else {
                $errors['thumbnail'] = 'Failed to upload thumbnail.';
            }
        }
    }

    // Insert into database
    if (!$errors) {
        $record = $repository->create([
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'video_url' => $videoUrl,
            'video_type' => $videoType,
            'thumbnail' => $thumbnail !== '' ? $thumbnail : null,
        ]);

        // Log the action
        require_once __DIR__ . '/../../api/LogService.php';
        $recordId = isset($record['id']) ? (int)$record['id'] : null;
        LogService::logCreate('experiences', $recordId);

        setFlash('success', 'Experience created successfully.');
        header('Location: /backend/dashboard/experiences/index.php');
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-play-circle me-2" style="color: var(--primary-color);"></i>Add New Experience</h2>
  </div>
  <a href="/backend/dashboard/experiences/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to list</a>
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
      <p class="loading-text mt-4">Creating Experience...</p>
      <p class="loading-subtext">Please wait while we process your request</p>
    </div>
  </div>
  
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" id="experience-form">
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
        <label for="video_url" class="form-label">Video URL <span class="text-danger">*</span></label>
        <input type="url" name="video_url" id="video_url" class="form-control <?= isset($errors['video_url']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars($_POST['video_url'] ?? '') ?>" placeholder="YouTube, Facebook, or direct video URL">
        <?php if (isset($errors['video_url'])): ?>
          <div class="invalid-feedback"><?= htmlspecialchars($errors['video_url']) ?></div>
        <?php endif; ?>
        <div class="form-text">Supports YouTube, Facebook, or direct video URLs. Or upload a file below.</div>
      </div>

      <div class="mb-3">
        <label for="video_file" class="form-label">Upload Video File (Optional)</label>
        <input type="file" name="video_file" id="video_file" accept="video/mp4,video/webm,video/ogg,video/mov" class="form-control <?= isset($errors['video_file']) ? 'is-invalid' : '' ?>">
        <?php if (isset($errors['video_file'])): ?>
          <div class="invalid-feedback"><?= htmlspecialchars($errors['video_file']) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="thumbnail" class="form-label">Thumbnail (Optional)</label>
        <input type="file" name="thumbnail" id="thumbnail" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="form-control <?= isset($errors['thumbnail']) ? 'is-invalid' : '' ?>">
        <?php if (isset($errors['thumbnail'])): ?>
          <div class="invalid-feedback"><?= htmlspecialchars($errors['thumbnail']) ?></div>
        <?php endif; ?>
      </div>

      <div class="form-actions d-flex justify-content-end gap-2">
        <a href="/backend/dashboard/experiences/index.php" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">Create Experience</button>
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
    z-index: 1051;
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
    from { opacity: 0; }
    to { opacity: 1; }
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
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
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
// Form submission with loading overlay
document.getElementById('experience-form').addEventListener('submit', function(e) {
    const form = this;
    const overlay = document.getElementById('form-loading-overlay');
    
    if (!form.checkValidity()) {
        form.reportValidity();
        return;
    }
    
    overlay.style.display = 'flex';
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
