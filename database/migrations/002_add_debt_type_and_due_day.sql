-- Migrasi 002: Pisahkan hutang menjadi Pinjaman (loan) dan Paylater (paylater) + due_day (PRD v2.2.0)
-- Jalankan file ini setelah 001_add_debt_tenor.sql pada database KasKu yang sudah ada.

ALTER TABLE debts
  ADD COLUMN debt_type ENUM('loan','paylater') NOT NULL DEFAULT 'loan' AFTER user_id,
  ADD COLUMN due_day TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER monthly_installment,
  ADD CONSTRAINT chk_debts_due_day CHECK (due_day >= 1 AND due_day <= 31);

-- Sinkronkan due_day awal dari due_date yang sudah tersimpan
UPDATE debts SET due_day = DAY(due_date) WHERE due_date IS NOT NULL;
