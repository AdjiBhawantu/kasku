<?php

declare(strict_types=1);

use App\Controllers\Api\BudgetApiController;
use App\Controllers\Api\CategoryApiController;
use App\Controllers\Api\DashboardApiController;
use App\Controllers\Api\DebtApiController;
use App\Controllers\Api\SettingsApiController;
use App\Controllers\Api\TransactionApiController;
use App\Controllers\Api\TransferApiController;
use App\Controllers\Api\WalletApiController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;

/** @var \App\Core\Router $router */

$authOnly = [AuthMiddleware::class];
$authCsrf = [AuthMiddleware::class, CsrfMiddleware::class];

// API-01 & API-02: Dashboard & Cashflow
$router->get('/api/dashboard', [DashboardApiController::class, 'index'], $authOnly);
$router->get('/api/cashflow', [DashboardApiController::class, 'cashflow'], $authOnly);

// API-03 & API-04: Transaksi
$router->get('/api/transactions', [TransactionApiController::class, 'index'], $authOnly);
$router->post('/api/transactions', [TransactionApiController::class, 'store'], $authCsrf);
$router->put('/api/transactions/{id}', [TransactionApiController::class, 'update'], $authCsrf);
$router->delete('/api/transactions/{id}', [TransactionApiController::class, 'destroy'], $authCsrf);

// API-05 & API-06: Transfer antar dompet
$router->get('/api/transfers', [TransferApiController::class, 'index'], $authOnly);
$router->post('/api/transfers', [TransferApiController::class, 'store'], $authCsrf);
$router->delete('/api/transfers/{id}', [TransferApiController::class, 'destroy'], $authCsrf);

// API-07 & API-08: Anggaran
$router->get('/api/budgets', [BudgetApiController::class, 'index'], $authOnly);
$router->put('/api/budgets/{categoryId}', [BudgetApiController::class, 'update'], $authCsrf);

// API-09, API-10 & API-11: Hutang & Cicilan
$router->get('/api/debts', [DebtApiController::class, 'index'], $authOnly);
$router->post('/api/debts', [DebtApiController::class, 'store'], $authCsrf);
$router->put('/api/debts/{id}', [DebtApiController::class, 'update'], $authCsrf);
$router->delete('/api/debts/{id}', [DebtApiController::class, 'destroy'], $authCsrf);
$router->post('/api/debts/{id}/payments', [DebtApiController::class, 'pay'], $authCsrf);

// API-12: Dompet / Saldo awal
$router->get('/api/wallets', [WalletApiController::class, 'index'], $authOnly);
$router->put('/api/wallets/{id}', [WalletApiController::class, 'update'], $authCsrf);

// Kategori (FR-CAT-01 / FR-CAT-02)
$router->get('/api/categories', [CategoryApiController::class, 'index'], $authOnly);
$router->post('/api/categories', [CategoryApiController::class, 'store'], $authCsrf);
$router->put('/api/categories/{id}', [CategoryApiController::class, 'update'], $authCsrf);

// Pengaturan: Ganti password (FR-SET-02)
$router->put('/api/settings/password', [SettingsApiController::class, 'changePassword'], $authCsrf);
