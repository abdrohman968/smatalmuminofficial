<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\StudentRepository;
use PDO;

final class StudentRepositoryTest extends TestCase
{
    private PDO $db;
    private StudentRepository $repo;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new StudentRepository($this->db);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesStudentWithRelations(): void
    {
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'siswa_' . bin2hex(random_bytes(3));

        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@siswa.sch.id",
            'full_name' => 'Santri Penguji',
            'password' => 'Siswa#2026',
            'is_active' => 1,
        ], [
            'student_number' => $nis,
            'nisn' => '009' . rand(1000000, 9999999),
            'class_id' => null,
            'gender' => 'M',
        ]);

        $this->assertGreaterThan(0, $id);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $this->assertSame($nis, $found['student_number']);
        $this->assertSame('Santri Penguji', $found['full_name']);
        $this->assertSame('M', $found['gender']);

        // Password awal bisa ditampilkan kembali, tapi ciphertext tidak ikut keluar.
        $paginated = $this->repo->paginate(1, 10, $nis);
        $this->assertSame(1, $paginated['total']);
        $this->assertSame('Siswa#2026', $paginated['data'][0]['password_plain']);
        $this->assertArrayNotHasKey('password_recovery', $paginated['data'][0]);

        $this->assertTrue($this->repo->resetPassword((int)$found['user_id'], 'Baru#2026'));
        $afterReset = $this->repo->paginate(1, 10, $nis);
        $this->assertSame('Baru#2026', $afterReset['data'][0]['password_plain']);

        // Cleanup
        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$found['user_id']]);
    }

    public function testDeleteBlockedWhenStudentHasDependencies(): void
    {
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'siswa_' . bin2hex(random_bytes(3));
        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@siswa.sch.id",
            'full_name' => 'Siswa Dependensi',
            'password' => 'Siswa#2026',
            'is_active' => 1,
        ], [
            'student_number' => $nis,
            'nisn' => null,
            'class_id' => null,
            'gender' => 'M',
        ]);

        $examId = (int)$this->db->query('SELECT id FROM exams LIMIT 1')->fetchColumn();
        $this->assertGreaterThan(0, $examId);
        $this->db->prepare("INSERT INTO exam_sessions (exam_id, student_id, status, started_at, ends_at) VALUES (?, ?, 'submitted', NOW(), DATE_ADD(NOW(), INTERVAL 60 MINUTE))")
            ->execute([$examId, $id]);
        $sessionId = (int)$this->db->lastInsertId();

        try {
            $reasons = $this->repo->dependencyReasons($id);
            $this->assertNotEmpty($reasons);
            $this->assertStringContainsString('sesi ujian', implode(' ', $reasons));

            try {
                $this->repo->delete($id);
                $this->fail('Delete harus ditolak saat siswa punya dependensi.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }

            $this->assertNotNull($this->repo->find($id));
            $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_sessions WHERE id = {$sessionId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM exam_sessions WHERE id = ?')->execute([$sessionId]);
            $found = $this->repo->find($id);
            if ($found) {
                $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$found['user_id']]);
            }
        }
    }

    public function testDeleteSucceedsWithoutDependencies(): void
    {
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'siswa_' . bin2hex(random_bytes(3));
        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@siswa.sch.id",
            'full_name' => 'Siswa Hapus',
            'password' => 'Siswa#2026',
            'is_active' => 1,
        ], [
            'student_number' => $nis,
            'nisn' => null,
            'class_id' => null,
            'gender' => 'M',
        ]);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $userId = (int)$found['user_id'];

        $this->assertSame([], $this->repo->dependencyReasons($id));
        $this->assertTrue($this->repo->delete($id));
        $this->assertNull($this->repo->find($id));
        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM users WHERE id = {$userId}")->fetchColumn());
    }

    public function testDeleteRollsBackWhenUserDeleteHitsForeignKeyRestrict(): void
    {
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'siswa_' . bin2hex(random_bytes(3));
        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@siswa.sch.id",
            'full_name' => 'Siswa FK Restrict',
            'password' => 'Siswa#2026',
            'is_active' => 1,
        ], [
            'student_number' => $nis,
            'nisn' => null,
            'class_id' => null,
            'gender' => 'M',
        ]);
        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $userId = (int)$found['user_id'];

        $subjectId = (int)$this->db->query('SELECT id FROM subjects LIMIT 1')->fetchColumn();
        $examName = 'EX-FK-' . bin2hex(random_bytes(2));
        $this->db->prepare("INSERT INTO exams (title, subject_id, created_by, duration_minutes, opens_at, closes_at, status) VALUES (?, ?, ?, 60, '2030-01-01 00:00:00', '2030-01-02 00:00:00', 'draft')")
            ->execute([$examName, $subjectId, $userId]);
        $examId = (int)$this->db->lastInsertId();

        try {
            try {
                $this->repo->delete($id);
                $this->fail('Delete harus gagal karena FK RESTRICT pada exams.created_by.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
                $this->assertStringContainsString('Nonaktifkan', $e->getMessage());
            }

            $this->assertNotNull($this->repo->find($id));
            $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM users WHERE id = {$userId}")->fetchColumn());
            $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exams WHERE id = {$examId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM exams WHERE id = ?')->execute([$examId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }
}

