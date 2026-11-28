<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\ExamService;
use App\Services\TokenService;
use PDO;

final class ExamSnapshotTest extends TestCase
{
    private PDO $db;
    private ExamService $examService;
    private TokenService $tokenService;
    private int $studentId;
    private int $examId;
    private string $plainToken;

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
        if (!$majorId) {
            $this->db->exec("INSERT INTO majors (code, name, is_active) VALUES ('IPA', 'Ilmu Pengetahuan Alam', 1)");
            $majorId = (int)$this->db->lastInsertId();
        }

        $classId = $this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        if (!$classId) {
            $this->db->exec("INSERT INTO classes (major_id, name, academic_year, grade_level, is_active) VALUES ({$majorId}, 'X-IPA-1', '2026/2027', 10, 1)");
            $classId = (int)$this->db->lastInsertId();
        }

        // 2. Setup Student
        $student = $this->db->query("SELECT s.id, s.user_id FROM students s JOIN users u ON u.id = s.user_id WHERE s.class_id = {$classId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        if (!$student) {
            $uStmt = $this->db->prepare("INSERT INTO users (username, full_name, password_hash, role, is_active) VALUES (?, ?, ?, 'student', 1)");
            $uStmt->execute(['siswa_snap', 'Siswa Snapshot Test', password_hash('Pass123!', PASSWORD_DEFAULT)]);
            $userId = (int)$this->db->lastInsertId();

            $sStmt = $this->db->prepare("INSERT INTO students (user_id, class_id, student_number, nisn, gender) VALUES (?, ?, 'SNAP001', '0012345678', 'L')");
            $sStmt->execute([$userId, $classId]);
            $studentId = (int)$this->db->lastInsertId();
        } else {
            $studentId = (int)$student['id'];
        }
        $this->studentId = $studentId;

        // 3. Setup Subject & Questions
        $subId = $this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $adminId = $this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();

        // Create 3 questions with options
        $qIds = [];
        for ($i = 1; $i <= 3; $i++) {
            $qStmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', ?, 2.0, 1)");
            $qStmt->execute([$subId, $adminId, "Soal Snapshot Randomisasi #{$i}"]);
            $qid = (int)$this->db->lastInsertId();
            $qIds[] = $qid;

            $oStmt = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, ?, ?, ?)");
            $oStmt->execute([$qid, 'A', "Opsi A Soal {$i}", 1]);
            $oStmt->execute([$qid, 'B', "Opsi B Soal {$i}", 0]);
            $oStmt->execute([$qid, 'C', "Opsi C Soal {$i}", 0]);
            $oStmt->execute([$qid, 'D', "Opsi D Soal {$i}", 0]);
        }

        // 4. Setup Exam
        $eStmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, randomize_questions, randomize_options, status) VALUES (?, ?, 'Ujian Snapshot Test', 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 1, 1, 'published')");
        $eStmt->execute([$subId, $adminId]);
        $this->examId = (int)$this->db->lastInsertId();

        // Assign class to exam
        $ecStmt = $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)");
        $ecStmt->execute([$this->examId, $classId]);

        // Pool questions
        $pStmt = $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 2.0)");
        foreach ($qIds as $qid) {
            $pStmt->execute([$this->examId, $qid]);
        }

        // Issue token
        $this->plainToken = $this->tokenService->issue($this->examId, (int)$adminId);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesSnapshotAndPreservesRandomOrderOnResume(): void
    {
        // 1. Start exam session (creates randomized snapshot in exam_session_questions & exam_session_options)
        $session = $this->examService->startOrResume(
            $this->studentId,
            $this->examId,
            $this->plainToken,
            '127.0.0.1',
            'PHPUnit Agent'
        );

        $sessionId = (int)$session['id'];
        $this->assertGreaterThan(0, $sessionId);

        // Fetch questions for student
        $firstFetch = $this->examService->questionsForStudent($sessionId, $this->studentId);
        $this->assertCount(3, $firstFetch);

        $order1 = array_map(fn($q) => $q['session_question_id'], $firstFetch);
        $optionsOrder1 = array_map(fn($opt) => $opt['option_id'], $firstFetch[0]['options']);

        // Assert no answer key leak to student
        foreach ($firstFetch as $q) {
            $this->assertArrayNotHasKey('is_correct', $q);
            $this->assertArrayNotHasKey('explanation', $q);
            foreach ($q['options'] as $opt) {
                $this->assertArrayNotHasKey('is_correct', $opt);
            }
        }

        // 2. Simulate page reload / resume
        $resumedSession = $this->examService->startOrResume(
            $this->studentId,
            $this->examId,
            $this->plainToken,
            '127.0.0.1',
            'PHPUnit Agent'
        );

        $this->assertSame($sessionId, (int)$resumedSession['id']);

        $secondFetch = $this->examService->questionsForStudent($sessionId, $this->studentId);
        $order2 = array_map(fn($q) => $q['session_question_id'], $secondFetch);
        $optionsOrder2 = array_map(fn($opt) => $opt['option_id'], $secondFetch[0]['options']);

        // Assert snapshot order remains strictly identical after reload
        $this->assertSame($order1, $order2);
        $this->assertSame($optionsOrder1, $optionsOrder2);
    }
}

