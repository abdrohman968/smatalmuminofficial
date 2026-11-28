<?php

declare(strict_types=1);

namespace App\Core;

final class RateLimiter
{
    /**
     * Rate limit berbasis file tidak dijalankan pada environment testing
     * (APP_ENV=testing) agar pengujian berulang tidak saling memblokir
     * karena counter tersimpan di storage/logs/rate_limits.
     */
    public static function enabled(): bool
    {
        return ($_ENV['APP_ENV'] ?? 'production') !== 'testing';
    }

    private static function cacheDir(): string
    {
        $dir = defined('BASE_PATH') ? BASE_PATH . '/storage/logs/rate_limits' : __DIR__ . '/../../storage/logs/rate_limits';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private static function keyFile(string $key): string
    {
        $hash = hash('sha256', $key);
        return self::cacheDir() . '/' . $hash . '.json';
    }

    public static function tooManyAttempts(string $key, int $maxAttempts): bool
    {
        $data = self::read($key);
        if ($data === null) {
            return false;
        }

        if (time() > $data['expires_at']) {
            self::clear($key);
            return false;
        }

        return $data['attempts'] >= $maxAttempts;
    }

    public static function hit(string $key, int $decaySeconds = 60): int
    {
        $file = self::keyFile($key);
        $data = self::read($key);
        $now = time();

        if ($data === null || $now > $data['expires_at']) {
            $data = [
                'attempts' => 1,
                'expires_at' => $now + $decaySeconds,
            ];
        } else {
            $data['attempts']++;
        }

        @file_put_contents($file, json_encode($data), LOCK_EX);
        return $data['attempts'];
    }

    public static function availableIn(string $key): int
    {
        $data = self::read($key);
        if ($data === null) {
            return 0;
        }
        return max(0, $data['expires_at'] - time());
    }

    public static function clear(string $key): void
    {
        $file = self::keyFile($key);
        if (is_file($file)) {
            @unlink($file);
        }
    }

    private static function read(string $key): ?array
    {
        $file = self::keyFile($key);
        if (!is_file($file)) {
            return null;
        }
        $content = @file_get_contents($file);
        if (!$content) {
            return null;
        }
        $data = json_decode($content, true);
        return is_array($data) ? $data : null;
    }
}

