<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\ClassRepository;
use PDO;

final class ClassRepositoryTest extends TestCase
{
    private PDO $db;
    private ClassRepository $repo;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new ClassRepository($this->db);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesAndPaginatesClasses(): void
    {
        $name = 'X-TEST-' . bin2hex(random_bytes(2));
        $year = '2026/2027';

        $id = $this->repo->create([
            'major_id' => null,
            'name' => $name,
            'academic_year' => $year,
            'grade_level' => 10,
            'is_active' => 1,
        ]);

        $this->assertGreaterThan(0, $id);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $this->assertSame($name, $found['name']);
        $this->assertSame(10, (int)$found['grade_level']);

        // Check duplicate name and year
        $dup = $this->repo->findByNameAndYear($name, $year);
        $this->assertNotNull($dup);
        $this->assertSame($id, (int)$dup['id']);

        // Test pagination filter
        $res = $this->repo->paginate(1, 10, $name);
        $this->assertGreaterThanOrEqual(1, $res['total']);
        $this->assertSame($name, $res['data'][0]['name']);

        // Cleanup
        $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
    }

    public function testDeleteBlockedWhenClassHasDependencies(): void
    {
        $name = 'X-DEP-' . bin2hex(random_bytes(2));
        $id = $this->repo->create([
            'major_id' => null,
            'name' => $name,
            'academic_year' => '2026/2027',
            'grade_level' => 10,
            'is_active' => 1,
        ]);

        $examId = (int)$this->db->query('SELECT id FROM exams LIMIT 1')->fetchColumn();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $id]);

        try {
            $reasons = $this->repo->dependencyReasons($id);
            $this->assertNotEmpty($reasons);
            $this->assertStringContainsString('penugasan ujian', implode(' ', $reasons));

            try {
                $this->repo->delete($id);
                $this->fail('Delete harus ditolak saat kelas punya dependensi.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }
            $this->assertNotNull($this->repo->find($id));
        } finally {
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ? AND class_id = ?')->execute([$examId, $id]);
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$id]);
        }
    }

    public function testDeleteSucceedsWithoutDependencies(): void
    {
        $name = 'X-DEL-' . bin2hex(random_bytes(2));
        $id = $this->repo->create([
            'major_id' => null,
            'name' => $name,
            'academic_year' => '2026/2027',
            'grade_level' => 10,
            'is_active' => 1,
        ]);
        $this->assertSame([], $this->repo->dependencyReasons($id));
        $this->assertTrue($this->repo->delete($id));
        $this->assertNull($this->repo->find($id));
    }
}

