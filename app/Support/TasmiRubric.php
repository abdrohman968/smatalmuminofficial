<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Rubrik penilaian ujian Tasmi' dengan bobot tetap.
 *
 * Nilai akhir = Σ (nilai aspek × bobot) / 100, dibulatkan 2 desimal.
 * Rubrik hanya dipakai bila keempat aspek diisi; bila tidak, nilai akhir
 * diisi manual seperti sebelumnya.
 */
final class TasmiRubric
{
    /** @var array<string, array{label:string, weight:int, short:string}> */
    public const ASPECTS = [
        'fluency' => ['label' => 'Kelancaran', 'weight' => 30, 'short' => 'Kelancaran'],
        'tajwid' => ['label' => 'Tajwid', 'weight' => 30, 'short' => 'Tajwid'],
        'makhraj' => ['label' => 'Makhraj', 'weight' => 25, 'short' => 'Makhraj'],
        'adab' => ['label' => 'Adab', 'weight' => 15, 'short' => 'Adab'],
    ];

    /**
     * Kolom database per aspek.
     *
     * @return array<string, string>
     */
    public static function columns(): array
    {
        return [
            'fluency' => 'rubric_fluency',
            'tajwid' => 'rubric_tajwid',
            'makhraj' => 'rubric_makhraj',
            'adab' => 'rubric_adab',
        ];
    }

    /**
     * @param array<string, float|null> $values kunci aspek => nilai
     */
    public static function complete(array $values): bool
    {
        foreach (array_keys(self::ASPECTS) as $key) {
            if (!isset($values[$key]) || $values[$key] === null) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param array<string, float|null> $values kunci aspek => nilai 0..100
     */
    public static function score(array $values): ?float
    {
        if (!self::complete($values)) {
            return null;
        }

        $total = 0.0;
        $weight = 0;
        foreach (self::ASPECTS as $key => $aspect) {
            $total += (float)$values[$key] * (int)$aspect['weight'];
            $weight += (int)$aspect['weight'];
        }

        return round($total / $weight, 2);
    }

    /**
     * Rincian ringkas untuk tampilan, mis. "K 85 · T 80 · M 78 · A 90".
     *
     * @param array<string, float|null> $values
     */
    public static function summary(array $values): string
    {
        $parts = [];
        foreach (self::ASPECTS as $key => $aspect) {
            if (!isset($values[$key]) || $values[$key] === null) {
                continue;
            }
            $parts[] = mb_substr((string)$aspect['short'], 0, 1) . ' ' . number_format((float)$values[$key], 0, ',', '.');
        }

        return implode(' · ', $parts);
    }
}
