<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
// Allow all logged-in users to view the gallery
// But restrict actions based on role

$repository = new GalleryRepository(Database::connection());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
            $deleted = $repository->delete($id);
            if ($deleted) {
                // Log the action
                require_once __DIR__ . '/../../api/LogService.php';
                LogService::logDelete('gallery', $id);
            
            setFlash('success', 'Gallery item deleted successfully.');
        } else {
            setFlash('danger', 'Unable to delete gallery item.');
        }
    } else {
        setFlash('warning', 'Invalid gallery item selected.');
    }

    header('Location: /backend/dashboard/gallery/index.php');
    exit;
}

// Handle pagination
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 5;

$result = $repository->all($page, $perPage);
$items = $result['data'];
$total = $result['total'];
$totalPages = $result['totalPages'];

$pageTitle = 'Gallery Manager';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-images me-2" style="color: var(--primary-color);"></i>Gallery items</h2>
    <p class="text-muted mb-0">Manage the images presented on the public website.</p>
  </div>
  <?php if (canManageGallery()): ?>
  <a href="/backend/dashboard/gallery/create.php" class="btn btn-primary">
    <i class="bi bi-plus-circle me-2"></i>Add item
  </a>
  <?php endif; ?>
</div>

<div class="card data-table-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th scope="col" style="width: 120px;">Preview</th>
          <th scope="col">Title</th>
          <th scope="col">Description</th>
          <th scope="col">Path</th>
          <?php if (canManageGallery()): ?>
          <th scope="col" style="width: 160px;">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="<?= canManageGallery() ? '5' : '4' ?>" class="text-center py-4 text-muted">
              No gallery items found. 
              <?php if (canManageGallery()): ?>
              <a href="/backend/dashboard/gallery/create.php">Add your first image</a>.
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
            <tr>
              <td>
                <?php if ($item['path']): ?>
                  <img src="<?= htmlspecialchars($item['path']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="img-fluid rounded" style="max-height: 72px;" />
                <?php else: ?>
                  <span class="text-muted">No image</span>
                <?php endif; ?>
              </td>
              <td><?= htmlspecialchars($item['title']) ?></td>
              <td><?= htmlspecialchars((string)$item['description']) ?></td>
              <td><code><?= htmlspecialchars($item['path']) ?></code></td>
              <?php if (canManageGallery()): ?>
              <td class="text-nowrap">
                <a href="/backend/dashboard/gallery/edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this item?')">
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
    <nav aria-label="Gallery pagination">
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
      Page <?= $page ?> of <?= $totalPages ?> (Total: <?= $total ?> item<?= $total !== 1 ? 's' : '' ?>)
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

