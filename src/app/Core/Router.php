<?php

namespace App\Core;

/**
 * Router ánh xạ HTTP method + URI tới Controller@method, hỗ trợ base path thư mục con.
 */
class Router
{
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function any(string $path, array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
        $this->addRoute('POST', $path, $handler);
    }

    private function addRoute(string $method, string $path, array $handler): void
    {
        $normalized = '/' . trim($path, '/');
        $this->routes[$method][$normalized] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($path, $scriptDir)) {
            $path = substr($path, strlen($scriptDir)) ?: '/';
        }

        $normalized = '/' . trim($path, '/');
        $method = strtoupper($method);

        $handler = $this->routes[$method][$normalized] ?? null;
        if ($handler === null) {
            foreach ($this->routes as $registeredMethod => $map) {
                if ($registeredMethod !== $method && isset($map[$normalized])) {
                    http_response_code(405);
                    echo '405 Method Not Allowed';
                    return;
                }
            }
            http_response_code(404);
            echo '404 Not Found';
            return;
        }

        [$controllerClass, $action] = $handler;
        $controller = new $controllerClass();
        $controller->$action();
    }
}
