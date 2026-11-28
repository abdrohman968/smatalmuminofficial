<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Helper base-path aplikasi.
 *
 * Aplikasi dapat diakses lewat virtual host (domain root) maupun lewat
 * subdirektori Laragon (mis. http://localhost/ujiantadz.v2). Kelas ini
 * menghitung prefix URL publik agar tautan/redirect tetap benar pada
 * kedua mode akses.
 */
final class Url
{
    private static ?string $base = null;

    public static function base(): string
    {
        if (self::$base !== null) {
            return self::$base;
        }

        $scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
        $dir = rtrim(dirname($scriptName), '/');
        $parent = rtrim(dirname($dir), '/');
        $uri = (string)($_SERVER['REQUEST_URI'] ?? '');

        // Prioritaskan direktori publik (tempat index.php berada) agar tautan
        // yang dibuat saat aplikasi diakses lewat /public tetap menyertakan
        // segmen tersebut. Fallback ke direktori induk hanya ketika aplikasi
        // diakses lewat rewrite di folder proyek (mis. /ujiantadz.v2).
        $base = '';
        if ($dir !== '' && $dir !== '/' && str_starts_with($uri, $dir)) {
            $base = $dir;
        } elseif ($parent !== '' && $parent !== '/' && str_starts_with($uri, $parent)) {
            $base = $parent;
        }

        return self::$base = $base;
    }

    public static function to(string $path): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return self::base() . '/' . ltrim($path, '/');
    }

    /**
     * Skema URL yang benar di balik reverse proxy/HTTPS terminator.
     *
     * $_SERVER['HTTPS'] sering kosong saat TLS diakhiri Cloudflare/Nginx.
     * Urutan: HTTPS lokal → X-Forwarded-Proto (hanya dari TRUSTED_PROXIES)
     * → skema APP_URL → http. Dipakai untuk canonical, sitemap, dan JSON-LD
     * agar tidak menghasilkan tautan http:// pada situs https.
     */
    public static function scheme(): string
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return 'https';
        }

        $remote = (string)($_SERVER['REMOTE_ADDR'] ?? '');
        $trusted = array_values(array_filter(array_map('trim', explode(',', (string)($_ENV['TRUSTED_PROXIES'] ?? '')))));
        if ($remote !== '' && in_array($remote, $trusted, true)) {
            $proto = strtolower(trim(explode(',', (string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''))[0]));
            if ($proto === 'https' || $proto === 'http') {
                return $proto;
            }
        }

        $appUrl = (string)($_ENV['APP_URL'] ?? '');
        if ($appUrl !== '') {
            $scheme = parse_url($appUrl, PHP_URL_SCHEME);
            if ($scheme === 'https' || $scheme === 'http') {
                return $scheme;
            }
        }

        return 'http';
    }
}