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
}

