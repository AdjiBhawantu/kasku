<?php

declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Request;

if (!function_exists('e')) {
    function e(mixed $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
    }
}

if (!function_exists('base_path_url')) {
    function base_path_url(): string
    {
        static $cached = null;
        if ($cached !== null) {
            return $cached;
        }
        $req = new Request();
        $cached = $req->basePath();
        return $cached;
    }
}

if (!function_exists('url')) {
    function url(string $path = '/'): string
    {
        $base = base_path_url();
        $normalized = '/' . ltrim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }
        return $base . $normalized;
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        $clean = ltrim($path, '/');
        $fullPath = dirname(__DIR__, 2) . '/public/' . $clean;
        $ver = is_file($fullPath) ? (string) filemtime($fullPath) : '1';
        return url($clean) . '?v=' . $ver;
    }
}

if (!function_exists('initials')) {
    function initials(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $out = '';
        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }
            $out .= mb_strtoupper(mb_substr($part, 0, 1));
            if (mb_strlen($out) >= 2) {
                break;
            }
        }
        return $out !== '' ? $out : 'KU';
    }
}
