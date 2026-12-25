<?php
session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

if (empty($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Unauthorized']);
    exit;
}

$orderId = filter_var($_GET['order_id'] ?? '', FILTER_VALIDATE_INT);
if ($orderId === false || $orderId <= 0) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Invalid order_id']);
    exit;
}

$stmt = $conn->prepare(
    "SELECT o.ma_don_hang AS order_id, o.trang_thai AS order_status,
            p.trang_thai_thanh_toan AS payment_status, p.ngay_thanh_toan AS paid_at, p.ngay_het_han AS expires_at
     FROM don_hang o
     LEFT JOIN thanh_toan p ON p.ma_don_hang = o.ma_don_hang
     WHERE o.ma_don_hang = ? AND o.ma_nguoi_dung = ?
     ORDER BY p.ma_thanh_toan DESC
     LIMIT 1"
);
$stmt->execute([$orderId, (int)$_SESSION['user_id']]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'message' => 'Order not found']);
    exit;
}

echo json_encode([
    'ok' => true,
    'order_id' => (int)$row['order_id'],
    'order_status' => $row['order_status'],
    'payment_status' => $row['payment_status'] ?? 'pending',
    'paid_at' => $row['paid_at'],
    'expires_at' => $row['expires_at'],
]);
