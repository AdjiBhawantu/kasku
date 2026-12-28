<?php

declare(strict_types=1);

/**
 * Data bawaan sesuai PRD v2.0.0 Bagian 7.3 (FR-CAT-01).
 */
return [
    'wallets' => [
        ['name' => 'Uang Cash', 'type' => 'cash'],
        ['name' => 'Saldo Rekening', 'type' => 'bank'],
    ],
    'categories' => [
        // Pengeluaran
        ['name' => 'Makan & Minum', 'type' => 'expense', 'icon' => 'utensils'],
        ['name' => 'Transportasi', 'type' => 'expense', 'icon' => 'car'],
        ['name' => 'Belanja', 'type' => 'expense', 'icon' => 'shopping-bag'],
        ['name' => 'Tagihan & Internet', 'type' => 'expense', 'icon' => 'wifi'],
        ['name' => 'Hiburan', 'type' => 'expense', 'icon' => 'gamepad-2'],
        ['name' => 'Pembayaran Hutang', 'type' => 'expense', 'icon' => 'receipt'],
        ['name' => 'Lainnya', 'type' => 'expense', 'icon' => 'tag'],
        // Pemasukan
        ['name' => 'Gaji', 'type' => 'income', 'icon' => 'briefcase'],
        ['name' => 'Bonus', 'type' => 'income', 'icon' => 'sparkles'],
        ['name' => 'Usaha', 'type' => 'income', 'icon' => 'store'],
        ['name' => 'Lainnya', 'type' => 'income', 'icon' => 'plus-circle'],
    ],
];
