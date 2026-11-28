<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Router;
use App\Core\Request;
use App\Core\HttpException;

final class RouterTest extends TestCase
{
    public function testMatchesSimpleGetRoute(): void
    {
        $router = new Router();
        $called = false;

        $router->get('/test', function (Request $req) use (&$called) {
            $called = true;
            return 'OK';
        });

        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/test']);
        $result = $router->dispatch($request);

        $this->assertTrue($called);
        $this->assertSame('OK', $result);
    }

    public function testExtractsRouteParameters(): void
    {
        $router = new Router();
        $capturedId = null;

        $router->get('/student/exam/{sessionId}', function (Request $req, string $sessionId) use (&$capturedId) {
            $capturedId = $sessionId;
        });

        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/student/exam/42']);
        $router->dispatch($request);

        $this->assertSame('42', $capturedId);
    }

    public function testThrows404OnUnregisteredRoute(): void
    {
        $router = new Router();
        $router->get('/home', fn() => 'OK');

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(404);

        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/nonexistent']);
        $router->dispatch($request);
    }

    public function testExecutesRouteMiddleware(): void
    {
        $router = new Router();
        $middlewareRan = false;

        $customMiddleware = function (Request $req) use (&$middlewareRan) {
            $middlewareRan = true;
        };

        $router->get('/protected', fn() => 'SECRET', [$customMiddleware]);

        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/protected']);
        $router->dispatch($request);

        $this->assertTrue($middlewareRan);
    }

    public function testRouteGroupsWithPrefix(): void
    {
        $router = new Router();
        $called = false;

        $router->group(['prefix' => '/api/v1'], function (Router $r) use (&$called) {
            $r->get('/status', function () use (&$called) {
                $called = true;
                return 'STATUS_OK';
            });
        });

        $request = new Request(['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/api/v1/status']);
        $result = $router->dispatch($request);

        $this->assertTrue($called);
        $this->assertSame('STATUS_OK', $result);
    }
}

