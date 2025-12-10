<?php

declare(strict_types=1);

/**
 * Service class for logging user activities across the application.
 */
final class LogService
{
    private static ?LogRepository $repository = null;

    /**
     * Get or create the LogRepository instance.
     */
    private static function getRepository(): LogRepository
    {
        if (self::$repository === null) {
            // Load required dependencies
            if (!class_exists('LogRepository')) {
                require_once __DIR__ . '/LogRepository.php';
            }
            if (!class_exists('Database')) {
                require_once __DIR__ . '/Database.php';
            }
            
            self::$repository = new LogRepository(Database::connection());
        }
        return self::$repository;
    }

    /**
     * Log a user action (create, update, delete) on a database table.
     *
     * @param string $tableName The name of the database table
     * @param string $action The action performed (create, update, delete)
     * @param int|null $recordId The ID of the record that was affected (optional)
     * @param array|null $user Optional user data. If null, tries to use currentUser()
     * @return bool Returns true on success, false on failure
     */
    public static function log(string $tableName, string $action, ?int $recordId = null, ?array $user = null): bool
    {
        try {
            // Validate action
            if (!in_array($action, ['create', 'update', 'delete'], true)) {
                return false;
            }

            // Get user data
            if ($user === null) {
                // Try to load auth.php if not already loaded
                if (!function_exists('currentUser')) {
                    $authPath = __DIR__ . '/../dashboard/includes/auth.php';
                    if (file_exists($authPath)) {
                        require_once $authPath;
                    }
                }
                
                if (function_exists('currentUser')) {
                    $user = currentUser();
                }
            }

            // If no user, don't log (guest actions are not logged)
            if (!$user || !isset($user['id'], $user['name'], $user['email'])) {
                return false;
            }

            $repository = self::getRepository();
            
            $repository->create([
                'user_id' => (int)$user['id'],
                'user_name' => (string)$user['name'],
                'user_email' => (string)$user['email'],
                'table_name' => $tableName,
                'action' => $action,
                'record_id' => $recordId,
            ]);

            return true;
        } catch (\Exception $e) {
            // Silently fail logging to not break the main application flow
            error_log('LogService::log failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Log a create action.
     */
    public static function logCreate(string $tableName, ?int $recordId = null, ?array $user = null): bool
    {
        return self::log($tableName, 'create', $recordId, $user);
    }

    /**
     * Log an update action.
     */
    public static function logUpdate(string $tableName, ?int $recordId = null, ?array $user = null): bool
    {
        return self::log($tableName, 'update', $recordId, $user);
    }

    /**
     * Log a delete action.
     */
    public static function logDelete(string $tableName, ?int $recordId = null, ?array $user = null): bool
    {
        return self::log($tableName, 'delete', $recordId, $user);
    }
}

