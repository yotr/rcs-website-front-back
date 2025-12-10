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
require __DIR__ . '/ExperienceRepository.php';
require __DIR__ . '/auth.php';

try {
    $db = Database::connection();
    $repository = new ExperienceRepository($db);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 6;
    $search = isset($_GET['search']) ? trim((string)$_GET['search']) : null;

    switch ($method) {
        case 'GET':
            if ($id !== null) {
                // Get single experience
                $item = $repository->find($id);
                if ($item === null) {
                    sendJson(['error' => 'Experience not found'], 404);
                }
                sendJson(['data' => $item]);
            } else {
                // Get paginated list with optional search
                $result = $repository->all($page, $perPage, $search);
                sendJson($result);
            }
            break;

        case 'POST':
            // Require authentication for creating experiences
            requireAuth();
            
            $payload = jsonInput();
            $title = trim((string)($payload['title'] ?? ''));
            $description = isset($payload['description']) ? trim((string)$payload['description']) : null;
            $videoUrl = trim((string)($payload['video_url'] ?? ''));
            $videoType = trim((string)($payload['video_type'] ?? ''));
            $thumbnail = isset($payload['thumbnail']) ? trim((string)$payload['thumbnail']) : null;

            if ($title === '') {
                sendJson([
                    'error' => 'Validation error',
                    'details' => [
                        'title' => 'Title is required',
                    ],
                ], 422);
            }

            if ($videoUrl === '' || $videoType === '') {
                sendJson([
                    'error' => 'Validation error',
                    'details' => [
                        'video_url' => 'Video URL is required',
                        'video_type' => 'Video type is required',
                    ],
                ], 422);
            }

            if (!in_array($videoType, ['youtube', 'facebook', 'url', 'file'], true)) {
                sendJson([
                    'error' => 'Validation error',
                    'details' => [
                        'video_type' => 'Invalid video type. Must be: youtube, facebook, url, or file',
                    ],
                ], 422);
            }

            $record = $repository->create([
                'title' => $title,
                'description' => $description,
                'video_url' => $videoUrl,
                'video_type' => $videoType,
                'thumbnail' => $thumbnail,
            ]);

            sendJson(['data' => $record], 201);
            break;

        case 'PUT':
        case 'PATCH':
            // Require admin role for updating experiences
            requireAdmin();
            
            if ($id === null) {
                sendJson(['error' => 'Experience ID is required'], 400);
            }

            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Experience not found'], 404);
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

            if (isset($payload['video_url'])) {
                $updateData['video_url'] = trim((string)$payload['video_url']);
            }

            if (isset($payload['video_type'])) {
                $videoType = trim((string)$payload['video_type']);
                if (!in_array($videoType, ['youtube', 'facebook', 'url', 'file'], true)) {
                    sendJson([
                        'error' => 'Validation error',
                        'details' => ['video_type' => 'Invalid video type'],
                    ], 422);
                }
                $updateData['video_type'] = $videoType;
            }

            if (array_key_exists('thumbnail', $payload)) {
                $updateData['thumbnail'] = $payload['thumbnail'] !== null ? trim((string)$payload['thumbnail']) : null;
            }

            if (empty($updateData)) {
                sendJson(['error' => 'No fields to update'], 400);
            }

            $updated = $repository->update($id, $updateData);
            if ($updated === null) {
                sendJson(['error' => 'Failed to update experience'], 500);
            }

            sendJson(['data' => $updated]);
            break;

        case 'DELETE':
            // Require admin role for deleting experiences
            requireAdmin();
            
            if ($id === null) {
                sendJson(['error' => 'Experience ID is required'], 400);
            }

            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Experience not found'], 404);
            }

            $deleted = $repository->delete($id);
            if (!$deleted) {
                sendJson(['error' => 'Failed to delete experience'], 500);
            }

            sendJson(['message' => 'Experience deleted successfully']);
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

