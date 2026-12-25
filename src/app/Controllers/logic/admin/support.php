<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';

if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);

$pageHeading = 'Hỗ trợ khách hàng';
?>




