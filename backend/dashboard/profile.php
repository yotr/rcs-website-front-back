<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

requireLogin();

require_once __DIR__ . '/../api/UserRepository.php';

$repository = new UserRepository(Database::connection());
$currentUser = currentUser();

if (!$currentUser) {
    setFlash('warning', 'Please sign in to continue.');
    header('Location: /backend/dashboard/login.php');
    exit;
}

// Get fresh user data
$user = $repository->find($currentUser['id']);

if (!$user) {
    setFlash('danger', 'User not found.');
    header('Location: /backend/dashboard/index.php');
    exit;
}

$pageTitle = 'My Profile';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    }

    if ($password !== '') {
        if (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters.';
        } elseif ($password !== $passwordConfirm) {
            $errors['password_confirm'] = 'Passwords do not match.';
        }
    }

    if (!$errors) {
        $updateData = [
            'name' => $name,
        ];

        // Only update password if provided
        if ($password !== '') {
            $updateData['password'] = $password;
        }

        try {
            $updated = $repository->update($user['id'], $updateData);

            if ($updated) {
                // Update session with new user data
                $_SESSION['user']['name'] = $updated['name'];
                
                setFlash('success', 'Profile updated successfully.');
                header('Location: /backend/dashboard/profile.php');
                exit;
            }

            setFlash('danger', 'Unable to update profile.');
        } catch (\Exception $e) {
            $errors['general'] = 'An error occurred while updating your profile. Please try again.';
        }
    }

    $user['name'] = $name;
}

require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-person-circle me-2" style="color: var(--primary-color);"></i>My Profile</h2>
    <p class="text-muted mb-0">Manage your account settings and personal information</p>
  </div>
</div>

<div class="row">
  <div class="col-lg-8">
    <div class="card form-card">
      <div class="card-body">
        <?php if (isset($errors['general'])): ?>
          <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
        <?php endif; ?>
        
        <form method="post">
          <div class="mb-3">
            <label for="name" class="form-label">Full Name</label>
            <input
              type="text"
              name="name"
              id="name"
              class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
              value="<?= htmlspecialchars((string)$user['name']) ?>"
              required
            />
            <?php if (isset($errors['name'])): ?>
              <div class="invalid-feedback">
                <?= htmlspecialchars($errors['name']) ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="mb-3">
            <label for="email" class="form-label">Email address</label>
            <input
              type="email"
              name="email"
              id="email"
              class="form-control"
              value="<?= htmlspecialchars((string)$user['email']) ?>"
              readonly
              disabled
              style="background-color: #e9ecef; cursor: not-allowed;"
            />
            <div class="form-text">
              <i class="bi bi-lock me-1"></i> Email address cannot be changed. Please contact an administrator if you need to update your email.
            </div>
          </div>

          <div class="form-section">
            <h5 class="mb-3"><i class="bi bi-shield-lock me-2"></i>Change Password</h5>
            <div class="mb-3">
              <label for="password" class="form-label">New Password <span class="text-muted">(leave empty to keep current)</span></label>
              <input
                type="password"
                name="password"
                id="password"
                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                minlength="6"
              />
              <?php if (isset($errors['password'])): ?>
                <div class="invalid-feedback">
                  <?= htmlspecialchars($errors['password']) ?>
                </div>
              <?php endif; ?>
              <div class="form-text">Leave empty to keep current password. Minimum 6 characters if changing.</div>
            </div>

            <div class="mb-3">
              <label for="password_confirm" class="form-label">Confirm New Password</label>
              <input
                type="password"
                name="password_confirm"
                id="password_confirm"
                class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
                minlength="6"
              />
              <?php if (isset($errors['password_confirm'])): ?>
                <div class="invalid-feedback">
                  <?= htmlspecialchars($errors['password_confirm']) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="form-actions d-flex justify-content-end gap-2">
            <a href="/backend/dashboard/index.php" class="btn btn-outline-secondary">
              <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
            </a>
            <button type="submit" class="btn btn-primary">
              <i class="bi bi-check-circle me-2"></i>Update Profile
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <div class="col-lg-4">
    <div class="card form-card">
      <div class="card-body">
        <h5 class="card-title mb-3"><i class="bi bi-info-circle me-2"></i>Account Information</h5>
        <div class="mb-3">
          <div class="d-flex align-items-center mb-3">
            <div class="rounded-circle text-white d-flex align-items-center justify-content-center fw-bold me-3" style="width: 60px; height: 60px; font-size: 1.5rem; background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));">
              <?= strtoupper(substr($user['name'] ?? 'U', 0, 1)) ?>
            </div>
            <div>
              <div class="fw-medium"><?= htmlspecialchars($user['name']) ?></div>
              <div class="small text-muted"><?= htmlspecialchars($user['email']) ?></div>
            </div>
          </div>
        </div>
        <div class="mb-2">
          <span class="text-muted small">Role:</span>
          <span class="badge bg-danger ms-2"><?= ucfirst($user['role']) ?></span>
        </div>
        <?php 
        $createdAt = $user['created_at'] ?? null;
        $updatedAt = $user['updated_at'] ?? null;
        ?>
        <?php if ($createdAt && is_string($createdAt)): ?>
        <div class="mb-2">
          <span class="text-muted small">Member since:</span>
          <div class="fw-medium"><?= date('F j, Y', strtotime($createdAt)) ?></div>
        </div>
        <?php endif; ?>
        <?php if ($updatedAt && is_string($updatedAt)): ?>
        <div>
          <span class="text-muted small">Last updated:</span>
          <div class="fw-medium"><?= date('F j, Y', strtotime($updatedAt)) ?></div>
        </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/includes/footer.php'; ?>

