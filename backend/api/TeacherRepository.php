<?php

declare(strict_types=1);

final class TeacherRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all teachers with optional pagination and search.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @param string|null $search Search term (searches in name, title, email)
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 10, ?string $search = null): array
    {
        $offset = ($page - 1) * $perPage;
        
        // Build WHERE clause for search
        $whereClause = '';
        $searchParam = null;
        if ($search !== null && trim($search) !== '') {
            $whereClause = 'WHERE name LIKE :search_name OR title LIKE :search_title OR email LIKE :search_email';
            $searchParam = '%' . trim($search) . '%';
        }
        
        // Get total count
        $countSql = 'SELECT COUNT(*) as total FROM teachers ' . $whereClause;
        $countStmt = $this->db->prepare($countSql);
        if ($searchParam !== null) {
            $countStmt->bindValue(':search_name', $searchParam);
            $countStmt->bindValue(':search_title', $searchParam);
            $countStmt->bindValue(':search_email', $searchParam);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $sql = 'SELECT id, name, title, email, nationality, picture, display_order, created_at, updated_at 
                FROM teachers 
                ' . $whereClause . '
                ORDER BY display_order ASC, created_at DESC
                LIMIT :limit OFFSET :offset';
        
        $statement = $this->db->prepare($sql);
        if ($searchParam !== null) {
            $statement->bindValue(':search_name', $searchParam);
            $statement->bindValue(':search_title', $searchParam);
            $statement->bindValue(':search_email', $searchParam);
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
     * Returns all teachers without pagination (for API and public display).
     *
     * @param string|null $search Search term (searches in name, title, email)
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $search = null): array
    {
        // Build WHERE clause for search
        $whereClause = '';
        $searchParam = null;
        if ($search !== null && trim($search) !== '') {
            $whereClause = 'WHERE name LIKE :search_name OR title LIKE :search_title OR email LIKE :search_email';
            $searchParam = '%' . trim($search) . '%';
        }
        
        $sql = 'SELECT id, name, title, email, nationality, picture, display_order, created_at, updated_at 
                FROM teachers 
                ' . $whereClause . '
                ORDER BY display_order ASC, created_at DESC';
        
        $statement = $this->db->prepare($sql);
        if ($searchParam !== null) {
            $statement->bindValue(':search_name', $searchParam);
            $statement->bindValue(':search_title', $searchParam);
            $statement->bindValue(':search_email', $searchParam);
        }
        $statement->execute();

        return $statement->fetchAll();
    }

    /**
     * Returns a single teacher by id.
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, title, email, nationality, picture, display_order, created_at, updated_at 
             FROM teachers 
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Inserts a new teacher record.
     *
     * @param array{name: string, title: string, email: string, picture: string, nationality?: string, display_order?: int} $data
     */
    public function create(array $data): array
    {
        // Get max display_order and add 1 for new teacher
        $maxOrderStmt = $this->db->query('SELECT COALESCE(MAX(display_order), 0) as max_order FROM teachers');
        $maxOrder = (int)$maxOrderStmt->fetchColumn();
        $displayOrder = $data['display_order'] ?? ($maxOrder + 1);

        $statement = $this->db->prepare(
            'INSERT INTO teachers (name, title, email, nationality, picture, display_order, created_at, updated_at) 
             VALUES (:name, :title, :email, :nationality, :picture, :display_order, NOW(), NOW())'
        );
        $statement->bindValue(':name', $data['name']);
        $statement->bindValue(':title', $data['title']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':nationality', $data['nationality'] ?? null, \PDO::PARAM_STR);
        $statement->bindValue(':picture', $data['picture']);
        $statement->bindValue(':display_order', $displayOrder, \PDO::PARAM_INT);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing teacher record.
     *
     * @param array{name?: string, title?: string, email?: string, nationality?: string, picture?: string, display_order?: int} $data
     */
    public function update(int $id, array $data): ?array
    {
        // Get the current item to check for old picture path
        $currentItem = $this->find($id);
        if (!$currentItem) {
            return null;
        }

        $oldPicturePath = $currentItem['picture'] ?? '';
        $newPicturePath = $data['picture'] ?? null;

        // Delete old picture file if path is being updated
        if ($newPicturePath !== null && $oldPicturePath !== '' && $oldPicturePath !== $newPicturePath) {
            if (strpos($oldPicturePath, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($oldPicturePath);
                $oldFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
        }

        $fields = [];
        $params = [':id' => $id];

        foreach (['name', 'title', 'email', 'nationality', 'picture', 'display_order'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                if ($column === 'display_order') {
                    $params[sprintf(':%s', $column)] = (int)$data[$column];
                } elseif ($column === 'nationality') {
                    // Handle nullable nationality
                    $params[sprintf(':%s', $column)] = $data[$column] !== null && $data[$column] !== '' ? $data[$column] : null;
                } else {
                    $params[sprintf(':%s', $column)] = $data[$column];
                }
            }
        }

        if (empty($fields)) {
            return $this->find($id);
        }

        $sql = sprintf(
            'UPDATE teachers SET %s, updated_at = NOW() WHERE id = :id',
            implode(', ', $fields)
        );

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':display_order') {
                $statement->bindValue($key, $value, \PDO::PARAM_INT);
            } else {
                $statement->bindValue($key, $value);
            }
        }
        $statement->execute();

        return $this->find($id);
    }

    /**
     * Updates display order for multiple teachers (for drag-and-drop reordering).
     *
     * @param array<int, int> $orderMap Array of [teacher_id => display_order]
     */
    public function updateOrder(array $orderMap): bool
    {
        $this->db->beginTransaction();
        
        try {
            foreach ($orderMap as $teacherId => $displayOrder) {
                $statement = $this->db->prepare(
                    'UPDATE teachers SET display_order = :display_order, updated_at = NOW() WHERE id = :id'
                );
                $statement->bindValue(':id', (int)$teacherId, \PDO::PARAM_INT);
                $statement->bindValue(':display_order', (int)$displayOrder, \PDO::PARAM_INT);
                $statement->execute();
            }
            
            $this->db->commit();
            return true;
        } catch (\Exception $e) {
            $this->db->rollBack();
            return false;
        }
    }

    public function delete(int $id): bool
    {
        // Get the item first to delete the associated picture file
        $item = $this->find($id);
        
        if ($item && isset($item['picture'])) {
            $path = $item['picture'];
            // Delete picture file if it's in the uploads folder
            if (strpos($path, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($path);
                $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($filePath) && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        }

        $statement = $this->db->prepare('DELETE FROM teachers WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

