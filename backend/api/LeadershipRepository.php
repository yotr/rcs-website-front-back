<?php

declare(strict_types=1);

final class LeadershipRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all leadership members with optional pagination.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        
        // Get total count
        $countStmt = $this->db->query('SELECT COUNT(*) as total FROM leadership');
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $statement = $this->db->prepare(
            'SELECT id, name, title, email, picture, display_order, created_at, updated_at 
             FROM leadership 
             ORDER BY display_order ASC, created_at DESC
             LIMIT :limit OFFSET :offset'
        );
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
     * Returns all leadership members without pagination (for API and public display).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->query(
            'SELECT id, name, title, email, picture, display_order, created_at, updated_at 
             FROM leadership 
             ORDER BY display_order ASC, created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns a single leadership member by id.
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, name, title, email, picture, display_order, created_at, updated_at 
             FROM leadership 
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Inserts a new leadership record.
     *
     * @param array{name: string, title: string, email: string, picture: string, display_order?: int} $data
     */
    public function create(array $data): array
    {
        // Get max display_order and add 1 for new member
        $maxOrderStmt = $this->db->query('SELECT COALESCE(MAX(display_order), 0) as max_order FROM leadership');
        $maxOrder = (int)$maxOrderStmt->fetchColumn();
        $displayOrder = $data['display_order'] ?? ($maxOrder + 1);

        $statement = $this->db->prepare(
            'INSERT INTO leadership (name, title, email, picture, display_order, created_at, updated_at) 
             VALUES (:name, :title, :email, :picture, :display_order, NOW(), NOW())'
        );
        $statement->bindValue(':name', $data['name']);
        $statement->bindValue(':title', $data['title']);
        $statement->bindValue(':email', $data['email']);
        $statement->bindValue(':picture', $data['picture']);
        $statement->bindValue(':display_order', $displayOrder, \PDO::PARAM_INT);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing leadership record.
     *
     * @param array{name?: string, title?: string, email?: string, picture?: string, display_order?: int} $data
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

        foreach (['name', 'title', 'email', 'picture', 'display_order'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                if ($column === 'display_order') {
                    $params[sprintf(':%s', $column)] = (int)$data[$column];
                } else {
                    $params[sprintf(':%s', $column)] = $data[$column];
                }
            }
        }

        if (empty($fields)) {
            return $this->find($id);
        }

        $sql = sprintf(
            'UPDATE leadership SET %s, updated_at = NOW() WHERE id = :id',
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
     * Updates display order for multiple leadership members (for drag-and-drop reordering).
     *
     * @param array<int, int> $orderMap Array of [leadership_id => display_order]
     */
    public function updateOrder(array $orderMap): bool
    {
        $this->db->beginTransaction();
        
        try {
            foreach ($orderMap as $leadershipId => $displayOrder) {
                $statement = $this->db->prepare(
                    'UPDATE leadership SET display_order = :display_order, updated_at = NOW() WHERE id = :id'
                );
                $statement->bindValue(':id', (int)$leadershipId, \PDO::PARAM_INT);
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

        $statement = $this->db->prepare('DELETE FROM leadership WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

