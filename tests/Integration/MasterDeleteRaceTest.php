<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Repositories\ClassRepository;
use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;

final class MasterDeleteRaceTest extends TestCase
{
    private PDO $db;
    private PDO $db2;

    protected function setUp(): void
    {
        $dsn = 'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4';
        $this->db = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db2 = new PDO($dsn, 'root', '', [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $this->db2->exec('SET SESSION innodb_lock_wait_timeout = 1');
        Database::setConnection($this->db);
    }

    protected function tearDown(): void
    {
        if ($this->db2->inTransaction()) {
            $this->db2->rollBack();
        }
        Database::resetConnection();
    }

    public function testDeleteBlocksConcurrentRelationInsertOnLockedMaster(): void
    {
        $repo = new ClassRepository($this->db);
        $name = 'X-RACE-' . bin2hex(random_bytes(2));
        $classId = $repo->create([
            'major_id' => null,
            'name' => $name,
            'academic_year' => '2026/2027',
            'grade_level' => 10,
            'is_active' => 1,
        ]);
        $examId = (int)$this->db->query('SELECT id FROM exams LIMIT 1')->fetchColumn();

        $this->db2->beginTransaction();
        $stmt = $this->db2->prepare('SELECT id FROM classes WHERE id = ? FOR UPDATE');
        $stmt->execute([$classId]);
        $this->assertSame($classId, (int)$stmt->fetchColumn());

        try {
            $ins = $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)');
            $ins->execute([$examId, $classId]);
            $this->fail('Insert relasi harus terblokir/timeout saat master terkunci.');
        } catch (PDOException $e) {
            $msg = strtolower($e->getMessage());
            $this->assertTrue(
                str_contains($msg, 'lock wait timeout') || str_contains($msg, 'deadlock') || str_contains($msg, '1205'),
                'Expected lock wait timeout, got: ' . $e->getMessage()
            );
        } finally {
            $this->db2->rollBack();
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ? AND class_id = ?')->execute([$examId, $classId]);
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        }

        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM exam_classes WHERE exam_id = {$examId} AND class_id = {$classId}")->fetchColumn());
    }

    public function testDeleteSucceedsWhenNoDependencyAndNoConcurrentRelation(): void
    {
        $repo = new ClassRepository($this->db);
        $name = 'X-NRACE-' . bin2hex(random_bytes(2));
        $classId = $repo->create([
            'major_id' => null,
            'name' => $name,
            'academic_year' => '2026/2027',
            'grade_level' => 10,
            'is_active' => 1,
        ]);

        $this->assertTrue($repo->delete($classId));
        $this->assertNull($repo->find($classId));
    }

    public function testPpdbAcceptStudentLockConflictsWithStudentDeleteLock(): void
    {
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'ppdb_' . bin2hex(random_bytes(3));
        $this->db->prepare("INSERT INTO users (username, password_hash, full_name, role, is_active) VALUES (?, ?, ?, 'student', 1)")
            ->execute([$username, password_hash('Siswa#2026', PASSWORD_DEFAULT), 'Siswa PPDB Lock']);
        $userId = (int)$this->db->lastInsertId();
        $this->db->prepare("INSERT INTO students (user_id, student_number, gender) VALUES (?, ?, 'M')")
            ->execute([$userId, $nis]);
        $studentId = (int)$this->db->lastInsertId();

        $this->db2->beginTransaction();
        $lock = $this->db2->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
        $lock->execute([$studentId]);
        $this->assertSame($studentId, (int)$lock->fetchColumn());

        try {
            // Mensimulasikan langkah penguncian siswa pada alur PPDB accept.
            $stmt = $this->db->prepare('SELECT id FROM students WHERE id = ? FOR UPDATE');
            $stmt->execute([$studentId]);
            $this->fail('Lock siswa untuk pengaitan PPDB harus menunggu/timeout saat delete-lock aktif.');
        } catch (PDOException $e) {
            $msg = strtolower($e->getMessage());
            $this->assertTrue(
                str_contains($msg, 'lock wait timeout') || str_contains($msg, 'deadlock') || str_contains($msg, '1205'),
                'Expected lock wait timeout, got: ' . $e->getMessage()
            );
        } finally {
            $this->db2->rollBack();
        }

        $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM students WHERE id = {$studentId}")->fetchColumn());
        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    }

    public function testStudentDeleteBlockedWhenPpdbAcceptanceExists(): void
    {
        $repo = new \App\Repositories\StudentRepository($this->db);
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'ppdb_' . bin2hex(random_bytes(3));
        $studentId = $repo->create([
            'username' => $username,
            'email' => "{$username}@siswa.sch.id",
            'full_name' => 'Siswa PPDB Linked',
            'password' => 'Siswa#2026',
            'is_active' => 1,
        ], [
            'student_number' => $nis,
            'nisn' => null,
            'class_id' => null,
            'gender' => 'M',
        ]);
        $this->db->prepare("INSERT INTO ppdb_registrants (registration_number, full_name, birth_date, parent_name, parent_phone, status, accepted_student_id) VALUES (?, ?, '2010-01-01', 'Ortu', '08123', 'accepted', ?)")
            ->execute(['PPDB-LINK-' . bin2hex(random_bytes(3)), 'Calon Siswa', $studentId]);
        $ppdbId = (int)$this->db->lastInsertId();

        try {
            $reasons = $repo->dependencyReasons($studentId);
            $this->assertNotEmpty($reasons);
            $this->assertStringContainsString('PPDB', implode(' ', $reasons));
            try {
                $repo->delete($studentId);
                $this->fail('Delete siswa harus ditolak saat masih terkait PPDB accepted_student_id.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
                $this->assertStringContainsString('Nonaktifkan', $e->getMessage());
            }
            $this->assertNotNull($repo->find($studentId));
            $this->assertSame($studentId, (int)$this->db->query("SELECT accepted_student_id FROM ppdb_registrants WHERE id = {$ppdbId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM ppdb_registrants WHERE id = ?')->execute([$ppdbId]);
            $found = $repo->find($studentId);
            if ($found) {
                $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$found['user_id']]);
            }
        }
    }
}
