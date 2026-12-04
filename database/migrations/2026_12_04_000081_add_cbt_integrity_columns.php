<?php

declare(strict_types=1);

/**
 * Kolom tambahan untuk integritas CBT. Semua perubahan aditif dan memakai
 * DEFAULT sehingga sesi/data yang sudah ada tetap utuh.
 *
 * - pending_essay_count: jumlah esai yang belum dikoreksi, dipakai halaman
 *   hasil agar nilai tidak tampil seolah final.
 * - device_token: hash token perangkat yang stabil. Sesi lama bernilai NULL
 *   dan tetap memakai device_hash (User-Agent) seperti sebelumnya.
 */

return static function (PDO $db): void {
    $addColumn = static function (PDO $db, string $table, string $column, string $definition): void {
        $check = $db->prepare(
            "SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND COLUMN_NAME = ?"
        );
        $check->execute([$table, $column]);
        if ((int)$check->fetchColumn() > 0) {
            return;
        }

        $sql = "ALTER TABLE `{$table}` ADD COLUMN `{$column}` {$definition}";
        try {
            $db->exec($sql . ', ALGORITHM=INSTANT');
        } catch (Throwable $instantError) {
            try {
                $db->exec($sql . ', ALGORITHM=INPLACE, LOCK=NONE');
            } catch (Throwable $inplaceError) {
                $db->exec($sql);
            }
        }
    };

    $addColumn(
        $db,
        'exam_sessions',
        'pending_essay_count',
        'smallint unsigned NOT NULL DEFAULT 0 AFTER `answered_count`'
    );

    $addColumn(
        $db,
        'exam_sessions',
        'device_token',
        'varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL AFTER `device_hash`'
    );
};
