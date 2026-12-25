<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/admin/includes/stats_service.php';

if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);

$role = (string)($_SESSION['role'] ?? 'manager');
$allowedGroups = cs_stats_allowed_groups($role);
$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = $role === 'manager' ? 'Báo cáo kinh doanh' : 'Thống kê & Báo cáo';
?>





