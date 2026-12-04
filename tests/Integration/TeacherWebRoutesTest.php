<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Repositories\TeacherRepository;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Kolom password pada Data Guru di portal admin.
 */
final class TeacherWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;

    protected function setUp(): void
    {
        $this->db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($this->db);

        $admin = $this->db->query("SELECT * FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($admin);

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        $_SESSION['user'] = [
            'id' => (int)$admin['id'],
            'username' => (string)$admin['username'],
            'name' => (string)$admin['full_name'],
            'role' => 'admin',
        ];
        $_SESSION['_csrf'] = 'test-csrf-token';

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        unset($_SESSION['user'], $_SESSION['_csrf']);
        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Database::resetConnection();
    }

    private function get(string $path): string
    {
        ob_start();
        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $path]);
        try {
            $this->router->dispatch($request);
        } catch (\Exception $e) {
            if ($e->getMessage() !== 'EXIT_SIMULATED') {
                ob_end_clean();
                throw $e;
            }
        }

        return (string)ob_get_clean();
    }

    public function testAdminCanRevealTeacherPasswordFromTable(): void
    {
        $nip = 'NIP-' . bin2hex(random_bytes(3));
        $username = 'web_guru_' . bin2hex(random_bytes(3));
        $password = 'Web#Guru123';
        $repo = new TeacherRepository($this->db);
        $id = $repo->create([
            'username' => $username,
            'email' => "{$username}@guru.sch.id",
            'full_name' => 'Guru Uji Tampil Password',
            'password' => $password,
            'is_active' => 1,
        ], $nip);
        $userId = (int)$repo->find($id)['user_id'];

        try {
            $html = $this->get('/admin/teachers?search=' . urlencode($nip));
            $this->assertStringContainsString('PASSWORD', $html);
            $this->assertStringContainsString('Tampilkan password', $html);
            $this->assertStringContainsString('credential-reveal', $html);
            $this->assertStringContainsString('data-reveal-url="/admin/teachers/' . $id . '/reveal-password"', $html);
            $this->assertStringContainsString('id="credential-teacher-' . $id . '"', $html);
        } finally {
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }
}
