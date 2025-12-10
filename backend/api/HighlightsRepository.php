<?php

declare(strict_types=1);

final class HighlightsRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all highlights with optional pagination.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        
        // Get total count
        $countStmt = $this->db->query('SELECT COUNT(*) as total FROM highlights');
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $statement = $this->db->prepare(
            'SELECT id, title, description, image_path, display_order, is_active, created_at, updated_at 
             FROM highlights 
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
     * Returns all highlights without pagination (for API and counting).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->query(
            'SELECT id, title, description, image_path, display_order, is_active, created_at, updated_at 
             FROM highlights 
             ORDER BY display_order ASC, created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns only active highlights for public display.
     *
     * @return array<int, array<string, mixed>>
     */
    public function active(): array
    {
        $statement = $this->db->query(
            'SELECT id, title, description, image_path, display_order, created_at, updated_at 
             FROM highlights 
             WHERE is_active = 1 
             ORDER BY display_order ASC, created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns a single highlight by id.
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, title, description, image_path, display_order, is_active, created_at, updated_at 
             FROM highlights 
             WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Inserts a new highlight record.
     *
     * @param array{title: string, description?: string|null, image_path: string, display_order?: int, is_active?: bool} $data
     */
    public function create(array $data): array
    {
        $displayOrder = $data['display_order'] ?? 0;
        $isActive = $data['is_active'] ?? true;

        $statement = $this->db->prepare(
            'INSERT INTO highlights (title, description, image_path, display_order, is_active, created_at, updated_at) 
             VALUES (:title, :description, :image_path, :display_order, :is_active, NOW(), NOW())'
        );
        $statement->bindValue(':title', $data['title']);
        $statement->bindValue(':description', $data['description'] ?? null);
        $statement->bindValue(':image_path', $data['image_path']);
        $statement->bindValue(':display_order', $displayOrder, \PDO::PARAM_INT);
        $statement->bindValue(':is_active', $isActive ? 1 : 0, \PDO::PARAM_INT);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing highlight record.
     *
     * @param array{title?: string, description?: string|null, image_path?: string, display_order?: int, is_active?: bool} $data
     */
    public function update(int $id, array $data): ?array
    {
        // Get the current item to check for old image path
        $currentItem = $this->find($id);
        if (!$currentItem) {
            return null;
        }

        $oldImagePath = $currentItem['image_path'] ?? '';
        $newImagePath = $data['image_path'] ?? null;

        // Delete old image file if path is being updated
        if ($newImagePath !== null && $oldImagePath !== '' && $oldImagePath !== $newImagePath) {
            if (strpos($oldImagePath, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($oldImagePath);
                $oldFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
        }

        $fields = [];
        $params = [':id' => $id];

        foreach (['title', 'description', 'image_path', 'display_order', 'is_active'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                if ($column === 'is_active') {
                    // Handle boolean or integer (0/1) values
                    $params[sprintf(':%s', $column)] = ($data[$column] === true || $data[$column] === 1 || $data[$column] === '1') ? 1 : 0;
                } elseif ($column === 'display_order') {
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
            'UPDATE highlights SET %s, updated_at = NOW() WHERE id = :id',
            implode(', ', $fields)
        );

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            if ($key === ':display_order' || $key === ':is_active') {
                $statement->bindValue($key, $value, \PDO::PARAM_INT);
            } else {
                $statement->bindValue($key, $value);
            }
        }
        $statement->execute();

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        // Get the item first to delete the associated image file
        $item = $this->find($id);
        
        if ($item && isset($item['image_path'])) {
            $path = $item['image_path'];
            // Delete image file if it's in the uploads folder
            if (strpos($path, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($path);
                $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($filePath) && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        }

        $statement = $this->db->prepare('DELETE FROM highlights WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

