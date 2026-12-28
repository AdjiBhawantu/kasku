<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class DebtPaymentRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findByDebtIds(array $debtIds): array
    {
        if ($debtIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($debtIds), '?'));
        $stmt = $this->pdo->prepare(
            "SELECT dp.id, dp.debt_id, dp.wallet_id, dp.transaction_id, dp.amount, dp.installments_paid, dp.paid_at,
                    w.name AS wallet_name
             FROM debt_payments dp
             LEFT JOIN wallets w ON w.id = dp.wallet_id
             WHERE dp.debt_id IN ({$placeholders})
             ORDER BY dp.paid_at DESC, dp.id DESC"
        );
        $stmt->execute(array_values($debtIds));
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findByTransactionId(int $transactionId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, debt_id, wallet_id, transaction_id, amount, installments_paid, paid_at
             FROM debt_payments
             WHERE transaction_id = :transaction_id
             LIMIT 1'
        );
        $stmt->execute(['transaction_id' => $transactionId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(
        int $debtId,
        ?int $walletId,
        ?int $transactionId,
        int $amount,
        string $paidAt,
        int $installmentsPaid = 1
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO debt_payments (debt_id, wallet_id, transaction_id, amount, installments_paid, paid_at)
             VALUES (:debt_id, :wallet_id, :transaction_id, :amount, :installments_paid, :paid_at)'
        );
        $stmt->execute([
            'debt_id' => $debtId,
            'wallet_id' => $walletId,
            'transaction_id' => $transactionId,
            'amount' => $amount,
            'installments_paid' => max(1, $installmentsPaid),
            'paid_at' => $paidAt,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function deleteById(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM debt_payments WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function deleteByDebtId(int $debtId): int
    {
        $stmt = $this->pdo->prepare('DELETE FROM debt_payments WHERE debt_id = :debt_id');
        $stmt->execute(['debt_id' => $debtId]);
        return $stmt->rowCount();
    }
}
