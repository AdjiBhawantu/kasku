<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\View;

// Jika dijalankan via PHP built-in server, biarkan aset statis dilayani langsung
if (PHP_SAPI === 'cli-server') {
    $uriPath = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    $file = __DIR__ . ($uriPath === false ? '' : $uriPath);
    if ($uriPath !== '/' && is_file($file)) {
        return false;
    }
}

$rootDir = dirname(__DIR__);
require $rootDir . '/bootstrap/app.php';

// Security Headers (NFR-SEC-05)
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");

if (Session::isHttps()) {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

$request = new Request();
$router = new Router();

require $rootDir . '/routes/web.php';
require $rootDir . '/routes/api.php';

try {
    $router->dispatch($request);
} catch (HttpException $e) {
    if ($request->isApi()) {
        Response::jsonError($e->errorCode, $e->getMessage(), $e->statusCode, $e->fields);
    }

    $html = View::render('pages/error', [
        'title' => 'Kesalahan ' . $e->statusCode . ' · KasKu',
        'code' => $e->statusCode,
        'message' => $e->getMessage(),
    ], 'layouts/auth');
    Response::html($html, $e->statusCode);
} catch (Throwable $e) {
    error_log('Unhandled exception: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    $isDebug = (bool) Config::get('app.debug', false);
    $msg = $isDebug ? $e->getMessage() : 'Terjadi kesalahan pada server. Silakan coba beberapa saat lagi.';

    if ($request->isApi()) {
        Response::jsonError('SERVER_ERROR', $msg, 500);
    }

    $html = View::render('pages/error', [
        'title' => 'Kesalahan Server · KasKu',
        'code' => 500,
        'message' => $msg,
    ], 'layouts/auth');
    Response::html($html, 500);
}
