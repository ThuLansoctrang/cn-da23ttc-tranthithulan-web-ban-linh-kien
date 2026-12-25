<?php

namespace App\Core;

/**
 * Base Controller hỗ trợ render View, trả JSON, redirect và kiểm tra CSRF.
 */
abstract class Controller
{
    protected function view(string $viewPath, array $data = [], ?string $layout = 'main'): void
    {
        extract($data, EXTR_SKIP);
        $viewsDir = dirname(__DIR__) . '/Views/';
        $contentFile = $viewsDir . ltrim($viewPath, '/') . '.php';

        if (!is_file($contentFile)) {
            http_response_code(500);
            echo 'View not found: ' . htmlspecialchars($viewPath, ENT_QUOTES, 'UTF-8');
            return;
        }

        if ($layout !== null) {
            $layoutFile = $viewsDir . 'layouts/' . $layout . '.php';
            if (is_file($layoutFile)) {
                require $layoutFile;
                return;
            }
        }

        require $contentFile;
    }

    protected function json(array $payload, int $statusCode = 200): void
    {
        http_response_code($statusCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
        exit;
    }

    protected function redirect(string $url): void
    {
        header('Location: ' . $url);
        exit;
    }

    protected function verifyCsrf(?string $token): bool
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        return $sessionToken !== '' && is_string($token) && hash_equals($sessionToken, $token);
    }
}
