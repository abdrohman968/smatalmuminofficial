<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use PDO;
use PHPUnit\Framework\TestCase;

final class ClassWebRoutesTest extends TestCase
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

    public function testDeleteClassBlockedWhenHasDependencies(): void
    {
        $name = 'X-DEP-' . bin2hex(random_bytes(2));
        $this->db->prepare('INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$name, '2026/2027', 10]);
        $classId = (int)$this->db->lastInsertId();
        $examId = (int)$this->db->query('SELECT id FROM exams LIMIT 1')->fetchColumn();
        $this->db->prepare('INSERT INTO exam_classes (exam_id, class_id) VALUES (?, ?)')->execute([$examId, $classId]);

        try {
            $request = new Request(
                ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => "/admin/classes/{$classId}/delete"],
                [],
                ['_csrf' => $this->csrf]
            );
            try {
                $this->dispatch($request);
                $this->fail('Hapus kelas dengan dependensi harus ditolak.');
            } catch (HttpException $e) {
                $this->assertSame(422, $e->statusCode);
                $this->assertStringContainsString('penugasan ujian', $e->getMessage());
                $this->assertStringContainsString('Nonaktifkan', $e->getMessage());
            }

            $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM classes WHERE id = {$classId}")->fetchColumn());
            $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM exam_classes WHERE exam_id = {$examId} AND class_id = {$classId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM exam_classes WHERE exam_id = ? AND class_id = ?')->execute([$examId, $classId]);
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        }
    }

    public function testDeleteClassSucceedsWithoutDependencies(): void
    {
        $name = 'X-DEL-' . bin2hex(random_bytes(2));
        $this->db->prepare('INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$name, '2026/2027', 10]);
        $classId = (int)$this->db->lastInsertId();

        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => "/admin/classes/{$classId}/delete"],
            [],
            ['_csrf' => $this->csrf]
        );
        $this->dispatch($request);

        $this->assertStringContainsString('/admin/classes?success=', (string)Response::$lastRedirect);
        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM classes WHERE id = {$classId}")->fetchColumn());
    }

    public function testToggleStatusStillWorks(): void
    {
        $name = 'X-TOG-' . bin2hex(random_bytes(2));
        $this->db->prepare('INSERT INTO classes (name, academic_year, grade_level, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$name, '2026/2027', 10]);
        $classId = (int)$this->db->lastInsertId();

        try {
            $request = new Request(
                ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => "/admin/classes/{$classId}/toggle"],
                [],
                ['_csrf' => $this->csrf]
            );
            $this->dispatch($request);
            $this->assertSame(0, (int)$this->db->query("SELECT is_active FROM classes WHERE id = {$classId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM classes WHERE id = ?')->execute([$classId]);
        }
    }
}
