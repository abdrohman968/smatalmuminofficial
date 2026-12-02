<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\HttpException;
use PDO;

final class MonitoringWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private int $examId;
    private int $sessionId;
    private string $csrf = 'monitoring-test-csrf';
    private ?int $teacherUserId = null;
    private ?int $teacherId = null;
    private ?int $scopeSubjectId = null;
    /** @var int[] Siswa tambahan untuk pengujian scope guru. */
    private array $extraStudentIds = [];
    /** @var int[] User siswa tambahan untuk pengujian scope guru. */
    private array $extraUserIds = [];
    /** @var int[] Guru tambahan untuk pengujian scope. */
    private array $extraTeacherIds = [];
    /** @var int[] Ujian tambahan untuk pengujian filter. */
    private array $extraExamIds = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $studentId = (int)$this->db->query("SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} AND u.is_active = 1 LIMIT 1")->fetchColumn();
        if ($studentId <= 0) {
            $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
            $classId = (int)$this->db->query("SELECT class_id FROM students WHERE id = {$studentId}")->fetchColumn();
        }

        // Create published exam
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, 'Monitoring Web Route Exam', '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published')");
        $stmt->execute([$subId, $admin['id']]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);

        // Create session
        $sStmt = $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))");
        $sStmt->execute([$this->examId, $studentId]);
        $this->sessionId = (int)$this->db->lastInsertId();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'name' => $admin['full_name'],
            'role' => $admin['role'],
        ];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
        Response::$lastJsonData = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        foreach ($this->extraExamIds as $examId) {
            $this->db->prepare('DELETE FROM exam_sessions WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
        }
        $this->extraExamIds = [];
        $this->db->prepare("DELETE FROM exam_sessions WHERE exam_id = ?")->execute([$this->examId]);
        $this->db->prepare("DELETE FROM exam_classes WHERE exam_id = ?")->execute([$this->examId]);
        $this->db->prepare("DELETE FROM exams WHERE id = ?")->execute([$this->examId]);
        foreach ($this->extraStudentIds as $studentId) {
            $this->db->prepare('DELETE FROM students WHERE id = ?')->execute([$studentId]);
        }
        foreach ($this->extraTeacherIds as $teacherId) {
            $this->db->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$teacherId]);
            $this->db->prepare('DELETE FROM teachers WHERE id = ?')->execute([$teacherId]);
        }
        foreach ($this->extraUserIds as $userId) {
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
        $this->extraStudentIds = [];
        $this->extraUserIds = [];
        $this->extraTeacherIds = [];
        if ($this->teacherUserId !== null) {
            $this->db->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$this->teacherId]);
            $this->db->prepare('DELETE FROM teachers WHERE id = ?')->execute([$this->teacherId]);
            $this->db->prepare('DELETE FROM activity_logs WHERE user_id = ?')->execute([$this->teacherUserId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$this->teacherUserId]);
        }
        if ($this->scopeSubjectId !== null) {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$this->scopeSubjectId]);
        }

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['last_activity'], $_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    private function post(string $path, array $body = []): void
    {
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }
    }

    private function hardResetMarker(): int
    {
        return (int)$this->db->query(
            "SELECT COALESCE(MAX(id), 0) FROM activity_logs
             WHERE action = 'monitoring.reset_hard'
               AND entity_type = 'exam_sessions'
               AND entity_id = {$this->sessionId}"
        )->fetchColumn();
    }

    private function sessionUserId(): int
    {
        $stmt = $this->db->prepare(
            'SELECT st.user_id FROM exam_sessions s JOIN students st ON st.id = s.student_id WHERE s.id = ?'
        );
        $stmt->execute([$this->sessionId]);
        return (int)$stmt->fetchColumn();
    }

    private function addAnsweredSnapshot(int $sessionId): void
    {
        $questionId = (int)$this->db->query('SELECT id FROM questions LIMIT 1')->fetchColumn();
        $this->db->prepare(
            "INSERT INTO exam_session_questions (session_id, question_id, display_order, points, question_type_snapshot, question_text_snapshot)
             VALUES (?, ?, 1, 10.00, 'essay', 'Soal uji reset Monitoring')"
        )->execute([$sessionId, $questionId]);
        $sessionQuestionId = (int)$this->db->lastInsertId();
        $this->db->prepare(
            "INSERT INTO answers (session_question_id, answer_text, is_correct, awarded_points)
             VALUES (?, 'Jawaban uji reset', 1, 10.00)"
        )->execute([$sessionQuestionId]);
    }

    private function getJson(string $path): array
    {
        Response::$lastJsonData = null;
        try {
            $this->router->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $path]));
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }

        return (array)Response::$lastJsonData;
    }

    public function testRendersLiveMonitoringDashboard(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/monitoring"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Live Monitoring:', $output);
        $this->assertStringContainsString('Sedang Mengerjakan', $output);
        $this->assertStringContainsString('participantTableBody', $output);
    }

    public function testMainMonitoringPageOwnsSessionActionsAndSpecialModals(): void
    {
        $studentName = (string)$this->db->query(
            "SELECT u.full_name FROM exam_sessions s
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             WHERE s.id = {$this->sessionId}"
        )->fetchColumn();

        ob_start();
        $this->router->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/monitoring?search=' . urlencode($studentName)],
            ['search' => $studentName]
        ));
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Batalkan Sesi', $output);
        $this->assertStringContainsString('Kronologi Integritas', $output);
        $this->assertStringContainsString('Kamera Pengawas', $output);
        $this->assertStringContainsString('id="integrityModal"', $output);
        $this->assertStringContainsString('id="cameraModal"', $output);
        $this->assertStringContainsString('openTerminateModal(', $output);
    }

    public function testCancelledSessionShowsLockedResultPageForStudent(): void
    {
        $userId = $this->sessionUserId();
        $this->db->prepare(
            "UPDATE exam_sessions SET status = 'cancelled', proctor_notes = '[Dibatalkan]: Terindikasi kecurangan' WHERE id = ?"
        )->execute([$this->sessionId]);

        $_SESSION['user'] = [
            'id' => $userId,
            'username' => 'siswa-cancelled',
            'name' => 'Siswa Dibatalkan',
            'role' => 'student',
            'login_marker' => null,
        ];
        $_SESSION['last_activity'] = time();

        ob_start();
        $this->router->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/student/exam/{$this->sessionId}/result"]
        ));
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Sesi Dibatalkan Pengawas', $output);
        $this->assertStringContainsString('Sesi Ujian Dihentikan', $output);
        $this->assertStringContainsString('Terindikasi kecurangan', $output);
        $this->assertStringNotContainsString('Jawaban Terkirim', $output);
    }

    public function testExamMonitoringDetailMarksMonitoringMenuActiveAndRendersEventsSafely(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/monitoring"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertMatchesRegularExpression('/href="\/admin\/monitoring" class="nav-subitem active"/', $output);
        $this->assertStringNotContainsString('href="/admin/exams" class="nav-subitem active"', $output);

        $source = (string)file_get_contents(dirname(__DIR__, 2) . '/app/Views/admin/monitoring/show.php');
        $this->assertStringNotContainsString('tr.innerHTML', $source);
        $this->assertStringContainsString('appendIntegrityCell', $source);
        $this->assertStringContainsString('target.textContent', $source);
        // Aksi sesi dipusatkan di halaman utama Monitoring; live view tidak
        // boleh menduplikasi tombol reset/tambah waktu/batalkan/kamera.
        $this->assertStringNotContainsString('openTerminateModal', $source);
        $this->assertStringNotContainsString('openAddTimeModal', $source);
        $this->assertStringNotContainsString('openResetLoginModal', $source);
        $this->assertStringNotContainsString('openHardResetModal', $source);
        $this->assertStringNotContainsString('openCameraModal', $source);
    }

    public function testMonitoringEncodesParticipantNameAsJsLiteral(): void
    {
        $stmt = $this->db->prepare(
            "SELECT u.id, u.full_name FROM exam_sessions s
             JOIN students st ON st.id = s.student_id
             JOIN users u ON u.id = st.user_id
             WHERE s.id = ?"
        );
        $stmt->execute([$this->sessionId]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($user);

        $specialName = "Siswa O'Neil\nBarisDua";
        $this->db->prepare('UPDATE users SET full_name = ? WHERE id = ?')
            ->execute([$specialName, (int)$user['id']]);

        try {
            ob_start();
            $request = new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/monitoring?search=' . urlencode($specialName)],
                ['search' => $specialName]
            );
            $this->router->dispatch($request);
            $output = (string)ob_get_clean();

            $this->assertStringContainsString('Siswa O\u0027Neil\\nBarisDua', $output);
            $this->assertStringNotContainsString($specialName, $output);
        } finally {
            $this->db->prepare('UPDATE users SET full_name = ? WHERE id = ?')
                ->execute([(string)$user['full_name'], (int)$user['id']]);
        }
    }

    public function testTeacherCanResetSelectedSessionWithinOwnSubjectScope(): void
    {
        // Subject scope id sengaja dibuat berbeda dari session id agar bug urutan
        // parameter (scope id mengikat placeholder session_ids) tidak lolos.
        $subjectCode = 'MON-SCOPE-' . substr(uniqid(), -8);
        $this->db->prepare("INSERT INTO subjects (code, name, is_active) VALUES (?, 'Mata Pelajaran Scope Monitoring', 1)")
            ->execute([$subjectCode]);
        $this->scopeSubjectId = (int)$this->db->lastInsertId();
        $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$this->scopeSubjectId, $this->examId]);
        $this->assertNotSame($this->scopeSubjectId, $this->sessionId);

        $username = 'monitor_scope_' . substr(uniqid(), -8);
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Guru Scope Monitoring', 'teacher', 1)")
            ->execute([$username]);
        $this->teacherUserId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')
            ->execute([$this->teacherUserId, 'MON-' . substr((string)time(), -8)]);
        $this->teacherId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)')
            ->execute([$this->teacherId, $this->scopeSubjectId]);

        $this->db->prepare("UPDATE exam_sessions SET status = 'expired' WHERE id = ?")->execute([$this->sessionId]);

        $_SESSION['user'] = [
            'id' => $this->teacherUserId,
            'username' => $username,
            'name' => 'Guru Scope Monitoring',
            'role' => 'teacher',
        ];

        $this->post('/admin/monitoring/reset-selected', ['session_ids' => (string)$this->sessionId]);

        $this->assertSame('/admin/monitoring', Response::$lastRedirect);
        $status = $this->db->query("SELECT status FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn();
        $this->assertSame('in_progress', $status);
        $this->assertStringContainsString('1 sesi diaktifkan ulang', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testPollReturnsMetricsOnly(): void
    {
        $data = $this->getJson("/api/monitoring/exams/{$this->examId}/poll");

        $this->assertTrue($data['ok']);
        $this->assertArrayHasKey('metrics', $data);
        $this->assertArrayNotHasKey('participants', $data);
        $this->assertArrayNotHasKey('pagination', $data);
        $this->assertArrayHasKey('server_time', $data);
    }

    public function testResetSelectedRejectsMalformedIds(): void
    {
        $this->db->prepare("UPDATE exam_sessions SET status = 'expired' WHERE id = ?")->execute([$this->sessionId]);
        $_SESSION['flash_success'] = null;

        $this->post('/admin/monitoring/reset-selected', ['session_ids' => 'abc,0,-1']);

        $this->assertStringContainsString('Pilih minimal satu sesi', (string)($_SESSION['flash_error'] ?? ''));
        $status = $this->db->query("SELECT status FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn();
        $this->assertSame('expired', $status);
    }

    public function testResetSelectedRejectsMoreThan200Ids(): void
    {
        $ids = [];
        for ($i = 1; $i <= 201; $i++) {
            $ids[] = (string)$i;
        }
        $_SESSION['flash_success'] = null;

        $this->post('/admin/monitoring/reset-selected', ['session_ids' => implode(',', $ids)]);

        $this->assertStringContainsString('Maksimal 200 sesi', (string)($_SESSION['flash_error'] ?? ''));
    }

    public function testAddTimeRouteReopensExpiredSessionEvenAfterWindowClosed(): void
    {
        $this->db->prepare("UPDATE exams SET closes_at = DATE_SUB(NOW(), INTERVAL 1 MINUTE) WHERE id = ?")
            ->execute([$this->examId]);
        $this->db->prepare(
            "UPDATE exam_sessions
             SET status = 'expired', ends_at = DATE_SUB(NOW(), INTERVAL 5 MINUTE),
                 submitted_at = NOW(), score = 30.00, max_score = 100.00
             WHERE id = ?"
        )->execute([$this->sessionId]);

        Response::$lastJsonData = null;
        $this->post("/api/monitoring/sessions/{$this->sessionId}/add-time", ['minutes' => 15, 'reason' => 'Uji coba']);

        $this->assertTrue((bool)(Response::$lastJsonData['ok'] ?? false));
        $session = $this->db->query(
            "SELECT status, score, TIMESTAMPDIFF(SECOND, NOW(), ends_at) AS remaining
             FROM exam_sessions WHERE id = {$this->sessionId}"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('in_progress', $session['status']);
        $this->assertNull($session['score']);
        $this->assertGreaterThan(850, (int)$session['remaining']);
        $this->assertLessThanOrEqual(950, (int)$session['remaining']);
    }

    public function testAttendanceRouteRejectsNonParticipant(): void
    {
        try {
            $this->post("/api/monitoring/exams/{$this->examId}/attendance", [
                'student_id' => 99999999,
                'status' => 'present',
            ]);
            $this->fail('Attendance for a non-participant must be rejected.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
        }
    }

    public function testTeacherScopeIncludesStudentWithoutAnySession(): void
    {
        $subjectId = (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn();
        $username = 'monitor_no_session_' . substr(uniqid(), -8);
        $fullName = 'Siswa Belum Mulai Ujian';

        $this->db->prepare(
            "INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', ?, 'student', 1)"
        )->execute([$username, $fullName]);
        $userId = (int)$this->db->lastInsertId();
        $this->extraUserIds[] = $userId;

        $classId = (int)$this->db->query("SELECT class_id FROM exam_classes WHERE exam_id = {$this->examId} LIMIT 1")->fetchColumn();
        $this->db->prepare(
            "INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)"
        )->execute([$userId, $classId, 'MON-NS-' . substr(uniqid(), -6)]);
        $this->extraStudentIds[] = (int)$this->db->lastInsertId();

        $teacherUsername = 'monitor_teacher_' . substr(uniqid(), -8);
        $this->db->prepare(
            "INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Guru Monitoring', 'teacher', 1)"
        )->execute([$teacherUsername]);
        $teacherUserId = (int)$this->db->lastInsertId();
        $this->extraUserIds[] = $teacherUserId;
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')
            ->execute([$teacherUserId, 'MON-T-' . substr(uniqid(), -6)]);
        $teacherId = (int)$this->db->lastInsertId();
        $this->extraTeacherIds[] = $teacherId;
        $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)')
            ->execute([$teacherId, $subjectId]);

        $_SESSION['user'] = [
            'id' => $teacherUserId,
            'username' => $teacherUsername,
            'name' => 'Guru Monitoring',
            'role' => 'teacher',
        ];

        ob_start();
        $this->router->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/monitoring'],
            ['search' => 'Belum Mulai Ujian']
        ));
        $output = (string)ob_get_clean();

        $this->assertStringContainsString($fullName, $output);
    }

    public function testResetLoginForcesLogoutButKeepsAnswersAndScore(): void
    {
        $userId = $this->sessionUserId();
        $marker = '2026-11-30 09:00:00';
        $hardResetMarker = $this->hardResetMarker();
        $this->db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute([$marker, $userId]);
        $this->addAnsweredSnapshot($this->sessionId);
        $this->db->prepare(
            "UPDATE exam_sessions SET answered_count = 1, score = 80.00, max_score = 100.00, device_hash = 'device-lama'
             WHERE id = ?"
        )->execute([$this->sessionId]);

        Response::$lastJsonData = null;
        $this->post("/api/monitoring/sessions/{$this->sessionId}/reset-login", ['reason' => 'Uji logout paksa']);

        $this->assertTrue((bool)(Response::$lastJsonData['ok'] ?? false));
        $this->assertNull($this->db->query("SELECT last_login_at FROM users WHERE id = {$userId}")->fetchColumn());
        $session = $this->db->query("SELECT status, device_hash, score, answered_count FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('in_progress', $session['status']);
        $this->assertNull($session['device_hash']);
        $this->assertEquals(80, (float)$session['score']);
        $this->assertSame(1, (int)$session['answered_count']);
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM answers a JOIN exam_session_questions sq ON sq.id = a.session_question_id WHERE sq.session_id = {$this->sessionId}")->fetchColumn());
        $this->assertSame($hardResetMarker, $this->hardResetMarker(), 'Reset login tidak boleh mengganti penanda reset paksa.');

        $_SESSION['user'] = [
            'id' => $userId,
            'username' => 'siswa-reset-login',
            'name' => 'Siswa Reset Login',
            'role' => 'student',
            'login_marker' => $marker,
        ];
        $_SESSION['last_activity'] = time();

        try {
            $this->router->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/student/dashboard']));
            $this->fail('Marker login yang berubah harus mengeluarkan siswa.');
        } catch (HttpException $e) {
            $this->assertSame(401, $e->statusCode);
            $this->assertStringContainsString('Sesi login diakhiri pengawas', $e->getMessage());
        }
    }

    public function testResetHardWipesAnswersAndScoreButKeepsSession(): void
    {
        $userId = $this->sessionUserId();
        $hardResetMarker = $this->hardResetMarker();
        $this->db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute(['2026-11-30 09:10:00', $userId]);
        $this->addAnsweredSnapshot($this->sessionId);
        $this->db->prepare(
            "UPDATE exam_sessions
             SET status = 'submitted', submitted_at = NOW(), score = 80.00, max_score = 100.00,
                 answered_count = 1, correct_count = 1, flagged_for_review = 1
             WHERE id = ?"
        )->execute([$this->sessionId]);

        Response::$lastJsonData = null;
        $this->post("/api/monitoring/sessions/{$this->sessionId}/reset-hard", ['reason' => 'Soal bocor']);

        $this->assertTrue((bool)(Response::$lastJsonData['ok'] ?? false));
        $this->assertNull($this->db->query("SELECT last_login_at FROM users WHERE id = {$userId}")->fetchColumn());
        $session = $this->db->query(
            "SELECT status, score, correct_count, answered_count, flagged_for_review, submitted_at
             FROM exam_sessions WHERE id = {$this->sessionId}"
        )->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('in_progress', $session['status']);
        $this->assertNull($session['score']);
        $this->assertSame(0, (int)$session['correct_count']);
        $this->assertSame(0, (int)$session['answered_count']);
        $this->assertSame(0, (int)$session['flagged_for_review']);
        $this->assertNull($session['submitted_at']);
        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM answers a JOIN exam_session_questions sq ON sq.id = a.session_question_id WHERE sq.session_id = {$this->sessionId}")->fetchColumn());
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_session_questions WHERE session_id = {$this->sessionId}")->fetchColumn());
        $this->assertGreaterThan($hardResetMarker, $this->hardResetMarker(), 'Reset paksa harus mengganti penanda reset paksa.');
    }

    public function testBulkResetLoginAndHardRespectSelectedSessions(): void
    {
        $userId = $this->sessionUserId();
        $this->db->prepare('UPDATE users SET last_login_at = ? WHERE id = ?')->execute(['2026-11-30 09:20:00', $userId]);
        $this->db->prepare("UPDATE exam_sessions SET status = 'expired' WHERE id = ?")->execute([$this->sessionId]);

        $this->post('/admin/monitoring/reset-login-selected', ['session_ids' => (string)$this->sessionId]);

        $this->assertSame('/admin/monitoring', Response::$lastRedirect);
        $this->assertSame('in_progress', $this->db->query("SELECT status FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn());
        $this->assertNull($this->db->query("SELECT last_login_at FROM users WHERE id = {$userId}")->fetchColumn());

        $this->addAnsweredSnapshot($this->sessionId);
        $this->db->prepare('UPDATE exam_sessions SET score = 95.00, answered_count = 1 WHERE id = ?')->execute([$this->sessionId]);

        $this->post('/admin/monitoring/reset-hard-selected', ['session_ids' => (string)$this->sessionId]);

        $this->assertSame('/admin/monitoring', Response::$lastRedirect);
        $session = $this->db->query("SELECT status, score, answered_count FROM exam_sessions WHERE id = {$this->sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('in_progress', $session['status']);
        $this->assertNull($session['score']);
        $this->assertSame(0, (int)$session['answered_count']);
    }

    public function testSubjectFilterUsesSessionFromThatSubject(): void
    {
        $subjectId = (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn();
        $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)')
            ->execute(['MON-OTH-' . substr(uniqid(), -6), 'Monitoring Mata Pelajaran Lain']);
        $otherSubjectId = (int)$this->db->lastInsertId();
        $this->scopeSubjectId = $otherSubjectId;

        $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status)
             VALUES (?, ?, 'Monitoring Other Subject Exam', '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published')"
        )->execute([$otherSubjectId, (int)$_SESSION['user']['id']]);
        $otherExamId = (int)$this->db->lastInsertId();
        $this->extraExamIds[] = $otherExamId;

        $classId = (int)$this->db->query("SELECT class_id FROM exam_classes WHERE exam_id = {$this->examId} LIMIT 1")->fetchColumn();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')
            ->execute([$otherExamId, $classId]);
        $studentId = (int)$this->db->query("SELECT student_id FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn();
        $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at)
             VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))"
        )->execute([$otherExamId, $studentId]);

        $studentName = (string)$this->db->query("SELECT u.full_name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = {$studentId}")->fetchColumn();

        ob_start();
        $this->router->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/monitoring?subject_id=' . $subjectId . '&search=' . urlencode($studentName)],
            ['subject_id' => (string)$subjectId, 'search' => $studentName]
        ));
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Monitoring Web Route Exam', $output);
        $this->assertStringNotContainsString('Monitoring Other Subject Exam', $output);
    }

    public function testBulkResetCheckboxCoversActiveAndClosedSessions(): void
    {
        $studentId = (int)$this->db->query("SELECT student_id FROM exam_sessions WHERE id = {$this->sessionId}")->fetchColumn();
        $studentName = (string)$this->db->query("SELECT u.full_name FROM students s JOIN users u ON u.id = s.user_id WHERE s.id = {$studentId}")->fetchColumn();

        foreach (['in_progress', 'submitted', 'expired', 'cancelled'] as $status) {
            $this->db->prepare('UPDATE exam_sessions SET status = ? WHERE id = ?')
                ->execute([$status, $this->sessionId]);

            ob_start();
            $this->router->dispatch(new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/monitoring?search=' . urlencode($studentName)],
                ['search' => $studentName]
            ));
            $output = (string)ob_get_clean();
            $this->assertStringContainsString('class="row-check" value="' . $this->sessionId . '"', $output, "Status {$status} harus bisa dicentang.");
        }
    }
}

