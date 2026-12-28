<?php

declare(strict_types=1);

namespace App\Core;

final class Response
{
    /**
     * @param array<string, mixed>|list<mixed>|null $data
     */
    public static function jsonSuccess(mixed $data = null, int $status = 200): never
    {
        self::sendJson([
            'success' => true,
            'data' => $data,
            'error' => null,
        ], $status);
    }

    /**
     * @param array<string, string> $fields
     */
    public static function jsonError(string $code, string $message, int $status = 400, array $fields = []): never
    {
        $error = [
            'code' => $code,
            'message' => $message,
        ];
        if ($fields !== []) {
            $error['fields'] = $fields;
        }

        self::sendJson([
            'success' => false,
            'data' => null,
            'error' => $error,
        ], $status);
    }

    /**
     * @param array<string, mixed> $payload
     */
    private static function sendJson(array $payload, int $status): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function html(string $content, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        echo $content;
        exit;
    }

    public static function redirect(string $path, int $status = 302): never
    {
        http_response_code($status);
        header('Location: ' . $path);
        exit;
    }

    public static function csv(string $filename, string $content): never
    {
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $filename) ?: 'export.csv';
        http_response_code(200);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Cache-Control: no-store, no-cache, must-revalidate, private');
        header('Pragma: no-cache');
        echo "\xEF\xBB\xBF" . $content; // BOM UTF-8 agar rapi di Excel
        exit;
    }
}
