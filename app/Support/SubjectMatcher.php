<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Pencocokan mapel untuk import: kode, nama, dan alias yang biasa dipakai guru.
 * Mengembalikan skor dan posisi agar pilihan yang lebih spesifik/lebih awal
 * menang ketika sebuah naskah menyebut lebih dari satu mapel.
 */
final class SubjectMatcher
{
    /** @var array<string, array<int, string>> */
    private const ALIASES = [
        'pjok' => ['penjaskes', 'penjas', 'pendidikan jasmani olahraga dan kesehatan', 'pendidikan jasmani', 'olahraga', 'jasmani'],
        'pendidikanagamaislam' => ['pai', 'agama', 'islam'],
        'pai' => ['pendidikan agama islam'],
        'bahasaindonesia' => ['bindo', 'indonesia'],
        'bahasainggris' => ['bing', 'inggris'],
        'bahasasunda' => ['sunda'],
        'bahasaarab' => ['arab'],
        'matematika' => ['mat', 'math', 'matw', 'mat10'],
        'matematikawajib' => ['matw', 'matematika wajib'],
        'matw' => ['matematika wajib', 'matematika'],
        'mat10' => ['matematika x', 'matematika'],
        'ipa' => ['sains'],
        'pendidikanpancasila' => ['ppkn', 'pancasila'],
        'seniprakarya' => ['seni', 'prakarya'],
        'sejarahperadabanislam' => ['spi'],
        'informatika' => ['informatika', 'komputer'],
    ];

    public static function normalize(?string $text): string
    {
        $text = mb_strtolower(trim((string)$text), 'UTF-8');
        return preg_replace('/[^\p{L}\p{N}]+/u', '', $text) ?? $text;
    }

    /**
     * @return array<int, string>
     */
    public static function tokens(?string $text): array
    {
        $text = mb_strtolower((string)$text, 'UTF-8');
        $parts = preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_values(array_unique($parts));
    }

    /**
     * @param array<int, array<string, mixed>> $subjects
     * @return array{subject:array<string, mixed>, score:int, position:int, needle:string, kind:string}|null
     */
    public static function match(?string $text, array $subjects): ?array
    {
        $normalized = self::normalize($text);
        if ($normalized === '') {
            return null;
        }
        $tokens = self::tokens($text);
        $best = null;

        foreach ($subjects as $subject) {
            $code = (string)($subject['code'] ?? '');
            $name = (string)($subject['name'] ?? '');
            $candidates = [
                ['value' => self::normalize($code), 'score' => 4, 'kind' => 'code'],
                ['value' => self::normalize($name), 'score' => 4, 'kind' => 'name'],
            ];
            foreach (self::aliases($code) as $alias) {
                $candidates[] = ['value' => $alias, 'score' => 3, 'kind' => 'alias'];
            }

            foreach ($candidates as $candidate) {
                $needle = (string)$candidate['value'];
                if ($needle === '') {
                    continue;
                }

                $position = self::findNeedle($normalized, $tokens, $needle);
                if ($position === null) {
                    continue;
                }
                $score = (int)$candidate['score'];
                if ($candidate['score'] === 3) {
                    $score = 2;
                }
                $better = $best === null
                    || $score > $best['score']
                    || ($score === $best['score'] && $position < $best['position'])
                    || ($score === $best['score'] && $position === $best['position'] && mb_strlen($needle) > mb_strlen($best['needle']));
                if (!$better) {
                    continue;
                }
                $best = [
                    'subject' => $subject,
                    'score' => $score,
                    'position' => $position,
                    'needle' => $needle,
                    'kind' => (string)$candidate['kind'],
                ];
            }
        }

        return $best;
    }

    /**
     * @return array<int, string>
     */
    private static function aliases(string $code): array
    {
        $key = self::normalize($code);
        $aliases = array_merge([$code], self::ALIASES[$key] ?? []);
        $normalized = [];
        foreach ($aliases as $alias) {
            $value = self::normalize($alias);
            if ($value !== '') {
                $normalized[] = $value;
            }
        }
        return array_values(array_unique($normalized));
    }

    /**
     * @param array<int, string> $tokens
     */
    private static function findNeedle(string $normalized, array $tokens, string $needle): ?int
    {
        if (in_array($needle, $tokens, true)) {
            $position = array_search($needle, $tokens, true);
            return is_int($position) ? $position : null;
        }

        $needleTokens = self::tokens($needle);
        if (count($needleTokens) < 2) {
            return null;
        }
        $count = count($tokens) - count($needleTokens) + 1;
        for ($i = 0; $i < $count; $i++) {
            $slice = array_slice($tokens, $i, count($needleTokens));
            if ($slice === $needleTokens) {
                return $i;
            }
        }

        return null;
    }
}
