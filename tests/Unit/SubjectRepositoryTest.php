<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\SubjectRepository;
use PDO;

final class SubjectRepositoryTest extends TestCase
{
    private PDO $db;
    private SubjectRepository $repo;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new SubjectRepository($this->db);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testCreatesAndTogglesSubject(): void
    {
        $code = strtoupper('SUBJ_' . bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Fisika Peminatan',
            'curriculum_group' => 'pesantren',
            'is_active' => 1,
        ]);

        $this->assertGreaterThan(0, $id);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $this->assertSame($code, $found['code']);
        $this->assertSame('pesantren', $found['curriculum_group']);
        $this->assertSame(1, (int)$found['is_active']);

        $pesantren = $this->repo->paginate(1, 15, $code, null, null, null, 'pesantren');
        $this->assertSame(1, $pesantren['total']);
        $dinas = $this->repo->paginate(1, 15, $code, null, null, null, 'dinas');
        $this->assertSame(0, $dinas['total']);

        $this->repo->toggleStatus($id);
        $foundAfter = $this->repo->find($id);
        $this->assertSame(0, (int)$foundAfter['is_active']);

        $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
    }

    public function testDeleteBlockedWhenSubjectHasDependencies(): void
    {
        $code = strtoupper('SUBJ_' . bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Mapel Dependensi',
            'curriculum_group' => 'dinas',
            'is_active' => 1,
        ]);

        $examId = (int)$this->db->query("SELECT id FROM exams WHERE subject_id != {$id} LIMIT 1")->fetchColumn();
        $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$id, $examId]);
        try {
            $reasons = $this->repo->dependencyReasons($id);
            $this->assertNotEmpty($reasons);
            $this->assertStringContainsString('jadwal ujian', implode(' ', $reasons));

            try {
                $this->repo->delete($id);
                $this->fail('Delete harus ditolak saat mapel punya dependensi.');
            } catch (\App\Core\HttpException $e) {
                $this->assertSame(422, $e->statusCode);
            }
            $this->assertNotNull($this->repo->find($id));
        } finally {
            // kembalikan exam ke subject lain yang valid agar tidak merusak data test
            $otherSubjectId = (int)$this->db->query("SELECT id FROM subjects WHERE id != {$id} LIMIT 1")->fetchColumn();
            if ($otherSubjectId > 0) {
                $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$otherSubjectId, $examId]);
            }
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$id]);
        }
    }

    public function testDeleteSucceedsWithoutDependencies(): void
    {
        $code = strtoupper('SUBJ_' . bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'code' => $code,
            'name' => 'Mapel Hapus',
            'curriculum_group' => 'dinas',
            'is_active' => 1,
        ]);
        $this->assertSame([], $this->repo->dependencyReasons($id));
        $this->assertTrue($this->repo->delete($id));
        $this->assertNull($this->repo->find($id));
    }
}

