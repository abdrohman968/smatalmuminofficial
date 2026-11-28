<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Identitas sekolah untuk halaman publik.
 *
 * Sumber utama adalah tabel school_profile. Nilai yang belum diisi tidak
 * dikarang: pemanggil dapat memeriksa string kosong lalu menyembunyikan
 * bagian terkait. Nama sekolah tetap memakai fallback dari school_settings.
 */
final class SchoolProfile
{
    private static ?array $cache = null;

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        $defaults = [
            'id' => 1,
            'name' => Settings::get('school_name', "SMA Terpadu Al-Mu'min"),
            'short_name' => '',
            'npsn' => '',
            'accreditation' => '',
            'motto' => '',
            'address' => '',
            'village' => '',
            'district' => '',
            'city' => '',
            'province' => '',
            'postal_code' => '',
            'phone' => '',
            'whatsapp' => Settings::get('admin_whatsapp', ''),
            'email' => '',
            'website' => '',
            'maps_url' => '',
            'latitude' => '',
            'longitude' => '',
            'founded_year' => '',
            'principal_name' => '',
            'principal_photo_path' => '',
            'vision' => '',
            'mission' => '',
            'social_json' => null,
            'updated_at' => null,
        ];

        try {
            $row = Database::connection()
                ->query('SELECT * FROM school_profile WHERE id = 1 LIMIT 1')
                ->fetch();

            if (is_array($row)) {
                $merged = array_merge($defaults, $row);
                if (trim((string)$merged['name']) === '') {
                    $merged['name'] = Settings::get('school_name', $defaults['name']);
                }
                self::$cache = $merged;
                return self::$cache;
            }
        } catch (\Throwable) {
            // Tabel belum dimigrasikan atau database belum siap.
        }

        return self::$cache = $defaults;
    }

    public static function get(string $key, ?string $default = null): string
    {
        $value = self::all()[$key] ?? null;
        if ($value === null || $value === '') {
            return (string)($default ?? '');
        }

        return (string)$value;
    }

    public static function name(): string
    {
        return self::get('name', Settings::get('school_name', "SMA Terpadu Al-Mu'min"));
    }

    public static function shortName(): string
    {
        return self::get('short_name', self::name());
    }

    public static function logoPath(): string
    {
        return trim((string)Settings::get('logo_path', ''));
    }

    public static function faviconPath(): string
    {
        return trim((string)Settings::get('favicon_path', '')) ?: '/assets/favicon.svg';
    }

    /** @return array<string, string> */
    public static function social(): array
    {
        $raw = self::all()['social_json'] ?? null;
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (!is_array($raw)) {
            return [];
        }

        $out = [];
        foreach ($raw as $key => $value) {
            $value = trim((string)$value);
            if ($value !== '' && preg_match('#^https?://#i', $value)) {
                $out[(string)$key] = $value;
            }
        }

        return $out;
    }

    public static function addressLine(): string
    {
        $parts = array_filter([
            self::get('address'),
            self::get('village'),
            self::get('district'),
            self::get('city'),
            self::get('province'),
            self::get('postal_code'),
        ], static fn(string $value): bool => trim($value) !== '');

        return implode(', ', $parts);
    }

    public static function phone(): string
    {
        $phone = trim(self::get('phone'));
        if ($phone === '') {
            $phone = trim(self::get('whatsapp'));
        }

        return $phone;
    }

    public static function whatsappUrl(): string
    {
        $number = preg_replace('/\D+/', '', self::get('whatsapp')) ?? '';
        if ($number === '') {
            return '';
        }
        if (str_starts_with($number, '0')) {
            $number = '62' . substr($number, 1);
        }

        return 'https://wa.me/' . $number;
    }

    public static function mediaUrl(?string $path): string
    {
        $path = trim((string)$path);
        if ($path === '') {
            return '';
        }
        if (preg_match('#^(https?:)?//#i', $path)) {
            return $path;
        }
        if (str_starts_with($path, '/')) {
            return $path;
        }
        if (str_starts_with($path, 'uploads/')) {
            return '/' . $path;
        }

        return '/' . ltrim($path, '/');
    }

    /**
     * Status SPMB ringkas untuk utility bar, hero, dan banner.
     *
     * @return array<string, mixed>
     */
    public static function spmb(): array
    {
        $active = Settings::bool('ppdb_active');
        $start = trim((string)Settings::get('ppdb_start', ''));
        $end = trim((string)Settings::get('ppdb_end', ''));
        $today = date('Y-m-d');

        $open = $active;
        if ($open && $start !== '' && $today < $start) {
            $open = false;
        }
        if ($open && $end !== '' && $today > $end) {
            $open = false;
        }

        $year = trim((string)Settings::get('ppdb_year', ''));
        if ($year === '') {
            $year = trim((string)Settings::get('academic_year_active', ''));
        }

        if ($open && $end !== '') {
            $badge = 'SPMB dibuka sampai ' . self::formatDate($end, 'j F Y');
        } elseif ($open) {
            $badge = 'SPMB sedang dibuka';
        } elseif ($start !== '' && $today < $start) {
            $badge = 'SPMB dibuka ' . self::formatDate($start, 'j F Y');
        } elseif ($end !== '' && $today > $end) {
            $badge = 'SPMB periode ini telah ditutup';
        } else {
            $badge = 'Informasi SPMB';
        }

        $period = '';
        if ($start !== '' && $end !== '') {
            $period = self::formatDate($start, 'j F Y') . ' sampai ' . self::formatDate($end, 'j F Y');
        } elseif ($start !== '') {
            $period = 'Dibuka mulai ' . self::formatDate($start, 'j F Y');
        } elseif ($end !== '') {
            $period = 'Dibuka sampai ' . self::formatDate($end, 'j F Y');
        }

        return [
            'active' => $open,
            'enabled' => $active,
            'start' => $start,
            'end' => $end,
            'year' => $year,
            'period' => $period,
            'badge' => $badge,
            'primary_label' => $open ? 'Daftar SPMB' . ($year !== '' ? ' ' . $year : '') : 'Lihat Informasi SPMB',
            'primary_href' => $open ? '/spmb/daftar' : '/spmb',
            'secondary_label' => $open ? 'Cek Status Pendaftaran' : 'Lihat Pengumuman',
            'secondary_href' => $open ? '/spmb/status' : '/pengumuman',
        ];
    }

    public static function formatDate(?string $date, string $format = 'j F Y'): string
    {
        $date = trim((string)$date);
        if ($date === '') {
            return '';
        }

        $timestamp = strtotime($date);
        if ($timestamp === false) {
            return $date;
        }

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];
        $days = [
            'Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa',
            'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat',
            'Saturday' => 'Sabtu',
        ];

        $out = date($format, $timestamp);
        $out = str_replace(
            ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
            array_values($months),
            $out
        );
        foreach ($days as $en => $id) {
            $out = str_replace($en, $id, $out);
        }

        return $out;
    }

    public static function reset(): void
    {
        self::$cache = null;
        Settings::reset();
    }
}
