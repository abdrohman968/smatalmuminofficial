<?php

declare(strict_types=1);

namespace App\Core;

final class Csrf
{
    public static function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE && !headers_sent()) {
            @session_start();
        }
        if (empty($_SESSION['_csrf']) || !is_string($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public static function verify(?string $token): void
    {
        $known = $_SESSION['_csrf'] ?? '';
        if (!is_string($token) || $known === '' || !hash_equals($known, $token)) {
            Logger::warning('CSRF verification failed', [
                'has_token' => !empty($token),
                'session_active' => session_status() === PHP_SESSION_ACTIVE,
            ]);
            throw new HttpException(419, 'Sesi formulir tidak valid atau telah kedaluwarsa. Muat ulang halaman.');
        }
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(self::token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public static function reset(): string
    {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        return $_SESSION['_csrf'];
    }
}
