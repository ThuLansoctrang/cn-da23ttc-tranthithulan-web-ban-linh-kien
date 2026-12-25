<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/includes/activity_logger.php';



require_roles($conn, ['admin', 'manager']);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $message = 'Phiên không hợp lệ. Vui lòng tải lại trang.';
        $messageType = 'danger';
    } else {
        $reviewId = filter_var(
            $_POST['review_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]]
        );
        $newStatus = $_POST['new_status'] ?? '';
        if ($reviewId === false || $reviewId === null || !in_array($newStatus, ['visible', 'hidden'], true)) {
            $message = 'Thông tin cập nhật không hợp lệ.';
            $messageType = 'danger';
        } else {
            $oldRevStmt = $conn->prepare('SELECT trang_thai FROM danh_gia_san_pham WHERE ma_danh_gia = ?');
            $oldRevStmt->execute([(int)$reviewId]);
            $oldStatus = $oldRevStmt->fetchColumn();
            $update = $conn->prepare('UPDATE danh_gia_san_pham SET trang_thai = ? WHERE ma_danh_gia = ?');
            $update->execute([$newStatus, (int)$reviewId]);
            if ($update->rowCount() > 0 && $oldStatus !== false) {
                log_activity($conn, 'status_update', 'danh_gia', (int)$reviewId, "Cập nhật trạng thái đánh giá #$reviewId: $oldStatus → $newStatus", ['trang_thai' => $oldStatus], ['trang_thai' => $newStatus]);
            }
            $message = $update->rowCount() > 0
                ? 'Đã cập nhật trạng thái đánh giá.'
                : 'Trạng thái đánh giá không thay đổi.';
            $messageType = 'success';
        }
    }
}

$categoryId = max(0, (int)($_GET['category_id'] ?? 0));
$productId  = max(0, (int)($_GET['product_id'] ?? 0));
$searchQ    = trim($_GET['q'] ?? '');

$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);
if ($categoryId > 0) {
    $ps = $conn->prepare("SELECT ma_san_pham AS product_id, ten_san_pham AS product_name FROM san_pham WHERE ma_danh_muc = ? ORDER BY ten_san_pham ASC");
    $ps->execute([$categoryId]);
    $productsList = $ps->fetchAll(PDO::FETCH_ASSOC);
} else {
    $productsList = $conn->query("SELECT ma_san_pham AS product_id, ten_san_pham AS product_name FROM san_pham ORDER BY ten_san_pham ASC")->fetchAll(PDO::FETCH_ASSOC);
}

$ratingFilter = filter_var($_GET['rating'] ?? '', FILTER_VALIDATE_INT);
if ($ratingFilter === false || $ratingFilter < 1 || $ratingFilter > 5) {
    $ratingFilter = '';
}
$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, ['', 'visible', 'hidden'], true)) {
    $statusFilter = '';
}

$where = [];
$params = [];
if ($categoryId > 0) {
    $where[] = 'p.ma_danh_muc = ?';
    $params[] = $categoryId;
}
if ($productId > 0) {
    $where[] = 'p.ma_san_pham = ?';
    $params[] = $productId;
}
if ($searchQ !== '') {
    $where[] = 'p.ten_san_pham LIKE ?';
    $params[] = '%' . $searchQ . '%';
}
if ($ratingFilter !== '') {
    $where[] = 'pr.so_sao = ?';
    $params[] = $ratingFilter;
}
if ($statusFilter !== '') {
    $where[] = 'pr.trang_thai = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM danh_gia_san_pham pr
     INNER JOIN chi_tiet_don_hang od ON od.ma_chi_tiet_don_hang = pr.ma_chi_tiet_don_hang
     INNER JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham
     $whereSql"
);
$countStmt->execute($params);
$totalReviews = (int)$countStmt->fetchColumn();
$perPage = 20;
$totalPages = max(1, (int)ceil($totalReviews / $perPage));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? min($page, $totalPages) : 1;
$offset = ($page - 1) * $perPage;

$reviewsStmt = $conn->prepare(
    "SELECT pr.ma_danh_gia AS review_id, pr.so_sao AS rating, pr.binh_luan AS comment, pr.trang_thai AS status, pr.ngay_tao AS created_at,
            od.ma_don_hang AS order_id, p.ten_san_pham AS product_name, u.ho_ten AS full_name
     FROM danh_gia_san_pham pr
     INNER JOIN chi_tiet_don_hang od ON od.ma_chi_tiet_don_hang = pr.ma_chi_tiet_don_hang
     INNER JOIN don_hang o ON o.ma_don_hang = od.ma_don_hang
     INNER JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham
     INNER JOIN nguoi_dung u ON u.ma_nguoi_dung = o.ma_nguoi_dung
     $whereSql
     ORDER BY pr.ngay_tao DESC, pr.ma_danh_gia DESC
     LIMIT $perPage OFFSET $offset"
);
$reviewsStmt->execute($params);
$reviews = $reviewsStmt->fetchAll();

$pageQuery = $_GET;
unset($pageQuery['page']);
?>



