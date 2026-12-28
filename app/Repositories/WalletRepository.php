<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class WalletRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findAllByUser(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT id, user_id, name, type, initial_balance, updated_at
             FROM wallets
             WHERE user_id = :user_id
             ORDER BY FIELD(type, 'cash', 'bank')"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, user_id, name, type, initial_balance, updated_at
             FROM wallets
             WHERE id = :id AND user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(int $userId, string $name, string $type, int $initialBalance = 0): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO wallets (user_id, name, type, initial_balance) VALUES (:user_id, :name, :type, :initial_balance)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'name' => $name,
            'type' => $type,
            'initial_balance' => $initialBalance,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function updateInitialBalance(int $id, int $userId, int $initialBalance): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE wallets SET initial_balance = :initial_balance WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'initial_balance' => $initialBalance,
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Hitung saldo tiap dompet sesuai BR-01 (tidak disimpan terpisah, BR-07).
     *
     * @return list<array<string, mixed>>
     */
    public function getWalletsWithComputedBalances(int $userId): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                w.id,
                w.name,
                w.type,
                w.initial_balance,
                COALESCE((
                    SELECT SUM(CASE WHEN t.type = 'income' THEN t.amount ELSE -t.amount END)
                    FROM transactions t
                    WHERE t.user_id = w.user_id AND t.wallet_id = w.id
                ), 0) AS trx_net,
                COALESCE((
                    SELECT SUM(tr_in.amount)
                    FROM transfers tr_in
                    WHERE tr_in.user_id = w.user_id AND tr_in.to_wallet_id = w.id
                ), 0) AS transfer_in,
                COALESCE((
                    SELECT SUM(tr_out.amount)
                    FROM transfers tr_out
                    WHERE tr_out.user_id = w.user_id AND tr_out.from_wallet_id = w.id
                ), 0) AS transfer_out
             FROM wallets w
             WHERE w.user_id = :user_id
             ORDER BY FIELD(w.type, 'cash', 'bank')"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }
}
