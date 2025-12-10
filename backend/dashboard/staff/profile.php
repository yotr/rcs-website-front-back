<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();

$user = currentUser();

// Redirect non-staff users
if (!isset($user['is_staff']) || !(bool)$user['is_staff']) {
    header('Location: /backend/dashboard/index.php');
    exit;
}

require_once __DIR__ . '/../../api/TeacherRepository.php';

$teacherRepository = new TeacherRepository(Database::connection());
$teacher = null;

if (isset($user['teacher_id']) && $user['teacher_id'] !== null) {
    $teacher = $teacherRepository->find((int)$user['teacher_id']);
}

if (!$teacher) {
    setFlash('warning', 'No teacher profile found. Please contact an administrator.');
    header('Location: /backend/dashboard/staff/index.php');
    exit;
}

$pageTitle = 'My Profile';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $title = trim((string)($_POST['title'] ?? ''));
    $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $nationality = isset($_POST['nationality']) && $_POST['nationality'] !== '' ? trim((string)$_POST['nationality']) : null;

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    }

    if ($title === '') {
        $errors['title'] = 'Title is required.';
    }

    if (!$email) {
        $errors['email'] = 'Please provide a valid email address.';
    }

    if (!$errors && $email !== false) {
        $updateData = [
            'name' => $name,
            'title' => $title,
            'email' => $email,
        ];

        if ($nationality !== null) {
            $updateData['nationality'] = $nationality;
        }

        try {
            $updated = $teacherRepository->update($teacher['id'], $updateData);

            if ($updated) {
                setFlash('success', 'Profile updated successfully.');
                // Reload teacher data
                $teacher = $teacherRepository->find($teacher['id']);
            } else {
                setFlash('danger', 'Unable to update profile.');
            }
        } catch (\Exception $e) {
            $errors['general'] = 'An error occurred while updating your profile. Please try again.';
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<style>
  .profile-header {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 2rem;
    text-align: center;
  }

  .profile-avatar-large {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    object-fit: cover;
    border: 5px solid white;
    margin: 0 auto 1.5rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
    display: block;
  }

  .profile-avatar-placeholder {
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(255, 255, 255, 0.3), rgba(255, 255, 255, 0.1));
    border: 5px solid white;
    margin: 0 auto 1.5rem;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 4rem;
    font-weight: bold;
    color: white;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
  }

  .profile-name-large {
    font-size: 2rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
  }

  .profile-title-large {
    font-size: 1.25rem;
    opacity: 0.95;
    margin-bottom: 0.5rem;
  }

  .profile-email-large {
    font-size: 1rem;
    opacity: 0.9;
  }

  .info-note {
    background: linear-gradient(135deg, rgba(173, 29, 55, 0.05) 0%, rgba(33, 52, 103, 0.05) 100%);
    border-left: 4px solid var(--primary-color);
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1.5rem;
  }

  .info-note i {
    color: var(--primary-color);
    margin-right: 0.5rem;
  }
</style>

<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-person-circle me-2" style="color: var(--primary-color);"></i>My Profile</h2>
  </div>
  <a href="/backend/dashboard/staff/index.php" class="btn btn-outline-secondary">
    <i class="bi bi-arrow-left me-2"></i>Back to Dashboard
  </a>
</div>

<div class="profile-header">
  <?php if ($teacher['picture']): ?>
    <img src="<?= htmlspecialchars($teacher['picture']) ?>" alt="<?= htmlspecialchars($teacher['name']) ?>" class="profile-avatar-large">
  <?php else: ?>
    <div class="profile-avatar-placeholder">
      <?= strtoupper(substr($teacher['name'], 0, 1)) ?>
    </div>
  <?php endif; ?>
  <h2 class="profile-name-large"><?= htmlspecialchars($teacher['name']) ?></h2>
  <p class="profile-title-large"><?= htmlspecialchars($teacher['title']) ?></p>
  <p class="profile-email-large"><?= htmlspecialchars($teacher['email']) ?></p>
</div>

<div class="card form-card">
  <div class="card-body">
    <div class="info-note">
      <i class="bi bi-info-circle"></i>
      <strong>Note:</strong> You can update your profile information below. The profile picture can only be changed by an administrator.
    </div>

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
          value="<?= htmlspecialchars($teacher['name']) ?>"
          required
          autofocus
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
          value="<?= htmlspecialchars($teacher['title']) ?>"
          required
          placeholder="e.g., Math Teacher, Science Specialist"
        />
        <?php if (isset($errors['title'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['title']) ?>
          </div>
        <?php endif; ?>
        <div class="form-text">Your professional title or position.</div>
      </div>

      <div class="mb-3">
        <label for="email" class="form-label">Email Address</label>
        <input
          type="email"
          name="email"
          id="email"
          class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
          value="<?= htmlspecialchars($teacher['email']) ?>"
          required
        />
        <?php if (isset($errors['email'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['email']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="nationality" class="form-label">Nationality <span class="text-muted">(Optional)</span></label>
        <input
          type="text"
          name="nationality"
          id="nationality"
          class="form-control"
          value="<?= htmlspecialchars($teacher['nationality'] ?? '') ?>"
          placeholder="e.g., American, British, Egyptian"
        />
        <div class="form-text">Your nationality (optional).</div>
      </div>

      <div class="mb-3">
        <label class="form-label">Profile Picture</label>
        <div class="p-3 border rounded" style="background: #f8f9fa;">
          <?php if ($teacher['picture']): ?>
            <img src="<?= htmlspecialchars($teacher['picture']) ?>" alt="Profile Picture" class="img-thumbnail" style="max-width: 200px; max-height: 200px;">
          <?php else: ?>
            <div class="text-muted">
              <i class="bi bi-image me-2"></i>No profile picture uploaded
            </div>
          <?php endif; ?>
          <div class="form-text mt-2">
            <i class="bi bi-lock me-1"></i> Profile picture can only be changed by an administrator.
          </div>
        </div>
      </div>

      <div class="form-actions d-flex justify-content-end gap-2">
        <a href="/backend/dashboard/staff/index.php" class="btn btn-outline-secondary">
          <i class="bi bi-x-circle me-2"></i>Cancel
        </a>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-circle me-2"></i>Update Profile
        </button>
      </div>
    </form>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

