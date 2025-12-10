<?php

declare(strict_types=1);

final class EventRepository
{
    private \PDO $db;
    private ?bool $hasDisplayOrder = null;

    public function __construct(\PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Check if display_order column exists in the events table.
     */
    private function hasDisplayOrderColumn(): bool
    {
        if ($this->hasDisplayOrder !== null) {
            return $this->hasDisplayOrder;
        }

        // Default to false to be safe
        $this->hasDisplayOrder = false;

        try {
            // Check if column exists using information_schema
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM information_schema.COLUMNS 
                 WHERE TABLE_SCHEMA = DATABASE() 
                 AND TABLE_NAME = 'events' 
                 AND COLUMN_NAME = 'display_order'"
            );
            $stmt->execute();
            $count = (int)$stmt->fetchColumn();
            $this->hasDisplayOrder = $count > 0;
        } catch (\Exception $e) {
            // If check fails, assume column doesn't exist
            $this->hasDisplayOrder = false;
        }

        return $this->hasDisplayOrder;
    }

    /**
     * Returns all events with optional pagination and search.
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
        $countSql = "SELECT COUNT(*) as total FROM events $whereClause";
        $countStmt = $this->db->prepare($countSql);
        foreach ($params as $key => $value) {
            $countStmt->bindValue($key, $value);
        }
        $countStmt->execute();
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated data
        $displayOrderColumn = $this->hasDisplayOrderColumn() ? 'display_order' : '0 as display_order';
        $orderBy = $this->hasDisplayOrderColumn() ? 'display_order ASC, created_at DESC' : 'created_at DESC';
        
        $sql = "SELECT id, title, description, cover_image, images, videos, $displayOrderColumn, created_at, updated_at 
                FROM events 
                $whereClause 
                ORDER BY $orderBy 
                LIMIT :limit OFFSET :offset";
        
        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue(':limit', $perPage, \PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $statement->execute();
        
        $records = $statement->fetchAll();
        
        // Decode JSON fields
        foreach ($records as &$record) {
            if (isset($record['images'])) {
                $record['images'] = json_decode($record['images'] ?? '[]', true) ?: [];
            }
            if (isset($record['videos'])) {
                $record['videos'] = json_decode($record['videos'] ?? '[]', true) ?: [];
            }
        }
        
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
     * Returns all events without pagination (for dashboard).
     *
     * @param string|null $search Search term
     * @return array<int, array<string, mixed>>
     */
    public function getAll(?string $search = null): array
    {
        $whereClause = '';
        $params = [];
        
        if ($search !== null && $search !== '') {
            $searchTerm = '%' . $search . '%';
            $whereClause = 'WHERE title LIKE :search_title OR description LIKE :search_description';
            $params[':search_title'] = $searchTerm;
            $params[':search_description'] = $searchTerm;
        }
        
        $displayOrderColumn = $this->hasDisplayOrderColumn() ? 'display_order' : '0 as display_order';
        $orderBy = $this->hasDisplayOrderColumn() ? 'display_order ASC, created_at DESC' : 'created_at DESC';
        
        $sql = "SELECT id, title, description, cover_image, images, videos, $displayOrderColumn, created_at, updated_at 
                FROM events 
                $whereClause 
                ORDER BY $orderBy";
        
        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->execute();

        $records = $statement->fetchAll();
        
        // Decode JSON fields
        foreach ($records as &$record) {
            if (isset($record['images'])) {
                $record['images'] = json_decode($record['images'] ?? '[]', true) ?: [];
            }
            if (isset($record['videos'])) {
                $record['videos'] = json_decode($record['videos'] ?? '[]', true) ?: [];
            }
        }

        return $records;
    }

    /**
     * Returns a single event by id.
     */
    public function find(int $id): ?array
    {
        $displayOrderColumn = $this->hasDisplayOrderColumn() ? 'display_order' : '0 as display_order';
        $statement = $this->db->prepare(
            "SELECT id, title, description, cover_image, images, videos, $displayOrderColumn, created_at, updated_at FROM events WHERE id = :id"
        );
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);
        $statement->execute();

        /** @var array<string, mixed>|false $record */
        $record = $statement->fetch();

        if (!$record) {
            return null;
        }

        // Decode JSON fields
        if (isset($record['images'])) {
            $record['images'] = json_decode($record['images'] ?? '[]', true) ?: [];
        }
        if (isset($record['videos'])) {
            $record['videos'] = json_decode($record['videos'] ?? '[]', true) ?: [];
        }

        return $record;
    }

    /**
     * Inserts a new event record.
     *
     * @param array{title: string, description?: string|null, cover_image?: string|null, images?: array, videos?: array} $data
     */
    public function create(array $data): array
    {
        $hasDisplayOrder = $this->hasDisplayOrderColumn();
        
        if ($hasDisplayOrder) {
            // Get the maximum display_order and add 1 for the new event
            $maxOrderStmt = $this->db->query('SELECT COALESCE(MAX(display_order), 0) + 1 as next_order FROM events');
            $maxOrder = (int)$maxOrderStmt->fetchColumn();
            
            $statement = $this->db->prepare(
                'INSERT INTO events (title, description, cover_image, images, videos, display_order, created_at, updated_at) 
                 VALUES (:title, :description, :cover_image, :images, :videos, :display_order, NOW(), NOW())'
            );
            $statement->bindValue(':title', $data['title']);
            $statement->bindValue(':description', $data['description'] ?? null);
            $statement->bindValue(':cover_image', $data['cover_image'] ?? null);
            $statement->bindValue(':images', json_encode($data['images'] ?? [], JSON_THROW_ON_ERROR));
            $statement->bindValue(':videos', json_encode($data['videos'] ?? [], JSON_THROW_ON_ERROR));
            $statement->bindValue(':display_order', $maxOrder, \PDO::PARAM_INT);
        } else {
            $statement = $this->db->prepare(
                'INSERT INTO events (title, description, cover_image, images, videos, created_at, updated_at) 
                 VALUES (:title, :description, :cover_image, :images, :videos, NOW(), NOW())'
            );
            $statement->bindValue(':title', $data['title']);
            $statement->bindValue(':description', $data['description'] ?? null);
            $statement->bindValue(':cover_image', $data['cover_image'] ?? null);
            $statement->bindValue(':images', json_encode($data['images'] ?? [], JSON_THROW_ON_ERROR));
            $statement->bindValue(':videos', json_encode($data['videos'] ?? [], JSON_THROW_ON_ERROR));
        }
        
        $statement->execute();

        return $this->find((int)$this->db->lastInsertId()) ?? [];
    }

    /**
     * Updates an existing event record.
     *
     * @param array{title?: string, description?: string|null, cover_image?: string|null, images?: array, videos?: array} $data
     */
    public function update(int $id, array $data): ?array
    {
        // Get the current item to check for old files
        $currentItem = $this->find($id);
        if (!$currentItem) {
            return null;
        }

        $oldCoverImage = $currentItem['cover_image'] ?? '';
        $newCoverImage = $data['cover_image'] ?? null;

        // Delete old cover image if path is being updated
        if ($newCoverImage !== null && $oldCoverImage !== '' && $oldCoverImage !== $newCoverImage) {
            if (strpos($oldCoverImage, '/backend/dashboard/uploads/') === 0) {
                $fileName = basename($oldCoverImage);
                $oldFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                
                if (file_exists($oldFilePath) && is_file($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
        }

        // Delete old images that are no longer in the new list
        $oldImages = $currentItem['images'] ?? [];
        $newImages = $data['images'] ?? null;
        if ($newImages !== null) {
            $oldImagePaths = array_column($oldImages, 'path');
            $newImagePaths = array_column($newImages, 'path');
            $imagesToDelete = array_diff($oldImagePaths, $newImagePaths);
            
            foreach ($imagesToDelete as $imagePath) {
                if (strpos($imagePath, '/backend/dashboard/uploads/') === 0) {
                    $fileName = basename($imagePath);
                    $imageFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                    
                    if (file_exists($imageFilePath) && is_file($imageFilePath)) {
                        @unlink($imageFilePath);
                    }
                }
            }
        }

        // Delete old videos that are no longer in the new list (only file-based videos)
        $oldVideos = $currentItem['videos'] ?? [];
        $newVideos = $data['videos'] ?? null;
        if ($newVideos !== null) {
            $oldVideoPaths = [];
            foreach ($oldVideos as $video) {
                if (isset($video['type']) && $video['type'] === 'file' && isset($video['path'])) {
                    $oldVideoPaths[] = $video['path'];
                }
            }
            
            $newVideoPaths = [];
            foreach ($newVideos as $video) {
                if (isset($video['type']) && $video['type'] === 'file' && isset($video['path'])) {
                    $newVideoPaths[] = $video['path'];
                }
            }
            
            $videosToDelete = array_diff($oldVideoPaths, $newVideoPaths);
            
            foreach ($videosToDelete as $videoPath) {
                if (strpos($videoPath, '/backend/dashboard/uploads/') === 0) {
                    $fileName = basename($videoPath);
                    $videoFilePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                    
                    if (file_exists($videoFilePath) && is_file($videoFilePath)) {
                        @unlink($videoFilePath);
                    }
                }
            }
        }

        $fields = [];
        $params = [':id' => $id];

        foreach (['title', 'description', 'cover_image'] as $column) {
            if (array_key_exists($column, $data)) {
                $fields[] = sprintf('%s = :%s', $column, $column);
                $params[sprintf(':%s', $column)] = $data[$column];
            }
        }

        if (array_key_exists('images', $data)) {
            $fields[] = 'images = :images';
            $params[':images'] = json_encode($data['images'], JSON_THROW_ON_ERROR);
        }

        if (array_key_exists('videos', $data)) {
            $fields[] = 'videos = :videos';
            $params[':videos'] = json_encode($data['videos'], JSON_THROW_ON_ERROR);
        }

        if (empty($fields)) {
            return $this->find($id);
        }

        $sql = sprintf(
            'UPDATE events SET %s, updated_at = NOW() WHERE id = :id',
            implode(', ', $fields)
        );

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->execute();

        return $this->find($id);
    }

    /**
     * Updates display order for multiple events (for drag-and-drop reordering).
     *
     * @param array<int, int> $orderMap Array of [event_id => display_order]
     */
    public function updateOrder(array $orderMap): bool
    {
        if (!$this->hasDisplayOrderColumn()) {
            return false;
        }

        $this->db->beginTransaction();
        
        try {
            foreach ($orderMap as $eventId => $displayOrder) {
                $statement = $this->db->prepare(
                    'UPDATE events SET display_order = :display_order, updated_at = NOW() WHERE id = :id'
                );
                $statement->bindValue(':id', (int)$eventId, \PDO::PARAM_INT);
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
        // Get the item first to delete associated files
        $item = $this->find($id);
        
        if ($item) {
            // Delete cover image
            if (isset($item['cover_image']) && $item['cover_image']) {
                $coverPath = $item['cover_image'];
                if (strpos($coverPath, '/backend/dashboard/uploads/') === 0) {
                    $fileName = basename($coverPath);
                    $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                    
                    if (file_exists($filePath) && is_file($filePath)) {
                        @unlink($filePath);
                    }
                }
            }
            
            // Delete images
            $images = $item['images'] ?? [];
            foreach ($images as $image) {
                if (isset($image['path'])) {
                    $imagePath = $image['path'];
                    if (strpos($imagePath, '/backend/dashboard/uploads/') === 0) {
                        $fileName = basename($imagePath);
                        $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                        
                        if (file_exists($filePath) && is_file($filePath)) {
                            @unlink($filePath);
                        }
                    }
                }
            }
            
            // Delete videos (only file-based)
            $videos = $item['videos'] ?? [];
            foreach ($videos as $video) {
                if (isset($video['type']) && $video['type'] === 'file' && isset($video['path'])) {
                    $videoPath = $video['path'];
                    if (strpos($videoPath, '/backend/dashboard/uploads/') === 0) {
                        $fileName = basename($videoPath);
                        $filePath = __DIR__ . '/../dashboard/uploads/' . $fileName;
                        
                        if (file_exists($filePath) && is_file($filePath)) {
                            @unlink($filePath);
                        }
                    }
                }
            }
        }

        $statement = $this->db->prepare('DELETE FROM events WHERE id = :id');
        $statement->bindValue(':id', $id, \PDO::PARAM_INT);

        return $statement->execute();
    }
}

