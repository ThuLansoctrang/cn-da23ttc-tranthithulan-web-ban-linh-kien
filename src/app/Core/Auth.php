<?php

namespace App\Core;

/**
 * Helper kiểm tra đăng nhập và phân quyền người dùng dựa trên session.
 */
class Auth
{
    public static function userId(): ?int
    {
        $id = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
        return ($id && $id > 0) ? (int)$id : null;
    }

    public static function role(): string
    {
        return strtolower(trim((string)($_SESSION['role'] ?? '')));
    }

    public static function requireLogin(string $redirectAfter = ''): int
    {
        $userId = self::userId();
        if ($userId === null) {
            if ($redirectAfter !== '') {
                $_SESSION['redirect_after_login'] = $redirectAfter;
            }
            header('Location: auth/login.php');
            exit;
        }
        return $userId;
    }

    public static function requireRole(string $requiredRole): void
    {
        self::requireLogin();
        if (self::role() !== strtolower($requiredRole)) {
            http_response_code(403);
            echo '403 Forbidden';
            exit;
        }
    }
}
