<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']);

$repository = new GalleryRepository(Database::connection());
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('warning', 'Invalid gallery item selected.');
    header('Location: /backend/dashboard/gallery/index.php');
    exit;
}

$item = $repository->find($id);

if (!$item) {
    setFlash('warning', 'Gallery item not found.');
    header('Location: /backend/dashboard/gallery/index.php');
    exit;
}

$pageTitle = 'Edit Gallery Item';
$errors = [];

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

function isValidExtension(string $fileName, array $allowedExtensions): bool {
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    return in_array($ext, $allowedExtensions, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $path = $item['path'] ?? '';

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    $newImageUploaded = false;

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $fileName = $file['name'];
        $fileSize = $file['size'];

        $allowedExtensions = ['jpg','jpeg','png','gif','webp'];

        if (!isValidExtension($fileName, $allowedExtensions)) {
            $errors['image'] = 'Invalid file type. Allowed: JPG, JPEG, PNG, GIF, WebP.';
        } elseif ($fileSize > 20 * 1024 * 1024) {
            $errors['image'] = 'File size exceeds 20MB limit.';
        } else {
            $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
            $uniqueFileName = uniqid('gallery_', true) . '.' . $fileExtension;
            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $path = '/backend/dashboard/uploads/' . $uniqueFileName;
                $newImageUploaded = true;
            } else {
                $errors['image'] = 'Failed to upload file. Please try again.';
            }
        }
    }

    if (!$errors) {
        $updateData = [
            'title' => $title,
            'description' => $description !== '' ? $description : null,
        ];

        if ($newImageUploaded) {
            $updateData['path'] = $path;
        }

        $updated = $repository->update($id, $updateData);

        if ($updated) {
            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            LogService::logUpdate('gallery', $id);

            setFlash('success', 'Gallery item updated successfully.');
            header('Location: /backend/dashboard/gallery/index.php');
            exit;
        }

        setFlash('danger', 'Unable to update gallery item.');
    }

    $item['title'] = $title;
    $item['description'] = $description;
    if ($newImageUploaded) {
        $item['path'] = $path;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-images me-2" style="color: var(--primary-color);"></i>Edit Gallery Item</h2>
  </div>
  <a href="/backend/dashboard/gallery/index.php" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-2"></i>Back to list</a>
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
      <p class="loading-text mt-4">Updating Gallery Item...</p>
      <p class="loading-subtext">Please wait while we process your request</p>
    </div>
  </div>
  
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" id="gallery-form">
      <div class="mb-3">
        <label for="title" class="form-label">Title</label>
        <input type="text" name="title" id="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" value="<?= htmlspecialchars((string)$item['title']) ?>" required>
        <?php if (isset($errors['title'])): ?>
          <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="description" class="form-label">Description <span class="text-muted">(optional)</span></label>
        <textarea name="description" id="description" class="form-control" rows="4"><?= htmlspecialchars((string)$item['description']) ?></textarea>
      </div>

      <div class="mb-3">
        <label for="image" class="form-label">Upload New Image <span class="text-muted">(optional)</span></label>
        <?php if (!empty($item['path'])): ?>
          <div class="current-item-display mb-3">
            <p class="small text-muted mb-2"><i class="bi bi-image me-1"></i>Current Image:</p>
            <img src="<?= htmlspecialchars($item['path']) ?>" alt="<?= htmlspecialchars((string)$item['title']) ?>" class="img-thumbnail" style="max-width: 300px; max-height: 300px;">
            <p class="small text-muted mt-2 mb-0"><code><?= htmlspecialchars($item['path']) ?></code></p>
          </div>
        <?php endif; ?>

        <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>">
        <div class="form-text">Leave empty to keep current image. Max size 20MB.</div>
        <?php if (isset($errors['image'])): ?>
          <div class="invalid-feedback"><?= htmlspecialchars($errors['image']) ?></div>
        <?php endif; ?>

        <div id="image-preview" class="preview-container" style="display: none;">
          <p class="small text-muted mb-2"><i class="bi bi-image me-1"></i>New Image Preview:</p>
          <img id="preview-img" src="" alt="Preview" class="img-thumbnail" style="max-width: 300px; max-height: 300px;">
        </div>
      </div>

      <div class="form-actions d-flex justify-content-end gap-2">
        <a href="/backend/dashboard/gallery/index.php" class="btn btn-outline-secondary"><i class="bi bi-x-circle me-2"></i>Cancel</a>
        <button type="submit" class="btn btn-primary" id="submit-btn"><i class="bi bi-check-circle me-2"></i>Update</button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const imageInput = document.getElementById('image');
  const imagePreview = document.getElementById('image-preview');
  const previewImg = document.getElementById('preview-img');

  imageInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function(e) {
        previewImg.src = e.target.result;
        imagePreview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    } else {
      imagePreview.style.display = 'none';
    }
  });
  
  // Form submission with loading overlay
  document.getElementById('gallery-form').addEventListener('submit', function(e) {
    const form = this;
    const overlay = document.getElementById('form-loading-overlay');
    
    if (!form.checkValidity()) {
      form.reportValidity();
      return;
    }
    
    overlay.style.display = 'flex';
  });
});
</script>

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

<?php require __DIR__ . '/../includes/footer.php'; ?>
