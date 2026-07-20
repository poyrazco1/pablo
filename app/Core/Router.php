<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Router — Basit yol eşleştirici.
 * Rotalar: get('/dashboard', [DashboardController::class, 'index'])
 * Dinamik parametre: '/lesson/{id}' -> method($id)
 * Middleware: 'auth', 'admin', 'guest'
 */
final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler, array $middleware = []): void
    {
        $this->add('GET', $path, $handler, $middleware);
    }

    public function post(string $path, array $handler, array $middleware = []): void
    {
        $this->add('POST', $path, $handler, $middleware);
    }

    public function any(array $methods, string $path, array $handler, array $middleware = []): void
    {
        foreach ($methods as $m) {
            $this->add(strtoupper($m), $path, $handler, $middleware);
        }
    }

    private function add(string $method, string $path, array $handler, array $middleware): void
    {
        $this->routes[] = [
            'method'     => $method,
            'path'       => $path,
            'handler'    => $handler,
            'middleware' => $middleware,
            'regex'      => $this->compile($path),
        ];
    }

    private function compile(string $path): string
    {
        $pattern = preg_replace('/\{([a-zA-Z_]+)\}/', '(?P<$1>[^/]+)', $path);
        return '#^' . $pattern . '/?$#';
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = '/' . trim(parse_url($uri, PHP_URL_PATH) ?? '/', '/');
        $method = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $uri, $matches)) {
                $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);

                foreach ($route['middleware'] as $mw) {
                    Middleware::run($mw);
                }

                [$class, $action] = $route['handler'];
                $controller = new $class();
                echo $controller->$action(...array_values($params));
                return;
            }
        }

        // 404
        http_response_code(404);
        $controller = new \App\Controllers\ErrorController();
        echo $controller->notFound();
    }

    public function routes(): array
    {
        return $this->routes;
    }
}
