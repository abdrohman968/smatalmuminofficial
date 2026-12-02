<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\HttpException;
use App\Services\TokenService;
use PDO;

final class ExamWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private int $examId;
    private int $questionId;
    private ?int $extraQuestionId = null;
    /** @var array<int, int> */
    private array $dedupeQuestionIds = [];
    /** @var array<int, int> */
    private array $dedupeClassIds = [];
    private string $csrf = 'test-csrf-token';
    private ?int $createdExamId = null;
    private ?int $teacherUserId = null;
    private ?int $teacherId = null;
    /** @var int[] Subject uji yang dibuat helper teacher scope. */
    private array $scopeSubjectIds = [];
    /** @var int[] Kelas nonaktif yang dibuat tes edit form. */
    private array $inactiveClassIds = [];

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

        // Create dummy exam
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, opens_at, closes_at, duration_minutes, status) VALUES (?, ?, 'Integration Web Exam Test', '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'draft')");
        $stmt->execute([$subId, $admin['id']]);
        $this->examId = (int)$this->db->lastInsertId();

        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);

        $questionText = 'Soal Uji Status ' . strtoupper(substr(uniqid(), -8));
        $questionStmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', ?, 1.00, 1)");
        $questionStmt->execute([$subId, $admin['id'], $questionText]);
        $this->questionId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 1.00)")->execute([$this->examId, $this->questionId]);
        $this->db->prepare("INSERT INTO exam_tokens (exam_id, token_hash, created_by, status) VALUES (?, ?, ?, 'active')")
            ->execute([$this->examId, hash('sha256', 'WEBEXAM' . $this->examId), (int)$admin['id']]);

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

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        $this->cleanupExamArtifacts($this->examId);
        $this->db->prepare("DELETE FROM exams WHERE id = ?")->execute([$this->examId]);
        if ($this->createdExamId !== null) {
            $this->cleanupExamArtifacts($this->createdExamId);
            $this->db->prepare("DELETE FROM exams WHERE id = ?")->execute([$this->createdExamId]);
        }
        $this->db->prepare("DELETE FROM questions WHERE id = ?")->execute([$this->questionId]);
        if ($this->extraQuestionId !== null) {
            $this->db->prepare("DELETE FROM questions WHERE id = ?")->execute([$this->extraQuestionId]);
        }
        foreach ($this->dedupeQuestionIds as $dedupeQuestionId) {
            $this->db->prepare('DELETE FROM question_options WHERE question_id = ?')->execute([$dedupeQuestionId]);
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$dedupeQuestionId]);
        }
        foreach ($this->dedupeClassIds as $dedupeClassId) {
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$dedupeClassId]);
        }
        if ($this->teacherUserId !== null) {
            $this->db->prepare('DELETE FROM teacher_subjects WHERE teacher_id = ?')->execute([$this->teacherId]);
            $this->db->prepare('DELETE FROM teachers WHERE id = ?')->execute([$this->teacherId]);
            $this->db->prepare('DELETE FROM activity_logs WHERE user_id = ?')->execute([$this->teacherUserId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$this->teacherUserId]);
        }
        foreach ($this->scopeSubjectIds as $subjectId) {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
        foreach ($this->inactiveClassIds as $classId) {
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        }
        $this->inactiveClassIds = [];

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['flash_success'], $_SESSION['flash_error']);
    }

    private function post(string $path, array $body = []): Request
    {
        return new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
    }

    private function cleanupExamArtifacts(int $examId): void
    {
        $sessionIds = $this->db->prepare('SELECT id FROM exam_sessions WHERE exam_id = ?');
        $sessionIds->execute([$examId]);
        $ids = array_map('intval', $sessionIds->fetchAll(PDO::FETCH_COLUMN));

        if ($ids !== []) {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $sqIdsStmt = $this->db->prepare("SELECT id FROM exam_session_questions WHERE session_id IN ({$in})");
            $sqIdsStmt->execute($ids);
            $sqIds = array_map('intval', $sqIdsStmt->fetchAll(PDO::FETCH_COLUMN));

            if ($sqIds !== []) {
                $sqIn = implode(',', array_fill(0, count($sqIds), '?'));
                $this->db->prepare("DELETE FROM answers WHERE session_question_id IN ({$sqIn})")->execute($sqIds);
                $this->db->prepare("DELETE FROM exam_session_options WHERE session_question_id IN ({$sqIn})")->execute($sqIds);
            }

            $this->db->prepare("DELETE FROM exam_session_questions WHERE session_id IN ({$in})")->execute($ids);
            $this->db->prepare("DELETE FROM cheat_events WHERE session_id IN ({$in})")->execute($ids);
            $this->db->prepare("DELETE FROM proctor_shots WHERE session_id IN ({$in})")->execute($ids);
            $this->db->prepare("DELETE FROM exam_sessions WHERE id IN ({$in})")->execute($ids);
        }

        $this->db->prepare('DELETE FROM attendance WHERE exam_id = ?')->execute([$examId]);
        $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$examId]);
        $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$examId]);
        $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
    }

    private function dispatch(Request $request): string
    {
        ob_start();
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                ob_end_clean();
                throw $e;
            }
        }

        return (string)ob_get_clean();
    }

    private function createScopeSubject(string $suffix): int
    {
        $code = 'EXSCOPE-' . $suffix . '-' . substr(uniqid(), -6);
        $this->db->prepare("INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)")
            ->execute([$code, 'Mapel Scope Ujian ' . $suffix]);
        $subjectId = (int)$this->db->lastInsertId();
        $this->scopeSubjectIds[] = $subjectId;

        return $subjectId;
    }

    private function actAsTeacherWithSubject(int $subjectId): string
    {
        $username = 'exam_scope_' . substr(uniqid(), -8);
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Guru Scope Ujian', 'teacher', 1)")
            ->execute([$username]);
        $this->teacherUserId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')
            ->execute([$this->teacherUserId, 'EXM-' . substr((string)time(), -8)]);
        $this->teacherId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)')
            ->execute([$this->teacherId, $subjectId]);

        $_SESSION['user'] = [
            'id' => $this->teacherUserId,
            'username' => $username,
            'name' => 'Guru Scope Ujian',
            'role' => 'teacher',
        ];

        return $username;
    }

    private function examStoreBody(int $subjectId, string $title): array
    {
        return [
            'subject_id' => (string)$subjectId,
            'title' => $title,
            'duration_minutes' => '60',
            'opens_at' => '2030-01-01 00:00',
            'closes_at' => '2030-01-02 00:00',
            'class_ids' => [],
        ];
    }

    public function testRendersExamIndexRoute(): void
    {
        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams'],
            ['search' => 'Integration Web Exam Test']
        );
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Jadwal & Manajemen Ujian', html_entity_decode($output));
        $this->assertStringContainsString('Buat Jadwal Ujian Baru', $output);
        $this->assertStringContainsString('id="modalCreateExam"', $output);
        $this->assertStringContainsString('modalEditExam', $output);
        $this->assertStringContainsString('Kelas Peserta', $output);
        $this->assertStringContainsString('Publikasikan', $output);
        $this->assertStringContainsString('/admin/exams/' . $this->examId . '/status', $output);
        // Token dibuka lewat modal di kartu, bukan halaman khusus.
        $this->assertStringContainsString("openModal('modalToken{$this->examId}')", $output);
        $this->assertStringContainsString('data-tip="Token ujian"', $output);
        $this->assertStringNotContainsString('href="/admin/exams/' . $this->examId . '/tokens"', $output);
        // Pintasan monitoring & rekap dihapus dari kartu; akses via sidebar.
        $this->assertStringNotContainsString('href="/admin/exams/' . $this->examId . '/monitoring"', $output);
        $this->assertStringNotContainsString('href="/admin/exams/' . $this->examId . '/recap"', $output);
        $this->assertStringContainsString('class="exam-form-grid"', $output);
        // Waktu Tutup dihitung otomatis dari Buka + Durasi.
        $this->assertStringContainsString('data-exam-form="create"', $output);
        $this->assertStringContainsString('grid.dataset.timeCalc', $output);
        // Modal jadwal memakai lebar is-lg (760px), bukan is-xl (840px).
        $this->assertStringContainsString('class="modal is-lg"', $output);
        $this->assertStringNotContainsString('modal is-xl', $output);
    }

    public function testExamCardShowsQuestionTypeBreakdown(): void
    {
        $subjectId = $this->createScopeSubject('TypeBreak');
        $adminId = (int)($_SESSION['user']['id'] ?? 0);

        $insertQ = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, ?, ?, 1.00, 1)"
        );
        for ($i = 1; $i <= 2; $i++) {
            $insertQ->execute([$subjectId, $adminId, 'single_choice', "Soal Rincian Pilgan {$i}"]);
            $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();
        }
        $insertQ->execute([$subjectId, $adminId, 'essay', 'Soal Rincian Esai 1']);
        $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();

        $title = 'Ujian Rincian Tipe ' . strtoupper(substr(uniqid(), -6));
        $body = $this->examStoreBody($subjectId, $title);
        $body['opens_at'] = '2030-01-01 00:00';
        $body['closes_at'] = '2035-12-31 23:59';
        $this->dispatch($this->post('/admin/exams', $body));

        $examStmt = $this->db->prepare('SELECT id FROM exams WHERE title = ? ORDER BY id DESC LIMIT 1');
        $examStmt->execute([$title]);
        $examId = (int)$examStmt->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        $html = $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams'],
            ['search' => $title]
        ));

        // Kartu menampilkan rincian jumlah soal per tipe (Pilgan dulu, lalu Esai).
        $this->assertStringContainsString('Pilgan 2', $html, 'Kartu harus menampilkan jumlah soal pilihan ganda.');
        $this->assertStringContainsString('Esai 1', $html, 'Kartu harus menampilkan jumlah soal esai.');
    }

    public function testBrowserTitleFollowsActiveMenu(): void
    {
        // Judul tab: "Nama Menu | Nama Aplikasi" — bagian awal mengikuti menu aktif.
        $exams = $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams']
        ));
        $this->assertMatchesRegularExpression('/<title>Jadwal Ujian \| /', $exams);

        $results = $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/reports/results']
        ));
        $this->assertMatchesRegularExpression('/<title>Hasil Ujian \| /', $results);

        $bank = $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/questions']
        ));
        $this->assertMatchesRegularExpression('/<title>Bank Soal \| /', $bank);
    }

    public function testSubjectOptionsDropRedundantCodePrefix(): void
    {
        $html = $this->dispatch(new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/admin/exams/create',
        ]));

        // Kode = versi kapital nama → tampilkan nama saja (tidak dobel).
        $this->assertSame(
            1,
            preg_match('/<option[^>]*>\s*Sejarah\s*<\/option>/', $html),
            'Mapel dengan kode identik nama cukup menampilkan nama.'
        );
        $this->assertSame(
            0,
            preg_match('/<option[^>]*>\s*SEJARAH - Sejarah\s*<\/option>/', $html),
            'Format "SEJARAH - Sejarah" tidak boleh muncul lagi.'
        );
        // Kode memberi informasi tambahan → tetap "Kode - Nama".
        $this->assertSame(
            1,
            preg_match('/<option[^>]*>\s*MAT-W - Matematika Wajib\s*<\/option>/', $html),
            'Kode yang berbeda dari nama tetap ditampilkan.'
        );
    }

    public function testCreateModalIgnoresLockedStateFromLastExam(): void
    {
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $studentStmt = $this->db->prepare('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = ? AND u.is_active = 1 LIMIT 1');
        $studentStmt->execute([$classId]);
        $studentId = (int)$studentStmt->fetchColumn();
        if ($studentId <= 0) {
            $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
        }
        $this->assertGreaterThan(0, $studentId);

        $sessionStmt = $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at)
             VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))"
        );
        $sessionStmt->execute([$this->examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();

        try {
            $request = new Request(
                ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams'],
                ['search' => 'Integration Web Exam Test']
            );
            $output = $this->dispatch($request);

            // Kartu ujian harus tampil agar pewarisan lock benar-benar diuji.
            $this->assertStringContainsString('modalEditExam', $output);

            $createPos = strpos($output, 'id="modalCreateExam"');
            $this->assertNotFalse($createPos);
            $createHtml = substr($output, $createPos);
            $formEnd = strpos($createHtml, '</form>');
            $this->assertNotFalse($formEnd);
            $createHtml = substr($createHtml, 0, $formEnd + 7);

            $this->assertStringContainsString('id="exam_title"', $createHtml);
            $this->assertStringContainsString('class="exam-form-grid"', $createHtml);
            $this->assertStringContainsString('Batas Integritas', $createHtml);
            $this->assertStringNotContainsString('disabled', $createHtml);
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
        }
    }

    public function testCreateModalIgnoresPublishedLockFromLastExam(): void
    {
        // Ujian terbit tanpa sesi aktif membuat modal edit memakai
        // published_locked. Modal create di bawahnya tidak boleh mewarisi
        // status itu (regresi Fix 87: form create jadi terkunci/disabled).
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")
            ->execute([$this->examId]);

        $request = new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams'],
            ['search' => 'Integration Web Exam Test']
        );
        $output = $this->dispatch($request);

        // Kartu ujian terbit harus tampil agar ujiannya bermakna.
        $this->assertStringContainsString('modalEditExam', $output);

        $createPos = strpos($output, 'id="modalCreateExam"');
        $this->assertNotFalse($createPos);
        $createHtml = substr($output, $createPos);
        $formEnd = strpos($createHtml, '</form>');
        $this->assertNotFalse($formEnd);
        $createHtml = substr($createHtml, 0, $formEnd + 7);

        $this->assertStringContainsString('id="exam_title"', $createHtml);
        $this->assertStringContainsString('id="exam_subject_id"', $createHtml);
        $this->assertStringNotContainsString('disabled', $createHtml);
    }

    public function testPublishesDraftExamThroughStatusRoute(): void
    {
        $this->dispatch($this->post("/admin/exams/{$this->examId}/status", ['status' => 'published']));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $status = $this->db->query("SELECT status FROM exams WHERE id = {$this->examId}")->fetchColumn();
        $this->assertSame('published', $status);
        $this->assertStringContainsString('Status ujian menjadi', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testPublishWithoutQuestionIsRejected(): void
    {
        $this->db->prepare("DELETE FROM exam_question_pool WHERE exam_id = ?")->execute([$this->examId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('bank soal ujian masih kosong');
        $this->router->dispatch($this->post("/admin/exams/{$this->examId}/status", ['status' => 'published']));
    }

    public function testRendersExamCreateRoute(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams/create']);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Buat Jadwal Ujian Baru', $output);
        $this->assertStringContainsString('Kelas Peserta', $output);
        $this->assertStringContainsString('name="late_tolerance_minutes"', $output);
        $this->assertStringContainsString('Toleransi (Menit)', $output);
        $this->assertStringContainsString('class="exam-schedule-grid"', $output);
        $this->assertStringContainsString('Simpan Jadwal &amp; Token', $output);
        $this->assertStringNotContainsString('Lanjut ke Bank Soal', $output);
    }

    public function testRendersExamQuestionsAllocationRoute(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/questions"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Alokasi Bank Soal:', $output);
        $this->assertStringContainsString('Daftar Butir Soal Tersedia', $output);
    }

    public function testRendersExamTokensManagementRoute(): void
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/tokens"]);
        $this->router->dispatch($request);
        $output = ob_get_clean();

        $this->assertStringContainsString('Token Ujian:', $output);
        $this->assertStringContainsString('Terbitkan Token Baru', $output);
        $this->assertStringContainsString('Rotasi Token', $output);
    }

    public function testIssuedTokenExpiryIsStoredAsLocalTime(): void
    {
        $this->dispatch($this->post("/admin/exams/{$this->examId}/tokens", [
            'expires_at' => '2030-01-01 09:00',
            'usage_limit' => '',
        ]));

        // Terbit/rotasi token kembali ke daftar jadwal (modal), bukan halaman token.
        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $stored = $this->db->query("SELECT expires_at FROM exam_tokens WHERE exam_id = {$this->examId} ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->assertSame('2030-01-01 09:00:00', $stored);
    }

    public function testTeacherCreatesExamOnlyForMappedSubject(): void
    {
        $ownSubjectId = $this->createScopeSubject('Own');
        $otherSubjectId = $this->createScopeSubject('Other');
        $this->actAsTeacherWithSubject($ownSubjectId);

        $this->dispatch($this->post('/admin/exams', $this->examStoreBody($ownSubjectId, 'Ujian Mapel Sendiri')));

        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $this->createdExamId = (int)$this->db->query("SELECT id FROM exams WHERE title = 'Ujian Mapel Sendiri' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->assertGreaterThan(0, $this->createdExamId);

        $stmt = $this->db->prepare("SELECT subject_id, created_by, status FROM exams WHERE id = ?");
        $stmt->execute([$this->createdExamId]);
        $exam = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertSame($ownSubjectId, (int)$exam['subject_id']);
        $this->assertSame($this->teacherUserId, (int)$exam['created_by']);
        $this->assertSame('draft', $exam['status']);
        $this->assertNotSame($otherSubjectId, (int)$exam['subject_id']);
    }

    public function testCreateSyncsBankSoalAndShowsTokenOnCard(): void
    {
        $subjectId = (int)$this->db->query("SELECT subject_id FROM questions WHERE id = {$this->questionId}")->fetchColumn();

        $this->dispatch($this->post('/admin/exams', $this->examStoreBody($subjectId, 'Ujian Sinkron Otomatis')));

        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $examId = (int)$this->db->query("SELECT id FROM exams WHERE title = 'Ujian Sinkron Otomatis' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        $poolStmt = $this->db->prepare('SELECT question_id FROM exam_question_pool WHERE exam_id = ?');
        $poolStmt->execute([$examId]);
        $poolIds = array_map('intval', array_column($poolStmt->fetchAll(PDO::FETCH_ASSOC), 'question_id'));
        $this->assertContains($this->questionId, $poolIds);

        $flash = (string)($_SESSION['flash_success'] ?? '');
        $this->assertMatchesRegularExpression('/Token: [A-Z0-9]{6,8}\./', $flash);
        preg_match('/Token: ([A-Z0-9]{6,8})\./', $flash, $matches);
        $plain = (string)($matches[1] ?? '');
        $this->assertNotSame('', $plain);

        $hashStmt = $this->db->prepare('SELECT token_hash FROM exam_tokens WHERE exam_id = ? ORDER BY id DESC LIMIT 1');
        $hashStmt->execute([$examId]);
        $this->assertSame(hash('sha256', $plain), (string)$hashStmt->fetchColumn());

        ob_start();
        $this->router->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams'],
            ['search' => 'Ujian Sinkron Otomatis']
        ));
        $output = html_entity_decode((string)ob_get_clean());
        $this->assertStringContainsString('>' . $plain . '</code>', $output);
    }

    public function testGrade12DuplicateQuestionsAreMergedNotAdded(): void
    {
        $grade12Ids = array_map('intval', $this->db
            ->query('SELECT id FROM classes WHERE grade_level = 12 AND is_active = 1 ORDER BY id LIMIT 2')
            ->fetchAll(PDO::FETCH_COLUMN));
        if (count($grade12Ids) < 2) {
            $name = 'XII-SATU-' . strtoupper(substr(uniqid(), -6));
            $this->db->prepare(
                "INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 12, 1)"
            )->execute([$name]);
            $newClassId = (int)$this->db->lastInsertId();
            $grade12Ids[] = $newClassId;
            $this->dedupeClassIds[] = $newClassId;
        }
        $this->assertCount(2, $grade12Ids);

        $subjectId = (int)$this->db->query("SELECT subject_id FROM questions WHERE id = {$this->questionId}")->fetchColumn();
        $text = 'Soal XII Sama ' . strtoupper(substr(uniqid(), -6));

        foreach ($grade12Ids as $classId) {
            $stmt = $this->db->prepare(
                "INSERT INTO questions (subject_id, created_by, question_type, question_text, class_id, default_points, is_active)
                 VALUES (?, ?, 'single_choice', ?, ?, 1.00, 1)"
            );
            $stmt->execute([$subjectId, (int)($_SESSION['user']['id'] ?? 0), $text, $classId]);
            $questionId = (int)$this->db->lastInsertId();
            $this->dedupeQuestionIds[] = $questionId;

            $optionStmt = $this->db->prepare(
                'INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct) VALUES (?, ?, ?, NULL, ?)'
            );
            $optionStmt->execute([$questionId, 'A', 'Benar', 1]);
            $optionStmt->execute([$questionId, 'B', 'Salah', 0]);
        }

        $body = $this->examStoreBody($subjectId, 'Ujian XII Satu Set');
        $body['class_ids'] = array_map('strval', $grade12Ids);
        $this->dispatch($this->post('/admin/exams', $body));

        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $examId = (int)$this->db
            ->query("SELECT id FROM exams WHERE title = 'Ujian XII Satu Set' ORDER BY id DESC LIMIT 1")
            ->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM exam_question_pool eqp
             JOIN questions q ON q.id = eqp.question_id
             WHERE eqp.exam_id = ? AND q.question_text = ?'
        );
        $stmt->execute([$examId, $text]);
        $this->assertSame(1, (int)$stmt->fetchColumn());

        $poolStmt = $this->db->prepare('SELECT question_id FROM exam_question_pool WHERE exam_id = ?');
        $poolStmt->execute([$examId]);
        $poolIds = array_map('intval', array_column($poolStmt->fetchAll(PDO::FETCH_ASSOC), 'question_id'));
        $this->assertSame(1, count(array_intersect($this->dedupeQuestionIds, $poolIds)));
    }

    public function testTeacherCannotCreateExamForUnmappedSubject(): void
    {
        $ownSubjectId = $this->createScopeSubject('Own');
        $otherSubjectId = $this->createScopeSubject('Other');
        $this->actAsTeacherWithSubject($ownSubjectId);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Mapel ujian bukan mapel yang Anda ampu.');
        $this->router->dispatch($this->post('/admin/exams', $this->examStoreBody($otherSubjectId, 'Ujian Mapel Orang Lain')));
    }

    public function testExamStoreRejectsInvalidWallClockWithHttp422(): void
    {
        $subjectId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $body = $this->examStoreBody($subjectId, 'Ujian Tanggal Invalid');
        $body['opens_at'] = '2030-02-30 00:00';

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);
        $this->router->dispatch($this->post('/admin/exams', $body));
    }

    public function testRejectsQuestionPoolFromAnotherSubject(): void
    {
        $otherSubjectId = $this->createScopeSubject('Pool');
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, 'single_choice', 'Soal mapel lain', 1.00, 1)"
        )->execute([$otherSubjectId, $adminId]);
        $this->extraQuestionId = (int)$this->db->lastInsertId();

        $before = (int)$this->db->query(
            "SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}"
        )->fetchColumn();

        try {
            $this->router->dispatch($this->post("/admin/exams/{$this->examId}/questions", [
                'question_ids' => [(string)$this->questionId, (string)$this->extraQuestionId],
            ]));
            $this->fail('Soal dari mapel lain harus ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('sesuai dengan mata pelajaran', $e->getMessage());
        }

        $after = (int)$this->db->query(
            "SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}"
        )->fetchColumn();
        $this->assertSame($before, $after);
    }

    public function testEditFormOnlyOffersTeacherMappedSubjects(): void
    {
        $ownSubjectId = $this->createScopeSubject('EditOwn');
        $otherSubjectId = $this->createScopeSubject('EditOther');
        $this->actAsTeacherWithSubject($ownSubjectId);

        $this->dispatch($this->post('/admin/exams', $this->examStoreBody($ownSubjectId, 'Ujian Edit Guru')));
        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $examId = (int)$this->db->query("SELECT id FROM exams WHERE title = 'Ujian Edit Guru' ORDER BY id DESC LIMIT 1")->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        ob_start();
        $this->router->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$examId}/edit"]
        ));
        $output = html_entity_decode((string)ob_get_clean());

        $this->assertStringContainsString('Mapel Scope Ujian EditOwn', $output);
        $this->assertStringNotContainsString('Mapel Scope Ujian EditOther', $output);
        $this->assertNotSame($ownSubjectId, $otherSubjectId);
    }

    public function testStoreRejectsMalformedClassIds(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $body = $this->examStoreBody($subjectId, 'Ujian Kelas Invalid');
        $body['class_ids'] = ['bukan-id'];

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(422);
        $this->router->dispatch($this->post('/admin/exams', $body));
    }

    public function testStoreRejectsUnknownClassId(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $body = $this->examStoreBody($subjectId, 'Ujian Kelas Tidak Ada');
        $body['class_ids'] = ['99999999'];

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('tidak ditemukan atau tidak aktif');
        $this->router->dispatch($this->post('/admin/exams', $body));
    }

    public function testStoreRejectsTitleBeyondServerLimit(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $body = $this->examStoreBody($subjectId, str_repeat('x', 181));

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Judul ujian maksimal 180 karakter');
        $this->router->dispatch($this->post('/admin/exams', $body));
    }

    public function testStoreRejectsDurationBeyondServerLimit(): void
    {
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $body = $this->examStoreBody($subjectId, 'Ujian Durasi Invalid');
        $body['duration_minutes'] = '601';

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Durasi ujian harus antara 1 dan 600 menit');
        $this->router->dispatch($this->post('/admin/exams', $body));
    }

    public function testChangingSubjectClearsPreviousQuestionPool(): void
    {
        $newSubjectId = $this->createScopeSubject('ClearPool');
        $body = $this->examStoreBody($newSubjectId, 'Ujian Ganti Mapel');
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $body['class_ids'] = [(string)$classId];

        $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $storedSubjectId = (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn();
        $this->assertSame($newSubjectId, $storedSubjectId);
        $poolCount = (int)$this->db->query("SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}")->fetchColumn();
        $this->assertSame(0, $poolCount);
    }

    public function testPublishRejectsExamWithoutUsableToken(): void
    {
        $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$this->examId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('belum ada token aktif');
        $this->router->dispatch($this->post("/admin/exams/{$this->examId}/status", ['status' => 'published']));
    }

    public function testPublishRejectsClosedExamWindow(): void
    {
        $this->db->prepare("UPDATE exams SET closes_at = '2020-01-01 00:00:00' WHERE id = ?")->execute([$this->examId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('jendela waktu ujian sudah berakhir');
        $this->router->dispatch($this->post("/admin/exams/{$this->examId}/status", ['status' => 'published']));
    }

    public function testChangingPublishedExamBackToDraftIsRejectedWhenSessionIsActive(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$this->examId]);
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $studentStmt = $this->db->prepare('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = ? AND u.is_active = 1 LIMIT 1');
        $studentStmt->execute([$classId]);
        $studentId = (int)$studentStmt->fetchColumn();
        if ($studentId <= 0) {
            $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
        }
        $this->assertGreaterThan(0, $studentId);

        $sessionStmt = $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at)
             VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))"
        );
        $sessionStmt->execute([$this->examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();

        try {
            $this->expectException(HttpException::class);
            $this->expectExceptionCode(422);
            $this->router->dispatch($this->post("/admin/exams/{$this->examId}/status", ['status' => 'draft']));
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
        }
    }

    public function testIndexShowsActiveTokenOnCardAndQuestionPageDoesNot(): void
    {
        $plain = strtoupper(substr(uniqid(), -8));
        (new TokenService($this->db))->issue($this->examId, (int)($_SESSION['user']['id'] ?? 0), null, null, $plain);

        $index = $this->dispatch(new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/exams'],
            ['search' => 'Integration Web Exam Test']
        ));
        $questions = $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/questions"]));

        $this->assertMatchesRegularExpression('/^[A-F0-9]{8}$/', $plain);
        $this->assertStringContainsString('>' . $plain . '</code>', $index);
        // Baris token pada kartu: klik = salin langsung, bukan pindah halaman.
        $this->assertStringContainsString('data-copy-token', $index);
        $this->assertStringContainsString('copyExamToken(this)', $index);
        $this->assertStringNotContainsString($plain, $questions);
    }

    public function testTokenPageDowngradesExpiredTokenWithoutUsingIt(): void
    {
        $plain = strtoupper(substr(uniqid(), -8));
        (new TokenService($this->db))->issue($this->examId, (int)($_SESSION['user']['id'] ?? 0), '2020-01-01 00:00:00', null, $plain);

        $this->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/tokens"]));

        $stmt = $this->db->prepare('SELECT status, usage_count FROM exam_tokens WHERE exam_id = ? AND token_hash = ?');
        $stmt->execute([$this->examId, hash('sha256', $plain)]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $this->assertSame('expired', (string)$row['status']);
        $this->assertSame(0, (int)$row['usage_count']);
    }

    public function testUsageLimitZeroIsRejected(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Batas pemakaian token');
        $this->router->dispatch($this->post("/admin/exams/{$this->examId}/tokens", [
            'expires_at' => '',
            'usage_limit' => '0',
        ]));
    }

    public function testRevokeTokenChecksExamExists(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);
        $this->router->dispatch($this->post('/admin/exams/99999999/tokens/1/revoke'));
    }

    public function testUpdateDoesNotRotateTokenFromHiddenField(): void
    {
        $before = (int)$this->db->query("SELECT COUNT(*) FROM exam_tokens WHERE exam_id = {$this->examId}")->fetchColumn();
        $subjectId = (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn();
        $body = $this->examStoreBody($subjectId, 'Ujian Tanpa Rotasi Diam-Diam');
        $body['token'] = 'ROTATE1';

        $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));

        $after = (int)$this->db->query("SELECT COUNT(*) FROM exam_tokens WHERE exam_id = {$this->examId}")->fetchColumn();
        $this->assertSame($before, $after);
        $this->assertStringNotContainsString('Token ujian diperbarui', (string)($_SESSION['flash_success'] ?? ''));
    }

    public function testEditFormKeepsInactiveSubjectAndClassSelected(): void
    {
        $inactiveSubjectId = $this->createScopeSubject('Nonaktif');
        $this->db->prepare('UPDATE subjects SET is_active = 0 WHERE id = ?')->execute([$inactiveSubjectId]);

        $className = 'Kelas Ujian Nonaktif ' . substr(uniqid(), -6);
        $this->db->prepare("INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 10, 0)")
            ->execute([$className]);
        $inactiveClassId = (int)$this->db->lastInsertId();
        $this->inactiveClassIds[] = $inactiveClassId;

        $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$inactiveSubjectId, $this->examId]);
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$this->examId, $inactiveClassId]);

        ob_start();
        $this->router->dispatch(new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => "/admin/exams/{$this->examId}/edit"]));
        $output = html_entity_decode((string)ob_get_clean());

        $this->assertStringContainsString('Mapel Scope Ujian Nonaktif (nonaktif)', $output);
        $this->assertStringContainsString('value="' . $inactiveSubjectId . '" selected', $output);
        $this->assertStringContainsString($className . ' (nonaktif)', $output);
        $this->assertStringContainsString('value="' . $inactiveClassId . '" checked', $output);
    }

    public function testForceDeleteIsBlockedWhenExamHasExecutionHistory(): void
    {
        $classId = (int)$this->db->query("SELECT class_id FROM exam_classes WHERE exam_id = {$this->examId} LIMIT 1")->fetchColumn();
        $studentId = (int)$this->db->query(
            "SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} AND u.is_active = 1 LIMIT 1"
        )->fetchColumn();
        if ($studentId <= 0) {
            $studentId = (int)$this->db->query(
                'SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1'
            )->fetchColumn();
            $sidClass = (int)$this->db->query("SELECT class_id FROM students WHERE id = {$studentId}")->fetchColumn();
            if ($sidClass > 0) {
                $this->db->prepare('INSERT IGNORE INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$this->examId, $sidClass]);
            }
        }
        $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at, device_hash)
             VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 30 MINUTE), 'device-force')"
        )->execute([$this->examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();
        $this->db->prepare(
            "INSERT INTO exam_session_questions (session_id, question_id, display_order, points, question_type_snapshot, question_text_snapshot)
             VALUES (?, ?, 1, 1.00, 'essay', 'Soal uji hapus paksa')"
        )->execute([$sessionId, $this->questionId]);
        $sessionQuestionId = (int)$this->db->lastInsertId();
        $this->db->prepare(
            "INSERT INTO answers (session_question_id, answer_text, is_correct, awarded_points)
             VALUES (?, 'Jawaban uji hapus paksa', 1, 1.00)"
        )->execute([$sessionQuestionId]);

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}/delete", ['force' => '1']));
            $this->fail('Force delete harus ditolak untuk ujian yang memiliki riwayat pengerjaan.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Hapus paksa dinonaktifkan', $e->getMessage());
            $this->assertStringContainsString('Arsip', $e->getMessage());
        }

        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exams WHERE id = {$this->examId}")->fetchColumn());
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id = {$this->examId}")->fetchColumn());
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM answers WHERE session_question_id = {$sessionQuestionId}")->fetchColumn());

        $this->dispatch($this->post("/admin/exams/{$this->examId}/delete"));
        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $this->assertStringContainsString('arsip', strtolower((string)($_SESSION['flash_success'] ?? '')));
        $this->assertSame('archived', (string)$this->db->query("SELECT status FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testForceDeleteIsBlockedForPublishedExamWithoutSessions(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$this->examId]);

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}/delete", ['force' => '1']));
            $this->fail('Force delete harus ditolak untuk ujian yang sudah diterbitkan.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Hapus paksa dinonaktifkan', $e->getMessage());
        }

        $this->assertSame('published', (string)$this->db->query("SELECT status FROM exams WHERE id = {$this->examId}")->fetchColumn());
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}")->fetchColumn());
    }

    public function testUpdateQuestionsRejectsEmptyPoolForPublishedExam(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$this->examId]);
        $before = (int)$this->db->query("SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}")->fetchColumn();

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}/questions", ['question_ids' => []]));
            $this->fail('Ujian terbit tidak boleh dikosongkan bank soalnya.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Draft', $e->getMessage());
        }

        $after = (int)$this->db->query("SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}")->fetchColumn();
        $this->assertSame($before, $after);
        $this->assertSame('published', (string)$this->db->query("SELECT status FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testUpdateQuestionsAllowsEmptyPoolForDraftExam(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'draft' WHERE id = ?")->execute([$this->examId]);

        $this->dispatch($this->post("/admin/exams/{$this->examId}/questions", ['question_ids' => []]));

        $this->assertSame("/admin/exams/{$this->examId}/questions", Response::$lastRedirect);
        $this->assertStringContainsString('Bank soal ujian diperbarui', (string)($_SESSION['flash_success'] ?? ''));
        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = {$this->examId}")->fetchColumn());
    }

    public function testForceDeleteIsAdminOnly(): void
    {
        $subjectId = (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn();
        $this->actAsTeacherWithSubject($subjectId);

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}/delete", ['force' => '1']));
            $this->fail('Hapus paksa harus ditolak untuk guru.');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testPublishedExamCanOnlyExtendClosesAt(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published', closes_at = '2030-01-02 00:00:00' WHERE id = ?")->execute([$this->examId]);

        $this->dispatch($this->post("/admin/exams/{$this->examId}", [
            'closes_at' => '2030-01-03 00:00',
        ]));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $this->assertStringContainsString('diperpanjang', (string)($_SESSION['flash_success'] ?? ''));
        $this->assertSame('2030-01-03 00:00:00', (string)$this->db->query("SELECT closes_at FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testDraftExamCanCustomizeLateTolerance(): void
    {
        $body = $this->examStoreBody(
            (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn(),
            'Integration Web Exam Test'
        );
        $body['late_tolerance_minutes'] = '30';

        $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $this->assertSame(30, (int)$this->db->query("SELECT late_tolerance_minutes FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testPublishedExamCanIncreaseLateTolerance(): void
    {
        $this->db->prepare(
            "UPDATE exams SET status = 'published', closes_at = '2030-01-02 00:00:00', late_tolerance_minutes = 15 WHERE id = ?"
        )->execute([$this->examId]);

        $this->dispatch($this->post("/admin/exams/{$this->examId}", [
            'closes_at' => '2030-01-02 00:00',
            'late_tolerance_minutes' => '30',
        ]));

        $this->assertSame('/admin/exams', Response::$lastRedirect);
        $this->assertSame(30, (int)$this->db->query("SELECT late_tolerance_minutes FROM exams WHERE id = {$this->examId}")->fetchColumn());
        $this->assertStringContainsString('Toleransi keterlambatan', (string)($_SESSION['flash_success'] ?? ''));

        $auditCount = (int)$this->db->query("SELECT COUNT(*) FROM activity_logs WHERE action = 'exams.extend_late_tolerance' AND entity_type = 'exams' AND entity_id = {$this->examId}")->fetchColumn();
        $this->assertGreaterThan(0, $auditCount);
    }

    public function testPublishedExamRejectsReducedLateTolerance(): void
    {
        $this->db->prepare(
            "UPDATE exams SET status = 'published', closes_at = '2030-01-02 00:00:00', late_tolerance_minutes = 30 WHERE id = ?"
        )->execute([$this->examId]);

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}", [
                'closes_at' => '2030-01-02 00:00',
                'late_tolerance_minutes' => '10',
            ]));
            $this->fail('Pengurangan toleransi ujian terbit harus ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Toleransi keterlambatan', $e->getMessage());
        }
        $this->assertSame(30, (int)$this->db->query("SELECT late_tolerance_minutes FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testPublishedExamRejectsShortenedClosesAt(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published', closes_at = '2030-01-02 00:00:00' WHERE id = ?")->execute([$this->examId]);
        $body = $this->examStoreBody((int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn(), 'Integration Web Exam Test');
        $body['closes_at'] = '2030-01-01 12:00';

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));
            $this->fail('Perpendekan closes_at ujian terbit harus ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('diperpanjang', $e->getMessage());
        }
    }

    public function testPublishedExamRejectsStructuralChanges(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$this->examId]);
        $body = $this->examStoreBody((int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn(), 'Judul Diubah Saat Terbit');
        $body['closes_at'] = '2030-01-03 00:00';

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));
            $this->fail('Perubahan struktural ujian terbit harus ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Draft', $e->getMessage());
        }
        $this->assertSame('Integration Web Exam Test', (string)$this->db->query("SELECT title FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testPublishedExamWithFinishedSessionCannotReturnToDraft(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$this->examId]);
        $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
        $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))")->execute([$this->examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();
        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}/status", ['status' => 'draft']));
            $this->fail('Ujian dengan riwayat selesai tidak boleh kembali ke Draft.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('salinan ujian baru', $e->getMessage());
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
        }
        $this->assertSame('published', (string)$this->db->query("SELECT status FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testFinishedSessionBlocksStructuralEditEvenInDraft(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'draft' WHERE id = ?")->execute([$this->examId]);
        $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
        $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))")->execute([$this->examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();
        $body = $this->examStoreBody((int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn(), 'Judul Berubah');
        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));
            $this->fail('Edit struktural harus ditolak saat ada riwayat sesi selesai.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('riwayat sesi selesai', $e->getMessage());
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
        }
        $this->assertSame('Integration Web Exam Test', (string)$this->db->query("SELECT title FROM exams WHERE id = {$this->examId}")->fetchColumn());
    }

    public function testPublishedExamCannotChangeQuestionPoolDirectly(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$this->examId]);
        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}/questions", ['question_ids' => [1]]));
            $this->fail('Pool ujian terbit tidak boleh diubah langsung.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Draft', $e->getMessage());
        }
    }

    public function testPublishedExamWithActiveSessionCanExtendClosesAtOnly(): void
    {
        $this->db->prepare("UPDATE exams SET status = 'published', closes_at = '2030-01-02 00:00:00' WHERE id = ?")->execute([$this->examId]);
        $studentId = (int)$this->db->query('SELECT s.id FROM students s JOIN users u ON u.id = s.user_id WHERE u.is_active = 1 LIMIT 1')->fetchColumn();
        $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))")
            ->execute([$this->examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();

        try {
            $this->dispatch($this->post("/admin/exams/{$this->examId}", ['closes_at' => '2030-01-03 00:00']));
            $this->assertSame('/admin/exams', Response::$lastRedirect);
            $this->assertSame('2030-01-03 00:00:00', (string)$this->db->query("SELECT closes_at FROM exams WHERE id = {$this->examId}")->fetchColumn());
            $this->assertStringContainsString('diperpanjang', (string)($_SESSION['flash_success'] ?? ''));

            $auditCount = (int)$this->db->query("SELECT COUNT(*) FROM activity_logs WHERE action = 'exams.extend_close' AND entity_type = 'exams' AND entity_id = {$this->examId}")->fetchColumn();
            $this->assertGreaterThan(0, $auditCount);

            $body = $this->examStoreBody((int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$this->examId}")->fetchColumn(), 'Judul Saat Ada Sesi Aktif');
            $body['closes_at'] = '2030-01-04 00:00';
            try {
                $this->dispatch($this->post("/admin/exams/{$this->examId}", $body));
                $this->fail('Perubahan struktural harus tetap terkunci saat sesi aktif.');
            } catch (HttpException $e) {
                $this->assertSame(409, $e->statusCode);
                $this->assertStringContainsString('sesi aktif', $e->getMessage());
            }

            $this->db->prepare("UPDATE exams SET closes_at = '2030-01-03 00:00:00' WHERE id = ?")->execute([$this->examId]);
            try {
                $this->dispatch($this->post("/admin/exams/{$this->examId}", ['closes_at' => '2030-01-02 00:00']));
                $this->fail('Percepatan closes_at harus ditolak saat sesi aktif.');
            } catch (HttpException $e) {
                $this->assertSame(422, $e->statusCode);
                $this->assertStringContainsString('diperpanjang', $e->getMessage());
            }
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
        }
    }

    public function testUmumQuestionsAreIncludedForParallelRombelsWithoutDuplication(): void
    {
        $subjectId = $this->createScopeSubject('UmumMulti');
        $suffix = strtoupper(substr(uniqid(), -6));
        $classIds = [];
        foreach (['XI-A', 'XI-B', 'XI-C'] as $prefix) {
            $this->db->prepare(
                "INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 11, 1)"
            )->execute(["{$prefix}-{$suffix}"]);
            $cid = (int)$this->db->lastInsertId();
            $classIds[] = $cid;
            $this->dedupeClassIds[] = $cid;
        }

        $adminId = (int)($_SESSION['user']['id'] ?? 0);
        $insertQ = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, class_id, default_points, is_active)
             VALUES (?, ?, 'single_choice', ?, NULL, 1.00, 1)"
        );
        $insertOpt = $this->db->prepare(
            'INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct) VALUES (?, ?, ?, NULL, ?)'
        );

        for ($i = 1; $i <= 45; $i++) {
            $insertQ->execute([$subjectId, $adminId, "Soal Umum {$i} {$suffix}"]);
            $qid = (int)$this->db->lastInsertId();
            $this->dedupeQuestionIds[] = $qid;
            $insertOpt->execute([$qid, 'A', "Opsi A {$i}", 1]);
            $insertOpt->execute([$qid, 'B', "Opsi B {$i}", 0]);
        }

        $title = "Ujian Umum Multi Rombel {$suffix}";
        $body = $this->examStoreBody($subjectId, $title);
        $body['class_ids'] = array_map('strval', $classIds);
        $body['opens_at'] = '2020-01-01 00:00';
        $body['closes_at'] = '2035-12-31 23:59';
        $this->dispatch($this->post('/admin/exams', $body));

        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $this->assertStringContainsString('45 soal tersinkron', (string)($_SESSION['flash_success'] ?? ''));

        $examStmt = $this->db->prepare('SELECT id FROM exams WHERE title = ? ORDER BY id DESC LIMIT 1');
        $examStmt->execute([$title]);
        $examId = (int)$examStmt->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        $classCountStmt = $this->db->prepare('SELECT COUNT(*) FROM exam_classes WHERE exam_id = ?');
        $classCountStmt->execute([$examId]);
        $this->assertSame(3, (int)$classCountStmt->fetchColumn());

        $poolCountStmt = $this->db->prepare('SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = ?');
        $poolCountStmt->execute([$examId]);
        $this->assertSame(45, (int)$poolCountStmt->fetchColumn());

        // Pastikan setiap rombel paralel (XI A, XI B, XI C) menerima 45 soal unik yang sama di snapshot sesi.
        $this->db->prepare("UPDATE exams SET status = 'published' WHERE id = ?")->execute([$examId]);
        $tokenService = new TokenService($this->db);
        $plainToken = $tokenService->issue($examId, $adminId, null, 10);
        $examService = new \App\Services\ExamService($this->db, $tokenService);

        $createdUserIds = [];
        $createdStudentIds = [];
        try {
            foreach ($classIds as $idx => $cid) {
                $uname = 'siswa_umum_' . strtolower($suffix) . '_' . $idx;
                $this->db->prepare(
                    "INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'hash', ?, 'student', 1)"
                )->execute([$uname, "Siswa Umum {$idx}"]);
                $uid = (int)$this->db->lastInsertId();
                $createdUserIds[] = $uid;

                $this->db->prepare(
                    'INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)'
                )->execute([$uid, $cid, "NIS-{$suffix}-{$idx}"]);
                $sid = (int)$this->db->lastInsertId();
                $createdStudentIds[] = $sid;

                $session = $examService->startOrResume($sid, $examId, $plainToken, '127.0.0.1', 'PHPUnit-MultiRombel');
                $sqStmt = $this->db->prepare('SELECT COUNT(DISTINCT question_id) FROM exam_session_questions WHERE session_id = ?');
                $sqStmt->execute([(int)$session['id']]);
                $this->assertSame(45, (int)$sqStmt->fetchColumn());
            }
        } finally {
            $this->cleanupExamArtifacts($examId);
            foreach ($createdStudentIds as $sid) {
                $this->db->prepare('DELETE FROM students WHERE id = ?')->execute([$sid]);
            }
            foreach ($createdUserIds as $uid) {
                $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$uid]);
            }
        }
    }

    public function testSeparateExamForParallelClassIncludesSiblingQuestions(): void
    {
        // Impor soal hanya ke kelas A; jadwal untuk kelas B SAJA tetap mendapat
        // soal karena kelas sejajar (jenjang + tahun ajaran sama) berbagi satu
        // kumpulan soal — kelas B tidak pernah mendapat paket kosong.
        $subjectId = $this->createScopeSubject('ParSibling');
        $suffix = strtoupper(substr(uniqid(), -6));
        foreach (['PAR-A', 'PAR-B'] as $prefix) {
            $this->db->prepare(
                "INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2099/2100', 99, 1)"
            )->execute(["{$prefix}-{$suffix}"]);
            $this->dedupeClassIds[] = (int)$this->db->lastInsertId();
        }
        [$classA, $classB] = array_slice($this->dedupeClassIds, -2);

        $adminId = (int)($_SESSION['user']['id'] ?? 0);
        $insertQ = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, class_id, default_points, is_active)
             VALUES (?, ?, 'single_choice', ?, ?, 1.00, 1)"
        );
        for ($i = 1; $i <= 3; $i++) {
            $insertQ->execute([$subjectId, $adminId, "Soal Saudara {$i} {$suffix}", $classA]);
            $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();
        }

        $title = "Ujian Saudara {$suffix}";
        $body = $this->examStoreBody($subjectId, $title);
        $body['class_ids'] = [(string)$classB]; // hanya kelas B, tanpa kelas A
        $body['opens_at'] = '2020-01-01 00:00';
        $body['closes_at'] = '2035-12-31 23:59';
        $this->dispatch($this->post('/admin/exams', $body));

        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $this->assertStringContainsString(
            '3 soal tersinkron',
            (string)($_SESSION['flash_success'] ?? ''),
            'Jadwal kelas B harus menyerap soal yang tersimpan di kelas sejajar A.'
        );

        $examStmt = $this->db->prepare('SELECT id FROM exams WHERE title = ? ORDER BY id DESC LIMIT 1');
        $examStmt->execute([$title]);
        $examId = (int)$examStmt->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        $poolStmt = $this->db->prepare('SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = ?');
        $poolStmt->execute([$examId]);
        $this->assertSame(3, (int)$poolStmt->fetchColumn());
    }

    public function testChangingExamSubjectResyncsQuestionPool(): void
    {
        $subjectA = $this->createScopeSubject('SubjChgA');
        $subjectB = $this->createScopeSubject('SubjChgB');
        $adminId = (int)($_SESSION['user']['id'] ?? 0);

        $insertQ = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, 'single_choice', ?, 1.00, 1)"
        );
        for ($i = 1; $i <= 2; $i++) {
            $insertQ->execute([$subjectA, $adminId, "Soal Mapel A {$i}"]);
            $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();
        }
        for ($i = 1; $i <= 3; $i++) {
            $insertQ->execute([$subjectB, $adminId, "Soal Mapel B {$i}"]);
            $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();
        }

        $title = 'Ujian Ganti Mapel ' . strtoupper(substr(uniqid(), -6));
        $body = $this->examStoreBody($subjectA, $title);
        $body['opens_at'] = '2020-01-01 00:00';
        $body['closes_at'] = '2035-12-31 23:59';
        $this->dispatch($this->post('/admin/exams', $body));
        $this->assertStringContainsString('2 soal tersinkron', (string)($_SESSION['flash_success'] ?? ''));

        $examStmt = $this->db->prepare('SELECT id FROM exams WHERE title = ? ORDER BY id DESC LIMIT 1');
        $examStmt->execute([$title]);
        $examId = (int)$examStmt->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        // Ganti mapel: pool lama tidak berlaku dan harus disinkronkan ulang ke
        // mapel baru (3 soal), bukan dibiarkan kosong tanpa pemberitahuan.
        $updateBody = $this->examStoreBody($subjectB, $title);
        $updateBody['opens_at'] = '2020-01-01 00:00';
        $updateBody['closes_at'] = '2035-12-31 23:59';
        $this->dispatch($this->post('/admin/exams/' . $examId, $updateBody));

        $this->assertSame('/admin/exams', (string)Response::$lastRedirect);
        $this->assertStringContainsString(
            'Bank soal disinkronkan ulang: 3 soal',
            (string)($_SESSION['flash_success'] ?? ''),
            'Ganti mapel harus resync bank soal dan memberi tahu jumlahnya.'
        );

        $poolStmt = $this->db->prepare('SELECT COUNT(*) FROM exam_question_pool WHERE exam_id = ?');
        $poolStmt->execute([$examId]);
        $this->assertSame(3, (int)$poolStmt->fetchColumn());
    }

    public function testAllocationPageShowsClassLabelForQuestions(): void
    {
        $subjectId = $this->createScopeSubject('AllocLabel');
        $suffix = strtoupper(substr(uniqid(), -6));
        $this->db->prepare(
            "INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2099/2100', 99, 1)"
        )->execute(["ALLOC-{$suffix}"]);
        $classId = (int)$this->db->lastInsertId();
        $this->dedupeClassIds[] = $classId;

        $adminId = (int)($_SESSION['user']['id'] ?? 0);
        $insertQ = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, class_id, default_points, is_active)
             VALUES (?, ?, 'single_choice', ?, ?, 1.00, 1)"
        );
        $insertQ->execute([$subjectId, $adminId, "Soal Umum Alokasi {$suffix}", null]);
        $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();
        $insertQ->execute([$subjectId, $adminId, "Soal Kelas Alokasi {$suffix}", $classId]);
        $this->dedupeQuestionIds[] = (int)$this->db->lastInsertId();

        $title = 'Ujian Alokasi ' . $suffix;
        $body = $this->examStoreBody($subjectId, $title);
        $body['opens_at'] = '2020-01-01 00:00';
        $body['closes_at'] = '2035-12-31 23:59';
        $this->dispatch($this->post('/admin/exams', $body));

        $examStmt = $this->db->prepare('SELECT id FROM exams WHERE title = ? ORDER BY id DESC LIMIT 1');
        $examStmt->execute([$title]);
        $examId = (int)$examStmt->fetchColumn();
        $this->createdExamId = $examId;
        $this->assertGreaterThan(0, $examId);

        $html = $this->dispatch(new Request([
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => "/admin/exams/{$examId}/questions",
        ]));

        $this->assertStringContainsString(
            'XCIX',
            $html,
            'Soal kelas berjenjang harus menampilkan label jenjang romawi.'
        );
        $this->assertStringContainsString(
            'Umum',
            $html,
            'Soal tanpa kelas harus menampilkan label Umum.'
        );
    }
}


