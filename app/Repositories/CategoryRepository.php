<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CategoryRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findAllByUser(int $userId, ?string $type = null): array
    {
        if ($type !== null) {
            $stmt = $this->pdo->prepare(
                'SELECT id, user_id, name, type, icon
                 FROM categories
                 WHERE user_id = :user_id AND type = :type
                 ORDER BY name ASC'
            );
            $stmt->execute(['user_id' => $userId, 'type' => $type]);
            return $stmt->fetchAll() ?: [];
        }

        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, icon
             FROM categories
             WHERE user_id = :user_id
             ORDER BY type ASC, name ASC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, icon
             FROM categories
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    /** @return array<string, mixed>|null */
    public function findByNameTypeAndUser(string $name, string $type, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, icon
             FROM categories
             WHERE user_id = :user_id AND name = :name AND type = :type
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId, 'name' => $name, 'type' => $type]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(int $userId, string $name, string $type, string $icon): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO categories (user_id, name, type, icon) VALUES (:user_id, :name, :type, :icon)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
            'icon' => $icon,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(int $id, int $userId, string $name, string $icon): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE categories SET name = :name, icon = :icon WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'name' => $name,
            'icon' => $icon,
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }
}
