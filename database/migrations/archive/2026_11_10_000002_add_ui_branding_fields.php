<?php

declare(strict_types=1);

/**
 * Menambahkan kolom pendukung UI baru:
 * - subjects.major_id / subjects.class_id (relasi mapel ke jurusan & kelas)
 * - users.photo_path / users.bio (profil akun)
 * - exam_tokens.token_encrypted (tampilan token untuk pengawas, hash tetap dipakai verifikasi)
 * - exam_sessions.last_heartbeat_at (indikator online monitoring)
 */

return static function (PDO $db): void {
    $hasColumn = static function (PDO $db, string $table, string $column): bool {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (int)$stmt->fetchColumn() > 0;
    };

    $hasIndex = static function (PDO $db, string $table, string $index): bool {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $index]);
        return (int)$stmt->fetchColumn() > 0;
    };

    if (!$hasColumn($db, 'subjects', 'major_id')) {
        $db->exec('ALTER TABLE subjects ADD COLUMN major_id BIGINT UNSIGNED NULL AFTER name');
    }
    if (!$hasColumn($db, 'subjects', 'class_id')) {
        $db->exec('ALTER TABLE subjects ADD COLUMN class_id BIGINT UNSIGNED NULL AFTER major_id');
    }
    if (!$hasIndex($db, 'subjects', 'fk_subjects_major')) {
        $db->exec('ALTER TABLE subjects ADD CONSTRAINT fk_subjects_major FOREIGN KEY (major_id) REFERENCES majors(id) ON DELETE SET NULL');
    }
    if (!$hasIndex($db, 'subjects', 'fk_subjects_class')) {
        $db->exec('ALTER TABLE subjects ADD CONSTRAINT fk_subjects_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE SET NULL');
    }

    if (!$hasColumn($db, 'users', 'photo_path')) {
        $db->exec('ALTER TABLE users ADD COLUMN photo_path VARCHAR(255) NULL AFTER role');
    }
    if (!$hasColumn($db, 'users', 'bio')) {
        $db->exec('ALTER TABLE users ADD COLUMN bio VARCHAR(255) NULL AFTER photo_path');
    }

    if (!$hasColumn($db, 'exam_tokens', 'token_encrypted')) {
        $db->exec('ALTER TABLE exam_tokens ADD COLUMN token_encrypted VARCHAR(255) NULL AFTER token_hash');
    }

    if (!$hasColumn($db, 'exam_sessions', 'last_heartbeat_at')) {
        $db->exec('ALTER TABLE exam_sessions ADD COLUMN last_heartbeat_at DATETIME NULL AFTER updated_at');
    }
};
