<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']);

$pageTitle = 'Add Highlight';
$repository = new HighlightsRepository(Database::connection());
$errors = [];

$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

// Valid image extensions
function isValidExtension(string $fileName, array $allowedExtensions): bool {
    $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    return in_array($ext, $allowedExtensions, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $displayOrder = (int)($_POST['display_order'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $imagePath = '';

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    // ---------------------------
    //  FILE UPLOAD (Extension Only)
    // ---------------------------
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
            $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $uniqueFileName = uniqid('highlight_', true) . '.' . $ext;
            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($file['tmp_name'], $targetPath)) {
                $imagePath = '/backend/dashboard/uploads/' . $uniqueFileName;
            } else {
                $errors['image'] = 'Failed to upload image.';
            }
        }

    } else {
        $errors['image'] = 'Please select an image.';
    }

    // ---------------------------
    //  SAVE
    // ---------------------------
    if (!$errors && $imagePath !== '') {

        $record = $repository->create([
            'title' => $title,
            'description' => $description !== '' ? $description : null,
            'image_path' => $imagePath,
            'display_order' => $displayOrder,
            'is_active' => $isActive
        ]);

        // Log the action
        require_once __DIR__ . '/../../api/LogService.php';
        $recordId = isset($record['id']) ? (int)$record['id'] : null;
        LogService::logCreate('highlights', $recordId);

        setFlash('success', 'Highlight created successfully.');
        header('Location: /backend/dashboard/highlights/index.php');
        exit;
    }
}

require __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-star-fill me-2" style="color: var(--primary-color);"></i>Add New Highlight</h2>
  </div>
  <a href="/backend/dashboard/highlights/index.php" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-2"></i>Back to list
  </a>
</div>

<div class="card form-card position-relative">

  <div id="form-loading-overlay" class="form-loading-overlay" style="display: none;">
    <div class="loading-content">
      <div class="loading-spinner">
        <div class="spinner-ring"></div>
        <div class="spinner-ring"></div>
        <div class="spinner-ring"></div>
        <div class="spinner-ring"></div>
      </div>
      <p class="loading-text mt-4">Creating Highlight...</p>
      <p class="loading-subtext">Please wait while we process your request</p>
    </div>
  </div>

  <div class="card-body">

    <form method="post" enctype="multipart/form-data" id="highlight-form">

      <div class="mb-3">
        <label class="form-label">Title</label>
        <input type="text" name="title" class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>" 
               value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
        <?php if (isset($errors['title'])): ?>
            <div class="invalid-feedback"><?= htmlspecialchars($errors['title']) ?></div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label class="form-label">Description</label>
        <textarea name="description" class="form-control" rows="4"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
      </div>

      <div class="row">
        <div class="col-md-6 mb-3">
          <label class="form-label">Display Order</label>
          <input type="number" name="display_order" class="form-control" 
                 value="<?= htmlspecialchars($_POST['display_order'] ?? '0') ?>">
        </div>
        <div class="col-md-6 mb-3">
          <label class="form-label">Status</label>
          <div class="form-check form-switch">
            <input class="form-check-input" type="checkbox" name="is_active" checked>
            <label class="form-check-label">Active</label>
          </div>
        </div>
      </div>

      <div class="mb-3">
        <label for="image" class="form-label">Upload Image</label>
        <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
               class="form-control <?= isset($errors['image']) ? 'is-invalid' : '' ?>" required>
        <div class="form-text">Accepted: JPG, PNG, GIF, WebP. Max 20MB.</div>
        <?php if (isset($errors['image'])): ?>
            <div class="invalid-feedback d-block"><?= htmlspecialchars($errors['image']) ?></div>
        <?php endif; ?>
        <div id="image-preview" class="preview-container mt-3" style="display:none;">
          <p class="small text-muted mb-2"><i class="bi bi-image me-1"></i>Image Preview:</p>
          <img id="preview-img" src="" alt="Preview" class="img-thumbnail" style="max-width:300px; max-height:300px;">
        </div>
      </div>

      <div class="d-flex justify-content-end gap-2">
        <a href="/backend/dashboard/highlights/index.php" class="btn btn-outline-secondary">Cancel</a>
        <button class="btn btn-primary" type="submit">Create Highlight</button>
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
