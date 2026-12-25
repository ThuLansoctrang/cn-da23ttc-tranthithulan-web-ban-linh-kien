<?php

date_default_timezone_set('Asia/Ho_Chi_Minh');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$scriptDirectory = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
if (preg_match('~/(admin|auth|manager)$~', $scriptDirectory)) {
    $scriptDirectory = dirname($scriptDirectory);
}
$basePath = trim(str_replace('\\', '/', $scriptDirectory), '/');
define('APP_BASE_URL', $basePath === '' ? '/' : '/' . $basePath . '/');

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        return APP_BASE_URL . ltrim($path, '/');
    }
}

if (!function_exists('e')) {
    function e($value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

$localConfigPath = __DIR__ . '/database.local.php';
$localConfig = is_file($localConfigPath) ? require $localConfigPath : [];
$host = getenv('DB_HOST') ?: ($localConfig['host'] ?? 'localhost');
$dbname = getenv('DB_NAME') ?: ($localConfig['dbname'] ?? 'chuyennganh');
$username = getenv('DB_USER') ?: ($localConfig['username'] ?? 'root');
$password = getenv('DB_PASSWORD');
if ($password === false) {
    $password = $localConfig['password'] ?? '';
}

try {
    $conn = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $username,
        $password
    );

    $conn->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );

    $conn->setAttribute(
        PDO::ATTR_DEFAULT_FETCH_MODE,
        PDO::FETCH_ASSOC
    );

} catch (PDOException $e) {
    error_log('Database connection failed: ' . $e->getMessage());
    die("Không thể kết nối cơ sở dữ liệu. Vui lòng kiểm tra cấu hình.");
}

?>
