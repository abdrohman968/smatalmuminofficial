<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use PDO;

final class DatabaseConnectionTest extends TestCase
{
    private PDO $db;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        Database::setConnection($this->db);
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
    }

    public function testDatabaseCheckReturnsTrue(): void
    {
        $this->assertTrue(Database::check());
    }

    public function testTransactionCommitPersistsData(): void
    {
        $uniqueCode = 'JUR_' . bin2hex(random_bytes(4));

        Database::transaction(function (PDO $pdo) use ($uniqueCode) {
            $stmt = $pdo->prepare('INSERT INTO majors (code, name, is_active) VALUES (?, ?, 1)');
            $stmt->execute([$uniqueCode, 'Jurusan Uji Coba']);
        });

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM majors WHERE code = ?');
        $stmt->execute([$uniqueCode]);
        $this->assertSame(1, (int)$stmt->fetchColumn());

        // Cleanup
        $this->db->prepare('DELETE FROM majors WHERE code = ?')->execute([$uniqueCode]);
    }

    public function testTransactionRollbackRevertsDataOnException(): void
    {
        $uniqueCode = 'FAIL_' . bin2hex(random_bytes(4));

        try {
            Database::transaction(function (PDO $pdo) use ($uniqueCode) {
                $stmt = $pdo->prepare('INSERT INTO majors (code, name, is_active) VALUES (?, ?, 1)');
                $stmt->execute([$uniqueCode, 'Jurusan Gagal']);
                throw new \RuntimeException('Simulated failure');
            });
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated failure', $e->getMessage());
        }

        $stmt = $this->db->prepare('SELECT COUNT(*) FROM majors WHERE code = ?');
        $stmt->execute([$uniqueCode]);
        $this->assertSame(0, (int)$stmt->fetchColumn());
    }
}

