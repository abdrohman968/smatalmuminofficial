<?php

declare(strict_types=1);

return static function (PDO $db): void {
    $check = $db->prepare(
        'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
         WHERE TABLE_SCHEMA = DATABASE()
           AND TABLE_NAME = ?
           AND INDEX_NAME = ?'
    );

    $indexes = [
        'activity_logs' => [
            'idx_activity_created' => 'ALTER TABLE activity_logs ADD INDEX idx_activity_created (created_at, id)',
        ],
        'exam_sessions' => [
            'idx_sessions_started' => 'ALTER TABLE exam_sessions ADD INDEX idx_sessions_started (started_at)',
            'idx_sessions_status_ends' => 'ALTER TABLE exam_sessions ADD INDEX idx_sessions_status_ends (status, ends_at)',
            'idx_sessions_exam_status_ends' => 'ALTER TABLE exam_sessions ADD INDEX idx_sessions_exam_status_ends (exam_id, status, ends_at)',
            'idx_sessions_exam_status_heartbeat' => 'ALTER TABLE exam_sessions ADD INDEX idx_sessions_exam_status_heartbeat (exam_id, status, last_heartbeat_at)',
        ],
        'questions' => [
            'idx_questions_class' => 'ALTER TABLE questions ADD INDEX idx_questions_class (class_id)',
        ],
    ];

    foreach ($indexes as $table => $tableIndexes) {
        foreach ($tableIndexes as $name => $sql) {
            $check->execute([$table, $name]);
            if ((int)$check->fetchColumn() === 0) {
                $db->exec($sql);
            }
        }
    }
};