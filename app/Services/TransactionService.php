<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\CategoryRepository;
use App\Repositories\DebtPaymentRepository;
use App\Repositories\DebtRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\WalletRepository;
use PDO;
use Throwable;

final class TransactionService
{
    private TransactionRepository $transactions;
    private WalletRepository $wallets;
    private CategoryRepository $categories;
    private DebtPaymentRepository $debtPayments;
    private DebtRepository $debts;
    private BalanceService $balances;

    public function __construct(private PDO $pdo)
    {
        $this->transactions = new TransactionRepository($pdo);
        $this->wallets = new WalletRepository($pdo);
        $this->categories = new CategoryRepository($pdo);
        $this->debtPayments = new DebtPaymentRepository($pdo);
        $this->debts = new DebtRepository($pdo);
        $this->balances = new BalanceService($pdo);
    }

    /**
     * @param array{filter?: string, search?: string, month?: string, page?: int, per_page?: int} $options
     * @return array{items: list<array<string, mixed>>, pagination: array{page: int, per_page: int, total: int, total_pages: int}}
     */
    public function list(int $userId, array $options = []): array
    {
        $page = max(1, (int) ($options['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($options['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;

        $total = $this->transactions->countFiltered($userId, $options);
        $rows = $this->transactions->findPaginated($userId, [
            'filter' => $options['filter'] ?? 'all',
            'search' => $options['search'] ?? '',
            'month' => $options['month'] ?? '',
            'limit' => $perPage,
            'offset' => $offset,
        ]);

        $items = array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'wallet_id' => (int) $r['wallet_id'],
            'wallet_name' => (string) $r['wallet_name'],
            'wallet_type' => (string) $r['wallet_type'],
            'category_id' => (int) $r['category_id'],
            'category_name' => (string) $r['category_name'],
            'category_icon' => (string) $r['category_icon'],
            'type' => (string) $r['type'],
            'amount' => (int) $r['amount'],
            'note' => (string) $r['note'],
            'transaction_date' => (string) $r['transaction_date'],
            'date_label' => format_date_id((string) $r['transaction_date']),
            'linked_debt_id' => $r['linked_debt_id'] !== null ? (int) $r['linked_debt_id'] : null,
        ], $rows);

        return [
            'items' => $items,
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'total_pages' => max(1, (int) ceil($total / $perPage)),
            ],
        ];
    }

    /**
     * @param array{type: string, amount: int, wallet_id: int, category_id: int, transaction_date: string, note: string, confirm_negative?: bool} $data
     * @return array<string, mixed>
     */
    public function create(int $userId, array $data): array
    {
        $wallet = $this->wallets->findByIdAndUser($data['wallet_id'], $userId);
        if ($wallet === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Dompet tidak ditemukan.');
        }

        $category = $this->categories->findByIdAndUser($data['category_id'], $userId);
        if ($category === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Kategori tidak ditemukan.');
        }
        if ($category['type'] !== $data['type']) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Kategori tidak sesuai dengan jenis transaksi.', [
                'category_id' => 'Pilih kategori yang sesuai dengan jenis transaksi.',
            ]);
        }

        // BR-10: Saldo negatif diizinkan setelah konfirmasi pengguna.
        if ($data['type'] === 'expense' && !($data['confirm_negative'] ?? false)) {
            $currentBalance = $this->balances->getWalletBalance($userId, $data['wallet_id']);
            if (($currentBalance - $data['amount']) < 0) {
                throw new HttpException(
                    422,
                    'NEGATIVE_BALANCE_WARNING',
                    'Saldo ' . $wallet['name'] . ' akan menjadi negatif (' . format_rupiah($currentBalance - $data['amount']) . '). Lanjutkan tetap menyimpan?'
                );
            }
        }

        $id = $this->transactions->create(
            $userId,
            $data['wallet_id'],
            $data['category_id'],
            $data['type'],
            $data['amount'],
            $data['note'],
            $data['transaction_date']
        );

        $row = $this->transactions->findByIdAndUser($id, $userId);
        return $this->formatRow($row ?? ['id' => $id]);
    }

    /**
     * @param array{type: string, amount: int, wallet_id: int, category_id: int, transaction_date: string, note: string, confirm_negative?: bool} $data
     * @return array<string, mixed>
     */
    public function update(int $userId, int $id, array $data): array
    {
        $existing = $this->transactions->findByIdAndUser($id, $userId);
        if ($existing === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Transaksi tidak ditemukan.');
        }

        $wallet = $this->wallets->findByIdAndUser($data['wallet_id'], $userId);
        if ($wallet === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Dompet tidak ditemukan.');
        }

        $category = $this->categories->findByIdAndUser($data['category_id'], $userId);
        if ($category === null || $category['type'] !== $data['type']) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Kategori tidak sesuai dengan jenis transaksi.', [
                'category_id' => 'Pilih kategori yang sesuai dengan jenis transaksi.',
            ]);
        }

        // BR-10: Periksa dampak perubahan ke saldo dompet tujuan
        if ($data['type'] === 'expense' && !($data['confirm_negative'] ?? false)) {
            $currentBalance = $this->balances->getWalletBalance($userId, $data['wallet_id']);
            $delta = 0;
            if ((int) $existing['wallet_id'] === $data['wallet_id']) {
                $delta = $existing['type'] === 'expense'
                    ? (int) $existing['amount']
                    : -(int) $existing['amount'];
            }
            $projected = $currentBalance + $delta - $data['amount'];
            if ($projected < 0) {
                throw new HttpException(
                    422,
                    'NEGATIVE_BALANCE_WARNING',
                    'Saldo ' . $wallet['name'] . ' akan menjadi negatif (' . format_rupiah($projected) . '). Lanjutkan perubahan?'
                );
            }
        }

        $this->transactions->update(
            $id,
            $userId,
            $data['wallet_id'],
            $data['category_id'],
            $data['type'],
            $data['amount'],
            $data['note'],
            $data['transaction_date']
        );

        $updated = $this->transactions->findByIdAndUser($id, $userId);
        return $this->formatRow($updated ?? ['id' => $id]);
    }

    /**
     * BR-09: Menghapus transaksi pembayaran hutang juga menghapus cicilannya dan mengembalikan sisa hutang.
     */
    public function delete(int $userId, int $id): void
    {
        $this->pdo->beginTransaction();
        try {
            $existing = $this->transactions->findByIdAndUser($id, $userId);
            if ($existing === null) {
                throw new HttpException(404, 'NOT_FOUND', 'Transaksi tidak ditemukan.');
            }

            $linkedPayment = $this->debtPayments->findByTransactionId($id);
            if ($linkedPayment !== null) {
                $debtId = (int) $linkedPayment['debt_id'];
                $debt = $this->debts->findByIdAndUser($debtId, $userId, true);
                if ($debt !== null) {
                    $restored = min((int) $debt['total_amount'], (int) $debt['remaining_amount'] + (int) $linkedPayment['amount']);
                    $newStatus = $restored === 0 ? 'paid' : 'active';
                    // BR-14: Pulihkan sisa tenor jika hutang bertenor
                    $restoredTenor = DebtService::restoreRemainingTenor(
                        $debt['tenor_months'] !== null ? (int) $debt['tenor_months'] : null,
                        $debt['remaining_tenor'] !== null ? (int) $debt['remaining_tenor'] : null,
                        (int) ($linkedPayment['installments_paid'] ?? 1)
                    );
                    $this->debts->updateBalance($debtId, $userId, $restored, $newStatus, $restoredTenor);
                }
                $this->debtPayments->deleteById((int) $linkedPayment['id']);
            }

            $this->transactions->delete($id, $userId);
            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private function formatRow(array $r): array
    {
        return [
            'id' => (int) ($r['id'] ?? 0),
            'wallet_id' => (int) ($r['wallet_id'] ?? 0),
            'wallet_name' => (string) ($r['wallet_name'] ?? ''),
            'wallet_type' => (string) ($r['wallet_type'] ?? ''),
            'category_id' => (int) ($r['category_id'] ?? 0),
            'category_name' => (string) ($r['category_name'] ?? ''),
            'category_icon' => (string) ($r['category_icon'] ?? 'tag'),
            'type' => (string) ($r['type'] ?? ''),
            'amount' => (int) ($r['amount'] ?? 0),
            'note' => (string) ($r['note'] ?? ''),
            'transaction_date' => (string) ($r['transaction_date'] ?? ''),
            'date_label' => isset($r['transaction_date']) ? format_date_id((string) $r['transaction_date']) : '',
        ];
    }
}
