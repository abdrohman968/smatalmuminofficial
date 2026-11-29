<?php

declare(strict_types=1);

namespace App\Support;

final class QuestionTypes
{
    public const SINGLE_CHOICE = 'single_choice';
    public const MULTIPLE_CHOICE = 'multiple_choice';
    public const TRUE_FALSE = 'true_false';
    public const MATCHING = 'matching';
    public const SHORT_ANSWER = 'short_answer';
    public const ESSAY = 'essay';

    public const ALL = [
        self::SINGLE_CHOICE,
        self::MULTIPLE_CHOICE,
        self::TRUE_FALSE,
        self::MATCHING,
        self::SHORT_ANSWER,
        self::ESSAY,
    ];

    /** Urutan tampil di tabel bank soal: PG, Benar/Salah, lalu esai. */
    public const SORT_ORDER = [
        self::SINGLE_CHOICE => 1,
        self::MULTIPLE_CHOICE => 1,
        self::TRUE_FALSE => 2,
        self::MATCHING => 3,
        self::SHORT_ANSWER => 4,
        self::ESSAY => 5,
    ];

    public const LABELS = [
        self::SINGLE_CHOICE => 'Pilihan Ganda',
        self::MULTIPLE_CHOICE => 'Pilihan Ganda Kompleks',
        self::TRUE_FALSE => 'Benar / Salah',
        self::MATCHING => 'Menjodohkan',
        self::SHORT_ANSWER => 'Isian Singkat',
        self::ESSAY => 'Esai / Uraian',
    ];

    public const SHORT_LABELS = [
        self::SINGLE_CHOICE => 'Pilgan',
        self::MULTIPLE_CHOICE => 'Kompleks',
        self::TRUE_FALSE => 'Benar/Salah',
        self::MATCHING => 'Jodoh',
        self::SHORT_ANSWER => 'Isian',
        self::ESSAY => 'Esai',
    ];

    public const BADGES = [
        self::SINGLE_CHOICE => 'badge-info',
        self::MULTIPLE_CHOICE => 'badge-info',
        self::TRUE_FALSE => 'badge-neutral',
        self::MATCHING => 'tag-purple',
        self::SHORT_ANSWER => 'badge-warning',
        self::ESSAY => 'tag-purple',
    ];

    public static function label(?string $type): string
    {
        return self::LABELS[(string)$type] ?? 'Tipe Soal';
    }

    public static function shortLabel(?string $type): string
    {
        return self::SHORT_LABELS[(string)$type] ?? 'Soal';
    }

    public static function badge(?string $type): string
    {
        return self::BADGES[(string)$type] ?? 'badge-neutral';
    }

    public static function isMultipleSelect(?string $type): bool
    {
        return $type === self::MULTIPLE_CHOICE;
    }

    public static function isManual(?string $type): bool
    {
        return $type === self::ESSAY;
    }

    public static function usesOptions(?string $type): bool
    {
        return in_array($type, [
            self::SINGLE_CHOICE,
            self::MULTIPLE_CHOICE,
            self::TRUE_FALSE,
            self::MATCHING,
        ], true);
    }

    /**
     * Normalisasi alias tipe soal dari form/import agar toleran terhadap
     * penulisan guru (mis. "kompleks", "benar_salah", "uraian").
     */
    public static function normalize(?string $raw): ?string
    {
        $value = strtolower(trim((string)$raw));
        $value = str_replace(['-', ' '], '_', $value);
        $flat = preg_replace('/[^a-z0-9]/', '', $value) ?? $value;

        $aliases = [
            'single_choice' => self::SINGLE_CHOICE,
            'single' => self::SINGLE_CHOICE,
            'pg' => self::SINGLE_CHOICE,
            'pilihan_ganda' => self::SINGLE_CHOICE,
            'pilihanganda' => self::SINGLE_CHOICE,
            'pilganda' => self::SINGLE_CHOICE,
            'pg_ganda' => self::SINGLE_CHOICE,
            'multiple_choice' => self::MULTIPLE_CHOICE,
            'multiple' => self::MULTIPLE_CHOICE,
            'multi' => self::MULTIPLE_CHOICE,
            'kompleks' => self::MULTIPLE_CHOICE,
            'pilihan_ganda_kompleks' => self::MULTIPLE_CHOICE,
            'pilihan_kompleks' => self::MULTIPLE_CHOICE,
            'pg_kompleks' => self::MULTIPLE_CHOICE,
            'pgkompleks' => self::MULTIPLE_CHOICE,
            'pilgandakompleks' => self::MULTIPLE_CHOICE,
            'true_false' => self::TRUE_FALSE,
            'truefalse' => self::TRUE_FALSE,
            'benar_salah' => self::TRUE_FALSE,
            'benarsalah' => self::TRUE_FALSE,
            'bs' => self::TRUE_FALSE,
            'tf' => self::TRUE_FALSE,
            'b_s' => self::TRUE_FALSE,
            'matching' => self::MATCHING,
            'match' => self::MATCHING,
            'menjodohkan' => self::MATCHING,
            'jodoh' => self::MATCHING,
            'jodohkan' => self::MATCHING,
            'pasangkan' => self::MATCHING,
            'short_answer' => self::SHORT_ANSWER,
            'short' => self::SHORT_ANSWER,
            'isian_singkat' => self::SHORT_ANSWER,
            'isian' => self::SHORT_ANSWER,
            'isiansingkat' => self::SHORT_ANSWER,
            'isianpendek' => self::SHORT_ANSWER,
            'essay' => self::ESSAY,
            'esai' => self::ESSAY,
            'uraian' => self::ESSAY,
            'essay_uraian' => self::ESSAY,
            'uraian_essay' => self::ESSAY,
            'essayuraian' => self::ESSAY,
        ];

        return $aliases[$value] ?? $aliases[$flat] ?? null;
    }

    /**
     * Kenali penanda tipe soal yang ditulis guru di naskah, misalnya
     * "[PG]", "(Esai)", "Tipe: Isian Singkat", atau "// Benar/Salah".
     */
    public static function fromMarker(?string $text): ?string
    {
        $raw = trim((string)$text);
        if ($raw === '') {
            return null;
        }

        $patterns = [
            '/^\s*[\[(]\s*([^\])]+)\s*[\])]\s*(?:soal|pertanyaan)?\s*[:.)-]?\s*(.*)$/iu',
            '/^\s*(?:tipe|jenis|type)\s*soal\s*[:：=-]\s*(.+)$/iu',
            '/^\s*(?:tipe|jenis|type)\s*[:：=-]\s*(.+)$/iu',
            '/^\s*\/\/\s*(.+)$/u',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $raw, $matches) === 1) {
                $type = self::normalize(trim($matches[1]));
                if ($type !== null) {
                    return $type;
                }
            }
        }

        return null;
    }

    /** Hapus penanda tipe dari awal teks/HTML tanpa mengubah isi soal. */
    public static function stripMarker(?string $text): string
    {
        $text = (string)$text;
        if (self::fromMarker(strip_tags($text)) === null) {
            return trim($text);
        }
        $cleaned = preg_replace(
            '/^(\s*<(?:p|div|span|strong|em)[^>]*>\s*)?(?:[\[(]\s*[^\])]+\s*[\])]|(?:tipe|jenis|type)(?:\s*soal)?\s*[:：=-]\s*[^\s]+|\/\/[^\s]+)\s*/iu',
            '$1',
            $text
        ) ?? $text;
        return trim($cleaned);
    }
}
