<?php
require_once dirname(__DIR__) . '/config/database.php';
$paymentConfig = require dirname(__DIR__) . '/config/payment.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody ?: '', true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload']);
    exit;
}

$provider = $paymentConfig['provider'] ?? 'sepay';

if ($provider === 'sepay') {
    $expectedToken = $paymentConfig['sepay_webhook_token'] ?? '';
    $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
    if ($expectedToken === '' || !hash_equals('Apikey ' . $expectedToken, trim($authHeader))) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid webhook token']);
        exit;
    }

    if (($payload['transferType'] ?? '') !== 'in') {
        echo json_encode(['success' => true, 'message' => 'Ignored non-incoming transfer']);
        exit;
    }

    $txCode = (string)($payload['referenceCode'] ?? $payload['id'] ?? '');
    $amount = (float)($payload['transferAmount'] ?? 0);
    $content = strtoupper((string)($payload['content'] ?? ''));

    if ($txCode === '' || $amount <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Missing transaction code or amount']);
        exit;
    }

    if (!preg_match('/CSORD(\d+)/', $content, $m)) {
        echo json_encode(['success' => true, 'message' => 'No matching order code']);
        exit;
    }
    $orderId = (int)$m[1];
} else {
    http_response_code(501);
    echo json_encode(['success' => false, 'message' => 'Provider webhook not configured']);
    exit;
}

try {
    $conn->beginTransaction();

    // Idempotency: check if ma_giao_dich already processed
    $dupStmt = $conn->prepare('SELECT ma_thanh_toan FROM thanh_toan WHERE ma_giao_dich = ? LIMIT 1');
    $dupStmt->execute([$txCode]);
    if ($dupStmt->fetch()) {
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Transaction already processed']);
        exit;
    }

    $payStmt = $conn->prepare(
        'SELECT p.ma_thanh_toan AS payment_id, p.so_tien AS amount, p.trang_thai_thanh_toan AS payment_status, p.ngay_het_han AS expires_at,
                o.trang_thai AS order_status
         FROM thanh_toan p
         INNER JOIN don_hang o ON o.ma_don_hang = p.ma_don_hang
         WHERE p.ma_don_hang = ? AND p.phuong_thuc_thanh_toan = ?
         ORDER BY p.ma_thanh_toan DESC
         LIMIT 1
         FOR UPDATE'
    );
    $payStmt->execute([$orderId, 'bank_qr']);
    $payment = $payStmt->fetch(PDO::FETCH_ASSOC);

    if (!$payment) {
        $conn->rollBack();
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Payment record not found']);
        exit;
    }

    if (in_array($payment['order_status'], ['cancelled', 'failed'], true)) {
        $conn->rollBack();
        http_response_code(409);
        echo json_encode(['success' => false, 'message' => 'Order is cancelled or failed']);
        exit;
    }

    if (!empty($payment['expires_at']) && strtotime((string)$payment['expires_at']) < time()) {
        $conn->rollBack();
        http_response_code(410);
        echo json_encode(['success' => false, 'message' => 'Payment session expired']);
        exit;
    }

    if ($payment['payment_status'] === 'paid') {
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Order already paid']);
        exit;
    }

    if (abs((float)$payment['amount'] - $amount) > 1.0) {
        $conn->rollBack();
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Amount mismatch']);
        exit;
    }

    $upd = $conn->prepare(
        "UPDATE thanh_toan
         SET trang_thai_thanh_toan = 'paid', ma_giao_dich = ?, ngay_thanh_toan = NOW(), du_lieu_phan_hoi = ?
         WHERE ma_thanh_toan = ?"
    );
    $upd->execute([$txCode, $rawBody, (int)$payment['payment_id']]);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Payment confirmed']);
} catch (Throwable $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log('Webhook error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Internal server error']);
}
