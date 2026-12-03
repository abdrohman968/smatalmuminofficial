<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

/**
 * Menampilkan nilai waktu yang sudah disimpan sebagai jam Asia/Jakarta.
 * Helper ini tidak mengubah zona; nilai database dibaca apa adanya.
 */
final class LocalTime
{
    public const ZONE = 'Asia/Jakarta';

    public static function format(?string $storedAt, string $format = 'd M Y H:i'): string
    {
        if ($storedAt === null || trim($storedAt) === '') {
            return '-';
        }

        return (new DateTimeImmutable($storedAt, new DateTimeZone(self::ZONE)))->format($format);
    }

    public static function now(string $format = 'd F Y, H:i'): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::ZONE)))->format($format);
    }

    public static function formatDate(?string $storedAt, string $format = 'd M Y'): string
    {
        return self::format($storedAt, $format);
    }
}
