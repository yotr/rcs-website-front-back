<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
// Allow all logged-in users to view highlights
// But restrict actions based on role

$repository = new HighlightsRepository(Database::connection());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
            $deleted = $repository->delete($id);
            if ($deleted) {
                // Log the action
                require_once __DIR__ . '/../../api/LogService.php';
                LogService::logDelete('highlights', $id);
            
            setFlash('success', 'Highlight deleted successfully.');
        } else {
            setFlash('danger', 'Unable to delete highlight.');
        }
    } else {
        setFlash('warning', 'Invalid highlight selected.');
    }

    header('Location: /backend/dashboard/highlights/index.php');
    exit;
}

// Handle pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;

$result = $repository->all($page, $perPage);
$items = $result['data'];
$total = $result['total'];
$totalPages = $result['totalPages'];

$pageTitle = 'Highlights Manager';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-star-fill me-2" style="color: var(--primary-color);"></i>Gallery Highlights</h2>
    <p class="text-muted mb-0">Manage the carousel items displayed on the gallery page.</p>
  </div>
  <?php if (canManageGallery()): ?>
  <a href="/backend/dashboard/highlights/create.php" class="btn btn-primary">
    <i class="bi bi-plus-circle me-2"></i>Add highlight
  </a>
  <?php endif; ?>
</div>

<div class="card data-table-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th scope="col" style="width: 80px;">Order</th>
          <th scope="col" style="width: 120px;">Preview</th>
          <th scope="col">Title</th>
          <th scope="col">Description</th>
          <th scope="col">Status</th>
          <?php if (canManageGallery()): ?>
          <th scope="col" style="width: 180px;">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="<?= canManageGallery() ? '6' : '5' ?>" class="text-center py-4 text-muted">
              No highlights found. 
              <?php if (canManageGallery()): ?>
              <a href="/backend/dashboard/highlights/create.php">Add your first highlight</a>.
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
            <tr>
              <td class="text-center">
                <span class="badge bg-secondary"><?= htmlspecialchars((string)$item['display_order']) ?></span>
              </td>
              <td>
                <?php if ($item['image_path']): ?>
                  <img src="<?= htmlspecialchars($item['image_path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="img-fluid rounded" style="max-height: 72px; max-width: 120px; object-fit: cover;" />
                <?php else: ?>
                  <span class="text-muted small">No image</span>
                <?php endif; ?>
              </td>
              <td><strong><?= htmlspecialchars($item['title']) ?></strong></td>
              <td>
                <?php 
                $description = (string)($item['description'] ?? '');
                echo htmlspecialchars(strlen($description) > 100 ? substr($description, 0, 100) . '...' : $description);
                ?>
              </td>
              <td>
                <?php if ($item['is_active']): ?>
                  <span class="badge bg-success">Active</span>
                <?php else: ?>
                  <span class="badge bg-secondary">Inactive</span>
                <?php endif; ?>
              </td>
              <?php if (canManageGallery()): ?>
              <td class="text-nowrap">
                <a href="/backend/dashboard/highlights/edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this highlight?')">
                  <input type="hidden" name="_method" value="DELETE">
                  <input type="hidden" name="id" value="<?= $item['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash me-1"></i>Delete
                  </button>
                </form>
              </td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
  
  <!-- Pagination -->
  <?php if ($totalPages > 1): ?>
  <div class="card-footer">
    <nav aria-label="Highlights pagination">
      <ul class="pagination mb-0 justify-content-center">
        <?php if ($page > 1): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page - 1 ?>">Previous</a>
        </li>
        <?php endif; ?>
        
        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page + 1 ?>">Next</a>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
    <div class="text-center text-muted small mt-2">
      Page <?= $page ?> of <?= $totalPages ?> (Total: <?= $total ?> highlight<?= $total !== 1 ? 's' : '' ?>)
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

