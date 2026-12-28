<?php

declare(strict_types=1);

namespace App\Core;

final class View
{
    /**
     * @param array<string, mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = 'layouts/app'): string
    {
        $viewsDir = dirname(__DIR__) . '/Views/';
        $templateFile = $viewsDir . $template . '.php';

        if (!is_file($templateFile)) {
            throw new HttpException(500, 'VIEW_NOT_FOUND', 'Template tidak ditemukan.');
        }

        $content = self::capture($templateFile, $data);

        if ($layout === null) {
            return $content;
        }

        $layoutFile = $viewsDir . $layout . '.php';
        if (!is_file($layoutFile)) {
            throw new HttpException(500, 'LAYOUT_NOT_FOUND', 'Layout tidak ditemukan.');
        }

        $data['content'] = $content;
        return self::capture($layoutFile, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function partial(string $partial, array $data = []): string
    {
        $file = dirname(__DIR__) . '/Views/' . $partial . '.php';
        if (!is_file($file)) {
            return '';
        }
        return self::capture($file, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    private static function capture(string $file, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        try {
            require $file;
        } finally {
            $output = ob_get_clean();
        }
        return $output === false ? '' : $output;
    }
}
