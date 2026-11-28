<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Jenis konten pada tabel posts. Satu tabel, banyak wajah.
 */
final class ContentTypes
{
    public const NEWS = 'news';
    public const ANNOUNCEMENT = 'announcement';
    public const AGENDA = 'agenda';
    public const ACHIEVEMENT = 'achievement';
    public const GALLERY = 'gallery';

    /** @return array<int, string> */
    public static function all(): array
    {
        return [self::NEWS, self::ANNOUNCEMENT, self::AGENDA, self::ACHIEVEMENT, self::GALLERY];
    }

    public static function label(string $type): string
    {
        return match ($type) {
            self::NEWS => 'Berita',
            self::ANNOUNCEMENT => 'Pengumuman',
            self::AGENDA => 'Agenda',
            self::ACHIEVEMENT => 'Prestasi',
            self::GALLERY => 'Galeri',
            default => 'Konten',
        };
    }

    /** @return array<int, string> */
    public static function labels(): array
    {
        $out = [];
        foreach (self::all() as $type) {
            $out[$type] = self::label($type);
        }
        return $out;
    }

    public static function routePrefix(string $type): string
    {
        return match ($type) {
            self::NEWS => '/berita',
            self::ANNOUNCEMENT => '/pengumuman',
            self::AGENDA => '/agenda',
            self::ACHIEVEMENT => '/prestasi',
            self::GALLERY => '/galeri',
            default => '/informasi',
        };
    }

    public static function adminPath(string $type): string
    {
        return '/admin/konten/posts?type=' . self::normalize($type);
    }

    public static function normalize(?string $type): string
    {
        $type = trim((string)$type);
        return in_array($type, self::all(), true) ? $type : self::NEWS;
    }
}
