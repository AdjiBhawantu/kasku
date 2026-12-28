<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use App\Repositories\CategoryRepository;
use App\Repositories\DebtPaymentRepository;
use App\Repositories\DebtRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\WalletRepository;
use DateTimeImmutable;
use PDO;
use Throwable;

final class DebtService
{
    private DebtRepository $debts;
    private DebtPaymentRepository $payments;
    private WalletRepository $wallets;
    private CategoryRepository $categories;
    private TransactionRepository $transactions;
    private BalanceService $balances;

    public function __construct(private PDO $pdo)
    {
        $this->debts = new DebtRepository($pdo);
        $this->payments = new DebtPaymentRepository($pdo);
        $this->wallets = new WalletRepository($pdo);
        $this->categories = new CategoryRepository($pdo);
        $this->transactions = new TransactionRepository($pdo);
        $this->balances = new BalanceService($pdo);
    }

    /**
     * BR-13: Hitung nominal cicilan per bulan dengan pembulatan ke atas ke Rupiah penuh.
     */
    public static function calculateMonthlyInstallment(int $amount, int $months): int
    {
        if ($amount <= 0 || $months <= 0) {
            return 0;
        }
        return (int) ceil($amount / $months);
    }

    /**
     * BR-16: Total hutang Paylater = bayar per bulan × tenor.
     */
    public static function calculatePaylaterTotal(int $monthlyInstallment, int $tenorMonths): int
    {
        if ($monthlyInstallment <= 0 || $tenorMonths <= 0) {
            return 0;
        }
        return $monthlyInstallment * $tenorMonths;
    }

    /**
     * BR-15: Hitung tanggal jatuh tempo berikutnya dari tanggal bulanan (1–31),
     * otomatis di-clamp ke hari terakhir bulan untuk bulan pendek (mis. 31 → 28/29 Feb).
     */
    public static function nextDueDateForDay(int $dueDay, ?string $referenceDate = null): string
    {
        $day = max(1, min(31, $dueDay));
        $ref = DateTimeImmutable::createFromFormat('!Y-m-d', $referenceDate ?? today_date());
        if (!$ref) {
            $ref = new DateTimeImmutable('today');
        }

        $year = (int) $ref->format('Y');
        $month = (int) $ref->format('n');
        $lastDayThisMonth = (int) $ref->format('t');
        $clampedThisMonth = min($day, $lastDayThisMonth);
        $candidate = DateTimeImmutable::createFromFormat('!Y-n-j', "{$year}-{$month}-{$clampedThisMonth}");

        if ($candidate && $candidate >= $ref) {
            return $candidate->format('Y-m-d');
        }

        $firstNextMonth = $ref->modify('first day of next month');
        $nextYear = (int) $firstNextMonth->format('Y');
        $nextMonth = (int) $firstNextMonth->format('n');
        $lastDayNextMonth = (int) $firstNextMonth->format('t');
        $clampedNext = min($day, $lastDayNextMonth);
        return sprintf('%04d-%02d-%02d', $nextYear, $nextMonth, $clampedNext);
    }

    /**
     * Maju N bulan dari tanggal jatuh tempo saat ini dengan tetap mengikuti due_day.
     */
    public static function advanceDueDateByMonths(string $currentDueDate, int $dueDay, int $months = 1): string
    {
        $day = max(1, min(31, $dueDay));
        $cur = DateTimeImmutable::createFromFormat('!Y-m-d', $currentDueDate);
        if (!$cur) {
            return self::nextDueDateForDay($day);
        }

        $first = $cur->modify('first day of this month')->modify('+' . max(1, $months) . ' months');
        $year = (int) $first->format('Y');
        $month = (int) $first->format('n');
        $lastDay = (int) $first->format('t');
        return sprintf('%04d-%02d-%02d', $year, $month, min($day, $lastDay));
    }

    /**
     * BR-14: Hitung sisa tenor setelah pembayaran cicilan dicatat.
     */
    public static function calculateRemainingTenorAfterPayment(
        ?int $tenorMonths,
        ?int $currentRemainingTenor,
        int $newRemainingAmount,
        int $installmentsPaid = 1
    ): ?int {
        if ($tenorMonths === null || $tenorMonths <= 0) {
            return null;
        }
        if ($newRemainingAmount <= 0) {
            return 0;
        }
        $current = $currentRemainingTenor ?? $tenorMonths;
        $paid = max(1, $installmentsPaid);
        return max(1, $current - $paid);
    }

    /**
     * BR-14: Pulihkan sisa tenor saat transaksi pembayaran cicilan dihapus (BR-09).
     */
    public static function restoreRemainingTenor(
        ?int $tenorMonths,
        ?int $currentRemainingTenor,
        int $installmentsPaid
    ): ?int {
        if ($tenorMonths === null || $tenorMonths <= 0) {
            return null;
        }
        $current = $currentRemainingTenor ?? 0;
        return min($tenorMonths, $current + max(1, $installmentsPaid));
    }

    /**
     * BR-13: Normalisasi dan validasi field tenor & cicilan per bulan.
     *
     * @return array{tenor_months: ?int, remaining_tenor: ?int, monthly_installment: ?int}
     */
    public static function resolveTenorFields(
        int $totalAmount,
        int $remainingAmount,
        ?int $tenorMonths,
        ?int $remainingTenor,
        ?int $monthlyInstallment,
        bool $isNew = true
    ): array {
        if ($tenorMonths === null) {
            if ($remainingTenor !== null) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'remaining_tenor' => 'Isi tenor total terlebih dahulu.',
                ]);
            }
            return [
                'tenor_months' => null,
                'remaining_tenor' => null,
                'monthly_installment' => $monthlyInstallment,
            ];
        }

        if ($tenorMonths <= 0) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                'tenor_months' => 'Tenor total harus minimal 1 bulan.',
            ]);
        }

        if ($remainingAmount <= 0) {
            $resolvedRemaining = 0;
        } elseif ($remainingTenor === null) {
            $resolvedRemaining = $tenorMonths;
        } else {
            $resolvedRemaining = $remainingTenor;
        }

        if ($resolvedRemaining > $tenorMonths) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                'remaining_tenor' => 'Sisa tenor tidak boleh melebihi tenor total.',
            ]);
        }

        if ($monthlyInstallment === null) {
            $basisAmount = $isNew ? $totalAmount : ($remainingAmount > 0 ? $remainingAmount : $totalAmount);
            $basisMonths = $isNew ? $tenorMonths : max(1, $resolvedRemaining > 0 ? $resolvedRemaining : $tenorMonths);
            $resolvedInstallment = self::calculateMonthlyInstallment($basisAmount, $basisMonths);
        } else {
            $resolvedInstallment = $monthlyInstallment;
        }

        return [
            'tenor_months' => $tenorMonths,
            'remaining_tenor' => $resolvedRemaining,
            'monthly_installment' => $resolvedInstallment > 0 ? $resolvedInstallment : null,
        ];
    }

    /**
     * FR-DBT-05: Tentukan penanda jatuh tempo (Terlambat / ≤ 7 hari / null).
     *
     * @return array{flag: ?string, label: ?string, days_diff: int}
     */
    public static function evaluateDueFlag(string $dueDate, string $status, ?string $today = null): array
    {
        if ($status === 'paid') {
            return ['flag' => null, 'label' => null, 'days_diff' => 0];
        }

        $baseDate = DateTimeImmutable::createFromFormat('!Y-m-d', $today ?? today_date());
        $due = DateTimeImmutable::createFromFormat('!Y-m-d', $dueDate);
        if (!$baseDate || !$due) {
            return ['flag' => null, 'label' => null, 'days_diff' => 0];
        }

        $diff = (int) $baseDate->diff($due)->format('%r%a');
        if ($diff < 0) {
            return [
                'flag' => 'overdue',
                'label' => 'Terlambat ' . abs($diff) . ' hari',
                'days_diff' => $diff,
            ];
        }
        if ($diff <= 7) {
            $label = $diff === 0 ? 'Jatuh tempo hari ini' : "Jatuh tempo {$diff} hari lagi";
            return [
                'flag' => 'due_soon',
                'label' => $label,
                'days_diff' => $diff,
            ];
        }

        return ['flag' => null, 'label' => null, 'days_diff' => $diff];
    }

    /**
     * @return array{active_count: int, total_remaining: int, items: list<array<string, mixed>>}
     */
    public function list(int $userId, ?string $search = null): array
    {
        $rows = $this->debts->findAllByUser($userId, $search);
        $debtIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $paymentRows = $this->payments->findByDebtIds($debtIds);

        $paymentsByDebt = [];
        foreach ($paymentRows as $p) {
            $dId = (int) $p['debt_id'];
            $paymentsByDebt[$dId][] = [
                'id' => (int) $p['id'],
                'amount' => (int) $p['amount'],
                'installments_paid' => (int) ($p['installments_paid'] ?? 1),
                'paid_at' => (string) $p['paid_at'],
                'wallet_id' => $p['wallet_id'] !== null ? (int) $p['wallet_id'] : null,
                'wallet_name' => $p['wallet_name'] !== null ? (string) $p['wallet_name'] : null,
                'transaction_id' => $p['transaction_id'] !== null ? (int) $p['transaction_id'] : null,
            ];
        }

        $items = [];
        $activeCount = 0;
        $totalRemaining = 0;

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $debtType = (string) ($row['debt_type'] ?? 'loan');
            $status = (string) $row['status'];
            $remaining = (int) $row['remaining_amount'];
            $total = (int) $row['total_amount'];
            $dueDay = (int) ($row['due_day'] ?? 1);
            $dueMeta = self::evaluateDueFlag((string) $row['due_date'], $status);

            if ($status === 'active' && $remaining > 0) {
                $activeCount++;
                $totalRemaining += $remaining;
            }

            $items[] = [
                'id' => $id,
                'debt_type' => $debtType,
                'debt_type_label' => $debtType === 'paylater' ? 'Paylater' : 'Pinjaman',
                'lender_name' => (string) $row['lender_name'],
                'total_amount' => $total,
                'remaining_amount' => $remaining,
                'paid_amount' => max(0, $total - $remaining),
                'tenor_months' => $row['tenor_months'] !== null ? (int) $row['tenor_months'] : null,
                'remaining_tenor' => $row['remaining_tenor'] !== null ? (int) $row['remaining_tenor'] : null,
                'monthly_installment' => $row['monthly_installment'] !== null ? (int) $row['monthly_installment'] : null,
                'due_day' => $dueDay,
                'due_day_label' => "Tgl {$dueDay} tiap bulan",
                'due_date' => (string) $row['due_date'],
                'due_label' => format_date_id((string) $row['due_date']),
                'due_flag' => $dueMeta['flag'],
                'due_flag_label' => $dueMeta['label'],
                'note' => $row['note'] !== null ? (string) $row['note'] : null,
                'status' => $status,
                'status_label' => $status === 'paid' ? 'Lunas' : 'Aktif',
                'payments' => $paymentsByDebt[$id] ?? [],
            ];
        }

        return [
            'active_count' => $activeCount,
            'total_remaining' => $totalRemaining,
            'items' => $items,
        ];
    }

    /**
     * BR-12, BR-15, BR-16: Menambah hutang TIDAK otomatis menambah saldo dompet.
     *
     * @param array{debt_type: string, lender_name: string, total_amount?: int|null, monthly_installment: int, tenor_months?: int|null, remaining_tenor?: int|null, due_day: int, note?: string|null} $data
     * @return array<string, mixed>
     */
    public function create(int $userId, array $data): array
    {
        $debtType = $data['debt_type'] === 'paylater' ? 'paylater' : 'loan';
        $monthly = (int) $data['monthly_installment'];
        $dueDay = max(1, min(31, (int) $data['due_day']));
        $dueDate = self::nextDueDateForDay($dueDay);

        if ($debtType === 'paylater') {
            $tenorMonths = (int) ($data['tenor_months'] ?? 0);
            if ($tenorMonths <= 0) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'tenor_months' => 'Tenor wajib diisi untuk hutang Paylater.',
                ]);
            }
            $totalAmount = self::calculatePaylaterTotal($monthly, $tenorMonths);
            $rawRemTenor = $data['remaining_tenor'] ?? null;
            $remainingTenor = $rawRemTenor === null ? $tenorMonths : (int) $rawRemTenor;
            if ($remainingTenor <= 0 || $remainingTenor > $tenorMonths) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'remaining_tenor' => "Sisa tenor harus antara 1 sampai {$tenorMonths} bulan.",
                ]);
            }
            // AC-DBT-05 & BR-16: sisa hutang awal sesuai sisa tenor
            $remainingAmount = $monthly * $remainingTenor;
            $finalTenorMonths = $tenorMonths;
            $finalRemainingTenor = $remainingTenor;
            $finalMonthly = $monthly;
        } else {
            $totalAmount = (int) ($data['total_amount'] ?? 0);
            if ($totalAmount <= 0) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'total_amount' => 'Total biaya pinjaman wajib lebih dari 0.',
                ]);
            }
            $remainingAmount = $totalAmount;
            $tenor = self::resolveTenorFields(
                $totalAmount,
                $remainingAmount,
                $data['tenor_months'] ?? null,
                $data['remaining_tenor'] ?? null,
                $monthly,
                true
            );
            $finalTenorMonths = $tenor['tenor_months'];
            $finalRemainingTenor = $tenor['remaining_tenor'];
            $finalMonthly = $tenor['monthly_installment'];
        }

        $id = $this->debts->create(
            $userId,
            $debtType,
            (string) $data['lender_name'],
            $totalAmount,
            $remainingAmount,
            $dueDay,
            $dueDate,
            $data['note'] ?? null,
            $finalTenorMonths,
            $finalRemainingTenor,
            $finalMonthly
        );

        $list = $this->list($userId);
        foreach ($list['items'] as $item) {
            if ($item['id'] === $id) {
                return $item;
            }
        }
        return ['id' => $id];
    }

    /**
     * @param array{debt_type: string, lender_name: string, total_amount?: int|null, monthly_installment: int, tenor_months?: int|null, remaining_tenor?: int|null, due_day: int, note?: string|null} $data
     * @return array<string, mixed>
     */
    public function update(int $userId, int $debtId, array $data): array
    {
        $existing = $this->debts->findByIdAndUser($debtId, $userId);
        if ($existing === null) {
            throw new HttpException(404, 'NOT_FOUND', 'Catatan hutang tidak ditemukan.');
        }

        $debtType = $data['debt_type'] === 'paylater' ? 'paylater' : 'loan';
        $monthly = (int) $data['monthly_installment'];
        $dueDay = max(1, min(31, (int) $data['due_day']));
        $dueDate = self::nextDueDateForDay($dueDay);
        $paidSoFar = (int) $existing['total_amount'] - (int) $existing['remaining_amount'];

        if ($debtType === 'paylater') {
            $tenorMonths = (int) ($data['tenor_months'] ?? 0);
            if ($tenorMonths <= 0) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'tenor_months' => 'Tenor wajib diisi untuk hutang Paylater.',
                ]);
            }
            $totalAmount = self::calculatePaylaterTotal($monthly, $tenorMonths);
            if ($totalAmount < $paidSoFar) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'monthly_installment' => 'Total Paylater (' . format_rupiah($totalAmount) . ') tidak boleh lebih kecil dari jumlah yang sudah dibayar (' . format_rupiah($paidSoFar) . ').',
                ]);
            }
            $rawRemTenor = $data['remaining_tenor'] ?? null;
            $remTenor = $rawRemTenor === null
                ? ($existing['remaining_tenor'] !== null ? min($tenorMonths, (int) $existing['remaining_tenor']) : $tenorMonths)
                : (int) $rawRemTenor;
            if ($remTenor < 0 || $remTenor > $tenorMonths) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'remaining_tenor' => "Sisa tenor harus antara 0 sampai {$tenorMonths} bulan.",
                ]);
            }
            // Jika belum ada pembayaran tercatat, sisa hutang mengikuti sisa tenor
            $newRemaining = $paidSoFar === 0
                ? $monthly * $remTenor
                : max(0, $totalAmount - $paidSoFar);
            if ($newRemaining === 0) {
                $remTenor = 0;
            }
            $finalTenorMonths = $tenorMonths;
            $finalRemainingTenor = $remTenor;
            $finalMonthly = $monthly;
        } else {
            $totalAmount = (int) ($data['total_amount'] ?? 0);
            if ($totalAmount <= 0) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'total_amount' => 'Total biaya pinjaman wajib lebih dari 0.',
                ]);
            }
            if ($totalAmount < $paidSoFar) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'total_amount' => 'Total hutang tidak boleh lebih kecil dari jumlah yang sudah dibayar (' . format_rupiah($paidSoFar) . ').',
                ]);
            }
            $newRemaining = $totalAmount - $paidSoFar;
            $tenor = self::resolveTenorFields(
                $totalAmount,
                $newRemaining,
                $data['tenor_months'] ?? null,
                $data['remaining_tenor'] ?? null,
                $monthly,
                false
            );
            $finalTenorMonths = $tenor['tenor_months'];
            $finalRemainingTenor = $tenor['remaining_tenor'];
            $finalMonthly = $tenor['monthly_installment'];
        }

        $newStatus = $newRemaining === 0 ? 'paid' : 'active';

        $this->debts->update(
            $debtId,
            $userId,
            $debtType,
            (string) $data['lender_name'],
            $totalAmount,
            $newRemaining,
            $dueDay,
            $dueDate,
            $data['note'] ?? null,
            $newStatus,
            $finalTenorMonths,
            $finalRemainingTenor,
            $finalMonthly
        );

        $list = $this->list($userId);
        foreach ($list['items'] as $item) {
            if ($item['id'] === $debtId) {
                return $item;
            }
        }
        return ['id' => $debtId];
    }

    /**
     * PRD §7.2: Penghapusan hutang menghapus debt_payments terkait dalam satu transaksi;
     * transaksi pengeluaran yang sudah terjadi tetap disimpan.
     */
    public function delete(int $userId, int $debtId): void
    {
        $this->pdo->beginTransaction();
        try {
            $existing = $this->debts->findByIdAndUser($debtId, $userId, true);
            if ($existing === null) {
                throw new HttpException(404, 'NOT_FOUND', 'Catatan hutang tidak ditemukan.');
            }

            $this->payments->deleteByDebtId($debtId);
            $this->debts->delete($debtId, $userId);

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * FR-DBT-02, FR-DBT-03, BR-08, BR-10, BR-14, BR-15, AC-DBT-01..04, NFR-REL-01
     *
     * @param array{amount?: int, pay_full?: bool, installments_paid?: int, record_expense?: bool, wallet_id?: int|null, paid_at?: string, confirm_negative?: bool} $payload
     * @return array<string, mixed>
     */
    public function pay(int $userId, int $debtId, array $payload): array
    {
        $recordExpense = (bool) ($payload['record_expense'] ?? true);
        $walletId = isset($payload['wallet_id']) && $payload['wallet_id'] !== null ? (int) $payload['wallet_id'] : null;
        $paidAt = (string) ($payload['paid_at'] ?? today_date());
        $payFull = (bool) ($payload['pay_full'] ?? false);
        $confirmNegative = (bool) ($payload['confirm_negative'] ?? false);

        if ($recordExpense && $walletId === null) {
            throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                'wallet_id' => 'Pilih dompet sumber dana untuk mencatat pengeluaran.',
            ]);
        }

        if ($recordExpense && $walletId !== null) {
            $wallet = $this->wallets->findByIdAndUser($walletId, $userId);
            if ($wallet === null) {
                throw new HttpException(404, 'NOT_FOUND', 'Dompet tidak ditemukan.');
            }
        }

        $this->pdo->beginTransaction();
        try {
            $debt = $this->debts->findByIdAndUser($debtId, $userId, true);
            if ($debt === null) {
                throw new HttpException(404, 'NOT_FOUND', 'Catatan hutang tidak ditemukan.');
            }

            $remaining = (int) $debt['remaining_amount'];
            if ($debt['status'] === 'paid' || $remaining <= 0) {
                throw new HttpException(422, 'ALREADY_PAID', 'Hutang ini sudah lunas.');
            }

            $amount = $payFull ? $remaining : (int) ($payload['amount'] ?? 0);
            if ($amount <= 0) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Data tidak valid', [
                    'amount' => 'Nominal pembayaran wajib lebih dari 0.',
                ]);
            }
            if ($amount > $remaining) {
                throw new HttpException(422, 'VALIDATION_ERROR', 'Nominal pembayaran melebihi sisa hutang.', [
                    'amount' => 'Maksimal pembayaran sebesar ' . format_rupiah($remaining) . '.',
                ]);
            }

            if ($recordExpense && $walletId !== null && !$confirmNegative) {
                $balance = $this->balances->getWalletBalance($userId, $walletId);
                if (($balance - $amount) < 0) {
                    throw new HttpException(
                        422,
                        'NEGATIVE_BALANCE_WARNING',
                        'Saldo dompet akan menjadi negatif (' . format_rupiah($balance - $amount) . '). Konfirmasi untuk melanjutkan.'
                    );
                }
            }

            $tenorMonths = $debt['tenor_months'] !== null ? (int) $debt['tenor_months'] : null;
            $currentRemainingTenor = $debt['remaining_tenor'] !== null ? (int) $debt['remaining_tenor'] : null;
            $dueDay = (int) ($debt['due_day'] ?? 1);
            $newRemaining = $remaining - $amount;
            $newStatus = $newRemaining === 0 ? 'paid' : 'active';

            if ($tenorMonths !== null) {
                if ($newRemaining === 0) {
                    $installmentsPaid = max(1, $currentRemainingTenor ?? $tenorMonths);
                } else {
                    $requestedPaid = max(1, (int) ($payload['installments_paid'] ?? 1));
                    $installmentsPaid = min($requestedPaid, max(1, $currentRemainingTenor ?? $tenorMonths));
                }
            } else {
                $installmentsPaid = max(1, (int) ($payload['installments_paid'] ?? 1));
            }

            $newRemainingTenor = self::calculateRemainingTenorAfterPayment(
                $tenorMonths,
                $currentRemainingTenor,
                $newRemaining,
                $installmentsPaid
            );

            // Majukan tanggal jatuh tempo berikutnya saat cicilan terbayar dan hutang masih aktif
            $nextDueDate = $newStatus === 'active'
                ? self::advanceDueDateByMonths((string) $debt['due_date'], $dueDay, $installmentsPaid)
                : (string) $debt['due_date'];

            $transactionId = null;
            if ($recordExpense && $walletId !== null) {
                $category = $this->categories->findByNameTypeAndUser('Pembayaran Hutang', 'expense', $userId);
                if ($category === null) {
                    $categoryId = $this->categories->create($userId, 'Pembayaran Hutang', 'expense', 'receipt');
                } else {
                    $categoryId = (int) $category['id'];
                }

                $typePrefix = ($debt['debt_type'] ?? 'loan') === 'paylater' ? 'Paylater' : 'Pinjaman';
                $notePrefix = $amount === $remaining ? "Pelunasan {$typePrefix}: " : "Cicilan {$typePrefix}: ";
                $note = mb_substr($notePrefix . (string) $debt['lender_name'], 0, 255);
                $transactionId = $this->transactions->create(
                    $userId,
                    $walletId,
                    $categoryId,
                    'expense',
                    $amount,
                    $note,
                    $paidAt
                );
            }

            $paymentId = $this->payments->create(
                $debtId,
                $recordExpense ? $walletId : null,
                $transactionId,
                $amount,
                $paidAt,
                $installmentsPaid
            );

            $this->debts->updateBalance($debtId, $userId, $newRemaining, $newStatus, $newRemainingTenor, $nextDueDate);

            $this->pdo->commit();

            return [
                'payment_id' => $paymentId,
                'debt_id' => $debtId,
                'transaction_id' => $transactionId,
                'paid_amount' => $amount,
                'installments_paid' => $installmentsPaid,
                'remaining_amount' => $newRemaining,
                'remaining_tenor' => $newRemainingTenor,
                'due_date' => $nextDueDate,
                'status' => $newStatus,
            ];
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }
}
