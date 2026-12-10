<?php

declare(strict_types=1);

/**
 * Status kehadiran peserta ujian Tasmi' pada tiap pendaftaran.
 *
 * - pending   : belum ditandai (default).
 * - present   : hadir.
 * - absent    : tidak hadir (membebaskan kuota hari).
 * - cancelled : batal (membebaskan kuota hari).
 *
 * Kuota per hari menghitung pendaftaran yang masih menempati kursi
 * (attendance bukan 'absent'/'cancelled').
 *
 * @return callable(PDO): void
 */

return static function (PDO $db): void {
    $exists = (int)$db->query(
        "SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE()
           AND table_name = 'tasmi_registrations'
           AND column_name = 'attendance'"
    )->fetchColumn();

    if ($exists === 0) {
        $db->exec(
            "ALTER TABLE `tasmi_registrations`
             ADD COLUMN `attendance` enum('pending','present','absent','cancelled')
             CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending'
             AFTER `status`"
        );
    }
};