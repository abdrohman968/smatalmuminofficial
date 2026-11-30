<?php

declare(strict_types=1);

namespace App\Services;

use PDO;

final class QuestionFingerprint
{
    public static function of(array $row, array $options): string
    {
        $text = html_entity_decode((string)$row['question_text'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', trim($text)) ?? '';

        return hash('sha256', json_encode([
            'type' => (string)$row['question_type'],
            'text' => $text,
            'points' => round((float)($row['default_points'] ?? 0), 2),
            'options' => $options,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param array<int, int> $questionIds
     * @return array<int, array<int, array<string, mixed>>>
     */
    public static function optionsByQuestion(PDO $db, array $questionIds): array
    {
        if ($questionIds === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
        $stmt = $db->prepare(
            "SELECT question_id, option_key, option_text, match_text, is_correct
             FROM question_options WHERE question_id IN ({$placeholders})
             ORDER BY question_id ASC, option_key ASC"
        );
        $stmt->execute($questionIds);

        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $grouped[(int)$row['question_id']][] = [
                'key' => (string)$row['option_key'],
                'text' => (string)$row['option_text'],
                'match' => $row['match_text'] === null ? null : (string)$row['match_text'],
                'correct' => (int)$row['is_correct'],
            ];
        }

        return $grouped;
    }
}
