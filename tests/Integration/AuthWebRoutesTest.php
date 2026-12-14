<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Core\RateLimiter;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Settings;
use App\Core\Crypto;
use PDO;

/**
 * Halaman masuk portal: tampilan sekolah, galat inline, dan tujuan aman.
 */
final class AuthWebRoutesTest extends TestCase
{
    private PDO $db;
    private Router $router;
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

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $_SESSION['_csrf'] = $this->csrf;
        unset($_SESSION['user'], $_SESSION['login_error'], $_SESSION['login_old'], $_SESSION['admin_login_error'], $_SESSION['admin_login_old']);

        Settings::set('maintenance_mode', '0');
        $this->clearLoginLimits();

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
        Response::$lastStatusCode = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        $this->clearLoginLimits();

        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Response::$lastStatusCode = null;
        Database::resetConnection();

        unset(
            $_SESSION['user'],
            $_SESSION['_csrf'],
            $_SESSION['login_error'],
            $_SESSION['login_old'],
            $_SESSION['admin_login_error'],
            $_SESSION['admin_login_old']
        );
    }

    private function get(string $path): Request
    {
        return new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => $path]);
    }

    /** Bersihkan counter rate limit agar tes bisa dijalankan berulang. */
    private function clearLoginLimits(): void
    {
        foreach ([
            'login-ip:127.0.0.1',
            'admin-login-ip:127.0.0.1',
            'login-account:127.0.0.1:siswa-tidak-ada',
            'admin-login-account:127.0.0.1:admin',
        ] as $key) {
            RateLimiter::clear($key);
        }
    }

    private function post(string $path, array $body): Request
    {
        return new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => $path],
            [],
            array_merge(['_csrf' => $this->csrf], $body)
        );
    }

    private function dispatch(Request $request): string
    {
        ob_start();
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

    private function dispatchRedirect(Request $request): ?string
    {
        $this->dispatch($request);
        $redirect = Response::$lastRedirect;
        Response::$lastRedirect = null;

        return $redirect;
    }

    public function testLoginPagesUseSchoolBranding(): void
    {
        $student = $this->dispatch($this->get('/login'));
        $this->assertStringContainsString('auth.css', $student);
        $this->assertStringContainsString('Masuk portal siswa', $student);
        $this->assertStringContainsString('Portal siswa', $student);
        $this->assertStringContainsString('NIS, NISN, PIN, atau password', $student);
        $this->assertSame(1, substr_count($student, 'name="credential"'));
        $this->assertStringNotContainsString('name="password"', $student);
        $this->assertStringNotContainsString('NISN atau username', $student);
        $this->assertStringNotContainsString('smatalmuminofficial</span>', $student);

        $admin = $this->dispatch($this->get('/admin/login'));
        $this->assertStringContainsString('Masuk administrator', $admin);
        $this->assertStringContainsString('Portal administrator', $admin);
        $this->assertStringContainsString('auth.css', $admin);
    }

    public function testInvalidStudentLoginReturnsToFormWithInlineError(): void
    {
        $redirect = $this->dispatchRedirect($this->post('/login', [
            'credential' => 'SISWA-TIDAK-ADA',
            'next' => '/student/dashboard',
        ]));

        $this->assertSame('/login?next=%2Fstudent%2Fdashboard', $redirect);
        $this->assertArrayHasKey('login_error', $_SESSION);
        $this->assertStringContainsString('NIS, NISN, PIN, atau password tidak sesuai', (string)$_SESSION['login_error']);
        $this->assertSame([], $_SESSION['login_old']);
    }

    public function testAdminLoginWithoutCredentialsReturnsInlineError(): void
    {
        $redirect = $this->dispatchRedirect($this->post('/admin/login', [
            'username' => '',
            'password' => '',
        ]));

        $this->assertSame('/admin/login', $redirect);
        $this->assertSame('Username dan password wajib diisi.', $_SESSION['admin_login_error']);
        $this->assertSame(['username' => ''], $_SESSION['admin_login_old']);
    }

    public function testLoginKeepsPasswordRecoveryForPinLookup(): void
    {
        $nis = 'TEST-' . bin2hex(random_bytes(4));
        $userId = $this->createStudent($nis, null, 'OldPass123!');

        $this->dispatchRedirect($this->post('/login', [
            'credential' => $nis,
        ]));

        $row = $this->db->query("SELECT password_recovery FROM users WHERE id = {$userId}")->fetch(PDO::FETCH_ASSOC);
        $this->assertNotNull($row['password_recovery']);

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    }

    public function testStudentCanLoginWithNisOrNisn(): void
    {
        $nis = 'TEST-' . bin2hex(random_bytes(3));
        $nisn = '99' . random_int(10000000, 99999999);
        $userId = $this->createStudent($nis, $nisn, 'Rahasia123!');

        $this->dispatchRedirect($this->post('/login', [
            'credential' => $nisn,
        ]));
        $this->assertSame($userId, $_SESSION['user']['id'] ?? null, 'login with NISN should open the student session');

        unset($_SESSION['user']);
        $_SESSION['_csrf'] = $this->csrf;
        $this->dispatchRedirect($this->post('/login', [
            'credential' => $nis,
        ]));
        $this->assertSame($userId, $_SESSION['user']['id'] ?? null, 'login with NIS should open the student session');

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    }

    public function testStudentCanLoginWithPinOrPasswordOnly(): void
    {
        $nis = 'TEST-' . bin2hex(random_bytes(3));
        $password = 'Pin-' . bin2hex(random_bytes(4));
        $userId = $this->createStudent($nis, null, $password);

        $this->dispatchRedirect($this->post('/login', [
            'credential' => $password,
        ]));

        $this->assertSame($userId, $_SESSION['user']['id'] ?? null, 'login with PIN or password should open the student session');
        $stored = (string)$this->db->query("SELECT password_recovery FROM users WHERE id = {$userId}")->fetchColumn();
        $this->assertSame($password, Crypto::decrypt($stored));

        $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
    }

    public function testSharedPasswordCannotPickAnAccount(): void
    {
        $shared = 'Shared-' . bin2hex(random_bytes(4));
        $first = $this->createStudent('TEST-' . bin2hex(random_bytes(3)), null, $shared);
        $second = $this->createStudent('TEST-' . bin2hex(random_bytes(3)), null, $shared);

        $this->dispatchRedirect($this->post('/login', [
            'credential' => $shared,
        ]));

        $this->assertArrayHasKey('login_error', $_SESSION);
        $this->assertStringContainsString('dipakai lebih dari satu akun', (string)$_SESSION['login_error']);
        $this->assertArrayNotHasKey('user', $_SESSION);

        $this->db->prepare('DELETE FROM users WHERE id IN (?, ?)')->execute([$first, $second]);
    }

    private function createStudent(string $nis, ?string $nisn, string $password): int
    {
        $insert = $this->db->prepare(
            "INSERT INTO users (username, password_hash, password_recovery, full_name, role, is_active)
             VALUES (?, ?, ?, ?, 'student', 1)"
        );
        $insert->execute([
            'tmp_' . bin2hex(random_bytes(3)),
            password_hash($password, PASSWORD_DEFAULT),
            Crypto::encrypt($password),
            'Tmp Student',
        ]);
        $userId = (int)$this->db->lastInsertId();

        $this->db->prepare('INSERT INTO students (user_id, student_number, nisn) VALUES (?, ?, ?)')
            ->execute([$userId, $nis, $nisn]);

        return $userId;
    }
}
