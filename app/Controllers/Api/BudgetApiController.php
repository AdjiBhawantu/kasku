<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\BudgetService;

final class BudgetApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $monthParam = (string) $request->query('month', current_month());
        $v = new Validator();
        $month = $v->month($monthParam, 'month', 'Bulan');
        $v->failIfErrors();

        $service = new BudgetService(Database::connection());
        Response::jsonSuccess($service->getBudgetsForMonth($userId, $month, true));
    }

    public function update(Request $request): void
    {
        $userId = (int) Session::userId();
        $categoryId = $request->intParam('categoryId');
        $input = $request->all();
        $v = new Validator();

        $month = $v->month($input['month'] ?? current_month(), 'month', 'Bulan');
        $rawLimit = $input['limit_amount'] ?? 0;
        if ($rawLimit === '' || $rawLimit === null) {
            $rawLimit = 0;
        }
        $limitAmount = $v->signedInt($rawLimit, 'limit_amount', 'Batas anggaran', 0, Validator::MAX_AMOUNT);
        $v->failIfErrors();

        $service = new BudgetService(Database::connection());
        $item = $service->saveLimit($userId, $categoryId, $month, $limitAmount);
        $summary = $service->getBudgetsForMonth($userId, $month, false);

        Response::jsonSuccess([
            'item' => $item,
            'overbudget_count' => $summary['overbudget_count'],
            'kpi_status' => $summary['kpi_status'],
        ]);
    }
}
