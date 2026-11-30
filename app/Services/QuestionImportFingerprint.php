<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Sidik jari khusus untuk deduplikasi import soal.
 *
 * Kelas ini sengaja terpisah dari QuestionFingerprint yang dipakai pemilihan
 * soal ujian. Perbandingan di sini harus mampu menyamakan teks polos (Excel)
 * dengan HTML tersanitasi (Word/bank soal) tanpa mengubah perilaku fingerprint
 * ujian yang sudah berjalan.
 */
final class QuestionImportFingerprint
{
    /**
     * Sidik jari isi soal tanpa gambar, dipakai untuk mencari kandidat.
     *
     * @param array<string, mixed> $row
     */
    public static function base(array $row, ?string $academicScope = null): string
    {
        $options = [];
        foreach ((array)($row['options'] ?? []) as $option) {
            if (!is_array($option)) {
                continue;
            }
            $options[] = [
                'text' => self::text($option['option_text'] ?? ''),
                'match' => self::text($option['match_text'] ?? ''),
                'correct' => !empty($option['is_correct']) ? 1 : 0,
            ];
        }

        // Urutan opsi tidak menentukan identitas soal. Bandingkan sebagai
        // kumpulan agar opsi yang sama dengan urutan berbeda tetap terdeteksi
        // duplikat, sementara kunci yang berbeda tetap dianggap soal lain.
        usort($options, static function (array $left, array $right): int {
            return strcmp(
                json_encode($left, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '',
                json_encode($right, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: ''
            );
        });

        $scope = $academicScope ?? (isset($row['academic_scope']) && is_string($row['academic_scope'])
            ? $row['academic_scope']
            : self::fallbackScope($row));

        return hash('sha256', (string)json_encode([
            'subject' => (int)($row['subject_id'] ?? 0),
            'scope' => $scope,
            'type' => (string)($row['question_type'] ?? ''),
            'text' => self::text($row['question_text'] ?? ''),
            'options' => $options,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public static function scopeKey(?int $gradeLevel, ?string $academicYear, ?int $classId = null): string
    {
        if ($classId === null || $classId <= 0) {
            return 'umum';
        }
        $year = trim((string)$academicYear);
        if ($gradeLevel !== null && $gradeLevel > 0 && $year !== '') {
            return 'grade:' . $gradeLevel . ':' . $year;
        }

        return 'class:' . $classId;
    }

    /**
     * @param array<string, mixed> $row
     */
    private static function fallbackScope(array $row): string
    {
        $classId = self::classId($row);

        return $classId === null ? 'umum' : 'class:' . $classId;
    }

    /**
     * Teks kanonik dari teks polos maupun HTML.
     *
     * Normalisasi hanya menyatukan spasi dan bentuk Unicode (NFC); huruf Arab,
     * harakat, tanda baca, dan padanan teks rumus (data-plain) dipertahankan.
     */
    public static function text(mixed $value): string
    {
        $value = trim((string)$value);
        if ($value === '') {
            return '';
        }

        $html = HtmlSanitizer::toHtml($value);
        $plain = HtmlSanitizer::toPlainText($html);

        $plain = str_replace("\u{00A0}", ' ', $plain);

        if (class_exists(\Normalizer::class)) {
            $normalized = \Normalizer::normalize($plain, \Normalizer::FORM_C);
            if ($normalized !== false) {
                $plain = $normalized;
            }
        }

        $plain = preg_replace('/\s+/u', ' ', $plain) ?? $plain;

        return trim($plain);
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function classId(array $row): ?int
    {
        $classId = (int)($row['class_id'] ?? 0);

        return $classId > 0 ? $classId : null;
    }

    /**
     * Token gambar untuk baris hasil preview/commit.
     *
     * - none    : baris tidak bergambar.
     * - sha256  : gambar dapat dibandingkan.
     * - unknown : gambar ada tetapi tidak dapat dibaca, jangan klaim duplikat.
     *
     * @param array<string, mixed> $row
     */
    public static function importImageToken(array $row): string
    {
        $path = trim((string)($row['image_temp'] ?? ''));
        if ($path === '') {
            return 'none';
        }

        return self::imageTokenFromFile($path);
    }

    /**
     * Token gambar untuk soal yang sudah tersimpan di bank soal.
     */
    public static function existingImageToken(?string $imagePath, string $storageDir): string
    {
        $imagePath = trim((string)$imagePath);
        if ($imagePath === '') {
            return 'none';
        }

        $file = rtrim($storageDir, '/\\') . DIRECTORY_SEPARATOR . basename($imagePath);

        return self::imageTokenFromFile($file);
    }

    public static function imageTokenFromFile(string $path): string
    {
        if ($path === '' || !is_file($path) || !is_readable($path)) {
            return 'unknown';
        }

        $hash = @hash_file('sha256', $path);
        if (!is_string($hash) || $hash === '') {
            return 'unknown';
        }

        return 'sha256:' . $hash;
    }
}
