<?php

declare(strict_types=1);

/**
 * Snapshot opsi sesi sudah menyimpan teks, pasangan kanan, dan status benar
 * (option_text_snapshot, match_text_snapshot, is_correct_snapshot). FK ke
 * question_options tidak diperlukan dan menghalangi edit soal yang sudah
 * dipakai ujian: QuestionRepository::update() menghapus opsi lama lalu
 * memasukkan ulang, sehingga DELETE ditolak InnoDB.
 *
 * Migrasi ini hanya melepas constraint, kolom option_id dan index-nya tetap
 * dipertahankan untuk referensi historis.
 */

return static function (PDO $db): void {
    $stmt = $db->prepare(
        'SELECT CONSTRAINT_NAME FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND CONSTRAINT_NAME = ?
           AND CONSTRAINT_TYPE = ?'
    );
    $stmt->execute(['exam_session_options', 'fk_session_options_option', 'FOREIGN KEY']);

    if ($stmt->fetchColumn() !== false) {
        $db->exec('ALTER TABLE exam_session_options DROP FOREIGN KEY fk_session_options_option');
    }
};
