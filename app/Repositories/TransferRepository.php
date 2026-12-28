<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TransferRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findByUser(int $userId, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->pdo->prepare(
            "SELECT
                tr.id, tr.user_id, tr.from_wallet_id, tr.to_wallet_id, tr.amount,
                tr.note, tr.transfer_date, tr.created_at,
                wf.name AS from_wallet_name, wf.type AS from_wallet_type,
                wt.name AS to_wallet_name, wt.type AS to_wallet_type
             FROM transfers tr
             INNER JOIN wallets wf ON wf.id = tr.from_wallet_id AND wf.user_id = tr.user_id
             INNER JOIN wallets wt ON wt.id = tr.to_wallet_id AND wt.user_id = tr.user_id
             WHERE tr.user_id = :user_id
             ORDER BY tr.transfer_date DESC, tr.id DESC
             LIMIT {$limit}"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, from_wallet_id, to_wallet_id, amount, note, transfer_date, created_at
             FROM transfers
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(
        int $userId,
        int $fromWalletId,
        int $toWalletId,
        int $amount,
        ?string $note,
        string $transferDate
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO transfers (user_id, from_wallet_id, to_wallet_id, amount, note, transfer_date)
             VALUES (:user_id, :from_wallet_id, :to_wallet_id, :amount, :note, :transfer_date)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'from_wallet_id' => $fromWalletId,
            'to_wallet_id' => $toWalletId,
            'amount' => $amount,
            'note' => $note,
            'transfer_date' => $transferDate,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM transfers WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
