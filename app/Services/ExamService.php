<?php

declare(strict_types=1);

namespace App\Services;

use PDO;
use App\Core\HttpException;
use App\Core\Logger;
use DateTimeImmutable;
use DateTimeZone;

final class ExamService
{
    private ?GradingService $grader;

    public function __construct(private PDO $db, private TokenService $tokens, ?GradingService $grader = null)
    {
        $this->grader = $grader;
    }

    private function grader(): GradingService
    {
        return $this->grader ??= new GradingService($this->db, new AuditService($this->db));
    }

    public function startOrResume(int $studentId, int $examId, string $plainToken, ?string $ip, ?string $userAgent, ?string $deviceId = null): array
    {
        $this->db->beginTransaction();
        try {
            // Guard konkurensi per siswa: dua request start bersamaan (klik ganda/
            // refresh/retry/perangkat berbeda) harus menunggu lock yang sama.
            // Lock baris siswa memserialisasi start/resume untuk siswa ini saja;
            // siswa lain pada ujian yang sama tidak terblokir.
            $studentLock = $this->db->prepare('SELECT id, class_id FROM students WHERE id = ? FOR UPDATE');
            $studentLock->execute([$studentId]);
            $studentRow = $studentLock->fetch();
            if (!$studentRow) {
                throw new HttpException(404, 'Data siswa tidak ditemukan.');
            }

            // Setelah lock siswa, periksa ulang sesi berdasarkan exam_id + student_id.
            $existing = $this->db->prepare("SELECT id, status FROM exam_sessions WHERE exam_id = ? AND student_id = ? FOR UPDATE");
            $existing->execute([$examId, $studentId]);
            $sessions = $existing->fetchAll();

            foreach ($sessions as $session) {
                if ($session['status'] === 'in_progress') {
                    // 1 siswa 1 perangkat: sesi terikat pada perangkat saat ujian dimulai
                    $deviceHash = hash('sha256', (string)$userAgent);
                    $full = $this->db->prepare('SELECT * FROM exam_sessions WHERE id = ?');
                    $full->execute([(int)$session['id']]);
                    $row = $full->fetch();
                    $storedDeviceToken = (string)($row['device_token'] ?? '');
                    if ($storedDeviceToken !== '') {
                        if ($deviceId === null || $deviceId === '' || !hash_equals($storedDeviceToken, hash('sha256', $deviceId))) {
                            throw new HttpException(409, 'Sesi terikat perangkat lain. Minta pengawas mereset sesi untuk berpindah perangkat.');
                        }
                    } elseif (!empty($row['device_hash']) && !hash_equals((string)$row['device_hash'], $deviceHash)) {
                        // Sesi lama (sebelum device_token) tetap memakai User-Agent.
                        throw new HttpException(409, 'Sesi terikat perangkat lain. Minta pengawas mereset sesi untuk berpindah perangkat.');
                    }
                    $this->db->commit();
                    return $this->sessionState((int)$session['id'], $studentId);
                }
            }

            // Sesi yang dibatalkan pengawas mengunci siswa: jangan buat sesi baru
            // diam-diam. Pengawas harus membuka kembali sesi tersebut (Buka Sesi)
            // atau mereset paksa agar siswa dapat melanjutkan.
            $latest = null;
            foreach ($sessions as $session) {
                if ($latest === null || (int)$session['id'] > (int)$latest['id']) {
                    $latest = $session;
                }
            }
            if ($latest !== null && $latest['status'] === 'cancelled') {
                throw new HttpException(409, 'Sesi ujian Anda telah dibatalkan pengawas. Hubungi pengawas untuk membuka kembali sesi.');
            }

            // Lock ujian hanya pada jalur pembuatan sesi baru. Resume in_progress
            // tidak mengunci ujian sehingga siswa lain tidak terserialisasi.
            $examLock = $this->db->prepare('SELECT id FROM exams WHERE id = ? FOR UPDATE');
            $examLock->execute([$examId]);
            if (!$examLock->fetchColumn()) {
                throw new HttpException(403, 'Ujian tidak tersedia untuk kelas Anda.');
            }

            $examStmt = $this->db->prepare("SELECT e.* FROM exams e JOIN students s ON s.class_id IS NOT NULL JOIN exam_classes ec ON ec.exam_id=e.id AND ec.class_id=s.class_id WHERE e.id=? AND s.id=? AND e.status='published' LIMIT 1");
            $examStmt->execute([$examId, $studentId]);
            $exam = $examStmt->fetch();
            if (!$exam) {
                throw new HttpException(403, 'Ujian tidak tersedia untuk kelas Anda.');
            }

            // Batas percobaan: sesi selesai (submitted/expired) dihitung sebagai 1 percobaan.
            // Sesi cancelled sudah ditolak di atas sampai pengawas membukanya kembali.
            $finished = 0;
            foreach ($sessions as $session) {
                if (in_array($session['status'], ['submitted', 'expired'], true)) {
                    $finished++;
                }
            }
            $maxAttempts = max(1, (int)($exam['max_attempts'] ?? 1));
            if ($finished >= $maxAttempts) {
                throw new HttpException(409, 'Kesempatan ujian telah habis (' . $maxAttempts . ' percobaan). Minta guru untuk remedial.');
            }

            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
            $opens = new DateTimeImmutable($exam['opens_at'], new DateTimeZone('Asia/Jakarta'));
            $closes = new DateTimeImmutable($exam['closes_at'], new DateTimeZone('Asia/Jakarta'));
            $toleranceMinutes = max(0, (int)($exam['late_tolerance_minutes'] ?? 0));
            // Waktu Tutup + toleransi adalah batas terakhir untuk memulai.
            // Toleransi memperpanjang pintu masuk, bukan memotong durasi.
            $startDeadline = $closes->modify('+' . $toleranceMinutes . ' minutes');
            if ($now < $opens) {
                throw new HttpException(403, 'Ujian belum dibuka.');
            }
            if ($now >= $startDeadline) {
                $message = $toleranceMinutes > 0
                    ? 'Waktu akses ujian telah berakhir, termasuk toleransi keterlambatan ' . $toleranceMinutes . ' menit.'
                    : 'Waktu akses ujian telah berakhir.';
                throw new HttpException(403, $message);
            }

            $tokenId = $this->tokens->consumeLocked($examId, $plainToken);
            $deviceHash = hash('sha256', (string)$userAgent);
            $deviceTokenHash = ($deviceId !== null && $deviceId !== '') ? hash('sha256', $deviceId) : null;
            // Waktu Tutup adalah batas terakhir untuk memulai, bukan pemotong durasi.
            // Siswa yang masuk telat tetap mendapat durasi penuh sejak ia mulai;
            // kalau dipotong closes_at, peserta gelombang akhir kehilangan waktu.
            $end = $now->modify('+' . (int)$exam['duration_minutes'] . ' minutes');
            $insert = $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, token_id, status, started_at, ends_at, ip_address, device_hash, device_token, user_agent) VALUES (?, ?, ?, 'in_progress', ?, ?, ?, ?, ?, ?)");
            $insert->execute([$examId, $studentId, $tokenId, $now->format('Y-m-d H:i:s'), $end->format('Y-m-d H:i:s'), $ip, $deviceHash, $deviceTokenHash, mb_substr((string)$userAgent, 0, 500)]);
            $sessionId = (int)$this->db->lastInsertId();

            $poolStmt = $this->db->prepare('SELECT p.question_id, COALESCE(p.points, q.default_points) AS points, q.default_points, q.class_id, q.question_type, q.question_text, q.image_path, q.explanation FROM exam_question_pool p JOIN questions q ON q.id=p.question_id WHERE p.exam_id=? AND q.is_active=1');
            $poolStmt->execute([$examId]);
            $pool = $poolStmt->fetchAll();
            if (!$pool) {
                throw new HttpException(422, 'Bank soal ujian masih kosong.');
            }

            $pool = $this->poolForStudent($pool, $studentId, (int)$exam['subject_id']);
            if ($pool === []) {
                throw new HttpException(422, 'Bank soal untuk kelas Anda masih kosong.');
            }
            if ((int)$exam['randomize_questions'] === 1) {
                $pool = $this->shuffleByQuestionType($pool, (int)($exam['question_limit'] ?? 0));
            } elseif ($exam['question_limit'] !== null) {
                $pool = array_slice($pool, 0, (int)$exam['question_limit']);
            }

            $questionIds = array_values(array_unique(array_map(
                static fn(array $item): int => (int)$item['question_id'],
                $pool
            )));
            $optionsByQuestion = [];
            if ($questionIds !== []) {
                $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
                $optStmt = $this->db->prepare(
                    "SELECT question_id, id, option_text, match_text, is_correct
                     FROM question_options
                     WHERE question_id IN ({$placeholders})
                     ORDER BY question_id ASC, id ASC"
                );
                $optStmt->execute($questionIds);
                foreach ($optStmt->fetchAll(PDO::FETCH_ASSOC) as $option) {
                    $optionsByQuestion[(int)$option['question_id']][] = $option;
                }
            }

            $insertQuestion = $this->db->prepare('INSERT INTO exam_session_questions (session_id, question_id, display_order, points, question_type_snapshot, question_text_snapshot, image_path_snapshot, explanation_snapshot) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $insertOption = $this->db->prepare('INSERT INTO exam_session_options (session_question_id, option_id, display_order, option_text_snapshot, match_text_snapshot, is_correct_snapshot) VALUES (?, ?, ?, ?, ?, ?)');
            foreach ($pool as $index => $item) {
                $insertQuestion->execute([$sessionId, $item['question_id'], $index + 1, $item['points'], $item['question_type'], $item['question_text'], $item['image_path'], $item['explanation']]);
                $sessionQuestionId = (int)$this->db->lastInsertId();
                $options = $optionsByQuestion[(int)$item['question_id']] ?? [];
                if ((int)$exam['randomize_options'] === 1) {
                    shuffle($options);
                }
                foreach ($options as $position => $option) {
                    $insertOption->execute([
                        $sessionQuestionId,
                        $option['id'],
                        $position + 1,
                        $option['option_text'],
                        $option['match_text'] ?? null,
                        $option['is_correct'],
                    ]);
                }
            }
            $this->db->commit();
            return $this->sessionState($sessionId, $studentId);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Satu jadwal boleh melayani beberapa kelas, jadi pool yang sudah digabung
     * tidak boleh masuk ke sesi siswa kelas lain. Kelas sejajar (jenjang dan
     * tahun ajaran sama, mis. XII A dan XII B) dianggap satu lingkup karena
     * bank soalnya memang dibagi (Fix 93). Soal identik yang sengaja digabung
     * Fix 82 tetap dipertahankan lewat sidik jari isi soal.
     *
     * @param array<int, array<string, mixed>> $pool
     * @return array<int, array<string, mixed>>
     */
    private function poolForStudent(array $pool, int $studentId, int $subjectId): array
    {
        $classStmt = $this->db->prepare('SELECT class_id FROM students WHERE id = ?');
        $classStmt->execute([$studentId]);
        $classId = (int)($classStmt->fetchColumn() ?: 0);
        $classScope = $this->parallelClassIds($classId);

        $placeholders = implode(',', array_fill(0, count($classScope), '?'));
        $ownStmt = $this->db->prepare(
            "SELECT id, question_type, question_text, default_points
             FROM questions
             WHERE subject_id = ? AND is_active = 1 AND (class_id IS NULL OR class_id = 0 OR class_id IN ({$placeholders}))"
        );
        $ownStmt->execute([$subjectId, ...$classScope]);
        $ownRows = $ownStmt->fetchAll(PDO::FETCH_ASSOC);
        $ownOptions = QuestionFingerprint::optionsByQuestion(
            $this->db,
            array_map(static fn (array $row): int => (int)$row['id'], $ownRows)
        );
        $ownFingerprints = [];
        foreach ($ownRows as $row) {
            $ownFingerprints[QuestionFingerprint::of($row, $ownOptions[(int)$row['id']] ?? [])] = true;
        }

        $poolOptions = QuestionFingerprint::optionsByQuestion(
            $this->db,
            array_map(static fn (array $item): int => (int)$item['question_id'], $pool)
        );
        $filtered = [];
        foreach ($pool as $item) {
            $questionId = (int)$item['question_id'];
            $questionClass = (int)($item['class_id'] ?? 0);
            if ($questionClass === 0 || in_array($questionClass, $classScope, true)) {
                $filtered[] = $item;
                continue;
            }
            if (isset($ownFingerprints[QuestionFingerprint::of($item, $poolOptions[$questionId] ?? [])])) {
                $filtered[] = $item;
            }
        }

        return $filtered;
    }

    /**
     * Lingkup kelas siswa: kelas itu sendiri ditambah seluruh rombel sejajar
     * pada jenjang dan tahun ajaran yang sama.
     *
     * @return array<int, int>
     */
    private function parallelClassIds(int $classId): array
    {
        if ($classId <= 0) {
            return [0];
        }

        $stmt = $this->db->prepare(
            "SELECT c2.id
             FROM classes c1
             JOIN classes c2 ON c2.grade_level = c1.grade_level AND c2.academic_year = c1.academic_year
             WHERE c1.id = ? AND c1.grade_level > 0 AND c1.academic_year <> ''"
        );
        $stmt->execute([$classId]);
        $ids = array_values(array_unique(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN))));

        return $ids === [] ? [$classId] : $ids;
    }

    public function sessionState(int $sessionId, int $studentId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.id, s.exam_id, s.status, s.answered_count, s.warning_count,
                    e.title AS exam_title, e.duration_minutes, e.show_result, e.show_explanation,
                    e.max_tab_warnings, e.proctor_camera,
                    sub.name AS subject_name, sub.code AS subject_code,
                    UNIX_TIMESTAMP(s.ends_at) AS ends_at_epoch,
                    COALESCE((SELECT al.id FROM activity_logs al
                              WHERE al.action = \'monitoring.reset_hard\'
                                AND al.entity_type = \'exam_sessions\'
                                AND al.entity_id = s.id
                              ORDER BY al.id DESC LIMIT 1), 0) AS reset_marker,
                    UNIX_TIMESTAMP() AS server_now_epoch
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             WHERE s.id = ? AND s.student_id = ?'
        );
        $stmt->execute([$sessionId, $studentId]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new HttpException(404, 'Sesi ujian tidak ditemukan.');
        }

        if ($row['status'] === 'in_progress' && (int)$row['ends_at_epoch'] <= (int)$row['server_now_epoch']) {
            $finishResult = $this->finish($sessionId, $studentId, true);
            $row['status'] = 'expired';
            $row['score'] = $finishResult['score'] ?? null;
        }

        $row['remaining_seconds'] = max(0, (int)$row['ends_at_epoch'] - (int)$row['server_now_epoch']);
        return $row;
    }

    public function questionsForStudent(int $sessionId, int $studentId): array
    {
        $this->assertOwnedActiveSession($sessionId, $studentId);
        $sql = "SELECT sq.id AS session_question_id, sq.display_order, sq.points,
                       sq.question_type_snapshot AS question_type,
                       sq.question_text_snapshot AS question_text,
                       sq.image_path_snapshot AS image_path,
                       a.selected_option_id, a.answer_text, a.answer_json,
                       COALESCE(a.is_doubtful, 0) AS is_doubtful
                FROM exam_session_questions sq
                JOIN exam_sessions s ON s.id = sq.session_id
                LEFT JOIN answers a ON a.session_question_id = sq.id
                WHERE s.id = ? AND s.student_id = ?
                ORDER BY sq.display_order ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$sessionId, $studentId]);
        $questions = $stmt->fetchAll();

        $optionsStmt = $this->db->prepare(
            'SELECT so.option_id, so.display_order, so.option_text_snapshot AS option_text,
                    so.match_text_snapshot AS match_text
             FROM exam_session_options so
             WHERE so.session_question_id = ?
             ORDER BY so.display_order ASC'
        );

        foreach ($questions as &$question) {
            $optionsStmt->execute([$question['session_question_id']]);
            $options = $optionsStmt->fetchAll();
            $question['options'] = $options;

            // Daftar pilihan kanan untuk soal menjodohkan (teks polos, unik).
            $matchChoices = [];
            foreach ($options as $option) {
                $matchText = HtmlSanitizer::toPlainText((string)($option['match_text'] ?? ''));
                if ($matchText !== '' && !in_array($matchText, $matchChoices, true)) {
                    $matchChoices[] = $matchText;
                }
            }
            $question['match_choices'] = $matchChoices;

            $answerJson = null;
            if (!empty($question['answer_json'])) {
                $decoded = json_decode((string)$question['answer_json'], true);
                $answerJson = is_array($decoded) ? $decoded : null;
            }
            $question['answer_data'] = $answerJson;
            unset($question['answer_json']);
        }
        unset($question);

        return $questions;
    }

    public function saveAnswer(int $sessionId, int $studentId, int $sessionQuestionId, ?int $optionId, ?string $answerText, ?int $isDoubtful = null, ?string $answerJson = null): array
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare("SELECT id FROM exam_sessions WHERE id=? AND student_id=? AND status='in_progress' AND ends_at>NOW() FOR UPDATE");
            $lock->execute([$sessionId, $studentId]);
            if (!$lock->fetchColumn()) {
                throw new HttpException(409, 'Sesi ujian tidak aktif atau waktu telah habis.');
            }

            $qStmt = $this->db->prepare('SELECT sq.id, sq.question_type_snapshot AS question_type FROM exam_session_questions sq WHERE sq.id=? AND sq.session_id=?');
            $qStmt->execute([$sessionQuestionId, $sessionId]);
            $question = $qStmt->fetch();
            if (!$question) {
                throw new HttpException(404, 'Nomor soal tidak termasuk sesi ini.');
            }

            $type = (string)$question['question_type'];
            $incomingAnswerJson = $answerJson;
            $answerJson = null;

            $optionBelongs = function (int $id) use ($sessionQuestionId): bool {
                $check = $this->db->prepare('SELECT 1 FROM exam_session_options WHERE session_question_id=? AND option_id=?');
                $check->execute([$sessionQuestionId, $id]);
                return (bool)$check->fetchColumn();
            };

            if ($type === 'single_choice' || $type === 'true_false') {
                if ($optionId !== null) {
                    if (!$optionBelongs($optionId)) {
                        throw new HttpException(422, 'Pilihan jawaban tidak valid.');
                    }
                }
                $answerText = null;
            } elseif ($type === 'multiple_choice') {
                $decoded = $this->decodeAnswerJson($incomingAnswerJson);
                $ids = [];
                if ($decoded !== null) {
                    $rawIds = $decoded['selected_option_ids'] ?? [];
                    if (!is_array($rawIds)) {
                        throw new HttpException(422, 'Format jawaban pilihan kompleks tidak valid.');
                    }
                    foreach ($rawIds as $rawId) {
                        $id = (int)$rawId;
                        if ($id <= 0 || in_array($id, $ids, true)) {
                            continue;
                        }
                        if (!$optionBelongs($id)) {
                            throw new HttpException(422, 'Pilihan jawaban tidak valid.');
                        }
                        $ids[] = $id;
                    }
                }
                $optionId = null;
                $answerText = null;
                $answerJson = $ids !== [] ? json_encode(['selected_option_ids' => $ids], JSON_UNESCAPED_UNICODE) : null;
            } elseif ($type === 'matching') {
                $decoded = $this->decodeAnswerJson($incomingAnswerJson);
                $pairs = [];
                if ($decoded !== null) {
                    $rawPairs = $decoded['pairs'] ?? [];
                    if (!is_array($rawPairs)) {
                        throw new HttpException(422, 'Format jawaban menjodohkan tidak valid.');
                    }
                    foreach ($rawPairs as $rawId => $matchedText) {
                        $id = (int)$rawId;
                        $text = trim((string)$matchedText);
                        if ($id <= 0 || $text === '') {
                            continue;
                        }
                        if (!$optionBelongs($id)) {
                            throw new HttpException(422, 'Pasangan jawaban tidak valid.');
                        }
                        $pairs[(string)$id] = mb_substr($text, 0, 2000);
                    }
                }
                $optionId = null;
                $answerText = null;
                $answerJson = $pairs !== [] ? json_encode(['pairs' => $pairs], JSON_UNESCAPED_UNICODE) : null;
            } elseif ($type === 'short_answer') {
                $optionId = null;
                $answerJson = null;
                $answerText = $answerText !== null ? mb_substr(trim($answerText), 0, 2000) : null;
            } else {
                // Essay / uraian
                $optionId = null;
                $answerJson = null;
                $answerText = $answerText !== null ? mb_substr(trim($answerText), 0, 20000) : null;
            }

            // Check existing answer to preserve is_doubtful if null
            $existStmt = $this->db->prepare("SELECT selected_option_id, answer_text, answer_json, is_doubtful FROM answers WHERE session_question_id = ?");
            $existStmt->execute([$sessionQuestionId]);
            $existingAnswer = $existStmt->fetch(PDO::FETCH_ASSOC);

            $doubtfulVal = ($isDoubtful !== null) ? ($isDoubtful ? 1 : 0) : ($existingAnswer ? (int)$existingAnswer['is_doubtful'] : 0);

            $save = $this->db->prepare(
                'INSERT INTO answers (session_question_id, selected_option_id, answer_text, answer_json, is_doubtful)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                    selected_option_id = VALUES(selected_option_id),
                    answer_text = VALUES(answer_text),
                    answer_json = VALUES(answer_json),
                    is_doubtful = VALUES(is_doubtful),
                    saved_at = NOW()'
            );
            $save->execute([$sessionQuestionId, $optionId, $answerText, $answerJson, $doubtfulVal]);

            $count = $this->db->prepare(
                'UPDATE exam_sessions SET answered_count = (
                    SELECT COUNT(*) FROM answers a
                    JOIN exam_session_questions sq ON sq.id = a.session_question_id
                    WHERE sq.session_id = ?
                      AND (
                          a.selected_option_id IS NOT NULL
                          OR (a.answer_text IS NOT NULL AND a.answer_text != \'\')
                          OR (a.answer_json IS NOT NULL AND a.answer_json NOT IN (\'{}\', \'[]\'))
                      )
                ) WHERE id = ?'
            );
            $count->execute([$sessionId, $sessionId]);

            $this->db->commit();

            $isAnswered = $optionId !== null
                || ($answerText !== null && $answerText !== '')
                || ($answerJson !== null && $answerJson !== '');

            return [
                'session_question_id' => $sessionQuestionId,
                'is_answered' => $isAnswered,
                'is_doubtful' => (bool)$doubtfulVal,
                'saved_at' => date('c'),
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function decodeAnswerJson(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            throw new HttpException(422, 'Format jawaban tidak valid.');
        }

        return $decoded;
    }

    public function toggleDoubtful(int $sessionId, int $studentId, int $sessionQuestionId): bool
    {
        $this->db->beginTransaction();
        try {
            $lock = $this->db->prepare("SELECT id FROM exam_sessions WHERE id=? AND student_id=? AND status='in_progress' AND ends_at>NOW() FOR UPDATE");
            $lock->execute([$sessionId, $studentId]);
            if (!$lock->fetchColumn()) {
                throw new HttpException(409, 'Sesi ujian tidak aktif atau waktu telah habis.');
            }

            $qStmt = $this->db->prepare('SELECT sq.id FROM exam_session_questions sq WHERE sq.id=? AND sq.session_id=?');
            $qStmt->execute([$sessionQuestionId, $sessionId]);
            if (!$qStmt->fetchColumn()) {
                throw new HttpException(404, 'Nomor soal tidak ditemukan.');
            }

            $save = $this->db->prepare(
                'INSERT INTO answers (session_question_id, is_doubtful)
                 VALUES (?, 1)
                 ON DUPLICATE KEY UPDATE
                    is_doubtful = IF(is_doubtful = 1, 0, 1),
                    saved_at = NOW()'
            );
            $save->execute([$sessionQuestionId]);

            $statusStmt = $this->db->prepare('SELECT is_doubtful FROM answers WHERE session_question_id = ?');
            $statusStmt->execute([$sessionQuestionId]);
            $val = (bool)$statusStmt->fetchColumn();

            $this->db->commit();
            return $val;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function finish(int $sessionId, int $studentId, bool $expired = false): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM exam_sessions WHERE id=? AND student_id=? FOR UPDATE');
            $stmt->execute([$sessionId, $studentId]);
            $session = $stmt->fetch();
            if (!$session) {
                throw new HttpException(404, 'Sesi tidak ditemukan.');
            }

            if ($session['status'] !== 'in_progress') {
                $this->db->commit();
                return [
                    'status' => $session['status'],
                    'score' => (float)$session['score'],
                    'max_score' => (float)$session['max_score'],
                    'correct_count' => (int)$session['correct_count'],
                    'pending_essay_count' => (int)($session['pending_essay_count'] ?? 0),
                    'already_finished' => true,
                ];
            }

            $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
            if (!$expired && $now < new DateTimeImmutable($session['ends_at'], new DateTimeZone('Asia/Jakarta'))) {
                $status = 'submitted';
            } else {
                $status = 'expired';
            }

            // Nilai otomatis untuk semua tipe (pilihan ganda, kompleks, benar/salah,
            // menjodohkan, isian singkat). Esai tetap menunggu koreksi manual.
            $graded = $this->grader()->recalculateSessionScore($sessionId);

            $update = $this->db->prepare('UPDATE exam_sessions SET status=?, submitted_at=? WHERE id=?');
            $update->execute([$status, $now->format('Y-m-d H:i:s'), $sessionId]);

            $this->db->commit();
            return [
                'status' => $status,
                'score' => (float)$graded['score'],
                'max_score' => (float)$graded['max_score'],
                'correct_count' => (int)$graded['correct_count'],
                'pending_essay_count' => (int)($graded['pending_essay_count'] ?? 0),
                'already_finished' => false,
            ];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Tukang jadwal: akhiri semua sesi in_progress yang waktu-nya sudah lewat.
     * Dipanggil dari `php bin/console schedule` (cron) sehingga laporan dan
     * monitoring tidak lagi menunggu siswa/guru menyentuh sesi lebih dulu.
     * Idempoten: finish() aman dipanggil dua kali untuk sesi yang sama.
     */
    public function expireDueSessions(int $limit = 200): int
    {
        $stmt = $this->db->prepare(
            'SELECT id, student_id FROM exam_sessions
             WHERE status = \'in_progress\' AND ends_at <= NOW()
             ORDER BY ends_at ASC
             LIMIT ' . max(1, $limit)
        );
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        $expired = 0;
        foreach ($rows as $row) {
            try {
                $this->finish((int)$row['id'], (int)$row['student_id'], true);
                $expired++;
            } catch (\Throwable $e) {
                Logger::error('schedule.expire_session_failed', [
                    'session_id' => (int)$row['id'],
                    'message' => $e->getMessage(),
                ]);
            }
        }

        return $expired;
    }

    public function getResultSummary(int $sessionId, int $studentId): array    {
        $stmt = $this->db->prepare(
                    "SELECT s.id, s.exam_id, s.status, s.started_at, s.submitted_at, s.score, s.max_score,
                    s.correct_count, s.answered_count, s.pending_essay_count, s.proctor_notes,
                    e.title AS exam_title, e.instructions, e.duration_minutes, e.show_result, e.show_explanation,
                    sub.name AS subject_name, sub.code AS subject_code,
                    (SELECT COUNT(*) FROM exam_session_questions sq WHERE sq.session_id = s.id) AS total_questions
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             WHERE s.id = ? AND s.student_id = ?"
        );
        $stmt->execute([$sessionId, $studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            throw new HttpException(404, 'Sesi tidak ditemukan.');
        }

        return $row;
    }

    private function assertOwnedActiveSession(int $sessionId, int $studentId): void
    {
        $stmt = $this->db->prepare("SELECT id FROM exam_sessions WHERE id=? AND student_id=? AND status='in_progress' AND ends_at>NOW()");
        $stmt->execute([$sessionId, $studentId]);
        if (!$stmt->fetchColumn()) {
            throw new HttpException(409, 'Sesi ujian tidak aktif atau waktu telah habis.');
        }
    }

    /**
     * Randomize questions within fixed question-type groups so PG stays first,
     * followed by complex/true-false/matching, and essay last.
     * question_limit dibagi antar tipe tanpa mengubah urutan tipe.
     */
    private function shuffleByQuestionType(array $pool, int $questionLimit = 0): array
    {
        $typeOrder = [
            'single_choice' => 1,
            'multiple_choice' => 2,
            'true_false' => 3,
            'matching' => 4,
            'essay' => 5,
        ];

        $groups = [];
        foreach ($pool as $item) {
            $type = (string)($item['question_type'] ?? 'single_choice');
            $groups[$type][] = $item;
        }

        uksort($groups, static function (string $a, string $b) use ($typeOrder): int {
            $rankA = $typeOrder[$a] ?? 99;
            $rankB = $typeOrder[$b] ?? 99;
            return $rankA <=> $rankB ?: strcmp($a, $b);
        });

        foreach ($groups as &$items) {
            shuffle($items);
        }
        unset($items);

        // Terapkan kuota hanya bila memang memotong sebagian soal.
        if ($questionLimit > 0 && $questionLimit < count($pool)) {
            $limits = $this->distributeQuestionLimit(array_map('count', $groups), $questionLimit);
            foreach ($groups as $type => &$items) {
                $items = array_slice($items, 0, $limits[$type]);
            }
            unset($items);
        }

        $result = [];
        foreach ($groups as $items) {
            foreach ($items as $item) {
                $result[] = $item;
            }
        }

        return $result;
    }

    /**
     * Bagi question_limit ke tiap tipe soal. Jumlah soal tiap tipe tidak pernah
     * dilampaui dan totalnya tepat sebesar kuota. Setiap tipe dimulai dengan
     * 1 soal (selama kuota mencukupi); sisa kuota dibagi sesuai kapasitas.
     *
     * @param array<string, int> $counts Jumlah soal per tipe, sudah terurut.
     * @return array<string, int>
     */
    private function distributeQuestionLimit(array $counts, int $limit): array
    {
        $limits = array_fill_keys(array_keys($counts), 0);
        $types = array_keys($counts);
        $typeCount = count($types);
        $total = array_sum($counts);

        if ($limit <= 0 || $total <= 0) {
            return $limits;
        }
        if ($limit >= $total) {
            return $counts;
        }

        // Kuota lebih kecil dari jumlah tipe: tipe terdepan yang mendapat soal.
        if ($limit <= $typeCount) {
            foreach (array_slice($types, 0, $limit) as $type) {
                $limits[$type] = 1;
            }
            return $limits;
        }

        $remaining = $limit - $typeCount;
        $capacity = [];
        foreach ($types as $type) {
            $limits[$type] = 1;
            $capacity[$type] = $counts[$type] - 1;
        }

        // Sisa kuota dibagi proporsional terhadap kapasitas tiap tipe.
        $capacityTotal = array_sum($capacity);
        $quota = [];
        foreach ($types as $type) {
            $quota[$type] = $capacityTotal > 0
                ? $remaining * $capacity[$type] / $capacityTotal
                : 0.0;
        }

        // Bagikan sisa satu per satu ke kuota terbesar yang masih punya ruang.
        // Seri dimenangkan tipe terdahulu agar hasil tetap deterministik.
        while ($remaining > 0) {
            $chosen = null;
            foreach ($types as $type) {
                if ($limits[$type] >= $counts[$type]) {
                    continue;
                }
                if ($chosen === null || $quota[$type] > $quota[$chosen]) {
                    $chosen = $type;
                }
            }
            if ($chosen === null) {
                break;
            }
            $limits[$chosen]++;
            $quota[$chosen] -= 1.0;
            $remaining--;
        }

        return $limits;
    }
}
