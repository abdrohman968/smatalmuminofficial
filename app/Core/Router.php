<?php

declare(strict_types=1);

namespace App\Core;

use ReflectionClass;
use ReflectionMethod;
use Throwable;

final class Router
{
    private array $routes = [];
    private array $groupStack = [];

    public function get(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->map('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, callable|array $handler, array $middlewares = []): void
    {
        $this->map('POST', $path, $handler, $middlewares);
    }

    public function group(array $attributes, callable $callback): void
    {
        $this->groupStack[] = $attributes;
        $callback($this);
        array_pop($this->groupStack);
    }

    private function map(string $method, string $path, callable|array $handler, array $middlewares = []): void
    {
        $prefix = '';
        $groupMiddlewares = [];

        foreach ($this->groupStack as $group) {
            if (isset($group['prefix'])) {
                $prefix .= '/' . trim((string)$group['prefix'], '/');
            }
            if (isset($group['middleware'])) {
                $groupMws = is_array($group['middleware']) ? $group['middleware'] : [$group['middleware']];
                $groupMiddlewares = array_merge($groupMiddlewares, $groupMws);
            }
        }

        $fullPath = '/' . trim($prefix . '/' . trim($path, '/'), '/');
        if ($fullPath !== '/') {
            $fullPath = rtrim($fullPath, '/');
        }

        $mergedMiddlewares = array_merge($groupMiddlewares, $middlewares);

        $pattern = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static fn($m) => '(?P<' . $m[1] . '>[^/]+)', $fullPath);
        $regex = '#^' . $pattern . '/?$#';

        $this->routes[] = [
            'method' => $method,
            'regex' => $regex,
            'handler' => $handler,
            'middlewares' => $mergedMiddlewares,
            'path' => $fullPath,
        ];
    }

    public function dispatch(Request $request): mixed
    {
        $requestMethod = $request->method();
        $requestPath = $request->path();

        // HEAD diperlakukan sebagai GET: pemantau uptime/CDN sering mengirim
        // HEAD, dan membalas 404 untuk rute yang justru 200 pada GET akan
        // membuat laporan pemantauan palsu.
        $routeMethod = $requestMethod === 'HEAD' ? 'GET' : $requestMethod;

        foreach ($this->routes as $route) {
            if ($route['method'] !== $routeMethod) {
                continue;
            }

            if (preg_match($route['regex'], $requestPath, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                // CSRF global: setiap POST wajib membawa token sesi yang
                // valid. Verifikasi di controller tidak berubah (idempoten);
                // ini lapisan cadangan untuk rute baru yang keliru memanggil
                // Csrf::verify. Semua alur ujian API mengirim header
                // X-CSRF-TOKEN sehingga tetap lolos.
                if ($requestMethod === 'POST') {
                    Csrf::verify($request->csrfToken());
                }

                // Jalankan rantai middleware sebelum handler
                foreach ($route['middlewares'] as $middleware) {
                    $this->executeMiddleware($middleware, $request);
                }

                return $this->invokeHandler($route['handler'], $request, array_values($params));
            }
        }

        throw new HttpException(404, 'Halaman tidak ditemukan.');
    }

    private function executeMiddleware(callable|string $middleware, Request $request): void
    {
        if (is_callable($middleware)) {
            $middleware($request);
            return;
        }

        if (is_string($middleware)) {
            // Parameterized middleware seperti role:admin,teacher
            $name = $middleware;
            $args = [];
            if (str_contains($middleware, ':')) {
                [$name, $argString] = explode(':', $middleware, 2);
                $args = explode(',', $argString);
            }

            switch ($name) {
                case 'auth':
                    Auth::requireLogin();
                    break;
                case 'role':
                    Auth::requireRole(...$args);
                    break;
                case 'csrf':
                    Csrf::verify($request->csrfToken());
                    break;
                default:
                    if (class_exists($name)) {
                        $instance = new $name();
                        if (is_callable($instance)) {
                            $instance($request, ...$args);
                            return;
                        }
                    }
                    throw new HttpException(500, "Middleware [{$name}] tidak dikenali.");
            }
        }
    }

    private function invokeHandler(callable|array $handler, Request $request, array $params): mixed
    {
        if (is_callable($handler)) {
            return $handler($request, ...$params);
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = $this->resolveClass($class);
            return $controller->$method($request, ...$params);
        }

        throw new HttpException(500, 'Handler rute tidak valid.');
    }

    /**
     * Resolusi controller secara lazy dengan dependency injection sederhana.
     */
    private function resolveClass(string $class): object
    {
        $reflector = new ReflectionClass($class);
        $constructor = $reflector->getConstructor();

        if ($constructor === null || $constructor->getNumberOfParameters() === 0) {
            return new $class();
        }

        $dependencies = [];
        foreach ($constructor->getParameters() as $param) {
            $type = $param->getType();
            if ($type && !$type->isBuiltin()) {
                $typeName = $type->getName();
                if ($typeName === \PDO::class) {
                    $dependencies[] = Database::connection();
                } else {
                    $dependencies[] = $this->resolveClass($typeName);
                }
            } elseif ($param->isDefaultValueAvailable()) {
                $dependencies[] = $param->getDefaultValue();
            } else {
                throw new HttpException(500, "Tidak dapat menginisialisasi ketergantungan [{$param->getName()}] untuk [{$class}].");
            }
        }

        return $reflector->newInstanceArgs($dependencies);
    }
}
