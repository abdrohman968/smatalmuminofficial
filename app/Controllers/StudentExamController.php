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
use App\Repositories\PostRepository;
use App\Repositories\TasmiRepository;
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

        $this->assertDeviceBinding($request, $sid, $studentId);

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

        $tasmiSchedules = [];
        try {
            $classId = isset($profile['class_id']) && $profile['class_id'] !== null ? (int)$profile['class_id'] : null;
            $tasmiSchedules = (new TasmiRepository($this->db))->upcomingForStudent($classId, 5, 'ujian');
        } catch (\Throwable) {
            $tasmiSchedules = [];
        }

        $completed = 0;
        $scoreSum = 0.0;
        $scoreCount = 0;
        $available = 0;
        $subjects = [];
        $chartPoints = [];
        foreach ($exams as $exam) {
            $subName = trim((string)($exam['subject_name'] ?? ''));
            if ($subName !== '') {
                $subjects[$subName] = true;
            }
            $status = $exam['session_status'] ?? null;
            $isReleased = (int)($exam['show_result'] ?? 0) === 1 || (int)($exam['is_practice'] ?? 0) === 1;
            if (in_array($status, ['submitted', 'expired'], true)) {
                $completed++;
                if ($isReleased && $exam['score'] !== null && $exam['max_score'] !== null && (float)$exam['max_score'] > 0) {
                    $pct = round(((float)$exam['score'] / (float)$exam['max_score']) * 100, 1);
                    $scoreSum += $pct;
                    $scoreCount++;
                    $chartPoints[] = [
                        'label' => (string)($exam['subject_code'] ?: $exam['subject_name']),
                        'title' => (string)$exam['title'],
                        'value' => $pct,
                    ];
                }
            } elseif (!in_array($status, ['in_progress', 'cancelled'], true)) {
                $available++;
            }
        }

        $announcements = [];
        try {
            $announcements = (new PostRepository($this->db))->latest('announcement', 3);
        } catch (\Throwable) {
            $announcements = [];
        }

        Response::view('student/dashboard', [
            'user' => $user,
            'profile' => $profile,
            'exams' => $exams,
            'announcements' => $announcements,
            'tasmiSchedules' => $tasmiSchedules,
            'chartPoints' => array_slice($chartPoints, -6),
            'stats' => [
                'available' => $available,
                'completed' => $completed,
                'subjects' => count($subjects),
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

    public function profilePage(): void
    {
        $user = Auth::requireRole('student');
        $studentId = $this->studentId((int)$user['id']);

        Response::view('student/profile', [
            'user' => $user,
            'profile' => $this->profile($studentId),
            'csrf' => Csrf::token(),
        ]);
    }

    public function updateProfilePhoto(Request $request): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->csrfToken());

        $file = $request->file('photo');
        if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $_SESSION['flash_error'] = 'Pilih file foto terlebih dahulu.';
            Response::redirect('/student/profile');
        }
        if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
            $_SESSION['flash_error'] = 'Ukuran foto maksimal 2 MB.';
            Response::redirect('/student/profile');
        }
        if (PHP_SAPI !== 'cli' && !is_uploaded_file((string)$file['tmp_name'])) {
            $_SESSION['flash_error'] = 'File foto tidak valid.';
            Response::redirect('/student/profile');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string)$file['tmp_name']);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($allowed[$mime])) {
            $_SESSION['flash_error'] = 'Format foto harus JPG, PNG, atau WEBP.';
            Response::redirect('/student/profile');
        }

        $dir = (defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2)) . '/storage/uploads/avatars';
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            $_SESSION['flash_error'] = 'Folder penyimpanan foto tidak tersedia.';
            Response::redirect('/student/profile');
        }

        $currentStmt = $this->db->prepare('SELECT photo_path FROM users WHERE id = ?');
        $currentStmt->execute([(int)$user['id']]);
        $oldPhoto = (string)$currentStmt->fetchColumn();

        $name = 'a_' . bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
        $target = $dir . DIRECTORY_SEPARATOR . $name;
        $moved = PHP_SAPI === 'cli'
            ? copy((string)$file['tmp_name'], $target)
            : move_uploaded_file((string)$file['tmp_name'], $target);

        if (!$moved) {
            $_SESSION['flash_error'] = 'Gagal menyimpan foto profil.';
            Response::redirect('/student/profile');
        }

        try {
            \App\Core\ImageCompressor::optimize($target, $target, 800, 85);
        } catch (\Throwable) {
        }

        if ($oldPhoto !== '' && str_starts_with($oldPhoto, '/media/avatar/')) {
            $oldName = basename($oldPhoto);
            if ($oldName !== '' && $oldName !== $name) {
                $oldFile = $dir . DIRECTORY_SEPARATOR . $oldName;
                if (is_file($oldFile)) {
                    @unlink($oldFile);
                }
            }
        }

        $newPhoto = '/media/avatar/' . $name;
        $upd = $this->db->prepare('UPDATE users SET photo_path = ?, updated_at = CURRENT_TIMESTAMP WHERE id = ?');
        $upd->execute([$newPhoto, (int)$user['id']]);

        if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
            $_SESSION['user']['photo_path'] = $newPhoto;
        }

        $_SESSION['flash_success'] = 'Foto profil berhasil diperbarui.';
        Response::redirect('/student/profile');
    }

    private function profile(int $studentId): array
    {
        $stmt = $this->db->prepare(
            "SELECT st.id, st.class_id, st.student_number, st.nisn, st.gender,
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

        // Jangan tampilkan ringkasan "ujian selesai" saat sesi masih berjalan.
        if (($summary['status'] ?? '') === 'in_progress') {
            Response::redirect('/student/exam/' . (int)$sessionId);
        }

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
                $request->userAgent(),
                $this->deviceId($request)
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

        $this->assertDeviceBinding($request, (int)$sessionId, $studentId);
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

        $this->assertDeviceBinding($request, (int)$sessionId, $studentId);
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

        $this->assertDeviceBinding($request, (int)$sessionId, $studentId);
        $sessionQuestionId = (int)$request->input('session_question_id');
        $isDoubtful = $this->exams->toggleDoubtful((int)$sessionId, $studentId, $sessionQuestionId);

        Response::json(['ok' => true, 'is_doubtful' => $isDoubtful]);
    }

    public function event(Request $request, string $sessionId): never
    {
        $user = Auth::requireRole('student');
        Csrf::verify($request->header('X-CSRF-TOKEN'));
        $studentId = $this->studentId((int)$user['id']);

        $this->assertDeviceBinding($request, (int)$sessionId, $studentId);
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

    /**
     * Token perangkat dikirim lewat header X-Device-Id (API) atau cookie
     * cbt_device_id (pemuatan halaman). Sesi lama tanpa device_token tidak
     * dikunci agar ujian yang sedang berjalan tidak terputus saat deploy.
     */
    private function deviceId(Request $request): string
    {
        $id = trim((string)$request->header('X-Device-Id'));
        if ($id === '') {
            $id = trim((string)$request->input('device_id', ''));
        }
        if ($id === '') {
            $id = trim((string)($_COOKIE['cbt_device_id'] ?? ''));
        }
        return mb_substr($id, 0, 128);
    }

    private function assertDeviceBinding(Request $request, int $sessionId, int $studentId): void
    {
        $stmt = $this->db->prepare('SELECT device_token FROM exam_sessions WHERE id = ? AND student_id = ?');
        $stmt->execute([$sessionId, $studentId]);
        $stored = (string)$stmt->fetchColumn();
        if ($stored === '') {
            return;
        }

        $deviceId = $this->deviceId($request);
        if ($deviceId === '' || !hash_equals($stored, hash('sha256', $deviceId))) {
            throw new HttpException(409, 'Sesi ini terikat pada perangkat lain. Minta pengawas mereset sesi untuk berpindah perangkat.');
        }
    }
}
