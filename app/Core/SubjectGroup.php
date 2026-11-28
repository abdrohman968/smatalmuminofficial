<?php

declare(strict_types=1);

namespace App\Core;

final class SubjectGroup
{
    public const DINAS = 'dinas';
    public const PESANTREN = 'pesantren';

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            self::DINAS => 'Dinas/Umum',
            self::PESANTREN => 'Pesantren',
        ];
    }

    public static function label(?string $group): string
    {
        return self::labels()[self::normalize($group)];
    }

    /** Nilai penyimpanan. Grup kosong atau tidak dikenal jatuh ke Dinas/Umum. */
    public static function normalize(?string $group): string
    {
        return self::parse($group) ?? self::DINAS;
    }

    /** Parsing ketat untuk input pengguna. Kosong jatuh ke Dinas/Umum; null berarti tidak dikenal. */
    public static function parse(?string $group): ?string
    {
        $value = strtolower(trim((string)$group));
        if ($value === '') {
            return self::DINAS;
        }

        $value = preg_replace('/[^a-z]/', '', $value) ?? '';
        if (in_array($value, ['pesantren', 'pondok', 'pondokpesantren'], true)) {
            return self::PESANTREN;
        }
        if (in_array($value, ['dinas', 'umum', 'dinasumum', 'umumdinas', 'kurikulumdinas'], true)) {
            return self::DINAS;
        }

        return null;
    }

    public static function isValid(?string $group): bool
    {
        return self::parse($group) !== null;
    }
}
