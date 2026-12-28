<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TransactionRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /**
     * @param array{filter?: string, search?: string, month?: string, limit?: int, offset?: int} $options
     * @return list<array<string, mixed>>
     */
    public function findPaginated(int $userId, array $options = []): array
    {
        [$where, $params] = $this->buildFilterClause($userId, $options);
        $limit = max(1, min(100, (int) ($options['limit'] ?? 20)));
        $offset = max(0, (int) ($options['offset'] ?? 0));

        $sql = "SELECT
                    t.id, t.user_id, t.wallet_id, t.category_id, t.type, t.amount, t.note,
                    t.transaction_date, t.created_at,
                    w.name AS wallet_name, w.type AS wallet_type,
                    c.name AS category_name, c.icon AS category_icon,
                    dp.debt_id AS linked_debt_id
                FROM transactions t
                INNER JOIN wallets w ON w.id = t.wallet_id AND w.user_id = t.user_id
                INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
                LEFT JOIN debt_payments dp ON dp.transaction_id = t.id
                WHERE {$where}
                ORDER BY t.transaction_date DESC, t.id DESC
                LIMIT {$limit} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll() ?: [];
    }

    /**
     * @param array{filter?: string, search?: string, month?: string} $options
     */
    public function countFiltered(int $userId, array $options = []): int
    {
        [$where, $params] = $this->buildFilterClause($userId, $options);
        $sql = "SELECT COUNT(*)
                FROM transactions t
                INNER JOIN wallets w ON w.id = t.wallet_id AND w.user_id = t.user_id
                INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
                WHERE {$where}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function findAllForExport(int $userId, string $startDate, string $endDate): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                t.transaction_date, t.type, c.name AS category_name,
                w.name AS wallet_name, t.amount, t.note
             FROM transactions t
             INNER JOIN wallets w ON w.id = t.wallet_id AND w.user_id = t.user_id
             INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.user_id = :user_id
               AND t.transaction_date BETWEEN :start_date AND :end_date
             ORDER BY t.transaction_date ASC, t.id ASC"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        return $stmt->fetchAll() ?: [];
    }

    /** @return array<string, mixed>|null */
    public function findByIdAndUser(int $id, int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT t.id, t.user_id, t.wallet_id, t.category_id, t.type, t.amount, t.note,
                    t.transaction_date, t.created_at,
                    w.name AS wallet_name, w.type AS wallet_type,
                    c.name AS category_name, c.icon AS category_icon
             FROM transactions t
             INNER JOIN wallets w ON w.id = t.wallet_id AND w.user_id = t.user_id
             INNER JOIN categories c ON c.id = t.category_id AND c.user_id = t.user_id
             WHERE t.id = :id AND t.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function create(
        int $userId,
        int $walletId,
        int $categoryId,
        string $type,
        int $amount,
        string $note,
        string $transactionDate
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO transactions (user_id, wallet_id, category_id, type, amount, note, transaction_date)
             VALUES (:user_id, :wallet_id, :category_id, :type, :amount, :note, :transaction_date)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'wallet_id' => $walletId,
            'category_id' => $categoryId,
            'type' => $type,
            'amount' => $amount,
            'note' => $note,
            'transaction_date' => $transactionDate,
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function update(
        int $id,
        int $userId,
        int $walletId,
        int $categoryId,
        string $type,
        int $amount,
        string $note,
        string $transactionDate
    ): bool {
        $stmt = $this->pdo->prepare(
            'UPDATE transactions
             SET wallet_id = :wallet_id,
                 category_id = :category_id,
                 type = :type,
                 amount = :amount,
                 note = :note,
                 transaction_date = :transaction_date
             WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([
            'wallet_id' => $walletId,
            'category_id' => $categoryId,
            'type' => $type,
            'amount' => $amount,
            'note' => $note,
            'transaction_date' => $transactionDate,
            'id' => $id,
            'user_id' => $userId,
        ]);
        return $stmt->rowCount() >= 0;
    }

    public function delete(int $id, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM transactions WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute(['id' => $id, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * @return array{income: int, expense: int}
     */
    public function sumByDateRange(int $userId, string $startDate, string $endDate): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS total_income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS total_expense
             FROM transactions
             WHERE user_id = :user_id AND transaction_date BETWEEN :start_date AND :end_date"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        $row = $stmt->fetch() ?: ['total_income' => 0, 'total_expense' => 0];
        return [
            'income' => (int) $row['total_income'],
            'expense' => (int) $row['total_expense'],
        ];
    }

    /**
     * @return list<array{transaction_date: string, income: int, expense: int}>
     */
    public function dailyTotals(int $userId, string $startDate, string $endDate): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT
                transaction_date,
                COALESCE(SUM(CASE WHEN type = 'income' THEN amount ELSE 0 END), 0) AS income,
                COALESCE(SUM(CASE WHEN type = 'expense' THEN amount ELSE 0 END), 0) AS expense
             FROM transactions
             WHERE user_id = :user_id AND transaction_date BETWEEN :start_date AND :end_date
             GROUP BY transaction_date
             ORDER BY transaction_date ASC"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        $rows = $stmt->fetchAll() ?: [];
        return array_map(static fn (array $r): array => [
            'transaction_date' => (string) $r['transaction_date'],
            'income' => (int) $r['income'],
            'expense' => (int) $r['expense'],
        ], $rows);
    }

    /**
     * @return array<int, int> [category_id => spent]
     */
    public function spentByCategory(int $userId, string $startDate, string $endDate): array
    {
        $stmt = $this->pdo->prepare(
            "SELECT category_id, COALESCE(SUM(amount), 0) AS total_spent
             FROM transactions
             WHERE user_id = :user_id
               AND type = 'expense'
               AND transaction_date BETWEEN :start_date AND :end_date
             GROUP BY category_id"
        );
        $stmt->execute([
            'user_id' => $userId,
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]);
        $map = [];
        foreach ($stmt->fetchAll() ?: [] as $row) {
            $map[(int) $row['category_id']] = (int) $row['total_spent'];
        }
        return $map;
    }

    /**
     * @param array{filter?: string, search?: string, month?: string} $options
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildFilterClause(int $userId, array $options): array
    {
        $where = ['t.user_id = :user_id'];
        $params = ['user_id' => $userId];

        $filter = (string) ($options['filter'] ?? 'all');
        if ($filter === 'income' || $filter === 'expense') {
            $where[] = 't.type = :filter_type';
            $params['filter_type'] = $filter;
        } elseif ($filter === 'cash' || $filter === 'bank') {
            $where[] = 'w.type = :filter_wallet';
            $params['filter_wallet'] = $filter;
        }

        $search = trim((string) ($options['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(t.note LIKE :search_note OR c.name LIKE :search_cat)';
            $params['search_note'] = '%' . $search . '%';
            $params['search_cat'] = '%' . $search . '%';
        }

        $month = (string) ($options['month'] ?? '');
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            [$start, $end] = month_bounds($month);
            $where[] = 't.transaction_date BETWEEN :month_start AND :month_end';
            $params['month_start'] = $start;
            $params['month_end'] = $end;
        }

        return [implode(' AND ', $where), $params];
    }
}
