<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Repositories\PpdbRepository;
use PDO;

final class PpdbRepositoryTest extends TestCase
{
    private PDO $db;
    private PpdbRepository $repo;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);
        $this->repo = new PpdbRepository($this->db);
    }

    protected function tearDown(): void
    {
        $this->db->exec("DELETE FROM ppdb_registrants WHERE registration_number LIKE 'PPDBTEST%'");
        Database::resetConnection();
    }

    public function testCreateWithoutMajorAndFind(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $id = $this->repo->create([
            'registration_number' => 'PPDBTEST' . $suffix,
            'full_name' => 'Ppdb Uji Repo ' . $suffix,
            'birth_date' => '2010-01-01',
            'parent_name' => 'Orang Tua',
            'parent_phone' => '08123456789',
        ]);

        $this->assertGreaterThan(0, $id);

        $found = $this->repo->find($id);
        $this->assertNotNull($found);
        $this->assertSame('Ppdb Uji Repo ' . $suffix, $found['full_name']);
        $this->assertNull($found['major_id']);
        $this->assertArrayNotHasKey('major_name', $found);
    }

    public function testPaginateAndStatusCounts(): void
    {
        $suffix = strtoupper(bin2hex(random_bytes(3)));
        $before = $this->repo->statusCounts();

        $stmt = $this->db->prepare(
            "INSERT INTO ppdb_registrants
                (registration_number, full_name, birth_date, parent_name, parent_phone, status)
             VALUES (?, ?, '2010-01-01', 'Orang Tua', '08123456789', ?)"
        );
        $stmt->execute(['PPDBTEST' . $suffix . 'A', 'Ppdb Uji Repo ' . $suffix . ' A', 'verified']);
        $stmt->execute(['PPDBTEST' . $suffix . 'B', 'Ppdb Uji Repo ' . $suffix . ' B', 'verified']);

        $page = $this->repo->paginate(1, 15, 'Ppdb Uji Repo ' . $suffix);
        $this->assertSame(2, $page['total']);
        $this->assertCount(2, $page['data']);
        $this->assertArrayNotHasKey('major_name', $page['data'][0]);

        $after = $this->repo->statusCounts();
        $this->assertSame($before['verified'] + 2, $after['verified']);
        $this->assertSame($before['pending'], $after['pending']);
    }
}
