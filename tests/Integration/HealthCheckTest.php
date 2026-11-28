<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Core\Database;
use App\Core\Response;
use App\Controllers\HealthController;
use PDO;

final class HealthCheckTest extends TestCase
{
    protected function setUp(): void
    {
        $db = new PDO(
            'mysql:host=127.0.0.1;port=3306;dbname=smatalmuminofficial_test;charset=utf8mb4',
            'root',
            '',
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        Database::setConnection($db);
        Response::$exitOnSend = false;
    }

    protected function tearDown(): void
    {
        Database::resetConnection();
        Response::$exitOnSend = true;
        unset($_SESSION['user']);
    }

    public function testHealthCheckReturns200AndValidJson(): void
    {
        // Login tersimulasi agar detail pemeriksaan ikut terlihat.
        $_SESSION['user'] = ['id' => 1, 'role' => 'admin'];

        $controller = new HealthController();

        ob_start();
        try {
            $controller->check();
        } catch (\Exception $e) {
            $this->assertSame('EXIT_SIMULATED', $e->getMessage());
        }
        $output = ob_get_clean();

        $this->assertSame(200, Response::$lastStatusCode);
        $this->assertIsArray(Response::$lastJsonData);
        $this->assertSame('ok', Response::$lastJsonData['status']);
        $this->assertSame('connected', Response::$lastJsonData['checks']['database']);
        $this->assertSame('writable', Response::$lastJsonData['checks']['storage']['logs']);
    }

    /** Pengunjung anonim hanya melihat status ringkas tanpa detail sistem. */
    public function testHealthCheckMinimalForGuest(): void
    {
        unset($_SESSION['user']);

        $controller = new HealthController();

        ob_start();
        try {
            $controller->check();
        } catch (\Exception $e) {
            $this->assertSame('EXIT_SIMULATED', $e->getMessage());
        }
        ob_get_clean();

        $this->assertSame(200, Response::$lastStatusCode);
        $this->assertSame('ok', Response::$lastJsonData['status']);
        $this->assertArrayNotHasKey('app', Response::$lastJsonData);
        $this->assertArrayNotHasKey('checks', Response::$lastJsonData);
        $this->assertArrayHasKey('timestamp', Response::$lastJsonData);
    }
}
