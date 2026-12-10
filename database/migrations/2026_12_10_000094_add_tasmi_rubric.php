<?php

declare(strict_types=1);

/**
 * Rubrik penilaian ujian Tasmi' (4 aspek, bobot tetap):
 * Kelancaran 30, Tajwid 30, Makhraj 25, Adab 15.
 *
 * Nilai akhir dihitung aplikasi dari rubrik bila keempat aspek diisi;
 * kolom tetap nullable agar data penilaian lama tidak berubah.
 *
 * @return callable(PDO): void
 */

return static function (PDO $db): void {
    $columns = [
        'rubric_fluency' => 'Kelancaran',
        'rubric_tajwid' => 'Tajwid',
        'rubric_makhraj' => 'Makhraj',
        'rubric_adab' => 'Adab',
    ];

    foreach ($columns as $column => $_label) {
        $exists = (int)$db->query(
            "SELECT COUNT(*) FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = 'tasmi_registrations'
               AND column_name = " . $db->quote($column)
        )->fetchColumn();

        if ($exists === 0) {
            $db->exec(
                "ALTER TABLE `tasmi_registrations`
                 ADD COLUMN `{$column}` decimal(5,2) NULL DEFAULT NULL
                 AFTER `attitude_score`"
            );
        }
    }
};
