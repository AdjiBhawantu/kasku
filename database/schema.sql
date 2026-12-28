-- KasKu Database Schema (MySQL 8.0.16+ / MariaDB 10.4+)
-- Sesuai PRD v2.0.0 Bagian 7.2
-- Catatan InfinityFree: Jangan tambahkan CREATE DATABASE / USE.
-- Pilih database Anda di phpMyAdmin terlebih dahulu, lalu impor file ini.

SET NAMES utf8mb4;
SET time_zone = '+07:00';

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(190) NOT NULL,
  ip_address   VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_attempt (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wallets (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  name            VARCHAR(50) NOT NULL,
  type            ENUM('cash','bank') NOT NULL,
  initial_balance BIGINT NOT NULL DEFAULT 0,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wallet (user_id, type),
  CONSTRAINT fk_wallets_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name    VARCHAR(60) NOT NULL,
  type    ENUM('income','expense') NOT NULL,
  icon    VARCHAR(40) NOT NULL,
  UNIQUE KEY uq_category (user_id, name, type),
  UNIQUE KEY uq_category_type (id, type),
  CONSTRAINT fk_categories_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transactions (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id          INT UNSIGNED NOT NULL,
  wallet_id        INT UNSIGNED NOT NULL,
  category_id      INT UNSIGNED NOT NULL,
  type             ENUM('income','expense') NOT NULL,
  amount           BIGINT NOT NULL,
  note             VARCHAR(255) NOT NULL,
  transaction_date DATE NOT NULL,
  created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (amount > 0),
  INDEX idx_trx_date (user_id, transaction_date),
  INDEX idx_trx_category (user_id, category_id, transaction_date),
  CONSTRAINT fk_transactions_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_transactions_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id),
  CONSTRAINT fk_transactions_category_type FOREIGN KEY (category_id, type) REFERENCES categories(id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS transfers (
  id             BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id        INT UNSIGNED NOT NULL,
  from_wallet_id INT UNSIGNED NOT NULL,
  to_wallet_id   INT UNSIGNED NOT NULL,
  amount         BIGINT NOT NULL,
  note           VARCHAR(255) NULL,
  transfer_date  DATE NOT NULL,
  created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (amount > 0),
  CHECK (from_wallet_id <> to_wallet_id),
  INDEX idx_transfer_date (user_id, transfer_date),
  CONSTRAINT fk_transfers_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_transfers_from FOREIGN KEY (from_wallet_id) REFERENCES wallets(id),
  CONSTRAINT fk_transfers_to FOREIGN KEY (to_wallet_id) REFERENCES wallets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS budgets (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  category_id  INT UNSIGNED NOT NULL,
  month        CHAR(7) NOT NULL,
  limit_amount BIGINT NOT NULL,
  CHECK (limit_amount > 0),
  UNIQUE KEY uq_budget (user_id, category_id, month),
  CONSTRAINT fk_budgets_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_budgets_category FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS debts (
  id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id             INT UNSIGNED NOT NULL,
  debt_type           ENUM('loan','paylater') NOT NULL DEFAULT 'loan',
  lender_name         VARCHAR(120) NOT NULL,
  total_amount        BIGINT NOT NULL,
  remaining_amount    BIGINT NOT NULL,
  tenor_months        SMALLINT UNSIGNED NULL,
  remaining_tenor     SMALLINT UNSIGNED NULL,
  monthly_installment BIGINT NULL,
  due_day             TINYINT UNSIGNED NOT NULL DEFAULT 1,
  due_date            DATE NOT NULL,
  note                VARCHAR(255) NULL,
  status              ENUM('active','paid') NOT NULL DEFAULT 'active',
  created_at          TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CHECK (total_amount > 0),
  CHECK (remaining_amount >= 0 AND remaining_amount <= total_amount),
  CHECK (tenor_months IS NULL OR tenor_months > 0),
  CHECK (remaining_tenor IS NULL OR (tenor_months IS NOT NULL AND remaining_tenor <= tenor_months)),
  CHECK (monthly_installment IS NULL OR monthly_installment > 0),
  CHECK (due_day >= 1 AND due_day <= 31),
  CHECK ((status = 'paid' AND remaining_amount = 0)
      OR (status = 'active' AND remaining_amount > 0)),
  INDEX idx_debt (user_id, status, due_date),
  CONSTRAINT fk_debts_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS debt_payments (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  debt_id           INT UNSIGNED NOT NULL,
  wallet_id         INT UNSIGNED NULL,
  transaction_id    BIGINT UNSIGNED NULL UNIQUE,
  amount            BIGINT NOT NULL,
  installments_paid SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  paid_at           DATE NOT NULL,
  CHECK (amount > 0),
  CONSTRAINT fk_debt_payments_debt FOREIGN KEY (debt_id) REFERENCES debts(id),
  CONSTRAINT fk_debt_payments_wallet FOREIGN KEY (wallet_id) REFERENCES wallets(id),
  CONSTRAINT fk_debt_payments_transaction FOREIGN KEY (transaction_id) REFERENCES transactions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
