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

try {
    require __DIR__ . '/Database.php';
    require __DIR__ . '/TeacherRepository.php';
    require __DIR__ . '/auth.php';

    $db = Database::connection();
    $repository = new TeacherRepository($db);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    switch ($method) {
    case 'GET':
        if ($id !== null) {
            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Teacher not found'], 404);
            }

            sendJson(['data' => $item]);
        }

        sendJson(['data' => $repository->getAll()]);

    case 'POST':
        // Require authentication for creating teachers
        requireAuth();
        
        $payload = jsonInput();
        $name = trim((string)($payload['name'] ?? ''));
        $title = trim((string)($payload['title'] ?? ''));
        $email = trim((string)($payload['email'] ?? ''));
        $picture = trim((string)($payload['picture'] ?? ''));

        if ($name === '' || $title === '' || $email === '' || $picture === '') {
            sendJson([
                'error' => 'Validation error',
                'details' => [
                    'name' => $name === '' ? 'Name is required' : null,
                    'title' => $title === '' ? 'Title is required' : null,
                    'email' => $email === '' ? 'Email is required' : null,
                    'picture' => $picture === '' ? 'Picture is required' : null,
                ],
            ], 422);
        }

        $record = $repository->create([
            'name' => $name,
            'title' => $title,
            'email' => $email,
            'picture' => $picture,
        ]);

        sendJson(['data' => $record], 201);

    case 'PUT':
    case 'PATCH':
        // Require admin role for updating teachers
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'Resource id is required'], 400);
        }

        $payload = jsonInput();
        $data = [];

        if (array_key_exists('name', $payload)) {
            $data['name'] = trim((string)$payload['name']);
        }

        if (array_key_exists('title', $payload)) {
            $data['title'] = trim((string)$payload['title']);
        }

        if (array_key_exists('email', $payload)) {
            $data['email'] = trim((string)$payload['email']);
        }

        if (array_key_exists('picture', $payload)) {
            $data['picture'] = trim((string)$payload['picture']);
        }

        if (array_key_exists('nationality', $payload)) {
            $nationality = trim((string)$payload['nationality']);
            $data['nationality'] = $nationality !== '' ? $nationality : null;
        }

        if (array_key_exists('display_order', $payload)) {
            $data['display_order'] = (int)$payload['display_order'];
        }

        $record = $repository->update($id, $data);

        if ($record === null) {
            sendJson(['error' => 'Teacher not found'], 404);
        }

        sendJson(['data' => $record]);

    case 'DELETE':
        // Require admin role for deleting teachers
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'Resource id is required'], 400);
        }

        $deleted = $repository->delete($id);

        if (!$deleted) {
            sendJson(['error' => 'Teacher not found'], 404);
        }

        sendJson(['status' => 'deleted']);

    default:
        sendJson(['error' => 'Method not allowed'], 405);
    }
} catch (\Throwable $e) {
    // Ensure CORS headers are sent even on errors
    ob_end_clean();
    http_response_code(500);
    header('Content-Type: application/json');
    sendJson([
        'error' => 'Internal server error',
        'message' => $e->getMessage(),
    ], 500);
}

