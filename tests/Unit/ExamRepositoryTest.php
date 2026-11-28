<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\ExamRepository;
use PDO;

final class ExamRepositoryTest extends TestCase
{
    private PDO $db;
    private ExamRepository $repo;
    private int $subjectId;
    private int $userId;
    private int $classId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new ExamRepository($this->db);

        $this->userId = (int)$this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        $this->subjectId = (int)$this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();

        $classId = $this->db->query("SELECT id FROM classes LIMIT 1")->fetchColumn();
        $this->classId = (int)$classId;
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesAndFindsExamWithClassesAndPool(): void
    {
        // 1. Create a question first
        $qStmt = $this->db->prepare("INSERT INTO questions (subject_id, created_by, question_type, question_text, is_active) VALUES (?, ?, 'essay', 'Soal Ujian Test', 1)");
        $qStmt->execute([$this->subjectId, $this->userId]);
        $questionId = (int)$this->db->lastInsertId();

        $examId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'title' => 'Ujian Tengah Semester Fisika X',
            'instructions' => 'Dilarang membuka buku catatan.',
            'status' => 'draft',
            'opens_at' => '2026-11-10 08:00:00',
            'closes_at' => '2026-11-10 10:00:00',
            'duration_minutes' => 90,
            'question_limit' => 20,
            'randomize_questions' => 1,
            'randomize_options' => 1,
            'show_result' => 0,
            'show_explanation' => 0,
            'max_tab_warnings' => 3,
        ], [$this->classId], [
            ['question_id' => $questionId, 'points' => 5.0],
        ]);

        $this->assertGreaterThan(0, $examId);

        $found = $this->repo->find($examId);
        $this->assertNotNull($found);
        $this->assertSame('Ujian Tengah Semester Fisika X', $found['title']);
        $this->assertSame('draft', $found['status']);
        $this->assertSame(90, (int)$found['duration_minutes']);
        $this->assertCount(1, $found['classes']);
        $this->assertSame($this->classId, (int)$found['classes'][0]['id']);
        $this->assertCount(1, $found['pool']);
        $this->assertSame($questionId, (int)$found['pool'][0]['question_id']);
        $this->assertSame(5.0, (float)$found['pool'][0]['points']);
    }

    public function testUpdatesExamConfigAndQuestionPool(): void
    {
        $examId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'title' => 'Judul Sebelum Update',
            'status' => 'draft',
            'opens_at' => '2026-11-11 08:00:00',
            'closes_at' => '2026-11-11 10:00:00',
            'duration_minutes' => 60,
        ]);

        $updated = $this->repo->update($examId, [
            'title' => 'Judul Setelah Update',
            'duration_minutes' => 75,
        ]);
        $this->assertTrue($updated);

        $fresh = $this->repo->find($examId);
        $this->assertSame('Judul Setelah Update', $fresh['title']);
        $this->assertSame(75, (int)$fresh['duration_minutes']);
    }

    public function testUpdatesLifecycleStatus(): void
    {
        $examId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'title' => 'Test Lifecycle Exam',
            'status' => 'draft',
            'opens_at' => '2026-11-12 08:00:00',
            'closes_at' => '2026-11-12 10:00:00',
            'duration_minutes' => 60,
        ]);

        $this->repo->updateStatus($examId, 'published');
        $e1 = $this->repo->find($examId);
        $this->assertSame('published', $e1['status']);

        $this->repo->updateStatus($examId, 'archived');
        $e2 = $this->repo->find($examId);
        $this->assertSame('archived', $e2['status']);
    }

    public function testDeletesUnusedExamSafely(): void
    {
        $examId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'title' => 'Exam To Be Deleted',
            'status' => 'draft',
            'opens_at' => '2026-11-13 08:00:00',
            'closes_at' => '2026-11-13 10:00:00',
            'duration_minutes' => 60,
        ]);

        $action = $this->repo->deleteOrArchive($examId);
        $this->assertSame('deleted', $action);
        $this->assertNull($this->repo->find($examId));
    }
}

