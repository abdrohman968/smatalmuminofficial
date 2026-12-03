<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\ExamService;
use App\Services\TokenService;
use App\Core\HttpException;
use PDO;

final class StudentExamEngineTest extends TestCase
{
    private PDO $db;
    private ExamService $examService;
    private TokenService $tokenService;
    private int $studentId;
    private int $otherStudentId;
    private int $examId;
    private string $plainToken;
    private int $qSingleId;
    private int $qEssayId;
    private int $optCorrectId;
    private int $optWrongId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $this->tokenService = new TokenService($this->db);
        $this->examService = new ExamService($this->db, $this->tokenService);

        // 1. Setup Major & Class
        $majorId = $this->db->query("SELECT id FROM majors LIMIT 1")->fetchColumn();
        $classId = $this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();

        // 2. Setup Primary Student
        $student = $this->db->query("SELECT s.id, s.user_id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->studentId = (int)$student['id'];

        // Setup Secondary Student (for cross-student unauthorized test)
        $other = $this->db->query("SELECT s.id FROM students s WHERE s.id != {$this->studentId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$other) {
            $uStmt = $this->db->prepare("INSERT INTO users (username, full_name, password_hash, role, is_active) VALUES (?, ?, ?, 'student', 1)");
            $uStmt->execute(['siswa_other_' . bin2hex(random_bytes(3)), 'Siswa Lain', password_hash('Pass123!', PASSWORD_DEFAULT)]);
            $newUid = (int)$this->db->lastInsertId();
            $sStmt = $this->db->prepare("INSERT INTO students (user_id, class_id, student_number, gender) VALUES (?, ?, 'OTHER01', 'M')");
            $sStmt->execute([$newUid, $classId]);
            $this->otherStudentId = (int)$this->db->lastInsertId();
        } else {
            $this->otherStudentId = (int)$other['id'];
        }

        // 3. Setup Subject & Questions
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();

        // Single Choice Question
        $qStmt1 = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', 'Berapakah 2 + 2?', 5.0, 1)");
        $qStmt1->execute([$subId, $adminId]);
        $this->qSingleId = (int)$this->db->lastInsertId();

        $oStmt1 = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', '4', 1)");
        $oStmt1->execute([$this->qSingleId]);
        $this->optCorrectId = (int)$this->db->lastInsertId();

        $oStmt2 = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'B', '5', 0)");
        $oStmt2->execute([$this->qSingleId]);
        $this->optWrongId = (int)$this->db->lastInsertId();

        // Essay Question
        $qStmt2 = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'essay', 'Tuliskan hikmah bersedekah!', 10.0, 1)");
        $qStmt2->execute([$subId, $adminId]);
        $this->qEssayId = (int)$this->db->lastInsertId();

        // 4. Setup Exam
        $eStmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, randomize_questions, randomize_options, show_result, status) VALUES (?, ?, 'Ujian Engine Test', 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 0, 0, 1, 'published')");
        $eStmt->execute([$subId, $adminId]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 5.0)")->execute([$this->examId, $this->qSingleId]);
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 10.0)")->execute([$this->examId, $this->qEssayId]);

        $this->plainToken = $this->tokenService->issue($this->examId, $adminId);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testStartsAttemptAtomicallyAndReturnsInitialState(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit');
        $this->assertNotEmpty($session['id']);
        $this->assertSame('in_progress', $session['status']);
        $this->assertGreaterThan(3000, $session['remaining_seconds']); // 60 mins ~ 3600s
    }

    public function testLateStartStillGetsFullDuration(): void
    {
        // Siswa masuk 5 menit sebelum Waktu Tutup tetap mendapat durasi penuh.
        $this->db->prepare("UPDATE exams SET closes_at = DATE_ADD(NOW(), INTERVAL 5 MINUTE) WHERE id = ?")
            ->execute([$this->examId]);

        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit Late');

        $this->assertGreaterThan(3500, $session['remaining_seconds'], 'Durasi tidak boleh dipotong Waktu Tutup.');
        $this->assertLessThanOrEqual(3600, $session['remaining_seconds']);
    }

    public function testStartAfterCloseButWithinLateToleranceGetsFullDuration(): void
    {
        // Waktu Tutup sudah lewat 5 menit, tetapi toleransi 15 menit masih membuka pintu masuk.
        $this->db->prepare(
            "UPDATE exams
             SET closes_at = DATE_SUB(NOW(), INTERVAL 5 MINUTE), late_tolerance_minutes = 15
             WHERE id = ?"
        )->execute([$this->examId]);

        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit Toleransi');

        $this->assertSame('in_progress', $session['status']);
        $this->assertGreaterThan(3500, $session['remaining_seconds'], 'Toleransi hanya memperpanjang pintu masuk, durasi tetap penuh.');
        $this->assertLessThanOrEqual(3600, $session['remaining_seconds']);
    }

    public function testStartIsRejectedAfterLateToleranceEnds(): void
    {
        // Lewat 20 menit dari Waktu Tutup dengan toleransi 15 menit: pintu masuk sudah tertutup.
        $this->db->prepare(
            "UPDATE exams
             SET closes_at = DATE_SUB(NOW(), INTERVAL 20 MINUTE), late_tolerance_minutes = 15
             WHERE id = ?"
        )->execute([$this->examId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(403);
        $this->expectExceptionMessage('toleransi keterlambatan');
        $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit Toleransi Lewat');
    }

    public function testAutosavesAnswerIdempotentlyAndUpdatesCount(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit');
        $sessionId = (int)$session['id'];

        $questions = $this->examService->questionsForStudent($sessionId, $this->studentId);
        $this->assertCount(2, $questions);

        $sqSingle = $questions[0]['session_question_id'];
        $sqEssay = $questions[1]['session_question_id'];

        // 1. Save single choice answer (duplicate calls should be idempotent)
        $res1 = $this->examService->saveAnswer($sessionId, $this->studentId, $sqSingle, $this->optCorrectId, null);
        $this->assertTrue($res1['is_answered']);

        // Duplicate call
        $res2 = $this->examService->saveAnswer($sessionId, $this->studentId, $sqSingle, $this->optCorrectId, null);
        $this->assertTrue($res2['is_answered']);

        // 2. Save essay answer
        $resEssay = $this->examService->saveAnswer($sessionId, $this->studentId, $sqEssay, null, 'Sedekah membersihkan harta dan jiwa.');
        $this->assertTrue($resEssay['is_answered']);

        // Verify answered_count in exam_sessions
        $state = $this->examService->sessionState($sessionId, $this->studentId);
        $this->assertSame(2, (int)$state['answered_count']);
    }

    public function testTogglesDoubtfulFlag(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit');
        $sessionId = (int)$session['id'];

        $questions = $this->examService->questionsForStudent($sessionId, $this->studentId);
        $sqSingle = $questions[0]['session_question_id'];

        // Toggle to true
        $d1 = $this->examService->toggleDoubtful($sessionId, $this->studentId, $sqSingle);
        $this->assertTrue($d1);

        // Toggle back to false
        $d2 = $this->examService->toggleDoubtful($sessionId, $this->studentId, $sqSingle);
        $this->assertFalse($d2);
    }

    public function testPreventsCrossStudentAccess(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit');
        $sessionId = (int)$session['id'];

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);

        // Other student tries to query session state of primary student
        $this->examService->sessionState($sessionId, $this->otherStudentId);
    }

    public function testSubmitsSessionAndLocksFurtherAnswers(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'PHPUnit');
        $sessionId = (int)$session['id'];

        $questions = $this->examService->questionsForStudent($sessionId, $this->studentId);
        $sqSingle = $questions[0]['session_question_id'];

        // Save correct answer
        $this->examService->saveAnswer($sessionId, $this->studentId, $sqSingle, $this->optCorrectId, null);

        // Submit exam
        $finish = $this->examService->finish($sessionId, $this->studentId, false);
        $this->assertSame('submitted', $finish['status']);
        $this->assertSame(5.0, (float)$finish['score']);
        $this->assertSame(1, (int)$finish['correct_count']);

        // Subsequent finish call should be idempotent
        $finish2 = $this->examService->finish($sessionId, $this->studentId, false);
        $this->assertTrue($finish2['already_finished']);

        // Subsequent answer attempts must be rejected with HTTP 409
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(409);
        $this->examService->saveAnswer($sessionId, $this->studentId, $sqSingle, $this->optWrongId, null);
    }

    /* ---- 1 siswa 1 perangkat (device binding) ---- */

    public function testBindsSessionToDeviceAndRejectsDifferentDevice(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'Device-A');
        $sessionId = (int)$session['id'];

        $stored = $this->db->query("SELECT device_hash FROM exam_sessions WHERE id = {$sessionId}")->fetchColumn();
        $this->assertSame(hash('sha256', 'Device-A'), $stored, 'Sesi harus terikat hash perangkat saat mulai.');

        // Perangkat lain mencoba melanjutkan sesi yang sama
        $this->expectException(HttpException::class);
        $this->expectExceptionCode(409);
        $this->expectExceptionMessage('Sesi terikat perangkat lain. Minta pengawas mereset sesi untuk berpindah perangkat.');
        $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'Device-B');
    }

    public function testResumeWithSameDeviceSucceeds(): void
    {
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'Device-A');
        $sessionId = (int)$session['id'];

        // Perangkat sama melanjutkan sesi: diizinkan
        $again = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '127.0.0.1', 'Device-A');
        $this->assertSame($sessionId, (int)$again['id']);
    }

    public function testPoolKeepsOnlyStudentClassQuestionsButAllowsIdenticalSharedQuestion(): void
    {
        $suffix = strtoupper(substr(uniqid(), -8));
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $majorId = (int)$this->db->query('SELECT id FROM majors LIMIT 1')->fetchColumn();
        $classA = (int)$this->db->query("SELECT class_id FROM students WHERE id = {$this->studentId}")->fetchColumn();

        $this->db->prepare("INSERT INTO classes (major_id, name, academic_year, grade_level, is_active) VALUES (?, ?, '2026/2027', 11, 1)")
            ->execute([$majorId, 'Kelas Fix83 B ' . $suffix]);
        $classB = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO users (username, full_name, password_hash, role, is_active) VALUES (?, ?, ?, 'student', 1)")
            ->execute(['fix83_b_' . strtolower($suffix), 'Siswa Kelas B ' . $suffix, password_hash('Pass123!', PASSWORD_DEFAULT)]);
        $userB = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)')
            ->execute([$userB, $classB, 'F83B' . $suffix]);
        $studentB = (int)$this->db->lastInsertId();

        $sharedText = 'Soal bersama Fix83 ' . $suffix;
        $uniqueText = 'Soal khusus kelas A Fix83 ' . $suffix;

        $insertQuestion = $this->db->prepare(
            "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, ?, 'single_choice', ?, 2.00, 1)"
        );
        $insertQuestion->execute([$subjectId, $classA, $adminId, $sharedText]);
        $sharedA = (int)$this->db->lastInsertId();
        $insertQuestion->execute([$subjectId, $classB, $adminId, $sharedText]);
        $sharedB = (int)$this->db->lastInsertId();
        $insertQuestion->execute([$subjectId, $classA, $adminId, $uniqueText]);
        $onlyA = (int)$this->db->lastInsertId();

        $insertOption = $this->db->prepare(
            "INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', ?, 1)"
        );
        $insertOption->execute([$sharedA, 'Jawaban bersama']);
        $insertOption->execute([$sharedB, 'Jawaban bersama']);
        $insertOption->execute([$onlyA, 'Jawaban khusus A']);

        $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, status)
             VALUES (?, ?, ?, 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 'published')"
        )->execute([$subjectId, $adminId, 'Ujian Isolasi Kelas Fix83 ' . $suffix]);
        $examId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classA]);
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classB]);

        // Fix 82 menyimpan satu versi soal identik, yaitu milik kelas A.
        $insertPool = $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 2.00)');
        $insertPool->execute([$examId, $sharedA]);
        $insertPool->execute([$examId, $onlyA]);

        $token = $this->tokenService->issue($examId, $adminId);
        $session = $this->examService->startOrResume($studentB, $examId, $token, '127.0.0.1', 'PHPUnit Fix83');
        $questions = $this->examService->questionsForStudent((int)$session['id'], $studentB);
        $texts = array_map(static fn (array $q): string => (string)$q['question_text'], $questions);

        $this->assertSame([$sharedText], $texts);
    }

    public function testPoolIncludesQuestionsStoredInParallelClass(): void
    {
        $suffix = strtoupper(substr(uniqid(), -8));
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $majorId = (int)$this->db->query('SELECT id FROM majors LIMIT 1')->fetchColumn();
        $year = '2098/2099';
        $grade = 98;

        $insertClass = $this->db->prepare(
            'INSERT INTO classes (major_id, name, academic_year, grade_level, is_active) VALUES (?, ?, ?, ?, 1)'
        );
        $insertClass->execute([$majorId, 'XII A Paralel ' . $suffix, $year, $grade]);
        $classA = (int)$this->db->lastInsertId();
        $insertClass->execute([$majorId, 'XII B Paralel ' . $suffix, $year, $grade]);
        $classB = (int)$this->db->lastInsertId();

        $this->db->prepare(
            "INSERT INTO users (username, full_name, password_hash, role, is_active) VALUES (?, ?, ?, 'student', 1)"
        )->execute(['paralel_b_' . strtolower($suffix), 'Siswa Paralel B ' . $suffix, password_hash('Pass123!', PASSWORD_DEFAULT)]);
        $userId = (int)$this->db->lastInsertId();
        $this->db->prepare('INSERT INTO students (user_id, class_id, student_number) VALUES (?, ?, ?)')
            ->execute([$userId, $classB, 'PARB' . $suffix]);
        $studentB = (int)$this->db->lastInsertId();

        $text = 'Soal kelas XII A dibaca XII B ' . $suffix;
        $this->db->prepare(
            "INSERT INTO questions (subject_id, class_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, ?, 'single_choice', ?, 2.00, 1)"
        )->execute([$subjectId, $classA, $adminId, $text]);
        $questionId = (int)$this->db->lastInsertId();
        $this->db->prepare(
            "INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', 'Benar', 1)"
        )->execute([$questionId]);

        $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, status)
             VALUES (?, ?, ?, 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 'published')"
        )->execute([$subjectId, $adminId, 'Ujian Paralel ' . $suffix]);
        $examId = (int)$this->db->lastInsertId();

        try {
            // Jadwal hanya untuk XII B; soal fisik tersimpan di XII A.
            $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classB]);
            $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 2.00)')
                ->execute([$examId, $questionId]);

            $token = $this->tokenService->issue($examId, $adminId);
            $session = $this->examService->startOrResume($studentB, $examId, $token, '127.0.0.1', 'PHPUnit Paralel');
            $questions = $this->examService->questionsForStudent((int)$session['id'], $studentB);
            $texts = array_map(static fn (array $q): string => (string)$q['question_text'], $questions);

            $this->assertSame([$text], $texts, 'Siswa XII B harus menerima soal yang tersimpan di XII A.');
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM question_options WHERE question_id = ?')->execute([$questionId]);
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$questionId]);
            $this->db->prepare('DELETE FROM students WHERE id = ?')->execute([$studentB]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            $this->db->prepare('DELETE FROM classes WHERE id IN (?, ?)')->execute([$classA, $classB]);
        }
    }

    public function testRandomizedExamAppliesQuestionLimitAcrossTypes(): void
    {
        $suffix = strtoupper(substr(uniqid(), -8));
        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $classId = (int)$this->db->query("SELECT class_id FROM students WHERE id = {$this->studentId}")->fetchColumn();

        // 3 PG + 2 Benar/Salah + 1 Esai, kuota 4 soal.
        $types = [
            'single_choice', 'single_choice', 'single_choice',
            'true_false', 'true_false',
            'essay',
        ];
        $questionIds = [];
        $insertQuestion = $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, ?, ?, 5.00, 1)"
        );
        foreach ($types as $index => $type) {
            $insertQuestion->execute([$subjectId, $adminId, $type, 'QA kuota tipe ' . $suffix . ' #' . $index]);
            $questionIds[] = (int)$this->db->lastInsertId();
        }

        $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at,
                randomize_questions, randomize_options, show_result, status, question_limit)
             VALUES (?, ?, ?, 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 1, 0, 1, 'published', 4)"
        )->execute([$subjectId, $adminId, 'Ujian Kuota Tipe ' . $suffix]);
        $examId = (int)$this->db->lastInsertId();

        try {
            $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classId]);
            $insertPool = $this->db->prepare('INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 5.00)');
            foreach ($questionIds as $questionId) {
                $insertPool->execute([$examId, $questionId]);
            }

            $token = $this->tokenService->issue($examId, $adminId);
            $session = $this->examService->startOrResume($this->studentId, $examId, $token, '127.0.0.1', 'PHPUnit Kuota');

            $stmt = $this->db->prepare(
                'SELECT question_type_snapshot FROM exam_session_questions WHERE session_id = ? ORDER BY display_order'
            );
            $stmt->execute([(int)$session['id']]);
            $snapshotTypes = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $this->assertSame(
                ['single_choice', 'single_choice', 'true_false', 'essay'],
                $snapshotTypes,
                'Kuota 4 soal harus terbagi ke semua tipe dan tetap berurutan.'
            );
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_tokens WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_question_pool WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
            foreach ($questionIds as $questionId) {
                $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$questionId]);
            }
        }
    }

    public function testQuestionLimitDistributionEdgeCases(): void
    {
        $service = (new \ReflectionClass(ExamService::class))->newInstanceWithoutConstructor();
        $method = new \ReflectionMethod(ExamService::class, 'distributeQuestionLimit');

        $counts = ['single_choice' => 3, 'true_false' => 2, 'essay' => 1];

        $this->assertSame(
            ['single_choice' => 1, 'true_false' => 1, 'essay' => 0],
            $method->invoke($service, $counts, 2),
            'Kuota lebih kecil dari jumlah tipe hanya mengisi tipe terdepan.'
        );
        $this->assertSame(
            ['single_choice' => 2, 'true_false' => 1, 'essay' => 1],
            $method->invoke($service, $counts, 4)
        );
        $this->assertSame($counts, $method->invoke($service, $counts, 6), 'Kuota penuh memakai semua soal.');
        $this->assertSame($counts, $method->invoke($service, $counts, 99), 'Kuota besar tidak menambah soal.');
        $this->assertSame(
            ['single_choice' => 47, 'true_false' => 1, 'essay' => 1],
            $method->invoke($service, ['single_choice' => 97, 'true_false' => 1, 'essay' => 1], 49),
            'Kuota tidak boleh melebihi jumlah soal tiap tipe.'
        );
    }
}
