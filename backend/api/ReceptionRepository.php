<?php

declare(strict_types=1);

class ReceptionRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function getAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name, title, email, picture, display_order, created_at, updated_at 
             FROM reception 
             ORDER BY display_order ASC, name ASC'
        );
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, title, email, picture, display_order, created_at, updated_at 
             FROM reception 
             WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        return $result ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO reception (name, title, email, picture, display_order) 
             VALUES (:name, :title, :email, :picture, :display_order)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'title' => $data['title'],
            'email' => $data['email'],
            'picture' => $data['picture'],
            'display_order' => $data['display_order'] ?? 0,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, array $data): bool
    {
        $fields = [];
        $params = ['id' => $id];

        if (isset($data['name'])) {
            $fields[] = 'name = :name';
            $params['name'] = $data['name'];
        }
        if (isset($data['title'])) {
            $fields[] = 'title = :title';
            $params['title'] = $data['title'];
        }
        if (isset($data['email'])) {
            $fields[] = 'email = :email';
            $params['email'] = $data['email'];
        }
        if (isset($data['picture'])) {
            $fields[] = 'picture = :picture';
            $params['picture'] = $data['picture'];
        }
        if (isset($data['display_order'])) {
            $fields[] = 'display_order = :display_order';
            $params['display_order'] = $data['display_order'];
        }

        if (empty($fields)) {
            return false;
        }

        $sql = 'UPDATE reception SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM reception WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }
}

