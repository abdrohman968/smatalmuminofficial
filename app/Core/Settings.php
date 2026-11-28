<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Akses terpusat untuk identitas sekolah, branding, dan status sistem.
 * Nilai disimpan pada tabel school_settings dan di-cache per request.
 */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = [
            'school_name' => 'SMA Terpadu Al-Mu\'min',
            'app_name' => 'smatalmuminofficial',
            'theme_color' => '#2D5C44',
            'logo_path' => '',
            'favicon_path' => '',
            'maintenance_mode' => '0',
            'academic_year_active' => date('Y') . '/' . ((int)date('Y') + 1),
            'admin_name' => 'Administrator Sekolah',
            'admin_whatsapp' => '',
        ];

        try {
            $rows = Database::connection()
                ->query('SELECT setting_key, setting_value FROM school_settings')
                ->fetchAll();
            $stored = [];
            foreach ($rows as $row) {
                $stored[(string)$row['setting_key']] = $row['setting_value'];
            }
            self::$cache = array_merge($defaults, $stored);
        } catch (\Throwable) {
            self::$cache = $defaults;
        }

        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $value = self::all()[$key] ?? null;
        return ($value === null || $value === '') ? $default : (string)$value;
    }

    public static function bool(string $key): bool
    {
        return filter_var(self::get($key, '0'), FILTER_VALIDATE_BOOL);
    }

    public static function set(string $key, ?string $value): void
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO school_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        $stmt->execute([$key, $value]);
        self::$cache = null;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            self::set((string)$key, $value === null ? null : (string)$value);
        }
    }

    public static function reset(): void
    {
        self::$cache = null;
    }

    /**
     * Menghasilkan turunan warna brand (terang/gelap) dari satu warna utama.
     *
     * @return array{900:string,800:string,700:string,500:string,100:string,50:string}
     */
    public static function palette(?string $primary = null): array
    {
        $primary = $primary ?: self::get('theme_color', '#2D5C44');
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primary)) {
            $primary = '#2D5C44';
        }

        return [
            '900' => $primary,
            '800' => self::mix($primary, '#000000', 0.18),
            '700' => self::mix($primary, '#000000', 0.06),
            '500' => '#10B981',
            '100' => self::mix($primary, '#FFFFFF', 0.88),
            '50' => self::mix($primary, '#FFFFFF', 0.95),
            // Shade paling gelap untuk layout publik (forest-950).
            '950' => self::mix($primary, '#000000', 0.35),
        ];
    }

    private static function mix(string $hex, string $target, float $ratio): string
    {
        $hex = ltrim($hex, '#');
        $target = ltrim($target, '#');
        $out = '#';
        for ($i = 0; $i < 3; $i++) {
            $a = hexdec(substr($hex, $i * 2, 2));
            $b = hexdec(substr($target, $i * 2, 2));
            $value = (int)round($a + ($b - $a) * max(0.0, min(1.0, $ratio)));
            $out .= str_pad(dechex($value), 2, '0', STR_PAD_LEFT);
        }
        return strtoupper($out);
    }
}
