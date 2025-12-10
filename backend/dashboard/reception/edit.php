<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireAnyRole(['admin', 'editor']);

$repository = new ReceptionRepository(Database::connection());
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    setFlash('warning', 'Invalid reception staff selected.');
    header('Location: /backend/dashboard/reception/index.php');
    exit;
}

$item = $repository->find($id);

if (!$item) {
    setFlash('warning', 'Reception staff not found.');
    header('Location: /backend/dashboard/reception/index.php');
    exit;
}

$pageTitle = 'Edit Reception Staff';
$errors = [];

// Create uploads directory if it doesn't exist
$uploadDir = __DIR__ . '/../uploads/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $oldPicture = $item['picture'] ?? '';
    $picture = $oldPicture; // Keep old picture by default

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    }

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    if ($email === '') {
        $errors['email'] = 'Email is required.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Invalid email format.';
    }

    // Handle file upload if new picture is provided
    if (isset($_FILES['picture']) && $_FILES['picture']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['picture'];
        $fileName = $file['name'];
        $fileTmpName = $file['tmp_name'];
        $fileSize = $file['size'];

        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        $fileType = mime_content_type($fileTmpName);

        if (!in_array($fileType, $allowedTypes, true)) {
            $errors['picture'] = 'Invalid file type. Please upload a JPEG, PNG, GIF, or WebP image.';
        } elseif ($fileSize > 20 * 1024 * 1024) { // 20MB limit
            $errors['picture'] = 'File size exceeds 20MB limit.';
        } else {
            // Generate unique filename
            $fileExtension = pathinfo($fileName, PATHINFO_EXTENSION);
            $uniqueFileName = uniqid('reception_', true) . '.' . $fileExtension;
            $targetPath = $uploadDir . $uniqueFileName;

            if (move_uploaded_file($fileTmpName, $targetPath)) {
                $picture = '/backend/dashboard/uploads/' . $uniqueFileName;
            } else {
                $errors['picture'] = 'Failed to upload file. Please try again.';
            }
        }
    }

    if (!$errors) {
        $updateData = [
            'name' => $name,
            'title' => $title,
            'email' => $email,
            'picture' => $picture,
        ];

        $updated = $repository->update($id, $updateData);

        if ($updated) {
            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            LogService::logUpdate('reception', $id);

            setFlash('success', 'Reception staff updated successfully.');
            header('Location: /backend/dashboard/reception/index.php');
            exit;
        } else {
            $errors['general'] = 'Failed to update reception staff. Please try again.';
        }
    }
}

// Use POST data if available, otherwise use existing item data
$name = $_POST['name'] ?? $item['name'];
$title = $_POST['title'] ?? $item['title'];
$email = $_POST['email'] ?? $item['email'];
$picture = $item['picture'] ?? '';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-telephone-forward me-2" style="color: var(--primary-color);"></i>Edit reception staff</h2>
  </div>
  <a href="/backend/dashboard/reception/index.php" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-2"></i>Back to list
  </a>
</div>

<?php if (isset($errors['general'])): ?>
<div class="alert alert-danger">
  <?= htmlspecialchars($errors['general']) ?>
</div>
<?php endif; ?>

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
      <p class="loading-text mt-4">Updating Reception...</p>
      <p class="loading-subtext">Please wait while we process your request</p>
    </div>
  </div>
  
  <div class="card-body">
    <form method="post" enctype="multipart/form-data" id="reception-form">
      <div class="mb-3">
        <label for="name" class="form-label">Name</label>
        <input
          type="text"
          name="name"
          id="name"
          class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
          value="<?= htmlspecialchars($name) ?>"
          required
        />
        <?php if (isset($errors['name'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['name']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="title" class="form-label">Title</label>
        <input
          type="text"
          name="title"
          id="title"
          class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
          value="<?= htmlspecialchars($title) ?>"
          placeholder="e.g., Receptionist, Front Desk"
          required
        />
        <?php if (isset($errors['title'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['title']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Email</label>
        <input
          type="email"
          name="email"
          id="email"
          class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
          value="<?= htmlspecialchars($email) ?>"
          required
        />
        <?php if (isset($errors['email'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['email']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="picture" class="form-label">Upload Picture</label>
        <?php if ($picture): ?>
        <div class="mb-2">
          <p class="small text-muted mb-1">Current picture:</p>
          <img src="<?= htmlspecialchars($picture) ?>" alt="Current picture" class="img-thumbnail" style="max-width: 200px; max-height: 200px;" />
        </div>
        <p class="small text-muted">Upload a new picture to replace the current one (optional):</p>
        <?php endif; ?>
        <input
          type="file"
          name="picture"
          id="picture"
          accept="image/jpeg,image/jpg,image/png,image/gif,image/webp"
          class="form-control <?= isset($errors['picture']) ? 'is-invalid' : '' ?>"
          <?= !$picture ? 'required' : '' ?>
        />
        <div class="form-text">Accepted formats: JPEG, PNG, GIF, WebP. Maximum file size: 20MB</div>
        <?php if (isset($errors['picture'])): ?>
          <div class="invalid-feedback d-block">
            <?= htmlspecialchars($errors['picture']) ?>
          </div>
        <?php endif; ?>
        
        <!-- Picture Preview -->
        <div id="picture-preview" class="preview-container mt-3" style="display: none;">
          <p class="small text-muted mb-2"><i class="bi bi-image me-1"></i>New Picture Preview:</p>
          <img id="preview-img" src="" alt="Preview" class="img-thumbnail" style="max-width: 300px; max-height: 300px;" />
        </div>
      </div>

      <div class="form-actions d-flex justify-content-end gap-2">
        <a href="/backend/dashboard/reception/index.php" class="btn btn-outline-secondary">
          <i class="bi bi-x-circle me-2"></i>Cancel
        </a>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-circle me-2"></i>Update
        </button>
      </div>
    </form>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
  const pictureInput = document.getElementById('picture');
  const picturePreview = document.getElementById('picture-preview');
  const previewImg = document.getElementById('preview-img');

  // Show preview when file is selected
  pictureInput.addEventListener('change', function(e) {
    const file = e.target.files[0];
    if (file) {
      const reader = new FileReader();
      reader.onload = function(e) {
        previewImg.src = e.target.result;
        picturePreview.style.display = 'block';
      };
      reader.readAsDataURL(file);
    }
  });
  
  // Form submission with loading overlay
  document.getElementById('reception-form').addEventListener('submit', function(e) {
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

