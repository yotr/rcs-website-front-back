<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']);

$repository = new HighlightsRepository(Database::connection());
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('warning', 'Invalid highlight selected.');
    header('Location: /backend/dashboard/highlights/index.php');
    exit;
}

$item = $repository->find($id);
if (!$item) {
    setFlash('warning', 'Highlight not found.');
    header('Location: /backend/dashboard/highlights/index.php');
    exit;
}

$pageTitle = 'Edit Highlight';
$errors = [];

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// validate by extension only (cpanel safe)
function isValidExtension(string $fileName, array $allowedExtensions): bool {
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    return in_array($ext, $allowedExtensions, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $displayOrder = (int)($_POST['display_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;

    $imagePath = $item['image_path']; // keep old image by default
    $newImageUploaded = false;

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    // --------------------------
    // FILE UPLOAD (extension only)
    // --------------------------
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {

        $file = $_FILES['image'];
        $allowedExtensions = ['jpg','jpeg','png','gif','webp'];

        if (!isValidExtension($file['name'], $allowedExtensions)) {
            $errors['image'] = 'Invalid file type. Allowed: JPG, JPEG, PNG, GIF, WebP.';
        } elseif ($file['size'] > 20 * 1024 * 1024) {
            $errors['image'] = 'Image cannot exceed 20MB.';
        } else {

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $uniqueFileName = uniqid('highlight_', true) . '.' . $ext;

            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $imagePath = '/backend/dashboard/uploads/' . $uniqueFileName;
                $newImageUploaded = true;
            } else {
                $errors['image'] = 'Failed to upload image.';
            }
        }
    }

    // --------------------------
    // SAVE CHANGES
    // --------------------------
    if (!$errors) {

        // delete old image ONLY if a new one was uploaded
        if ($newImageUploaded && !empty($item['image_path'])) {
            $oldFile = basename($item['image_path']);
            $oldPath = $uploadDir . $oldFile;
            if (file_exists($oldPath)) @unlink($oldPath);
        }

        $updateData = [
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'display_order' => $displayOrder,
            'is_active' => $isActive,
        ];

        if ($newImageUploaded) {
            $updateData['image_path'] = $imagePath;
        }

        $updated = $repository->update($id, $updateData);
        if ($updated !== null) {
            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            LogService::logUpdate('highlights', $id);

            setFlash('success', 'Highlight updated successfully.');
            header('Location: /backend/dashboard/highlights/index.php');
            exit;
        }

        setFlash('danger', 'Unable to update highlight.');
    }

    // update displayed fields if error
    $item['title'] = $title;
    $item['description'] = $description;
    $item['display_order'] = $displayOrder;
    $item['is_active'] = $isActive;

    if ($newImageUploaded) {
        $item['image_path'] = $imagePath;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-star-fill me-2" style="color: var(--primary-color);"></i>Edit Highlight</h2>
  </div>
  <a href="/backend/dashboard/highlights/index.php" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-2"></i>Back to list
  </a>
</div>

<div class="card form-card position-relative">

  <div id="form-loading-overlay" class="form-loading-overlay" style="display:none;">
    <div class="loading-content">
        <div class="loading-spinner">
          <div class="spinner-ring"></div>
          <div class="spinner-ring"></div>
          <div class="spinner-ring"></div>
          <div class="spinner-ring"></div>
        </div>
        <p class="loading-text mt-4">Updating Highlight...</p>
        <p class="loading-subtext">Please wait while we process your request</p>
    </div>
  </div>

  <div class="card-body">

    <form method="post" enctype="multipart/form-data" id="highlight-form">

      <div class="mb-3">
        <label for="title" class="form-label">Title <span class="text-danger">*</span></label>
        <input type="text" name="title" id="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
               value="<?= htmlspecialchars((string)$item['title']) ?>" required>
        <?php if (isset($errors['title'])): ?>
          <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="description" class="form-label">Description</label>
        <textarea name="description" id="description" class="form-control" rows="4"><?= htmlspecialchars((string)($item['description'] ?? '')) ?></textarea>
      </div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label for="display_order" class="form-label">Display Order</label>
          <input type="number" name="display_order" id="display_order" class="form-control" 
                 value="<?= htmlspecialchars((string)($item['display_order'] ?? '0')) ?>">
        </div>

        <div class="col-md-6 mb-3">
          <label class="form-label">Status</label>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                   <?= $item['is_active'] ? 'checked' : '' ?>>
            <label class="form-check-label" for="is_active">Active</label>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label class="form-label">Current Image</label>
        <?php if (!empty($item['image_path'])): ?>
          <div class="current-item-display mb-3">
            <p class="small text-muted mb-2"><i class="bi bi-image me-1"></i>Current Image:</p>
            <img src="<?= htmlspecialchars($item['image_path']) ?>" class="img-thumbnail" style="max-width:300px; max-height:300px;">
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="image" class="form-label">Upload New Image (optional)</label>
        <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp" class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>">
        <div class="form-text">Leave empty to keep current image. Accepted: JPG, PNG, GIF, WebP. Max 20MB.</div>
        <?php if (isset($errors['image'])): ?>
          <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['image']) ?></div>
        <?php endif; ?>
        <div id="image-preview" class="preview-container mt-3" style="display:none;">
          <p class="small text-muted mb-2">New Image Preview:</p>
          <img id="preview-img" src="" alt="Preview" class="img-thumbnail" style="max-width:300px; max-height:300px;">
        </div>
      </div>

      <div class="d-flex justify-content-end gap-2 mt-4">
        <a href="/backend/dashboard/highlights/index.php" class="btn btn-outline-secondary">Cancel</a>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-circle me-2"></i>Update Highlight
        </button>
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
document.addEventListener('DOMContentLoaded', function() {
    // Image preview
    const imageInput = document.getElementById('image');
    if (imageInput) {
        imageInput.addEventListener('change', function(e){
            const file = e.target.files[0];
            if(file){
                const reader = new FileReader();
                reader.onload = function(e){
                    const preview = document.getElementById('image-preview');
                    const img = document.getElementById('preview-img');
                    if (preview && img) {
                        img.src = e.target.result;
                        preview.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            } else {
                const preview = document.getElementById('image-preview');
                if (preview) {
                    preview.style.display = 'none';
                }
            }
        });
    }

    // Form submission with loading overlay
    const form = document.getElementById('highlight-form');
    if (form) {
        form.addEventListener('submit', function(e) {
            const overlay = document.getElementById('form-loading-overlay');
            
            // Check if form is valid before showing loading
            if (!form.checkValidity()) {
                form.reportValidity();
                return;
            }
            
            // Show loading overlay
            if (overlay) {
                overlay.style.display = 'flex';
            }
        });
    }
});
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
