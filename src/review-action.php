<?php
session_start();
require_once __DIR__ . '/config/database.php';

header('Content-Type: application/json; charset=utf-8');

function reviewResponse(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    reviewResponse(405, ['success' => false, 'message' => 'Phương thức không được hỗ trợ.']);
}

if (empty($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'customer') {
    reviewResponse(401, ['success' => false, 'message' => 'Vui lòng đăng nhập bằng tài khoản khách hàng.']);
}

$payload = json_decode(file_get_contents('php://input'), true);
if (!is_array($payload)) {
    reviewResponse(400, ['success' => false, 'message' => 'Dữ liệu gửi lên không hợp lệ.']);
}

$csrfToken = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($payload['csrf_token'] ?? '');
if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
    reviewResponse(403, ['success' => false, 'message' => 'Phiên làm việc hết hạn. Vui lòng tải lại trang.']);
}

$orderDetailId = filter_var(
    $payload['order_detail_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$ratingInput = $payload['rating'] ?? null;
$rating = filter_var(
    $ratingInput,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1, 'max_range' => 5]]
);
$mode = $payload['mode'] ?? 'create';
$commentInput = $payload['comment'] ?? '';

if ($orderDetailId === false || $orderDetailId === null || is_bool($payload['order_detail_id'] ?? null)) {
    reviewResponse(422, ['success' => false, 'message' => 'Sản phẩm trong đơn hàng không hợp lệ.']);
}
if (
    $rating === false
    || $rating === null
    || is_bool($ratingInput)
    || (!is_int($ratingInput) && !is_string($ratingInput))
) {
    reviewResponse(422, ['success' => false, 'message' => 'Vui lòng chọn số sao từ 1 đến 5.']);
}
if (!is_string($commentInput)) {
    reviewResponse(422, ['success' => false, 'message' => 'Nội dung đánh giá không hợp lệ.']);
}
$comment = trim($commentInput);
if (!in_array($mode, ['create', 'update'], true)) {
    reviewResponse(422, ['success' => false, 'message' => 'Thao tác đánh giá không hợp lệ.']);
}
if (mb_strlen($comment, 'UTF-8') > 1000) {
    reviewResponse(422, ['success' => false, 'message' => 'Nội dung đánh giá không được vượt quá 1000 ký tự.']);
}

try {
    $purchase = $conn->prepare(
        "SELECT od.ma_chi_tiet_don_hang
         FROM chi_tiet_don_hang od
         INNER JOIN don_hang o ON o.ma_don_hang = od.ma_don_hang
         WHERE od.ma_chi_tiet_don_hang = ?
           AND o.ma_nguoi_dung = ?
           AND o.trang_thai = 'completed'
         LIMIT 1"
    );
    $purchase->execute([(int)$orderDetailId, (int)$_SESSION['user_id']]);
    if (!$purchase->fetchColumn()) {
        reviewResponse(403, ['success' => false, 'message' => 'Chỉ có thể đánh giá sản phẩm thuộc đơn hàng đã giao thành công của bạn.']);
    }

    if ($mode === 'update') {
        reviewResponse(409, ['success' => false, 'message' => 'Bạn đã đánh giá sản phẩm này rồi và không thể chỉnh sửa hoặc gửi lại.']);
    }

    $insert = $conn->prepare(
        "INSERT INTO danh_gia_san_pham (ma_chi_tiet_don_hang, so_sao, binh_luan, trang_thai)
         VALUES (?, ?, ?, 'visible')"
    );
    $insert->execute([(int)$orderDetailId, (int)$rating, $comment]);

    reviewResponse(201, [
        'success' => true,
        'message' => 'Đánh giá sản phẩm thành công.',
        'rating' => (int)$rating,
        'comment' => $comment,
    ]);
} catch (PDOException $exception) {
    error_log('Product review operation failed: ' . $exception->getMessage());
    if ($mode === 'create' && $exception->getCode() === '23000') {
        reviewResponse(409, ['success' => false, 'message' => 'Sản phẩm này trong đơn hàng đã được đánh giá.']);
    }
    reviewResponse(500, ['success' => false, 'message' => 'Không thể lưu đánh giá lúc này. Vui lòng thử lại.']);
}
