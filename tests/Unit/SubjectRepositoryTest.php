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
}

