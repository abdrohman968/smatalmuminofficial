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

        if ($code === '' || $name === '') {
            return $name !== '' ? $name : $code;
        }

        if (!self::differs($code, $name)) {
            return $name;
        }

        return $code . ' - ' . $name;
    }

    public static function differs(mixed $code, mixed $name): bool
    {
        $code = trim((string)$code);
        $name = trim((string)$name);

        return $code !== '' && $name !== '' && self::normalize($code) !== self::normalize($name);
    }


    public static function unique(array $values, array $alreadyShown = []): array
    {
        $seen = [];
        foreach ($alreadyShown as $shown) {
            $key = self::normalize((string)$shown);
            if ($key !== '') {
                $seen[$key] = true;
            }
        }

        $result = [];
        foreach ($values as $value) {
            $value = trim((string)$value);
            $key = self::normalize($value);
            if ($value === '' || isset($seen[$key])) {
                continue;
            }
            $result[] = $value;
            $seen[$key] = true;
        }

        return $result;
    }

    private static function normalize(string $value): string
    {
        return strtoupper((string)preg_replace('/[^A-Za-z0-9]/', '', $value));
    }
}
