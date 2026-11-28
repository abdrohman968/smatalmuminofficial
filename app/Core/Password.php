<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Generator password sementara untuk akun yang dibuat admin.
 *
 * Alfabet sengaja membuang karakter mirip (0/O, 1/I/l) agar password bisa
 * dibacakan/diketik ulang tanpa salah. Minimal berisi huruf besar, huruf
 * kecil, dan angka.
 */
final class Password
{
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';

    public static function temporary(int $length = 10): string
    {
        $length = max(8, min(64, $length));
        $max = strlen(self::ALPHABET) - 1;

        do {
            $value = '';
            for ($i = 0; $i < $length; $i++) {
                $value .= self::ALPHABET[random_int(0, $max)];
            }
        } while (
            preg_match('/[a-z]/', $value) !== 1
            || preg_match('/[A-Z]/', $value) !== 1
            || preg_match('/\d/', $value) !== 1
        );

        return $value;
    }
}
