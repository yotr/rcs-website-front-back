<?php

declare(strict_types=1);

// Start output buffering
ob_start();

require __DIR__ . '/../helpers.php';
setCorsHeaders();

// Handle preflight OPTIONS request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(200);
    header('Content-Length: 0');
    ob_end_clean();
    exit;
}

if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

try {
    require __DIR__ . '/../Database.php';
    require __DIR__ . '/../LeadershipRepository.php';
    require __DIR__ . '/../auth.php';

    // Require admin role for updating leadership order
    requireAdmin();

    $db = Database::connection();
    $repository = new LeadershipRepository($db);

    $payload = jsonInput();
    
    if (!isset($payload['order']) || !is_array($payload['order'])) {
        sendJson(['error' => 'Invalid order data'], 400);
    }

    $orderMap = [];
    foreach ($payload['order'] as $id => $order) {
        $orderMap[(int)$id] = (int)$order;
    }

    $success = $repository->updateOrder($orderMap);

    if ($success) {
        sendJson(['status' => 'success', 'message' => 'Order updated successfully']);
    } else {
        sendJson(['error' => 'Failed to update order'], 500);
    }
} catch (\Throwable $e) {
    ob_end_clean();
    http_response_code(500);
    header('Content-Type: application/json');
    sendJson([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
    ], 500);
}

