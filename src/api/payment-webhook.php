<?php
require_once __DIR__ . '/config/database.php';
$paymentConfig = require __DIR__ . '/config/payment.php';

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

    // Idempotency: check if transaction_code already processed
    $dupStmt = $conn->prepare('SELECT payment_id FROM payments WHERE transaction_code = ? LIMIT 1');
    $dupStmt->execute([$txCode]);
    if ($dupStmt->fetch()) {
        $conn->commit();
        echo json_encode(['success' => true, 'message' => 'Transaction already processed']);
        exit;
    }

    $payStmt = $conn->prepare(
        'SELECT payment_id, amount, payment_status, expires_at
         FROM payments
         WHERE order_id = ? AND payment_method = ?
         ORDER BY payment_id DESC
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
        "UPDATE payments
         SET payment_status = 'paid', transaction_code = ?, paid_at = NOW(), provider_payload = ?
         WHERE payment_id = ?"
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
