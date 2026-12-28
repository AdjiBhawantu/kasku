<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\BalanceService;
use App\Services\BudgetService;
use App\Services\CashflowService;
use App\Services\DebtService;
use App\Services\TransactionService;

final class DashboardApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $pdo = Database::connection();
        $month = current_month();

        $balanceService = new BalanceService($pdo);
        $budgetService = new BudgetService($pdo);
        $debtService = new DebtService($pdo);
        $txService = new TransactionService($pdo);

        $walletSummary = $balanceService->getWalletSummary($userId);
        $monthlySummary = $balanceService->getMonthlySummary($userId, $month);
        $budgetData = $budgetService->getBudgetsForMonth($userId, $month, true);
        $debtData = $debtService->list($userId);
        $recentTx = $txService->list($userId, [
            'page' => 1,
            'per_page' => 5,
            'search' => (string) $request->query('search', ''),
        ]);

        $activeDebts = array_values(array_filter(
            $debtData['items'],
            static fn (array $d): bool => $d['status'] === 'active'
        ));

        Response::jsonSuccess([
            'month' => $month,
            'month_label' => format_month_id($month),
            'wallets' => $walletSummary['wallets'],
            'cash_balance' => $walletSummary['cash_balance'],
            'bank_balance' => $walletSummary['bank_balance'],
            'available_funds' => $walletSummary['available_funds'],
            'monthly_income' => $monthlySummary['income'],
            'monthly_expense' => $monthlySummary['expense'],
            'monthly_net' => $monthlySummary['net'],
            'savings_ratio' => $monthlySummary['savings_ratio'],
            'overbudget_count' => $budgetData['overbudget_count'],
            'overbudget_status' => $budgetData['kpi_status'],
            'debt_active_count' => $debtData['active_count'],
            'debt_total_remaining' => $debtData['total_remaining'],
            'top_budgets' => array_slice(
                array_values(array_filter($budgetData['items'], static fn (array $b): bool => $b['limit_amount'] > 0)),
                0,
                4
            ),
            'active_debts' => array_slice($activeDebts, 0, 4),
            'recent_transactions' => $recentTx['items'],
        ]);
    }

    public function cashflow(Request $request): void
    {
        $userId = (int) Session::userId();
        $rangeParam = (string) $request->query('range', 'weekly');
        $range = $rangeParam === 'monthly' ? 'monthly' : 'weekly';
        $monthParam = $request->query('month');
        $month = is_string($monthParam) ? $monthParam : null;

        $service = new CashflowService(Database::connection());
        Response::jsonSuccess($service->getCashflow($userId, $range, $month));
    }
}
