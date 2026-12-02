<?php

declare(strict_types=1);

/**
 * Toleransi keterlambatan adalah tambahan waktu setelah Waktu Tutup yang
 * masih boleh dipakai siswa untuk memulai ujian. Nilainya per jadwal agar
 * sekolah dapat menyesuaikan (umumnya 15-30 menit) tanpa mengubah kode.
 *
 * Default 15 menit untuk jadwal yang sudah ada. Tanpa nilai 0, perilaku
 * kembali seperti semula: hanya bisa mulai sebelum Waktu Tutup.
 */

return static function (PDO $db): void {
    $check = $db->prepare(
        "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = 'exams'
           AND COLUMN_NAME = 'late_tolerance_minutes'"
    );
    $check->execute();
    if ((int)$check->fetchColumn() === 0) {
        $sql = "ALTER TABLE exams
                ADD COLUMN late_tolerance_minutes smallint unsigned NOT NULL DEFAULT 15
                AFTER duration_minutes";

        // Jangan mengunci tabel exams saat ujian berjalan. MySQL 8 mendukung
        // INSTANT; MariaDB/versi lain memakai INPLACE tanpa lock, lalu fallback
        // ke ALTER biasa bila algoritma tersebut tidak tersedia.
        try {
            $db->exec($sql . ', ALGORITHM=INSTANT');
        } catch (Throwable $instantError) {
            try {
                $db->exec($sql . ', ALGORITHM=INPLACE, LOCK=NONE');
            } catch (Throwable $inplaceError) {
                $db->exec($sql);
            }
        }
    }
};
