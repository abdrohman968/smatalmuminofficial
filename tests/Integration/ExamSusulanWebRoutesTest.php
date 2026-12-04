<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use PDO;
use PHPUnit\Framework\TestCase;

final class ExamSusulanWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private string $csrf = 'susulan-csrf-token';
    private int $adminId;
    private int $classId;
    private int $studentId;
    private int $subjectId;
    /** @var array<int, int> */
    private array $examIds = [];
    /** @var array<int, int> */
    private array $userIds = [];
    /** @var array<int, int> */
    private array $teacherIds = [];
    /** @var array<int, int> */
    private array $extraSubjectIds = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT id, username, full_name FROM users WHERE role='admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->adminId = (int)$admin['id'];
        $this->classId = (int)$this->db->query('SELECT id FROM classes WHERE is_active = 1 ORDER BY id ASC LIMIT 1')->fetchColumn();

        $studentStmt = $this->db->prepare(
            "SELECT st.id FROM students st JOIN users u ON u.id = st.user_id
             WHERE st.class_id = ? AND u.is_active = 1 ORDER BY st.id ASC LIMIT 1"
        );
        $studentStmt->execute([$this->classId]);
        $student = $studentStmt->fetchColumn();
        if ($student === false) {
            $this->markTestSkipped('Tidak ada siswa aktif pada kelas uji.');
        }
        $this->studentId = (int)$student;

        $suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)')
            ->execute(['SUS' . $suffix, 'Mapel Susulan ' . $suffix]);
        $this->subjectId = (int)$this->db->lastInsertId();

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION = [];
        $_SESSION['user'] = [
            'id' => $this->adminId,
            'username' => (string)$admin['username'],
            'name' => (string)$admin['full_name'],
            'role' => 'admin',
        ];
        $_SESSION['_csrf'] = $this->csrf;

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        foreach ($this->examIds as $examId) {
            $sessionIds = array_map('intval', $this->db->query('SELECT id FROM exam_sessions WHERE exam_id = ' . $examId)->fetchAll(PDO::FETCH_COLUMN));
            if ($sessionIds !== []) {
                $in = implode(',', $sessionIds);
                $this->db->exec("DELETE FROM answers WHERE session_question_id IN (SELECT id FROM exam_session_questions WHERE session_id IN ({$in}))");
                $this->db->exec("DELETE FROM exam_session_questions WHERE session_id IN ({$in})");
                $this->db->exec("DELETE FROM exam_sessions WHERE id IN ({$in})");
            }
            $this->db->prepare('DELETE FROM activity_logs WHERE entity_type = ? AND entity_id = ?')->execute(['exams', $examId]);
            $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
        }
        foreach ($this->teacherIds as $teacherId) {
            $this->db->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$teacherId]);
            $this->db->prepare('DELETE FROM teachers WHERE id = ?')->execute([$teacherId]);
        }
        foreach ($this->userIds as $userId) {
            $this->db->prepare('DELETE FROM activity_logs WHERE user_id = ?')->execute([$userId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
        if ($this->subjectId > 0) {
            $this->db->prepare('DELETE FROM questions WHERE subject_id = ?')->execute([$this->subjectId]);
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$this->subjectId]);
        }
        foreach ($this->extraSubjectIds as $subjectId) {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
        $_SESSION = [];
    }

    public function testSusulanExtendsWindowIssuesTokenAndResumesExpiredSession(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $sessionId = $this->createSession($examId, 'expired');
        $until = date('Y-m-d\TH:i', strtotime('+3 hours'));

        $this->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => $until,
            'issue_token' => '1',
            'session_ids' => [(string)$sessionId],
            'reset_mode' => 'lanjut',
        ]));

        $this->assertSame('/admin/exams/' . $examId . '/edit', Response::$lastRedirect);

        $closesAt = (string)$this->db->query('SELECT closes_at FROM exams WHERE id = ' . $examId)->fetchColumn();
        $this->assertSame(date('Y-m-d H:i:s', strtotime($until)), $closesAt);

        $status = (string)$this->db->query('SELECT status FROM exam_sessions WHERE id = ' . $sessionId)->fetchColumn();
        $this->assertSame('in_progress', $status);

        $expiresAt = $this->db->query(
            "SELECT expires_at FROM exam_tokens WHERE exam_id = " . $examId . " AND status = 'active' ORDER BY id DESC LIMIT 1"
        )->fetchColumn();
        $this->assertSame(date('Y-m-d H:i:s', strtotime($until)), (string)$expiresAt);

        $token = (string)($_SESSION['new_token_' . $examId] ?? '');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6,8}$/', $token);
        $this->assertStringContainsString('Buka susulan selesai', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testSusulanUlangRestartsSubmittedSessionFromZero(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $sessionId = $this->createSession($examId, 'submitted', 80.0, 10);

        $this->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('+2 hours')),
            'session_ids' => [(string)$sessionId],
            'reset_mode' => 'ulang',
        ]));

        $row = $this->db->query(
            'SELECT status, submitted_at, score, answered_count FROM exam_sessions WHERE id = ' . $sessionId
        )->fetch(PDO::FETCH_ASSOC);

        $this->assertSame('in_progress', (string)$row['status']);
        $this->assertNull($row['submitted_at']);
        $this->assertNull($row['score']);
        $this->assertSame(0, (int)$row['answered_count']);
    }

    public function testSusulanLanjutSkipsSubmittedSession(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $sessionId = $this->createSession($examId, 'submitted', 75.0, 8);

        $this->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('+2 hours')),
            'session_ids' => [(string)$sessionId],
            'reset_mode' => 'lanjut',
        ]));

        $status = (string)$this->db->query('SELECT status FROM exam_sessions WHERE id = ' . $sessionId)->fetchColumn();
        $this->assertSame('submitted', $status);
        $this->assertSame(0, (int)($_SESSION['susulan_result_' . $examId]['resumed'] ?? -1));
        $this->assertSame(0, (int)($_SESSION['susulan_result_' . $examId]['restarted'] ?? -1));
        $this->assertArrayHasKey('sudah submit (pilih mode ulang)', (array)($_SESSION['susulan_result_' . $examId]['skipped'] ?? []));
    }

    public function testSusulanSkipsSessionsFromOtherExam(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $otherExamId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $foreignSession = $this->createSession($otherExamId, 'expired');

        $this->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('+2 hours')),
            'session_ids' => [(string)$foreignSession],
            'reset_mode' => 'lanjut',
        ]));

        $status = (string)$this->db->query('SELECT status FROM exam_sessions WHERE id = ' . $foreignSession)->fetchColumn();
        $this->assertSame('expired', $status);
        $this->assertArrayHasKey('bukan sesi ujian ini', (array)($_SESSION['susulan_result_' . $examId]['skipped'] ?? []));
    }

    public function testSusulanLeavesRunningSessionUntouched(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $sessionId = $this->createSession($examId, 'in_progress');

        $this->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('+2 hours')),
            'session_ids' => [(string)$sessionId],
            'reset_mode' => 'ulang',
        ]));

        $status = (string)$this->db->query('SELECT status FROM exam_sessions WHERE id = ' . $sessionId)->fetchColumn();
        $this->assertSame('in_progress', $status);
        $this->assertArrayHasKey('sedang dikerjakan', (array)($_SESSION['susulan_result_' . $examId]['skipped'] ?? []));
    }

    public function testSusulanRejectsUnpublishedExam(): void
    {
        $examId = $this->createExam('draft', '2020-01-01 00:00:00', '2020-01-01 02:00:00');

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Buka susulan hanya untuk ujian berstatus Published.');
        $this->router->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('+2 hours')),
        ]));
    }

    public function testSusulanRejectsPastWindow(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Waktu buka susulan harus setelah waktu sekarang.');
        $this->router->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('-10 minutes')),
        ]));
    }

    public function testSusulanForbiddenForOutOfScopeTeacher(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $this->actAsTeacherMappedTo($this->createOtherSubject());

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);
        $this->router->dispatch($this->post('/admin/exams/' . $examId . '/susulan', [
            'susulan_until' => date('Y-m-d\TH:i', strtotime('+2 hours')),
        ]));
    }

    public function testEditPageShowsSusulanPanelWithParticipants(): void
    {
        $examId = $this->createExam('published', '2020-01-01 00:00:00', '2020-01-01 02:00:00');
        $this->createSession($examId, 'expired');

        $html = $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams/' . $examId . '/edit']));

        $this->assertStringContainsString('Buka Susulan', $html);
        $this->assertStringContainsString('/admin/exams/' . $examId . '/susulan', $html);
        $this->assertStringContainsString('Waktu habis', $html);
        $this->assertStringContainsString('name="session_ids[]"', $html);
    }

    private function dispatch(Request $request): string
    {
        ob_start();
        try {
            $this->router->dispatch($request);
        } catch (\Throwable $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                ob_end_clean();
                throw $e;
            }
        }

        return (string)ob_get_clean();
    }

    /**
     * @param array<string, mixed> $body
     */
    private function post(string $path, array $body = []): Request
    {
        return new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
    }

    private function createExam(string $status, string $opensAt, string $closesAt): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, status, opens_at, closes_at, duration_minutes,
                                late_tolerance_minutes, max_attempts, randomize_questions, randomize_options,
                                show_result, max_tab_warnings, proctor_camera, is_practice)
             VALUES (?, ?, ?, ?, ?, ?, 60, 0, 1, 0, 0, 0, 3, 0, 0)"
        );
        $stmt->execute([$this->subjectId, $this->adminId, 'Susulan ' . uniqid('', true), $status, $opensAt, $closesAt]);
        $examId = (int)$this->db->lastInsertId();
        $this->examIds[] = $examId;
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $this->classId]);

        return $examId;
    }

    private function createSession(int $examId, string $status, ?float $score = null, int $answered = 0): int
    {
        $submittedAt = $status === 'submitted' ? date('Y-m-d H:i:s') : null;
        $stmt = $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at, submitted_at, score, max_score, answered_count)
             VALUES (?, ?, ?, DATE_SUB(NOW(), INTERVAL 90 MINUTE), DATE_SUB(NOW(), INTERVAL 30 MINUTE), ?, ?, ?, ?)"
        );
        $stmt->execute([$examId, $this->studentId, $status, $submittedAt, $score, $score === null ? null : 100.0, $answered]);

        return (int)$this->db->lastInsertId();
    }

    private function createOtherSubject(): int
    {
        $suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)')
            ->execute(['SUSO' . $suffix, 'Mapel Lain ' . $suffix]);
        $subjectId = (int)$this->db->lastInsertId();
        $this->extraSubjectIds[] = $subjectId;

        return $subjectId;
    }

    private function actAsTeacherMappedTo(int $subjectId): void
    {
        $suffix = substr(bin2hex(random_bytes(3)), 0, 6);
        $username = 'sus_t_' . $suffix;
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', ?, 'teacher', 1)")
            ->execute([$username, 'Guru Sus ' . $suffix]);
        $uid = (int)$this->db->lastInsertId();
        $this->userIds[] = $uid;
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')->execute([$uid, 'SUS' . $suffix]);
        $tid = (int)$this->db->lastInsertId();
        $this->teacherIds[] = $tid;
        // Mapel uji tidak diampu guru ini; cukup punya satu mapel lain agar scope terdefinisi.
        $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)')->execute([$tid, $subjectId]);
        $_SESSION['user'] = ['id' => $uid, 'username' => $username, 'name' => 'Guru Sus ' . $suffix, 'role' => 'teacher'];
    }
}
