<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\TransferService;

final class TransferApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $service = new TransferService(Database::connection());
        Response::jsonSuccess(['items' => $service->list($userId, 20)]);
    }

    public function store(Request $request): void
    {
        $userId = (int) Session::userId();
        $input = $request->all();
        $v = new Validator();

        $fromWalletId = $v->positiveInt($input['from_wallet_id'] ?? null, 'from_wallet_id', 'Dompet asal');
        $toWalletId = $v->positiveInt($input['to_wallet_id'] ?? null, 'to_wallet_id', 'Dompet tujuan');
        $amount = $v->positiveInt($input['amount'] ?? null, 'amount', 'Nominal');
        $date = $v->date($input['transfer_date'] ?? today_date(), 'transfer_date', 'Tanggal transfer');
        $note = $v->optionalString($input['note'] ?? null, 'note', 'Catatan', 255);

        $v->failIfErrors();

        $service = new TransferService(Database::connection());
        $created = $service->create(
            $userId,
            $fromWalletId,
            $toWalletId,
            $amount,
            $date,
            $note,
            !empty($input['confirm_negative'])
        );

        Response::jsonSuccess($created, 201);
    }

    public function destroy(Request $request): void
    {
        $userId = (int) Session::userId();
        $id = $request->intParam('id');

        $service = new TransferService(Database::connection());
        $service->delete($userId, $id);

        Response::jsonSuccess(['id' => $id, 'deleted' => true]);
    }
}
