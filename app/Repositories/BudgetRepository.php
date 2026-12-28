<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BudgetRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findByUserAndMonth(int $userId, string $month): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, category_id, month, limit_amount
             FROM budgets
             WHERE user_id = :user_id AND month = :month'
        );
        $stmt->execute(['user_id' => $userId, 'month' => $month]);
        return $stmt->fetchAll() ?: [];
    }

    public function upsert(int $userId, int $categoryId, string $month, int $limitAmount): void
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO budgets (user_id, category_id, month, limit_amount)
             VALUES (:user_id, :category_id, :month, :limit_amount)
             ON DUPLICATE KEY UPDATE limit_amount = VALUES(limit_amount)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'month' => $month,
            'limit_amount' => $limitAmount,
        ]);
    }

    public function deleteByCategoryAndMonth(int $userId, int $categoryId, string $month): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM budgets WHERE user_id = :user_id AND category_id = :category_id AND month = :month'
        );
        $stmt->execute([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'month' => $month,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function copyFromMonthIfEmpty(int $userId, string $sourceMonth, string $targetMonth): int
    {
        $existingStmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM budgets WHERE user_id = :user_id AND month = :month'
        );
        $existingStmt->execute(['user_id' => $userId, 'month' => $targetMonth]);
        if ((int) $existingStmt->fetchColumn() > 0) {
            return 0;
        }

        $copyStmt = $this->pdo->prepare(
            'INSERT INTO budgets (user_id, category_id, month, limit_amount)
             SELECT user_id, category_id, :target_month, limit_amount
             FROM budgets
             WHERE user_id = :user_id AND month = :source_month'
        );
        $copyStmt->execute([
            'target_month' => $targetMonth,
            'user_id' => $userId,
            'source_month' => $sourceMonth,
        ]);
        return $copyStmt->rowCount();
    }
}
