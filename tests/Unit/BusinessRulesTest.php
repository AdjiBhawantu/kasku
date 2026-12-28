<?php

declare(strict_types=1);

use App\Services\BalanceService;
use App\Services\BudgetService;
use App\Services\CashflowService;
use App\Services\DebtService;

function runBusinessRulesTests(): void
{
    // BR-01: saldo_dompet = saldo_awal + Σpemasukan − Σpengeluaran + Σtransfer_masuk − Σtransfer_keluar
    assertSameValue(
        450000,
        BalanceService::calculateWalletBalance(500000, 0, 50000, 0, 0),
        'BR-01 & AC-DSH-01: Saldo cash 500rb - pengeluaran 50rb = 450rb'
    );
    assertSameValue(
        1300000,
        BalanceService::calculateWalletBalance(1000000, 500000, 300000, 200000, 100000),
        'BR-01: Perhitungan lengkap termasuk transfer masuk/keluar'
    );

    // BR-02: dana_tersedia = saldo_cash + saldo_rekening
    assertSameValue(
        6570000,
        BalanceService::calculateAvailableFunds(1650000, 4920000),
        'BR-02: Dana tersedia gabungan cash + rekening'
    );

    // BR-03: rasio_tabungan = (pemasukan - pengeluaran) / pemasukan * 100; pemasukan 0 => null
    assertSameValue(
        null,
        BalanceService::calculateSavingsRatio(0, 500000),
        'BR-03: Rasio tabungan saat pemasukan 0 mengembalikan null (tampil —)'
    );
    assertSameValue(
        25.0,
        BalanceService::calculateSavingsRatio(4000000, 3000000),
        'BR-03: Rasio tabungan (4jt - 3jt) / 4jt = 25%'
    );
    assertSameValue(
        -20.0,
        BalanceService::calculateSavingsRatio(1000000, 1200000),
        'BR-03: Rasio tabungan negatif saat pengeluaran melebihi pemasukan'
    );

    // BR-04 & BR-05: Status anggaran dihitung dari nilai sebelum dibulatkan
    $safe = BudgetService::evaluateBudgetStatus(799, 1000);
    assertSameValue('safe', $safe['status'], 'BR-04 & BR-05: 79.9% = Aman');
    assertSameValue('#10B981', $safe['color'], 'BR-05: Warna Aman #10B981');

    $boundary80 = BudgetService::evaluateBudgetStatus(800, 1000);
    assertSameValue('warning', $boundary80['status'], 'BR-05: 80% = Mendekati Batas');
    assertSameValue('#F59E0B', $boundary80['color'], 'BR-05: Warna Mendekati Batas #F59E0B');

    $boundary100 = BudgetService::evaluateBudgetStatus(1000, 1000);
    assertSameValue('warning', $boundary100['status'], 'BR-05: 100% tepat = Mendekati Batas');
    assertSameValue(false, $boundary100['is_overbudget'], 'BR-05: 100% belum Overbudget');

    $unroundedOver = BudgetService::evaluateBudgetStatus(1001, 1000);
    assertSameValue('overbudget', $unroundedOver['status'], 'BR-04 & BR-05: 100.1% = Overbudget (nilai sebelum dibulatkan)');
    assertSameValue(100, $unroundedOver['percentage_display'], 'BR-04: Tampilan bulat 100% tetap berstatus Overbudget');
    assertSameValue(true, $unroundedOver['is_overbudget'], 'BR-04: flag is_overbudget = true');
    assertSameValue(1, $unroundedOver['over_amount'], 'AC-BGT-02: nominal kelebihan = +1');

    // BR-06: KPI Overbudget
    assertSameValue('Aman', BudgetService::summarizeOverbudget(0), 'BR-06: 0 kategori overbudget = Aman');
    assertSameValue('Waspada', BudgetService::summarizeOverbudget(1), 'BR-06: >=1 kategori overbudget = Waspada');

    // BR-11: Pembagian minggu bulanan
    assertSameValue(0, CashflowService::bucketIndexForDay(1), 'BR-11: tanggal 1 masuk M1');
    assertSameValue(0, CashflowService::bucketIndexForDay(7), 'BR-11: tanggal 7 masuk M1');
    assertSameValue(1, CashflowService::bucketIndexForDay(8), 'BR-11: tanggal 8 masuk M2');
    assertSameValue(1, CashflowService::bucketIndexForDay(14), 'BR-11: tanggal 14 masuk M2');
    assertSameValue(2, CashflowService::bucketIndexForDay(15), 'BR-11: tanggal 15 masuk M3');
    assertSameValue(2, CashflowService::bucketIndexForDay(21), 'BR-11: tanggal 21 masuk M3');
    assertSameValue(3, CashflowService::bucketIndexForDay(22), 'BR-11: tanggal 22 masuk M4');
    assertSameValue(3, CashflowService::bucketIndexForDay(31), 'BR-11: tanggal 31 masuk M4');

    // FR-DBT-05: Penanda jatuh tempo hutang
    $overdue = DebtService::evaluateDueFlag('2026-12-25', 'active', '2026-12-28');
    assertSameValue('overdue', $overdue['flag'], 'FR-DBT-05: Lewat jatuh tempo = overdue');

    $dueSoon = DebtService::evaluateDueFlag('2027-01-04', 'active', '2026-12-28');
    assertSameValue('due_soon', $dueSoon['flag'], 'FR-DBT-05: 7 hari lagi = due_soon');

    $safeDue = DebtService::evaluateDueFlag('2027-01-10', 'active', '2026-12-28');
    assertSameValue(null, $safeDue['flag'], 'FR-DBT-05: > 7 hari tidak diberi penanda');

    $paidDue = DebtService::evaluateDueFlag('2026-12-01', 'paid', '2026-12-28');
    assertSameValue(null, $paidDue['flag'], 'FR-DBT-05: Hutang lunas tidak diberi penanda terlambat');

    // Format Rupiah & CSV Injection
    assertSameValue('Rp1.500.000', format_rupiah(1500000), 'AC-DSH-02: Format Rp1.500.000');
    assertSameValue('-Rp50.000', format_rupiah(-50000), 'AC-DSH-02: Format negatif -Rp50.000');
    assertSameValue('Rp500rb', format_rupiah_short(500000), 'AC-CHT-02: Format singkat Rp500rb');
    assertSameValue('Rp1,5jt', format_rupiah_short(1500000), 'AC-CHT-02: Format singkat Rp1,5jt');
    assertSameValue("'=SUM(A1:A2)", csv_safe_cell('=SUM(A1:A2)'), 'FR-EXP-01: Proteksi CSV injection');
    assertSameValue("'+100", csv_safe_cell('+100'), 'FR-EXP-01: Proteksi prefix +');
    assertSameValue('Makan siang', csv_safe_cell('Makan siang'), 'FR-EXP-01: Teks normal tidak berubah');

    // BR-13 & BR-14: Tenor, sisa tenor, dan cicilan per bulan (PRD v2.1.0)
    assertSameValue(1000000, DebtService::calculateMonthlyInstallment(6000000, 6), 'BR-13 & AC-DBT-03: 6jt / 6 bln = 1jt');
    assertSameValue(333334, DebtService::calculateMonthlyInstallment(1000000, 3), 'BR-13: Pembulatan ke atas Rupiah penuh');

    $resolved = DebtService::resolveTenorFields(6000000, 6000000, 6, null, null, true);
    assertSameValue(6, $resolved['remaining_tenor'], 'BR-13: remaining_tenor default = tenor_months');
    assertSameValue(1000000, $resolved['monthly_installment'], 'BR-13: monthly_installment otomatis dihitung');

    assertSameValue(5, DebtService::calculateRemainingTenorAfterPayment(6, 6, 5000000, 1), 'BR-14 & AC-DBT-04: Sisa tenor 6 -> 5 setelah 1 cicilan');
    assertSameValue(4, DebtService::calculateRemainingTenorAfterPayment(6, 6, 4000000, 2), 'BR-14: Bayar 2 bulan sekaligus -> sisa 4');
    assertSameValue(0, DebtService::calculateRemainingTenorAfterPayment(6, 2, 0, 1), 'AC-DBT-01: Lunas -> sisa tenor otomatis 0');
    assertSameValue(null, DebtService::calculateRemainingTenorAfterPayment(null, null, 500000, 1), 'BR-14: Hutang tanpa tenor tetap null');

    assertSameValue(6, DebtService::restoreRemainingTenor(6, 5, 1), 'BR-14 & AC-DBT-04: Hapus cicilan memulihkan sisa tenor 5 -> 6');
    assertSameValue(6, DebtService::restoreRemainingTenor(6, 5, 3), 'BR-14: Pemulihan sisa tenor tidak melebihi tenor_months');

    // BR-15 & BR-16: Paylater & jatuh tempo bulanan (PRD v2.2.0)
    assertSameValue(1800000, DebtService::calculatePaylaterTotal(300000, 6), 'BR-16 & AC-DBT-05: Total Paylater 300rb × 6 bln = 1,8jt');
    assertSameValue('2026-12-30', DebtService::nextDueDateForDay(30, '2026-12-28'), 'BR-15: due_day 30 pada 28 Des = 30 Des');
    assertSameValue('2027-01-15', DebtService::nextDueDateForDay(15, '2026-12-28'), 'BR-15: due_day 15 pada 28 Des = 15 Jan 2027');
    assertSameValue('2027-02-28', DebtService::advanceDueDateByMonths('2027-01-31', 31, 1), 'BR-15: due_day 31 di-clamp ke 28 Feb 2027');
}
