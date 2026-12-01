<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use PHPUnit\Framework\TestCase;
use PDO;

final class ExamControllerCharacterizationTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private string $csrf = 'char-csrf-token';
    private int $adminId;
    private int $subjectA;
    private int $subjectB;
    private int $classId;
    private int $questionA;
    private int $questionB;
    /** @var array<int,int> */
    private array $examIds = [];
    /** @var array<int,int> */
    private array $userIds = [];
    /** @var array<int,int> */
    private array $teacherIds = [];
    /** @var array<int,int> */
    private array $subjectIds = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT id, username, full_name, role FROM users WHERE role='admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->adminId = (int)$admin['id'];
        $this->classId = (int)$this->db->query('SELECT id FROM classes WHERE is_active = 1 LIMIT 1')->fetchColumn();

        $suffix = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
        $this->subjectA = $this->createSubject('CHARA-' . $suffix);
        $this->subjectB = $this->createSubject('CHARB-' . $suffix);
        $this->questionA = $this->createQuestion($this->subjectA, 'Soal A ' . $suffix);
        $this->questionB = $this->createQuestion($this->subjectB, 'Soal B ' . $suffix);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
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
            $this->cleanupExam($examId);
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
        }
        foreach ([$this->questionA, $this->questionB] as $qid) {
            $this->db->prepare('DELETE FROM question_options WHERE question_id = ?')->execute([$qid]);
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$qid]);
        }
        foreach ($this->teacherIds as $teacherId) {
            $this->db->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$teacherId]);
            $this->db->prepare('DELETE FROM teachers WHERE id = ?')->execute([$teacherId]);
        }
        foreach ($this->userIds as $userId) {
            $this->db->prepare('DELETE FROM activity_logs WHERE user_id = ?')->execute([$userId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
        foreach ($this->subjectIds as $subjectId) {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    public function testIndexForTeacherOnlyShowsScopedSubjectExams(): void
    {
        $examA = $this->createExam($this->subjectA, 'CHAR Scope A');
        $examB = $this->createExam($this->subjectB, 'CHAR Scope B');
        $this->actAsTeacherMappedTo($this->subjectA);

        $html = $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams']));

        $this->assertStringContainsString('CHAR Scope A', $html);
        $this->assertStringNotContainsString('CHAR Scope B', $html);
        $this->assertStringNotContainsString('href="/admin/exams/' . $examB . '/questions"', $html);
        $this->assertStringContainsString('href="/admin/exams/' . $examA . '/questions"', $html);
    }

    public function testShowEditReturns404ForUnknownExam(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Ujian tidak ditemukan.');
        $this->router->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams/99999999/edit']));
    }

    public function testShowEditForbiddenForOutOfScopeTeacher(): void
    {
        $examB = $this->createExam($this->subjectB, 'CHAR Edit Forbidden');
        $this->actAsTeacherMappedTo($this->subjectA);

        $this->expectException(HttpException::class);
        $this->router->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams/' . $examB . '/edit']));
    }

    public function testStoreRejectsMissingRequiredFields(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Data ujian tidak lengkap atau format tidak valid.');
        $this->router->dispatch($this->post('/admin/exams', [
            'subject_id' => (string)$this->subjectA,
            'title' => '',
            'duration_minutes' => '60',
            'opens_at' => '2030-01-01 00:00',
            'closes_at' => '2030-01-01 01:00',
        ]));
    }

    public function testStoreRejectsClosesBeforeOpens(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Waktu selesai ujian (closes_at) harus lebih besar daripada waktu buka (opens_at).');
        $this->router->dispatch($this->post('/admin/exams', $this->storeBody($this->subjectA, 'CHAR Invalid Window', '2030-01-02 00:00', '2030-01-01 00:00')));
    }

    public function testStoreRejectsDurationExceedingWindow(): void
    {
        $body = $this->storeBody($this->subjectA, 'CHAR Duration', '2030-01-01 00:00', '2030-01-01 00:30');
        $body['duration_minutes'] = '60';
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Durasi ujian tidak boleh melebihi rentang waktu buka hingga selesai ujian.');
        $this->router->dispatch($this->post('/admin/exams', $body));
    }

    public function testUpdateStatusRejectsInvalidStatus(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Bad Status');
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Status tujuan tidak valid.');
        $this->router->dispatch($this->post('/admin/exams/' . $examId . '/status', ['status' => 'invalid']));
    }

    public function testDeleteDraftWithoutHistoryDeletesPermanently(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Delete Draft');
        $this->dispatch($this->post('/admin/exams/' . $examId . '/delete'));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $this->assertSame('0', (string)$this->db->query('SELECT COUNT(*) FROM exams WHERE id = ' . (int)$examId)->fetchColumn());
        $this->assertStringContainsString('dihapus permanen', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testDeleteDraftWithHistoryArchives(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Archive');
        $sessionId = $this->createSession($examId);
        $this->dispatch($this->post('/admin/exams/' . $examId . '/delete'));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $status = (string)$this->db->query('SELECT status FROM exams WHERE id = ' . (int)$examId)->fetchColumn();
        $this->assertSame('archived', $status);
        $this->assertStringContainsString('diubah ke arsip', (string)($_SESSION['flash_success'] ?? ''));
        $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
    }

    public function testIssueTokenRedirectsToExamListWithFlash(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Issue Token');
        $this->dispatch($this->post('/admin/exams/' . $examId . '/tokens', ['expires_at' => '', 'usage_limit' => '']));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $this->assertStringContainsString('Token baru diterbitkan', (string)($_SESSION['flash_success'] ?? ''));
        $plain = (string)($_SESSION['new_token_' . $examId] ?? '');
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{6,8}$/', $plain);
    }

    public function testRevokeTokenRedirectsToExamListWithFlash(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Revoke Token');
        $this->dispatch($this->post('/admin/exams/' . $examId . '/tokens', ['expires_at' => '', 'usage_limit' => '']));
        $tokenId = (int)$this->db->query('SELECT id FROM exam_tokens WHERE exam_id = ' . (int)$examId . ' ORDER BY id DESC LIMIT 1')->fetchColumn();
        $this->dispatch($this->post('/admin/exams/' . $examId . '/tokens/' . $tokenId . '/revoke'));

        $this->assertSame('/admin/exams/' . $examId . '/tokens', Response::$lastRedirect);
        $status = (string)$this->db->query('SELECT status FROM exam_tokens WHERE id = ' . (int)$tokenId)->fetchColumn();
        $this->assertSame('revoked', $status);
        $this->assertStringContainsString('Token dicabut', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testUpdateQuestionsRejectsInvalidPoints(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Bad Points');
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Poin soal harus berupa angka.');
        $this->router->dispatch($this->post('/admin/exams/' . $examId . '/questions', [
            'question_ids' => [$this->questionA],
            'points' => [$this->questionA => 'abc'],
        ]));
    }

    public function testUpdateQuestionsRejectsOutOfSubjectQuestion(): void
    {
        $examId = $this->createExam($this->subjectA, 'CHAR Wrong Subject');
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Soal yang dipilih harus aktif dan sesuai dengan mata pelajaran ujian.');
        $this->router->dispatch($this->post('/admin/exams/' . $examId . '/questions', [
            'question_ids' => [$this->questionB],
        ]));
    }

    public function testShowTokensForbiddenForOutOfScopeTeacher(): void
    {
        $examB = $this->createExam($this->subjectB, 'CHAR Token Forbidden');
        $this->actAsTeacherMappedTo($this->subjectA);
        $this->expectException(HttpException::class);
        $this->router->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams/' . $examB . '/tokens']));
    }

    public function testExamCreatePageForTeacherShowsOnlyScopedSubjects(): void
    {
        $this->actAsTeacherMappedTo($this->subjectA);
        $html = $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams/create']));
        $this->assertStringContainsString('CHARA-', $html);
        $this->assertStringNotContainsString('CHARB-', $html);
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

    private function post(string $path, array $body = []): Request
    {
        return new Request(['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path], [], array_merge(['_csrf' => $this->csrf], $body));
    }

    private function createSubject(string $code): int
    {
        $stmt = $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)');
        $stmt->execute([$code, 'Mapel ' . $code]);
        $id = (int)$this->db->lastInsertId();
        $this->subjectIds[] = $id;
        return $id;
    }

    private function createQuestion(int $subjectId, string $text): int
    {
        $stmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', ?, 1.00, 1)");
        $stmt->execute([$subjectId, $this->adminId, $text]);
        $qid = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', 'Benar', 1), (?, 'B', 'Salah', 0)")
            ->execute([$qid, $qid]);
        return $qid;
    }

    private function createExam(int $subjectId, string $title, string $status = 'draft'): int
    {
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, status, opens_at, closes_at, duration_minutes, randomize_questions, randomize_options, show_result, max_tab_warnings, proctor_camera, is_practice, max_attempts) VALUES (?, ?, ?, ?, '2030-01-01 00:00:00', '2030-01-02 00:00:00', 60, 0, 0, 0, 3, 0, 0, 1)");
        $stmt->execute([$subjectId, $this->adminId, $title, $status]);
        $examId = (int)$this->db->lastInsertId();
        $this->examIds[] = $examId;
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $this->classId]);
        $q = $subjectId === $this->subjectA ? $this->questionA : $this->questionB;
        $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 1.00)')->execute([$examId, $q]);
        $this->db->prepare("INSERT INTO exam_tokens (exam_id, token_hash, token_encrypted, created_by, status, usage_count) VALUES (?, ?, NULL, ?, 'active', 0)")
            ->execute([$examId, hash('sha256', 'CHAR' . $examId), $this->adminId]);
        return $examId;
    }

    private function createSession(int $examId): int
    {
        $studentId = (int)$this->db->query("SELECT s.id FROM students s JOIN users u ON u.id=s.user_id WHERE u.is_active=1 LIMIT 1")->fetchColumn();
        $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 30 MINUTE))")
            ->execute([$examId, $studentId]);
        return (int)$this->db->lastInsertId();
    }

    private function actAsTeacherMappedTo(int $subjectId): void
    {
        $suffix = substr(bin2hex(random_bytes(3)), 0, 6);
        $username = 'char_t_' . $suffix;
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', ?, 'teacher', 1)")
            ->execute([$username, 'Guru Char ' . $suffix]);
        $uid = (int)$this->db->lastInsertId();
        $this->userIds[] = $uid;
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')->execute([$uid, 'CHT' . $suffix]);
        $tid = (int)$this->db->lastInsertId();
        $this->teacherIds[] = $tid;
        $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)')->execute([$tid, $subjectId]);
        $_SESSION['user'] = ['id' => $uid, 'username' => $username, 'name' => 'Guru Char ' . $suffix, 'role' => 'teacher'];
    }

    private function storeBody(int $subjectId, string $title, string $opens = '2030-01-01 00:00', string $closes = '2030-01-01 02:00'): array
    {
        return [
            'subject_id' => (string)$subjectId,
            'title' => $title,
            'duration_minutes' => '60',
            'opens_at' => $opens,
            'closes_at' => $closes,
            'class_ids' => [(string)$this->classId],
        ];
    }

    private function cleanupExam(int $examId): void
    {
        $ids = array_map('intval', $this->db->query('SELECT id FROM exam_sessions WHERE exam_id = ' . (int)$examId)->fetchAll(PDO::FETCH_COLUMN));
        if ($ids !== []) {
            $in = implode(',', $ids);
            $sq = array_map('intval', $this->db->query("SELECT id FROM exam_session_questions WHERE session_id IN ({$in})")->fetchAll(PDO::FETCH_COLUMN));
            if ($sq !== []) {
                $sqIn = implode(',', $sq);
                $this->db->exec("DELETE FROM answers WHERE session_question_id IN ({$sqIn})");
                $this->db->exec("DELETE FROM exam_session_options WHERE session_question_id IN ({$sqIn})");
            }
            $this->db->exec("DELETE FROM exam_session_questions WHERE session_id IN ({$in})");
            $this->db->exec("DELETE FROM cheat_events WHERE session_id IN ({$in})");
            $this->db->exec("DELETE FROM proctor_shots WHERE session_id IN ({$in})");
            $this->db->exec("DELETE FROM exam_sessions WHERE id IN ({$in})");
        }
        $this->db->prepare('DELETE FROM attendance WHERE exam_id = ?')->execute([$examId]);
        $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$examId]);
        $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$examId]);
        $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
    }
}
