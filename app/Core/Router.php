<?php
namespace App\Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void { $this->add('GET', $path, $handler); }
    public function post(string $path, array $handler): void { $this->add('POST', $path, $handler); }

    private function add(string $method, string $path, array $handler): void
    {
        $path = '/' . trim($path, '/');
        if ($path !== '/') $path = rtrim($path, '/');
        $this->routes[$method][$path] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $base = parse_url($_ENV['APP_URL'] ?? '', PHP_URL_PATH) ?: '';
        if ($base && str_starts_with($uri, $base)) $uri = substr($uri, strlen($base)) ?: '/';
        $path = '/' . trim($uri, '/');
        if ($path !== '/') $path = rtrim($path, '/');
        $handler = $this->routes[$method][$path] ?? null;
        if (!$handler) {
            http_response_code(404);
            echo \App\Core\View::render('errors/404', ['title' => 'Page not found']);
            return;
        }
        [$controller, $action] = $handler;
        (new $controller())->$action();
    }
}
