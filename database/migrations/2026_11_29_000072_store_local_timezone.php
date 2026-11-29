<?php

declare(strict_types=1);

/**
 * Data lama disimpan sebagai jam UTC. Setelah sesi database memakai +07:00,
 * kolom DATETIME perlu digeser tujuh jam sekali agar menjadi jam Asia/Jakarta.
 * Kolom TIMESTAMP tidak disentuh karena MySQL menyimpannya dalam UTC dan
 * mengonversinya otomatis mengikuti time_zone sesi.
 *
 * Instalasi baru dari schema.sql sudah memakai WIB dan memiliki penanda,
 * sehingga migrasi ini tidak mengubah datanya.
 */

return static function (PDO $db): void {
    $marker = $db->prepare("SELECT setting_value FROM school_settings WHERE setting_key = 'stored_timezone'");
    $marker->execute();
    if ($marker->fetchColumn() === 'Asia/Jakarta') {
        return;
    }

    $columns = [
        'activity_logs' => ['created_at'],
        'answers' => ['saved_at', 'graded_at'],
        'attendance' => ['checked_in_at'],
        'cheat_events' => ['occurred_at'],
        'exam_sessions' => ['started_at', 'ends_at', 'submitted_at', 'created_at', 'updated_at', 'last_heartbeat_at'],
        'exam_tokens' => ['expires_at', 'created_at'],
        'exams' => ['opens_at', 'closes_at', 'created_at', 'updated_at'],
        'proctor_shots' => ['taken_at'],
        'questions' => ['created_at', 'updated_at'],
        'schema_migrations' => ['executed_at'],
        'school_settings' => ['updated_at'],
        'users' => ['last_login_at', 'created_at', 'updated_at'],
    ];

    foreach ($columns as $table => $fields) {
        foreach ($fields as $field) {
            $db->exec(
                "UPDATE `{$table}` SET `{$field}` = DATE_ADD(`{$field}`, INTERVAL 7 HOUR) WHERE `{$field}` IS NOT NULL"
            );
        }
    }

    $db->exec(
        "INSERT INTO school_settings (setting_key, setting_value) VALUES ('stored_timezone', 'Asia/Jakarta')
         ON DUPLICATE KEY UPDATE setting_value = 'Asia/Jakarta'"
    );
};
