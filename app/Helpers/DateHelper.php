<?php

declare(strict_types=1);

if (!function_exists('today_date')) {
    function today_date(): string
    {
        return date('Y-m-d');
    }
}

if (!function_exists('current_month')) {
    function current_month(): string
    {
        return date('Y-m');
    }
}

if (!function_exists('previous_month')) {
    function previous_month(string $month): string
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        if (!$dt) {
            return date('Y-m', strtotime('first day of last month'));
        }
        return $dt->modify('-1 month')->format('Y-m');
    }
}

if (!function_exists('month_bounds')) {
    /**
     * @return array{0: string, 1: string} [startDate, endDate]
     */
    function month_bounds(string $month): array
    {
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        if (!$dt) {
            $dt = new DateTimeImmutable('first day of this month');
        }
        return [$dt->format('Y-m-01'), $dt->format('Y-m-t')];
    }
}

if (!function_exists('format_date_id')) {
    function format_date_id(string $date): string
    {
        static $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dt) {
            return $date;
        }
        $m = (int) $dt->format('n');
        return $dt->format('j') . ' ' . ($months[$m] ?? '') . ' ' . $dt->format('Y');
    }
}

if (!function_exists('format_month_id')) {
    function format_month_id(string $month): string
    {
        static $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $month . '-01');
        if (!$dt) {
            return $month;
        }
        $m = (int) $dt->format('n');
        return ($months[$m] ?? '') . ' ' . $dt->format('Y');
    }
}

if (!function_exists('day_short_id')) {
    function day_short_id(string $date): string
    {
        static $days = [
            1 => 'SEN', 2 => 'SEL', 3 => 'RAB', 4 => 'KAM',
            5 => 'JUM', 6 => 'SAB', 7 => 'MIN',
        ];
        $dt = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if (!$dt) {
            return '';
        }
        return $days[(int) $dt->format('N')] ?? '';
    }
}
