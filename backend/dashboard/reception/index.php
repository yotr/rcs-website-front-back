<?php

declare(strict_types=1);

require_once __DIR__ . '/../init.php';

requireLogin();

$repository = new ReceptionRepository(Database::connection());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['_method'] ?? '') === 'DELETE') {
    $id = (int)($_POST['id'] ?? 0);

    if ($id > 0) {
        $deleted = $repository->delete($id);
        if ($deleted) {
            // Log the action
            require_once __DIR__ . '/../../api/LogService.php';
            LogService::logDelete('reception', $id);
            
            setFlash('success', 'Reception staff deleted successfully.');
        } else {
            setFlash('danger', 'Unable to delete reception staff.');
        }
    } else {
        setFlash('warning', 'Invalid reception staff selected.');
    }

    header('Location: /backend/dashboard/reception/index.php');
    exit;
}

// Get all reception staff (simple list, no pagination needed)
$items = $repository->getAll();
$total = count($items);

$pageTitle = 'Reception Manager';

require __DIR__ . '/../includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-4">
  <div class="page-header">
    <h2 class="h4 mb-0"><i class="bi bi-telephone-forward me-2" style="color: var(--primary-color);"></i>Reception</h2>
    <p class="text-muted mb-0">Manage the reception staff displayed on the staff page.</p>
  </div>
  <div class="d-flex gap-2">
    <?php if (canManageGallery()): ?>
    <a href="/backend/dashboard/reception/create.php" class="btn btn-primary">
      <i class="bi bi-plus-circle me-2"></i>Add Reception Staff
    </a>
    <?php endif; ?>
  </div>
</div>

<div class="card data-table-card">
  <div class="card-body">
    <?php if (canManageGallery() && !empty($items)): ?>
    <div class="alert alert-info mb-3">
      <i class="bi bi-info-circle"></i> <strong>Drag and drop</strong> the rows below to reorder reception staff. Changes are saved automatically.
    </div>
    <?php endif; ?>
  </div>
  <div class="table-responsive">
    <table class="table table-hover align-middle mb-0">
      <thead>
        <tr>
          <th scope="col" style="width: 50px;">
            <?php if (canManageGallery()): ?>
            <i class="bi bi-grip-vertical text-muted" title="Drag to reorder"></i>
            <?php endif; ?>
          </th>
          <th scope="col" style="width: 100px;">Order</th>
          <th scope="col" style="width: 120px;">Picture</th>
          <th scope="col">Name</th>
          <th scope="col">Title</th>
          <th scope="col">Email</th>
          <?php if (canManageGallery()): ?>
          <th scope="col" style="width: 160px;">Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody id="reception-table-body" class="<?= canManageGallery() ? 'sortable-table' : '' ?>">
        <?php if (empty($items)): ?>
          <tr>
            <td colspan="<?= canManageGallery() ? '7' : '5' ?>" class="text-center py-4 text-muted">
              No reception staff found. 
              <?php if (canManageGallery()): ?>
              <a href="/backend/dashboard/reception/create.php">Add your first reception staff</a>.
              <?php endif; ?>
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($items as $item): ?>
            <tr data-id="<?= $item['id'] ?>" data-order="<?= $item['display_order'] ?>">
              <td class="drag-handle" style="cursor: move;">
                <?php if (canManageGallery()): ?>
                <i class="bi bi-grip-vertical text-muted"></i>
                <?php endif; ?>
              </td>
              <td class="text-center">
                <span class="badge bg-secondary order-badge"><?= htmlspecialchars((string)$item['display_order']) ?></span>
              </td>
              <td>
                <?php if ($item['picture']): ?>
                  <img src="<?= htmlspecialchars($item['picture']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="img-fluid rounded" style="max-height: 72px; max-width: 72px; object-fit: cover;" />
                <?php else: ?>
                  <span class="text-muted small">No picture</span>
                <?php endif; ?>
              </td>
              <td><strong><?= htmlspecialchars($item['name']) ?></strong></td>
              <td><?= htmlspecialchars($item['title']) ?></td>
              <td><a href="mailto:<?= htmlspecialchars($item['email']) ?>"><?= htmlspecialchars($item['email']) ?></a></td>
              <?php if (canManageGallery()): ?>
              <td class="text-nowrap">
                <a href="/backend/dashboard/reception/edit.php?id=<?= $item['id'] ?>" class="btn btn-sm btn-outline-primary">
                  <i class="bi bi-pencil me-1"></i>Edit
                </a>
                <form method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this reception staff?')">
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
</div>

<?php if (canManageGallery() && !empty($items)): ?>
<!-- SortableJS for drag and drop -->
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  const tbody = document.getElementById('reception-table-body');
  if (!tbody) return;

  let sortable = Sortable.create(tbody, {
    handle: '.drag-handle',
    animation: 150,
    ghostClass: 'sortable-ghost',
    chosenClass: 'sortable-chosen',
    dragClass: 'sortable-drag',
    onEnd: function(evt) {
      const rows = tbody.querySelectorAll('tr[data-id]');
      const orderMap = {};
      
      rows.forEach((row, index) => {
        const id = row.getAttribute('data-id');
        const newOrder = index + 1;
        orderMap[id] = newOrder;
        
        const badge = row.querySelector('.order-badge');
        if (badge) {
          badge.textContent = newOrder;
        }
      });

      fetch('/backend/api/reception/update-order.php', {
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
          location.reload();
        } else {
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

