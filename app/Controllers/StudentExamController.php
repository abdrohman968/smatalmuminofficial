<?php

declare(strict_types=1);

namespace App\Controllers;

use PDO;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Services\ExamService;
use App\Services\CheatEventService;
use App\Services\ProctorShotService;
use App\Services\TokenAttemptLimiter;
use App\Core\RateLimiter;
use RuntimeException;

final class StudentExamController
{
    public function __construct(
        private PDO $db,
        private ExamService $exams,
        private CheatEventService $events,
        private TokenAttemptLimiter $tokenAttempts
    ) {}

    /**
     * Kamera pengawasan: terima snapshot berkala dari browser siswa.
     * Validasi isi file di server (jangan percaya mime dari klien).
     */
    public function proctorShot(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN'));
        $studentId = $this->studentId((int)$user['id']);
        $sid = (int)$sessionId;

        // Maksimal 1 snapshot per 20 detik per sesi (anti spam).
        // Guard enabled() menyamakan perilaku dengan pembatas laju lain agar
        // rangkaian tes tidak saling memblokir via file counter.
        if (RateLimiter::enabled()) {
            if (RateLimiter::tooManyAttempts("proctor_shot_{$sid}", 1)) {
                Response::json(['ok' => false, 'message' => 'Terlalu sering.'], 429);
            }
            RateLimiter::hit("proctor_shot_{$sid}", 20);
        }

        $file = $request->file('shot');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || ($file['size'] ?? 0) <= 0 || (int)$file['size'] > 2 * 1024 * 1024) {
            Response::json(['ok' => false, 'message' => 'Snapshot tidak valid.'], 422);
        }

        $info = @getimagesize($file['tmp_name']);
        $ext = match ($info['mime'] ?? '') {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };
        if ($ext === null) {
            Response::json(['ok' => false, 'message' => 'Format gambar tidak didukung.'], 422);
        }

        $service = new ProctorShotService($this->db);
        try {
            $id = $service->save($sid, $studentId, (string)file_get_contents($file['tmp_name']), $ext);
        } catch (RuntimeException $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 409);
        }

        Response::json(['ok' => true, 'id' => $id]);
    }

    public function dashboard(): void
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);

        $profile = $this->profile($studentId);
        $exams = $this->examList($studentId);

        $completed = 0;
        $scoreSum = 0.0;
        $scoreCount = 0;
        $available = 0;
        foreach ($exams as $exam) {
            $status = $exam['session_status'] ?? null;
            if (in_array($status, ['submitted', 'expired'], true)) {
                $completed++;
                if ($exam['score'] !== null && $exam['max_score'] !== null && (float)$exam['max_score'] > 0) {
                    $scoreSum += ((float)$exam['score'] / (float)$exam['max_score']) * 100;
                    $scoreCount++;
                }
            } elseif (!in_array($status, ['in_progress', 'cancelled'], true)) {
                $available++;
            }
        }

        Response::view('student/dashboard', [
            'user' => $user,
            'profile' => $profile,
            'exams' => $exams,
            'stats' => [
                'available' => $available,
                'completed' => $completed,
                'average' => $scoreCount > 0 ? round($scoreSum / $scoreCount, 1) : 0.0,
            ],
            'csrf' => Csrf::token(),
        ]);
    }

    public function exams(): void
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);

        Response::view('student/exams', [
            'user' => $user,
            'profile' => $this->profile($studentId),
            'exams' => $this->examList($studentId),
            'csrf' => Csrf::token(),
        ]);
    }

    public function history(): void
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);

        $stmt = $this->db->prepare(
            "SELECT s.id AS session_id, s.status, s.score, s.max_score, s.submitted_at, s.started_at,
                    e.title AS exam_title, e.show_result, e.is_practice, sub.name AS subject_name, sub.code AS subject_code,
                    c.name AS class_name, m.name AS major_name
             FROM exam_sessions s
             JOIN exams e ON e.id = s.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             JOIN students st ON st.id = s.student_id
             LEFT JOIN classes c ON c.id = st.class_id
             LEFT JOIN majors m ON m.id = c.major_id
             WHERE s.student_id = ? AND s.status IN ('submitted', 'expired')
             ORDER BY COALESCE(s.submitted_at, s.started_at) DESC, s.id DESC"
        );
        $stmt->execute([$studentId]);

        Response::view('student/history', [
            'user' => $user,
            'profile' => $this->profile($studentId),
            'history' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'csrf' => Csrf::token(),
        ]);
    }

    private function profile(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT st.id, st.student_number, st.nisn, st.gender,
                    u.full_name, u.username, u.photo_path, u.bio,
                    c.name AS class_name, m.name AS major_name
             FROM students st
             JOIN users u ON u.id = st.user_id
             LEFT JOIN classes c ON c.id = st.class_id
             LEFT JOIN majors m ON m.id = c.major_id
             WHERE st.id = ?"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
    }

    private function examList(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT e.id, e.title, e.instructions, sub.name AS subject_name, sub.code AS subject_code,
                    e.opens_at, e.closes_at, e.duration_minutes, e.max_attempts, e.is_practice,
                    e.late_tolerance_minutes,
                    s.id AS session_id, s.status AS session_status, s.score, s.max_score, s.submitted_at,
                    e.show_result,
                    (SELECT COUNT(*) FROM exam_sessions fs WHERE fs.exam_id = e.id AND fs.student_id = st.id AND fs.status IN ('submitted','expired')) AS finished_count,
                    UNIX_TIMESTAMP(e.opens_at) AS opens_epoch,
                    UNIX_TIMESTAMP(DATE_ADD(e.closes_at, INTERVAL e.late_tolerance_minutes MINUTE)) AS closes_epoch,
                    UNIX_TIMESTAMP() AS now_epoch
             FROM students st
             JOIN exam_classes ec ON ec.class_id = st.class_id
             JOIN exams e ON e.id = ec.exam_id
             JOIN subjects sub ON sub.id = e.subject_id
             LEFT JOIN exam_sessions s ON s.id = (
                 SELECT MAX(s2.id) FROM exam_sessions s2 WHERE s2.exam_id = e.id AND s2.student_id = st.id
             )
             WHERE st.id = ? AND e.status = 'published'
             ORDER BY e.opens_at ASC, e.id DESC"
        );
        $stmt->execute([$studentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function showExam(Request $request, string $sessionId): void
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);
        $state = $this->exams->sessionState((int)$sessionId, $studentId);

        if ($state['status'] !== 'in_progress') {
            Response::redirect('/student/exam/' . (int)$sessionId . '/result');
        }

        Response::view('student/exam', [
            'user' => $user,
            'state' => $state,
            'questions' => $this->exams->questionsForStudent((int)$sessionId, $studentId),
            'csrf' => Csrf::token(),
            'sessionId' => (int)$sessionId,
        ]);
    }

    public function showResult(Request $request, string $sessionId): void
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);
        $summary = $this->exams->getResultSummary((int)$sessionId, $studentId);

        Response::view('student/result', [
            'user' => $user,
            'summary' => $summary,
            'csrf' => Csrf::token(),
        ]);
    }

    public function start(Request $request, string $examId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN') ?? $request->input('_csrf'));
        $studentId = $this->studentId((int)$user['id']);

        $token = (string)$request->input('token', '');
        $this->tokenAttempts->guard($studentId, (int)$examId);

        try {
            $result = $this->exams->startOrResume(
                $studentId,
                (int)$examId,
                $token,
                $request->ip(),
                $request->userAgent()
            );
        } catch (HttpException $e) {
            if ($e->statusCode === 422 && stripos($e->getMessage(), 'token') !== false) {
                $this->tokenAttempts->rememberFailure($studentId, (int)$examId);
            }
            throw $e;
        }
        $this->tokenAttempts->clear($studentId, (int)$examId);

        Response::json([
            'ok' => true,
            'session' => $result,
            'redirect' => '/student/exam/' . $result['id'],
        ]);
    }

    public function state(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);

        // Setiap sinkronisasi status juga berfungsi sebagai heartbeat pengawasan
        $this->events->recordHeartbeat((int)$sessionId, $studentId);

        Response::json([
            'ok' => true,
            'state' => $this->exams->sessionState((int)$sessionId, $studentId),
        ]);
    }

    public function answer(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN'));
        $studentId = $this->studentId((int)$user['id']);

        $sessionQuestionId = (int)$request->input('session_question_id');
        $optionId = $request->input('selected_option_id') !== null && $request->input('selected_option_id') !== '' ? (int)$request->input('selected_option_id') : null;
        $answerText = $request->input('answer_text') !== null ? (string)$request->input('answer_text') : null;
        $isDoubtful = $request->input('is_doubtful') !== null ? (int)$request->input('is_doubtful') : null;

        $rawAnswerJson = $request->input('answer_json');
        $answerJson = null;
        if (is_array($rawAnswerJson)) {
            $answerJson = json_encode($rawAnswerJson, JSON_UNESCAPED_UNICODE);
        } elseif (is_string($rawAnswerJson) && trim($rawAnswerJson) !== '') {
            $answerJson = $rawAnswerJson;
        }

        $result = $this->exams->saveAnswer((int)$sessionId, $studentId, $sessionQuestionId, $optionId, $answerText, $isDoubtful, $answerJson);
        Response::json(['ok' => true, 'result' => $result]);
    }

    public function doubtful(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN'));
        $studentId = $this->studentId((int)$user['id']);

        $sessionQuestionId = (int)$request->input('session_question_id');
        $isDoubtful = $this->exams->toggleDoubtful((int)$sessionId, $studentId, $sessionQuestionId);

        Response::json(['ok' => true, 'is_doubtful' => $isDoubtful]);
    }

    public function event(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN'));
        $studentId = $this->studentId((int)$user['id']);

        $details = $request->input('details', []);
        $warnings = $this->events->record((int)$sessionId, $studentId, (string)$request->input('event_type', ''), is_array($details) ? $details : []);
        Response::json(['ok' => true, 'warning_count' => $warnings]);
    }

    public function finish(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN'));
        $studentId = $this->studentId((int)$user['id']);

        $result = $this->exams->finish((int)$sessionId, $studentId);
        Response::json(['ok' => true, 'result' => $result, 'redirect' => '/student/exam/' . (int)$sessionId . '/result']);
    }

    private function studentId(int $userId): int
    {
        $stmt = $this->db->prepare('SELECT id FROM students WHERE user_id=?');
        $stmt->execute([$userId]);
        $id = $stmt->fetchColumn();
        if (!$id) {
            throw new HttpException(403, 'Profil siswa tidak ditemukan.');
        }
        return (int)$id;
    }
}
