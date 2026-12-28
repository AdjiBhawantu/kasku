<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\TransactionRepository;
use App\Repositories\WalletRepository;
use PDO;

final class BalanceService
{
    private WalletRepository $wallets;
    private TransactionRepository $transactions;

    public function __construct(PDO $pdo)
    {
        $this->wallets = new WalletRepository($pdo);
        $this->transactions = new TransactionRepository($pdo);
    }

    /**
     * BR-01: saldo_dompet = saldo_awal + Σpemasukan − Σpengeluaran + Σtransfer_masuk − Σtransfer_keluar
     */
    public static function calculateWalletBalance(
        int $initialBalance,
        int $income,
        int $expense,
        int $transferIn = 0,
        int $transferOut = 0
    ): int {
        return $initialBalance + $income - $expense + $transferIn - $transferOut;
    }

    /**
     * BR-02: dana_tersedia = saldo_cash + saldo_rekening
     */
    public static function calculateAvailableFunds(int $cashBalance, int $bankBalance): int
    {
        return $cashBalance + $bankBalance;
    }

    /**
     * BR-03: rasio_tabungan = (pemasukan_bulan − pengeluaran_bulan) / pemasukan_bulan × 100.
     * Jika pemasukan 0, kembalikan null (ditampilkan sebagai '—').
     */
    public static function calculateSavingsRatio(int $monthlyIncome, int $monthlyExpense): ?float
    {
        if ($monthlyIncome <= 0) {
            return null;
        }
        return (($monthlyIncome - $monthlyExpense) / $monthlyIncome) * 100;
    }

    /**
     * @return array{wallets: list<array<string, mixed>>, cash_balance: int, bank_balance: int, available_funds: int}
     */
    public function getWalletSummary(int $userId): array
    {
        $rows = $this->wallets->getWalletsWithComputedBalances($userId);
        $wallets = [];
        $cashBalance = 0;
        $bankBalance = 0;

        foreach ($rows as $row) {
            $initial = (int) $row['initial_balance'];
            $trxNet = (int) $row['trx_net'];
            $trIn = (int) $row['transfer_in'];
            $trOut = (int) $row['transfer_out'];
            $balance = $initial + $trxNet + $trIn - $trOut;

            if ($row['type'] === 'cash') {
                $cashBalance = $balance;
            } elseif ($row['type'] === 'bank') {
                $bankBalance = $balance;
            }

            $wallets[] = [
                'id' => (int) $row['id'],
                'name' => (string) $row['name'],
                'type' => (string) $row['type'],
                'initial_balance' => $initial,
                'current_balance' => $balance,
            ];
        }

        return [
            'wallets' => $wallets,
            'cash_balance' => $cashBalance,
            'bank_balance' => $bankBalance,
            'available_funds' => self::calculateAvailableFunds($cashBalance, $bankBalance),
        ];
    }

    public function getWalletBalance(int $userId, int $walletId): int
    {
        $summary = $this->getWalletSummary($userId);
        foreach ($summary['wallets'] as $w) {
            if ($w['id'] === $walletId) {
                return (int) $w['current_balance'];
            }
        }
        throw new HttpException(404, 'NOT_FOUND', 'Dompet tidak ditemukan.');
    }

    /**
     * @return array<string, mixed>
     */
    public function updateInitialBalance(int $userId, int $walletId, int $initialBalance): array
    {
        $wallet = $this->wallets->findByIdAndUser($walletId, $userId);
        if ($wallet === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Dompet tidak ditemukan.');
        }

        $this->wallets->updateInitialBalance($walletId, $userId, $initialBalance);
        $summary = $this->getWalletSummary($userId);
        foreach ($summary['wallets'] as $w) {
            if ($w['id'] === $walletId) {
                return $w;
            }
        }
        return $wallet;
    }

    /**
     * @return array{income: int, expense: int, net: int, savings_ratio: ?float}
     */
    public function getMonthlySummary(int $userId, string $month): array
    {
        [$start, $end] = month_bounds($month);
        $totals = $this->transactions->sumByDateRange($userId, $start, $end);
        return [
            'income' => $totals['income'],
            'expense' => $totals['expense'],
            'net' => $totals['income'] - $totals['expense'],
            'savings_ratio' => self::calculateSavingsRatio($totals['income'], $totals['expense']),
        ];
    }
}
