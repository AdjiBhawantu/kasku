<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\TransactionRepository;
use PDO;

final class ExportService
{
    private TransactionRepository $transactions;

    public function __construct(PDO $pdo)
    {
        $this->transactions = new TransactionRepository($pdo);
    }

    /**
     * FR-EXP-01: Ekspor transaksi bulanan ke CSV (UTF-8), aman dari CSV injection.
     */
    public function exportMonthlyTransactionsCsv(int $userId, string $month): string
    {
        [$start, $end] = month_bounds($month);
        $rows = $this->transactions->findAllForExport($userId, $start, $end);

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        fputcsv($handle, ['Tanggal', 'Jenis', 'Kategori', 'Dompet', 'Nominal (IDR)', 'Catatan'], ',', '"', '\\');

        foreach ($rows as $row) {
            $typeLabel = $row['type'] === 'income' ? 'Pemasukan' : 'Pengeluaran';
            fputcsv($handle, [
                csv_safe_cell((string) $row['transaction_date']),
                csv_safe_cell($typeLabel),
                csv_safe_cell((string) $row['category_name']),
                csv_safe_cell((string) $row['wallet_name']),
                (int) $row['amount'],
                csv_safe_cell((string) $row['note']),
            ], ',', '"', '\\');
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv === false ? '' : $csv;
    }
}
