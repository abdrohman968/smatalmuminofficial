<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\QuestionRepository;
use PDO;

final class QuestionRepositoryTest extends TestCase
{
    private PDO $db;
    private QuestionRepository $repo;
    private int $subjectId;
    private int $userId;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new QuestionRepository($this->db);

        // Fetch or create testing user and subject
        $userId = $this->db->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetchColumn();
        if (!$userId) {
            $stmt = $this->db->prepare("INSERT INTO users (username, full_name, password_hash, role) VALUES (?, ?, ?, 'admin')");
            $stmt->execute(['admin_qtest', 'Admin QTest', password_hash('Pass123!', PASSWORD_DEFAULT)]);
            $userId = (int)$this->db->lastInsertId();
        }
        $this->userId = (int)$userId;

        $subjectId = $this->db->query("SELECT id FROM subjects LIMIT 1")->fetchColumn();
        if (!$subjectId) {
            $stmt = $this->db->prepare("INSERT INTO subjects (code, name, is_active) VALUES ('TEST-MAPEL', 'Mapel Uji Coba', 1)");
            $stmt->execute();
            $subjectId = (int)$this->db->lastInsertId();
        }
        $this->subjectId = (int)$subjectId;
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesSingleChoiceQuestionWithOptions(): void
    {
        $options = [
            ['option_key' => 'A', 'option_text' => 'Pilihan Pertama', 'is_correct' => 0],
            ['option_key' => 'B', 'option_text' => 'Pilihan Kedua Benar', 'is_correct' => 1],
            ['option_key' => 'C', 'option_text' => 'Pilihan Ketiga', 'is_correct' => 0],
            ['option_key' => 'D', 'option_text' => 'Pilihan Keempat', 'is_correct' => 0],
        ];

        $qId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'question_type' => 'single_choice',
            'question_text' => 'Apakah ibukota Indonesia?',
            'explanation' => 'Ibukota saat ini Jakarta/IKN.',
            'default_points' => 2.5,
            'difficulty' => 'easy',
            'is_active' => 1,
        ], $options);

        $this->assertGreaterThan(0, $qId);

        $question = $this->repo->find($qId);
        $this->assertNotNull($question);
        $this->assertSame('single_choice', $question['question_type']);
        $this->assertSame('Apakah ibukota Indonesia?', $question['question_text']);
        $this->assertSame(2.5, (float)$question['default_points']);
        $this->assertCount(4, $question['options']);

        $correctOptions = array_filter($question['options'], fn($o) => (int)$o['is_correct'] === 1);
        $this->assertCount(1, $correctOptions);
        $this->assertSame('B', array_values($correctOptions)[0]['option_key']);
    }

    public function testCreatesEssayQuestionWithoutOptions(): void
    {
        $qId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'question_type' => 'essay',
            'question_text' => 'Jelaskan konsep fotosintesis pada tumbuhan!',
            'explanation' => 'Fotosintesis adalah proses pembentukan zat makanan oleh klorofil.',
            'default_points' => 10.0,
            'difficulty' => 'hard',
            'is_active' => 1,
        ]);

        $this->assertGreaterThan(0, $qId);

        $question = $this->repo->find($qId);
        $this->assertNotNull($question);
        $this->assertSame('essay', $question['question_type']);
        $this->assertSame(10.0, (float)$question['default_points']);
        $this->assertEmpty($question['options']);
    }

    public function testPaginateAndExportSortByQuestionType(): void
    {
        $token = 'URUTAN' . strtoupper(bin2hex(random_bytes(4)));
        $base = [
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'default_points' => 1.0,
            'difficulty' => 'easy',
            'is_active' => 1,
            'topic' => $token,
        ];

        $this->repo->create($base + [
            'question_type' => 'essay',
            'question_text' => $token . ' esai lebih dulu dibuat',
        ]);
        $this->repo->create($base + [
            'question_type' => 'single_choice',
            'question_text' => $token . ' pilihan ganda dibuat belakangan',
        ], [
            ['option_key' => 'A', 'option_text' => 'Satu', 'is_correct' => 1],
            ['option_key' => 'B', 'option_text' => 'Dua', 'is_correct' => 0],
        ]);
        $this->repo->create($base + [
            'question_type' => 'true_false',
            'question_text' => $token . ' benar salah dibuat terakhir',
        ]);

        $page = $this->repo->paginate(1, 20, null, null, null, null, null, null, $token);
        $this->assertSame(
            ['single_choice', 'true_false', 'essay'],
            array_column($page['data'], 'question_type')
        );

        $exported = $this->repo->exportRows($token);
        $this->assertSame(
            ['single_choice', 'true_false', 'essay'],
            array_column($exported, 'question_type')
        );
    }

    public function testUpdatesQuestionAndOptions(): void
    {
        $qId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'question_type' => 'single_choice',
            'question_text' => 'Soal Sebelum Diedit',
            'default_points' => 1.0,
            'difficulty' => 'medium',
            'is_active' => 1,
        ], [
            ['option_key' => 'A', 'option_text' => 'Lama A', 'is_correct' => 1],
            ['option_key' => 'B', 'option_text' => 'Lama B', 'is_correct' => 0],
        ]);

        $newOptions = [
            ['option_key' => 'A', 'option_text' => 'Baru A', 'is_correct' => 0],
            ['option_key' => 'B', 'option_text' => 'Baru B', 'is_correct' => 1],
            ['option_key' => 'C', 'option_text' => 'Baru C', 'is_correct' => 0],
        ];

        $updated = $this->repo->update($qId, [
            'question_text' => 'Soal Setelah Diedit',
            'default_points' => 3.0,
            'difficulty' => 'hard',
        ], $newOptions);

        $this->assertTrue($updated);

        $fresh = $this->repo->find($qId);
        $this->assertSame('Soal Setelah Diedit', $fresh['question_text']);
        $this->assertSame(3.0, (float)$fresh['default_points']);
        $this->assertSame('hard', $fresh['difficulty']);
        $this->assertCount(3, $fresh['options']);
        $this->assertSame('Baru B', $fresh['options'][1]['option_text']);
        $this->assertSame(1, (int)$fresh['options'][1]['is_correct']);
    }

    public function testUpdatesQuestionReferencedByExamSessionOption(): void
    {
        $qId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'question_type' => 'single_choice',
            'question_text' => 'Soal Dipakai Sesi',
            'default_points' => 1.0,
            'difficulty' => 'easy',
            'is_active' => 1,
        ], [
            ['option_key' => 'A', 'option_text' => 'A Lama', 'is_correct' => 1],
            ['option_key' => 'B', 'option_text' => 'B Lama', 'is_correct' => 0],
        ]);

        $question = $this->repo->find($qId);
        $optionId = (int)($question['options'][0]['id'] ?? 0);
        $examId = (int)$this->db->query('SELECT id FROM exams LIMIT 1')->fetchColumn();
        $studentId = (int)$this->db->query('SELECT id FROM students LIMIT 1')->fetchColumn();
        if ($optionId === 0 || $examId === 0 || $studentId === 0) {
            $this->markTestSkipped('Data uji sesi tidak tersedia.');
        }

        $this->db->prepare(
            "INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at)
             VALUES (?, ?, 'in_progress', NOW(), DATE_ADD(NOW(), INTERVAL 1 HOUR))"
        )->execute([$examId, $studentId]);
        $sessionId = (int)$this->db->lastInsertId();

        $this->db->prepare(
            "INSERT INTO exam_session_questions
                (session_id, question_id, display_order, points, question_type_snapshot, question_text_snapshot)
             VALUES (?, ?, 1, 1.00, 'single_choice', 'Snapshot teks soal')"
        )->execute([$sessionId, $qId]);
        $sessionQuestionId = (int)$this->db->lastInsertId();

        $this->db->prepare(
            "INSERT INTO exam_session_options
                (session_question_id, option_id, display_order, option_text_snapshot, is_correct_snapshot)
             VALUES (?, ?, 1, 'Snapshot A', 1)"
        )->execute([$sessionQuestionId, $optionId]);

        try {
            $updated = $this->repo->update($qId, ['question_text' => 'Soal Sudah Diedit'], [
                ['option_key' => 'A', 'option_text' => 'A Baru', 'is_correct' => 0],
                ['option_key' => 'B', 'option_text' => 'B Baru', 'is_correct' => 1],
            ]);

            $this->assertTrue($updated);
            $fresh = $this->repo->find($qId);
            $this->assertSame('Soal Sudah Diedit', $fresh['question_text']);
            $this->assertSame('B Baru', $fresh['options'][1]['option_text']);

            $snapshot = $this->db->query("SELECT option_text_snapshot FROM exam_session_options WHERE id = (SELECT id FROM exam_session_options WHERE session_question_id = {$sessionQuestionId} LIMIT 1)")->fetchColumn();
            $this->assertSame('Snapshot A', $snapshot);
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
            $this->db->prepare('DELETE FROM questions WHERE id = ?')->execute([$qId]);
        }
    }

    public function testSubjectSummariesCountTotalAndActivePerCreator(): void
    {
        $code = 'QTEST-SUM-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $stmt = $this->db->prepare("INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)");
        $stmt->execute([$code, 'Mapel Ringkasan ' . $code]);
        $subjectId = (int)$this->db->lastInsertId();

        $teacherId = $this->db->query("SELECT id FROM users WHERE role = 'teacher' LIMIT 1")->fetchColumn();
        if (!$teacherId) {
            $insert = $this->db->prepare("INSERT INTO users (username, full_name, password_hash, role) VALUES (?, ?, ?, 'teacher')");
            $insert->execute(['teacher_qtest', 'Guru QTest', password_hash('Pass123!', PASSWORD_DEFAULT)]);
            $teacherId = (int)$this->db->lastInsertId();
        }
        $teacherId = (int)$teacherId;

        try {
            foreach ([
                [$this->userId, 1],
                [$this->userId, 0],
                [$teacherId, 1],
            ] as $index => [$creatorId, $isActive]) {
                $this->repo->create([
                    'subject_id' => $subjectId,
                    'created_by' => $creatorId,
                    'question_type' => 'essay',
                    'question_text' => "Soal ringkasan #{$index}",
                    'default_points' => 1.0,
                    'is_active' => $isActive,
                ]);
            }

            $all = $this->summaryForSubject($this->repo->subjectSummaries(), $subjectId);
            $this->assertNotNull($all);
            $this->assertSame($code, $all['code']);
            $this->assertSame(3, (int)$all['question_count']);
            $this->assertSame(2, (int)$all['active_count']);
            $this->assertSame(3, (int)$all['essay_count']);
            $this->assertSame(0, (int)$all['single_choice_count']);
            $this->assertSame(0, (int)$all['true_false_count']);
            $this->assertNotEmpty($all['first_question_at']);

            $teacherName = (string)$this->db->query("SELECT full_name FROM users WHERE id = " . $teacherId)->fetchColumn();
            $this->assertStringContainsString($teacherName, (string)$all['creator_names']);

            $mine = $this->summaryForSubject($this->repo->subjectSummaries($this->userId), $subjectId);
            $this->assertNotNull($mine);
            $this->assertSame(2, (int)$mine['question_count']);
            $this->assertSame(1, (int)$mine['active_count']);
            $this->assertSame(2, (int)$mine['essay_count']);

            $teacher = $this->summaryForSubject($this->repo->subjectSummaries($teacherId), $subjectId);
            $this->assertNotNull($teacher);
            $this->assertSame(1, (int)$teacher['question_count']);
            $this->assertSame(1, (int)$teacher['active_count']);

            $searched = $this->repo->subjectSummaries(null, $code);
            $this->assertCount(1, $searched);
            $this->assertSame($subjectId, (int)$searched[0]['id']);

            $filtered = $this->repo->subjectSummaries(null, null, $subjectId);
            $this->assertCount(1, $filtered);
            $this->assertSame($subjectId, (int)$filtered[0]['id']);
        } finally {
            $this->db->prepare('DELETE FROM questions WHERE subject_id = ?')->execute([$subjectId]);
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
    }

    public function testSubjectSummariesListsAssignedTeachersNotQuestionCreators(): void
    {
        $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $code = 'QTEST-GURU-' . $suffix;

        $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)')
            ->execute([$code, 'Mapel Guru ' . $code]);
        $subjectId = (int)$this->db->lastInsertId();

        $userIds = [];
        $teacherIds = [];
        $assign = $this->db->prepare('INSERT INTO teacher_subjects (teacher_id, subject_id) VALUES (?, ?)');

        try {
            foreach ([1, 2] as $index) {
                $stmt = $this->db->prepare("INSERT INTO users (username, full_name, password_hash, role, is_active) VALUES (?, ?, ?, 'teacher', 1)");
                $stmt->execute([
                    'guru_' . strtolower($suffix) . '_' . $index,
                    'Guru Mapel ' . $suffix . ' ' . $index,
                    password_hash('Pass123!', PASSWORD_DEFAULT),
                ]);
                $userId = (int)$this->db->lastInsertId();
                $userIds[] = $userId;

                $stmt = $this->db->prepare('INSERT INTO teachers (user_id, employee_number) VALUES (?, ?)');
                $stmt->execute([$userId, 'NIP-' . $suffix . '-' . $index]);
                $teacherId = (int)$this->db->lastInsertId();
                $teacherIds[] = $teacherId;
                $assign->execute([$teacherId, $subjectId]);
            }

            $this->repo->create([
                'subject_id' => $subjectId,
                'created_by' => $this->userId,
                'question_type' => 'essay',
                'question_text' => 'Soal untuk uji atribusi guru mapel',
                'default_points' => 1.0,
                'is_active' => 1,
            ]);

            $row = $this->summaryForSubject($this->repo->subjectSummaries(null, $code), $subjectId);
            $this->assertNotNull($row);

            $names = array_values(array_filter(array_map('trim', explode('|', (string)$row['teacher_names']))));
            $this->assertCount(2, $names);
            $this->assertContains('Guru Mapel ' . $suffix . ' 1', $names);
            $this->assertContains('Guru Mapel ' . $suffix . ' 2', $names);

            $creatorName = (string)$this->db->query('SELECT full_name FROM users WHERE id = ' . $this->userId)->fetchColumn();
            $this->assertStringNotContainsString($creatorName, (string)$row['teacher_names']);
        } finally {
            $this->db->prepare('DELETE FROM questions WHERE subject_id = ?')->execute([$subjectId]);
            foreach ($teacherIds as $teacherId) {
                $this->db->prepare('DELETE FROM teachers WHERE id = ?')->execute([$teacherId]);
            }
            foreach ($userIds as $userId) {
                $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            }
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @return array<string, mixed>|null
     */
    private function summaryForSubject(array $rows, int $subjectId): ?array
    {
        foreach ($rows as $row) {
            if ((int)($row['id'] ?? 0) === $subjectId) {
                return $row;
            }
        }

        return null;
    }

    public function testTogglesStatusAndDeletesSafely(): void
    {
        $qId = $this->repo->create([
            'subject_id' => $this->subjectId,
            'created_by' => $this->userId,
            'question_type' => 'essay',
            'question_text' => 'Soal status test',
            'default_points' => 1.0,
            'is_active' => 1,
        ]);

        $this->repo->toggleStatus($qId);
        $q1 = $this->repo->find($qId);
        $this->assertSame(0, (int)$q1['is_active']);

        $this->repo->toggleStatus($qId);
        $q2 = $this->repo->find($qId);
        $this->assertSame(1, (int)$q2['is_active']);

        // Test safe delete (unreferenced question gets hard deleted)
        $status = $this->repo->deleteOrDeactivate($qId);
        $this->assertSame('deleted', $status);
        $this->assertNull($this->repo->find($qId));
    }
}

