<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\DebtService;

final class DebtApiController
{
    public function index(Request $request): void
    {
        $userId = (int) Session::userId();
        $search = (string) $request->query('search', '');

        $service = new DebtService(Database::connection());
        Response::jsonSuccess($service->list($userId, $search));
    }

    public function store(Request $request): void
    {
        $userId = (int) Session::userId();
        $data = $this->validateDebtPayload($request);

        $service = new DebtService(Database::connection());
        $created = $service->create($userId, $data);

        Response::jsonSuccess($created, 201);
    }

    public function update(Request $request): void
    {
        $userId = (int) Session::userId();
        $debtId = $request->intParam('id');
        $data = $this->validateDebtPayload($request);

        $service = new DebtService(Database::connection());
        $updated = $service->update($userId, $debtId, $data);

        Response::jsonSuccess($updated);
    }

    public function destroy(Request $request): void
    {
        $userId = (int) Session::userId();
        $debtId = $request->intParam('id');

        $service = new DebtService(Database::connection());
        $service->delete($userId, $debtId);

        Response::jsonSuccess(['id' => $debtId, 'deleted' => true]);
    }

    public function pay(Request $request): void
    {
        $userId = (int) Session::userId();
        $debtId = $request->intParam('id');
        $input = $request->all();
        $v = new Validator();

        $payFull = !empty($input['pay_full']);
        $recordExpense = array_key_exists('record_expense', $input) ? (bool) $input['record_expense'] : true;
        $paidAt = $v->date($input['paid_at'] ?? today_date(), 'paid_at', 'Tanggal bayar');

        $amount = 0;
        if (!$payFull) {
            $amount = $v->positiveInt($input['amount'] ?? null, 'amount', 'Nominal cicilan');
        }

        $installmentsPaid = $this->optionalPositiveInt($v, $input['installments_paid'] ?? null, 'installments_paid', 'Jumlah bulan tenor', 1, 600) ?? 1;

        $walletId = null;
        if ($recordExpense) {
            $walletId = $v->positiveInt($input['wallet_id'] ?? null, 'wallet_id', 'Dompet pembayaran');
        }

        $v->failIfErrors();

        $service = new DebtService(Database::connection());
        $result = $service->pay($userId, $debtId, [
            'amount' => $amount,
            'pay_full' => $payFull,
            'installments_paid' => $installmentsPaid,
            'record_expense' => $recordExpense,
            'wallet_id' => $walletId,
            'paid_at' => $paidAt,
            'confirm_negative' => !empty($input['confirm_negative']),
        ]);

        Response::jsonSuccess($result, 201);
    }

    /**
     * @return array{debt_type: string, lender_name: string, total_amount: ?int, monthly_installment: int, tenor_months: ?int, remaining_tenor: ?int, due_day: int, note: ?string}
     */
    private function validateDebtPayload(Request $request): array
    {
        $input = $request->all();
        $v = new Validator();

        $debtType = $v->enum($input['debt_type'] ?? 'loan', ['loan', 'paylater'], 'debt_type', 'Jenis hutang');
        $lenderName = $v->requiredString($input['lender_name'] ?? '', 'lender_name', 'Pemberi pinjaman / penyedia', 1, 120);
        $dueDay = $v->positiveInt($input['due_day'] ?? null, 'due_day', 'Tanggal jatuh tempo per bulan', 1, 31);
        $monthlyInstallment = $v->positiveInt($input['monthly_installment'] ?? null, 'monthly_installment', 'Bayar per bulan', 1, Validator::MAX_AMOUNT);
        $note = $v->optionalString($input['note'] ?? null, 'note', 'Catatan', 255);

        $totalAmount = null;
        $tenorMonths = null;
        $remainingTenor = null;

        if ($debtType === 'paylater') {
            $tenorMonths = $v->positiveInt($input['tenor_months'] ?? null, 'tenor_months', 'Tenor total', 1, 600);
            $remainingTenor = $this->optionalPositiveInt($v, $input['remaining_tenor'] ?? null, 'remaining_tenor', 'Sisa tenor', 0, 600);
        } else {
            $totalAmount = $v->positiveInt($input['total_amount'] ?? null, 'total_amount', 'Total biaya pinjaman');
            $tenorMonths = $this->optionalPositiveInt($v, $input['tenor_months'] ?? null, 'tenor_months', 'Tenor total', 1, 600);
            $remainingTenor = $this->optionalPositiveInt($v, $input['remaining_tenor'] ?? null, 'remaining_tenor', 'Sisa tenor', 0, 600);
        }

        $v->failIfErrors();

        return [
            'debt_type' => $debtType,
            'lender_name' => $lenderName,
            'total_amount' => $totalAmount,
            'monthly_installment' => $monthlyInstallment,
            'tenor_months' => $tenorMonths,
            'remaining_tenor' => $remainingTenor,
            'due_day' => $dueDay,
            'note' => $note,
        ];
    }

    private function optionalPositiveInt(
        Validator $v,
        mixed $raw,
        string $field,
        string $label,
        int $min,
        int $max
    ): ?int {
        if ($raw === null || $raw === '') {
            return null;
        }
        return $v->positiveInt($raw, $field, $label, $min, $max);
    }
}
