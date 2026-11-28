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
}
