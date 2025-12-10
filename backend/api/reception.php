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
    require __DIR__ . '/ReceptionRepository.php';
    require __DIR__ . '/auth.php';

    $db = Database::connection();
    $repository = new ReceptionRepository($db);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

    switch ($method) {
    case 'GET':
        if ($id !== null) {
            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'Reception staff not found'], 404);
            }

            sendJson(['data' => $item]);
        }

        sendJson(['data' => $repository->getAll()]);

    case 'POST':
        // Require authentication for creating reception staff
        requireAuth();
        
        $payload = jsonInput();
        $name = trim((string)($payload['name'] ?? ''));
        $title = trim((string)($payload['title'] ?? ''));
        $email = trim((string)($payload['email'] ?? ''));
        $picture = trim((string)($payload['picture'] ?? ''));
        $display_order = isset($payload['display_order']) ? (int)$payload['display_order'] : 0;

        if (empty($name) || empty($title) || empty($email) || empty($picture)) {
            sendJson(['error' => 'Name, title, email, and picture are required'], 400);
        }

        $id = $repository->create([
            'name' => $name,
            'title' => $title,
            'email' => $email,
            'picture' => $picture,
            'display_order' => $display_order,
        ]);

        sendJson(['data' => $repository->find($id)], 201);

    case 'PUT':
    case 'PATCH':
        // Require admin role for updating reception staff
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'ID is required'], 400);
        }

        $payload = jsonInput();
        $data = [];

        if (isset($payload['name'])) {
            $data['name'] = trim((string)$payload['name']);
        }
        if (isset($payload['title'])) {
            $data['title'] = trim((string)$payload['title']);
        }
        if (isset($payload['email'])) {
            $data['email'] = trim((string)$payload['email']);
        }
        if (isset($payload['picture'])) {
            $data['picture'] = trim((string)$payload['picture']);
        }
        if (isset($payload['display_order'])) {
            $data['display_order'] = (int)$payload['display_order'];
        }

        if (empty($data)) {
            sendJson(['error' => 'No fields to update'], 400);
        }

        if (!$repository->update($id, $data)) {
            sendJson(['error' => 'Failed to update reception staff'], 500);
        }

        sendJson(['data' => $repository->find($id)]);

    case 'DELETE':
        // Require admin role for deleting reception staff
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'ID is required'], 400);
        }

        if (!$repository->delete($id)) {
            sendJson(['error' => 'Failed to delete reception staff'], 500);
        }

        sendJson(['message' => 'Reception staff deleted successfully']);

    default:
        sendJson(['error' => 'Method not allowed'], 405);
    }
} catch (Exception $e) {
    error_log('Reception API Error: ' . $e->getMessage());
    sendJson(['error' => 'Internal server error'], 500);
}

