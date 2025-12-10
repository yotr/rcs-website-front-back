<?php

declare(strict_types=1);

final class LogRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all logs with optional pagination and filtering.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @param string|null $tableName Filter by table name
     * @param string|null $action Filter by action (create, update, delete)
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 50, ?string $tableName = null, ?string $action = null): array
    {
        $offset = ($page - 1) * $perPage;
        
        $whereClause = [];
        $params = [];
        
        if ($tableName !== null && $tableName !== '') {
            $whereClause[] = 'table_name = :table_name';
            $params[':table_name'] = $tableName;
        }
        
        if ($action !== null && $action !== '') {
            $whereClause[] = 'action = :action';
            $params[':action'] = $action;
        }
        
        $whereSql = !empty($whereClause) ? 'WHERE ' . implode(' AND ', $whereClause) : '';
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM activity_logs $whereSql";
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $sql = "SELECT id, user_id, user_name, user_email, table_name, action, record_id, created_at 
                FROM activity_logs 
                $whereSql 
                ORDER BY created_at DESC 
                LIMIT :limit OFFSET :offset";
        
        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $statement->execute();
        
        $records = $statement->fetchAll();
        
        $totalPages = (int)ceil($total / $perPage);
        
        return [
            'data' => $records,
            'total' => $total,
            'page' => $page,
            'perPage' => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    /**
     * Returns all logs without pagination (for counting).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->query(
            'SELECT id, user_id, user_name, user_email, table_name, action, record_id, created_at 
             FROM activity_logs 
             ORDER BY created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns a single log by id.
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, user_id, user_name, user_email, table_name, action, record_id, created_at 
             FROM activity_logs 
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Creates a new log entry.
     *
     * @param array{user_id: int, user_name: string, user_email: string, table_name: string, action: string, record_id?: int|null} $data
     */
    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO activity_logs (user_id, user_name, user_email, table_name, action, record_id, created_at) 
             VALUES (:user_id, :user_name, :user_email, :table_name, :action, :record_id, NOW())'
        );
        $statement->bindValue(':user_id', $data['user_id'], \PDO::PARAM_INT);
        $statement->bindValue(':user_name', $data['user_name']);
        $statement->bindValue(':user_email', $data['user_email']);
        $statement->bindValue(':table_name', $data['table_name']);
        $statement->bindValue(':action', $data['action']);
        $statement->bindValue(':record_id', $data['record_id'] ?? null, \PDO::PARAM_INT);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Get unique table names from logs.
     *
     * @return array<string>
     */
    public function getTableNames(): array
    {
        $statement = $this->db->query(
            'SELECT DISTINCT table_name FROM activity_logs ORDER BY table_name ASC'
        );
        
        $results = $statement->fetchAll();
        return array_column($results, 'table_name');
    }

    /**
     * Get action counts by table.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getActionStats(): array
    {
        $statement = $this->db->query(
            'SELECT table_name, action, COUNT(*) as count 
             FROM activity_logs 
             GROUP BY table_name, action 
             ORDER BY table_name, action'
        );
        
        return $statement->fetchAll();
    }
}


