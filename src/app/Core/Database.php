<?php

namespace App\Core;

use PDO;
use PDOException;

/**
 * Quản lý kết nối PDO duy nhất (Singleton) tái sử dụng cấu hình từ config/database.php.
 */
class Database
{
    private static ?PDO $instance = null;

    public static function getConnection(): PDO
    {
        if (self::$instance !== null) {
            return self::$instance;
        }

        $localConfigPath = dirname(__DIR__, 2) . '/config/database.local.php';
        $localConfig = is_file($localConfigPath) ? require $localConfigPath : [];

        $host = getenv('DB_HOST') ?: ($localConfig['host'] ?? 'localhost');
        $dbname = getenv('DB_NAME') ?: ($localConfig['dbname'] ?? 'chuyennganh');
        $username = getenv('DB_USER') ?: ($localConfig['username'] ?? 'root');
        $password = getenv('DB_PASSWORD');
        if ($password === false) {
            $password = $localConfig['password'] ?? '';
        }

        try {
            self::$instance = new PDO(
                "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
                $username,
                $password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]
            );
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            die('Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình.');
        }

        return self::$instance;
    }
}
