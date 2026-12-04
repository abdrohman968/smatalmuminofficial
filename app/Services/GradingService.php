<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\HttpException;
use App\Core\Database;

final class GradingService
{
    public function __construct(private PDO $db, private AuditService $audit) {}

    /**
     * Hitung dan simpan skor sesi untuk semua tipe soal.
     *
     * - Pilihan ganda / Benar-Salah : poin penuh bila kunci tepat.
     * - Pilihan ganda kompleks      : poin proporsional
     *                                 (benar dipilih - salah dipilih) / total kunci.
     * - Menjodohkan                 : poin proporsional per pasangan benar.
     * - Isian singkat                : poin penuh bila cocok dengan salah satu kunci.
     * - Esai                        : menunggu koreksi manual guru.
     */
    public function recalculateSessionScore(int $sessionId): array
    {
        return Database::transaction(function (PDO $db) use ($sessionId): array {
            $sessStmt = $db->prepare("SELECT id, exam_id, student_id, status FROM exam_sessions WHERE id = ? FOR UPDATE");
            $sessStmt->execute([$sessionId]);
            $session = $sessStmt->fetch(PDO::FETCH_ASSOC);

            if (!$session) {
                throw new HttpException(404, 'Sesi ujian tidak ditemukan.');
            }

            $qStmt = $db->prepare(
                "SELECT id, points, question_type_snapshot
                 FROM exam_session_questions
                 WHERE session_id = ?
                 ORDER BY display_order ASC"
            );
            $qStmt->execute([$sessionId]);
            $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

            $aStmt = $db->prepare(
                "SELECT a.id, a.session_question_id, a.selected_option_id, a.answer_text,
                        a.answer_json, a.awarded_points, a.graded_by
                 FROM answers a
                 JOIN exam_session_questions sq ON sq.id = a.session_question_id
                 WHERE sq.session_id = ?"
            );
            $aStmt->execute([$sessionId]);
            $answers = [];
            foreach ($aStmt->fetchAll(PDO::FETCH_ASSOC) as $answer) {
                $answers[(int)$answer['session_question_id']] = $answer;
            }

            $options = [];
            if ($questions !== []) {
                $placeholders = implode(',', array_fill(0, count($questions), '?'));
                $oStmt = $db->prepare(
                    "SELECT session_question_id, option_id, option_text_snapshot, match_text_snapshot, is_correct_snapshot
                     FROM exam_session_options
                     WHERE session_question_id IN ({$placeholders})
                     ORDER BY display_order ASC"
                );
                $oStmt->execute(array_map(static fn($q): int => (int)$q['id'], $questions));
                foreach ($oStmt->fetchAll(PDO::FETCH_ASSOC) as $option) {
                    $options[(int)$option['session_question_id']][] = $option;
                }
            }

            $updAnswer = $db->prepare("UPDATE answers SET is_correct = ?, awarded_points = ? WHERE id = ?");

            $maxScore = 0.0;
            $totalScore = 0.0;
            $correctCount = 0;
            $answeredCount = 0;
            $pendingEssayCount = 0;

            foreach ($questions as $question) {
                $sqId = (int)$question['id'];
                $points = (float)$question['points'];
                $type = (string)$question['question_type_snapshot'];
                $maxScore += $points;

                $answer = $answers[$sqId] ?? null;
                $questionOptions = $options[$sqId] ?? [];

                if ($answer === null) {
                    if ($type === 'essay') {
                        $pendingEssayCount++;
                    }
                    continue;
                }

                if ($this->answerHasContent($answer)) {
                    $answeredCount++;
                }

                if ($type === 'essay') {
                    if ($answer['awarded_points'] === null) {
                        $pendingEssayCount++;
                    } else {
                        $totalScore += (float)$answer['awarded_points'];
                    }
                    continue;
                }

                $pointsAwarded = 0.0;
                $isCorrect = 0;

                if ($type === 'single_choice' || $type === 'true_false') {
                    $selectedId = (int)($answer['selected_option_id'] ?? 0);
                    foreach ($questionOptions as $option) {
                        if ((int)$option['option_id'] === $selectedId && $selectedId > 0) {
                            if ((int)$option['is_correct_snapshot'] === 1) {
                                $isCorrect = 1;
                                $pointsAwarded = $points;
                            }
                            break;
                        }
                    }
                } elseif ($type === 'multiple_choice') {
                    $selectedIds = $this->decodeSelectedIds((string)($answer['answer_json'] ?? ''));
                    $correctIds = [];
                    foreach ($questionOptions as $option) {
                        if ((int)$option['is_correct_snapshot'] === 1) {
                            $correctIds[] = (int)$option['option_id'];
                        }
                    }

                    $totalCorrect = count($correctIds);
                    if ($totalCorrect > 0 && $selectedIds !== []) {
                        $correctSelected = count(array_intersect($selectedIds, $correctIds));
                        $incorrectSelected = count(array_diff($selectedIds, $correctIds));
                        $ratio = ($correctSelected - $incorrectSelected) / $totalCorrect;
                        $ratio = max(0.0, min(1.0, $ratio));
                        $pointsAwarded = round($points * $ratio, 2);

                        $selectedSorted = $selectedIds;
                        $correctSorted = $correctIds;
                        sort($selectedSorted);
                        sort($correctSorted);
                        $isCorrect = ($selectedSorted === $correctSorted) ? 1 : 0;
                    }
                } elseif ($type === 'matching') {
                    $pairs = $this->decodeMatchingPairs((string)($answer['answer_json'] ?? ''));
                    $totalPairs = 0;
                    $correctPairs = 0;
                    foreach ($questionOptions as $option) {
                        $rightText = (string)($option['match_text_snapshot'] ?? '');
                        if (trim($rightText) === '') {
                            continue;
                        }
                        $totalPairs++;
                        $optionId = (string)(int)$option['option_id'];
                        if (isset($pairs[$optionId]) && $this->normalizeText((string)$pairs[$optionId]) === $this->normalizeText($rightText)) {
                            $correctPairs++;
                        }
                    }
                    if ($totalPairs > 0) {
                        $pointsAwarded = round($points * ($correctPairs / $totalPairs), 2);
                        $isCorrect = ($correctPairs === $totalPairs) ? 1 : 0;
                    }
                } elseif ($type === 'short_answer') {
                    $given = $this->normalizeText((string)($answer['answer_text'] ?? ''));
                    if ($given !== '') {
                        foreach ($questionOptions as $option) {
                            if ((int)$option['is_correct_snapshot'] !== 1) {
                                continue;
                            }
                            if ($this->normalizeText((string)$option['option_text_snapshot']) === $given) {
                                $isCorrect = 1;
                                $pointsAwarded = $points;
                                break;
                            }
                        }
                    }
                }

                $pointsAwarded = round($pointsAwarded, 2);
                $updAnswer->execute([$isCorrect, $pointsAwarded, (int)$answer['id']]);

                $totalScore += $pointsAwarded;
                if ($isCorrect === 1) {
                    $correctCount++;
                }
            }

            $maxScore = round($maxScore, 2);
            $totalScore = round($totalScore, 2);

            $upd = $db->prepare("UPDATE exam_sessions SET score = ?, max_score = ?, correct_count = ?, answered_count = ?, pending_essay_count = ? WHERE id = ?");
            $upd->execute([$totalScore, $maxScore, $correctCount, $answeredCount, $pendingEssayCount, $sessionId]);

            return [
                'session_id' => $sessionId,
                'score' => $totalScore,
                'max_score' => $maxScore,
                'correct_count' => $correctCount,
                'answered_count' => $answeredCount,
                'pending_essay_count' => $pendingEssayCount,
            ];
        });
    }

    private function answerHasContent(array $answer): bool
    {
        if (!empty($answer['selected_option_id'])) {
            return true;
        }
        if (isset($answer['answer_text']) && trim((string)$answer['answer_text']) !== '') {
            return true;
        }
        $json = trim((string)($answer['answer_json'] ?? ''));
        return $json !== '' && $json !== '{}' && $json !== '[]';
    }

    /**
     * @return array<int, int>
     */
    private function decodeSelectedIds(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded)) {
            return [];
        }
        $raw = $decoded['selected_option_ids'] ?? [];
        if (!is_array($raw)) {
            return [];
        }
        $ids = [];
        foreach ($raw as $value) {
            $id = (int)$value;
            if ($id > 0 && !in_array($id, $ids, true)) {
                $ids[] = $id;
            }
        }
        return $ids;
    }

    /**
     * @return array<string, string>
     */
    private function decodeMatchingPairs(string $json): array
    {
        if (trim($json) === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        if (!is_array($decoded) || !is_array($decoded['pairs'] ?? null)) {
            return [];
        }
        $pairs = [];
        foreach ($decoded['pairs'] as $optionId => $text) {
            $id = (int)$optionId;
            if ($id > 0) {
                $pairs[(string)$id] = (string)$text;
            }
        }
        return $pairs;
    }

    private function normalizeText(string $text): string
    {
        // HtmlSanitizer memakai data-plain untuk mengembalikan teks rumus,
        // sehingga kunci isian singkat tetap cocok dengan jawaban siswa.
        $text = HtmlSanitizer::toPlainText($text);
        $text = str_replace("\u{00A0}", ' ', $text);
        $text = mb_strtolower(trim($text), 'UTF-8');
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        // Abaikan tanda baca di ujung jawaban.
        $text = preg_replace('/^[\p{P}\p{S}\s]+|[\p{P}\p{S}\s]+$/u', '', $text) ?? $text;
        return trim($text);
    }

    /**
     * Submit teacher manual grade for an essay question answer.
     */
    public function gradeEssay(int $answerId, float $points, int $teacherUserId, ?string $feedback = null): array
    {
        return Database::transaction(function (PDO $db) use ($answerId, $points, $teacherUserId, $feedback): array {
            $stmt = $db->prepare(
                "SELECT a.id, a.session_question_id, a.awarded_points, sq.session_id, sq.points AS max_points, sq.question_type_snapshot
                 FROM answers a
                 JOIN exam_session_questions sq ON sq.id = a.session_question_id
                 WHERE a.id = ?
                 FOR UPDATE"
            );
            $stmt->execute([$answerId]);
            $answer = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$answer) {
                throw new HttpException(404, 'Jawaban tidak ditemukan.');
            }

            if ($answer['question_type_snapshot'] !== 'essay') {
                throw new HttpException(422, 'Hanya soal esai yang dapat dinilai secara manual.');
            }

            $maxPoints = (float)$answer['max_points'];
            if ($points < 0 || $points > $maxPoints) {
                throw new HttpException(422, "Nilai esai harus berada di rentang 0 sampai {$maxPoints}.");
            }

            $pointsRounded = round($points, 2);

            $upd = $db->prepare(
                "UPDATE answers
                 SET awarded_points = ?,
                     graded_by = ?,
                     graded_at = NOW(),
                     feedback = ?
                 WHERE id = ?"
            );
            $upd->execute([$pointsRounded, $teacherUserId, $feedback ?: null, $answerId]);

            // Recalculate total score of session
            $sessionResult = $this->recalculateSessionScore((int)$answer['session_id']);

            $this->audit->log('grading.essay', 'answers', $answerId, [
                'session_id' => $answer['session_id'],
                'awarded_points' => $pointsRounded,
                'max_points' => $maxPoints,
                'graded_by' => $teacherUserId,
            ]);

            return [
                'answer_id' => $answerId,
                'awarded_points' => $pointsRounded,
                'session' => $sessionResult,
            ];
        });
    }

    /**
     * Get item analysis for an exam: item difficulty, discrimination, and answer distribution.
     */
    public function getExamItemAnalysis(int $examId): array
    {
        // 1. Get all questions in exam
        $qStmt = $this->db->prepare(
            "SELECT eqp.question_id, eqp.points AS assigned_points,
                    q.question_type, q.question_text, q.default_points, q.difficulty,
                    s.name AS subject_name, s.code AS subject_code
             FROM exam_question_pool eqp
             JOIN questions q ON q.id = eqp.question_id
             JOIN subjects s ON s.id = q.subject_id
             WHERE eqp.exam_id = ?
             ORDER BY eqp.question_id ASC"
        );
        $qStmt->execute([$examId]);
        $questions = $qStmt->fetchAll(PDO::FETCH_ASSOC);

        $questionIds = array_values(array_map('intval', array_column($questions, 'question_id')));
        $totalFacing = [];
        $answerStats = [];
        $optionDistMap = [];
        if ($questionIds !== []) {
            $placeholders = implode(',', array_fill(0, count($questionIds), '?'));

            $totalStmt = $this->db->prepare(
                "SELECT sq.question_id, COUNT(DISTINCT sq.session_id) AS c
                 FROM exam_session_questions sq
                 JOIN exam_sessions s ON s.id = sq.session_id
                 WHERE s.exam_id = ? AND s.status IN ('submitted', 'expired')
                   AND sq.question_id IN ({$placeholders})
                 GROUP BY sq.question_id"
            );
            $totalStmt->execute([$examId, ...$questionIds]);
            foreach ($totalStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $totalFacing[(int)$row['question_id']] = (int)$row['c'];
            }

            $answerStmt = $this->db->prepare(
                "SELECT sq.question_id,
                        SUM(CASE WHEN a.is_correct = 1 THEN 1 ELSE 0 END) AS correct_count,
                        SUM(CASE WHEN a.is_correct = 0 AND (a.selected_option_id IS NOT NULL OR a.answer_text IS NOT NULL) THEN 1 ELSE 0 END) AS incorrect_count,
                        SUM(CASE WHEN a.id IS NULL OR (a.selected_option_id IS NULL AND (a.answer_text IS NULL OR a.answer_text = '')) THEN 1 ELSE 0 END) AS blank_count,
                        AVG(a.awarded_points) AS avg_awarded_points
                 FROM exam_session_questions sq
                 JOIN exam_sessions s ON s.id = sq.session_id
                 LEFT JOIN answers a ON a.session_question_id = sq.id
                 WHERE s.exam_id = ? AND s.status IN ('submitted', 'expired')
                   AND sq.question_id IN ({$placeholders})
                 GROUP BY sq.question_id"
            );
            $answerStmt->execute([$examId, ...$questionIds]);
            foreach ($answerStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $answerStats[(int)$row['question_id']] = $row;
            }

            $singleChoiceIds = [];
            foreach ($questions as $q) {
                if ($q['question_type'] === 'single_choice') {
                    $singleChoiceIds[] = (int)$q['question_id'];
                }
            }
            if ($singleChoiceIds !== []) {
                $singlePlaceholders = implode(',', array_fill(0, count($singleChoiceIds), '?'));
                $optionStmt = $this->db->prepare(
                    "SELECT qo.question_id, qo.id, qo.option_key, qo.option_text, qo.is_correct,
                            COUNT(a.id) AS picked_count
                     FROM question_options qo
                     LEFT JOIN exam_session_options so ON so.option_id = qo.id
                     LEFT JOIN answers a ON a.selected_option_id = so.option_id
                     LEFT JOIN exam_session_questions sq ON sq.id = a.session_question_id
                       AND sq.session_id IN (SELECT id FROM exam_sessions WHERE exam_id = ? AND status IN ('submitted', 'expired'))
                     WHERE qo.question_id IN ({$singlePlaceholders})
                     GROUP BY qo.question_id, qo.id, qo.option_key, qo.option_text, qo.is_correct
                     ORDER BY qo.question_id ASC, qo.option_key ASC"
                );
                $optionStmt->execute([$examId, ...$singleChoiceIds]);
                foreach ($optionStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                    $optionDistMap[(int)$row['question_id']][] = $row;
                }
            }
        }

        $results = [];

        foreach ($questions as $q) {
            $qid = (int)$q['question_id'];

            $totalParticipants = $totalFacing[$qid] ?? 0;
            $stats = $answerStats[$qid] ?? [];

            $correct = (int)($stats['correct_count'] ?? 0);
            $incorrect = (int)($stats['incorrect_count'] ?? 0);
            $blank = (int)($stats['blank_count'] ?? 0);
            $avgPoints = round((float)($stats['avg_awarded_points'] ?? 0), 2);

            // Item Difficulty (p-value): proportion of correct answers
            $difficultyIndex = ($totalParticipants > 0) ? round($correct / $totalParticipants, 3) : 0.0;

            $optionDist = $optionDistMap[$qid] ?? [];

            $results[] = [
                'question_id' => $qid,
                'question_type' => $q['question_type'],
                'question_text' => $q['question_text'],
                'points' => (float)($q['assigned_points'] ?? $q['default_points']),
                'total_participants' => $totalParticipants,
                'correct_count' => $correct,
                'incorrect_count' => $incorrect,
                'blank_count' => $blank,
                'avg_points' => $avgPoints,
                'difficulty_index' => $difficultyIndex,
                'difficulty_label' => ($difficultyIndex >= 0.7) ? 'Mudah' : (($difficultyIndex >= 0.3) ? 'Sedang' : 'Sukar'),
                'options_distribution' => $optionDist,
            ];
        }

        return $results;
    }
}

