<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use PDO;
use PHPUnit\Framework\TestCase;

final class PublicNavigationTest extends TestCase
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

        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        unset($_SESSION['user'], $_SESSION['_csrf']);

        Response::$exitOnSend = false;
        Response::$lastRedirect = null;
        Response::$lastStatusCode = null;

        $this->router = new Router();
        $router = $this->router;
        require dirname(__DIR__, 2) . '/routes/web.php';
    }

    protected function tearDown(): void
    {
        unset($_SESSION['user'], $_SESSION['_csrf']);
        Response::$exitOnSend = true;
        Response::$lastRedirect = null;
        Response::$lastStatusCode = null;
        Database::resetConnection();
    }

    private function dispatch(string $path): string
    {
        $request = new Request(
            [
                'REQUEST_METHOD' => 'GET',
                'REQUEST_URI' => $path,
                'SCRIPT_NAME' => '/index.php',
                'HTTP_HOST' => 'localhost',
            ],
            [],
            []
        );

        ob_start();
        $this->router->dispatch($request);

        return (string)ob_get_clean();
    }

    public function testHeaderGroupsProgramLinksIntoAcademicMenu(): void
    {
        $html = $this->dispatch('/');

        $this->assertStringContainsString('nav-drop-trigger', $html);
        $this->assertStringContainsString('>Akademik', $html);
        $this->assertStringContainsString('Prestasi', $html);
        $this->assertStringContainsString("Tasmi&#039; Al-Qur&#039;an", $html);
        $this->assertStringContainsString('CBT - Ujian Berbasis Komputer', $html);
    }

    public function testMobileDrawerShowsAcademicGroupHeading(): void
    {
        $html = $this->dispatch('/');

        $this->assertStringContainsString('drawer-group-title', $html);
        $this->assertStringContainsString('Navigasi seluler', $html);
    }
}
