<?php

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Logger
{
    private const SENSITIVE_KEYS = [
        'password',
        'password_hash',
        'password_recovery',
        'password_plain',
        'token',
        'token_hash',
        '_csrf',
        'csrf',
        'secret',
        'app_key',
        'authorization',
        'cookie',
        'key',
    ];

    /** Batas ukuran satu file log harian (5 MB) sebelum digeser ke berkas baru. */
    private const MAX_FILE_SIZE = 5 * 1024 * 1024;

    private static ?int $lastPurgeAt = null;

    public static function info(string $message, array $context = []): void
    {
        self::log('INFO', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::log('WARNING', $message, $context);
    }

    public static function error(string $message, array $context = []): void
    {
        self::log('ERROR', $message, $context);
    }

    public static function debug(string $message, array $context = []): void
    {
        self::log('DEBUG', $message, $context);
    }

    public static function log(string $level, string $message, array $context = []): void
    {
        $logDir = defined('BASE_PATH') ? BASE_PATH . '/storage/logs' : __DIR__ . '/../../storage/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0755, true);
        }

        // Rotasi harian: app-YYYY-MM-DD.log, sehingga app.log raksasa tidak
        // terbentuk lagi dan penghapusan berkas lama jadi sederhana.
        $logFile = $logDir . '/app-' . gmdate('Y-m-d') . '.log';

        // Satu hari bisa tetap besar pada lonjakan trafik: geser ke berkas
        // berlabel jam agar tetap terbaca editor.
        if (is_file($logFile) && (int)@filesize($logFile) > self::MAX_FILE_SIZE) {
            @rename($logFile, $logDir . '/app-' . gmdate('Y-m-d-His') . '.log');
        }

        $timestamp = gmdate('Y-m-d\TH:i:s\Z');
        $userId = Auth::id() ?? 0;
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        $safeContext = self::redact($context);

        $entry = sprintf(
            "[%s] [%s] [IP:%s] [User:%d] %s %s\n",
            $timestamp,
            strtoupper($level),
            $ip,
            $userId,
            $message,
            !empty($safeContext) ? json_encode($safeContext, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ''
        );

        @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);

        self::purgeOldLogs($logDir);
    }

    /**
     * Hapus log harian lebih tua dari LOG_KEEP_DAYS (.env, default 14).
     * Dibatasi maksimal sekali per jam proses agar tidak membaca direktori
     * pada setiap baris log.
     */
    private static function purgeOldLogs(string $logDir): void
    {
        $now = time();
        if (self::$lastPurgeAt !== null && ($now - self::$lastPurgeAt) < 3600) {
            return;
        }
        self::$lastPurgeAt = $now;

        $keepDays = max(1, (int)($_ENV['LOG_KEEP_DAYS'] ?? 14));
        $cutoff = $now - $keepDays * 86400;

        foreach (glob($logDir . '/app-*.log') ?: [] as $file) {
            $mtime = @filemtime($file);
            if ($mtime !== false && $mtime < $cutoff) {
                @unlink($file);
            }
        }
    }

    /**
     * Redaksi rekursif pada key atau field yang memuat kredensial, token, atau data sensitif.
     */
    public static function redact(array $data): array
    {
        $clean = [];
        foreach ($data as $key => $value) {
            $keyLower = is_string($key) ? strtolower($key) : '';
            if (is_array($value)) {
                $clean[$key] = self::redact($value);
            } elseif (in_array($keyLower, self::SENSITIVE_KEYS, true)) {
                $clean[$key] = '[REDACTED]';
            } elseif ($value instanceof Throwable) {
                $clean[$key] = [
                    'class' => get_class($value),
                    'message' => $value->getMessage(),
                    'code' => $value->getCode(),
                    'file' => $value->getFile(),
                    'line' => $value->getLine(),
                ];
            } else {
                $clean[$key] = $value;
            }
        }
        return $clean;
    }
}

