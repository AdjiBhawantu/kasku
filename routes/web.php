<?php

declare(strict_types=1);

use App\Controllers\Web\AuthController;
use App\Controllers\Web\PageController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;

/** @var \App\Core\Router $router */

// Auth routes
$router->get('/login', [AuthController::class, 'showLogin']);
$router->post('/login', [AuthController::class, 'login'], [CsrfMiddleware::class]);
$router->post('/logout', [AuthController::class, 'logout'], [AuthMiddleware::class, CsrfMiddleware::class]);

// Authenticated page routes
$router->get('/', [PageController::class, 'dashboard'], [AuthMiddleware::class]);
$router->get('/transaksi', [PageController::class, 'transactions'], [AuthMiddleware::class]);
$router->get('/anggaran', [PageController::class, 'budgets'], [AuthMiddleware::class]);
$router->get('/hutang', [PageController::class, 'debts'], [AuthMiddleware::class]);
$router->get('/pengaturan', [PageController::class, 'settings'], [AuthMiddleware::class]);
$router->get('/export/transaksi', [PageController::class, 'exportCsv'], [AuthMiddleware::class]);
