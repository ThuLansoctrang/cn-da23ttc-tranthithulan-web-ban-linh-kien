<?php
session_start();
require_once __DIR__ . '/config/database.php';
$paymentConfig = require __DIR__ . '/config/payment.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Method Not Allowed']);
    exit;
}

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Vui lòng đăng nhập.']);
    exit;
}

if (!isPaymentDemoMode($paymentConfig)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Chức năng mô phỏng chỉ khả dụng trong môi trường Demo.']);
    exit;
}

if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Phiên làm việc không hợp lệ.']);
    exit;
}

$token = trim((string)($_POST['token'] ?? ''));
$sessionData = $_SESSION['pending_qr_payment'][$token] ?? null;

if (!$sessionData || (int)$sessionData['user_id'] !== (int)$_SESSION['user_id']) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Phiên thanh toán không tồn tại hoặc không thuộc tài khoản của bạn.']);
    exit;
}

if (!empty($sessionData['used'])) {
    echo json_encode([
        'ok' => true,
        'order_id' => (int)($sessionData['order_id'] ?? 0),
        'message' => 'Thanh toán đã được xác nhận trước đó.',
    ]);
    exit;
}

if (time() > (int)$sessionData['expires_at']) {
    http_response_code(410);
    echo json_encode(['ok' => false, 'message' => 'Phiên thanh toán đã hết hạn. Vui lòng đặt lại đơn hàng.']);
    exit;
}

$userId = (int)$_SESSION['user_id'];
$cartId = (int)$sessionData['cart_id'];

try {
    $conn->beginTransaction();

    // Khóa giỏ hàng để tránh tạo đơn trùng khi người dùng bấm xác nhận nhiều lần
    $cartLock = $conn->prepare(
        "SELECT ma_gio_hang FROM gio_hang WHERE ma_gio_hang = ? AND ma_nguoi_dung = ? AND trang_thai = 'active' LIMIT 1 FOR UPDATE"
    );
    $cartLock->execute([$cartId, $userId]);
    if (!$cartLock->fetchColumn()) {
        throw new RuntimeException('Giỏ hàng đã được xử lý hoặc không còn hợp lệ.');
    }

    $orderStmt = $conn->prepare(
        "INSERT INTO don_hang
            (ma_nguoi_dung, ngay_dat_hang, tong_tien, trang_thai,
             ten_nguoi_nhan, so_dien_thoai_nhan, dia_chi_giao_hang, ghi_chu,
             ngay_giao_du_kien_tu, ngay_giao_du_kien_den)
         VALUES
            (?, NOW(), ?, 'pending', ?, ?, ?, ?, ?, ?)"
    );
    $orderStmt->execute([
        $userId,
        (float)$sessionData['total_amount'],
        $sessionData['shipping_name'],
        $sessionData['shipping_phone'],
        $sessionData['shipping_address'],
        $sessionData['note'],
        $sessionData['est_start'],
        $sessionData['est_end'],
    ]);
    $orderId = (int)$conn->lastInsertId();

    $detailStmt = $conn->prepare(
        "INSERT INTO chi_tiet_don_hang (ma_don_hang, ma_san_pham, so_luong, don_gia) VALUES (?, ?, ?, ?)"
    );
    $stockStmt = $conn->prepare(
        "UPDATE san_pham SET so_luong = so_luong - ? WHERE ma_san_pham = ? AND so_luong >= ? AND trang_thai = 'active'"
    );

    if (empty($sessionData['items']) || !is_array($sessionData['items'])) {
        throw new RuntimeException('Không có sản phẩm trong phiên thanh toán.');
    }

    foreach ($sessionData['items'] as $item) {
        $pid = (int)$item['product_id'];
        $qty = (int)$item['cart_quantity'];
        $price = (float)$item['price'];
        $stockStmt->execute([$qty, $pid, $qty]);
        if ($stockStmt->rowCount() === 0) {
            throw new RuntimeException('Sản phẩm không đủ tồn kho.');
        }
        $detailStmt->execute([$orderId, $pid, $qty, $price]);
    }

    $demoTxCode = 'DEMO-' . $orderId . '-' . time();
    $demoPayload = json_encode([
        'source' => 'demo_simulation',
        'order_id' => $orderId,
        'payment_code' => $sessionData['payment_code'],
        'amount' => (float)$sessionData['total_amount'],
        'confirmed_by_user_id' => $userId,
        'confirmed_at' => date('c'),
    ], JSON_UNESCAPED_UNICODE);

    $payStmt = $conn->prepare(
        "INSERT INTO thanh_toan (ma_don_hang, phuong_thuc_thanh_toan, so_tien, trang_thai_thanh_toan, ma_giao_dich, ma_thanh_toan_qr, ngay_thanh_toan, du_lieu_phan_hoi)
         VALUES (?, 'bank_qr', ?, 'paid', ?, ?, NOW(), ?)"
    );
    $payStmt->execute([
        $orderId,
        (float)$sessionData['total_amount'],
        $demoTxCode,
        $sessionData['payment_code'],
        $demoPayload,
    ]);

    $conn->prepare("UPDATE gio_hang SET trang_thai = 'ordered' WHERE ma_gio_hang = ?")->execute([$cartId]);

    if (in_array($sessionData['address_mode'], ['account', 'new_address'], true)
        && $sessionData['acc_province'] !== '' && $sessionData['acc_ward'] !== '' && $sessionData['acc_detail'] !== '') {
        $dupStmt = $conn->prepare(
            "SELECT ma_dia_chi FROM dia_chi
             WHERE ma_nguoi_dung = ? AND ten_nguoi_nhan = ? AND so_dien_thoai = ? AND tinh_thanh = ? AND phuong_xa = ? AND dia_chi_chi_tiet = ?
             LIMIT 1"
        );
        $dupStmt->execute([
            $userId,
            $sessionData['shipping_name'],
            $sessionData['shipping_phone'],
            $sessionData['acc_province'],
            $sessionData['acc_ward'],
            $sessionData['acc_detail'],
        ]);
        if (!$dupStmt->fetch()) {
            $cntStmt = $conn->prepare("SELECT COUNT(*) FROM dia_chi WHERE ma_nguoi_dung = ?");
            $cntStmt->execute([$userId]);
            $addrCount = (int)$cntStmt->fetchColumn();
            if ($addrCount < 3) {
                $isDef = $addrCount === 0 ? 1 : 0;
                $insAddr = $conn->prepare(
                    "INSERT INTO dia_chi (ma_nguoi_dung, ten_nguoi_nhan, so_dien_thoai, tinh_thanh, quan_huyen, phuong_xa, dia_chi_chi_tiet, loai_dia_chi, mac_dinh)
                     VALUES (?, ?, ?, ?, '', ?, ?, ?, ?)"
                );
                $insAddr->execute([
                    $userId,
                    $sessionData['shipping_name'],
                    $sessionData['shipping_phone'],
                    $sessionData['acc_province'],
                    $sessionData['acc_ward'],
                    $sessionData['acc_detail'],
                    $sessionData['acc_addr_type'],
                    $isDef,
                ]);
            }
        }
    }

    require_once __DIR__ . '/includes/notification.php';
    notify_order_placed($conn, $userId, $orderId);

    $conn->commit();

    $_SESSION['pending_qr_payment'][$token]['used'] = true;
    $_SESSION['pending_qr_payment'][$token]['order_id'] = $orderId;

    echo json_encode([
        'ok' => true,
        'order_id' => $orderId,
        'message' => 'Thanh toán thành công! Mã đơn hàng #' . $orderId . '.',
    ]);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('QR confirm error: ' . $e->getMessage());
    $safeMsg = ($e instanceof RuntimeException) ? $e->getMessage() : 'Không thể tạo đơn hàng. Vui lòng thử lại sau.';
    http_response_code($e instanceof RuntimeException ? 409 : 500);
    echo json_encode(['ok' => false, 'message' => $safeMsg]);
}
