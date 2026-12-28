<?php

declare(strict_types=1);

/**
 * Skrip CLI untuk membuat akun pemilik KasKu (FR-AUTH-02) atau reset password (OQ-04).
 *
 * Pemakaian:
 *   php scripts/create-user.php
 *   php scripts/create-user.php --name="Pandxy" --email="anda@email.com" --password="PasswordKuat123!"
 *   php scripts/create-user.php --sql --name="Pandxy" --email="anda@email.com" --password="PasswordKuat123!"
 *   php scripts/create-user.php --reset-password --email="anda@email.com" --password="PasswordBaru123!"
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Skrip ini hanya boleh dijalankan lewat CLI.\n");
}

require dirname(__DIR__) . '/bootstrap/app.php';

use App\Core\Database;
use App\Services\UserProvisionService;

$options = getopt('', ['name::', 'email::', 'password::', 'sql', 'reset-password', 'help']);

if (isset($options['help'])) {
    echo "Penggunaan:\n";
    echo "  php scripts/create-user.php [--name=\"Nama\"] [--email=\"email@domain.com\"] [--password=\"...\"] [--sql]\n";
    echo "  php scripts/create-user.php --reset-password --email=\"email@domain.com\" --password=\"...\"\n\n";
    echo "Opsi --sql mencetak query SQL INSERT siap tempel ke phpMyAdmin InfinityFree (tanpa perlu SSH).\n";
    exit(0);
}

$sqlMode = isset($options['sql']);
$resetMode = isset($options['reset-password']);

function promptCli(string $label, bool $hidden = false): string
{
    echo $label;
    if ($hidden && DIRECTORY_SEPARATOR === '/') {
        system('stty -echo');
        $val = (string) fgets(STDIN);
        system('stty echo');
        echo "\n";
        return trim($val);
    }
    return trim((string) fgets(STDIN));
}

$email = isset($options['email']) ? strtolower(trim((string) $options['email'])) : strtolower(promptCli('Email pemilik: '));
if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    fwrite(STDERR, "Error: Email tidak valid.\n");
    exit(1);
}

$password = isset($options['password']) ? (string) $options['password'] : promptCli('Password (min. 8 karakter): ', true);
if (strlen($password) < 8) {
    fwrite(STDERR, "Error: Password minimal 8 karakter.\n");
    exit(1);
}

if ($resetMode) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    if ($sqlMode) {
        $escEmail = str_replace("'", "''", $email);
        $escHash = str_replace("'", "''", $hash);
        echo "-- Salin & jalankan di phpMyAdmin (tab SQL):\n";
        echo "UPDATE users SET password_hash = '{$escHash}' WHERE email = '{$escEmail}';\n";
        exit(0);
    }

    $pdo = Database::connection();
    $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE email = :email');
    $stmt->execute(['hash' => $hash, 'email' => $email]);
    if ($stmt->rowCount() === 0) {
        fwrite(STDERR, "Error: Akun dengan email {$email} tidak ditemukan.\n");
        exit(1);
    }
    echo "Password untuk {$email} berhasil diperbarui.\n";
    exit(0);
}

$name = isset($options['name']) ? trim((string) $options['name']) : promptCli('Nama pemilik: ');
if ($name === '') {
    $name = 'Pemilik KasKu';
}

if ($sqlMode) {
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $defaults = require dirname(__DIR__) . '/database/seeders/default_data.php';

    $escName = str_replace("'", "''", $name);
    $escEmail = str_replace("'", "''", $email);
    $escHash = str_replace("'", "''", $hash);

    echo "-- Salin & jalankan di phpMyAdmin InfinityFree (setelah impor schema.sql)\n";
    echo "START TRANSACTION;\n";
    echo "INSERT INTO users (name, email, password_hash) VALUES ('{$escName}', '{$escEmail}', '{$escHash}');\n";
    echo "SET @uid = LAST_INSERT_ID();\n";

    foreach ($defaults['wallets'] as $wallet) {
        $wName = str_replace("'", "''", $wallet['name']);
        $wType = str_replace("'", "''", $wallet['type']);
        echo "INSERT INTO wallets (user_id, name, type, initial_balance) VALUES (@uid, '{$wName}', '{$wType}', 0);\n";
    }
    foreach ($defaults['categories'] as $cat) {
        $cName = str_replace("'", "''", $cat['name']);
        $cType = str_replace("'", "''", $cat['type']);
        $cIcon = str_replace("'", "''", $cat['icon']);
        echo "INSERT INTO categories (user_id, name, type, icon) VALUES (@uid, '{$cName}', '{$cType}', '{$cIcon}');\n";
    }
    echo "COMMIT;\n";
    exit(0);
}

try {
    $service = new UserProvisionService(Database::connection());
    $userId = $service->createOwner($name, $email, $password);
    echo "Akun pemilik berhasil dibuat!\n";
    echo "ID    : {$userId}\n";
    echo "Nama  : {$name}\n";
    echo "Email : {$email}\n";
    echo "Dompet default (Uang Cash, Saldo Rekening) dan kategori bawaan telah dibuat.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Gagal: ' . $e->getMessage() . "\n");
    exit(1);
}
