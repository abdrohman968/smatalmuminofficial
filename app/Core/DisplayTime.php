<?php

declare(strict_types=1);

namespace App\Core;

use DateTimeImmutable;
use DateTimeZone;

final class DisplayTime
{
    private const STORED_ZONE = 'UTC';
    private const DISPLAY_ZONE = 'Asia/Jakarta';

    public static function jakarta(?string $storedAt, string $format = 'd M Y H:i'): string
    {
        if ($storedAt === null || trim($storedAt) === '') {
            return '-';
        }

        return (new DateTimeImmutable($storedAt, new DateTimeZone(self::STORED_ZONE)))
            ->setTimezone(new DateTimeZone(self::DISPLAY_ZONE))
            ->format($format);
    }

    public static function nowJakarta(string $format = 'd F Y, H:i'): string
    {
        return (new DateTimeImmutable('now', new DateTimeZone(self::DISPLAY_ZONE)))->format($format);
    }
}
