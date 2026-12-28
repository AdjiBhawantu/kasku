<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\TransactionService;

final class TransactionApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $filter = (string) $request->query('filter', 'all');
        $search = (string) $request->query('search', '');
        $month = (string) $request->query('month', '');
        $page = max(1, (int) $request->query('page', 1));
        $perPage = max(1, min(100, (int) $request->query('per_page', 20)));

        $allowedFilters = ['all', 'income', 'expense', 'cash', 'bank'];
        if (!in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        $service = new TransactionService(Database::connection());
        $data = $service->list($userId, [
            'filter' => $filter,
            'search' => $search,
            'month' => $month,
            'page' => $page,
            'per_page' => $perPage,
        ]);

        Response::jsonSuccess($data);
    }

    public function store(Request $request): void
    {
        $userId = (int) Session::userId();
        $data = $this->validatePayload($request);

        $service = new TransactionService(Database::connection());
        $created = $service->create($userId, $data);

        Response::jsonSuccess($created, 201);
    }

    public function update(Request $request): void
    {
        $userId = (int) Session::userId();
        $id = $request->intParam('id');
        $data = $this->validatePayload($request);

        $service = new TransactionService(Database::connection());
        $updated = $service->update($userId, $id, $data);

        Response::jsonSuccess($updated);
    }

    public function destroy(Request $request): void
    {
        $userId = (int) Session::userId();
        $id = $request->intParam('id');

        $service = new TransactionService(Database::connection());
        $service->delete($userId, $id);

        Response::jsonSuccess(['id' => $id, 'deleted' => true]);
    }

    /**
     * @return array{type: string, amount: int, wallet_id: int, category_id: int, transaction_date: string, note: string, confirm_negative: bool}
     */
    private function validatePayload(Request $request): array
    {
        $input = $request->all();
        $v = new Validator();

        $type = $v->enum($input['type'] ?? '', ['income', 'expense'], 'type', 'Jenis transaksi');
        $amount = $v->positiveInt($input['amount'] ?? null, 'amount', 'Nominal');
        $walletId = $v->positiveInt($input['wallet_id'] ?? null, 'wallet_id', 'Sumber dana');
        $categoryId = $v->positiveInt($input['category_id'] ?? null, 'category_id', 'Kategori');
        $dateRaw = $input['transaction_date'] ?? today_date();
        $transactionDate = $v->date($dateRaw, 'transaction_date', 'Tanggal');
        $note = $v->requiredString($input['note'] ?? '', 'note', 'Catatan', 1, 255);

        $v->failIfErrors();

        return [
            'type' => $type,
            'amount' => $amount,
            'wallet_id' => $walletId,
            'category_id' => $categoryId,
            'transaction_date' => $transactionDate,
            'note' => $note,
            'confirm_negative' => !empty($input['confirm_negative']),
        ];
    }
}
