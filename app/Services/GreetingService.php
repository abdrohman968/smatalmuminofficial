<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Menyusun ucapan singkat saat pengguna berhasil masuk.
 *
 * Hasilnya dikirim ke `window.__toasts` lalu dirender sebagai toast oleh
 * `public/assets/js/app.js`.
 */
final class GreetingService
{
    /**
     * @param array<string, mixed> $user
     * @return array{variant:string,title:string}
     */
    public static function login(array $user): array
    {
        $name = self::firstName((string)($user['full_name'] ?? $user['name'] ?? ''));

        return [
            'variant' => 'success',
            'title' => 'Selamat datang' . ($name !== '' ? ', ' . $name : '') . '!',
        ];
    }

    private static function firstName(string $name): string
    {
        $name = trim($name);
        if ($name === '') {
            return '';
        }

        $parts = preg_split('/\s+/', $name) ?: [];

        return (string)($parts[0] ?? $name);
    }
}
