<?php

declare(strict_types=1);

final class UserRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all users with optional pagination and search.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @param string|null $search Search term
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 10, ?string $search = null): array
    {
        $offset = ($page - 1) * $perPage;
        
        $whereClause = '';
        $params = [];
        
        if ($search !== null && $search !== '') {
            $searchTerm = '%' . $search . '%';
            $whereClause = 'WHERE name LIKE :search_name OR email LIKE :search_email';
            $params[':search_name'] = $searchTerm;
            $params[':search_email'] = $searchTerm;
        }
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM users $whereClause";
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $sql = "SELECT id, name, email, role, banned, is_staff, teacher_id, title, created_at, updated_at 
                FROM users 
                $whereClause 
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
     * Returns all users without pagination (for counting).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->query(
            'SELECT id, name, email, role, banned, is_staff, teacher_id, title, created_at, updated_at FROM users ORDER BY created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns a single user by id (excluding password).
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, email, role, banned, is_staff, teacher_id, title, created_at, updated_at FROM users WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Finds a user by email (includes password for authentication).
     *
     * @return array<string, mixed>|null
     */
    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, email, password, role, banned, is_staff, teacher_id, title, created_at, updated_at FROM users WHERE email = :email'
        );
        $statement->bindValue(':email', $email);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Checks if an email already exists.
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = :email';
        $params = [':email' => $email];

        if ($excludeId !== null) {
            $sql .= ' AND id != :exclude_id';
            $params[':exclude_id'] = $excludeId;
        }

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->execute();

        return (int)$statement->fetchColumn() > 0;
    }

    /**
     * Creates a new user with hashed password.
     *
     * @param array{name:string, email:string, password:string, role?:string, banned?:bool, is_staff?:bool, teacher_id?:int|null, title?:string|null} $data
     */
    public function create(array $data): array
    {
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        $role = $data['role'] ?? 'editor';
        $banned = isset($data['banned']) ? (int)(bool)$data['banned'] : 0;
        $isStaff = isset($data['is_staff']) ? (int)(bool)$data['is_staff'] : 0;
        $teacherId = isset($data['teacher_id']) && $data['teacher_id'] !== null && $data['teacher_id'] !== '' ? (int)$data['teacher_id'] : null;
        $title = isset($data['title']) && $data['title'] !== '' ? trim((string)$data['title']) : null;

        $statement = $this->db->prepare(
            'INSERT INTO users (name, email, password, role, banned, is_staff, teacher_id, title, created_at, updated_at) VALUES (:name, :email, :password, :role, :banned, :is_staff, :teacher_id, :title, NOW(), NOW())'
        );
        $statement->bindValue(':name', $data['name']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':password', $hashedPassword);
        $statement->bindValue(':role', $role);
        $statement->bindValue(':banned', $banned, \PDO::PARAM_INT);
        $statement->bindValue(':is_staff', $isStaff, \PDO::PARAM_INT);
        $statement->bindValue(':teacher_id', $teacherId, $teacherId !== null ? \PDO::PARAM_INT : \PDO::PARAM_NULL);
        $statement->bindValue(':title', $title);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing user.
     *
     * @param array{name?:string, email?:string, password?:string, role?:string, banned?:bool, is_staff?:bool, teacher_id?:int|null, title?:string|null} $data
     */
    public function update(int $id, array $data): ?array
    {
        $fields = [];
        $params = [':id' => $id];

        foreach (['name', 'email', 'role'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                $params[sprintf(':%s', $column)] = $data[$column];
            }
        }

        if (array_key_exists('password', $data) && $data['password'] !== '') {
            $fields[] = 'password = :password';
            $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
        }

        if (array_key_exists('banned', $data)) {
            $fields[] = 'banned = :banned';
            $params[':banned'] = (int)(bool)$data['banned'];
        }

        if (array_key_exists('is_staff', $data)) {
            $fields[] = 'is_staff = :is_staff';
            $params[':is_staff'] = (int)(bool)$data['is_staff'];
        }

        if (array_key_exists('teacher_id', $data)) {
            $fields[] = 'teacher_id = :teacher_id';
            $teacherId = $data['teacher_id'] !== null && $data['teacher_id'] !== '' ? (int)$data['teacher_id'] : null;
            $params[':teacher_id'] = $teacherId;
        }

        if (array_key_exists('title', $data)) {
            $fields[] = 'title = :title';
            $title = $data['title'] !== null && $data['title'] !== '' ? trim((string)$data['title']) : null;
            $params[':title'] = $title;
        }

        if (empty($fields)) {
            return $this->find($id);
        }

        $sql = sprintf(
            'UPDATE users SET %s, updated_at = NOW() WHERE id = :id',
            implode(', ', $fields)
        );

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':teacher_id') {
                $statement->bindValue($key, $value, $value !== null ? \PDO::PARAM_INT : \PDO::PARAM_NULL);
            } else {
                $statement->bindValue($key, $value);
            }
        }
        $statement->execute();

        return $this->find($id);
    }

    public function delete(int $id, int $currentUserId): bool
    {
        // Prevent deleting self
        if ($id === $currentUserId) {
            throw new \RuntimeException('You cannot delete your own account.');
        }

        // Prevent deleting if this is the last admin
        $adminCount = $this->db->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();
        $user = $this->find($id);
        
        if ($user && $user['role'] === 'admin' && $adminCount <= 1) {
            throw new \RuntimeException('Cannot delete the last admin account.');
        }

        $statement = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

