# Panduan Deploy KasKu ke InfinityFree (Gratis)

Karena **InfinityFree** adalah shared hosting gratis yang tidak menyediakan akses SSH/terminal dan mengunci document root di `htdocs/`, ikuti langkah-langkah berikut agar KasKu langsung jalan dengan aman.

---

## 1. Persiapan Akun & Database di InfinityFree

1. Daftar / login ke [InfinityFree](https://www.infinityfree.com/) dan buat akun hosting (contoh domain: `kaskuanda.infinityfreeapp.com`).
2. Masuk ke **Control Panel (cPanel)** → menu **MySQL Databases**.
3. Buat database baru (misalnya `kasku`). Catat informasi berikut:
   - **MySQL Hostname** (contoh: `sql312.infinityfree.com`)
   - **MySQL Database Name** (contoh: `if0_12345678_kasku`)
   - **MySQL Username** (contoh: `if0_12345678`)
   - **MySQL Password** (password akun hosting Anda)
4. Buka **phpMyAdmin** → klik nama database Anda → tab **Import**.
5. Pilih file `database/schema.sql` lalu klik **Import / Go**.

> Catatan: `schema.sql` sudah dibuat tanpa `CREATE DATABASE` atau `USE` sehingga aman langsung diimpor di phpMyAdmin InfinityFree.

---

## 2. Buat Akun Pemilik (Tanpa SSH)

Di komputer lokal (terminal Laragon), jalankan perintah berikut dengan opsi `--sql`:

```bash
php scripts/create-user.php --sql --name="Pandxy" --email="emailanda@gmail.com" --password="PasswordKuat123!"
```

Perintah tersebut akan mencetak query SQL lengkap (`users`, `wallets` default, dan `categories` bawaan) dengan password yang sudah di-hash aman (`password_hash`).

1. Salin seluruh output SQL tersebut.
2. Buka **phpMyAdmin** di InfinityFree → pilih database Anda → tab **SQL**.
3. Tempel query SQL lalu klik **Go**.

> Untuk reset password suatu saat nanti, jalankan:
> ```bash
> php scripts/create-user.php --reset-password --sql --email="emailanda@gmail.com" --password="PasswordBaru123!"
> ```
> lalu jalankan hasil query `UPDATE` di phpMyAdmin.

---

## 3. Siapkan File `.env`

Salin `.env.example` menjadi `.env`, lalu sesuaikan dengan kredensial InfinityFree Anda:

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://kaskuanda.infinityfreeapp.com
APP_TIMEZONE=Asia/Jakarta
APP_NAME=KasKu

DB_HOST=sql312.infinityfree.com
DB_PORT=3306
DB_NAME=if0_12345678_kasku
DB_USER=if0_12345678
DB_PASS=PASSWORD_MYSQL_ANDA
DB_CHARSET=utf8mb4
```

> **Penting:** Pastikan `APP_DEBUG=false` agar detail teknis tidak pernah bocor ke pengguna.

---

## 4. Upload File ke InfinityFree (`htdocs/`)

Gunakan **FileZilla (FTP)** atau **File Manager** di Control Panel InfinityFree:

1. Upload seluruh isi folder `kasku/` (termasuk file `.htaccess` root, `.env`, `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `routes/`, `storage/`) ke dalam folder `htdocs/`.
2. **Jangan** upload folder `tests/`, `base-web.html`, `PRD.md`, atau `DESIGN.md` ke server publik (opsional, walau `.htaccess` sudah memblokirnya).
3. File `.htaccess` di root proyek otomatis:
   - Memblokir akses browser langsung ke `.env`, `app/`, `bootstrap/`, `config/`, `database/`, `routes/`, `scripts/`, `storage/`, dan `tests/`.
   - Meneruskan semua permintaan halaman dan aset ke folder `public/`.
4. Pastikan folder `storage/logs/` dapat ditulis (`chmod 755` atau `775`).

---

## 5. Aktifkan HTTPS (Wajib)

1. Di dashboard InfinityFree → menu **Free SSL Certificates**.
2. Ajukan sertifikat SSL gratis untuk domain Anda dan tunggu hingga status aktif.
3. Setelah HTTPS aktif, KasKu otomatis menambahkan flag `Secure` pada cookie sesi dan header `Strict-Transport-Security`.

---

## 6. Uji Setelah Online

1. Buka `https://domainanda.infinityfreeapp.com/login` dan login dengan akun yang dibuat pada Langkah 2.
2. Buka menu **Pengaturan** → isi **Saldo Awal** untuk `Uang Cash` dan `Saldo Rekening`.
3. Coba catat satu transaksi pengeluaran, periksa apakah KPI di **Ringkasan** langsung berubah, dan uji tombol hapus/ubah (aplikasi memakai `X-HTTP-Method-Override` sehingga tetap berjalan mulus meskipun server memblokir metode `PUT`/`DELETE`).
4. Pada ponsel (Chrome Android / Safari iOS), pilih **Tambahkan ke Layar Utama** untuk memasang KasKu sebagai aplikasi PWA.

---

## Troubleshooting Umum

| Masalah | Penyebab | Solusi |
| :--- | :--- | :--- |
| Error 500 `Koneksi database gagal` | `DB_HOST` / `DB_NAME` / `DB_USER` / `DB_PASS` salah | Cek ulang di Control Panel → MySQL Databases, pastikan tanpa spasi tambahan di `.env`. |
| Error 404 saat buka `/transaksi` | `.htaccess` tidak ikut ter-upload | Aktifkan *Show Hidden Files* di FileZilla/File Manager, pastikan `.htaccess` ada di `htdocs/` dan `htdocs/public/`. |
| Error 403 `Token keamanan tidak valid` | Cookie tidak tersimpan / domain berbeda | Pastikan mengakses lewat domain yang konsisten (HTTPS saja) dan cookie diizinkan. |
| Tidak bisa login setelah 5 kali salah | Rate limit aktif (FR-AUTH-03) | Tunggu 15 menit, atau hapus baris di tabel `login_attempts` lewat phpMyAdmin. |
