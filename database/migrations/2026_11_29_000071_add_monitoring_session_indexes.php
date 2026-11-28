<?php

declare(strict_types=1);

/**
 * Monitoring mengambil sesi terakhir per siswa dan per pasangan ujian-siswa.
 * Tanpa indeks komposit, grouped derived table menyebabkan full scan pada
 * tabel exam_sessions yang terus bertambah selama masa ujian.
 */

return static function (PDO $db): void {
    $check = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND INDEX_NAME = ?'
    );

    $indexes = [
        'idx_sessions_student_id' => 'ALTER TABLE exam_sessions ADD INDEX idx_sessions_student_id (student_id, id)',
        'idx_sessions_exam_student_id' => 'ALTER TABLE exam_sessions ADD INDEX idx_sessions_exam_student_id (exam_id, student_id, id)',
    ];

    foreach ($indexes as $name => $sql) {
        $check->execute(['exam_sessions', $name]);
        if ((int)$check->fetchColumn() === 0) {
            $db->exec($sql);
        }
    }
};
