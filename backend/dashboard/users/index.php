<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
requireRole('admin'); // Only admin can access user management

require_once __DIR__ . '/../../api/UserRepository.php';

$repository = new UserRepository(Database::connection());
$currentUser = currentUser();

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        // Get user to be deleted
        $userToDelete = $repository->find($id);
        
        if (!$userToDelete) {
            setFlash('warning', 'User not found.');
        } elseif ($userToDelete['role'] === 'admin' && $currentUser['id'] !== $id) {
            // Prevent deleting admin users (except self)
            setFlash('danger', 'Admin users cannot be deleted by other admins.');
        } else {
            try {
                $deleted = $repository->delete($id, (int)$currentUser['id']);
                if ($deleted) {
                    // Log the action
                    require_once __DIR__ . '/../../api/LogService.php';
                    LogService::logDelete('users', $id);
                    
                    setFlash('success', 'User deleted successfully.');
                } else {
                    setFlash('danger', 'Unable to delete user.');
                }
            } catch (\RuntimeException $e) {
                setFlash('danger', $e->getMessage());
            } catch (\Exception $e) {
                setFlash('danger', 'An error occurred while deleting the user.');
            }
        }
    } else {
        setFlash('warning', 'Invalid user selected.');
    }

    header('Location: /backend/dashboard/users/index.php');
    exit;
}

// Handle search and pagination
$search = trim((string)($_GET['search'] ?? ''));
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;

if ($search !== '') {
    $result = $repository->all($page, $perPage, $search);
    $items = $result['data'];
    $total = $result['total'];
    $totalPages = $result['totalPages'];
} else {
    $result = $repository->all($page, $perPage);
    $items = $result['data'];
    $total = $result['total'];
    $totalPages = $result['totalPages'];
}

$pageTitle = 'Users Manager';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-people me-2" style="color: var(--primary-color);"></i>Users</h2>
    <p class="text-muted mb-0">Manage system users and their permissions.</p>
  </div>
  <a href="/backend/dashboard/users/create.php" class="btn btn-primary">
    <i class="bi bi-plus-circle me-2"></i>Add User
  </a>
</div>

<!-- Search Form -->
<div class="card search-card mb-4">
  <div class="card-body">
    <form method="get" class="row g-3">
      <div class="col-md-8">
        <input
          type="text"
          name="search"
          class="form-control"
          placeholder="Search by name or email..."
          value="<?= htmlspecialchars($search) ?>"
        />
      </div>
      <div class="col-md-4">
        <div class="d-flex gap-2">
          <button type="submit" class="btn btn-primary">Search</button>
          <?php if ($search !== ''): ?>
            <a href="/backend/dashboard/users/index.php" class="btn btn-outline-secondary">Clear</a>
          <?php endif; ?>
        </div>
      </div>
    </form>
    <?php if ($search !== ''): ?>
    <div class="mt-2">
      <span class="text-muted"><?= $total ?> result(s) found</span>
    </div>
    <?php endif; ?>
  </div>
</div>

<div class="card data-table-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th scope="col">Name</th>
          <th scope="col">Email</th>
          <th scope="col">Role</th>
          <th scope="col">Staff/Title</th>
          <th scope="col">Status</th>
          <th scope="col">Created</th>
          <th scope="col" style="width: 160px;">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="7" class="text-center py-4 text-muted">
              <?php if ($search !== ''): ?>
                No users found matching "<?= htmlspecialchars($search) ?>". <a href="/backend/dashboard/users/index.php">View all users</a>.
              <?php else: ?>
                No users found. <a href="/backend/dashboard/users/create.php">Add your first user</a>.
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $user): ?>
            <tr>
              <td><?= htmlspecialchars($user['name']) ?></td>
              <td><?= htmlspecialchars($user['email']) ?></td>
              <td>
                <span class="badge bg-<?= $user['role'] === 'admin' ? 'danger' : ($user['role'] === 'editor' ? 'primary' : 'secondary') ?>">
                  <?= htmlspecialchars(ucfirst($user['role'])) ?>
                </span>
              </td>
              <td>
                <?php if ((bool)($user['is_staff'] ?? 0)): ?>
                  <span class="badge bg-info">Staff</span>
                  <?php if (isset($user['title']) && $user['title']): ?>
                    <br><small class="text-muted"><?= htmlspecialchars($user['title']) ?></small>
                  <?php endif; ?>
                <?php else: ?>
                  <span class="text-muted">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if ((bool)($user['banned'] ?? 0)): ?>
                  <span class="badge bg-danger">Banned</span>
                <?php else: ?>
                  <span class="badge bg-success">Active</span>
                <?php endif; ?>
              </td>
              <td>
                <?php if (isset($user['created_at'])): ?>
                  <?= date('M d, Y', strtotime($user['created_at'])) ?>
                <?php else: ?>
                  <span class="text-muted">N/A</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="d-flex gap-2">
                  <a href="/backend/dashboard/users/edit.php?id=<?= (int)$user['id'] ?>" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-pencil me-1"></i>Edit
                  </a>
                  <?php if ($user['role'] !== 'admin' || $currentUser['id'] === (int)$user['id']): ?>
                    <form method="post" onsubmit="return confirm('Are you sure you want to delete this user?');" class="d-inline">
                      <input type="hidden" name="_method" value="DELETE" />
                      <input type="hidden" name="id" value="<?= (int)$user['id'] ?>" />
                      <button type="submit" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-trash me-1"></i>Delete
                      </button>
                    </form>
                  <?php else: ?>
                    <button type="button" class="btn btn-sm btn-outline-danger" disabled title="Admin users cannot be deleted">
                      <i class="bi bi-trash me-1"></i>Delete
                    </button>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  
  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="card-footer">
    <nav aria-label="Users pagination">
      <ul class="pagination mb-0 justify-content-center">
        <?php if ($page > 1): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page - 1 ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>">Previous</a>
        </li>
        <?php endif; ?>
        
        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page + 1 ?><?= $search !== '' ? '&search=' . urlencode($search) : '' ?>">Next</a>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
    <div class="text-center text-muted small mt-2">
      Page <?= $page ?> of <?= $totalPages ?> (Total: <?= $total ?> user<?= $total !== 1 ? 's' : '' ?>)
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

