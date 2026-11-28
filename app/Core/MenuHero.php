<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Foto pembuka (hero) untuk menu navigasi utama situs publik.
 *
 * Setiap menu menyimpan fotonya pada school_settings dengan kunci
 * menu_hero_{key}. Bila pengelola belum mengunggah foto, ilustrasi bawaan
 * dipakai agar hero tetap tampil rapi tanpa mengarang foto sekolah.
 */
final class MenuHero
{
    /** @var array<string, string> */
    public const MENUS = [
        'profil' => 'Profil',
        'informasi' => 'Informasi',
        'spmb' => 'SPMB',
        'cbt' => 'CBT',
        'kontak' => 'Kontak',
    ];

    /**
     * Tentukan foto hero untuk satu menu.
     *
     * @param string $overridePath Foto khusus halaman (mis. pages.hero_path)
     * @return array{path:string, alt:string, custom:bool}
     */
    public static function resolve(string $key, string $overridePath = '', string $overrideAlt = ''): array
    {
        $overridePath = trim($overridePath);
        if ($overridePath !== '') {
            return [
                'path' => $overridePath,
                'alt' => trim($overrideAlt),
                'custom' => true,
            ];
        }

        if (!isset(self::MENUS[$key])) {
            return ['path' => '', 'alt' => '', 'custom' => false];
        }

        $path = self::current($key);

        return [
            'path' => $path !== '' ? $path : self::fallback($key),
            'alt' => self::currentAlt($key),
            'custom' => $path !== '',
        ];
    }

    /** Foto unggahan menu; string kosong bila belum diatur. */
    public static function current(string $key): string
    {
        return trim((string)Settings::get('menu_hero_' . $key, ''));
    }

    /** Teks alternatif foto menu. */
    public static function currentAlt(string $key): string
    {
        return trim((string)Settings::get('menu_hero_' . $key . '_alt', ''));
    }

    /**
     * Atribut class tambahan untuk elemen hero.
     *
     * @param array{path?:string} $hero
     */
    public static function has(array $hero): bool
    {
        return trim((string)($hero['path'] ?? '')) !== '';
    }

    /**
     * Atribut style latar foto (CSS custom property --hero-image).
     *
     * @param array{path?:string} $hero
     */
    public static function style(array $hero): string
    {
        $path = trim((string)($hero['path'] ?? ''));
        if ($path === '') {
            return '';
        }

        $url = htmlspecialchars(SchoolProfile::mediaUrl($path), ENT_QUOTES, 'UTF-8');

        return ' style="--hero-image:url(' . $url . ')"';
    }

    private static function fallback(string $key): string
    {
        $candidate = '/assets/img/hero/hero-' . $key . '.svg';
        $base = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/public';

        return is_file($base . $candidate) ? $candidate : '/assets/img/hero/hero-informasi.svg';
    }
}
