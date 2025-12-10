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
require __DIR__ . '/EventRepository.php';
require __DIR__ . '/auth.php';

try {
    $db = Database::connection();
    $repository = new EventRepository($db);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 6;
    $search = isset($_GET['search']) ? trim((string)$_GET['search']) : null;

    switch ($method) {
        case 'GET':
            if ($id !== null) {
                // Get single event
                $item = $repository->find($id);
                if ($item === null) {
                    sendJson(['error' => 'Event not found'], 404);
                }
                sendJson(['data' => $item]);
            } else {
                // Get paginated list with optional search
                $result = $repository->all($page, $perPage, $search);
                sendJson($result);
            }
            break;

        case 'POST':
            // Require authentication for creating events
            requireAuth();
            
            $payload = jsonInput();
            $title = trim((string)($payload['title'] ?? ''));
            $description = isset($payload['description']) ? trim((string)$payload['description']) : null;
            $coverImage = isset($payload['cover_image']) ? trim((string)$payload['cover_image']) : null;
            $images = isset($payload['images']) && is_array($payload['images']) ? $payload['images'] : [];
            $videos = isset($payload['videos']) && is_array($payload['videos']) ? $payload['videos'] : [];

            if ($title === '') {
                sendJson([
                    'error' => 'Validation error',
                    'details' => [
                        'title' => 'Title is required',
                    ],
                ], 422);
            }

            $record = $repository->create([
                'title' => $title,
                'description' => $description,
                'cover_image' => $coverImage,
                'images' => $images,
                'videos' => $videos,
            ]);

            sendJson(['data' => $record], 201);
            break;

        case 'PUT':
        case 'PATCH':
            // Require admin role for updating events
            requireAdmin();
            
            if ($id === null) {
                sendJson(['error' => 'Event ID is required'], 400);
            }

            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Event not found'], 404);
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

            if (array_key_exists('cover_image', $payload)) {
                $updateData['cover_image'] = $payload['cover_image'] !== null ? trim((string)$payload['cover_image']) : null;
            }

            if (array_key_exists('images', $payload)) {
                $updateData['images'] = is_array($payload['images']) ? $payload['images'] : [];
            }

            if (array_key_exists('videos', $payload)) {
                $updateData['videos'] = is_array($payload['videos']) ? $payload['videos'] : [];
            }

            if (empty($updateData)) {
                sendJson(['error' => 'No fields to update'], 400);
            }

            $updated = $repository->update($id, $updateData);
            if ($updated === null) {
                sendJson(['error' => 'Failed to update event'], 500);
            }

            sendJson(['data' => $updated]);
            break;

        case 'DELETE':
            // Require admin role for deleting events
            requireAdmin();
            
            if ($id === null) {
                sendJson(['error' => 'Event ID is required'], 400);
            }

            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Event not found'], 404);
            }

            $deleted = $repository->delete($id);
            if (!$deleted) {
                sendJson(['error' => 'Failed to delete event'], 500);
            }

            sendJson(['message' => 'Event deleted successfully']);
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

