<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Services\ExamService;
use App\Services\TokenService;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class ExamSessionConcurrencyTest extends TestCase
{
    private PDO $db;
    private PDO $db2;
    private ExamService $examService;
    private TokenService $tokenService;
    /** @var array<int, array{studentId:int, userId:int, examId:int, token:string, qId:int}> */
    private array $fixtures = [];
    /** @var int[] Exam tambahan yang dibuat langsung di dalam test. */
    private array $extraExamIds = [];
    /** @var int[] Question tambahan yang dibuat langsung di dalam test. */
    private array $extraQuestionIds = [];
    /** @var int[] Student tambahan yang dibuat langsung di dalam test. */
    private array $extraStudentIds = [];
    /** @var int[] User tambahan yang dibuat langsung di dalam test. */
    private array $extraUserIds = [];

    protected function setUp(): void
    {
        $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4';
        $this->db = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db2 = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db2->exec('SET SESSION innodb_lock_wait_timeout = 1');
        Database::setConnection($this->db);
        $this->tokenService = new TokenService($this->db);
        $this->examService = new ExamService($this->db, $this->tokenService);
    }

    protected function tearDown(): void
    {
        if ($this->db2->inTransaction()) {
            $this->db2->rollBack();
        }

        // Bersihkan fixture ujian/isi agar DB uji tidak tercemar antar-test.
        $examIds = array_values(array_unique(array_merge(
            array_map(static fn (array $f): int => (int)$f['examId'], $this->fixtures),
            $this->extraExamIds
        )));
        foreach ($examIds as $examId) {
            $this->db->prepare(
                'DELETE a FROM answers a
                 JOIN exam_session_questions sq ON sq.id = a.session_question_id
                 JOIN exam_sessions s ON s.id = sq.session_id
                 WHERE s.exam_id = ?'
            )->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_sessions WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
        }
        foreach ($this->fixtures as $f) {
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([(int)$f['qId']]);
        }
        foreach ($this->extraQuestionIds as $qId) {
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$qId]);
        }
        foreach ($this->fixtures as $f) {
            foreach (array_merge([$f['studentId']], $this->extraStudentIds) as $sid) {
                $this->db->prepare('DELETE FROM students WHERE id = ?')->execute([(int)$sid]);
            }
            foreach (array_merge([$f['userId']], $this->extraUserIds) as $uid) {
                $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$uid]);
            }
        }
        $this->fixtures = [];
        $this->extraExamIds = [];
        $this->extraQuestionIds = [];
        $this->extraStudentIds = [];
        $this->extraUserIds = [];

        Database::resetConnection();
    }

    private function createFixture(string $suffix, int $maxAttempts = 1): array
    {
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $subId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();

        $username = 'p21_' . $suffix . '_' . bin2hex(random_bytes(4));
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, 'student', 1)")
            ->execute([$username, password_hash('Pass#123', PASSWORD_DEFAULT), 'Siswa P21 ' . $suffix]);
        $userId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO students (user_id, class_id, student_number, gender) VALUES (?, ?, ?, 'M')")
            ->execute([$userId, $classId, 'NIS' . strtoupper($suffix) . bin2hex(random_bytes(4))]);
        $studentId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, randomize_questions, randomize_options, show_result, status, max_attempts) VALUES (?, ?, ?, 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 0, 0, 1, 'published', ?)")
            ->execute([$subId, $adminId, 'Ujian P2.1 ' . $suffix, $maxAttempts]);
        $examId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classId]);

        $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', ?, 5.0, 1)")
            ->execute([$subId, $adminId, 'Soal P2.1 ' . $suffix]);
        $qId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', 'Benar', 1)")->execute([$qId]);
        $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'B', 'Salah', 0)")->execute([$qId]);
        $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 5.0)')->execute([$examId, $qId]);

        $token = $this->tokenService->issue($examId, $adminId);
        $fixture = [
            'studentId' => (int)$studentId,
            'userId' => (int)$userId,
            'examId' => (int)$examId,
            'token' => (string)$token,
            'qId' => (int)$qId,
        ];
        $this->fixtures[] = $fixture;
        return $fixture;
    }

    public function testConcurrentStartRequestsSerializeOnStudentLock(): void
    {
        $f = $this->createFixture('lock');

        $this->db2->beginTransaction();
        $lock = $this->db2->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
        $lock->execute([$f['studentId']]);
        $this->assertSame($f['studentId'], (int)$lock->fetchColumn());

        try {
            $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
            $this->fail('startOrResume harus menunggu/timeout saat student row terkunci.');
        } catch (PDOException $e) {
            $msg = strtolower($e->getMessage());
            $this->assertTrue(
                str_contains($msg, 'lock wait timeout') || str_contains($msg, 'deadlock') || str_contains($msg, '1205'),
                'Expected lock wait timeout, got: ' . $e->getMessage()
            );
        } finally {
            $this->db2->rollBack();
        }

        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn();
        $this->assertSame(0, $count, 'Tidak boleh ada sesi tercipta saat request terblokir lock.');
    }

    public function testTwoConnectionsGetSameSessionIdWithoutDuplicateSnapshot(): void
    {
        $f = $this->createFixture('twoconn');
        $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4';

        $projectRoot = str_replace('\\', '/', getcwd());
        $readyFile = $projectRoot . '/storage/cache/p21_ready_' . bin2hex(random_bytes(4)) . '.flag';
        @mkdir(dirname($readyFile), 0777, true);
        @unlink($readyFile);

        // Request B: proses terpisah yang akan memblokir pada lock siswa, lalu
        // melanjutkan setelah A commit dan harus memakai sesi yang sama.
        $script = '<?php' . "\n"
            . "declare(strict_types=1);\n"
            . "require " . var_export($projectRoot . '/vendor/autoload.php', true) . ";\n"
            . "\$dsn = 'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4';\n"
            . "\$db = new PDO(\$dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);\n"
            . "\$db->exec('SET SESSION innodb_lock_wait_timeout = 20');\n"
            . "\$svc = new App\\Services\\ExamService(\$db, new App\\Services\\TokenService(\$db));\n"
            . "file_put_contents(\$argv[4], 'ready');\n"
            . "try {\n"
            . "    \$res = \$svc->startOrResume((int)\$argv[1], (int)\$argv[2], \$argv[3], '127.0.0.1', 'UA-A');\n"
            . "    echo json_encode(['ok' => true, 'id' => \$res['id'], 'status' => \$res['status']]);\n"
            . "} catch (Throwable \$e) {\n"
            . "    echo json_encode(['ok' => false, 'err' => \$e->getMessage(), 'type' => get_class(\$e)]);\n"
            . "}\n";
        $projectScript = $projectRoot . '/storage/cache/p21_start_b_' . bin2hex(random_bytes(4)) . '.php';
        file_put_contents($projectScript, $script);

        $cmd = sprintf(
            '%s %s %d %d %s %s',
            escapeshellarg(PHP_BINARY),
            escapeshellarg($projectScript),
            $f['studentId'],
            $f['examId'],
            escapeshellarg($f['token']),
            escapeshellarg($readyFile)
        );
        $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = proc_open($cmd, $descriptors, $pipes, getcwd());
        $this->assertIsResource($proc);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $deadline = microtime(true) + 10;
        while (!file_exists($readyFile) && microtime(true) < $deadline) {
            usleep(50000);
        }
        $this->assertFileExists($readyFile, 'Process B tidak siap.');
        usleep(200000); // beri B waktu masuk startOrResume dan menunggu lock

        // Request A: koneksi DB terpisah, memegang lock siswa lalu membuat sesi.
        // Wrapper agar startOrResume() bisa memakai transaksi luar yang sudah memegang lock.
        $rawA = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $connA = new class($rawA) extends PDO {
            private PDO $inner;
            private bool $outer = false;
            public function __construct(PDO $inner) { $this->inner = $inner; }
            public function beginTransaction(): bool
            {
                if ($this->inner->inTransaction()) { $this->outer = true; return true; }
                return $this->inner->beginTransaction();
            }
            public function commit(): bool
            {
                if ($this->outer) { $this->outer = false; return true; }
                return $this->inner->commit();
            }
            public function rollBack(): bool
            {
                $this->outer = false;
                return $this->inner->rollBack();
            }
            public function inTransaction(): bool { return $this->inner->inTransaction(); }
            public function lastInsertId(?string $name = null): string { return $this->inner->lastInsertId($name); }
            public function prepare(string $query, array $options = []): \PDOStatement|false { return $this->inner->prepare($query, $options); }
            public function query(string $query, ?int $fetchMode = null, ...$fetchModeArgs): \PDOStatement|false { return $this->inner->query($query, $fetchMode, ...$fetchModeArgs); }
            public function exec(string $statement): int|false { return $this->inner->exec($statement); }
            public function getAttribute(int $attribute): mixed { return $this->inner->getAttribute($attribute); }
            public function setAttribute(int $attribute, mixed $value): bool { return $this->inner->setAttribute($attribute, $value); }
        };
        $connA->beginTransaction();
        $lock = $connA->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
        $lock->execute([$f['studentId']]);
        $this->assertSame($f['studentId'], (int)$lock->fetchColumn());

        usleep(400000); // pastikan B sedang menunggu lock

        $svcA = new ExamService($connA, new TokenService($connA));
        $resA = $svcA->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        // Commit transaksi luar yang memegang lock; startOrResume sudah no-op commit.
        $rawA->commit();

        $out = '';
        $err = '';
        $deadline = microtime(true) + 20;
        while (microtime(true) < $deadline) {
            $status = proc_get_status($proc);
            $out .= stream_get_contents($pipes[1]);
            $err .= stream_get_contents($pipes[2]);
            if (!$status['running']) {
                break;
            }
            usleep(100000);
        }
        $out .= stream_get_contents($pipes[1]);
        $err .= stream_get_contents($pipes[2]);
        foreach ($pipes as $p) {
            if (is_resource($p)) {
                fclose($p);
            }
        }
        $exit = proc_close($proc);
        @unlink($projectScript);
        @unlink($readyFile);

        $this->assertSame(0, $exit, 'Process B gagal: ' . $err . ' / ' . $out);
        $decoded = json_decode(trim($out), true);
        $this->assertIsArray($decoded, 'Output B bukan JSON: ' . $out . ' err:' . $err);
        $this->assertTrue($decoded['ok'] ?? false, 'Process B error: ' . ($decoded['err'] ?? $out));
        $this->assertSame($resA['id'], $decoded['id'], 'Session ID harus sama.');

        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn();
        $this->assertSame(1, $count);
        $qCount = (int)$this->db->query("SELECT COUNT(*) FROM exam_session_questions WHERE session_id=" . (int)$resA['id'])->fetchColumn();
        $this->assertSame(1, $qCount, 'Snapshot soal tidak boleh duplikat.');
        $oCount = (int)$this->db->query("SELECT COUNT(*) FROM exam_session_options so JOIN exam_session_questions sq ON sq.id=so.session_question_id WHERE sq.session_id=" . (int)$resA['id'])->fetchColumn();
        $this->assertSame(2, $oCount, 'Snapshot opsi tidak boleh duplikat.');
        $aCount = (int)$this->db->query("SELECT COUNT(*) FROM answers a JOIN exam_session_questions sq ON sq.id=a.session_question_id WHERE sq.session_id=" . (int)$resA['id'])->fetchColumn();
        $this->assertSame(0, $aCount, 'Tidak boleh ada jawaban terduplikasi/tercipta otomatis.');
    }

    public function testRepeatedStartReturnsSameSession(): void
    {
        $f = $this->createFixture('repeat');
        $s1 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $s2 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $s3 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');

        $this->assertSame($s1['id'], $s2['id']);
        $this->assertSame($s1['id'], $s3['id']);
        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn();
        $this->assertSame(1, $count);
    }

    public function testSubmittedSessionCannotBeRestartedAutomatically(): void
    {
        $f = $this->createFixture('submitted');
        $s = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->db->prepare("UPDATE exam_sessions SET status='submitted', submitted_at=NOW() WHERE id=?")->execute([$s['id']]);

        try {
            $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
            $this->fail('Submitted session harus tidak membuat sesi baru.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
        }
        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn();
        $this->assertSame(1, $count);
    }

    public function testExpiredSessionCannotBeRestartedAutomatically(): void
    {
        $f = $this->createFixture('expired');
        $s = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->db->prepare("UPDATE exam_sessions SET status='expired', submitted_at=NOW() WHERE id=?")->execute([$s['id']]);

        try {
            $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
            $this->fail('Expired session harus tidak membuat sesi baru.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
        }
        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn();
        $this->assertSame(1, $count);
    }

    public function testInProgressSessionCanBeResumed(): void
    {
        $f = $this->createFixture('resume');
        $s1 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $s2 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->assertSame($s1['id'], $s2['id']);
        $this->assertSame('in_progress', $s2['status']);
    }

    public function testTwoDifferentStudentsCanStartSameExam(): void
    {
        $f = $this->createFixture('twostu');
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $username = 'p21_other_' . bin2hex(random_bytes(4));
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, 'student', 1)")
            ->execute([$username, password_hash('Pass#123', PASSWORD_DEFAULT), 'Siswa P21 Other']);
        $userId2 = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO students (user_id, class_id, student_number, gender) VALUES (?, ?, ?, 'F')")
            ->execute([$userId2, $classId, 'NISOTH' . bin2hex(random_bytes(2))]);
        $student2 = (int)$this->db->lastInsertId();
        $this->extraStudentIds[] = $student2;
        $this->extraUserIds[] = $userId2;

        $token2 = $this->tokenService->issue($f['examId'], (int)$this->db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn());
        $s1 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $s2 = $this->examService->startOrResume($student2, $f['examId'], $token2, '127.0.0.1', 'UA-B');

        $this->assertNotSame($s1['id'], $s2['id']);
        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']}")->fetchColumn();
        $this->assertSame(2, $count);
    }

    public function testMaxAttemptsOneBlocksAfterSubmitted(): void
    {
        $f = $this->createFixture('ma1', 1);
        $s = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->db->prepare("UPDATE exam_sessions SET status='submitted', submitted_at=NOW() WHERE id=?")->execute([$s['id']]);

        try {
            $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
            $this->fail('max_attempts=1: sesi submitted harus diblokir.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
            $this->assertStringContainsString('Kesempatan ujian telah habis', $e->getMessage());
        }
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn());
    }

    public function testMaxAttemptsTwoAllowsAfterFirstSubmitted(): void
    {
        $f = $this->createFixture('ma2', 2);
        $s1 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->db->prepare("UPDATE exam_sessions SET status='submitted', submitted_at=NOW() WHERE id=?")->execute([$s1['id']]);

        $token2 = $this->tokenService->issue($f['examId'], (int)$this->db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn());
        $s2 = $this->examService->startOrResume($f['studentId'], $f['examId'], $token2, '127.0.0.1', 'UA-A');

        $this->assertNotSame($s1['id'], $s2['id']);
        $this->assertSame('in_progress', $s2['status']);
        $this->assertSame(2, (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn());

        $this->db->prepare("UPDATE exam_sessions SET status='submitted', submitted_at=NOW() WHERE id=?")->execute([$s2['id']]);
        try {
            $token3 = $this->tokenService->issue($f['examId'], (int)$this->db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn());
            $this->examService->startOrResume($f['studentId'], $f['examId'], $token3, '127.0.0.1', 'UA-A');
            $this->fail('max_attempts=2: percobaan ketiga harus diblokir.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
        }
    }

    public function testInProgressSessionResumesRegardlessOfAttempts(): void
    {
        $f = $this->createFixture('maip', 1);
        $s1 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->assertSame('in_progress', $s1['status']);
        $s2 = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->assertSame($s1['id'], $s2['id']);
        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn());
    }

    public function testExpiredSessionCountsTowardAttempts(): void
    {
        $f = $this->createFixture('maexp', 1);
        $s = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->db->prepare("UPDATE exam_sessions SET status='expired', submitted_at=NOW() WHERE id=?")->execute([$s['id']]);

        try {
            $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
            $this->fail('Expired harus dihitung sebagai percobaan.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
        }
    }

    public function testCancelledSessionBlocksRestartUntilProctorReopens(): void
    {
        $f = $this->createFixture('macan', 1);
        $s = $this->examService->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
        $this->db->prepare("UPDATE exam_sessions SET status='cancelled' WHERE id=?")->execute([$s['id']]);

        $token2 = $this->tokenService->issue($f['examId'], (int)$this->db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn());

        // Sesi cancelled tidak dihitung sebagai percobaan, tetapi juga tidak boleh
        // langsung dimulai ulang tanpa persetujuan pengawas.
        try {
            $this->examService->startOrResume($f['studentId'], $f['examId'], $token2, '127.0.0.1', 'UA-A');
            $this->fail('Sesi cancelled harus menolak start baru sampai pengawas membukanya.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->statusCode);
            $this->assertStringContainsString('dibatalkan pengawas', $e->getMessage());
        }

        // Pengawas membuka kembali sesi yang sama (Buka Sesi): siswa melanjutkan
        // dari sesi lama, bukan membuat sesi baru.
        $this->db->prepare("UPDATE exam_sessions SET status='in_progress', ends_at=DATE_ADD(NOW(), INTERVAL 60 MINUTE) WHERE id=?")->execute([$s['id']]);
        $s2 = $this->examService->startOrResume($f['studentId'], $f['examId'], $token2, '127.0.0.1', 'UA-A');
        $this->assertSame($s['id'], $s2['id']);
        $this->assertSame('in_progress', $s2['status']);
    }

    public function testSameStudentCanStartDifferentExamsPerRules(): void
    {
        $f1 = $this->createFixture('diff1');
        $classId = (int)$this->db->query('SELECT id FROM classes LIMIT 1')->fetchColumn();
        $subId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role='admin' LIMIT 1")->fetchColumn();

        $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, randomize_questions, randomize_options, show_result, status, max_attempts) VALUES (?, ?, ?, 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 0, 0, 1, 'published', 1)")
            ->execute([$subId, $adminId, 'Ujian P2.1 diff2']);
        $exam2 = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$exam2, $classId]);
        $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', 'Soal diff2', 5.0, 1)")
            ->execute([$subId, $adminId]);
        $q2 = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', 'Benar', 1)")->execute([$q2]);
        $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 5.0)')->execute([$exam2, $q2]);
        $token2 = $this->tokenService->issue($exam2, $adminId);
        $this->extraExamIds[] = $exam2;
        $this->extraQuestionIds[] = $q2;

        $s1 = $this->examService->startOrResume($f1['studentId'], $f1['examId'], $f1['token'], '127.0.0.1', 'UA-A');
        $s2 = $this->examService->startOrResume($f1['studentId'], $exam2, $token2, '127.0.0.1', 'UA-A');

        $this->assertNotSame($s1['id'], $s2['id']);
        $this->assertSame('in_progress', $s1['status']);
        $this->assertSame('in_progress', $s2['status']);
    }

    public function testSnapshotFailureRollsBackSession(): void
    {
        $f = $this->createFixture('rollback');

        $proxy = new class($this->db) extends PDO {
            private PDO $inner;
            public bool $failOnSnapshot = false;
            public function __construct(PDO $inner)
            {
                $this->inner = $inner;
            }
            public function beginTransaction(): bool { return $this->inner->beginTransaction(); }
            public function commit(): bool { return $this->inner->commit(); }
            public function rollBack(): bool { return $this->inner->rollBack(); }
            public function inTransaction(): bool { return $this->inner->inTransaction(); }
            public function lastInsertId(?string $name = null): string { return $this->inner->lastInsertId($name); }
            public function prepare(string $query, array $options = []): \PDOStatement|false
            {
                if ($this->failOnSnapshot && str_contains($query, 'INSERT INTO exam_session_questions')) {
                    throw new PDOException('Simulated snapshot failure');
                }
                return $this->inner->prepare($query, $options);
            }
            public function query(string $query, ?int $fetchMode = null, ...$fetchModeArgs): \PDOStatement|false
            {
                return $this->inner->query($query, $fetchMode, ...$fetchModeArgs);
            }
            public function exec(string $statement): int|false { return $this->inner->exec($statement); }
            public function getAttribute(int $attribute): mixed { return $this->inner->getAttribute($attribute); }
            public function setAttribute(int $attribute, mixed $value): bool { return $this->inner->setAttribute($attribute, $value); }
        };

        $svc = new ExamService($proxy, new TokenService($proxy));
        $proxy->failOnSnapshot = true;

        try {
            $svc->startOrResume($f['studentId'], $f['examId'], $f['token'], '127.0.0.1', 'UA-A');
            $this->fail('Harus gagal saat snapshot gagal.');
        } catch (PDOException $e) {
            $this->assertStringContainsString('Simulated snapshot failure', $e->getMessage());
        }

        $proxy->failOnSnapshot = false;
        $count = (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE exam_id={$f['examId']} AND student_id={$f['studentId']}")->fetchColumn();
        $this->assertSame(0, $count, 'Sesi harus rollback penuh saat snapshot gagal.');
    }
}
