<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\MajorRepository;
use PDO;

final class MajorRepositoryTest extends TestCase
{
    private PDO $db;
    private MajorRepository $repo;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new MajorRepository($this->db);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesAndFindsMajor(): void
    {
        $code = strtoupper('TEST_' . bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Jurusan Uji Coba',
            'is_active' => 1,
        ]);

        $this->assertGreaterThan(0, $id);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $this->assertSame($code, $found['code']);
        $this->assertSame('Jurusan Uji Coba', $found['name']);
        $this->assertSame(1, (int)$found['is_active']);

        // Update
        $this->repo->update($id, [
            'code' => $code,
            'name' => 'Jurusan Diperbarui',
            'is_active' => 0,
        ]);

        $updated = $this->repo->find($id);
        $this->assertSame('Jurusan Diperbarui', $updated['name']);
        $this->assertSame(0, (int)$updated['is_active']);

        // Toggle
        $this->repo->toggleStatus($id);
        $toggled = $this->repo->find($id);
        $this->assertSame(1, (int)$toggled['is_active']);

        // Cleanup
        $this->db->prepare('DELETE FROM majors WHERE id = ?')->execute([$id]);
    }

    public function testDeleteBlockedWhenMajorHasDependencies(): void
    {
        $code = strtoupper('MAJ_' . bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Jurusan Dependensi',
            'is_active' => 1,
        ]);
        $className = 'DEP-' . bin2hex(random_bytes(2));
        $this->db->prepare('INSERT INTO classes (name, academic_year, grade_level, major_id, is_active) VALUES (?, ?, ?, ?, 1)')
            ->execute([$className, '2026/2027', 10, $id]);
        $classId = (int)$this->db->lastInsertId();

        try {
            $reasons = $this->repo->dependencyReasons($id);
            $this->assertNotEmpty($reasons);
            $this->assertStringContainsString('kelas', implode(' ', $reasons));
            try {
                $this->repo->delete($id);
                $this->fail('Delete harus ditolak saat jurusan punya dependensi.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }
            $this->assertNotNull($this->repo->find($id));
        } finally {
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
            $this->db->prepare('DELETE FROM majors WHERE id = ?')->execute([$id]);
        }
    }

    public function testDeleteSucceedsWithoutDependencies(): void
    {
        $code = strtoupper('MAJ_' . bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Jurusan Hapus',
            'is_active' => 1,
        ]);
        $this->assertSame([], $this->repo->dependencyReasons($id));
        $this->assertTrue($this->repo->delete($id));
        $this->assertNull($this->repo->find($id));
    }

    public function testDefaultMajorMigrationRenamesMipaToUmum(): void
    {
        $migration = require dirname(__DIR__, 2) . '/database/migrations/2026_11_29_000074_rename_default_major_to_umum.php';

        $this->db->beginTransaction();
        try {
            $this->db->exec("DELETE FROM majors WHERE code IN ('UMUM', 'MIPA')");
            $this->db->exec("INSERT INTO majors (code, name, is_active) VALUES ('MIPA', 'Matematika dan Ilmu Pengetahuan Alam', 1)");

            $migration($this->db);

            $umum = $this->repo->findByCode('UMUM');
            $this->assertNotNull($umum);
            $this->assertSame('Umum', $umum['name']);
            $this->assertSame(1, (int)$umum['is_active']);
            $this->assertNull($this->repo->findByCode('MIPA'));

            $migration($this->db);
            $this->assertSame(
                1,
                (int)$this->db->query("SELECT COUNT(*) FROM majors WHERE code = 'UMUM'")->fetchColumn()
            );
        } finally {
            $this->db->rollBack();
        }
    }

    public function testDefaultMajorMigrationMergesExistingReferences(): void
    {
        $migration = require dirname(__DIR__, 2) . '/database/migrations/2026_11_29_000074_rename_default_major_to_umum.php';

        $this->db->beginTransaction();
        try {
            $this->db->exec("DELETE FROM majors WHERE code IN ('UMUM', 'MIPA')");
            $this->db->exec("INSERT INTO majors (code, name, is_active) VALUES ('UMUM', 'Lama', 1)");
            $this->db->exec("INSERT INTO majors (code, name, is_active) VALUES ('MIPA', 'Matematika dan Ilmu Pengetahuan Alam', 1)");
            $umumId = (int)$this->db->query("SELECT id FROM majors WHERE code = 'UMUM'")->fetchColumn();
            $mipaId = (int)$this->db->query("SELECT id FROM majors WHERE code = 'MIPA'")->fetchColumn();

            $code = 'MERGE-' . bin2hex(random_bytes(3));
            $this->db->prepare('INSERT INTO subjects (code, name, major_id, is_active) VALUES (?, ?, ?, 1)')
                ->execute([$code, 'Mapel Uji Gabung', $mipaId]);
            $subjectId = (int)$this->db->lastInsertId();

            $migration($this->db);

            $stmt = $this->db->prepare('SELECT major_id FROM subjects WHERE id = ?');
            $stmt->execute([$subjectId]);
            $this->assertSame($umumId, (int)$stmt->fetchColumn());
            $this->assertNull($this->repo->findByCode('MIPA'));
            $this->assertSame('Umum', (string)$this->repo->findByCode('UMUM')['name']);
        } finally {
            $this->db->rollBack();
        }
    }

    public function testPreventsDuplicateCode(): void
    {
        $code = 'DUP_' . bin2hex(random_bytes(3));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Asli',
            'is_active' => 1,
        ]);

        $exists = $this->repo->findByCode($code);
        $this->assertNotNull($exists);
        $this->assertSame($id, (int)$exists['id']);

        $this->db->prepare('DELETE FROM majors WHERE id = ?')->execute([$id]);
    }
}

