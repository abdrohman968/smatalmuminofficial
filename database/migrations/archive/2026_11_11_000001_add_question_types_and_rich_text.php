<?php

declare(strict_types=1);

/**
 * Dukungan enam tipe soal + naskah rich text + penilaian parsial:
 * - questions.question_type          : single_choice, multiple_choice, true_false,
 *                                      matching, short_answer, essay
 * - exam_session_questions.question_type_snapshot : enum yang sama (snapshot)
 * - question_options.match_text      : pasangan kanan untuk tipe menjodohkan
 * - question_options.option_key       : diperlebar ke VARCHAR(10)
 * - exam_session_options.match_text_snapshot : snapshot pasangan kanan
 * - answers.answer_json              : jawaban multi-pilih / pasangan menjodohkan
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

    $columnType = static function (PDO $db, string $table, string $column): string {
        $stmt = $db->prepare(
            'SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $stmt->execute([$table, $column]);
        return (string)($stmt->fetchColumn() ?: '');
    };

    $hasIndex = static function (PDO $db, string $table, string $index): bool {
        $stmt = $db->prepare(
            'SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $stmt->execute([$table, $index]);
        return (int)$stmt->fetchColumn() > 0;
    };

    $questionTypes = "'single_choice','multiple_choice','true_false','matching','short_answer','essay'";

    if (!str_contains($columnType($db, 'questions', 'question_type'), 'matching')) {
        $db->exec("ALTER TABLE questions MODIFY COLUMN question_type ENUM({$questionTypes}) NOT NULL DEFAULT 'single_choice'");
    }

    if (!str_contains($columnType($db, 'exam_session_questions', 'question_type_snapshot'), 'matching')) {
        $db->exec("ALTER TABLE exam_session_questions MODIFY COLUMN question_type_snapshot ENUM({$questionTypes}) NOT NULL");
    }

    if (!$hasColumn($db, 'question_options', 'match_text')) {
        $db->exec('ALTER TABLE question_options ADD COLUMN match_text LONGTEXT NULL AFTER option_text');
    }

    if ($hasColumn($db, 'question_options', 'option_key')) {
        $type = $columnType($db, 'question_options', 'option_key');
        if (stripos($type, 'varchar(10)') === false) {
            // Unique index (question_id, option_key) tetap berlaku saat tipe kolom diperlebar.
            $db->exec('ALTER TABLE question_options MODIFY COLUMN option_key VARCHAR(10) NOT NULL');
        }
    }

    if (!$hasColumn($db, 'exam_session_options', 'match_text_snapshot')) {
        $db->exec('ALTER TABLE exam_session_options ADD COLUMN match_text_snapshot LONGTEXT NULL AFTER option_text_snapshot');
    }

    if (!$hasColumn($db, 'answers', 'answer_json')) {
        $db->exec('ALTER TABLE answers ADD COLUMN answer_json LONGTEXT NULL AFTER answer_text');
    }

    if (!$hasIndex($db, 'question_options', 'idx_options_match')) {
        $db->exec('ALTER TABLE question_options ADD INDEX idx_options_match (question_id, is_correct)');
    }
};
