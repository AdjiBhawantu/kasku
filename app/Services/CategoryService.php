<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\CategoryRepository;
use PDO;

final class CategoryService
{
    private CategoryRepository $categories;

    public function __construct(PDO $pdo)
    {
        $this->categories = new CategoryRepository($pdo);
    }

    /** @return list<array<string, mixed>> */
    public function list(int $userId, ?string $type = null): array
    {
        $rows = $this->categories->findAllByUser($userId, $type);
        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'type' => (string) $r['type'],
            'icon' => (string) $r['icon'],
        ], $rows);
    }

    /** @return array<string, mixed> */
    public function create(int $userId, string $name, string $type, string $icon = 'tag'): array
    {
        if ($this->categories->findByNameTypeAndUser($name, $type, $userId) !== null) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Kategori sudah ada.', [
                'name' => 'Nama kategori sudah digunakan.',
            ]);
        }

        $safeIcon = preg_replace('/[^a-z0-9-]/', '', strtolower($icon)) ?: 'tag';
        $id = $this->categories->create($userId, $name, $type, $safeIcon);
        return ['id' => $id, 'name' => $name, 'type' => $type, 'icon' => $safeIcon];
    }

    /** @return array<string, mixed> */
    public function update(int $userId, int $id, string $name, string $icon = 'tag'): array
    {
        $existing = $this->categories->findByIdAndUser($id, $userId);
        if ($existing === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Kategori tidak ditemukan.');
        }

        $dup = $this->categories->findByNameTypeAndUser($name, (string) $existing['type'], $userId);
        if ($dup !== null && (int) $dup['id'] !== $id) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Kategori sudah ada.', [
                'name' => 'Nama kategori sudah digunakan.',
            ]);
        }

        $safeIcon = preg_replace('/[^a-z0-9-]/', '', strtolower($icon)) ?: (string) $existing['icon'];
        $this->categories->update($id, $userId, $name, $safeIcon);

        return [
            'id' => $id,
            'name' => $name,
            'type' => (string) $existing['type'],
            'icon' => $safeIcon,
        ];
    }
}
