<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class DebtRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** @return list<array<string, mixed>> */
    public function findAllByUser(int $userId, ?string $search = null): array
    {
        $cols = 'id, user_id, debt_type, lender_name, total_amount, remaining_amount, tenor_months, remaining_tenor, monthly_installment, due_day, due_date, note, status, created_at';

        if ($search !== null && trim($search) !== '') {
            $stmt = $this->pdo->prepare(
                "SELECT {$cols}
                 FROM debts
                 WHERE user_id = :user_id AND (lender_name LIKE :search_name OR COALESCE(note, '') LIKE :search_note)
                 ORDER BY FIELD(status, 'active', 'paid'), due_date ASC, id DESC"
            );
            $term = '%' . trim($search) . '%';
            $stmt->execute([
                'user_id' => $userId,
                'search_name' => $term,
                'search_note' => $term,
            ]);
            return $stmt->fetchAll() ?: [];
        }

        $stmt = $this->pdo->prepare(
            "SELECT {$cols}
             FROM debts
             WHERE user_id = :user_id
             ORDER BY FIELD(status, 'active', 'paid'), due_date ASC, id DESC"
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndUser(int $id, int $userId, bool $forUpdate = false): ?array
    {
        $lock = $forUpdate ? ' FOR UPDATE' : '';
        $stmt = $this->pdo->prepare(
            "SELECT id, user_id, debt_type, lender_name, total_amount, remaining_amount, tenor_months, remaining_tenor, monthly_installment, due_day, due_date, note, status, created_at
             FROM debts
             WHERE id = :id AND user_id = :user_id
             LIMIT 1{$lock}"
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(
        int $userId,
        string $debtType,
        string $lenderName,
        int $totalAmount,
        int $remainingAmount,
        int $dueDay,
        string $dueDate,
        ?string $note,
        ?int $tenorMonths = null,
        ?int $remainingTenor = null,
        ?int $monthlyInstallment = null
    ): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO debts (user_id, debt_type, lender_name, total_amount, remaining_amount, tenor_months, remaining_tenor, monthly_installment, due_day, due_date, note, status)
             VALUES (:user_id, :debt_type, :lender_name, :total_amount, :remaining_amount, :tenor_months, :remaining_tenor, :monthly_installment, :due_day, :due_date, :note, 'active')"
        );
        $stmt->execute([
            'user_id' => $userId,
            'debt_type' => $debtType,
            'lender_name' => $lenderName,
            'total_amount' => $totalAmount,
            'remaining_amount' => $remainingAmount,
            'tenor_months' => $tenorMonths,
            'remaining_tenor' => $remainingTenor,
            'monthly_installment' => $monthlyInstallment,
            'due_day' => $dueDay,
            'due_date' => $dueDate,
            'note' => $note,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        int $userId,
        string $debtType,
        string $lenderName,
        int $totalAmount,
        int $remainingAmount,
        int $dueDay,
        string $dueDate,
        ?string $note,
        string $status,
        ?int $tenorMonths = null,
        ?int $remainingTenor = null,
        ?int $monthlyInstallment = null
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE debts
             SET debt_type = :debt_type,
                 lender_name = :lender_name,
                 total_amount = :total_amount,
                 remaining_amount = :remaining_amount,
                 tenor_months = :tenor_months,
                 remaining_tenor = :remaining_tenor,
                 monthly_installment = :monthly_installment,
                 due_day = :due_day,
                 due_date = :due_date,
                 note = :note,
                 status = :status
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'debt_type' => $debtType,
            'lender_name' => $lenderName,
            'total_amount' => $totalAmount,
            'remaining_amount' => $remainingAmount,
            'tenor_months' => $tenorMonths,
            'remaining_tenor' => $remainingTenor,
            'monthly_installment' => $monthlyInstallment,
            'due_day' => $dueDay,
            'due_date' => $dueDate,
            'note' => $note,
            'status' => $status,
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function updateBalance(
        int $id,
        int $userId,
        int $remainingAmount,
        string $status,
        ?int $remainingTenor = null,
        ?string $dueDate = null
    ): void {
        if ($dueDate !== null) {
            $stmt = $this->pdo->prepare(
                'UPDATE debts
                 SET remaining_amount = :remaining_amount,
                     status = :status,
                     remaining_tenor = :remaining_tenor,
                     due_date = :due_date
                 WHERE id = :id AND user_id = :user_id'
            );
            $stmt->execute([
                'remaining_amount' => $remainingAmount,
                'status' => $status,
                'remaining_tenor' => $remainingTenor,
                'due_date' => $dueDate,
                'id' => $id,
                'user_id' => $userId,
            ]);
            return;
        }

        $stmt = $this->pdo->prepare(
            'UPDATE debts
             SET remaining_amount = :remaining_amount,
                 status = :status,
                 remaining_tenor = :remaining_tenor
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'remaining_amount' => $remainingAmount,
            'status' => $status,
            'remaining_tenor' => $remainingTenor,
            'id' => $id,
            'user_id' => $userId,
        ]);
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM debts WHERE id = :id AND user_id = :user_id');
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }
}
