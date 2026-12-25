<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/manager/includes/backup_service.php';

if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);

$role = (string)($_SESSION['role'] ?? 'manager');
$isAdmin = ($role === 'admin');
$actorName = (string)($_SESSION['full_name'] ?? $_SESSION['username'] ?? 'User');

// Handle file download
if (isset($_GET['download'])) {
    $id = trim($_GET['download']);
    $meta = cs_backup_load_meta();
    foreach ($meta['history'] as $item) {
        if ($item['id'] === $id && $item['status'] === 'success' && is_file($item['path'])) {
            header('Content-Description: File Transfer');
            header('Content-Type: application/octet-stream');
            header('Content-Disposition: attachment; filename="' . basename($item['path']) . '"');
            header('Content-Length: ' . filesize($item['path']));
            readfile($item['path']);
            exit;
        }
    }
    http_response_code(404);
    exit('Không tìm thấy file sao lưu.');
}

$flashSuccess = '';
$flashError = '';
$checkResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
        $flashError = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } else {
        $act = $_POST['act'] ?? '';
        if ($act === 'backup_now') {
            $res = cs_backup_run($conn, 'manual', $actorName);
            if ($res['ok']) {
                $flashSuccess = 'Sao lưu thành công: ' . $res['entry']['file'] . ' (' . number_format($res['entry']['size'] / 1024, 1) . ' KB)';
            } else {
                $flashError = $res['error'] ?? 'Sao lưu thất bại.';
            }
        } elseif ($act === 'check_dir') {
            $dirInput = trim($_POST['backup_dir'] ?? '');
            $create = !empty($_POST['create_if_missing']);
            $checkResult = cs_backup_validate_dir($dirInput, $create);
            if ($checkResult['ok']) {
                $freeGb = $checkResult['free_bytes'] !== null ? round($checkResult['free_bytes'] / (1024 ** 3), 2) . ' GB' : 'Không rõ';
                $flashSuccess = 'Đường dẫn hợp lệ và có quyền ghi. Dung lượng trống: ' . $freeGb;
            } else {
                $flashError = $checkResult['error'];
            }
        } elseif ($act === 'save_dir') {
            $dirInput = trim($_POST['backup_dir'] ?? '');
            $create = !empty($_POST['create_if_missing']);
            $check = cs_backup_validate_dir($dirInput, $create);
            if ($check['ok']) {
                $meta = cs_backup_load_meta();
                $meta['backup_dir'] = $check['path'];
                $meta['updated_at'] = date('Y-m-d H:i:s');
                $meta['updated_by'] = $actorName;
                cs_backup_save_meta($meta);
                $flashSuccess = 'Đã lưu cấu hình thư mục sao lưu mới: ' . $check['path'] . ' (các bản sao lưu cũ vẫn được giữ nguyên).';
            } else {
                $flashError = 'Không thể lưu cấu hình: ' . $check['error'];
            }
        }
    }
}

$meta = cs_backup_load_meta();
$history = $meta['history'] ?? [];
$latestOk = null;
foreach ($history as $h) {
    if (($h['status'] ?? '') === 'success') { $latestOk = $h; break; }
}

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$nextRun = new DateTimeImmutable('today ' . ($meta['schedule_time'] ?? '02:00'), new DateTimeZone('Asia/Ho_Chi_Minh'));
if ($nextRun <= $now) {
    $nextRun = $nextRun->modify('+1 day');
}

$pageHeading = 'Sao lưu dữ liệu';
?>





