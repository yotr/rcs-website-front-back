<?php

declare(strict_types=1);

// Start output buffering to prevent any accidental output
ob_start();

require __DIR__ . '/helpers.php';
setCorsHeaders();

// Handle preflight OPTIONS request - must be handled before any requires
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(200);
    header('Content-Length: 0');
    ob_end_clean();
    exit;
}

try {
    require __DIR__ . '/Database.php';
    require __DIR__ . '/GalleryRepository.php';
    require __DIR__ . '/auth.php';

    $db = Database::connection();
    $repository = new GalleryRepository($db);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    switch ($method) {
    case 'GET':
        if ($id !== null) {
            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Gallery item not found'], 404);
            }

            sendJson(['data' => $item]);
        }

        sendJson(['data' => $repository->getAll()]);

    case 'POST':
        // Require authentication for creating gallery items
        requireAuth();
        
        $payload = jsonInput();
        $title = trim((string)($payload['title'] ?? ''));
        $path = trim((string)($payload['path'] ?? ''));
        $description = isset($payload['description']) ? trim((string)$payload['description']) : null;

        if ($title === '' || $path === '') {
            sendJson([
                'error' => 'Validation error',
                'details' => [
                    'title' => $title === '' ? 'Title is required' : null,
                    'path' => $path === '' ? 'Path is required' : null,
                ],
            ], 422);
        }

        $record = $repository->create([
            'title' => $title,
            'description' => $description,
            'path' => $path,
        ]);

        sendJson(['data' => $record], 201);

    case 'PUT':
    case 'PATCH':
        // Require admin role for updating gallery items
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'Resource id is required'], 400);
        }

        $payload = jsonInput();
        $data = [];

        if (array_key_exists('title', $payload)) {
            $data['title'] = trim((string)$payload['title']);
        }

        if (array_key_exists('description', $payload)) {
            $value = $payload['description'];
            $data['description'] = $value === null ? null : trim((string)$value);
        }

        if (array_key_exists('path', $payload)) {
            $data['path'] = trim((string)$payload['path']);
        }

        $record = $repository->update($id, $data);

        if ($record === null) {
            sendJson(['error' => 'Gallery item not found'], 404);
        }

        sendJson(['data' => $record]);

    case 'DELETE':
        // Require admin role for deleting gallery items
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'Resource id is required'], 400);
        }

        $deleted = $repository->delete($id);

        if (!$deleted) {
            sendJson(['error' => 'Gallery item not found'], 404);
        }

        sendJson(['status' => 'deleted']);

    default:
        sendJson(['error' => 'Method not allowed'], 405);
    }
} catch (\Throwable $e) {
    // Ensure CORS headers are sent even on errors
    ob_end_clean();
    setCorsHeaders();
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
    ], JSON_THROW_ON_ERROR);
    exit;
}

