<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Controllers\Admin\StudentController;
use App\Core\Router;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

/**
 * Menjaga agar setiap rute yang menunjuk controller benar-benar punya
 * method-nya. Regresi nyata: /admin/students/import/template sempat
 * menunjuk StudentController::downloadTemplate yang sudah terhapus,
 * sehingga tombol unduh template berakhir 500.
 */
final class RouteHandlerResolutionTest extends TestCase
{
    /** @return array<int, array<string, mixed>> */
    private function routes(): array
    {
        $router = new Router();
        require dirname(__DIR__, 2) . '/routes/web.php';

        $property = new ReflectionProperty(Router::class, 'routes');
        $property->setAccessible(true);

        return $property->getValue($router);
    }

    public function testEveryControllerRouteHandlerResolves(): void
    {
        $missing = [];

        foreach ($this->routes() as $route) {
            $handler = $route['handler'] ?? null;
            if (!is_array($handler) || count($handler) !== 2) {
                continue;
            }

            [$class, $method] = $handler;
            if (!is_string($class) || !is_string($method)) {
                continue;
            }

            if (!class_exists($class)) {
                $missing[] = "{$route['path']} -> class {$class} tidak ditemukan";
                continue;
            }

            if (!method_exists($class, $method)) {
                $missing[] = "{$route['path']} -> {$class}::{$method} tidak ditemukan";
            }
        }

        $this->assertSame([], $missing, "Handler rute tidak ditemukan:\n" . implode("\n", $missing));
    }

    public function testStudentImportTemplateRouteResolvesToExistingAction(): void
    {
        $this->assertTrue(
            method_exists(StudentController::class, 'downloadTemplate'),
            'StudentController::downloadTemplate hilang; tombol unduh template import siswa akan 500.'
        );

        $route = null;
        foreach ($this->routes() as $candidate) {
            if (($candidate['path'] ?? null) === '/admin/students/import/template'
                && ($candidate['method'] ?? null) === 'GET') {
                $route = $candidate;
                break;
            }
        }

        $this->assertNotNull($route, 'Rute GET /admin/students/import/template tidak terdaftar.');
        $this->assertSame(
            [StudentController::class, 'downloadTemplate'],
            $route['handler']
        );
    }
}
