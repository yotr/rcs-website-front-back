<?php

declare(strict_types=1);

final class GalleryRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all gallery records with optional pagination.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 10): array
    {
        $offset = ($page - 1) * $perPage;
        
        // Get total count
        $countStmt = $this->db->query('SELECT COUNT(*) as total FROM gallery');
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $statement = $this->db->prepare(
            'SELECT id, title, description, path, created_at, updated_at FROM gallery ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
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
     * Returns all gallery records without pagination (for API and counting).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->query(
            'SELECT id, title, description, path, created_at, updated_at FROM gallery ORDER BY created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns a single gallery item by id.
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, title, description, path, created_at, updated_at FROM gallery WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Inserts a new gallery record.
     *
     * @param array{title:string, description:string|null, path:string} $data
     */
    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO gallery (title, description, path, created_at, updated_at) VALUES (:title, :description, :path, NOW(), NOW())'
        );
        $statement->bindValue(':title', $data['title']);
        $statement->bindValue(':description', $data['description']);
        $statement->bindValue(':path', $data['path']);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing gallery record.
     *
     * @param array{title?:string, description?:string|null, path?:string} $data
     */
    public function update(int $id, array $data): ?array
    {
        // Get the current item to check for old image path
        $currentItem = $this->find($id);
        if (!$currentItem) {
            return null;
        }

        $oldPath = $currentItem['path'] ?? '';
        $newPath = $data['path'] ?? null;

        // Delete old image file if path is being updated and old path exists
        if ($newPath !== null && $oldPath !== '' && $oldPath !== $newPath) {
            // Only delete if old path is in uploads folder
            if (strpos($oldPath, '/backend/dashboard/uploads/') === 0) {
                // Extract filename from path: /backend/dashboard/uploads/filename.jpg -> filename.jpg
                // Then construct path from backend/api/ to backend/dashboard/uploads/filename.jpg
                $fileName = basename($oldPath);
                $oldFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
        }

        $fields = [];
        $params = [':id' => $id];

        foreach (['title', 'description', 'path'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                $params[sprintf(':%s', $column)] = $data[$column];
            }
        }

        if (empty($fields)) {
            return $this->find($id);
        }

        $sql = sprintf(
            'UPDATE gallery SET %s, updated_at = NOW() WHERE id = :id',
            implode(', ', $fields)
        );

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->execute();

        return $this->find($id);
    }

    public function delete(int $id): bool
    {
        // Get the item first to delete the associated image file
        $item = $this->find($id);
        
        if ($item && isset($item['path'])) {
            $path = $item['path'];
            // Delete image file if it's in the uploads folder
            if (strpos($path, '/backend/dashboard/uploads/') === 0) {
                // Extract filename from path: /backend/dashboard/uploads/filename.jpg -> filename.jpg
                // Then construct path from backend/api/ to backend/dashboard/uploads/filename.jpg
                $fileName = basename($path);
                $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($filePath) && is_file($filePath)) {
                    @unlink($filePath);
                }
            }
        }

        $statement = $this->db->prepare('DELETE FROM gallery WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

