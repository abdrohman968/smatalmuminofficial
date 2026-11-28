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
}

