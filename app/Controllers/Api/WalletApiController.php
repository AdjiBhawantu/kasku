<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\BalanceService;

final class WalletApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $service = new BalanceService(Database::connection());
        Response::jsonSuccess($service->getWalletSummary($userId));
    }

    public function update(Request $request): void
    {
        $userId = (int) Session::userId();
        $walletId = $request->intParam('id');
        $input = $request->all();
        $v = new Validator();

        $initialBalance = $v->signedInt(
            $input['initial_balance'] ?? null,
            'initial_balance',
            'Saldo awal',
            0,
            Validator::MAX_AMOUNT
        );
        $v->failIfErrors();

        $service = new BalanceService(Database::connection());
        $wallet = $service->updateInitialBalance($userId, $walletId, $initialBalance);

        Response::jsonSuccess($wallet);
    }
}
