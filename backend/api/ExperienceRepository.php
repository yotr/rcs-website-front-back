<?php

declare(strict_types=1);

final class ExperienceRepository
{
    private \PDO $db;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Returns all experiences with optional pagination and search.
     *
     * @param int $page Page number (1-based)
     * @param int $perPage Items per page
     * @param string|null $search Search term
     * @return array{data: array<int, array<string, mixed>>, total: int, page: int, perPage: int, totalPages: int}
     */
    public function all(int $page = 1, int $perPage = 6, ?string $search = null): array
    {
        $offset = ($page - 1) * $perPage;
        
        $whereClause = '';
        $params = [];
        
        if ($search !== null && $search !== '') {
            $searchTerm = '%' . $search . '%';
            $whereClause = 'WHERE title LIKE :search_title OR description LIKE :search_description';
            $params[':search_title'] = $searchTerm;
            $params[':search_description'] = $searchTerm;
        }
        
        // Get total count
        $countSql = "SELECT COUNT(*) as total FROM experiences $whereClause";
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $sql = "SELECT id, title, description, video_url, video_type, thumbnail, created_at, updated_at 
                FROM experiences 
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
     * Returns all experiences without pagination (for dashboard).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAll(): array
    {
        $statement = $this->db->query(
            'SELECT id, title, description, video_url, video_type, thumbnail, created_at, updated_at FROM experiences ORDER BY created_at DESC'
        );

        return $statement->fetchAll();
    }

    /**
     * Returns a single experience by id.
     */
    public function find(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, title, description, video_url, video_type, thumbnail, created_at, updated_at FROM experiences WHERE id = :id'
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        return $record ?: null;
    }

    /**
     * Inserts a new experience record.
     *
     * @param array{title: string, description?: string|null, video_url: string, video_type: string, thumbnail?: string|null} $data
     */
    public function create(array $data): array
    {
        $statement = $this->db->prepare(
            'INSERT INTO experiences (title, description, video_url, video_type, thumbnail, created_at, updated_at) 
             VALUES (:title, :description, :video_url, :video_type, :thumbnail, NOW(), NOW())'
        );
        $statement->bindValue(':title', $data['title']);
        $statement->bindValue(':description', $data['description'] ?? null);
        $statement->bindValue(':video_url', $data['video_url']);
        $statement->bindValue(':video_type', $data['video_type']);
        $statement->bindValue(':thumbnail', $data['thumbnail'] ?? null);
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing experience record.
     *
     * @param array{title?: string, description?: string|null, video_url?: string, video_type?: string, thumbnail?: string|null} $data
     */
    public function update(int $id, array $data): ?array
    {
        // Get the current item to check for old files
        $currentItem = $this->find($id);
        if (!$currentItem) {
            return null;
        }

        $oldThumbnail = $currentItem['thumbnail'] ?? '';
        $newThumbnail = $data['thumbnail'] ?? null;

        // Delete old thumbnail if path is being updated
        if ($newThumbnail !== null && $oldThumbnail !== '' && $oldThumbnail !== $newThumbnail) {
            if (strpos($oldThumbnail, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($oldThumbnail);
                $oldFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
        }

        // Delete old video file if video_type is being changed from 'file' to something else
        $oldVideoType = $currentItem['video_type'] ?? '';
        $oldVideoUrl = $currentItem['video_url'] ?? '';
        $newVideoType = $data['video_type'] ?? $oldVideoType;
        
        if ($oldVideoType === 'file' && $newVideoType !== 'file' && $oldVideoUrl !== '') {
            if (strpos($oldVideoUrl, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($oldVideoUrl);
                $oldVideoPath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($oldVideoPath) && is_file($oldVideoPath)) {
                    @unlink($oldVideoPath);
                }
            }
        }

        $fields = [];
        $params = [':id' => $id];

        foreach (['title', 'description', 'video_url', 'video_type', 'thumbnail'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                $params[sprintf(':%s', $column)] = $data[$column];
            }
        }

        if (empty($fields)) {
            return $this->find($id);
        }

        $sql = sprintf(
            'UPDATE experiences SET %s, updated_at = NOW() WHERE id = :id',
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
        // Get the item first to delete associated files
        $item = $this->find($id);
        
        if ($item) {
            // Delete thumbnail
            if (isset($item['thumbnail']) && $item['thumbnail']) {
                $thumbnailPath = $item['thumbnail'];
                if (strpos($thumbnailPath, '/backend/dashboard/uploads/') === 0) {
                    $fileName = basename($thumbnailPath);
                    $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                    
                    if (file_exists($filePath) && is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
            
            // Delete video file if it's a file type
            if (isset($item['video_type']) && $item['video_type'] === 'file' && isset($item['video_url']) && $item['video_url']) {
                $videoPath = $item['video_url'];
                if (strpos($videoPath, '/backend/dashboard/uploads/') === 0) {
                    $fileName = basename($videoPath);
                    $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                    
                    if (file_exists($filePath) && is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
        }

        $statement = $this->db->prepare('DELETE FROM experiences WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

