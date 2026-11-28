<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\ExamService;
use App\Services\TokenService;
use App\Services\GradingService;
use App\Services\ReportService;
use App\Services\AuditService;
use PDO;

final class FullExamLifecycleE2ETest extends TestCase
{
    private PDO $db;
    private ExamService $examService;
    private TokenService $tokenService;
    private GradingService $gradingService;
    private ReportService $reportService;

    private int $teacherId;
    private int $studentId;
    private int $examId;
    private string $plainToken;
    private int $qSingleId;
    private int $qEssayId;
    private int $optCorrectId;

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
        $auditService = new AuditService($this->db);
        $this->gradingService = new GradingService($this->db, $auditService);
        $this->reportService = new ReportService($this->db, $this->gradingService);

        // 1. Teacher & Class
        $teacher = $this->db->query("SELECT id FROM users WHERE role = 'teacher' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->teacherId = $teacher ? (int)$teacher['id'] : (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();

        // 2. Student
        $student = $this->db->query("SELECT s.id FROM students s WHERE s.class_id = {$classId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->studentId = (int)$student['id'];

        // 3. Question Bank (Single Choice & Essay)
        $qStmt1 = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active) VALUES (?, ?, 'single_choice', 'Berapakah 10 x 10?', 50.00, 1)");
        $qStmt1->execute([$subId, $this->teacherId]);
        $this->qSingleId = (int)$this->db->lastInsertId();

        $optStmt1 = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'A', '100', 1)");
        $optStmt1->execute([$this->qSingleId]);
        $this->optCorrectId = (int)$this->db->lastInsertId();

        $optStmt2 = $this->db->prepare("INSERT INTO question_options (question_id, option_key, option_text, is_correct) VALUES (?, 'B', '200', 0)");
        $optStmt2->execute([$this->qSingleId]);

        $qStmt2 = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, explanation, is_active) VALUES (?, ?, 'essay', 'Tuliskan hikmah salat berjamaah!', 50.00, 'Memupuk persatuan dan kedisiplinan', 1)");
        $qStmt2->execute([$subId, $this->teacherId]);
        $this->qEssayId = (int)$this->db->lastInsertId();

        // 4. Create & Publish Exam
        $eStmt = $this->db->prepare("INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, randomize_questions, randomize_options, show_result, status) VALUES (?, ?, 'E2E Full Exam Lifecycle', 90, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 0, 0, 1, 'published')");
        $eStmt->execute([$subId, $this->teacherId]);
        $this->examId = (int)$this->db->lastInsertId();

        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 50.00)")->execute([$this->examId, $this->qSingleId]);
        $this->db->prepare("INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, 50.00)")->execute([$this->examId, $this->qEssayId]);

        // 5. Issue Token
        $this->plainToken = $this->tokenService->issue($this->examId, $this->teacherId);
    }

    protected function tearDown(): void
    {
        $sessions = $this->db->query("SELECT id FROM exam_sessions WHERE exam_id = {$this->examId}")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($sessions as $sid) {
            $sqIds = $this->db->query("SELECT id FROM exam_session_questions WHERE session_id = {$sid}")->fetchAll(PDO::FETCH_COLUMN);
            if (!empty($sqIds)) {
                $in = implode(',', array_map('intval', $sqIds));
                $this->db->exec("DELETE FROM answers WHERE session_question_id IN ({$in})");
                $this->db->exec("DELETE FROM exam_session_options WHERE session_question_id IN ({$in})");
                $this->db->exec("DELETE FROM exam_session_questions WHERE id IN ({$in})");
            }
            $this->db->exec("DELETE FROM exam_sessions WHERE id = {$sid}");
        }

        $this->db->exec("DELETE FROM exam_question_pool WHERE exam_id = {$this->examId}");
        $this->db->exec("DELETE FROM exam_classes WHERE exam_id = {$this->examId}");
        $this->db->exec("DELETE FROM exam_tokens WHERE exam_id = {$this->examId}");
        $this->db->exec("DELETE FROM exams WHERE id = {$this->examId}");
        $this->db->exec("DELETE FROM question_options WHERE question_id = {$this->qSingleId}");
        $this->db->exec("DELETE FROM questions WHERE id IN ({$this->qSingleId}, {$this->qEssayId})");
    }

    public function testEndToEndExamLifecycleComplete(): void
    {
        // STEP 1: Student starts exam with valid token
        $session = $this->examService->startOrResume($this->studentId, $this->examId, $this->plainToken, '192.168.1.100', 'Mozilla/5.0');
        $sessionId = (int)$session['id'];
        $this->assertGreaterThan(0, $sessionId);
        $this->assertEquals('in_progress', $session['status']);

        // STEP 2: Fetch exam questions snapshot
        $questions = $this->examService->questionsForStudent($sessionId, $this->studentId);
        $this->assertCount(2, $questions);

        $sq1 = $questions[0]; // single_choice
        $sq2 = $questions[1]; // essay

        $this->assertEquals('single_choice', $sq1['question_type']);
        $this->assertEquals('essay', $sq2['question_type']);

        // STEP 3: Student answers question 1 (Single Choice)
        $ans1 = $this->examService->saveAnswer($sessionId, $this->studentId, (int)$sq1['session_question_id'], $this->optCorrectId, null, 0);
        $this->assertTrue($ans1['is_answered']);

        // STEP 4: Student answers question 2 (Essay) and marks doubtful
        $ans2 = $this->examService->saveAnswer($sessionId, $this->studentId, (int)$sq2['session_question_id'], null, 'Menumbuhkan rasa ukhuwah dan persaudaraan', 1);
        $this->assertTrue($ans2['is_answered']);
        $this->assertTrue($ans2['is_doubtful']);

        // STEP 5: Student finishes exam (Submit)
        $finishResult = $this->examService->finish($sessionId, $this->studentId);
        $this->assertEquals('submitted', $finishResult['status']);

        // Check auto-score of Single Choice
        $sessionDb = $this->db->query("SELECT * FROM exam_sessions WHERE id = {$sessionId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertEquals('submitted', $sessionDb['status']);
        $this->assertEquals(50.00, (float)$sessionDb['score']); // Q1 correct (50), Q2 pending grade (0)

        // STEP 6: Teacher views recap
        $recap = $this->reportService->getExamRecapData($this->examId, null);
        $this->assertEquals(1, $recap['summary']['submitted_count']);
        $this->assertEquals(50.00, $recap['summary']['average_score']);

        // STEP 7: Teacher grades essay manually
        $essayAnsId = (int)$this->db->query("SELECT a.id FROM answers a JOIN exam_session_questions sq ON sq.id = a.session_question_id WHERE sq.session_id = {$sessionId} AND sq.question_type_snapshot = 'essay'")->fetchColumn();
        $this->assertGreaterThan(0, $essayAnsId);

        $gradeResult = $this->gradingService->gradeEssay($essayAnsId, 45.00, $this->teacherId, 'Jawaban sangat tepat dan kontekstual.');
        $this->assertEquals(45.00, (float)$gradeResult['awarded_points']);
        $this->assertEquals(95.00, (float)$gradeResult['session']['score']); // 50 + 45 = 95

        // STEP 8: Item Analysis calculation
        $analysis = $this->gradingService->getExamItemAnalysis($this->examId);
        $this->assertCount(2, $analysis);
        $this->assertEquals('Mudah', $analysis[0]['difficulty_label']); // 1 correct of 1 participant

        // STEP 9: Generate PDF report
        $pdfContent = $this->reportService->renderExamPdf($this->examId, null);
        $this->assertStringContainsString('%PDF-', $pdfContent);
        $this->assertGreaterThan(1000, strlen($pdfContent));
    }
}
