<?php

declare(strict_types=1);

require __DIR__ . '/../helpers.php';
require __DIR__ . '/../Database.php';
require __DIR__ . '/../ReceptionRepository.php';
require __DIR__ . '/../auth.php';

setCorsHeaders();

// Require admin role for updating order
requireAdmin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(['error' => 'Method not allowed'], 405);
}

$payload = jsonInput();
$order = $payload['order'] ?? null;

if (!is_array($order)) {
    sendJson(['error' => 'Invalid order data'], 400);
}

try {
    $db = Database::connection();
    $repository = new ReceptionRepository($db);

    // Update display_order for each item
    foreach ($order as $id => $newOrder) {
        $id = (int)$id;
        $newOrder = (int)$newOrder;
        
        if ($id > 0 && $newOrder >= 0) {
            $repository->update($id, ['display_order' => $newOrder]);
        }
    }

    sendJson(['message' => 'Order updated successfully']);
} catch (Exception $e) {
    error_log('Reception update-order error: ' . $e->getMessage());
    sendJson(['error' => 'Failed to update order'], 500);
}

