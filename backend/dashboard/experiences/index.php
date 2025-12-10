<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
// Allow all logged-in users to view experiences
// But restrict actions based on role

$repository = new ExperienceRepository(Database::connection());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $deleted = $repository->delete($id);
        if ($deleted) {
            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            LogService::logDelete('experiences', $id);
            
            setFlash('success', 'Experience deleted successfully.');
        } else {
            setFlash('danger', 'Unable to delete experience.');
        }
    } else {
        setFlash('warning', 'Invalid experience selected.');
    }

    header('Location: /backend/dashboard/experiences/index.php');
    exit;
}

// Handle search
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

$pageTitle = 'Experiences Manager';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-play-circle me-2" style="color: var(--primary-color);"></i>Experiences</h2>
    <p class="text-muted mb-0">Manage parent testimonial videos from Facebook and YouTube.</p>
  </div>
  <?php if (canManageGallery()): ?>
  <a href="/backend/dashboard/experiences/create.php" class="btn btn-primary">
    <i class="bi bi-plus-circle me-2"></i>Add Experience
  </a>
  <?php endif; ?>
</div>

<!-- Search Form -->
<div class="card search-card mb-4">
  <div class="card-body">
    <form method="GET" action="/backend/dashboard/experiences/index.php" class="row g-3">
      <div class="col-md-10">
        <input 
          type="text" 
          name="search" 
          class="form-control" 
          placeholder="Search experiences by title or description..." 
          value="<?= htmlspecialchars($search) ?>"
        />
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Search</button>
      </div>
      <?php if ($search !== ''): ?>
      <div class="col-12">
        <a href="/backend/dashboard/experiences/index.php" class="btn btn-outline-secondary btn-sm">Clear search</a>
        <span class="text-muted ms-2"><?= $total ?> result(s) found</span>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card data-table-card">
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th scope="col" style="width: 120px;">Thumbnail</th>
          <th scope="col">Title</th>
          <th scope="col">Description</th>
          <th scope="col">Video Type</th>
          <th scope="col">Created</th>
          <?php if (canManageGallery()): ?>
          <th scope="col" style="width: 160px;">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="<?= canManageGallery() ? '6' : '5' ?>" class="text-center py-4 text-muted">
              No experiences found. 
              <?php if (canManageGallery()): ?>
              <a href="/backend/dashboard/experiences/create.php">Add your first experience</a>.
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
            <tr>
              <td>
                <?php if ($item['thumbnail']): ?>
                  <img src="<?= htmlspecialchars($item['thumbnail']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="img-fluid rounded" style="max-height: 72px; max-width: 120px; object-fit: cover;" />
                <?php else: ?>
                  <span class="text-muted small">No thumbnail</span>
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
                <?php
                $videoType = $item['video_type'] ?? '';
                $badgeClass = 'bg-secondary';
                if ($videoType === 'youtube') {
                    $badgeClass = 'bg-danger';
                } elseif ($videoType === 'facebook') {
                    $badgeClass = 'bg-primary';
                } elseif ($videoType === 'url') {
                    $badgeClass = 'bg-info';
                } elseif ($videoType === 'file') {
                    $badgeClass = 'bg-success';
                }
                ?>
                <span class="badge <?= $badgeClass ?>"><?= ucfirst($videoType) ?></span>
              </td>
              <td class="text-muted small">
                <?= date('M j, Y', strtotime($item['created_at'])) ?>
              </td>
              <?php if (canManageGallery()): ?>
              <td class="text-nowrap">
                <a href="/backend/dashboard/experiences/edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this experience? This will also delete associated files.')">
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
    <nav aria-label="Experiences pagination">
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
      Page <?= $page ?> of <?= $totalPages ?> (Total: <?= $total ?> experiences)
    </div>
  </div>
  <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/footer.php'; ?>

