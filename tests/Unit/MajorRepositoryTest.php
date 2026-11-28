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

