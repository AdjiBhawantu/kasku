---
document_type: Product Requirements Document (PRD)
product: KasKu
version: 2.2.0
status: Draft untuk Review
author: Pandxy
created: 2026-12-28
language: id-ID
platform: Web Responsif + PWA
tech_stack: [PHP Native, MySQL, HTML5, CSS3, JavaScript Vanilla]
currency: IDR
timezone: Asia/Jakarta
---

# PRD: KasKu, Aplikasi Pencatatan Keuangan Pribadi

## 0. Cara Membaca Dokumen (Manusia dan AI)

### 0.1 Kata Kunci Prioritas
Mengacu pada RFC 2119 / RFC 8174.

| Kata | Arti | Prioritas |
| :--- | :--- | :--- |
| **WAJIB** (MUST) | Harus ada di MVP | P0 |
| **SEBAIKNYA** (SHOULD) | Penting, boleh ditunda dengan alasan jelas | P1 |
| **BOLEH** (MAY) | Opsional | P2 |

### 0.2 Skema ID

| Prefix | Arti |
| :--- | :--- |
| `FR-` | Kebutuhan fungsional |
| `BR-` | Aturan bisnis |
| `AC-` | Kriteria penerimaan |
| `NFR-` | Kebutuhan non-fungsional |
| `API-` | Endpoint |
| `OQ-` | Pertanyaan terbuka |

Label **[BARU]** menandai tambahan terhadap PRD v1.0.0 yang perlu disetujui pemilik produk.

### 0.3 Instruksi untuk AI Coding Agent
1. WAJIB menggunakan PHP native tanpa framework (tanpa Laravel, CodeIgniter, Symfony).
2. WAJIB mengikuti struktur folder di Bagian 9.
3. WAJIB menyimpan nominal sebagai bilangan bulat Rupiah. Tipe `FLOAT` dan `DOUBLE` dilarang.
4. WAJIB memakai PDO prepared statements untuk semua query yang menerima input.
5. Jika ada hal yang tidak diatur, ajukan pertanyaan dan jangan menambah fitur sendiri.
6. Kerjakan sesuai urutan fase di Bagian 11 dan sebutkan ID requirement pada setiap commit.
7. Jika terjadi konflik, urutan acuan: Aturan Bisnis (§4) → Kebutuhan Fungsional (§3) → UI/UX (§8).

### 0.4 Standar Acuan
Dokumen dan produk **mengacu** pada standar berikut (bukan klaim sertifikasi):
ISO/IEC/IEEE 29148 (rekayasa kebutuhan), ISO/IEC 25010 (kualitas perangkat lunak), WCAG 2.2 level AA (aksesibilitas), OWASP Top 10 dan ASVS (keamanan), PSR-4 serta PER Coding Style (PHP).

---

## 1. Ringkasan Produk

KasKu adalah aplikasi web untuk mencatat pemasukan dan pengeluaran pribadi. Pengguna dapat melihat sisa uang tunai dan saldo rekening dalam satu layar, mencatat transaksi dari HP atau laptop, membaca tren arus kas, mengetahui kategori yang overbudget, dan memantau sisa hutang.

### 1.1 Masalah
- Sisa uang tunai dan non-tunai sulit diketahui dengan cepat.
- Pengeluaran kecil sering tidak tercatat.
- Kelebihan anggaran baru disadari di akhir bulan.
- Jatuh tempo dan sisa hutang tercecer.

### 1.2 Tujuan dan Metrik Keberhasilan

| ID | Tujuan | Metrik | Target |
| :--- | :--- | :--- | :--- |
| G-01 | Visibilitas saldo | Waktu melihat sisa cash dan rekening setelah login | Terlihat tanpa scroll di layar 360 × 640 |
| G-02 | Input cepat | Waktu mencatat satu transaksi | Kurang dari 15 detik |
| G-03 | Arus kas terbaca | Grafik mingguan dan bulanan | Tersedia di Dashboard |
| G-04 | Kendali anggaran | Peringatan overbudget | Muncul segera setelah transaksi disimpan |
| G-05 | Kendali hutang | Sisa dan jatuh tempo | Tersedia di satu halaman |

### 1.3 Di Luar Cakupan MVP
- Integrasi mutasi bank (Open Banking atau scraping).
- Multi-user, role, dan akuntansi bisnis.
- Portofolio investasi (saham, reksa dana, kripto).
- Multi-mata uang.
- Mode input offline.

---

## 2. Pengguna dan Skenario

**Persona:** pengguna tunggal (pemilik data).

| ID | User Story |
| :--- | :--- |
| US-01 | Sebagai pengguna di luar rumah, saya ingin mencatat pengeluaran lewat tombol `+` agar tidak lupa. |
| US-02 | Sebagai pengguna, saya ingin mengecek sisa cash dan status anggaran sebelum membeli sesuatu. |
| US-03 | Sebagai pengguna di desktop, saya ingin mengevaluasi grafik dan riwayat mingguan atau bulanan. |
| US-04 | Sebagai pengguna, saya ingin mengatur batas anggaran tiap kategori. |
| US-05 | Sebagai pengguna, saya ingin mencatat cicilan agar sisa hutang selalu akurat. |

---

## 3. Kebutuhan Fungsional

### 3.1 Autentikasi dan Pengaturan Awal
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-AUTH-01 | WAJIB | Login memakai email dan password, serta logout. |
| FR-AUTH-02 | WAJIB | Akun pemilik dibuat lewat skrip CLI; tidak ada registrasi publik. **[BARU]** |
| FR-AUTH-03 | WAJIB | Login dibatasi 5 percobaan gagal per 15 menit. **[BARU]** |
| FR-SET-01 | WAJIB | Pengguna mengisi saldo awal Uang Cash dan Saldo Rekening. **[BARU]** |
| FR-SET-02 | SEBAIKNYA | Pengguna mengganti password dan tema. **[BARU]** |

### 3.2 Dashboard
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-DSH-01 | WAJIB | KPI **Uang Cash**: saldo tunai saat ini. |
| FR-DSH-02 | WAJIB | KPI **Saldo Rekening**: saldo non-tunai (bank dan e-wallet). |
| FR-DSH-03 | WAJIB | KPI **Overbudget**: jumlah kategori overbudget bulan berjalan dan status `Aman` atau `Waspada`. |
| FR-DSH-04 | WAJIB | KPI **Sisa Hutang**: total sisa dan jumlah hutang aktif. |
| FR-DSH-05 | WAJIB | Hero Card **Dana Tersedia** (cash + rekening) dan rasio tabungan bulan berjalan. |
| FR-DSH-06 | WAJIB | Grafik arus kas, Pantauan Prioritas (anggaran dan hutang), dan 5 transaksi terbaru. |

**Kriteria penerimaan**
- **AC-DSH-01:** *Diberikan* saldo cash Rp500.000, *ketika* pengeluaran cash Rp50.000 disimpan, *maka* kartu menampilkan Rp450.000 tanpa muat ulang halaman.
- **AC-DSH-02:** Semua nominal berformat `Rp1.500.000` dengan `tabular-nums`.

### 3.3 Transaksi
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-TRX-01 | WAJIB | Tambah, lihat, ubah, dan hapus transaksi. |
| FR-TRX-02 | WAJIB | Cari berdasarkan catatan atau nama kategori; `Ctrl+K` / `Cmd+K` di desktop. |
| FR-TRX-03 | WAJIB | Filter: `Semua`, `Pemasukan`, `Pengeluaran`, `Uang Cash`, `Saldo Rekening`. |
| FR-TRX-04 | WAJIB | Riwayat dipaginasi (20 data per halaman). **[BARU]** |
| FR-TRX-05 | SEBAIKNYA | Transfer antar dompet (misalnya tarik tunai ATM) tanpa dihitung sebagai pemasukan atau pengeluaran. **[BARU]** |
| FR-CAT-01 | WAJIB | Tersedia kategori bawaan (lihat §7.3). **[BARU]** |
| FR-CAT-02 | BOLEH | Pengguna menambah dan mengubah kategori. **[BARU]** |

**Spesifikasi formulir**

| Field | Tipe | Wajib | Validasi |
| :--- | :--- | :---: | :--- |
| Jenis | `income` / `expense` | Ya | Salah satu nilai |
| Nominal | Integer | Ya | 1 sampai 999.999.999.999 |
| Sumber dana | `cash` / `bank` | Ya | Dompet milik pengguna |
| Kategori | ID | Ya | Jenis kategori sama dengan jenis transaksi |
| Tanggal | Date | Ya | Default hari ini |
| Catatan | Text | Ya | 1–255 karakter, bukan spasi saja |

**Kriteria penerimaan**
- **AC-TRX-01:** Transaksi ditolak jika nominal kosong/nol atau catatan kosong, dengan pesan di bawah field terkait.
- **AC-TRX-02:** Ubah atau hapus transaksi langsung memperbarui saldo dompet terkait.
- **AC-TRX-03:** Penghapusan meminta konfirmasi.
- **AC-TRX-04:** Klik ganda pada tombol Simpan tidak membuat data ganda.

### 3.4 Grafik Arus Kas
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-CHT-01 | WAJIB | Area chart pemasukan (emerald) dan garis putus-putus pengeluaran (merah). |
| FR-CHT-02 | WAJIB | Tab `Mingguan` (7 hari terakhir termasuk hari ini) dan `Bulanan` (bulan berjalan per minggu). |
| FR-CHT-03 | WAJIB | Panel Total Pemasukan, Total Pengeluaran, dan Selisih Bersih; di samping grafik (desktop) atau di bawahnya (mobile). |

**Kriteria penerimaan**
- **AC-CHT-01:** Tidak ada scroll horizontal halaman pada lebar 320 px.
- **AC-CHT-02:** Sumbu Y disingkat, misalnya `Rp500rb` dan `Rp1,5jt`.
- **AC-CHT-03:** Tersedia ringkasan teks atau tabel sebagai alternatif grafik untuk pembaca layar.

### 3.5 Anggaran dan Overbudget
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-BGT-01 | WAJIB | Atur dan ubah batas bulanan per kategori pengeluaran. |
| FR-BGT-02 | WAJIB | Tampilkan terpakai, batas, persentase, progress bar, dan status. |
| FR-BGT-03 | WAJIB | Urutkan dari persentase tertinggi ke terendah. |
| FR-BGT-04 | SEBAIKNYA | Batas bulan sebelumnya disalin saat bulan baru belum diatur. **[BARU]** |

**Kriteria penerimaan**
- **AC-BGT-01:** Pengeluaran baru langsung memperbarui progress bar dan badge jumlah overbudget di navigasi.
- **AC-BGT-02:** Kartu overbudget berbingkai merah halus dan menampilkan `+Rp…` kelebihannya.
- **AC-BGT-03:** Status disampaikan lewat teks/ikon, tidak hanya warna.

### 3.6 Hutang
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-DBT-01 | WAJIB | Tambah, lihat, ubah, dan hapus hutang: pemberi pinjaman (wajib), total (wajib), jatuh tempo (wajib), catatan (opsional). |
| FR-DBT-02 | WAJIB | Bayar cicilan sebagian atau `Tandai lunas`. |
| FR-DBT-03 | WAJIB | Opsi mencatat pembayaran sebagai pengeluaran dari Cash atau Rekening. |
| FR-DBT-04 | SEBAIKNYA | Riwayat cicilan per hutang. |
| FR-DBT-05 | SEBAIKNYA | Penanda `Jatuh tempo ≤ 7 hari` dan `Terlambat`. **[BARU]** |
| FR-DBT-06 | WAJIB | Mendukung hutang cicilan dengan input **tenor total (bulan)**, **sisa tenor (bulan)**, dan **nominal cicilan per bulan**. **[BARU v2.1]** |
| FR-DBT-07 | WAJIB | Membagi hutang menjadi 2 jenis: **Pinjaman (`loan`)** dan **Paylater (`paylater`)**:<br>• **Pinjaman**: wajib total biaya pinjaman, bayar bulanan, dan tanggal jatuh tempo per bulan (1–31); tenor opsional.<br>• **Paylater**: wajib bayar per bulan, tenor total (bulan), dan tanggal jatuh tempo per bulan (1–31); total hutang otomatis dihitung `bayar_per_bulan × tenor`. **[BARU v2.2]** |

**Kriteria penerimaan**
- **AC-DBT-01:** Hutang dengan sisa 0 berstatus `Lunas`, `sisa tenor` otomatis menjadi 0, dan tidak dihitung pada KPI Sisa Hutang.
- **AC-DBT-02:** Pembayaran melebihi sisa hutang ditolak.
- **AC-DBT-03:** Saat hutang cicilan memiliki tenor (mis. 6 bulan, total Rp6.000.000), aplikasi menampilkan `Sisa tenor` dan `Cicilan/bulan` (`Rp1.000.000`) pada kartu hutang dan ringkasan Pantauan Prioritas.
- **AC-DBT-04:** Saat pembayaran cicilan sebesar nominal/mendekati cicilan bulanan disimpan, `sisa tenor` berkurang otomatis dan kembali bertambah bila transaksi cicilan tersebut dihapus (lihat BR-13 & BR-14).
- **AC-DBT-05:** Pada jenis **Paylater**, input total hutang bersifat otomatis (`bayar_per_bulan × tenor_months`), tidak perlu diisi manual, dan bila `sisa tenor` lebih kecil dari tenor total saat tambah baru maka `sisa hutang` awal = `bayar_per_bulan × sisa_tenor`.
- **AC-DBT-06:** Setiap kartu hutang menampilkan label jenis (`Pinjaman` atau `Paylater`) serta jadwal jatuh tempo bulanan (`Tgl {due_day} tiap bulan`).

### 3.7 Ekspor
| ID | Prioritas | Kebutuhan |
| :--- | :--- | :--- |
| FR-EXP-01 | SEBAIKNYA | Ekspor transaksi bulanan ke CSV (UTF-8), aman dari CSV injection. |

---

## 4. Aturan Bisnis dan Rumus

| ID | Aturan |
| :--- | :--- |
| BR-01 | `saldo_dompet = saldo_awal + Σpemasukan − Σpengeluaran + Σtransfer_masuk − Σtransfer_keluar` |
| BR-02 | `dana_tersedia = saldo_cash + saldo_rekening` |
| BR-03 | `rasio_tabungan = (pemasukan_bulan − pengeluaran_bulan) / pemasukan_bulan × 100`. Jika pemasukan 0, tampilkan `—`. |
| BR-04 | `pemakaian = terpakai / batas × 100`. Status dihitung dari nilai sebelum dibulatkan. |
| BR-05 | `< 80%` = **Aman** `#10B981`; `80% s.d. 100%` = **Mendekati Batas** `#F59E0B`; `> 100%` = **Overbudget** `#EF4444`. |
| BR-06 | KPI Overbudget berstatus `Waspada` jika minimal satu kategori overbudget; selain itu `Aman`. |
| BR-07 | Saldo dihitung dari riwayat (tidak disimpan sebagai angka terpisah). |
| BR-08 | Pembayaran hutang dan transaksi pengeluarannya disimpan dalam satu database transaction. |
| BR-09 | Menghapus transaksi pembayaran hutang juga menghapus cicilannya dan mengembalikan sisa hutang. |
| BR-10 | Saldo negatif diizinkan setelah pengguna mengonfirmasi peringatan. **[BARU]** |
| BR-11 | Grafik bulanan: M1 = tanggal 1–7, M2 = 8–14, M3 = 15–21, M4 = 22–akhir bulan. |
| BR-12 | Menambah hutang tidak otomatis menambah saldo dompet (lihat OQ-01). |
| BR-13 | Untuk hutang bertenor (`tenor_months > 0`): bila `monthly_installment` kosong saat disimpan, dihitung otomatis `CEIL(remaining_amount / remaining_tenor)` (atau `CEIL(total_amount / tenor_months)` saat baru dibuat). Bila `monthly_installment` diisi manual, nilainya disimpan sebagai bilangan bulat Rupiah (`> 0`). Jika `remaining_tenor` tidak diisi saat membuat hutang baru, default = `tenor_months`. **[BARU v2.1]** |
| BR-14 | Saat pembayaran cicilan dicatat pada hutang bertenor: jika `remaining_amount` menjadi `0`, maka `remaining_tenor = 0`. Jika masih tersisa, `remaining_tenor` dikurangi sesuai jumlah bulan yang dibayar (default 1 bulan per transaksi cicilan, atau dapat disesuaikan manual saat membayar / dihitung ulang `MAX(1, remaining_tenor - installments_paid)`). Saat transaksi pembayaran cicilan dihapus (BR-09), `remaining_tenor` ikut dipulihkan (tidak melebihi `tenor_months`). **[BARU v2.1]** |
| BR-15 | **Hutang Pinjaman (`loan`)**: wajib memiliki `total_amount > 0`, `monthly_installment > 0`, dan `due_day` (1–31). `due_date` disinkronkan ke tanggal jatuh tempo berikutnya berdasarkan `due_day` (di-clamp ke hari terakhir bulan jika bulan lebih pendek, mis. 31 → 28/29 Feb). **[BARU v2.2]** |
| BR-16 | **Hutang Paylater (`paylater`)**: wajib memiliki `monthly_installment > 0`, `tenor_months > 0`, dan `due_day` (1–31). `total_amount` selalu dihitung otomatis `monthly_installment × tenor_months`. Saat tambah baru, bila `remaining_tenor` diisi (`< tenor_months`), `remaining_amount = monthly_installment × remaining_tenor`. **[BARU v2.2]** |

---

## 5. Arsitektur Informasi dan Navigasi

### 5.1 Halaman

| Rute | Halaman | Isi |
| :--- | :--- | :--- |
| `/login` | Login | Form autentikasi |
| `/` | Ringkasan | KPI, Hero Card, grafik, laporan, prioritas, 5 transaksi terbaru |
| `/transaksi` | Transaksi | Riwayat, filter, pencarian, ubah, hapus |
| `/anggaran` | Anggaran | Grid kategori, progress bar, atur batas |
| `/hutang` | Hutang | Hutang aktif dan lunas, cicilan, tambah hutang |
| `/pengaturan` | Pengaturan | Saldo awal, tema, password, ekspor |

### 5.2 Navigasi Responsif

| Breakpoint | Lebar | Navigasi | Grid |
| :--- | :--- | :--- | :--- |
| Mobile | `< 768px` | Top bar + bottom nav 5 slot: Ringkasan, Transaksi, `+`, Anggaran, Hutang | KPI 2 kolom, konten 1 kolom |
| Tablet | `768–1199px` | Top bar dengan pencarian + bottom nav | KPI 4 kolom, kartu 2 kolom |
| Desktop | `≥ 1200px` | Sidebar kiri collapsible `248px`/`80px` + floating top bar | Bento 12 kolom: 5 kartu di baris atas, split 8:4 di tengah |

Di mobile, Pengaturan diakses dari ikon pada top bar.

---

## 6. Tech Stack dan Arsitektur

### 6.1 Tech Stack

| Lapisan | Teknologi | Catatan |
| :--- | :--- | :--- |
| Backend | **PHP native** 8.3+ (disarankan 8.4+) | `declare(strict_types=1)`, tanpa framework |
| Database | **MySQL** 8.0.16+ (disarankan 8.4 LTS) | InnoDB, `utf8mb4` |
| Akses data | PDO | Prepared statements |
| Web server | Apache (`mod_rewrite`) atau Nginx | Kompatibel shared hosting/cPanel |
| Frontend | HTML5, CSS3 (custom properties), JavaScript ES Modules | Tanpa proses build |
| Grafik | Chart.js 4 | Disimpan lokal, versi dikunci |
| Ikon dan font | Lucide, Inter | Disimpan lokal |
| PWA | Web App Manifest + Service Worker | Hanya cache aset statis |

### 6.2 Pola Arsitektur
MVC sederhana dengan Front Controller, Service, dan Repository.

```text
Browser → public/index.php → Router → Middleware (Auth, CSRF)
        → Controller → Service (aturan bisnis) → Repository (PDO) → MySQL
        ← View (HTML) atau JSON
```

- **Controller** menerima request dan mengirim response; tidak berisi SQL.
- **Service** menjalankan aturan bisnis dan database transaction.
- **Repository** adalah satu-satunya tempat SQL.
- **View** hanya menampilkan data dan WAJIB melakukan escaping.

### 6.3 Kontrak API **[BARU]**

| ID | Method | Path | Fungsi |
| :--- | :--- | :--- | :--- |
| API-01 | GET | `/api/dashboard` | KPI dan ringkasan |
| API-02 | GET | `/api/cashflow?range=weekly\|monthly` | Data grafik |
| API-03 | GET / POST | `/api/transactions` | Daftar / tambah |
| API-04 | PUT / DELETE | `/api/transactions/{id}` | Ubah / hapus |
| API-05 | POST | `/api/transfers` | Transfer antar dompet |
| API-06 | DELETE | `/api/transfers/{id}` | Batalkan transfer |
| API-07 | GET | `/api/budgets?month=YYYY-MM` | Daftar anggaran |
| API-08 | PUT | `/api/budgets/{categoryId}` | Simpan batas |
| API-09 | GET / POST | `/api/debts` | Daftar / tambah hutang (`debt_type`: `loan`\|`paylater`, `due_day` 1–31, `monthly_installment`, `tenor_months`, `remaining_tenor`, `total_amount`) |
| API-10 | PUT / DELETE | `/api/debts/{id}` | Ubah / hapus hutang (termasuk penyesuaian `debt_type`, `due_day`, `tenor_months`, `remaining_tenor`, `monthly_installment`) |
| API-11 | POST | `/api/debts/{id}/payments` | Bayar cicilan / lunas (opsional `installments_paid` untuk mengurangi sisa tenor) |
| API-12 | PUT | `/api/wallets/{id}` | Ubah saldo awal |

Jika hosting memblokir `PUT`/`DELETE`, gunakan `POST` dengan header `X-HTTP-Method-Override`.

**Contoh request API-03 (POST)**
```json
{
  "type": "expense",
  "amount": 25000,
  "wallet_id": 1,
  "category_id": 3,
  "transaction_date": "2026-12-28",
  "note": "Makan siang"
}
```

**Format response**
```json
{ "success": true, "data": { "id": 42 }, "error": null }
```
```json
{
  "success": false,
  "data": null,
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "Data tidak valid",
    "fields": { "amount": "Nominal wajib lebih dari 0" }
  }
}
```

| HTTP | Arti |
| :--- | :--- |
| 200 / 201 | Berhasil / data dibuat |
| 401 | Belum login |
| 403 | Token CSRF tidak valid |
| 404 | Data tidak ditemukan |
| 422 | Validasi gagal |
| 429 | Terlalu banyak percobaan |
| 500 | Kesalahan server (tanpa detail teknis) |

---

## 7. Model Data

### 7.1 Relasi
```text
users 1─N wallets, categories, transactions, transfers, budgets, debts
wallets 1─N transactions, transfers, debt_payments
categories 1─N transactions, budgets
debts 1─N debt_payments
transactions 1─0..1 debt_payments
```

### 7.2 Skema MySQL (`database/schema.sql`)

```sql
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name          VARCHAR(100) NOT NULL,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE login_attempts (
  id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email        VARCHAR(190) NOT NULL,
  ip_address   VARCHAR(45) NOT NULL,
  attempted_at DATETIME NOT NULL,
  INDEX idx_attempt (email, ip_address, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE wallets (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id         INT UNSIGNED NOT NULL,
  name            VARCHAR(50) NOT NULL,
  type            ENUM('cash','bank') NOT NULL,
  initial_balance BIGINT NOT NULL DEFAULT 0,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_wallet (user_id, type),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE categories (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name    VARCHAR(60) NOT NULL,
  type    ENUM('income','expense') NOT NULL,
  icon    VARCHAR(40) NOT NULL,
  UNIQUE KEY uq_category (user_id, name, type),
  UNIQUE KEY uq_category_type (id, type),
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transactions (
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
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (wallet_id) REFERENCES wallets(id),
  FOREIGN KEY (category_id, type) REFERENCES categories(id, type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE transfers (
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
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (from_wallet_id) REFERENCES wallets(id),
  FOREIGN KEY (to_wallet_id) REFERENCES wallets(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE budgets (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED NOT NULL,
  category_id  INT UNSIGNED NOT NULL,
  month        CHAR(7) NOT NULL,
  limit_amount BIGINT NOT NULL,
  CHECK (limit_amount > 0),
  UNIQUE KEY uq_budget (user_id, category_id, month),
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE debts (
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
  FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE debt_payments (
  id                BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  debt_id           INT UNSIGNED NOT NULL,
  wallet_id         INT UNSIGNED NULL,
  transaction_id    BIGINT UNSIGNED NULL UNIQUE,
  amount            BIGINT NOT NULL,
  installments_paid SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  paid_at           DATE NOT NULL,
  CHECK (amount > 0),
  FOREIGN KEY (debt_id) REFERENCES debts(id),
  FOREIGN KEY (wallet_id) REFERENCES wallets(id),
  FOREIGN KEY (transaction_id) REFERENCES transactions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
```

Catatan implementasi:
- Aplikasi WAJIB memeriksa bahwa setiap ID yang dikirim adalah milik pengguna yang login.
- Penghapusan hutang menghapus baris `debt_payments` terkait dalam satu database transaction; transaksi pengeluaran yang sudah terjadi tetap disimpan.

### 7.3 Data Awal (Seeder)

| Jenis | Kategori |
| :--- | :--- |
| Pengeluaran | Makan & Minum, Transportasi, Belanja, Tagihan & Internet, Hiburan, Pembayaran Hutang, Lainnya |
| Pemasukan | Gaji, Bonus, Usaha, Lainnya |
| Dompet | Uang Cash (`cash`), Saldo Rekening (`bank`) |

---

## 8. UI/UX dan Design System

Gaya visual: **Bento Dashboard**, Dark Mode sebagai default, dengan tombol ganti tema di top bar.

### 8.1 Token Warna

| Token | Dark | Light **[BARU]** | Pemakaian |
| :--- | :--- | :--- | :--- |
| `--color-canvas` | `#0A0A0B` | `#FAFAFA` | Latar halaman |
| `--color-surface` | `#121215` | `#FFFFFF` | Kartu |
| `--color-elevated` | `#1B1B20` | `#F4F4F5` | Elemen dalam |
| `--color-border` | `#232328` | `#E4E4E7` | Garis 1px |
| `--color-text` | `#F4F4F5` | `#18181B` | Teks utama |
| `--color-text-secondary` | `#A1A1AA` | `#52525B` | Teks sekunder |
| `--color-text-muted` | `#94949E` | `#63636B` | Keterangan |
| `--color-primary` | `#10B981` | `#047857` | Pemasukan, CTA |
| `--color-info` | `#3B82F6` | `#1D4ED8` | Saldo rekening |
| `--color-warning` | `#F59E0B` | `#B45309` | Mendekati batas |
| `--color-danger` | `#EF4444` | `#B91C1C` | Pengeluaran, overbudget |
| `--color-debt` | `#A78BFA` | `#6D28D9` | Hutang |

- Hover tombol utama: `#059669` (dark) dan `#065F46` (light).
- Teks di atas tombol utama: `#0A0A0B` (dark) dan `#FFFFFF` (light) agar kontras terpenuhi.

### 8.2 Tipografi, Bentuk, dan Interaksi
- Font `Inter`; semua angka memakai `font-variant-numeric: tabular-nums`.
- Grid dasar 4/8 px. Radius: kartu `16px`, elemen dalam `10px`, badge `9999px`.
- Tanpa drop shadow berat.
- Area sentuh minimal `44 × 44px`.
- Padding bawah halaman = tinggi bottom nav + `env(safe-area-inset-bottom)`.
- Form tambah: bottom sheet (mobile), modal tengah (desktop).
- `Esc` menutup modal; focus ring terlihat; fokus dikembalikan setelah modal ditutup.
- Setiap daftar WAJIB punya state: memuat, kosong, gagal, dan berhasil.

---

## 9. Struktur Folder

```text
kasku/
├── app/
│   ├── Core/                  # Router, Request, Response, Database, Session, Csrf, Validator, View
│   ├── Controllers/
│   │   ├── Web/               # Controller halaman HTML
│   │   └── Api/               # Controller JSON
│   ├── Middleware/            # AuthMiddleware, CsrfMiddleware
│   ├── Services/              # BalanceService, TransactionService, BudgetService, DebtService
│   ├── Repositories/          # Query SQL per tabel
│   ├── Views/
│   │   ├── layouts/           # Kerangka halaman
│   │   ├── partials/          # Sidebar, topbar, bottom nav, modal
│   │   └── pages/             # login, dashboard, transaksi, anggaran, hutang, pengaturan
│   └── Helpers/               # Format Rupiah, tanggal, escaping
├── bootstrap/
│   └── app.php                # Autoloader PSR-4, muat konfigurasi, error handler
├── config/
│   ├── app.php                # Nama, URL, timezone, mode debug
│   └── database.php           # Koneksi PDO, membaca dari .env
├── routes/
│   ├── web.php                # Rute halaman
│   └── api.php                # Rute API
├── database/
│   ├── schema.sql             # Struktur tabel
│   ├── seeders/               # Data awal
│   └── migrations/            # Perubahan skema bernomor
├── public/                    # SATU-SATUNYA folder yang diakses publik
│   ├── index.php              # Front controller
│   ├── .htaccess              # Rewrite URL dan security header
│   ├── manifest.webmanifest   # Konfigurasi PWA
│   ├── sw.js                  # Service worker
│   └── assets/
│       ├── css/               # tokens.css, base.css, layout.css, components.css
│       ├── js/                # main.js, api.js, modules/
│       ├── vendor/            # Chart.js, Lucide
│       ├── fonts/             # Inter
│       └── icons/             # Ikon PWA
├── storage/
│   ├── logs/                  # Log error
│   └── exports/               # File CSV sementara
├── scripts/
│   └── create-user.php        # Membuat akun pemilik (CLI)
├── tests/
│   ├── Unit/                  # Uji aturan bisnis
│   └── Integration/           # Uji repository dan API
├── .env.example               # Contoh variabel lingkungan
├── .gitignore                 # Mengecualikan .env, log, export
└── README.md                  # Panduan instalasi
```

### 9.1 Penjelasan dan Aturan

| Folder | Fungsi | Tidak boleh berisi |
| :--- | :--- | :--- |
| `app/Core` | Fondasi teknis pengganti framework | Aturan bisnis |
| `app/Controllers` | Membaca request, memanggil Service, mengirim response | SQL, perhitungan saldo |
| `app/Middleware` | Pemeriksaan sebelum Controller | Logika fitur |
| `app/Services` | Aturan bisnis (§4) dan database transaction | HTML |
| `app/Repositories` | Akses MySQL lewat PDO | Akses `$_GET` / `$_POST` |
| `app/Views` | Template HTML | Query database |
| `app/Helpers` | Fungsi kecil yang dipakai ulang | State global |
| `bootstrap` | Menyiapkan aplikasi | Rute |
| `config` | Konfigurasi | Password yang ditulis langsung |
| `routes` | Peta URL ke Controller | Logika |
| `database` | Skema, seeder, migrasi | Dump data asli |
| `public` | Entry point dan aset statis | `.env`, log, kode `app/` |
| `storage` | File hasil aplikasi | Kode sumber |
| `scripts` | Perintah administrasi CLI | Endpoint web |
| `tests` | Pengujian otomatis | Data produksi |

### 9.2 Konvensi Penamaan

| Objek | Konvensi | Contoh |
| :--- | :--- | :--- |
| Class dan file class | PascalCase | `DebtService.php` |
| Method dan variabel | camelCase | `getBalance()` |
| Tabel dan kolom | snake_case | `debt_payments` |
| View, CSS, JS | kebab-case | `bottom-nav.php` |
| Namespace | PSR-4 | `App\Services\DebtService` |

### 9.3 Deployment cPanel
1. Arahkan document root domain/subdomain ke `kasku/public`.
2. Jika document root tidak dapat diubah, taruh isi `public/` di `public_html/`, folder lain di luarnya, lalu sesuaikan path di `index.php`.
3. Buat database dan user MySQL dengan hak akses terbatas, lalu impor `schema.sql`.
4. Salin `.env.example` menjadi `.env`, isi kredensial, dan matikan mode debug.
5. Jalankan `scripts/create-user.php` lewat terminal. Aktifkan HTTPS.

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kasku.example.com
APP_TIMEZONE=Asia/Jakarta
DB_HOST=localhost
DB_PORT=3306
DB_NAME=kasku
DB_USER=kasku_user
DB_PASS=
```

Karena PHP native tidak membaca `.env` otomatis, `bootstrap/app.php` WAJIB memuatnya.

---

## 10. Kebutuhan Non-Fungsional

| ID | Aspek | Kebutuhan |
| :--- | :--- | :--- |
| NFR-PERF-01 | Performa | First Contentful Paint < 1,5 detik pada 4G. |
| NFR-PERF-02 | Respons | Umpan balik UI < 100 ms; respons API p95 < 300 ms. |
| NFR-SEC-01 | Password | `password_hash()` dan `password_verify()`. |
| NFR-SEC-02 | Sesi | Cookie `HttpOnly`, `Secure`, `SameSite=Lax`; regenerasi ID saat login; kedaluwarsa jika tidak aktif. |
| NFR-SEC-03 | Request | Token CSRF pada semua request yang mengubah data. |
| NFR-SEC-04 | Input/Output | Validasi di server, prepared statements, escaping output. |
| NFR-SEC-05 | Transport | HTTPS wajib; header CSP, `X-Content-Type-Options`, HSTS. |
| NFR-PRV-01 | Privasi | Service worker tidak menyimpan cache halaman atau API berisi data keuangan. |
| NFR-REL-01 | Keandalan | Operasi multi-tabel bersifat atomik; baris hutang dikunci (`SELECT … FOR UPDATE`) saat pembayaran. |
| NFR-REL-02 | Backup | Backup database harian, disimpan minimal 7 hari. **[BARU]** |
| NFR-A11Y-01 | Aksesibilitas | WCAG 2.2 AA; kontras teks minimal 4.5:1; bisa dipakai dengan keyboard. |
| NFR-CMP-01 | Kompatibilitas | Chrome, Safari (iOS), Edge, Firefox versi terbaru. |
| NFR-MNT-01 | Pemeliharaan | PER Coding Style; aturan bisnis §4 punya unit test. |

---

## 11. Rencana Pengembangan

| Fase | Fokus | Requirement | Selesai jika |
| :--- | :--- | :--- | :--- |
| 1. UI dan Prototipe | Layout responsif, komponen, grafik, modal (data dummy) | §5, §8 | Lolos uji 320, 768, 1200 px |
| 2. Fondasi Backend | Struktur folder, database, autentikasi, saldo awal | FR-AUTH, FR-SET, FR-CAT | Login dan skema berjalan |
| 3. Fitur Inti | Transaksi, transfer, dashboard, grafik | FR-TRX, FR-DSH, FR-CHT | AC terkait lolos |
| 4. Anggaran dan Hutang | Overbudget dan cicilan | FR-BGT, FR-DBT | AC terkait lolos |
| 5. Finalisasi | PWA, CSV, keamanan, deployment | FR-EXP, NFR | Aplikasi live dengan HTTPS |

### Definition of Done
- [ ] Semua requirement **WAJIB** terimplementasi.
- [ ] Semua kriteria penerimaan lolos.
- [ ] Unit test BR-01 sampai BR-12 lolos.
- [ ] Tidak ada scroll horizontal pada 320 px.
- [ ] Pemeriksaan keamanan NFR-SEC lolos.
- [ ] README memuat langkah instalasi.

---

## 12. Risiko dan Pertanyaan Terbuka

| Risiko | Dampak | Mitigasi |
| :--- | :--- | :--- |
| Lupa mencatat | Saldo tidak sesuai kenyataan | Tombol `+` cepat; penyesuaian lewat transaksi |
| Akun dibobol | Data keuangan bocor | NFR-SEC, password kuat |
| Versi PHP/MySQL hosting lama | Gagal deploy | Cek versi sebelum mulai |
| Data hilang | Riwayat tidak bisa dipulihkan | NFR-REL-02 |

| ID | Pertanyaan | Asumsi sementara |
| :--- | :--- | :--- |
| OQ-01 | Apakah uang pinjaman baru otomatis menambah saldo? | Tidak. Jika dicatat sebagai pemasukan, rasio tabungan ikut naik. |
| OQ-02 | Apakah pembayaran hutang masuk hitungan anggaran? | Masuk kategori Pembayaran Hutang, hanya dipantau jika diberi batas. |
| OQ-03 | Perlukah memisahkan beberapa rekening/e-wallet? | Belum; digabung sebagai Saldo Rekening. |
| OQ-04 | Perlukah reset password lewat email? | Belum; reset lewat skrip CLI. |

---

## 13. Glosarium

| Istilah | Definisi |
| :--- | :--- |
| Dompet | Sumber dana: Uang Cash atau Saldo Rekening |
| Overbudget | Pengeluaran kategori melebihi 100% batas bulanan |
| Selisih Bersih | Pemasukan dikurangi pengeluaran pada satu periode |
| Front Controller | Satu file pintu masuk semua request |
| PWA | Aplikasi web yang dapat dipasang di layar utama |

## 14. Riwayat Revisi

| Versi | Tanggal | Author | Perubahan |
| :--- | :--- | :--- | :--- |
| 1.0.0 | 2026-12-28 | — | Draf awal |
| 2.0.0 | 2026-12-28 | Pandxy | Penataan ulang, ID requirement, stack PHP native + MySQL, struktur folder, skema SQL, kontrak API |
| 2.1.0 | 2026-12-28 | Pandxy | Tambah kebutuhan tenor, sisa tenor, dan cicilan per bulan pada fitur hutang (`FR-DBT-06`, `AC-DBT-03`, `AC-DBT-04`, `BR-13`, `BR-14`, pembaruan API & skema `debts`/`debt_payments`) |
| 2.2.0 | 2026-12-28 | Pandxy | Pisahkan hutang menjadi 2 jenis: **Pinjaman (`loan`)** & **Paylater (`paylater`)** dengan jatuh tempo bulanan `due_day` (1–31) dan hitung otomatis total Paylater (`FR-DBT-07`, `AC-DBT-05`, `AC-DBT-06`, `BR-15`, `BR-16`) |
