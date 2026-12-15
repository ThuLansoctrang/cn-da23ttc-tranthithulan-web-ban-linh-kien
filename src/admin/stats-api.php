<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/includes/stats_service.php';

if (empty($_SESSION['user_id']) || !in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Bạn không có quyền truy cập thống kê.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$role = (string)($_SESSION['role'] ?? '');
$allowedGroups = cs_stats_allowed_groups($role);

$group = trim($_GET['group'] ?? 'overview');
if (!in_array($group, $allowedGroups, true)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'error' => 'Nhóm thống kê này không thuộc quyền của bạn.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$sub = trim($_GET['sub'] ?? '');
$opts = [
    'preset'      => trim($_GET['preset'] ?? 'this_month'),
    'from'        => trim($_GET['from'] ?? ''),
    'to'          => trim($_GET['to'] ?? ''),
    'category_id' => (int)($_GET['category_id'] ?? 0),
    'status'      => trim($_GET['status'] ?? ''),
    'limit'       => (int)($_GET['limit'] ?? 10),
    'page'        => (int)($_GET['page'] ?? 1),
];

try {
    $data = cs_stats_query($conn, $group, $sub, $opts);
    echo json_encode(['ok' => true, 'data' => $data], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Không thể tải dữ liệu thống kê.'], JSON_UNESCAPED_UNICODE);
}
