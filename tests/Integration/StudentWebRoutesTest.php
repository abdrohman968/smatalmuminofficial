<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Repositories\StudentRepository;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Halaman data siswa dan alur password awal hasil import.
 */
final class StudentWebRoutesTest extends TestCase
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
        $_SESSION['_csrf'] = $this->csrf;
        unset($_SESSION['import_student_credentials'], $_SESSION['student_created_credentials']);

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        unset(
            $_SESSION['user'],
            $_SESSION['_csrf'],
            $_SESSION['import_student_credentials'],
            $_SESSION['student_created_credentials']
        );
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

    public function testStudentPagesRenderImportGuidance(): void
    {
        $index = $this->get('/admin/students');
        $this->assertStringContainsString('Data Siswa', $index);
        $this->assertStringContainsString('Password opsional', $index);
        $this->assertStringContainsString('data-modal-open="modalCreateStudent"', $index);

        $import = $this->get('/admin/students/import');
        $this->assertStringContainsString('Import Siswa', $import);
        $this->assertStringContainsString('/admin/students/import/preview', $import);
        $this->assertStringContainsString('membuat password acak', $import);
    }

    public function testCredentialsPageRedirectsWhenNoImportSession(): void
    {
        $this->get('/admin/students/import/credentials');

        $this->assertNotNull(Response::$lastRedirect);
        $this->assertStringStartsWith('/admin/students?success=', (string)Response::$lastRedirect);
    }

    public function testCredentialsPageListsInitialPasswordsOnce(): void
    {
        $_SESSION['import_student_credentials'] = [
            'created_at' => time(),
            'rows' => [[
                'nis' => '202612345',
                'nisn' => '0081234567',
                'nama' => 'Siswa Uji Kredensial',
                'kelas' => 'XII-MIPA-1',
                'username' => 'siswa_uji',
                'password' => 'Acak#12345',
                'source' => 'generated',
            ]],
        ];

        $html = $this->get('/admin/students/import/credentials');

        $this->assertStringContainsString('Password Awal Siswa', $html);
        $this->assertStringContainsString('Siswa Uji Kredensial', $html);
        $this->assertStringContainsString('siswa_uji', $html);
        $this->assertStringContainsString('Acak#12345', $html);
        $this->assertStringContainsString('Dibuat sistem', $html);
        $this->assertStringContainsString('/admin/students/import/credentials/download', $html);
    }

    public function testDownloadWithoutCredentialsReturns422(): void
    {
        try {
            $request = new Request(
                ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/students/import/credentials/download'],
                [],
                ['_csrf' => $this->csrf]
            );
            $this->router->dispatch($request);
            $this->fail('Unduhan tanpa kredensial seharusnya ditolak.');
        } catch (HttpException $e) {
            $this->assertSame(422, $e->statusCode);
        }
    }

    public function testAdminCanRevealStudentPasswordButTeacherRoleCannot(): void
    {
        $nis = 'NIS-' . bin2hex(random_bytes(3));
        $username = 'web_siswa_' . bin2hex(random_bytes(3));
        $password = 'Web#Siswa123';
        $repo = new StudentRepository($this->db);
        $id = $repo->create([
            'username' => $username,
            'email' => "{$username}@siswa.sch.id",
            'full_name' => 'Siswa Uji Tampil Password',
            'password' => $password,
            'is_active' => 1,
        ], [
            'student_number' => $nis,
            'nisn' => null,
            'class_id' => null,
            'gender' => 'M',
        ]);
        $userId = (int)$repo->find($id)['user_id'];

        try {
            $path = '/admin/students?search=' . urlencode($nis);
            $html = $this->get($path);
            $this->assertStringContainsString('Tampilkan password', $html);
            $this->assertStringContainsString('credential-reveal', $html);
            $this->assertStringContainsString('data-reveal-url="/admin/students/' . $id . '/reveal-password"', $html);
            $this->assertStringContainsString('id="credential-' . $id . '"', $html);

            $_SESSION['user']['role'] = 'teacher';
            $html = $this->get($path);
            $this->assertStringNotContainsString('credential-reveal', $html);
            $this->assertStringNotContainsString($password, $html);
        } finally {
            $_SESSION['user']['role'] = 'admin';
            $this->db->prepare('DELETE FROM users WHERE id = ?')->execute([$userId]);
        }
    }
}
