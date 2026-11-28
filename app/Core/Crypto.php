<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Enkripsi simetris kecil untuk data yang perlu ditampilkan kembali ke pengawas
 * (misalnya kode token ujian). Token tetap diverifikasi melalui hash SHA-256.
 */
final class Crypto
{
    private static function key(): string
    {
        $raw = $_ENV['APP_KEY'] ?? '';
        if ($raw === '') {
            $debug = filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOL);
            $env = (string)($_ENV['APP_ENV'] ?? 'production');
            $isDev = $debug || in_array($env, ['local', 'development', 'dev', 'testing'], true);

            if (!$isDev) {
                // Jangan pernah fallback ke kunci hardcoded di produksi:
                // data terenkripsi jadi dapat didekripsi siapa pun yang membaca
                // source code. Gagal keras agar salah konfigurasi terdeteksi.
                throw new \RuntimeException(
                    'APP_KEY belum diisi. Isi APP_KEY (64 karakter hex) di .env: '
                    . 'php -r "echo bin2hex(random_bytes(32));"'
                );
            }

            $raw = 'ujiantadz-local-fallback-key';
        }

        if (preg_match('/^[0-9a-fA-F]{64}$/', $raw)) {
            return hex2bin($raw);
        }

        return hash('sha256', $raw, true);
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            return '';
        }

        return base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(?string $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return null;
        }

        $raw = base64_decode($payload, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }

        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);

        return $plain === false ? null : $plain;
    }
}
