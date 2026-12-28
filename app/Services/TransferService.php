<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\TransferRepository;
use App\Repositories\WalletRepository;
use PDO;

final class TransferService
{
    private TransferRepository $transfers;
    private WalletRepository $wallets;
    private BalanceService $balances;

    public function __construct(PDO $pdo)
    {
        $this->transfers = new TransferRepository($pdo);
        $this->wallets = new WalletRepository($pdo);
        $this->balances = new BalanceService($pdo);
    }

    /** @return list<array<string, mixed>> */
    public function list(int $userId, int $limit = 20): array
    {
        $rows = $this->transfers->findByUser($userId, $limit);
        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'from_wallet_id' => (int) $r['from_wallet_id'],
            'from_wallet_name' => (string) $r['from_wallet_name'],
            'to_wallet_id' => (int) $r['to_wallet_id'],
            'to_wallet_name' => (string) $r['to_wallet_name'],
            'amount' => (int) $r['amount'],
            'note' => $r['note'] !== null ? (string) $r['note'] : null,
            'transfer_date' => (string) $r['transfer_date'],
            'date_label' => format_date_id((string) $r['transfer_date']),
        ], $rows);
    }

    /**
     * FR-TRX-05: Transfer antar dompet tanpa dihitung sebagai pemasukan atau pengeluaran.
     *
     * @return array<string, mixed>
     */
    public function create(
        int $userId,
        int $fromWalletId,
        int $toWalletId,
        int $amount,
        string $transferDate,
        ?string $note = null,
        bool $confirmNegative = false
    ): array {
        if ($fromWalletId === $toWalletId) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Dompet asal dan tujuan tidak boleh sama.', [
                'to_wallet_id' => 'Pilih dompet tujuan yang berbeda dari dompet asal.',
            ]);
        }

        $fromWallet = $this->wallets->findByIdAndUser($fromWalletId, $userId);
        $toWallet = $this->wallets->findByIdAndUser($toWalletId, $userId);
        if ($fromWallet === null || $toWallet === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Dompet tidak ditemukan.');
        }

        if (!$confirmNegative) {
            $balance = $this->balances->getWalletBalance($userId, $fromWalletId);
            if (($balance - $amount) < 0) {
                throw new HttpException(
                    422,
                    'NEGATIVE_BALANCE_WARNING',
                    'Saldo ' . $fromWallet['name'] . ' akan menjadi negatif (' . format_rupiah($balance - $amount) . '). Lanjutkan transfer?'
                );
            }
        }

        $id = $this->transfers->create($userId, $fromWalletId, $toWalletId, $amount, $note, $transferDate);

        return [
            'id' => $id,
            'from_wallet_id' => $fromWalletId,
            'to_wallet_id' => $toWalletId,
            'amount' => $amount,
            'note' => $note,
            'transfer_date' => $transferDate,
        ];
    }

    public function delete(int $userId, int $transferId): void
    {
        $existing = $this->transfers->findByIdAndUser($transferId, $userId);
        if ($existing === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Transfer tidak ditemukan.');
        }
        $this->transfers->delete($transferId, $userId);
    }
}
