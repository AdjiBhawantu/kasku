<?php

declare(strict_types=1);

use App\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'KasKu'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => Env::bool('APP_DEBUG', false),
    'url' => rtrim((string) Env::get('APP_URL', ''), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Jakarta'),
    'session_name' => 'kasku_session',
    'session_lifetime' => 7200, // 2 jam tidak aktif
    'max_login_attempts' => 5,
    'login_window_minutes' => 15,
];
