<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Label jenjang kelas dalam angka romawi (10 → X, 12 → XII).
 * Dipakai menu soal dan alokasi ujian agar kelas sejajar tampil sebagai
 * satu nama jenjang (mis. "XII"), bukan daftar rombel.
 */
final class GradeLabel
{
    public static function roman(int $grade): string
    {
        if ($grade <= 0) {
            return '';
        }

        $map = [
            1000 => 'M', 900 => 'CM', 500 => 'D', 400 => 'CD',
            100 => 'C', 90 => 'XC', 50 => 'L', 40 => 'XL',
            10 => 'X', 9 => 'IX', 5 => 'V', 4 => 'IV', 1 => 'I',
        ];

        $label = '';
        foreach ($map as $value => $symbol) {
            while ($grade >= $value) {
                $label .= $symbol;
                $grade -= $value;
            }
        }

        return $label;
    }
}
