<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireRole('admin'); // Only admin can create users

require_once __DIR__ . '/../../api/UserRepository.php';
require_once __DIR__ . '/../../api/TeacherRepository.php';

$pageTitle = 'Add User';
$repository = new UserRepository(Database::connection());
$teacherRepository = new TeacherRepository(Database::connection());
$teachers = $teacherRepository->getAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = (string)($_POST['password'] ?? '');
    $passwordConfirm = (string)($_POST['password_confirm'] ?? '');
    $role = trim((string)($_POST['role'] ?? 'viewer'));
    $banned = isset($_POST['banned']) ? (bool)$_POST['banned'] : false;
    $isStaff = isset($_POST['is_staff']) ? (bool)$_POST['is_staff'] : false;
    $teacherId = isset($_POST['teacher_id']) && $_POST['teacher_id'] !== '' ? (int)$_POST['teacher_id'] : null;
    $title = isset($_POST['title']) ? trim((string)$_POST['title']) : null;

    if ($name === '') {
        $errors['name'] = 'Name is required.';
    }

    if (!$email) {
        $errors['email'] = 'Please provide a valid email address.';
    } elseif ($repository->emailExists($email)) {
        $errors['email'] = 'This email address is already registered.';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required.';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters.';
    }

    if ($passwordConfirm === '') {
        $errors['password_confirm'] = 'Please confirm your password.';
    } elseif ($password !== $passwordConfirm) {
        $errors['password_confirm'] = 'Passwords do not match.';
    }

    if (!in_array($role, ['admin', 'editor', 'viewer'], true)) {
        $errors['role'] = 'Invalid role selected.';
    }

    if (!$errors && $email !== false) {
        try {
            $user = $repository->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'role' => $role,
                'banned' => $banned,
                'is_staff' => $isStaff,
                'teacher_id' => $teacherId,
                'title' => $title,
            ]);

            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            $recordId = isset($user['id']) ? (int)$user['id'] : null;
            LogService::logCreate('users', $recordId);

            setFlash('success', 'User created successfully.');
            header('Location: /backend/dashboard/users/index.php');
            exit;
        } catch (\Exception $e) {
            $errors['general'] = 'An error occurred while creating the user. Please try again.';
        }
    }
}

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-people me-2" style="color: var(--primary-color);"></i>Add new user</h2>
  </div>
  <a href="/backend/dashboard/users/index.php" class="btn btn-outline-secondary">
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
      <p class="loading-text mt-4">Creating User...</p>
      <p class="loading-subtext">Please wait while we process your request</p>
    </div>
  </div>
  
  <div class="card-body">
    <?php if (isset($errors['general'])): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($errors['general']) ?></div>
    <?php endif; ?>
    
    <form method="post" id="user-form">
      <div class="mb-3">
        <label for="name" class="form-label">Full Name</label>
        <input
          type="text"
          name="name"
          id="name"
          class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
          value="<?= htmlspecialchars((string)($_POST['name'] ?? '')) ?>"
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
        <label for="email" class="form-label">Email address</label>
        <input
          type="email"
          name="email"
          id="email"
          class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
          value="<?= htmlspecialchars((string)($_POST['email'] ?? '')) ?>"
          required
        />
        <?php if (isset($errors['email'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['email']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input
          type="password"
          name="password"
          id="password"
          class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
          required
          minlength="6"
        />
        <?php if (isset($errors['password'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['password']) ?>
          </div>
        <?php endif; ?>
        <div class="form-text">Password must be at least 6 characters long.</div>
      </div>

      <div class="mb-3">
        <label for="password_confirm" class="form-label">Confirm Password</label>
        <input
          type="password"
          name="password_confirm"
          id="password_confirm"
          class="form-control <?= isset($errors['password_confirm']) ? 'is-invalid' : '' ?>"
          required
          minlength="6"
        />
        <?php if (isset($errors['password_confirm'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['password_confirm']) ?>
          </div>
        <?php endif; ?>
      </div>

      <div class="mb-3">
        <label for="role" class="form-label">Role</label>
        <select
          name="role"
          id="role"
          class="form-select <?= isset($errors['role']) ? 'is-invalid' : '' ?>"
          required
        >
          <option value="viewer" <?= ($_POST['role'] ?? 'viewer') === 'viewer' ? 'selected' : '' ?>>Viewer</option>
          <option value="editor" <?= ($_POST['role'] ?? '') === 'editor' ? 'selected' : '' ?>>Editor</option>
          <option value="admin" <?= ($_POST['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
        </select>
        <?php if (isset($errors['role'])): ?>
          <div class="invalid-feedback">
            <?= htmlspecialchars($errors['role']) ?>
          </div>
        <?php endif; ?>
        <div class="form-text">Admin: Full access. Editor: Can manage content. Viewer: Read-only access.</div>
      </div>

      <div class="mb-3">
        <div class="form-check">
          <input
            type="checkbox"
            name="banned"
            id="banned"
            class="form-check-input"
            value="1"
            <?= isset($_POST['banned']) ? 'checked' : '' ?>
          />
          <label for="banned" class="form-check-label">Banned</label>
        </div>
        <div class="form-text">Check this to ban the user from accessing the system.</div>
      </div>

      <div class="mb-3">
        <div class="form-check">
          <input
            type="checkbox"
            name="is_staff"
            id="is_staff"
            class="form-check-input"
            value="1"
            <?= isset($_POST['is_staff']) ? 'checked' : '' ?>
            onchange="toggleStaffFields()"
          />
          <label for="is_staff" class="form-check-label">Is Staff/Teacher</label>
        </div>
        <div class="form-text">Check this if the user is a staff member or teacher.</div>
      </div>

      <div id="staff_fields" style="display: <?= isset($_POST['is_staff']) ? 'block' : 'none' ?>;">
        <div class="mb-3">
          <label for="teacher_id" class="form-label">Select Teacher <span class="text-muted">(Optional)</span></label>
          <select
            name="teacher_id"
            id="teacher_id"
            class="form-select"
          >
            <option value="">-- Select a teacher --</option>
            <?php foreach ($teachers as $teacher): ?>
              <option value="<?= $teacher['id'] ?>" <?= (isset($_POST['teacher_id']) && (int)$_POST['teacher_id'] === $teacher['id']) ? 'selected' : '' ?>>
                <?= htmlspecialchars($teacher['name']) ?> - <?= htmlspecialchars($teacher['title']) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <div class="form-text">Select the teacher record associated with this account (optional).</div>
        </div>

        <div class="mb-3">
          <label for="title" class="form-label">Title <span class="text-muted">(Optional)</span></label>
          <input
            type="text"
            name="title"
            id="title"
            class="form-control"
            value="<?= htmlspecialchars((string)($_POST['title'] ?? '')) ?>"
            placeholder="e.g., Math Teacher, Science Specialist"
          />
          <div class="form-text">Enter the staff member's title or position.</div>
        </div>
      </div>

      <div class="form-actions d-flex justify-content-end gap-2">
        <a href="/backend/dashboard/users/index.php" class="btn btn-outline-secondary">
          <i class="bi bi-x-circle me-2"></i>Cancel
        </a>
        <button type="submit" class="btn btn-primary">
          <i class="bi bi-check-circle me-2"></i>Create User
        </button>
      </div>
    </form>
  </div>
</div>

<script>
function toggleStaffFields() {
  const isStaff = document.getElementById('is_staff').checked;
  const staffFields = document.getElementById('staff_fields');
  staffFields.style.display = isStaff ? 'block' : 'none';
  if (!isStaff) {
    document.getElementById('teacher_id').value = '';
    document.getElementById('title').value = '';
  }
}

// Form submission with loading overlay
document.getElementById('user-form').addEventListener('submit', function(e) {
  const form = this;
  const overlay = document.getElementById('form-loading-overlay');
  
  if (!form.checkValidity()) {
    form.reportValidity();
    return;
  }
  
  overlay.style.display = 'flex';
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

