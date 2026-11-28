<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\Response;
use App\Core\Database;
use App\Core\HttpException;
use PDO;

/**
 * Menu Pengguna hanya mengelola akun admin. Akun guru/siswa wajib dibuat
 * dari menunya masing-masing agar baris profil (teachers/students) ikut dibuat.
 */
final class UserWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
    private array $admin;
    private array $teacher;
    private string $csrf = 'test-csrf-token';

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $this->admin = $this->db->query("SELECT id, username, full_name FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->teacher = $this->db->query("SELECT id, username, full_name, email FROM users WHERE role = 'teacher' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id' => (int)$this->admin['id'],
            'username' => $this->admin['username'],
            'name' => $this->admin['full_name'],
            'role' => 'admin',
        ];
        $_SESSION['_csrf'] = $this->csrf;
        $_SESSION['last_activity'] = time();

        Response::$exitOnSend = false;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        Response::$exitOnSend = true;
        Database::resetConnection();
        unset($_SESSION['user'], $_SESSION['_csrf'], $_SESSION['last_activity']);
    }

    private function post(string $path, array $body): Request
    {
        return new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
    }

    public function testCreateUserRejectsTeacherRole(): void
    {
        $username = 'calon.guru.' . bin2hex(random_bytes(2));

        try {
            $this->router->dispatch($this->post('/admin/users', [
                'full_name' => 'Calon Guru',
                'username' => $username,
                'email' => $username . '@example.test',
                'role' => 'teacher',
                'password' => 'Rahasia#123',
            ]));
            $this->fail('Role teacher seharusnya ditolak di menu Pengguna.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Data Guru', $e->getMessage());
        }

        $count = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE username = " . $this->db->quote($username))->fetchColumn();
        $this->assertSame(0, $count, 'Akun guru tidak boleh dibuat tanpa baris profil teachers.');
    }

    public function testCreateUserRejectsStudentRole(): void
    {
        $username = 'calon.siswa.' . bin2hex(random_bytes(2));

        try {
            $this->router->dispatch($this->post('/admin/users', [
                'full_name' => 'Calon Siswa',
                'username' => $username,
                'role' => 'student',
                'password' => 'Rahasia#123',
            ]));
            $this->fail('Role student seharusnya ditolak di menu Pengguna.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Siswa', $e->getMessage());
        }

        $count = (int)$this->db->query("SELECT COUNT(*) FROM users WHERE username = " . $this->db->quote($username))->fetchColumn();
        $this->assertSame(0, $count, 'Akun siswa tidak boleh dibuat tanpa baris profil students.');
    }

    public function testUpdateUserRejectsRoleChange(): void
    {
        try {
            $this->router->dispatch($this->post('/admin/users/' . (int)$this->teacher['id'], [
                'full_name' => $this->teacher['full_name'],
                'username' => $this->teacher['username'],
                'email' => $this->teacher['email'],
                'role' => 'admin',
                'is_active' => '1',
            ]));
            $this->fail('Perubahan role dari menu Pengguna seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
            $this->assertStringContainsString('Role akun tidak dapat diubah', $e->getMessage());
        }

        $role = $this->db->query("SELECT role FROM users WHERE id = " . (int)$this->teacher['id'])->fetchColumn();
        $this->assertSame('teacher', $role);
    }

    public function testCreateUserAsAdminSucceeds(): void
    {
        $username = 'admin.baru.' . bin2hex(random_bytes(2));

        try {
            $this->router->dispatch($this->post('/admin/users', [
                'full_name' => 'Admin Baru',
                'username' => $username,
                'email' => $username . '@example.test',
                'role' => 'admin',
                'password' => 'Rahasia#123',
                'is_active' => '1',
            ]));
            $this->fail('Pembuatan admin seharusnya diarahkan (redirect).');
        } catch (HttpException $e) {
            $this->fail('Tidak boleh gagal: ' . $e->getMessage());
        } catch (\Exception $e) {
            $this->assertSame('EXIT_SIMULATED', $e->getMessage());
        }

        $row = $this->db->query("SELECT id, role FROM users WHERE username = " . $this->db->quote($username))->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($row, 'Akun admin baru harus tersimpan.');
        $this->assertSame('admin', $row['role']);

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([(int)$row['id']]);
    }
}
