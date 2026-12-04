<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\TeacherRepository;
use PDO;

final class TeacherRepositoryTest extends TestCase
{
    private PDO $db;
    private TeacherRepository $repo;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new TeacherRepository($this->db);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesTeacherWithTransaction(): void
    {
        $nip = 'NIP-' . bin2hex(random_bytes(3));
        $username = 'guru_' . bin2hex(random_bytes(3));

        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@test.sch.id",
            'full_name' => 'Ustadz Penguji',
            'password' => 'Rahasia#2026',
            'is_active' => 1,
        ], $nip);

        $this->assertGreaterThan(0, $id);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $this->assertSame($nip, $found['employee_number']);
        $this->assertSame($username, $found['username']);
        $this->assertSame('Ustadz Penguji', $found['full_name']);

        // Password awal bisa ditampilkan kembali, tapi ciphertext tidak ikut keluar.
        $paginated = $this->repo->paginate(1, 10, $nip);
        $this->assertSame(1, $paginated['total']);
        $this->assertSame('Rahasia#2026', $paginated['data'][0]['password_plain']);
        $this->assertArrayNotHasKey('password_recovery', $paginated['data'][0]);

        // Reset password
        $this->assertTrue($this->repo->resetPassword((int)$found['user_id'], 'Baru#2026'));

        $stmt = $this->db->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([$found['user_id']]);
        $hash = (string)$stmt->fetchColumn();
        $this->assertTrue(password_verify('Baru#2026', $hash));
        $this->assertSame('Baru#2026', $this->repo->paginate(1, 10, $nip)['data'][0]['password_plain']);

        // Cleanup
        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$found['user_id']]);
    }

    public function testDeleteBlockedWhenTeacherHasDependencies(): void
    {
        $nip = 'NIP-' . bin2hex(random_bytes(3));
        $username = 'guru_' . bin2hex(random_bytes(3));
        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@test.sch.id",
            'full_name' => 'Guru Dependensi',
            'password' => 'Rahasia#2026',
            'is_active' => 1,
        ], $nip);
        $teacher = $this->repo->find($id);
        $this->assertNotNull($teacher);
        $userId = (int)$teacher['user_id'];

        $className = 'DEP-' . bin2hex(random_bytes(2));
        $this->db->prepare('INSERT INTO classes (name, academic_year, grade_level, is_active, homeroom_teacher_id) VALUES (?, ?, ?, 1, ?)')
            ->execute([$className, '2026/2027', 10, $id]);
        $classId = (int)$this->db->lastInsertId();

        try {
            $reasons = $this->repo->dependencyReasons($id, $userId);
            $this->assertNotEmpty($reasons);
            $this->assertStringContainsString('wali kelas', implode(' ', $reasons));

            try {
                $this->repo->delete($id);
                $this->fail('Delete harus ditolak saat guru punya dependensi.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }

            $this->assertNotNull($this->repo->find($id));
            $this->assertSame($id, (int)$this->db->query("SELECT homeroom_teacher_id FROM classes WHERE id = {$classId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }

    public function testDeleteSucceedsWithoutDependencies(): void
    {
        $nip = 'NIP-' . bin2hex(random_bytes(3));
        $username = 'guru_' . bin2hex(random_bytes(3));
        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@test.sch.id",
            'full_name' => 'Guru Hapus',
            'password' => 'Rahasia#2026',
            'is_active' => 1,
        ], $nip);
        $teacher = $this->repo->find($id);
        $userId = (int)$teacher['user_id'];

        $this->assertSame([], $this->repo->dependencyReasons($id, $userId));
        $this->assertTrue($this->repo->delete($id));
        $this->assertNull($this->repo->find($id));
        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM users WHERE id = {$userId}")->fetchColumn());
    }

    public function testSyncSubjectsKeepsEveryAssignedSubject(): void
    {
        $suffix = strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
        $username = 'guru_' . strtolower($suffix);
        $id = $this->repo->create([
            'username' => $username,
            'email' => "{$username}@test.sch.id",
            'full_name' => 'Guru Multi Mapel',
            'password' => 'Rahasia#2026',
            'is_active' => 1,
        ], 'NIP-' . $suffix);

        $subjectIds = [];
        foreach (['A', 'B'] as $label) {
            $this->db->prepare('INSERT INTO subjects (code, name, is_active) VALUES (?, ?, 1)')
                ->execute(['TCH-' . $suffix . '-' . $label, 'Mapel Guru ' . $suffix . ' ' . $label]);
            $subjectIds[] = (int)$this->db->lastInsertId();
        }

        try {
            $this->repo->syncSubjects($id, $subjectIds);

            $found = $this->repo->find($id);
            $this->assertNotNull($found);
            $foundIds = array_map('intval', array_filter(explode(',', (string)$found['subject_ids'])));
            sort($foundIds);
            $expected = $subjectIds;
            sort($expected);
            $this->assertSame($expected, $foundIds);

            $row = $this->repo->paginate(1, 50, 'NIP-' . $suffix)['data'][0] ?? null;
            $this->assertNotNull($row);
            $rowIds = array_map('intval', array_filter(explode(',', (string)$row['subject_ids'])));
            sort($rowIds);
            $this->assertSame($expected, $rowIds);
            foreach ($subjectIds as $subjectId) {
                $this->assertStringContainsString(
                    'Mapel Guru ' . $suffix,
                    (string)$this->db->query('SELECT name FROM subjects WHERE id = ' . (int)$subjectId)->fetchColumn()
                );
                $this->assertStringContainsString(
                    'Mapel Guru ' . $suffix,
                    (string)$row['subject_names']
                );
            }

            // Menyimpan ulang dengan satu mapel harus mengganti, bukan menggandakan.
            $this->repo->syncSubjects($id, [$subjectIds[1]]);
            $rows = $this->db->query('SELECT subject_id FROM teacher_subjects WHERE teacher_id = ' . (int)$id . ' ORDER BY subject_id')->fetchAll(PDO::FETCH_COLUMN);
            $this->assertSame([$subjectIds[1]], array_map('intval', $rows));
        } finally {
            $userId = (int)$this->db->query('SELECT user_id FROM teachers WHERE id = ' . (int)$id)->fetchColumn();
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
            foreach ($subjectIds as $subjectId) {
                $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
            }
        }
    }
}

