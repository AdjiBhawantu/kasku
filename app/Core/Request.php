<?php

declare(strict_types=1);

namespace App\Core;

final class Request
{
    /** @var array<string, mixed>|null */
    private ?array $jsonBody = null;

    /** @var array<string, string> */
    private array $params = [];

    public function method(): string
    {
        $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

        // Mendukung X-HTTP-Method-Override untuk shared hosting (mis. InfinityFree)
        if ($method === 'POST') {
            $override = $this->header('X-HTTP-Method-Override');
            if ($override !== null && $override !== '') {
                $upper = strtoupper(trim($override));
                if (in_array($upper, ['PUT', 'PATCH', 'DELETE'], true)) {
                    return $upper;
                }
            }
            $bodyOverride = $_POST['_method'] ?? null;
            if (is_string($bodyOverride)) {
                $upper = strtoupper(trim($bodyOverride));
                if (in_array($upper, ['PUT', 'PATCH', 'DELETE'], true)) {
                    return $upper;
                }
            }
        }

        return $method;
    }

    public function rawMethod(): string
    {
        return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
    }

    public function basePath(): string
    {
        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        // Jika diakses via root .htaccess yang meneruskan ke /public/index.php
        $requestUri = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        if ($dir !== '' && str_ends_with($dir, '/public') && !str_starts_with($requestUri, $dir)) {
            $dir = rtrim(substr($dir, 0, -7), '/');
        }

        return ($dir === '/' || $dir === '.') ? '' : $dir;
    }

    public function path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $path : '/';
        $path = rawurldecode($path);

        $base = $this->basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        $path = '/' . trim($path, '/');
        return $path === '//' ? '/' : $path;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    /** @return array<string, mixed> */
    public function json(): array
    {
        if ($this->jsonBody !== null) {
            return $this->jsonBody;
        }

        $contentType = strtolower((string) ($this->header('Content-Type') ?? ''));
        if (!str_contains($contentType, 'application/json')) {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            $this->jsonBody = [];
            return $this->jsonBody;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new HttpException(400, 'INVALID_JSON', 'Format JSON tidak valid.');
        }

        $this->jsonBody = $decoded;
        return $this->jsonBody;
    }

    /** @return array<string, mixed> */
    public function all(): array
    {
        $contentType = strtolower((string) ($this->header('Content-Type') ?? ''));
        if (str_contains($contentType, 'application/json')) {
            return $this->json();
        }
        return $_POST;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        $all = $this->all();
        return $all[$key] ?? $default;
    }

    public function header(string $name): ?string
    {
        $target = strtolower($name);
        $normalized = 'HTTP_' . strtoupper(str_replace('-', '_', $name));

        if (isset($_SERVER[$normalized])) {
            return (string) $_SERVER[$normalized];
        }
        if ($target === 'content-type' && isset($_SERVER['CONTENT_TYPE'])) {
            return (string) $_SERVER['CONTENT_TYPE'];
        }
        if ($target === 'content-length' && isset($_SERVER['CONTENT_LENGTH'])) {
            return (string) $_SERVER['CONTENT_LENGTH'];
        }

        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (is_array($headers)) {
                foreach ($headers as $k => $v) {
                    if (strtolower((string) $k) === $target) {
                        return (string) $v;
                    }
                }
            }
        }

        return null;
    }

    public function csrfToken(): ?string
    {
        $header = $this->header('X-CSRF-Token');
        if ($header !== null && $header !== '') {
            return trim($header);
        }
        $input = $this->input('_csrf');
        return is_string($input) ? trim($input) : null;
    }

    public function ip(): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return substr($ip, 0, 45);
    }

    public function isApi(): bool
    {
        $path = $this->path();
        if (str_starts_with($path, '/api/') || $path === '/api') {
            return true;
        }
        $accept = strtolower((string) ($this->header('Accept') ?? ''));
        return str_contains($accept, 'application/json');
    }

    /** @param array<string, string> $params */
    public function setParams(array $params): void
    {
        $this->params = $params;
    }

    public function param(string $key, ?string $default = null): ?string
    {
        return $this->params[$key] ?? $default;
    }

    public function intParam(string $key): int
    {
        $value = $this->param($key);
        if ($value === null || !ctype_digit($value)) {
            throw new HttpException(404, 'NOT_FOUND', 'Data tidak ditemukan.');
        }
        return (int) $value;
    }
}
