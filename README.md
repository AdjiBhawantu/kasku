# KasKu — Aplikasi Pencatatan Keuangan Pribadi

KasKu adalah aplikasi web responsif + PWA berbasis **PHP native** (tanpa framework) dan **MySQL** untuk mencatat pemasukan, pengeluaran, memantau saldo Uang Cash dan Saldo Rekening, mengontrol anggaran overbudget, serta melacak sisa hutang dan cicilan.

---

## Fitur Utama (Sesuai PRD v2.0.0)

- **Autentikasi aman**: Login/logout, password di-hash dengan `password_hash()`, rate limit 5 percobaan gagal per 15 menit, proteksi CSRF pada semua aksi mutasi, sesi `HttpOnly` + `SameSite=Lax`. Tidak ada registrasi publik (akun dibuat lewat skrip CLI).
- **Dashboard Bento**: KPI Uang Cash, Saldo Rekening, Overbudget (`Aman` / `Waspada`), Sisa Hutang, Hero Card Dana Tersedia + rasio tabungan, Grafik Arus Kas (Mingguan 7 hari & Bulanan M1–M4) dengan tabel aksesibel, Pantauan Prioritas, dan 5 transaksi terbaru.
- **Transaksi & Transfer**: Tambah, ubah, hapus transaksi dengan paginasi 20 data/halaman, pencarian `Ctrl+K` / `Cmd+K`, filter jenis/dompet/bulan, validasi saldo negatif dengan konfirmasi, serta transfer antar dompet tanpa dihitung sebagai pemasukan/pengeluaran.
- **Anggaran & Overbudget**: Batas bulanan per kategori pengeluaran, status berdasarkan nilai sebelum dibulatkan (`Aman` <80%, `Mendekati Batas` 80–100%, `Overbudget` >100%), salin otomatis dari bulan sebelumnya.
- **Hutang & Cicilan**: Catat hutang (tidak otomatis menambah saldo dompet), bayar cicilan sebagian atau tandai lunas dalam satu transaksi database (`SELECT ... FOR UPDATE`), opsi catat sebagai pengeluaran, hapus transaksi cicilan otomatis mengembalikan sisa hutang, penanda `Jatuh tempo ≤ 7 hari` & `Terlambat`.
- **Ekspor CSV**: Unduh transaksi bulanan dalam format UTF-8 yang aman dari CSV/formula injection.
- **Tema & Responsivitas**: Dark mode default + Light mode toggle, responsif penuh di Mobile (`<768px` dengan bottom nav 5 slot), Tablet (`768–1199px`), dan Desktop (`≥1200px` dengan sidebar collapsible).
- **PWA**: Web App Manifest + Service Worker yang hanya menyimpan cache aset statis (tidak pernah meng-cache halaman atau API keuangan).

---

## Struktur Folder

```text
kasku/
├── app/
│   ├── Core/            # Env, Config, Database, Session, Csrf, Request, Response, Router, Validator, View
│   ├── Controllers/     # Web/ (halaman HTML) & Api/ (JSON)
│   ├── Middleware/      # AuthMiddleware, CsrfMiddleware
│   ├── Services/        # Aturan bisnis §4 & transaksi database
│   ├── Repositories/    # Satu-satunya lapisan query SQL (PDO prepared statements)
│   ├── Views/           # layouts/, partials/, pages/
│   └── Helpers/         # HtmlHelper, FormatHelper, DateHelper, CsvHelper
├── bootstrap/app.php    # Autoloader PSR-4, pemuat .env & konfigurasi
├── config/              # app.php, database.php
├── routes/              # web.php, api.php
├── database/            # schema.sql, seeders/default_data.php, migrations/
├── public/              # Entry point (index.php, .htaccess, sw.js, manifest, assets/)
├── scripts/             # create-user.php (CLI)
├── storage/             # logs/, exports/
└── tests/               # Unit test aturan bisnis (php tests/run.php)
```

---

## Instalasi Lokal (Laragon)

1. Buat database MySQL baru (misalnya `kasku`) dan impor [database/schema.sql](database/schema.sql).
2. Salin `.env.example` menjadi `.env` lalu isi kredensial database lokal Anda.
3. Buat akun pemilik melalui terminal:
   ```bash
   php scripts/create-user.php --name="Nama Anda" --email="anda@email.com" --password="PasswordKuat123!"
   ```
4. Arahkan document root ke folder `public/` (atau jalankan server lokal: `php -S 127.0.0.1:8080 -t public`).
5. Jalankan unit test aturan bisnis:
   ```bash
   php tests/run.php
   ```

---

## Deployment ke InfinityFree (Gratis)

Panduan lengkap langkah demi langkah tersedia di [PANDUAN-INFINITYFREE.md](PANDUAN-INFINITYFREE.md).
