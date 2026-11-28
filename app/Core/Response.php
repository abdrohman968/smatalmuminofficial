<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class Response
{
    public static bool $exitOnSend = true;
    public static ?int $lastStatusCode = null;
    public static ?array $lastJsonData = null;
    public static ?string $lastRedirect = null;

    public static function json(array $data, int $status = 200): never
    {
        self::$lastStatusCode = $status;
        self::$lastJsonData = $data;

        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, private');
        }

        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (self::$exitOnSend) {
            exit;
        }
        throw new \Exception('EXIT_SIMULATED');
    }

    public static function redirect(string $path, int $status = 302): never
    {
        self::$lastStatusCode = $status;
        self::$lastRedirect = $path;

        if (!headers_sent()) {
            $target = (str_starts_with($path, 'http://') || str_starts_with($path, 'https://'))
                ? $path
                : Url::to($path);

            header('Location: ' . $target, true, $status);
        }

        if (self::$exitOnSend) {
            exit;
        }
        throw new \Exception('EXIT_SIMULATED');
    }

    public static function view(string $view, array $data = []): void
    {
        echo self::renderView($view, $data);
    }

    public static function renderView(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        $base = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $file = $base . '/app/Views/' . $view . '.php';
        if (!is_file($file)) {
            throw new RuntimeException("View [{$view}] tidak ditemukan.");
        }

        ob_start();
        require $file;
        return ob_get_clean() ?: '';
    }
}
