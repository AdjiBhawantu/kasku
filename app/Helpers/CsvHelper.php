<?php

declare(strict_types=1);

if (!function_exists('csv_safe_cell')) {
    /**
     * Mencegah CSV / Formula Injection (FR-EXP-01).
     */
    function csv_safe_cell(string|int|float|null $value): string
    {
        if ($value === null) {
            return '';
        }
        $str = (string) $value;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }
}
