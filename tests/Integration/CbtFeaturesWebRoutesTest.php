<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\RateLimiter;
use App\Services\ExamService;
use App\Services\MonitoringService;
use App\Services\AuditService;
use App\Services\TokenAttemptLimiter;
use App\Services\TokenService;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PDO;

/**
 * Verifikasi fitur CBT batch Tahap 15:
 * batas percobaan, mode latihan, pemetaan mapel guru, leger, backup, topik soal.
 */
final class CbtFeaturesWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private string $csrf = 'test-csrf-token';
    private array $cleanupExams = [];
    private array $cleanupQuestions = [];
    private array $cleanupTeachers = [];
    private array $cleanupOther = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
    }

    protected function tearDown(): void
    {
        // Hapus fixture milik test ini (judul/text diawali 'CbtFeature'/'Test Exam Cbt')
        $this->db->exec("DELETE FROM exam_session_options WHERE session_question_id IN (SELECT id FROM exam_session_questions WHERE session_id IN (SELECT id FROM exam_sessions WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%')))");
        $this->db->exec("DELETE FROM answers WHERE session_question_id IN (SELECT id FROM exam_session_questions WHERE session_id IN (SELECT id FROM exam_sessions WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%')))");
        $this->db->exec("DELETE FROM exam_session_questions WHERE session_id IN (SELECT id FROM exam_sessions WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%'))");
        $this->db->exec("DELETE FROM exam_sessions WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%')");
        $this->db->exec("DELETE FROM exam_question_pool WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%')");
        $this->db->exec("DELETE FROM exam_classes WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%')");
        $this->db->exec("DELETE FROM exam_tokens WHERE exam_id IN (SELECT id FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%')");
        $this->db->exec("DELETE FROM exams WHERE title LIKE 'CbtFeature%' OR title LIKE 'Test Exam Cbt%'");
        $this->db->exec("DELETE FROM questions WHERE question_text LIKE '%CbtFeature soal topik uji%'");
        $this->db->exec('DELETE FROM teacher_subjects WHERE teacher_id IN (SELECT id FROM teachers WHERE user_id IN (SELECT id FROM users WHERE username LIKE "cbtfeature%"))');
        $this->db->exec('DELETE FROM teachers WHERE user_id IN (SELECT id FROM users WHERE username LIKE "cbtfeature%")');
        $this->db->exec('DELETE FROM users WHERE username LIKE "cbtfeature%"');
        $this->db->exec("DELETE FROM users WHERE username LIKE 'cbtfhw_%'");
        $this->db->exec("DELETE FROM classes WHERE name LIKE 'Kelas CbtFeature%'");
        $this->db->exec("DELETE FROM subjects WHERE name LIKE 'Mapel CbtFeature%'");

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['last_activity']);
    }

    /** Admin login + router. */
    private function actAsAdmin(): array
    {
        $admin = $this->db->query("SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($admin);
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => $admin['username'],
            'name' => $admin['full_name'],
            'role' => 'admin',
        ];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
        return $admin;
    }

    /** Guru login + router (user guru dibuat di sini). */
    private function actAsTeacher(int $subjectId): array
    {
        $username = 'cbtfeature_teacher_' . uniqid();
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Guru CbtFeature', 'teacher', 1)")
            ->execute([$username]);
        $userId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')
            ->execute([$userId, 'CBTF-' . substr((string)time(), -8)]);
        $teacherId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)')
            ->execute([$teacherId, $subjectId]);

        $_SESSION['user'] = [
            'id' => $userId,
            'username' => $username,
            'name' => 'Guru CbtFeature',
            'role' => 'teacher',
        ];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';

        return ['teacher_id' => $teacherId, 'user_id' => $userId, 'username' => $username];
    }

    private function get(string $path, ?array $query = null): string
    {
        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $path],
            $query ?? [],
            []
        );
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

    /** Dispatch route, tulis output biner ke file sementara, lalu muat sebagai spreadsheet. */
    private function captureXlsx(string $path, array $query): \PhpOffice\PhpSpreadsheet\Spreadsheet
    {
        $bytes = $this->get($path, $query);
        $file = tempnam(sys_get_temp_dir(), 'leger_');
        file_put_contents($file, $bytes);
        return IOFactory::load($file);
    }

    private function expectGetException(string $path, int $code, ?array $query = null): HttpException
    {
        try {
            $this->get($path, $query);
            $this->fail("Expected HttpException {$code} for {$path}");
        } catch (HttpException $e) {
            $this->assertSame($code, $e->statusCode);
            return $e;
        }
        throw new \LogicException('unreachable');
    }

    private function post(string $path, array $post): string
    {
        ob_start();
        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            $post
        );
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

    /** Ujian published + kelas (default kelas pertama) + sesi submitted untuk siswa pertama kelas itu. */
    private function makeExam(string $title, array $extra = [], ?int $classId = null, ?int $subjectId = null): array
    {
        $subjectId ??= (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $classId ??= (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $studentId = (int)$this->db->query("SELECT id FROM students WHERE class_id = {$classId} LIMIT 1")->fetchColumn();

        $cols = ['subject_id', 'created_by', 'title', 'opens_at', 'closes_at', 'duration_minutes', 'status'];
        $vals = array_merge(
            [$subjectId, (int)($_SESSION['user']['id'] ?? 0), $title, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 60, 'published'],
            array_values($extra)
        );
        if ($extra !== []) {
            foreach (array_keys($extra) as $col) {
                $cols[] = $col;
            }
        }

        $colSql = implode(', ', $cols);
        $ph = implode(',', array_fill(0, count($vals), '?'));
        $stmt = $this->db->prepare("INSERT INTO exams ({$colSql}) VALUES ({$ph})");
        $stmt->execute($vals);
        $examId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classId]);

        return ['exam_id' => $examId, 'subject_id' => $subjectId, 'class_id' => $classId, 'student_id' => $studentId];
    }

    private function makeSubmittedSession(int $examId, int $studentId, ?float $score = 80.0, ?float $maxScore = 100.0): int
    {
        $stmt = $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at, submitted_at, score, max_score)
             VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE), NOW(), ?, ?)"
        );
        $stmt->execute([$examId, $studentId, $score, $maxScore]);
        return (int)$this->db->lastInsertId();
    }

    /** Kelas dan siswa baru agar agregat leger tidak bercampur data uji lain. */
    private function makeLegerFixture(string $label): array
    {
        $majorId = (int)$this->db->query('SELECT id FROM majors LIMIT 1')->fetchColumn();
        $this->db->prepare("INSERT INTO classes (major_id, name, academic_year, grade_level, is_active) VALUES (?, ?, '2026/2027', 12, 1)")
            ->execute([$majorId, 'Kelas CbtFeature ' . $label]);
        $classId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', ?, 'student', 1)")
            ->execute(['cbtfeature_leger_' . uniqid(), 'Siswa ' . $label . ' CbtFeature']);
        $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)')
            ->execute([(int)$this->db->lastInsertId(), $classId, 'CBTLGR' . strtoupper(substr(uniqid(), -6))]);

        return [
            'class_id' => $classId,
            'student_id' => (int)$this->db->lastInsertId(),
            'subject_id' => (int)$this->db->query('SELECT id FROM subjects ORDER BY id ASC LIMIT 1')->fetchColumn(),
        ];
    }

    public function testAttemptLimitBlocksAfterFinishedSessions(): void
    {
        $this->actAsAdmin();
        $f = $this->makeExam('Test Exam Cbt attempt limit', ['max_attempts' => 2]);
        $this->makeSubmittedSession($f['exam_id'], $f['student_id'], 70.0);
        $this->makeSubmittedSession($f['exam_id'], $f['student_id'], 80.0);

        $service = new ExamService($this->db, new TokenService($this->db));
        try {
            $service->startOrResume($f['student_id'], $f['exam_id'], 'ABCD1234', '127.0.0.1', 'ua-test');
            $this->fail('Expected attempt limit HttpException');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
            $this->assertSame('Kesempatan ujian telah habis (2 percobaan). Minta guru untuk remedial.', $e->getMessage());
        }
    }

    public function testCancelledSessionBlocksRestartUntilProctorReopens(): void
    {
        $this->actAsAdmin();
        $f = $this->makeExam('Test Exam Cbt cancelled retry');
        $stmt = $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'cancelled', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))"
        );
        $stmt->execute([$f['exam_id'], $f['student_id']]);
        $cancelledSessionId = (int)$this->db->lastInsertId();

        // Token aktif + satu soal di pool agar start bisa diproses penuh
        $this->db->prepare("INSERT INTO exam_tokens (exam_id, token_hash, status, created_by, usage_count) VALUES (?, ?, 'active', ?, 0)")
            ->execute([$f['exam_id'], hash('sha256', 'ABCD1234'), (int)$_SESSION['user']['id']]);
        $qStmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, is_active) VALUES (?, ?, 'single_choice', 'CbtFeature soal pool', 1)");
        $qStmt->execute([$f['subject_id'], (int)$_SESSION['user']['id']]);
        $questionId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', 'Opsi A', 1)")
            ->execute([$questionId]);
        $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 10.00)')
            ->execute([$f['exam_id'], $questionId]);

        $service = new ExamService($this->db, new TokenService($this->db));

        // Sesi yang dibatalkan pengawas tidak boleh langsung dimulai ulang.
        try {
            $service->startOrResume($f['student_id'], $f['exam_id'], 'ABCD1234', '127.0.0.1', 'ua-test');
            $this->fail('Sesi cancelled harus menolak start baru sampai pengawas membukanya.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
            $this->assertStringContainsString('dibatalkan pengawas', $e->getMessage());
        }

        // Pengawas membuka kembali sesi yang sama; siswa melanjutkan dari jawaban terakhir.
        (new MonitoringService($this->db, new AuditService($this->db)))
            ->resetSession($cancelledSessionId, (int)$_SESSION['user']['id'], 'Dibuka kembali oleh pengawas');
        $state = $service->startOrResume($f['student_id'], $f['exam_id'], 'ABCD1234', '127.0.0.1', 'ua-test');
        $this->assertSame('in_progress', $state['status']);
        $this->assertSame($cancelledSessionId, (int)$state['id']);
    }

    public function testTokenGuessingIsRateLimitedOnStudentStartRoute(): void
    {
        $previousEnv = $_ENV['APP_ENV'] ?? null;
        $_ENV['APP_ENV'] = 'local';
        $key = null;

        try {
            $this->actAsAdmin();
            $f = $this->makeExam('CbtFeature rate limit');
            $student = $this->db->prepare('SELECT user_id FROM students WHERE id = ?');
            $student->execute([$f['student_id']]);
            $studentUser = $student->fetch(PDO::FETCH_ASSOC);

            $_SESSION['user'] = [
                'id' => (int)$studentUser['user_id'],
                'username' => 'cbtfhw_ratelimit',
                'name' => 'Siswa Rate Limit',
                'role' => 'student',
            ];
            $_SESSION['_csrf'] = $this->csrf;
            $_SESSION['last_activity'] = time();
            $this->router = new Router();
            $router = $this->router;
            require dirname(__DIR__, 2) . '/routes/web.php';

            $limiter = new TokenAttemptLimiter();
            $key = $limiter->key($f['student_id'], $f['exam_id']);
            RateLimiter::clear($key);
            $path = '/api/exams/' . $f['exam_id'] . '/start';

            for ($i = 0; $i < 8; $i++) {
                try {
                    $this->post($path, ['_csrf' => $this->csrf, 'token' => 'WRONG123']);
                    $this->fail('Wrong token should be rejected.');
                } catch (HttpException $e) {
                    $this->assertSame(422, $e->statusCode);
                }
            }

            try {
                $this->post($path, ['_csrf' => $this->csrf, 'token' => 'WRONG123']);
                $this->fail('The ninth token guess should be rate limited.');
            } catch (HttpException $e) {
                $this->assertSame(429, $e->statusCode);
                $this->assertStringContainsString('Terlalu banyak percobaan token', $e->getMessage());
            }
        } finally {
            if ($key !== null) {
                RateLimiter::clear($key);
            }
            if ($previousEnv === null) {
                unset($_ENV['APP_ENV']);
            } else {
                $_ENV['APP_ENV'] = $previousEnv;
            }
        }
    }

    public function testPracticeExamHiddenFromResults(): void
    {
        $this->actAsAdmin();
        $f = $this->makeExam('CbtFeature latihan', ['is_practice' => 1]);
        $this->makeSubmittedSession($f['exam_id'], $f['student_id'], 90.0);

        $results = $this->get('/admin/reports/results');
        $this->assertStringNotContainsString('CbtFeature latihan', $results);
    }

    public function testPracticeSessionVisibleForStudentHistory(): void
    {
        $this->actAsAdmin();
        $f = $this->makeExam('CbtFeature latihan history', ['is_practice' => 1, 'show_result' => 0]);
        $this->makeSubmittedSession($f['exam_id'], $f['student_id'], 55.0);

        // Siswa melihat hasil latihan meski show_result = 0
        $student = $this->db->prepare('SELECT user_id FROM students WHERE id = ?');
        $student->execute([$f['student_id']]);
        $studentUser = $student->fetch(PDO::FETCH_ASSOC);
        $_SESSION['user'] = [
            'id' => (int)$studentUser['user_id'],
            'username' => 'siswa-cbtfeature',
            'name' => 'Siswa',
            'role' => 'student',
        ];
        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';

        $html = $this->get('/student/history');
        $this->assertStringContainsString('CbtFeature latihan history', $html);
        $this->assertStringContainsString('LATIHAN', $html);
        $this->assertStringContainsString('55,0', $html);
    }

    public function testTeacherScopeFiltersExamListAndReports(): void
    {
        // Mapel kedua (baru) agar guru tidak diampu di situ
        $this->db->prepare("INSERT INTO subjects (code, name, is_active) VALUES (?, 'Mapel CbtFeature Unscoped', 1)")
            ->execute(['CBTF' . substr((string)time(), -6)]);
        $otherSubjectId = (int)$this->db->lastInsertId();
        $this->cleanupOther[] = $otherSubjectId;

        $this->actAsTeacher((int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn());

        $scoped = $this->makeExam('CbtFeature ujian ampu');
        $unscoped = $this->makeExam('CbtFeature ujian lain');
        $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$otherSubjectId, $unscoped['exam_id']]);

        $list = $this->get('/admin/exams', ['search' => 'CbtFeature']);
        $this->assertStringContainsString('CbtFeature ujian ampu', $list);
        $this->assertStringNotContainsString('CbtFeature ujian lain', $list);

        // Koreksi esai ujian mapel lain ditolak
        try {
            $this->get("/admin/exams/{$unscoped['exam_id']}/essay-grading");
            $this->fail('Expected 403 for unscoped essay grading');
        } catch (HttpException $e) {
            $this->assertSame(403, $e->statusCode);
        }

        // Koreksi esai mapel yang diampu tetap bisa
        $grading = $this->get("/admin/exams/{$scoped['exam_id']}/essay-grading");
        $this->assertStringContainsString('CbtFeature ujian ampu', $grading);
    }

    public function testTeacherWithoutSubjectsSeesNothing(): void
    {
        // Guru tanpa pemetaan mapel: daftar ujian kosong (marker 1 = 0)
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Guru Kosong', 'teacher', 1)")
            ->execute(['cbtfeature_empty_' . uniqid()]);
        $userId = (int)$this->db->lastInsertId();

        $_SESSION['user'] = ['id' => $userId, 'username' => 'x', 'name' => 'Guru Kosong', 'role' => 'teacher'];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();
        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';

        $html = $this->get('/admin/exams');
        $this->assertStringContainsString('Belum Ada', $html);
    }

    public function testHomeroomTeacherSeesLegerAcrossSubjects(): void
    {
        $this->actAsAdmin();

        // Kelas baru milik fixture ini
        $majorId = (int)$this->db->query('SELECT id FROM majors LIMIT 1')->fetchColumn();
        $this->post('/admin/classes', [
            '_csrf' => $this->csrf,
            'name' => 'Kelas CbtFeature Homeroom',
            'major_id' => $majorId,
        ]);
        $classId = (int)$this->db->query("SELECT id FROM classes WHERE name = 'Kelas CbtFeature Homeroom'")->fetchColumn();
        $this->assertGreaterThan(0, $classId);

        // Siswa di kelas itu
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Siswa Homeroom CbtFeature', 'student', 1)")
            ->execute(['cbtfhw_' . uniqid()]);
        $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)')
            ->execute([(int)$this->db->lastInsertId(), $classId, 'CBTFHW' . time()]);

        // Ujian mapel KEDUA (bukan mapel wali kelas) di kelas itu
        $otherSubjectId = (int)$this->db->query('SELECT id FROM subjects ORDER BY id DESC LIMIT 1')->fetchColumn();
        $otherSubjectName = (string)$this->db->query("SELECT name FROM subjects WHERE id = {$otherSubjectId}")->fetchColumn();
        $f = $this->makeExam('CbtFeature leger lintas mapel', [], $classId, $otherSubjectId);
        $this->makeSubmittedSession($f['exam_id'], $f['student_id'], 88.0);

        // Guru tanpa mapel, ditunjuk jadi wali kelas lewat UI admin
        $username = 'cbtfeature_homeroom_' . uniqid();
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Wali CbtFeature', 'teacher', 1)")
            ->execute([$username]);
        $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)')
            ->execute([(int)$this->db->lastInsertId(), 'CBTFHW-' . time()]);
        $teacherId = (int)$this->db->lastInsertId();
        $this->post("/admin/classes/{$classId}", [
            '_csrf' => $this->csrf,
            'name' => 'Kelas CbtFeature Homeroom',
            'major_id' => $majorId,
            'homeroom_teacher_id' => $teacherId,
        ]);
        $this->assertSame($teacherId, (int)$this->db->query("SELECT homeroom_teacher_id FROM classes WHERE id = {$classId}")->fetchColumn());

        // Wali kelas melihat leger kelasnya lintas mapel
        $_SESSION['user'] = ['id' => (int)$this->db->query("SELECT user_id FROM teachers WHERE id = {$teacherId}")->fetchColumn(), 'username' => $username, 'name' => 'Wali CbtFeature', 'role' => 'teacher'];
        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';

        $html = $this->get('/admin/reports/leger', ['class_id' => $classId]);
        $this->assertStringContainsString($otherSubjectName, $html);
        $this->assertStringContainsString('88,0', $html);
    }

    public function testLegerRendersSubjectSummary(): void
    {
        $this->actAsAdmin();
        $fixture = $this->makeLegerFixture('Render');
        $f = $this->makeExam('CbtFeature leger ujian', [], $fixture['class_id'], $fixture['subject_id']);
        $this->makeSubmittedSession($f['exam_id'], $fixture['student_id'], 75.5);

        $studentName = (string)$this->db->query("SELECT u.full_name FROM students st JOIN users u ON u.id = st.user_id WHERE st.id = {$fixture['student_id']}")->fetchColumn();
        $subjectName = (string)$this->db->query("SELECT name FROM subjects WHERE id = {$fixture['subject_id']}")->fetchColumn();

        $html = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id']]);
        $this->assertStringContainsString('Leger Nilai', $html);
        $this->assertStringContainsString($studentName, $html);
        $this->assertStringContainsString($subjectName, $html);
        $this->assertStringContainsString('NILAI AKHIR PER MATA PELAJARAN', $html);
        $this->assertStringContainsString('RATA-RATA', $html);
        $this->assertStringContainsString('NILAI RAPOR', $html);
        $this->assertStringContainsString('75,5', $html); // format desimal Indonesia

        $excel = $this->get('/admin/reports/leger/excel', ['class_id' => $fixture['class_id']]);
        $this->assertSame('PK', substr($excel, 0, 2)); // signature file XLSX (zip)
    }

    public function testLegerCompactSummaryShowsStatsSearchAndPrintActions(): void
    {
        $this->actAsAdmin();
        $fixture = $this->makeLegerFixture('Ringkas');
        $firstStudentName = (string)$this->db->query("SELECT u.full_name FROM students st JOIN users u ON u.id = st.user_id WHERE st.id = {$fixture['student_id']}")->fetchColumn();

        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Siswa Kedua Ringkas CbtFeature', 'student', 1)")
            ->execute(['cbtfeature_leger_second_' . uniqid()]);
        $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)')
            ->execute([(int)$this->db->lastInsertId(), $fixture['class_id'], 'CBTSECOND' . time()]);
        $secondStudentName = 'Siswa Kedua Ringkas CbtFeature';

        $f = $this->makeExam('CbtFeature leger ringkas', [], $fixture['class_id'], $fixture['subject_id']);
        $this->makeSubmittedSession($f['exam_id'], $fixture['student_id'], 80.0);

        $html = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id']]);
        $this->assertStringContainsString('filter-card--leger', $html);
        $this->assertStringContainsString('stats-grid--leger', $html);
        $this->assertStringContainsString('Jumlah Siswa', $html);
        $this->assertStringContainsString('Rata-rata Kelas', $html);
        $this->assertStringContainsString('Nilai Tertinggi', $html);
        $this->assertStringContainsString('Kelengkapan Nilai', $html);
        $this->assertStringContainsString('80,0', $html);
        $this->assertStringContainsString('50%', $html);
        $this->assertStringContainsString('1 dari 2 siswa lengkap', $html);
        $this->assertStringContainsString('Lengkap', $html);
        $this->assertStringContainsString('Belum Lengkap', $html);
        $this->assertStringContainsString('leger-missing', $html);
        $this->assertStringContainsString('onclick="window.print()"', $html);
        $this->assertStringContainsString('/admin/reports/leger/pdf?class_id=' . $fixture['class_id'], $html);

        $searchHtml = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id'], 'search' => 'Kedua Ringkas']);
        $this->assertStringContainsString($secondStudentName, $searchHtml);
        $this->assertStringNotContainsString($firstStudentName, $searchHtml);

        $pdf = $this->get('/admin/reports/leger/pdf', ['class_id' => $fixture['class_id'], 'search' => 'Kedua Ringkas']);
        $this->assertNotSame('', $pdf);
        $this->assertSame('%PDF', substr($pdf, 0, 4));
    }

    public function testLegerExportDoesNotDuplicateSubjectWhenCodeMatchesName(): void
    {
        $this->actAsAdmin();
        $fixture = $this->makeLegerFixture('Dedup');
        $code = 'Mapel CbtFeature PJOK';
        $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)')->execute([$code, $code]);
        $subjectId = (int)$this->db->lastInsertId();
        $f = $this->makeExam('CbtFeature leger dedup mapel', [], $fixture['class_id'], $subjectId);
        $this->makeSubmittedSession($f['exam_id'], $fixture['student_id'], 77.0);

        $sheet = $this->captureXlsx('/admin/reports/leger/excel', ['class_id' => $fixture['class_id']])->getActiveSheet();
        $headers = array_map('strval', $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0]);
        $this->assertContains($code, $headers);
        $this->assertNotContains($code . ' - ' . $code, $headers);
    }

    public function testLegerShowsActiveExportButtonsBeforeClassChosen(): void
    {
        $this->actAsAdmin();

        $html = $this->get('/admin/reports/leger');
        $this->assertStringContainsString('page-head--leger', $html);
        $this->assertStringContainsString('Rekap nilai dan kelengkapan peserta didik per kelas.', $html);
        $this->assertStringNotContainsString('leger-subtitle-break', $html);
        $this->assertStringContainsString('Ekspor Excel', $html);
        $this->assertStringContainsString('Cetak PDF', $html);
        $this->assertStringContainsString('Pratinjau', $html);
        $this->assertStringContainsString('/admin/reports/leger/excel?class_id=0', $html);
        $this->assertStringContainsString('/admin/reports/leger/pdf?class_id=0', $html);
        $this->assertStringNotContainsString('aria-disabled="true"', $html);

        Response::$lastRedirect = null;
        $this->get('/admin/reports/leger/excel');
        $this->assertSame('/admin/reports/leger', Response::$lastRedirect);
        $this->assertSame('Pilih kelas terlebih dahulu.', $_SESSION['flash_error'] ?? null);
        unset($_SESSION['flash_error']);

        Response::$lastRedirect = null;
        $this->get('/admin/reports/leger/pdf');
        $this->assertSame('/admin/reports/leger', Response::$lastRedirect);
        $this->assertSame('Pilih kelas terlebih dahulu.', $_SESSION['flash_error'] ?? null);
        unset($_SESSION['flash_error']);
    }

    public function testLegerNormalizesScoreToSessionMaximum(): void
    {
        $this->actAsAdmin();
        $fixture = $this->makeLegerFixture('Normalisasi');
        $f = $this->makeExam('CbtFeature leger skor beda maks', [], $fixture['class_id'], $fixture['subject_id']);
        $other = $this->makeExam('CbtFeature leger skor beda maks dua', [], $fixture['class_id'], $fixture['subject_id']);
        $this->makeSubmittedSession($f['exam_id'], $fixture['student_id'], 80.0, 100.0);
        $this->makeSubmittedSession($other['exam_id'], $fixture['student_id'], 35.0, 50.0);
        $subjectName = (string)$this->db->query("SELECT name FROM subjects WHERE id = {$fixture['subject_id']}")->fetchColumn();

        $html = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id']]);
        $this->assertStringContainsString($subjectName, $html);
        $this->assertStringContainsString('75,0', $html);
        $this->assertStringContainsString('Rata-rata 2 ujian dinilai dari 2 ujian pada mapel ini', $html);

        $sheet = $this->captureXlsx('/admin/reports/leger/excel', ['class_id' => $fixture['class_id']])->getActiveSheet();
        $headers = $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0];
        $column = null;
        foreach ($headers as $index => $label) {
            if (str_contains((string)$label, $subjectName)) {
                $column = $index + 1;
                break;
            }
        }
        $this->assertNotNull($column);
        $coordinate = Coordinate::stringFromColumnIndex($column) . '2';
        $this->assertSame(75.0, (float)$sheet->getCell($coordinate)->getValue());
    }

    public function testLegerShowsSubjectColumnsAverageAndRapor(): void
    {
        $this->actAsAdmin();
        $majorId = (int)$this->db->query('SELECT id FROM majors LIMIT 1')->fetchColumn();
        $this->db->prepare("INSERT INTO classes (major_id, name, academic_year, grade_level, is_active) VALUES (?, 'Kelas CbtFeature Rapor', '2026/2027', 12, 1)")
            ->execute([$majorId]);
        $classId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', 'Siswa Rapor CbtFeature', 'student', 1)")
            ->execute(['cbtfeature_rapor_' . uniqid()]);
        $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)')
            ->execute([(int)$this->db->lastInsertId(), $classId, 'CBTRAPOR' . time()]);
        $studentId = (int)$this->db->lastInsertId();

        $subjectA = (int)$this->db->query('SELECT id FROM subjects ORDER BY id ASC LIMIT 1')->fetchColumn();
        $subjectB = (int)$this->db->query("SELECT id FROM subjects WHERE id <> {$subjectA} ORDER BY id ASC LIMIT 1")->fetchColumn();
        $this->assertGreaterThan(0, $subjectB);
        $subjectAName = (string)$this->db->query("SELECT name FROM subjects WHERE id = {$subjectA}")->fetchColumn();
        $subjectBName = (string)$this->db->query("SELECT name FROM subjects WHERE id = {$subjectB}")->fetchColumn();

        $first = $this->makeExam('CbtFeature rapor mapel A satu', [], $classId, $subjectA);
        $second = $this->makeExam('CbtFeature rapor mapel A dua', [], $classId, $subjectA);
        $third = $this->makeExam('CbtFeature rapor mapel B', [], $classId, $subjectB);
        $this->makeSubmittedSession($first['exam_id'], $studentId, 80.0);
        $this->makeSubmittedSession($second['exam_id'], $studentId, 60.0);
        $this->makeSubmittedSession($third['exam_id'], $studentId, 90.0);

        $html = $this->get('/admin/reports/leger', ['class_id' => $classId]);
        $this->assertStringContainsString($subjectAName, $html);
        $this->assertStringContainsString($subjectBName, $html);
        $this->assertStringContainsString('70,0', $html);
        $this->assertStringContainsString('90,0', $html);
        $this->assertStringContainsString('76,7', $html);
        $this->assertStringContainsString('80,0', $html);

        $sheet = $this->captureXlsx('/admin/reports/leger/excel', ['class_id' => $classId])->getActiveSheet();
        $headers = $sheet->rangeToArray('A1:' . $sheet->getHighestColumn() . '1')[0];
        $column = null;
        foreach ($headers as $index => $label) {
            if ((string)$label === 'Nilai Rapor') {
                $column = $index + 1;
                break;
            }
        }
        $this->assertNotNull($column);
        $coordinate = Coordinate::stringFromColumnIndex($column) . '2';
        $this->assertSame(80.0, (float)$sheet->getCell($coordinate)->getValue());
    }

    public function testLegerPicksBestAttemptByPercentage(): void
    {
        $this->actAsAdmin();
        $fixture = $this->makeLegerFixture('Percobaan');
        $f = $this->makeExam('CbtFeature leger percobaan terbaik', [], $fixture['class_id'], $fixture['subject_id']);
        $this->makeSubmittedSession($f['exam_id'], $fixture['student_id'], 80.0, 100.0);
        $this->makeSubmittedSession($f['exam_id'], $fixture['student_id'], 75.0, 80.0);

        $html = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id']]);
        $this->assertStringContainsString('93,8', $html);
    }

    public function testLegerPaginatesStudents(): void
    {
        $this->actAsAdmin();
        $fixture = $this->makeLegerFixture('Pagination');

        $insertUser = $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, 'x', ?, 'student', 1)");
        $insertStudent = $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)');
        for ($i = 1; $i <= 25; $i++) {
            $username = 'cbtfeature_leger_page_' . uniqid() . '_' . $i;
            $insertUser->execute([$username, 'Siswa Halaman CbtFeature ' . $i]);
            $insertStudent->execute([(int)$this->db->lastInsertId(), $fixture['class_id'], sprintf('CBTPAGE%03d', $i)]);
        }

        $this->makeExam('CbtFeature leger pagination', [], $fixture['class_id'], $fixture['subject_id']);

        $firstPage = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id'], 'page' => 1]);
        $this->assertStringContainsString('Halaman 1 dari 2', $firstPage);
        $this->assertStringContainsString('26 siswa', $firstPage);

        $secondPage = $this->get('/admin/reports/leger', ['class_id' => $fixture['class_id'], 'page' => 2]);
        $this->assertStringContainsString('Halaman 2 dari 2', $secondPage);
        $this->assertStringContainsString('page=2', $secondPage);
    }

    public function testLegerRejectsUnknownClass(): void
    {
        $this->actAsAdmin();
        $this->expectGetException('/admin/reports/leger', 404, ['class_id' => 999999]);
        $this->expectGetException('/admin/reports/leger/excel', 404, ['class_id' => 999999]);
        $this->expectGetException('/admin/reports/leger/pdf', 404, ['class_id' => 999999]);
    }

    public function testLegerExportHandlesLongClassName(): void
    {
        $this->actAsAdmin();
        $longName = 'Kelas CbtFeature ' . str_repeat('Nama Panjang ', 4);
        $this->db->prepare("INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, '2026/2027', 12, 1)")
            ->execute([$longName]);
        $classId = (int)$this->db->lastInsertId();

        $excel = $this->get('/admin/reports/leger/excel', ['class_id' => $classId]);
        $this->assertSame('PK', substr($excel, 0, 2));
    }

    public function testBackupDownloadDumpsDatabase(): void
    {
        $this->actAsAdmin();
        $dump = $this->post('/admin/settings/backup', ['_csrf' => $this->csrf]);
        $this->assertStringContainsString('-- Cadangan database smatalmuminofficial_test', $dump);
        $this->assertStringContainsString('CREATE TABLE', $dump);
        $this->assertStringContainsString('INSERT INTO', $dump);
        $this->assertStringContainsString('SET FOREIGN_KEY_CHECKS = 1;', $dump);
    }

    public function testTopicSavedOnQuestionCreate(): void
    {
        $this->actAsAdmin();
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();

        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/questions'],
            [],
            [
                '_csrf' => $this->csrf,
                'subject_id' => $subjectId,
                'question_type' => 'essay',
                'question_text' => '<p>CbtFeature soal topik uji</p>',
                'topic' => 'Topik Uji CbtFeature',
            ]
        );
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                throw $e;
            }
        }

        $stmt = $this->db->prepare("SELECT topic FROM questions WHERE question_text LIKE '%CbtFeature soal topik uji%'");
        $stmt->execute();
        $topic = $stmt->fetchColumn();
        $this->assertSame('Topik Uji CbtFeature', $topic);
    }
}
