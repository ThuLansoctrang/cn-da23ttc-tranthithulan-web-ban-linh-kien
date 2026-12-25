<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/includes/activity_logger.php';

if (!function_exists('e')) {  }
if (!function_exists('formatPrice')) { function formatPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; } }

require_roles($conn, ['admin', 'manager']);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$statusLabels = [
    'pending'   => 'Chờ xác nhận',
    'confirmed' => 'Đã xác nhận',
    'shipping'  => 'Đang giao',
    'completed' => 'Hoàn thành',
    'cancelled' => 'Đã hủy',
];
$statusCss = [
    'pending'   => 'status-pending',
    'confirmed' => 'status-confirmed',
    'shipping'  => 'status-shipping',
    'completed' => 'status-completed',
    'cancelled' => 'status-cancelled',
];

// Chuyển trạng thái hợp lệ
$allowedTransitions = [
    'pending'   => ['confirmed', 'cancelled'],
    'confirmed' => ['shipping',  'cancelled'],
    'shipping'  => ['completed'],
    'completed' => [],
    'cancelled' => [],
];

$msg = ''; $msgType = '';
$viewId = (int)($_GET['view'] ?? 0);

/* ══════════════════
   CẬP NHẬT TRẠNG THÁI
══════════════════ */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_tracking'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Phiên không hợp lệ.'; $msgType = 'danger';
    } else {
        $oid = (int)($_POST['order_id'] ?? 0);
        $provider = trim($_POST['shipping_provider'] ?? '');
        $trackingCode = trim($_POST['tracking_code'] ?? '');

        if ($oid <= 0 || $provider === '' || $trackingCode === '') {
            $msg = 'Vui lòng chọn đơn vị vận chuyển và nhập mã vận đơn.';
            $msgType = 'danger';
        } else {
            $oldTrackStmt = $conn->prepare("SELECT don_vi_van_chuyen, ma_van_don FROM don_hang WHERE ma_don_hang = ?");
            $oldTrackStmt->execute([$oid]);
            $oldTrack = $oldTrackStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            $updTrack = $conn->prepare("UPDATE don_hang SET don_vi_van_chuyen = ?, ma_van_don = ? WHERE ma_don_hang = ?");
            $updTrack->execute([$provider, $trackingCode, $oid]);
            log_activity($conn, 'update', 'don_hang', $oid, "Cập nhật vận chuyển đơn hàng #$oid", $oldTrack, [
                'don_vi_van_chuyen' => $provider,
                'ma_van_don' => $trackingCode,
            ]);
            $msg = "Đã lưu thông tin vận chuyển cho đơn hàng #$oid.";
            $msgType = 'success';
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Phiên không hợp lệ.'; $msgType = 'danger';
    } else {
        $orderId   = (int)$_POST['order_id'];
        $newStatus = $_POST['new_status'] ?? '';

        // Lấy trạng thái hiện tại
        $cur = $conn->prepare("SELECT trang_thai AS status FROM don_hang WHERE ma_don_hang=?");
        $cur->execute([$orderId]);
        $curRow = $cur->fetch();

        if (!$curRow) {
            $msg = 'Không tìm thấy đơn hàng.'; $msgType = 'danger';
        } elseif (!in_array($newStatus, $allowedTransitions[$curRow['status']] ?? [])) {
            $msg = 'Không thể chuyển sang trạng thái này.'; $msgType = 'danger';
        } else {
            try {
                $conn->beginTransaction();

                // Nếu hủy đơn → hoàn tồn kho (chỉ khi đã qua confirmed/shipping)
                if ($newStatus === 'cancelled' && in_array($curRow['status'], ['confirmed','shipping'])) {
                    $details = $conn->prepare("SELECT ma_san_pham AS product_id, so_luong AS quantity FROM chi_tiet_don_hang WHERE ma_don_hang=?");
                    $details->execute([$orderId]);
                    $restoreStmt = $conn->prepare("UPDATE san_pham SET so_luong = so_luong + ? WHERE ma_san_pham=?");
                    foreach ($details->fetchAll() as $d) {
                        $restoreStmt->execute([$d['quantity'], $d['product_id']]);
                    }
                }

                $conn->prepare("UPDATE don_hang SET trang_thai=? WHERE ma_don_hang=?")->execute([$newStatus, $orderId]);
                require_once dirname(__DIR__, 4) . '/includes/notification.php';
                try {
                    notify_order_status($conn, $orderId, (string)$curRow['status'], (string)$newStatus);
                } catch (\Throwable $notiErr) {
                    error_log('notify_order_status: ' . $notiErr->getMessage());
                }
                $oldLabel = $statusLabels[$curRow['status']] ?? $curRow['status'];
                $newLabel = $statusLabels[$newStatus] ?? $newStatus;
                log_activity(
                    $conn,
                    'status_update',
                    'don_hang',
                    $orderId,
                    "Cập nhật trạng thái đơn hàng #$orderId: $oldLabel → $newLabel",
                    ['trang_thai' => $curRow['status']],
                    ['trang_thai' => $newStatus]
                );
                $conn->commit();

                $msg = 'Đã cập nhật trạng thái đơn hàng #' . $orderId . '.';
                $msgType = 'success';
                $viewId = $orderId;
            } catch (\Throwable $ex) {
                $conn->rollBack();
                error_log($ex->getMessage());
                $msg = 'Lỗi khi cập nhật. Vui lòng thử lại.'; $msgType = 'danger';
            }
        }
    }
}

/* ══════════════════
   XEM CHI TIẾT ĐƠN
══════════════════ */
$viewOrder = null; $orderDetails = [];
if ($viewId > 0) {
    $s = $conn->prepare("SELECT ma_don_hang AS order_id, ma_nguoi_dung AS user_id, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status, ten_nguoi_nhan AS shipping_name, so_dien_thoai_nhan AS shipping_phone, dia_chi_giao_hang AS shipping_address, ghi_chu AS note, ngay_giao_du_kien_tu AS estimated_delivery_start, ngay_giao_du_kien_den AS estimated_delivery_end, ma_van_don AS tracking_code, don_vi_van_chuyen AS shipping_provider, duong_dan_theo_doi AS tracking_url FROM don_hang WHERE ma_don_hang=?");
    $s->execute([$viewId]);
    $viewOrder = $s->fetch();

    if ($viewOrder) {
        $d = $conn->prepare(
            "SELECT od.ma_chi_tiet_don_hang AS order_detail_id, od.ma_don_hang AS order_id, od.ma_san_pham AS product_id, od.so_luong AS quantity, od.don_gia AS price, p.ten_san_pham AS product_name,
                    (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham=od.ma_san_pham AND pi.anh_chinh=1 LIMIT 1) AS thumb
             FROM chi_tiet_don_hang od
             JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham
             WHERE od.ma_don_hang=?
             ORDER BY od.ma_chi_tiet_don_hang"
        );
        $d->execute([$viewId]);
        $orderDetails = $d->fetchAll();
    }
}

/* ══════════════════
   DANH SÁCH ĐƠN
══════════════════ */
$perPage = 15;
$page    = max(1, (int)($_GET['page'] ?? 1));
$statusFilter = $_GET['status'] ?? '';
$search  = trim($_GET['q'] ?? '');

$where  = '1=1'; $params = [];
if ($statusFilter !== '') { $where .= ' AND trang_thai=?'; $params[] = $statusFilter; }
if ($search !== '') { $where .= ' AND (ten_nguoi_nhan LIKE ? OR so_dien_thoai_nhan LIKE ? OR ma_don_hang LIKE ?)';
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }

$countStmt = $conn->prepare("SELECT COUNT(*) FROM don_hang WHERE $where");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$listStmt = $conn->prepare(
    "SELECT ma_don_hang AS order_id, ma_nguoi_dung AS user_id, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status, ten_nguoi_nhan AS shipping_name, so_dien_thoai_nhan AS shipping_phone, dia_chi_giao_hang AS shipping_address
     FROM don_hang WHERE $where
     ORDER BY ma_don_hang DESC
     LIMIT $perPage OFFSET $offset"
);
$listStmt->execute($params);
$orders = $listStmt->fetchAll();
?>




