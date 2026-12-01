<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Label mata pelajaran untuk dropdown: tampilkan "Kode - Nama" hanya bila
 * kode memberi informasi tambahan. Bila kode hanya versi kapital dari nama
 * (mis. BIOLOGI vs Biologi), cukup tampilkan nama agar tidak terbaca
 * dua kali.
 */
final class SubjectLabel
{
    public static function of(mixed $code, mixed $name): string
    {
        $name = trim((string)$name);
        $code = trim((string)$code);

        if ($code === '') {
            return $name;
        }

        if (self::normalize($code) === self::normalize($name)) {
            return $name;
        }

        return $code . ' - ' . $name;
    }

    private static function normalize(string $value): string
    {
        return strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $value));
    }
}
