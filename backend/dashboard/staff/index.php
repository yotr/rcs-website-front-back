<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();

$user = currentUser();

// Redirect non-staff users to regular dashboard
if (!isset($user['is_staff']) || !(bool)$user['is_staff']) {
    header('Location: /backend/dashboard/index.php');
    exit;
}

$pageTitle = 'Staff Dashboard';

// Get teacher data if linked
$teacher = null;
if (isset($user['teacher_id']) && $user['teacher_id'] !== null) {
    require_once __DIR__ . '/../../api/TeacherRepository.php';
    $teacherRepository = new TeacherRepository(Database::connection());
    $teacher = $teacherRepository->find((int)$user['teacher_id']);
}

require __DIR__ . '/../includes/header.php';
?>
<style>
  .welcome-hero {
    background: linear-gradient(135deg, var(--primary-color) 0%, var(--secondary-color) 100%);
    color: white;
    padding: 3rem 2rem;
    border-radius: 16px;
    margin-bottom: 2rem;
    position: relative;
    overflow: hidden;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.15);
  }

  .welcome-hero::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 200%;
    height: 200%;
    background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
    animation: pulse 4s ease-in-out infinite;
  }

  @keyframes pulse {
    0%, 100% { transform: scale(1); opacity: 0.5; }
    50% { transform: scale(1.1); opacity: 0.8; }
  }

  .welcome-title {
    font-size: 2.5rem;
    font-weight: 700;
    margin-bottom: 0.5rem;
    position: relative;
    z-index: 1;
    animation: slideInDown 0.8s ease-out;
  }

  @keyframes slideInDown {
    from {
      opacity: 0;
      transform: translateY(-30px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .welcome-subtitle {
    font-size: 1.25rem;
    opacity: 0.95;
    position: relative;
    z-index: 1;
    animation: slideInUp 0.8s ease-out 0.2s both;
  }

  @keyframes slideInUp {
    from {
      opacity: 0;
      transform: translateY(30px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .staff-card {
    background: #fff;
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    height: 100%;
    position: relative;
  }

  .staff-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
    transform: scaleX(0);
    transform-origin: left;
    transition: transform 0.3s ease;
  }

  .staff-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  }

  .staff-card:hover::before {
    transform: scaleX(1);
  }

  .staff-card .card-body {
    padding: 2rem;
  }

  .staff-icon {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 2rem;
    margin-bottom: 1.5rem;
    background: linear-gradient(135deg, rgba(173, 29, 55, 0.1), rgba(33, 52, 103, 0.1));
    color: var(--primary-color);
    transition: all 0.3s ease;
  }

  .staff-card:hover .staff-icon {
    transform: scale(1.1) rotate(5deg);
  }

  .staff-card-title {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.75rem;
  }

  .staff-card-description {
    font-size: 1rem;
    color: var(--text-muted);
    line-height: 1.6;
    margin-bottom: 1.5rem;
  }

  .staff-link {
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 500;
    font-size: 0.95rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
  }

  .staff-link:hover {
    color: var(--primary-dark);
    transform: translateX(4px);
  }

  .profile-preview {
    background: linear-gradient(135deg, #fff 0%, #f8f9fc 100%);
    border: 1px solid rgba(0, 0, 0, 0.05);
    border-radius: 12px;
    padding: 2rem;
    text-align: center;
  }

  .profile-avatar {
    width: 120px;
    height: 120px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid var(--primary-color);
    margin: 0 auto 1.5rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  }

  .profile-name {
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
  }

  .profile-title {
    font-size: 1.1rem;
    color: var(--primary-color);
    margin-bottom: 1rem;
    font-weight: 500;
  }

  .profile-email {
    font-size: 0.95rem;
    color: var(--text-muted);
    margin-bottom: 1.5rem;
  }
</style>

<div class="welcome-hero">
  <h1 class="welcome-title">
    Welcome, <?= htmlspecialchars($user['name']) ?>! 👋
  </h1>
  <p class="welcome-subtitle">
    <?php if ($teacher): ?>
      <?= htmlspecialchars($teacher['title']) ?> | Staff & Teacher Portal
    <?php elseif (isset($user['title']) && $user['title']): ?>
      <?= htmlspecialchars($user['title']) ?> | Staff Portal
    <?php else: ?>
      Staff & Teacher Portal
    <?php endif; ?>
  </p>
</div>

<div class="row g-4">
  <?php if ($teacher): ?>
    <div class="col-md-4">
      <div class="profile-preview">
        <?php if ($teacher['picture']): ?>
          <img src="<?= htmlspecialchars($teacher['picture']) ?>" alt="<?= htmlspecialchars($teacher['name']) ?>" class="profile-avatar">
        <?php else: ?>
          <div class="profile-avatar" style="background: linear-gradient(135deg, var(--primary-color), var(--secondary-color)); display: flex; align-items: center; justify-content: center; color: white; font-size: 3rem; font-weight: bold;">
            <?= strtoupper(substr($teacher['name'], 0, 1)) ?>
          </div>
        <?php endif; ?>
        <h3 class="profile-name"><?= htmlspecialchars($teacher['name']) ?></h3>
        <p class="profile-title"><?= htmlspecialchars($teacher['title']) ?></p>
        <p class="profile-email"><?= htmlspecialchars($teacher['email']) ?></p>
        <a href="/backend/dashboard/staff/profile.php" class="btn btn-primary">
          <i class="bi bi-person-circle me-2"></i>View & Edit Profile
        </a>
      </div>
    </div>
  <?php endif; ?>

  <div class="<?= $teacher ? 'col-md-8' : 'col-12' ?>">
    <div class="row g-4">
      <div class="col-md-6">
        <div class="staff-card">
          <div class="card-body">
            <div class="staff-icon">
              <i class="bi bi-person-circle"></i>
            </div>
            <h3 class="staff-card-title">My Profile</h3>
            <p class="staff-card-description">
              View and update your personal information, including your name, email, and professional details.
            </p>
            <a href="/backend/dashboard/staff/profile.php" class="staff-link">
              Manage Profile <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>

      <div class="col-md-6">
        <div class="staff-card">
          <div class="card-body">
            <div class="staff-icon">
              <i class="bi bi-info-circle"></i>
            </div>
            <h3 class="staff-card-title">About This Portal</h3>
            <p class="staff-card-description">
              This is your dedicated staff and teacher portal. Here you can manage your profile information and access resources specific to your role.
            </p>
            <a href="/backend/dashboard/staff/profile.php" class="staff-link">
              Learn More <i class="bi bi-arrow-right"></i>
            </a>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

