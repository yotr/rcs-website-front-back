<?php

declare(strict_types=1);

require_once __DIR__ . '/index.php';

require_once __DIR__ . '/LogRepository.php';
require_once __DIR__ . '/../dashboard/includes/auth.php';

requireLogin();
requireRole('admin'); // Only admins can view logs

$repository = new LogRepository($db);

header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

try {
    switch ($method) {
        case 'GET':
            $page = max(1, (int)($_GET['page'] ?? 1));
            $perPage = min(100, max(1, (int)($_GET['per_page'] ?? 50)));
            $tableName = $_GET['table_name'] ?? null;
            $action = $_GET['action'] ?? null;

            if (isset($_GET['id'])) {
                // Get single log
                $id = (int)$_GET['id'];
                $log = $repository->find($id);
                
                if (!$log) {
                    http_response_code(404);
                    echo json_encode(['error' => 'Log not found']);
                    exit;
                }
                
                echo json_encode($log);
            } elseif (isset($_GET['table_names'])) {
                // Get unique table names
                $tableNames = $repository->getTableNames();
                echo json_encode(['table_names' => $tableNames]);
            } elseif (isset($_GET['stats'])) {
                // Get action statistics
                $stats = $repository->getActionStats();
                echo json_encode(['stats' => $stats]);
            } else {
                // Get paginated logs
                $result = $repository->all($page, $perPage, $tableName, $action);
                echo json_encode($result);
            }
            break;

        default:
            http_response_code(405);
            echo json_encode(['error' => 'Method not allowed']);
            break;
    }
} catch (\Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}


