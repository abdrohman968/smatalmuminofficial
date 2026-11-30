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

final class SubjectWebRoutesTest extends TestCase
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

    public function testDeleteSubjectBlockedWhenHasDependencies(): void
    {
        $code = 'SUB-' . strtoupper(bin2hex(random_bytes(2)));
        $this->db->prepare('INSERT INTO subjects (code, name, curriculum_group, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$code, 'Mapel Uji Dependensi', 'dinas']);
        $subjectId = (int)$this->db->lastInsertId();
        $exam = $this->db->query('SELECT id, subject_id FROM exams LIMIT 1')->fetch(PDO::FETCH_ASSOC);
        $this->assertNotFalse($exam);
        $examId = (int)$exam['id'];
        $originalSubjectId = (int)$exam['subject_id'];
        $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$subjectId, $examId]);

        try {
            $request = new Request(
                ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => "/admin/subjects/{$subjectId}/delete"],
                [],
                ['_csrf' => $this->csrf]
            );
            try {
                $this->dispatch($request);
                $this->fail('Hapus mapel dengan dependensi harus ditolak.');
            } catch (HttpException $e) {
                $this->assertSame(422, $e->statusCode);
                $this->assertStringContainsString('jadwal ujian', $e->getMessage());
                $this->assertStringContainsString('Nonaktifkan', $e->getMessage());
            }

            $this->assertSame(1, (int)$this->db->query("SELECT COUNT(*) FROM subjects WHERE id = {$subjectId}")->fetchColumn());
            $this->assertSame($subjectId, (int)$this->db->query("SELECT subject_id FROM exams WHERE id = {$examId}")->fetchColumn());
        } finally {
            $this->db->prepare('UPDATE exams SET subject_id = ? WHERE id = ?')->execute([$originalSubjectId, $examId]);
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
    }

    public function testDeleteSubjectSucceedsWithoutDependencies(): void
    {
        $code = 'SUB-' . strtoupper(bin2hex(random_bytes(2)));
        $this->db->prepare('INSERT INTO subjects (code, name, curriculum_group, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$code, 'Mapel Uji Hapus', 'dinas']);
        $subjectId = (int)$this->db->lastInsertId();

        $request = new Request(
            ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => "/admin/subjects/{$subjectId}/delete"],
            [],
            ['_csrf' => $this->csrf]
        );
        $this->dispatch($request);

        $this->assertStringContainsString('/admin/subjects?success=', (string)Response::$lastRedirect);
        $this->assertSame(0, (int)$this->db->query("SELECT COUNT(*) FROM subjects WHERE id = {$subjectId}")->fetchColumn());
    }

    public function testToggleStatusStillWorks(): void
    {
        $code = 'SUB-' . strtoupper(bin2hex(random_bytes(2)));
        $this->db->prepare('INSERT INTO subjects (code, name, curriculum_group, is_active) VALUES (?, ?, ?, 1)')
            ->execute([$code, 'Mapel Uji Toggle', 'dinas']);
        $subjectId = (int)$this->db->lastInsertId();

        try {
            $request = new Request(
                ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => "/admin/subjects/{$subjectId}/toggle"],
                [],
                ['_csrf' => $this->csrf]
            );
            $this->dispatch($request);
            $this->assertSame(0, (int)$this->db->query("SELECT is_active FROM subjects WHERE id = {$subjectId}")->fetchColumn());
        } finally {
            $this->db->prepare('DELETE FROM subjects WHERE id = ?')->execute([$subjectId]);
        }
    }
}
