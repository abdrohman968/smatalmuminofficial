<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\GradingService;
use App\Services\AuditService;
use App\Core\HttpException;
use PDO;

final class GradingServiceTest extends TestCase
{
    private PDO $db;
    private GradingService $service;
    private int $examId;
    private int $studentId;
    private int $sessionId;
    private int $adminId;
    private int $sqSingleId;
    private int $sqEssayId;
    private int $singleChoiceAnsId;
    private int $essayAnsId;
    private int $correctOptId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $audit = new AuditService($this->db);
        $this->service = new GradingService($this->db, $audit);

        $this->adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();

        $student = $this->db->query("SELECT s.id FROM students s WHERE s.class_id = {$classId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->studentId = (int)$student['id'];

        // Create base questions in master question bank
        $stmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', 'Berapakah 2 + 2?', 50.00, 1)");
        $stmt->execute([$subId, $this->adminId]);
        $q1Id = (int)$this->db->lastInsertId();

        $stmt = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', '4', 1)");
        $stmt->execute([$q1Id]);
        $opt1A = (int)$this->db->lastInsertId();

        $stmt = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'B', '5', 0)");
        $stmt->execute([$q1Id]);
        $opt1B = (int)$this->db->lastInsertId();

        $stmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, explanation, is_active) VALUES (?, ?, 'essay', 'Jelaskan fotosintesis!', 50.00, 'Proses pembuatan makanan pada tumbuhan', 1)");
        $stmt->execute([$subId, $this->adminId]);
        $q2Id = (int)$this->db->lastInsertId();

        // Create test exam
        $stmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, status) VALUES (?, ?, 'Grading Service Test Exam', 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 'published')");
        $stmt->execute([$subId, $this->adminId]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 50.00)")->execute([$this->examId, $q1Id]);
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 50.00)")->execute([$this->examId, $q2Id]);

        // Create exam session
        $stmt = $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, started_at, ends_at, ip_address, status) VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE), '127.0.0.1', 'in_progress')");
        $stmt->execute([$this->examId, $this->studentId]);
        $this->sessionId = (int)$this->db->lastInsertId();

        // Question 1 snapshot: Single choice (Points: 50)
        $stmt = $this->db->prepare("INSERT INTO exam_session_questions (session_id, question_id, display_order, question_type_snapshot, question_text_snapshot, points) VALUES (?, ?, 1, 'single_choice', 'Berapakah 2 + 2?', 50.00)");
        $stmt->execute([$this->sessionId, $q1Id]);
        $this->sqSingleId = (int)$this->db->lastInsertId();

        // Options snapshot for Q1
        $stmtOpt = $this->db->prepare("INSERT INTO exam_session_options (session_question_id, option_id, display_order, option_text_snapshot, is_correct_snapshot) VALUES (?, ?, 1, '4', 1)");
        $stmtOpt->execute([$this->sqSingleId, $opt1A]);
        $this->correctOptId = $opt1A;

        $stmtOpt2 = $this->db->prepare("INSERT INTO exam_session_options (session_question_id, option_id, display_order, option_text_snapshot, is_correct_snapshot) VALUES (?, ?, 2, '5', 0)");
        $stmtOpt2->execute([$this->sqSingleId, $opt1B]);

        // Answer for Q1 (selected correct option)
        $stmtAns = $this->db->prepare("INSERT INTO answers (session_question_id, selected_option_id) VALUES (?, ?)");
        $stmtAns->execute([$this->sqSingleId, $this->correctOptId]);
        $this->singleChoiceAnsId = (int)$this->db->lastInsertId();

        // Question 2 snapshot: Essay (Points: 50)
        $stmt = $this->db->prepare("INSERT INTO exam_session_questions (session_id, question_id, display_order, question_type_snapshot, question_text_snapshot, explanation_snapshot, points) VALUES (?, ?, 2, 'essay', 'Jelaskan fotosintesis!', 'Proses pembuatan makanan pada tumbuhan', 50.00)");
        $stmt->execute([$this->sessionId, $q2Id]);
        $this->sqEssayId = (int)$this->db->lastInsertId();

        // Answer for Q2 (Answer text submitted, pending grade)
        $stmtAns = $this->db->prepare("INSERT INTO answers (session_question_id, answer_text) VALUES (?, ?)");
        $stmtAns->execute([$this->sqEssayId, 'Fotosintesis adalah proses fotosintetik']);
        $this->essayAnsId = (int)$this->db->lastInsertId();
    }

    protected function tearDown(): void
    {
        $this->db->prepare("DELETE FROM answers WHERE session_question_id IN (?, ?)")->execute([$this->sqSingleId, $this->sqEssayId]);
        $this->db->prepare("DELETE FROM exam_session_options WHERE session_question_id IN (?, ?)")->execute([$this->sqSingleId, $this->sqEssayId]);
        $this->db->prepare("DELETE FROM exam_session_questions WHERE session_id = ?")->execute([$this->sessionId]);
        $this->db->prepare("DELETE FROM exam_sessions WHERE id = ?")->execute([$this->sessionId]);
        $this->db->prepare("DELETE FROM exam_question_pool WHERE exam_id = ?")->execute([$this->examId]);
        $this->db->prepare("DELETE FROM exam_classes WHERE exam_id = ?")->execute([$this->examId]);
        $this->db->prepare("DELETE FROM exams WHERE id = ?")->execute([$this->examId]);
    }

    public function testRecalculateSessionScoreAutoGradesSingleChoice(): void
    {
        $result = $this->service->recalculateSessionScore($this->sessionId);

        $this->assertEquals($this->sessionId, $result['session_id']);
        // Q1 is correct (50 points), Q2 not graded yet (0 points)
        $this->assertEquals(50.0, (float)$result['score']);
        $this->assertEquals(100.0, (float)$result['max_score']);
        $this->assertEquals(1, (int)$result['correct_count']);
        $this->assertEquals(2, (int)$result['answered_count']);

        // Check single choice answer row in database
        $ans = $this->db->query("SELECT is_correct, awarded_points FROM answers WHERE id = {$this->singleChoiceAnsId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals(1, (int)$ans['is_correct']);
        $this->assertEquals(50.0, (float)$ans['awarded_points']);
    }

    public function testGradeEssayUpdatesPointsAndRecalculatesTotalScore(): void
    {
        // First recalculate to establish baseline
        $this->service->recalculateSessionScore($this->sessionId);

        // Grade essay with 40 points out of 50
        $result = $this->service->gradeEssay($this->essayAnsId, 40.0, $this->adminId, 'Penjelasan cukup baik');

        $this->assertEquals($this->essayAnsId, $result['answer_id']);
        $this->assertEquals(40.0, (float)$result['awarded_points']);
        $this->assertEquals(90.0, (float)$result['session']['score']); // 50 + 40
        $this->assertEquals(100.0, (float)$result['session']['max_score']);

        // Verify database answer record
        $stmt = $this->db->prepare("SELECT * FROM answers WHERE id = ?");
        $stmt->execute([$this->essayAnsId]);
        $ans = $stmt->fetch(PDO::FETCH_ASSOC);

        $this->assertEquals(40.0, (float)$ans['awarded_points']);
        $this->assertEquals($this->adminId, (int)$ans['graded_by']);
        $this->assertEquals('Penjelasan cukup baik', $ans['feedback']);
        $this->assertNotNull($ans['graded_at']);
    }

    public function testGradeEssayRejectsPointsExceedingMaxPoints(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Nilai esai harus berada di rentang 0 sampai 50');

        // Max points is 50.00, give 55.00
        $this->service->gradeEssay($this->essayAnsId, 55.0, $this->adminId, 'Over maximum');
    }

    public function testGradeEssayRejectsNegativePoints(): void
    {
        $this->expectException(HttpException::class);
        $this->expectExceptionMessage('Nilai esai harus berada di rentang 0 sampai 50');

        $this->service->gradeEssay($this->essayAnsId, -5.0, $this->adminId, 'Negative');
    }

    public function testItemAnalysisCalculatesDifficultyAndDistribution(): void
    {
        // Mark session as submitted so item analysis picks it up
        $this->db->prepare("UPDATE exam_sessions SET status = 'submitted' WHERE id = ?")->execute([$this->sessionId]);

        // Grade answers
        $this->service->recalculateSessionScore($this->sessionId);
        $this->service->gradeEssay($this->essayAnsId, 50.0, $this->adminId);

        $analysis = $this->service->getExamItemAnalysis($this->examId);

        $this->assertCount(2, $analysis);

        // Question 1 analysis (Single Choice)
        $q1 = $analysis[0];
        $this->assertEquals('single_choice', $q1['question_type']);
        $this->assertEquals(1, $q1['total_participants']);
        $this->assertEquals(1, $q1['correct_count']);
        $this->assertEquals(0, $q1['incorrect_count']);
        $this->assertEquals(1.0, (float)$q1['difficulty_index']);
        $this->assertEquals('Mudah', $q1['difficulty_label']);
        $this->assertNotEmpty($q1['options_distribution']);

        // Question 2 analysis (Essay)
        $q2 = $analysis[1];
        $this->assertEquals('essay', $q2['question_type']);
        $this->assertEquals(1, $q2['total_participants']);
        $this->assertEquals('Sukar', $q2['difficulty_label']); // is_correct on essay defaults to 0/NULL in automated checks
    }
}
