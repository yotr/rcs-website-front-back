<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();
// Allow all logged-in users to view events
// But restrict actions based on role

try {
    $repository = new EventRepository(Database::connection());

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
        $id = (int)($_POST['id'] ?? 0);

        if ($id > 0) {
            $deleted = $repository->delete($id);
            if ($deleted) {
                // Log the action
                require_once __DIR__ . '/../../api/LogService.php';
                LogService::logDelete('events', $id);
                
                setFlash('success', 'Event deleted successfully.');
            } else {
                setFlash('danger', 'Unable to delete event.');
            }
        } else {
            setFlash('warning', 'Invalid event selected.');
        }

        header('Location: /backend/dashboard/events/index.php');
        exit;
    }

    // Handle search
    $search = trim((string)($_GET['search'] ?? ''));
    $search = $search !== '' ? $search : null;

    // Use pagination for all users
    $page = max(1, (int)($_GET['page'] ?? 1));
    $perPage = 5;
    
    // Get paginated results
    $result = $repository->all($page, $perPage, $search ?? '');
    $items = $result['data'];
    $total = $result['total'];
    $totalPages = $result['totalPages'];
    
    // Check if we can enable drag-and-drop (only if all items fit on one page and not searching)
    $enableDragDrop = canManageGallery() && $totalPages === 1 && $search === null;
} catch (\Throwable $e) {
    // Handle errors gracefully
    error_log('Events index error: ' . $e->getMessage() . ' in ' . $e->getFile() . ' on line ' . $e->getLine());
    $items = [];
    $total = 0;
    $totalPages = 1;
    if (!isset($search)) {
        $search = null;
    }
    $enableDragDrop = false;
    setFlash('danger', 'An error occurred while loading events: ' . htmlspecialchars($e->getMessage()));
}

$pageTitle = 'Events Manager';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-calendar-event me-2" style="color: var(--primary-color);"></i>Events</h2>
    <p class="text-muted mb-0">Manage school events and activities.</p>
  </div>
  <?php if (canManageGallery()): ?>
  <a href="/backend/dashboard/events/create.php" class="btn btn-primary">
    <i class="bi bi-plus-circle me-2"></i>Add event
  </a>
  <?php endif; ?>
</div>

<!-- Search Form -->
<div class="card search-card mb-4">
  <div class="card-body">
    <form method="GET" action="/backend/dashboard/events/index.php" class="row g-3">
      <div class="col-md-10">
        <input 
          type="text" 
          name="search" 
          class="form-control" 
          placeholder="Search events by title or description..." 
          value="<?= htmlspecialchars($search ?? '') ?>"
        />
      </div>
      <div class="col-md-2">
        <button type="submit" class="btn btn-primary w-100">Search</button>
      </div>
      <?php if ($search !== null): ?>
      <div class="col-12">
        <a href="/backend/dashboard/events/index.php" class="btn btn-outline-secondary btn-sm">Clear search</a>
        <span class="text-muted ms-2"><?= $total ?> result(s) found</span>
      </div>
      <?php endif; ?>
    </form>
  </div>
</div>

<div class="card data-table-card">
  <div class="card-body">
    <?php if ($enableDragDrop): ?>
    <div class="alert alert-info mb-3">
      <i class="bi bi-info-circle"></i> <strong>Drag and drop</strong> the rows below to reorder events. Changes are saved automatically.
    </div>
    <?php elseif (canManageGallery() && $search !== null): ?>
    <div class="alert alert-warning mb-3">
      <i class="bi bi-info-circle"></i> <strong>Search mode:</strong> Drag and drop is disabled while searching. Clear the search to reorder events.
    </div>
    <?php elseif (canManageGallery() && $totalPages > 1): ?>
    <div class="alert alert-info mb-3">
      <i class="bi bi-info-circle"></i> <strong>Pagination active:</strong> Drag and drop is only available when all events fit on one page. Currently showing <?= $total ?> events across <?= $totalPages ?> page(s).
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <?php if (canManageGallery()): ?>
          <th scope="col" style="width: 50px;">
            <i class="bi bi-grip-vertical text-muted" title="Drag to reorder"></i>
          </th>
          <th scope="col" style="width: 100px;">Order</th>
          <?php endif; ?>
          <th scope="col" style="width: 120px;">Cover</th>
          <th scope="col">Title</th>
          <th scope="col">Description</th>
          <th scope="col">Images</th>
          <th scope="col">Videos</th>
          <th scope="col">Created</th>
          <?php if (canManageGallery()): ?>
          <th scope="col" style="width: 160px;">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody id="events-table-body" class="<?= $enableDragDrop ? 'sortable-table' : '' ?>">
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="<?= canManageGallery() ? '9' : '6' ?>" class="text-center py-4 text-muted">
              No events found. 
              <?php if (canManageGallery()): ?>
              <a href="/backend/dashboard/events/create.php">Add your first event</a>.
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
            <tr data-id="<?= $item['id'] ?>" data-order="<?= isset($item['display_order']) ? (int)$item['display_order'] : 0 ?>">
              <?php if (canManageGallery()): ?>
              <td class="drag-handle" style="cursor: move;">
                <i class="bi bi-grip-vertical text-muted"></i>
              </td>
              <td class="text-center">
                <span class="badge bg-secondary order-badge"><?= isset($item['display_order']) ? htmlspecialchars((string)$item['display_order']) : '-' ?></span>
              </td>
              <?php endif; ?>
              <td>
                <?php if ($item['cover_image']): ?>
                  <img src="<?= htmlspecialchars($item['cover_image']) ?>" alt="<?= htmlspecialchars($item['title']) ?>" class="img-fluid rounded" style="max-height: 72px; max-width: 120px; object-fit: cover;" />
                <?php else: ?>
                  <span class="text-muted small">No cover</span>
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
                <span class="badge bg-info"><?= count($item['images'] ?? []) ?> image(s)</span>
              </td>
              <td>
                <span class="badge bg-success"><?= count($item['videos'] ?? []) ?> video(s)</span>
              </td>
              <td class="text-muted small">
                <?= date('M j, Y', strtotime($item['created_at'])) ?>
              </td>
              <?php if (canManageGallery()): ?>
              <td class="text-nowrap">
                <a href="/backend/dashboard/events/edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this event? This will also delete all associated files.')">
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
    <nav aria-label="Events pagination">
      <ul class="pagination mb-0 justify-content-center">
        <?php if ($page > 1): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page - 1 ?><?= $search !== null ? '&search=' . urlencode($search) : '' ?>">Previous</a>
        </li>
        <?php endif; ?>
        
        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
          <a class="page-link" href="?page=<?= $i ?><?= $search !== null ? '&search=' . urlencode($search) : '' ?>"><?= $i ?></a>
        </li>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
        <li class="page-item">
          <a class="page-link" href="?page=<?= $page + 1 ?><?= $search !== null ? '&search=' . urlencode($search) : '' ?>">Next</a>
        </li>
        <?php endif; ?>
      </ul>
    </nav>
    <div class="text-center text-muted small mt-2">
      Page <?= $page ?> of <?= $totalPages ?> (Total: <?= $total ?> events)
    </div>
  </div>
  <?php endif; ?>
</div>

<?php if ($enableDragDrop && !empty($items)): ?>
<!-- SortableJS for drag and drop (only when not searching) -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const tbody = document.getElementById('events-table-body');
  if (!tbody) return;

  let sortable = Sortable.create(tbody, {
    handle: '.drag-handle',
    animation: 150,
    ghostClass: 'sortable-ghost',
    chosenClass: 'sortable-chosen',
    dragClass: 'sortable-drag',
    onEnd: function(evt) {
      // Get all rows with their new order
      const rows = tbody.querySelectorAll('tr[data-id]');
      const orderMap = {};
      
      rows.forEach((row, index) => {
        const id = row.getAttribute('data-id');
        const newOrder = index + 1;
        orderMap[id] = newOrder;
        
        // Update the order badge immediately
        const badge = row.querySelector('.order-badge');
        if (badge) {
          badge.textContent = newOrder;
        }
      });

      // Send update to server
      fetch('/backend/api/events/update-order.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
        },
        body: JSON.stringify({ order: orderMap })
      })
      .then(response => response.json())
      .then(data => {
        if (data.error) {
          console.error('Error updating order:', data.error);
          // Reload page to restore original order
          location.reload();
        } else {
          // Show success message
          const alert = document.createElement('div');
          alert.className = 'alert alert-success alert-dismissible fade show';
          alert.style.position = 'fixed';
          alert.style.top = '1rem';
          alert.style.right = '1rem';
          alert.style.zIndex = '1100';
          alert.innerHTML = `
            <i class="bi bi-check-circle"></i> Order updated successfully!
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          `;
          document.body.appendChild(alert);
          
          // Auto-remove after 3 seconds
          setTimeout(() => {
            alert.remove();
          }, 3000);
        }
      })
      .catch(error => {
        console.error('Error:', error);
        location.reload();
      });
    }
  });
});
</script>
<style>
.sortable-ghost {
  opacity: 0.4;
  background-color: #f0f0f0;
}
.sortable-chosen {
  cursor: move;
}
.sortable-drag {
  opacity: 0.8;
}
.drag-handle {
  user-select: none;
}
.drag-handle:hover {
  color: #ad1d37 !important;
}
</style>
<?php endif; ?>

<?php require __DIR__ . '/../includes/footer.php'; ?>

