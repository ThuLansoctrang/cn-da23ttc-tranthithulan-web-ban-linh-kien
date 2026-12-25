<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/config/database.php';

function notiOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId || $userId < 1) {
    notiOut(['ok' => false, 'error' => 'Vui lòng đăng nhập.'], 401);
}

$action = $_REQUEST['action'] ?? 'list';

try {
    if ($action === 'list' || $action === 'count') {
        $cnt = $conn->prepare("SELECT COUNT(*) FROM thong_bao WHERE ma_nguoi_dung = ? AND da_doc = 0");
        $cnt->execute([$userId]);
        $unread = (int)$cnt->fetchColumn();
        if ($action === 'count') {
            notiOut(['ok' => true, 'unread' => $unread]);
        }
        $st = $conn->prepare("
            SELECT ma_thong_bao AS id, ma_don_hang AS order_id, loai_thong_bao AS type, tieu_de AS title,
                   noi_dung AS content, duong_dan AS link, da_doc AS is_read, ngay_tao AS created_at
            FROM thong_bao
            WHERE ma_nguoi_dung = ?
            ORDER BY ngay_tao DESC, ma_thong_bao DESC
            LIMIT 20
        ");
        $st->execute([$userId]);
        notiOut(['ok' => true, 'unread' => $unread, 'items' => $st->fetchAll(PDO::FETCH_ASSOC)]);
    }

    // Thao tác ghi: yêu cầu POST + CSRF
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        notiOut(['ok' => false, 'error' => 'Phương thức không hợp lệ.'], 405);
    }
    $token = $_POST['csrf_token'] ?? '';
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        notiOut(['ok' => false, 'error' => 'Phiên làm việc không hợp lệ.'], 403);
    }

    if ($action === 'mark_read') {
        $id = (int)($_POST['id'] ?? 0);
        // Điều kiện ma_nguoi_dung đảm bảo quyền sở hữu
        $conn->prepare("UPDATE thong_bao SET da_doc = 1 WHERE ma_thong_bao = ? AND ma_nguoi_dung = ?")
             ->execute([$id, $userId]);
        notiOut(['ok' => true]);
    }

    if ($action === 'mark_all_read') {
        $conn->prepare("UPDATE thong_bao SET da_doc = 1 WHERE ma_nguoi_dung = ? AND da_doc = 0")
             ->execute([$userId]);
        notiOut(['ok' => true]);
    }

    notiOut(['ok' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
} catch (Throwable $e) {
    error_log('notifications-api: ' . $e->getMessage());
    notiOut(['ok' => false, 'error' => 'Lỗi hệ thống thông báo.'], 500);
}
