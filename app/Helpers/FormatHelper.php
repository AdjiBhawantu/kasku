<?php

declare(strict_types=1);

if (!function_exists('format_rupiah')) {
    /**
     * Format bilangan bulat Rupiah: Rp1.500.000 atau -Rp50.000 (AC-DSH-02).
     */
    function format_rupiah(int $amount, bool $withSign = false): string
    {
        $abs = abs($amount);
        $formatted = number_format($abs, 0, ',', '.');
        if ($amount < 0) {
            return '-Rp' . $formatted;
        }
        if ($withSign && $amount > 0) {
            return '+Rp' . $formatted;
        }
        return 'Rp' . $formatted;
    }
}

if (!function_exists('format_rupiah_short')) {
    /**
     * Format singkat untuk sumbu Y grafik: Rp500rb, Rp1,5jt (AC-CHT-02).
     */
    function format_rupiah_short(int $amount): string
    {
        $prefix = $amount < 0 ? '-' : '';
        $abs = abs($amount);

        if ($abs >= 1_000_000_000) {
            $val = number_format($abs / 1_000_000_000, 1, ',', '.');
            $val = preg_replace('/,0$/', '', $val) ?? $val;
            return $prefix . 'Rp' . $val . 'M';
        }
        if ($abs >= 1_000_000) {
            $val = number_format($abs / 1_000_000, 1, ',', '.');
            $val = preg_replace('/,0$/', '', $val) ?? $val;
            return $prefix . 'Rp' . $val . 'jt';
        }
        if ($abs >= 1_000) {
            $val = (int) round($abs / 1_000);
            return $prefix . 'Rp' . $val . 'rb';
        }
        return $prefix . 'Rp' . $abs;
    }
}
