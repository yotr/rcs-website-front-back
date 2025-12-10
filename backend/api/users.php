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
require __DIR__ . '/UserRepository.php';
require __DIR__ . '/auth.php';

$db = Database::connection();
$repository = new UserRepository($db);

$id = isset($_GET['id']) ? (int)$_GET['id'] : null;

switch ($method) {
    case 'GET':
        if ($id !== null) {
            $item = $repository->find($id);
            if ($item === null) {
                sendJson(['error' => 'User not found'], 404);
            }

            sendJson(['data' => $item]);
        }

        sendJson(['data' => $repository->getAll()]);

    case 'POST':
        // Require authentication for creating users
        requireAuth();
        
        $payload = jsonInput();
        $name = trim((string)($payload['name'] ?? ''));
        $email = trim((string)($payload['email'] ?? ''));
        $password = (string)($payload['password'] ?? '');
        $role = isset($payload['role']) ? trim((string)$payload['role']) : 'editor';
        $banned = isset($payload['banned']) ? (bool)$payload['banned'] : false;

        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Name is required';
        }

        if ($email === '') {
            $errors['email'] = 'Email is required';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Invalid email format';
        } elseif ($repository->emailExists($email)) {
            $errors['email'] = 'Email already exists';
        }

        if ($password === '') {
            $errors['password'] = 'Password is required';
        } elseif (strlen($password) < 6) {
            $errors['password'] = 'Password must be at least 6 characters';
        }

        if (!in_array($role, ['admin', 'editor', 'viewer'], true)) {
            $errors['role'] = 'Invalid role. Must be: admin, editor, or viewer';
        }

        if (!empty($errors)) {
            sendJson([
                'error' => 'Validation error',
                'details' => $errors,
            ], 422);
        }

        $record = $repository->create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => $role,
            'banned' => $banned,
        ]);

        sendJson(['data' => $record], 201);

    case 'PUT':
    case 'PATCH':
        // Require admin role for updating users
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'Resource id is required'], 400);
        }

        $payload = jsonInput();
        $data = [];
        $errors = [];

        if (array_key_exists('name', $payload)) {
            $value = trim((string)$payload['name']);
            if ($value === '') {
                $errors['name'] = 'Name cannot be empty';
            } else {
                $data['name'] = $value;
            }
        }

        if (array_key_exists('email', $payload)) {
            $value = trim((string)$payload['email']);
            if ($value === '') {
                $errors['email'] = 'Email cannot be empty';
            } elseif (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Invalid email format';
            } elseif ($repository->emailExists($value, $id)) {
                $errors['email'] = 'Email already exists';
            } else {
                $data['email'] = $value;
            }
        }

        if (array_key_exists('password', $payload)) {
            $value = (string)$payload['password'];
            if ($value !== '' && strlen($value) < 6) {
                $errors['password'] = 'Password must be at least 6 characters';
            } elseif ($value !== '') {
                $data['password'] = $value;
            }
        }

        if (array_key_exists('role', $payload)) {
            $value = trim((string)$payload['role']);
            if (!in_array($value, ['admin', 'editor', 'viewer'], true)) {
                $errors['role'] = 'Invalid role. Must be: admin, editor, or viewer';
            } else {
                $data['role'] = $value;
            }
        }

        if (array_key_exists('banned', $payload)) {
            $data['banned'] = (bool)$payload['banned'];
        }

        if (!empty($errors)) {
            sendJson([
                'error' => 'Validation error',
                'details' => $errors,
            ], 422);
        }

        $record = $repository->update($id, $data);

        if ($record === null) {
            sendJson(['error' => 'User not found'], 404);
        }

        sendJson(['data' => $record]);

    case 'DELETE':
        // Require admin role for deleting users
        requireAdmin();
        
        if ($id === null) {
            sendJson(['error' => 'Resource id is required'], 400);
        }

        $deleted = $repository->delete($id);

        if (!$deleted) {
            sendJson(['error' => 'User not found'], 404);
        }

        sendJson(['status' => 'deleted']);

    default:
        sendJson(['error' => 'Method not allowed'], 405);
}

