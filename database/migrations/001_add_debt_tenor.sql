-- Migrasi 001: Tambah dukungan tenor, sisa tenor, dan cicilan per bulan (PRD v2.1.0)
-- Jalankan file ini pada database KasKu yang sudah ada sebelumnya (Laragon / InfinityFree).

ALTER TABLE debts
  ADD COLUMN tenor_months SMALLINT UNSIGNED NULL AFTER remaining_amount,
  ADD COLUMN remaining_tenor SMALLINT UNSIGNED NULL AFTER tenor_months,
  ADD COLUMN monthly_installment BIGINT NULL AFTER remaining_tenor,
  ADD CONSTRAINT chk_debts_tenor_months CHECK (tenor_months IS NULL OR tenor_months > 0),
  ADD CONSTRAINT chk_debts_remaining_tenor CHECK (remaining_tenor IS NULL OR (tenor_months IS NOT NULL AND remaining_tenor <= tenor_months)),
  ADD CONSTRAINT chk_debts_monthly_installment CHECK (monthly_installment IS NULL OR monthly_installment > 0);

ALTER TABLE debt_payments
  ADD COLUMN installments_paid SMALLINT UNSIGNED NOT NULL DEFAULT 1 AFTER amount;
