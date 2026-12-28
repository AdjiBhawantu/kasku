<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Core\View;
use App\Services\BalanceService;
use App\Services\BudgetService;
use App\Services\CategoryService;
use App\Services\ExportService;

final class PageController
{
    public function dashboard(Request $request): void
    {
        $this->renderAppPage('pages/dashboard', 'dashboard', 'Ringkasan · KasKu');
    }

    public function transactions(Request $request): void
    {
        $this->renderAppPage('pages/transaksi', 'transaksi', 'Transaksi · KasKu');
    }

    public function budgets(Request $request): void
    {
        $this->renderAppPage('pages/anggaran', 'anggaran', 'Anggaran & Overbudget · KasKu');
    }

    public function debts(Request $request): void
    {
        $this->renderAppPage('pages/hutang', 'hutang', 'Hutang · KasKu');
    }

    public function settings(Request $request): void
    {
        $this->renderAppPage('pages/pengaturan', 'pengaturan', 'Pengaturan · KasKu');
    }

    public function exportCsv(Request $request): void
    {
        $userId = (int) Session::userId();
        $monthParam = $request->query('month', current_month());
        $validator = new Validator();
        $month = $validator->month($monthParam, 'month', 'Bulan');
        $validator->failIfErrors();

        $service = new ExportService(Database::connection());
        $csv = $service->exportMonthlyTransactionsCsv($userId, $month);
        Response::csv("kasku-transaksi-{$month}.csv", $csv);
    }

    private function renderAppPage(string $template, string $activeNav, string $title): void
    {
        $userId = (int) Session::userId();
        $pdo = Database::connection();

        $balanceService = new BalanceService($pdo);
        $categoryService = new CategoryService($pdo);
        $budgetService = new BudgetService($pdo);

        $walletSummary = $balanceService->getWalletSummary($userId);
        $categories = $categoryService->list($userId);
        $currentBudget = $budgetService->getBudgetsForMonth($userId, current_month(), true);

        $userName = (string) Session::get('user_name', 'Pemilik');
        $userEmail = (string) Session::get('user_email', '');

        $html = View::render($template, [
            'title' => $title,
            'activeNav' => $activeNav,
            'userName' => $userName,
            'userEmail' => $userEmail,
            'userInitials' => initials($userName),
            'overbudgetCount' => $currentBudget['overbudget_count'],
            'wallets' => $walletSummary['wallets'],
            'categories' => $categories,
            'currentMonth' => current_month(),
            'todayDate' => today_date(),
            'bootData' => [
                'basePath' => base_path_url(),
                'csrfToken' => csrf_token(),
                'activePage' => $activeNav,
                'currentMonth' => current_month(),
                'todayDate' => today_date(),
                'wallets' => $walletSummary['wallets'],
                'categories' => $categories,
                'user' => [
                    'name' => $userName,
                    'email' => $userEmail,
                    'initials' => initials($userName),
                ],
            ],
        ]);

        Response::html($html);
    }
}
