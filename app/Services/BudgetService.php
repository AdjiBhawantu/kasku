<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\BudgetRepository;
use App\Repositories\CategoryRepository;
use App\Repositories\TransactionRepository;
use PDO;

final class BudgetService
{
    private BudgetRepository $budgets;
    private CategoryRepository $categories;
    private TransactionRepository $transactions;

    public function __construct(PDO $pdo)
    {
        $this->budgets = new BudgetRepository($pdo);
        $this->categories = new CategoryRepository($pdo);
        $this->transactions = new TransactionRepository($pdo);
    }

    /**
     * BR-04 & BR-05: Evaluasi status berdasarkan nilai sebelum dibulatkan.
     * < 80% = Aman (#10B981)
     * 80% s.d. 100% = Mendekati Batas (#F59E0B)
     * > 100% = Overbudget (#EF4444)
     *
     * @return array{percentage_raw: float, percentage_display: int, status: string, status_label: string, color: string, is_overbudget: bool, over_amount: int, remaining_amount: int}
     */
    public static function evaluateBudgetStatus(int $spent, int $limit): array
    {
        if ($limit <= 0) {
            return [
                'percentage_raw' => 0.0,
                'percentage_display' => 0,
                'status' => 'unset',
                'status_label' => 'Belum diatur',
                'color' => '#94949E',
                'is_overbudget' => false,
                'over_amount' => 0,
                'remaining_amount' => 0,
            ];
        }

        $raw = ($spent / $limit) * 100;
        $display = (int) round($raw);

        if ($raw > 100.0) {
            $status = 'overbudget';
            $label = 'Overbudget';
            $color = '#EF4444';
        } elseif ($raw >= 80.0) {
            $status = 'warning';
            $label = 'Mendekati Batas';
            $color = '#F59E0B';
        } else {
            $status = 'safe';
            $label = 'Aman';
            $color = '#10B981';
        }

        return [
            'percentage_raw' => $raw,
            'percentage_display' => $display,
            'status' => $status,
            'status_label' => $label,
            'color' => $color,
            'is_overbudget' => $raw > 100.0,
            'over_amount' => max(0, $spent - $limit),
            'remaining_amount' => max(0, $limit - $spent),
        ];
    }

    /**
     * BR-06: KPI Overbudget berstatus Waspada jika minimal satu kategori overbudget; selain itu Aman.
     */
    public static function summarizeOverbudget(int $overbudgetCount): string
    {
        return $overbudgetCount > 0 ? 'Waspada' : 'Aman';
    }

    /**
     * @return array{month: string, month_label: string, copied_from_previous: bool, overbudget_count: int, kpi_status: string, items: list<array<string, mixed>>}
     */
    public function getBudgetsForMonth(int $userId, string $month, bool $autoCopyPrevious = true): array
    {
        $copied = false;
        if ($autoCopyPrevious) {
            // FR-BGT-04: Salin batas bulan sebelumnya jika bulan ini belum diatur.
            $copiedCount = $this->budgets->copyFromMonthIfEmpty($userId, previous_month($month), $month);
            $copied = $copiedCount > 0;
        }

        [$start, $end] = month_bounds($month);
        $expenseCategories = $this->categories->findAllByUser($userId, 'expense');
        $budgetRows = $this->budgets->findByUserAndMonth($userId, $month);
        $spentMap = $this->transactions->spentByCategory($userId, $start, $end);

        $limitMap = [];
        foreach ($budgetRows as $row) {
            $limitMap[(int) $row['category_id']] = (int) $row['limit_amount'];
        }

        $items = [];
        $overbudgetCount = 0;

        foreach ($expenseCategories as $cat) {
            $catId = (int) $cat['id'];
            $limit = $limitMap[$catId] ?? 0;
            $spent = $spentMap[$catId] ?? 0;
            $eval = self::evaluateBudgetStatus($spent, $limit);

            if ($eval['is_overbudget']) {
                $overbudgetCount++;
            }

            $items[] = [
                'category_id' => $catId,
                'category_name' => (string) $cat['name'],
                'category_icon' => (string) $cat['icon'],
                'month' => $month,
                'limit_amount' => $limit,
                'spent_amount' => $spent,
                'percentage_raw' => $eval['percentage_raw'],
                'percentage' => $eval['percentage_display'],
                'status' => $eval['status'],
                'status_label' => $eval['status_label'],
                'color' => $eval['color'],
                'is_overbudget' => $eval['is_overbudget'],
                'over_amount' => $eval['over_amount'],
                'remaining_amount' => $eval['remaining_amount'],
            ];
        }

        // FR-BGT-03: Urutkan dari persentase tertinggi ke terendah.
        usort($items, static function (array $a, array $b): int {
            $aSet = $a['limit_amount'] > 0 ? 1 : 0;
            $bSet = $b['limit_amount'] > 0 ? 1 : 0;
            if ($aSet !== $bSet) {
                return $bSet <=> $aSet;
            }
            if ($a['percentage_raw'] !== $b['percentage_raw']) {
                return $b['percentage_raw'] <=> $a['percentage_raw'];
            }
            return $b['spent_amount'] <=> $a['spent_amount'];
        });

        return [
            'month' => $month,
            'month_label' => format_month_id($month),
            'copied_from_previous' => $copied,
            'overbudget_count' => $overbudgetCount,
            'kpi_status' => self::summarizeOverbudget($overbudgetCount),
            'items' => $items,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function saveLimit(int $userId, int $categoryId, string $month, int $limitAmount): array
    {
        $category = $this->categories->findByIdAndUser($categoryId, $userId);
        if ($category === null || $category['type'] !== 'expense') {
            throw new HttpException(404, 'NOT_FOUND', 'Kategori pengeluaran tidak ditemukan.');
        }

        if ($limitAmount <= 0) {
            $this->budgets->deleteByCategoryAndMonth($userId, $categoryId, $month);
        } else {
            $this->budgets->upsert($userId, $categoryId, $month, $limitAmount);
        }

        $result = $this->getBudgetsForMonth($userId, $month, false);
        foreach ($result['items'] as $item) {
            if ($item['category_id'] === $categoryId) {
                return $item;
            }
        }
        return ['category_id' => $categoryId, 'month' => $month, 'limit_amount' => $limitAmount];
    }
}
