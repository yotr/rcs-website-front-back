<?php

declare(strict_types=1);

require_once __DIR__ . '/init.php';

requireLogin();

$user = currentUser();

// Redirect staff users to staff dashboard
if (isset($user['is_staff']) && (bool)$user['is_staff']) {
    header('Location: /backend/dashboard/staff/index.php');
    exit;
}

$pageTitle = 'Dashboard';
$galleryRepository = new GalleryRepository(Database::connection());
$galleryCount = count($galleryRepository->getAll());

$eventRepository = new EventRepository(Database::connection());
$eventCount = count($eventRepository->getAll());

$highlightsRepository = new HighlightsRepository(Database::connection());
$highlightsCount = count($highlightsRepository->getAll());

$experienceRepository = new ExperienceRepository(Database::connection());
$experienceCount = count($experienceRepository->getAll());

require_once __DIR__ . '/../api/UserRepository.php';
$userRepository = new UserRepository(Database::connection());
$userCount = count($userRepository->getAll());

$teacherRepository = new TeacherRepository(Database::connection());
$teacherCount = count($teacherRepository->getAll());

$leadershipRepository = new LeadershipRepository(Database::connection());
$leadershipCount = count($leadershipRepository->getAll());

$receptionRepository = new ReceptionRepository(Database::connection());
$receptionCount = count($receptionRepository->getAll());

// Get latest 5 activity logs
require_once __DIR__ . '/../api/LogRepository.php';
$logRepository = new LogRepository(Database::connection());
$latestLogs = $logRepository->all(1, 5)['data'];

require __DIR__ . '/includes/header.php';
?>
<style>
  .stat-card {
    background: #fff;
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    position: relative;
    height: 100%;
  }

  .stat-card::before {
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

  .stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  }

  .stat-card:hover::before {
    transform: scaleX(1);
  }

  .stat-card .card-body {
    padding: 1.75rem;
    position: relative;
  }

  .stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
  }

  .stat-card:hover .stat-icon {
    transform: scale(1.1) rotate(5deg);
  }

  .stat-number {
    font-size: 2.5rem;
    font-weight: 700;
    background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin: 0.5rem 0;
    line-height: 1.2;
  }

  .stat-title {
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 0.5rem;
  }

  .stat-description {
    font-size: 0.875rem;
    color: var(--text-muted);
    margin-bottom: 1rem;
    line-height: 1.5;
  }

  .stat-link {
    color: var(--primary-color);
    text-decoration: none;
    font-weight: 500;
    font-size: 0.9rem;
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    transition: all 0.3s ease;
  }

  .stat-link:hover {
    color: var(--primary-dark);
    transform: translateX(4px);
  }

  .stat-link i {
    transition: transform 0.3s ease;
  }

  .stat-link:hover i {
    transform: translateX(4px);
  }

  .quick-actions-card {
    background: #fff;
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    position: relative;
    height: 100%;
  }

  .quick-actions-card::before {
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

  .quick-actions-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
  }

  .quick-actions-card:hover::before {
    transform: scaleX(1);
  }

  .quick-actions-card .card-body {
    padding: 1.75rem;
    position: relative;
    display: flex;
    flex-direction: column;
    height: 100%;
  }

  .quick-actions-card h2 {
    font-size: 1rem;
    font-weight: 600;
    color: var(--text-dark);
    margin-bottom: 1rem;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .quick-actions-card .stat-icon {
    width: 56px;
    height: 56px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.5rem;
    margin-bottom: 1rem;
    transition: all 0.3s ease;
    background: linear-gradient(135deg, rgba(173, 29, 55, 0.1), rgba(173, 29, 55, 0.2));
    color: var(--primary-color);
  }

  .quick-actions-card:hover .stat-icon {
    transform: scale(1.1) rotate(5deg);
  }

  .quick-actions-list {
    flex: 1;
    list-style: none;
    padding: 0;
    margin: 0;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0.5rem;
    max-height: 400px;
    overflow-y: auto;
    padding-right: 0.5rem;
  }

  .quick-actions-list::-webkit-scrollbar {
    width: 6px;
  }

  .quick-actions-list::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
  }

  .quick-actions-list::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
  }

  .quick-actions-list::-webkit-scrollbar-thumb:hover {
    background: #555;
  }

  .quick-actions-list li {
    margin-bottom: 0;
  }

  @media (max-width: 992px) {
    .quick-actions-list {
      grid-template-columns: 1fr;
    }
  }

  .quick-actions-list a {
    color: var(--text-dark);
    text-decoration: none;
    padding: 0.625rem 0.875rem;
    border-radius: 8px;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    transition: all 0.2s ease;
    font-size: 0.9rem;
  }

  .quick-actions-list a:hover {
    background: rgba(173, 29, 55, 0.08);
    color: var(--primary-color);
    transform: translateX(4px);
    padding-left: 1.125rem;
  }

  .quick-actions-list a i {
    width: 20px;
    text-align: center;
    font-size: 0.875rem;
  }

  .quick-actions-list a.text-danger:hover {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
  }

  /* Activity Logs Section */
  .logs-section {
    margin-top: 2rem;
  }

  .logs-card {
    background: #fff;
    border: none;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    overflow: hidden;
    position: relative;
  }

  .logs-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, var(--primary-color), var(--secondary-color));
  }

  .logs-card .card-header {
    background: transparent;
    border-bottom: 1px solid var(--border-color);
    padding: 1.25rem 1.75rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
  }

  .logs-card .card-header h3 {
    font-size: 1.125rem;
    font-weight: 600;
    color: var(--text-dark);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .logs-card .card-header h3 i {
    color: var(--primary-color);
  }

  .logs-card .card-body {
    padding: 0;
  }

  .logs-table {
    margin: 0;
    width: 100%;
  }

  .logs-table thead {
    background: #f8f9fc;
  }

  .logs-table thead th {
    padding: 0.875rem 1.75rem;
    font-size: 0.75rem;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    border: none;
  }

  .logs-table tbody td {
    padding: 1rem 1.75rem;
    border-top: 1px solid #f0f0f0;
    vertical-align: middle;
    font-size: 0.875rem;
  }

  .logs-table tbody tr {
    transition: background-color 0.2s ease;
  }

  .logs-table tbody tr:hover {
    background-color: #f8f9fc;
  }

  .logs-table tbody tr:last-child td {
    border-bottom: none;
  }

  .log-user-info {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
  }

  .log-user-name {
    font-weight: 600;
    color: var(--text-dark);
  }

  .log-user-email {
    font-size: 0.75rem;
    color: var(--text-muted);
  }

  .log-date {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
  }

  .log-date-main {
    font-weight: 500;
    color: var(--text-dark);
  }

  .log-date-time {
    font-size: 0.75rem;
    color: var(--text-muted);
  }

  .log-action-badge {
    font-size: 0.75rem;
    padding: 0.375rem 0.75rem;
    border-radius: 6px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
  }

  .log-action-badge.create {
    background: rgba(40, 167, 69, 0.1);
    color: #28a745;
  }

  .log-action-badge.update {
    background: rgba(0, 123, 255, 0.1);
    color: #007bff;
  }

  .log-action-badge.delete {
    background: rgba(220, 53, 69, 0.1);
    color: #dc3545;
  }

  .log-table-name {
    font-weight: 500;
    color: var(--text-dark);
  }

  .log-record-id {
    font-family: 'Courier New', monospace;
    font-size: 0.8125rem;
    background: #f0f0f0;
    padding: 0.25rem 0.5rem;
    border-radius: 4px;
    color: var(--text-dark);
  }

  .logs-empty {
    text-align: center;
    padding: 3rem 1.75rem;
    color: var(--text-muted);
  }

  .logs-empty i {
    font-size: 3rem;
    margin-bottom: 1rem;
    opacity: 0.3;
  }

  @media (max-width: 768px) {
    .stat-number {
      font-size: 2rem;
    }

    .logs-table thead th,
    .logs-table tbody td {
      padding: 0.75rem 1rem;
    }
  }
</style>

<div class="row g-4">
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(173, 29, 55, 0.1), rgba(173, 29, 55, 0.2)); color: var(--primary-color);">
          <i class="bi bi-images"></i>
        </div>
        <h2 class="stat-title">Gallery Items</h2>
        <p class="stat-number" data-count="<?= $galleryCount ?>">0</p>
        <p class="stat-description">Total images currently published.</p>
        <a href="/backend/dashboard/gallery/index.php" class="stat-link">
          Manage gallery <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(33, 52, 103, 0.1), rgba(33, 52, 103, 0.2)); color: var(--secondary-color);">
          <i class="bi bi-star-fill"></i>
        </div>
        <h2 class="stat-title">Highlights</h2>
        <p class="stat-number" data-count="<?= $highlightsCount ?>">0</p>
        <p class="stat-description">Total carousel highlights.</p>
        <a href="/backend/dashboard/highlights/index.php" class="stat-link">
          Manage highlights <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(173, 29, 55, 0.1), rgba(173, 29, 55, 0.2)); color: var(--primary-color);">
          <i class="bi bi-calendar-event"></i>
        </div>
        <h2 class="stat-title">Events</h2>
        <p class="stat-number" data-count="<?= $eventCount ?>">0</p>
        <p class="stat-description">Total events published.</p>
        <a href="/backend/dashboard/events/index.php" class="stat-link">
          Manage events <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(33, 52, 103, 0.1), rgba(33, 52, 103, 0.2)); color: var(--secondary-color);">
          <i class="bi bi-play-circle"></i>
        </div>
        <h2 class="stat-title">Experiences</h2>
        <p class="stat-number" data-count="<?= $experienceCount ?>">0</p>
        <p class="stat-description">Total parent testimonial videos.</p>
        <a href="/backend/dashboard/experiences/index.php" class="stat-link">
          Manage experiences <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(173, 29, 55, 0.1), rgba(173, 29, 55, 0.2)); color: var(--primary-color);">
          <i class="bi bi-people"></i>
        </div>
        <h2 class="stat-title">Users</h2>
        <p class="stat-number" data-count="<?= $userCount ?>">0</p>
        <p class="stat-description">Total registered users.</p>
        <a href="/backend/dashboard/users/index.php" class="stat-link">
          Manage users <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(33, 52, 103, 0.1), rgba(33, 52, 103, 0.2)); color: var(--secondary-color);">
          <i class="bi bi-person-badge"></i>
        </div>
        <h2 class="stat-title">Teachers</h2>
        <p class="stat-number" data-count="<?= $teacherCount ?>">0</p>
        <p class="stat-description">Total teachers on staff page.</p>
        <a href="/backend/dashboard/teachers/index.php" class="stat-link">
          Manage teachers <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(173, 29, 55, 0.1), rgba(173, 29, 55, 0.2)); color: var(--primary-color);">
          <i class="bi bi-award"></i>
        </div>
        <h2 class="stat-title">Leadership</h2>
        <p class="stat-number" data-count="<?= $leadershipCount ?>">0</p>
        <p class="stat-description">Total academic leadership members.</p>
        <a href="/backend/dashboard/leadership/index.php" class="stat-link">
          Manage leadership <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
    <div class="col-md-6 col-xl-4">
    <div class="card stat-card dashboard-card">
      <div class="card-body">
        <div class="stat-icon" style="background: linear-gradient(135deg, rgba(33, 52, 103, 0.1), rgba(33, 52, 103, 0.2)); color: var(--secondary-color);">
          <i class="bi bi-telephone"></i>
        </div>
        <h2 class="stat-title">Reception</h2>
        <p class="stat-number" data-count="<?= $receptionCount ?>">0</p>
        <p class="stat-description">Total reception staff members.</p>
        <a href="/backend/dashboard/reception/index.php" class="stat-link">
          Manage reception <i class="bi bi-arrow-right"></i>
        </a>
      </div>
    </div>
  </div>
  <div class="col-md-6 col-xl-4">
    <div class="card quick-actions-card dashboard-card">
      <div class="card-body">
        <h2><i class="bi bi-lightning-charge-fill" style="color: var(--primary-color);"></i> Quick Actions</h2>
        <ul class="quick-actions-list">
          <li><a href="/backend/dashboard/gallery/create.php"><i class="bi bi-plus-circle"></i> Add new gallery item</a></li>
          <li><a href="/backend/dashboard/gallery/index.php"><i class="bi bi-list-ul"></i> View gallery list</a></li>
          <li><a href="/backend/dashboard/highlights/create.php"><i class="bi bi-plus-circle"></i> Add new highlight</a></li>
          <li><a href="/backend/dashboard/highlights/index.php"><i class="bi bi-list-ul"></i> View highlights list</a></li>
          <li><a href="/backend/dashboard/events/create.php"><i class="bi bi-plus-circle"></i> Add new event</a></li>
          <li><a href="/backend/dashboard/events/index.php"><i class="bi bi-list-ul"></i> View events list</a></li>
          <li><a href="/backend/dashboard/experiences/create.php"><i class="bi bi-plus-circle"></i> Add new experience</a></li>
          <li><a href="/backend/dashboard/experiences/index.php"><i class="bi bi-list-ul"></i> View experiences list</a></li>
          <li><a href="/backend/dashboard/users/create.php"><i class="bi bi-plus-circle"></i> Add new user</a></li>
          <li><a href="/backend/dashboard/users/index.php"><i class="bi bi-list-ul"></i> View users list</a></li>
          <li><a href="/backend/dashboard/teachers/create.php"><i class="bi bi-plus-circle"></i> Add new teacher</a></li>
          <li><a href="/backend/dashboard/teachers/index.php"><i class="bi bi-list-ul"></i> View teachers list</a></li>
          <li><a href="/backend/dashboard/leadership/create.php"><i class="bi bi-plus-circle"></i> Add new leadership member</a></li>
          <li><a href="/backend/dashboard/leadership/index.php"><i class="bi bi-list-ul"></i> View leadership list</a></li>
          <li><a href="/backend/dashboard/logout.php" class="text-danger"><i class="bi bi-box-arrow-right"></i> Sign out</a></li>
        </ul>
      </div>
    </div>
  </div>

</div>

<!-- Activity Logs Section -->
<div class="logs-section mt-4">
  <div class="card logs-card">
    <div class="card-header">
      <h3><i class="bi bi-file-text"></i> Recent Activity</h3>
      <?php if (canManageUsers()): ?>
      <a href="/backend/dashboard/logs/index.php" class="btn btn-sm btn-outline-primary">
        View All Logs <i class="bi bi-arrow-right ms-1"></i>
      </a>
      <?php endif; ?>
    </div>
    <div class="card-body">
      <?php if (empty($latestLogs)): ?>
        <div class="logs-empty">
          <i class="bi bi-inbox"></i>
          <p class="mb-0">No activity logs found yet.</p>
        </div>
      <?php else: ?>
        <table class="logs-table">
          <thead>
            <tr>
              <th>Date & Time</th>
              <th>User</th>
              <th>Table</th>
              <th>Record ID</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($latestLogs as $log): ?>
              <tr>
                <td>
                  <div class="log-date">
                    <span class="log-date-main">
                      <?= isset($log['created_at']) ? date('M d, Y', strtotime($log['created_at'])) : 'N/A' ?>
                    </span>
                    <span class="log-date-time">
                      <?= isset($log['created_at']) ? date('H:i:s', strtotime($log['created_at'])) : '' ?>
                    </span>
                  </div>
                </td>
                <td>
                  <div class="log-user-info">
                    <span class="log-user-name"><?= htmlspecialchars($log['user_name']) ?></span>
                    <span class="log-user-email"><?= htmlspecialchars($log['user_email']) ?></span>
                  </div>
                </td>
                <td>
                  <span class="log-table-name"><?= htmlspecialchars($log['table_name']) ?></span>
                </td>
                <td>
                  <?php if (isset($log['record_id']) && $log['record_id'] !== null): ?>
                    <span class="log-record-id"><?= htmlspecialchars((string)$log['record_id']) ?></span>
                  <?php else: ?>
                    <span class="text-muted">—</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php
                  $action = $log['action'] ?? 'create';
                  $actionClass = 'create';
                  $actionIcon = 'plus-circle';
                  
                  if ($action === 'create') {
                    $actionClass = 'create';
                    $actionIcon = 'plus-circle';
                  } elseif ($action === 'update') {
                    $actionClass = 'update';
                    $actionIcon = 'pencil';
                  } elseif ($action === 'delete') {
                    $actionClass = 'delete';
                    $actionIcon = 'trash';
                  }
                  ?>
                  <span class="log-action-badge <?= $actionClass ?>">
                    <i class="bi bi-<?= $actionIcon ?>"></i>
                    <?= htmlspecialchars(ucfirst($action)) ?>
                  </span>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>

