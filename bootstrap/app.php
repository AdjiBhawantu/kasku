<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Env;

$rootPath = dirname(__DIR__);

// Autoloader PSR-4 sederhana untuk namespace App\
spl_autoload_register(static function (string $class) use ($rootPath): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relative = substr($class, strlen($prefix));
    $file = $rootPath . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

// Muat file .env jika tersedia
Env::load($rootPath . '/.env');

// Muat konfigurasi aplikasi & database
Config::set('app', require $rootPath . '/config/app.php');
Config::set('database', require $rootPath . '/config/database.php');

// Set timezone default
date_default_timezone_set((string) Config::get('app.timezone', 'Asia/Jakarta'));

// Muat helper global (escaping, format Rupiah, tanggal)
require_once $rootPath . '/app/Helpers/HtmlHelper.php';
require_once $rootPath . '/app/Helpers/FormatHelper.php';
require_once $rootPath . '/app/Helpers/DateHelper.php';
require_once $rootPath . '/app/Helpers/CsvHelper.php';

// Konfigurasi error logging aman
$logDir = $rootPath . '/storage/logs';
if (is_dir($logDir) && is_writable($logDir)) {
    ini_set('log_errors', '1');
    ini_set('error_log', $logDir . '/php-error.log');
}

$debug = (bool) Config::get('app.debug', false);
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
