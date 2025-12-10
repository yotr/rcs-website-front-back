<?php

declare(strict_types=1);

// Start output buffering to prevent any accidental output
ob_start();

require __DIR__ . '/helpers.php';
setCorsHeaders();

// Handle preflight OPTIONS request
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'OPTIONS') {
    http_response_code(200);
    header('Content-Length: 0');
    ob_end_clean();
    exit;
}

require __DIR__ . '/Database.php';
require __DIR__ . '/HighlightsRepository.php';
require __DIR__ . '/auth.php';

try {
    $db = Database::connection();
    $repository = new HighlightsRepository($db);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    switch ($method) {
        case 'GET':
            if ($id !== null) {
                // Get single highlight
                $item = $repository->find($id);
                if ($item === null) {
                    sendJson(['error' => 'Highlight not found'], 404);
                }
                sendJson(['data' => $item]);
            } else {
                // Get all active highlights for public API
                $items = $repository->active();
                sendJson(['data' => $items]);
            }
            break;

        case 'POST':
            // Require authentication for creating highlights
            requireAuth();
            
            $payload = jsonInput();
            $title = trim((string)($payload['title'] ?? ''));
            $description = isset($payload['description']) ? trim((string)$payload['description']) : null;
            $imagePath = trim((string)($payload['image_path'] ?? ''));
            $displayOrder = isset($payload['display_order']) ? (int)$payload['display_order'] : 0;
            $isActive = isset($payload['is_active']) ? (bool)$payload['is_active'] : true;

            if ($title === '' || $imagePath === '') {
                sendJson([
                    'error' => 'Validation error',
                    'details' => [
                        'title' => $title === '' ? 'Title is required' : null,
                        'image_path' => $imagePath === '' ? 'Image path is required' : null,
                    ],
                ], 422);
            }

            $record = $repository->create([
                'title' => $title,
                'description' => $description,
                'image_path' => $imagePath,
                'display_order' => $displayOrder,
                'is_active' => $isActive,
            ]);

            sendJson(['data' => $record], 201);
            break;

        case 'PUT':
        case 'PATCH':
            // Require admin role for updating highlights
            requireAdmin();
            
            if ($id === null) {
                sendJson(['error' => 'Highlight ID is required'], 400);
            }

            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Highlight not found'], 404);
            }

            $payload = jsonInput();
            $updateData = [];

            if (isset($payload['title'])) {
                $title = trim((string)$payload['title']);
                if ($title === '') {
                    sendJson([
                        'error' => 'Validation error',
                        'details' => ['title' => 'Title cannot be empty'],
                    ], 422);
                }
                $updateData['title'] = $title;
            }

            if (array_key_exists('description', $payload)) {
                $updateData['description'] = $payload['description'] !== null ? trim((string)$payload['description']) : null;
            }

            if (array_key_exists('image_path', $payload)) {
                $updateData['image_path'] = $payload['image_path'] !== null ? trim((string)$payload['image_path']) : null;
            }

            if (array_key_exists('display_order', $payload)) {
                $updateData['display_order'] = (int)$payload['display_order'];
            }

            if (array_key_exists('is_active', $payload)) {
                $updateData['is_active'] = (bool)$payload['is_active'];
            }

            if (empty($updateData)) {
                sendJson(['error' => 'No fields to update'], 400);
            }

            $updated = $repository->update($id, $updateData);
            if ($updated === null) {
                sendJson(['error' => 'Failed to update highlight'], 500);
            }

            sendJson(['data' => $updated]);
            break;

        case 'DELETE':
            // Require admin role for deleting highlights
            requireAdmin();
            
            if ($id === null) {
                sendJson(['error' => 'Highlight ID is required'], 400);
            }

            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Highlight not found'], 404);
            }

            $deleted = $repository->delete($id);
            if (!$deleted) {
                sendJson(['error' => 'Failed to delete highlight'], 500);
            }

            sendJson(['message' => 'Highlight deleted successfully']);
            break;

        default:
            sendJson(['error' => 'Method not allowed'], 405);
    }
} catch (\Exception $e) {
    sendJson([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
    ], 500);
}

