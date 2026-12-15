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
    "SELECT o.order_id, o.status AS order_status,
            p.payment_status, p.paid_at, p.expires_at
     FROM orders o
     LEFT JOIN payments p ON p.order_id = o.order_id
     WHERE o.order_id = ? AND o.user_id = ?
     ORDER BY p.payment_id DESC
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
