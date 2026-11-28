<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Services\AuditService;
use App\Services\GradingService;
use PDO;

final class GradingNewTypesTest extends TestCase
{
    private PDO $db;
    private GradingService $service;
    private int $examId = 0;
    private int $sessionId = 0;
    private array $questionIds = [];
    private array $sessionQuestionIds = [];

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $this->service = new GradingService($this->db, new AuditService($this->db));

        $adminId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $subId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        $classId = (int)$this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $student = $this->db->query("SELECT s.id FROM students s WHERE s.class_id = {$classId} LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $studentId = (int)$student['id'];

        $this->db->prepare(
            "INSERT INTO exams (subject_id, created_by, title, duration_minutes, opens_at, closes_at, status)
             VALUES (?, ?, 'Grading New Types Test', 60, '2026-01-01 00:00:00', '2030-01-01 00:00:00', 'published')"
        )->execute([$subId, $adminId]);
        $this->examId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)")->execute([$this->examId, $classId]);
        $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, started_at, ends_at, ip_address, status)
             VALUES (?, ?, NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE), '127.0.0.1', 'in_progress')"
        )->execute([$this->examId, $studentId]);
        $this->sessionId = (int)$this->db->lastInsertId();

        // --- Pilihan ganda kompleks: 10 poin, 3 kunci dari 4 opsi ---
        $multiOptionIds = $this->createQuestion(
            $subId,
            $adminId,
            'multiple_choice',
            'Manakah yang termasuk bilangan prima?',
            10.0,
            [
                ['A', '2', 1],
                ['B', '3', 1],
                ['C', '4', 0],
                ['D', '5', 1],
            ],
            1
        );
        $this->db->prepare("INSERT INTO answers (session_question_id, answer_json) VALUES (?, ?)")->execute([
            $this->sessionQuestionIds[1],
            json_encode(['selected_option_ids' => [$multiOptionIds['A'], $multiOptionIds['B'], $multiOptionIds['C']]]),
        ]);

        // --- Menjodohkan: 8 poin, 4 pasangan, 3 benar ---
        $matchOptionIds = $this->createQuestion(
            $subId,
            $adminId,
            'matching',
            'Jodohkan bangun datar dengan rumus luasnya.',
            8.0,
            [
                ['A', 'Persegi', 1, 's x s'],
                ['B', 'Segitiga', 1, '1/2 x alas x tinggi'],
                ['C', 'Lingkaran', 1, 'pi x r x r'],
                ['D', 'Trapesium', 1, '1/2 x (a + b) x t'],
            ],
            2
        );
        $this->db->prepare("INSERT INTO answers (session_question_id, answer_json) VALUES (?, ?)")->execute([
            $this->sessionQuestionIds[2],
            json_encode(['pairs' => [
                (string)$matchOptionIds['A'] => 's x s',
                (string)$matchOptionIds['B'] => '1/2 x alas x tinggi',
                (string)$matchOptionIds['C'] => 'pi x r x r',
                (string)$matchOptionIds['D'] => 'salah',
            ]]),
        ]);

        // --- Isian singkat: 5 poin, cocok setelah normalisasi ---
        $this->createQuestion(
            $subId,
            $adminId,
            'short_answer',
            'Sebutkan proses pembuatan makanan pada tumbuhan.',
            5.0,
            [
                ['A1', 'fotosintesis', 1],
                ['A2', 'proses fotosintesis', 1],
            ],
            3
        );
        $this->db->prepare("INSERT INTO answers (session_question_id, answer_text) VALUES (?, ?)")->execute([
            $this->sessionQuestionIds[3],
            '  Fotosintesis.  ',
        ]);

        // --- Benar / salah: 4 poin, kunci SALAH, siswa memilih BENAR ---
        $tfOptionIds = $this->createQuestion(
            $subId,
            $adminId,
            'true_false',
            'Shalat Subuh terdiri dari empat rakaat.',
            4.0,
            [
                ['BENAR', 'Benar', 0],
                ['SALAH', 'Salah', 1],
            ],
            4
        );
        $this->db->prepare("INSERT INTO answers (session_question_id, selected_option_id) VALUES (?, ?)")->execute([
            $this->sessionQuestionIds[4],
            $tfOptionIds['BENAR'],
        ]);

        // --- Esai: 20 poin, menunggu koreksi ---
        $this->createQuestion(
            $subId,
            $adminId,
            'essay',
            'Jelaskan hikmah salat berjamaah.',
            20.0,
            [],
            5
        );
        $this->db->prepare("INSERT INTO answers (session_question_id, answer_text) VALUES (?, ?)")->execute([
            $this->sessionQuestionIds[5],
            'Memupuk persatuan dan kedisiplinan.',
        ]);
    }

    protected function tearDown(): void
    {
        if ($this->sessionId > 0) {
            $this->db->prepare(
                "DELETE FROM answers WHERE session_question_id IN
                 (SELECT id FROM exam_session_questions WHERE session_id = ?)"
            )->execute([$this->sessionId]);
            $this->db->prepare(
                "DELETE FROM exam_session_options WHERE session_question_id IN
                 (SELECT id FROM exam_session_questions WHERE session_id = ?)"
            )->execute([$this->sessionId]);
            $this->db->prepare("DELETE FROM exam_session_questions WHERE session_id = ?")->execute([$this->sessionId]);
            $this->db->prepare("DELETE FROM exam_sessions WHERE id = ?")->execute([$this->sessionId]);
        }
        if ($this->examId > 0) {
            $this->db->prepare("DELETE FROM exam_question_pool WHERE exam_id = ?")->execute([$this->examId]);
            $this->db->prepare("DELETE FROM exam_classes WHERE exam_id = ?")->execute([$this->examId]);
            $this->db->prepare("DELETE FROM exams WHERE id = ?")->execute([$this->examId]);
        }
        foreach ($this->questionIds as $qid) {
            $this->db->prepare("DELETE FROM question_options WHERE question_id = ?")->execute([$qid]);
            $this->db->prepare("DELETE FROM questions WHERE id = ?")->execute([$qid]);
        }
        Database::resetConnection();
    }

    public function testPartialCreditAcrossAllAutoGradedTypes(): void
    {
        $result = $this->service->recalculateSessionScore($this->sessionId);

        // 10 * 1/3 = 3.33 (kompleks) + 8 * 3/4 = 6.00 (menjodohkan)
        // + 5.00 (isian singkat) + 0 (benar/salah) + 0 (esai belum dikoreksi)
        $this->assertSame(14.33, (float)$result['score']);
        $this->assertSame(47.0, (float)$result['max_score']);
        $this->assertSame(1, (int)$result['correct_count']);
        $this->assertSame(5, (int)$result['answered_count']);
        $this->assertSame(1, (int)$result['pending_essay_count']);

        // Skor per tipe tersimpan di answers.awarded_points
        $rows = $this->db->prepare(
            "SELECT sq.question_type_snapshot, a.awarded_points, a.is_correct
             FROM answers a
             JOIN exam_session_questions sq ON sq.id = a.session_question_id
             WHERE sq.session_id = ?
             ORDER BY sq.display_order"
        );
        $rows->execute([$this->sessionId]);
        $graded = $rows->fetchAll(PDO::FETCH_ASSOC);

        $this->assertEquals(3.33, (float)$graded[0]['awarded_points']);
        $this->assertSame(0, (int)$graded[0]['is_correct']);
        $this->assertEquals(6.0, (float)$graded[1]['awarded_points']);
        $this->assertEquals(5.0, (float)$graded[2]['awarded_points']);
        $this->assertSame(1, (int)$graded[2]['is_correct']);
        $this->assertEquals(0.0, (float)$graded[3]['awarded_points']);
        $this->assertNull($graded[4]['awarded_points']);
    }

    public function testNormalizeTextUsesFormulaPlainEquivalent(): void
    {
        $method = new \ReflectionMethod(GradingService::class, 'normalizeText');
        $method->setAccessible(true);

        $fraction = '<span class="m-math" data-plain="1/2"><span class="m-frac">'
            . '<span class="m-num">1</span><span class="m-den">2</span></span></span>';
        $this->assertSame('1/2', $method->invoke($this->service, $fraction));

        $script = '<span class="m-math m-script" data-plain="x^2">x<sup>2</sup></span>';
        $this->assertSame('x^2', $method->invoke($this->service, $script));

        $chemical = '<span class="m-math" data-plain="H2O">H<sub>2</sub>O</span>';
        $this->assertSame('h2o', $method->invoke($this->service, $chemical));
    }

    /**
     * @param array<int, array{0: string, 1: string, 2: int, 3?: string}> $options
     * @return array<string, int> map option_key => id
     */
    private function createQuestion(int $subjectId, int $adminId, string $type, string $text, float $points, array $options, int $order): array
    {
        $this->db->prepare(
            "INSERT INTO questions (subject_id, created_by, question_type, question_text, default_points, is_active)
             VALUES (?, ?, ?, ?, ?, 1)"
        )->execute([$subjectId, $adminId, $type, $text, $points]);
        $questionId = (int)$this->db->lastInsertId();
        $this->questionIds[] = $questionId;

        $optionIds = [];
        $insertOption = $this->db->prepare(
            "INSERT INTO question_options (question_id, option_key, option_text, match_text, is_correct)
             VALUES (?, ?, ?, ?, ?)"
        );
        foreach ($options as $option) {
            $insertOption->execute([
                $questionId,
                $option[0],
                $option[1],
                $option[3] ?? null,
                $option[2],
            ]);
            $optionIds[$option[0]] = (int)$this->db->lastInsertId();
        }

        $this->db->prepare(
            "INSERT INTO exam_question_pool (exam_id, question_id, points) VALUES (?, ?, ?)"
        )->execute([$this->examId, $questionId, $points]);

        $this->db->prepare(
            "INSERT INTO exam_session_questions (session_id, question_id, display_order, question_type_snapshot, question_text_snapshot, points)
             VALUES (?, ?, ?, ?, ?, ?)"
        )->execute([$this->sessionId, $questionId, $order, $type, $text, $points]);
        $sqId = (int)$this->db->lastInsertId();
        $this->sessionQuestionIds[$order] = $sqId;

        $insertSnapshot = $this->db->prepare(
            "INSERT INTO exam_session_options
                (session_question_id, option_id, display_order, option_text_snapshot, match_text_snapshot, is_correct_snapshot)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $position = 1;
        foreach ($options as $option) {
            $insertSnapshot->execute([
                $sqId,
                $optionIds[$option[0]],
                $position++,
                $option[1],
                $option[3] ?? null,
                $option[2],
            ]);
        }

        return $optionIds;
    }
}
