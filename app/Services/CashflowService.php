<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TransactionRepository;
use DateTimeImmutable;
use PDO;

final class CashflowService
{
    private TransactionRepository $transactions;

    public function __construct(PDO $pdo)
    {
        $this->transactions = new TransactionRepository($pdo);
    }

    /**
     * BR-11: Grafik bulanan: M1 = 1-7, M2 = 8-14, M3 = 15-21, M4 = 22-akhir bulan.
     */
    public static function bucketIndexForDay(int $day): int
    {
        if ($day <= 7) {
            return 0;
        }
        if ($day <= 14) {
            return 1;
        }
        if ($day <= 21) {
            return 2;
        }
        return 3;
    }

    /**
     * FR-CHT-02 & FR-CHT-03: Mingguan (7 hari terakhir termasuk hari ini) & Bulanan (bulan berjalan per minggu).
     *
     * @return array{range: string, subtitle: string, period_label: string, buckets: list<array{label: string, full_label: string, income: int, expense: int}>, totals: array{income: int, expense: int, net: int}}
     */
    public function getCashflow(int $userId, string $range = 'weekly', ?string $month = null): array
    {
        if ($range === 'monthly') {
            $targetMonth = ($month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month))
                ? $month
                : current_month();
            return $this->getMonthlyCashflow($userId, $targetMonth);
        }

        return $this->getWeeklyCashflow($userId);
    }

    /**
     * @return array{range: string, subtitle: string, period_label: string, buckets: list<array{label: string, full_label: string, income: int, expense: int}>, totals: array{income: int, expense: int, net: int}}
     */
    private function getWeeklyCashflow(int $userId): array
    {
        $today = new DateTimeImmutable('today');
        $start = $today->modify('-6 days');
        $rows = $this->transactions->dailyTotals($userId, $start->format('Y-m-d'), $today->format('Y-m-d'));

        $byDate = [];
        foreach ($rows as $row) {
            $byDate[$row['transaction_date']] = $row;
        }

        $buckets = [];
        $totalIncome = 0;
        $totalExpense = 0;

        for ($i = 0; $i < 7; $i++) {
            $day = $start->modify("+{$i} days");
            $dateStr = $day->format('Y-m-d');
            $inc = (int) ($byDate[$dateStr]['income'] ?? 0);
            $exp = (int) ($byDate[$dateStr]['expense'] ?? 0);
            $totalIncome += $inc;
            $totalExpense += $exp;

            $buckets[] = [
                'label' => day_short_id($dateStr),
                'full_label' => format_date_id($dateStr),
                'income' => $inc,
                'expense' => $exp,
            ];
        }

        return [
            'range' => 'weekly',
            'subtitle' => 'Perbandingan arus kas 7 hari terakhir',
            'period_label' => format_date_id($start->format('Y-m-d')) . ' – ' . format_date_id($today->format('Y-m-d')),
            'buckets' => $buckets,
            'totals' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'net' => $totalIncome - $totalExpense,
            ],
        ];
    }

    /**
     * @return array{range: string, subtitle: string, period_label: string, buckets: list<array{label: string, full_label: string, income: int, expense: int}>, totals: array{income: int, expense: int, net: int}}
     */
    private function getMonthlyCashflow(int $userId, string $month): array
    {
        [$startDate, $endDate] = month_bounds($month);
        $lastDay = (int) substr($endDate, 8, 2);
        $rows = $this->transactions->dailyTotals($userId, $startDate, $endDate);

        $buckets = [
            ['label' => 'M1', 'full_label' => 'Minggu 1 (1–7)', 'income' => 0, 'expense' => 0],
            ['label' => 'M2', 'full_label' => 'Minggu 2 (8–14)', 'income' => 0, 'expense' => 0],
            ['label' => 'M3', 'full_label' => 'Minggu 3 (15–21)', 'income' => 0, 'expense' => 0],
            ['label' => 'M4', 'full_label' => "Minggu 4 (22–{$lastDay})", 'income' => 0, 'expense' => 0],
        ];

        $totalIncome = 0;
        $totalExpense = 0;

        foreach ($rows as $row) {
            $day = (int) substr($row['transaction_date'], 8, 2);
            $idx = self::bucketIndexForDay($day);
            $buckets[$idx]['income'] += $row['income'];
            $buckets[$idx]['expense'] += $row['expense'];
            $totalIncome += $row['income'];
            $totalExpense += $row['expense'];
        }

        return [
            'range' => 'monthly',
            'subtitle' => 'Perbandingan arus kas bulan ' . format_month_id($month),
            'period_label' => format_month_id($month),
            'buckets' => $buckets,
            'totals' => [
                'income' => $totalIncome,
                'expense' => $totalExpense,
                'net' => $totalIncome - $totalExpense,
            ],
        ];
    }
}
