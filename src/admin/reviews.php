<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';
require_once dirname(__DIR__) . '/includes/activity_logger.php';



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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đánh giá — Admin</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php $pageHeading = ($_SESSION['role'] ?? '') === 'manager' ? 'Quản lý đánh giá' : 'Đánh giá'; include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>

<main class="admin-container">
    <div class="page-header">
        <div>
            <h1 class="page-title">Quản lý đánh giá</h1>
        </div>
    </div>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?>" role="status"><?= e($message) ?></div>
    <?php endif; ?>

    <section class="admin-card review-admin-card">
        <form class="review-admin-filters" method="get" style="display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end;">
            <label>
                Danh mục
                <select class="form-control" name="category_id" onchange="document.getElementById('rv-prod').value='0'; this.form.submit();">
                    <option value="0">Tất cả danh mục</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int)$cat['category_id'] ?>" <?= $categoryId === (int)$cat['category_id'] ? 'selected' : '' ?>>
                            <?= e($cat['category_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Sản phẩm
                <select class="form-control" name="product_id" id="rv-prod">
                    <option value="0">Tất cả sản phẩm</option>
                    <?php foreach ($productsList as $prod): ?>
                        <option value="<?= (int)$prod['product_id'] ?>" <?= $productId === (int)$prod['product_id'] ? 'selected' : '' ?>>
                            <?= e($prod['product_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>
                Tìm tên sản phẩm
                <input type="text" class="form-control" name="q" value="<?= e($searchQ) ?>" placeholder="Nhập tên sản phẩm...">
            </label>
            <label>
                Số sao
                <select class="form-control" name="rating">
                    <option value="">Tất cả</option>
                    <?php for ($star = 5; $star >= 1; $star--): ?>
                        <option value="<?= $star ?>" <?= (string)$ratingFilter === (string)$star ? 'selected' : '' ?>>
                            <?= $star ?> sao
                        </option>
                    <?php endfor; ?>
                </select>
            </label>
            <label>
                Trạng thái
                <select class="form-control" name="status">
                    <option value="">Tất cả</option>
                    <option value="visible" <?= $statusFilter === 'visible' ? 'selected' : '' ?>>Đang hiển thị</option>
                    <option value="hidden" <?= $statusFilter === 'hidden' ? 'selected' : '' ?>>Đang ẩn</option>
                </select>
            </label>
            <button class="btn btn-primary" type="submit"><i class="fa-solid fa-filter" aria-hidden="true"></i> Áp dụng bộ lọc</button>
            <a class="btn btn-outline" href="reviews.php">Đặt lại</a>
        </form>

        <div class="review-admin-table-wrap">
            <table class="admin-table review-admin-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Khách hàng</th>
                        <th>Đánh giá</th>
                        <th>Nội dung</th>
                        <th>Ngày gửi</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reviews as $review): ?>
                    <tr>
                        <td>
                            <strong><?= e($review['product_name']) ?></strong>
                        </td>
                        <td><?= e($review['full_name']) ?></td>
                        <td class="review-admin-rating"><?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?></td>
                        <td class="review-admin-comment"><?= e($review['comment'] !== '' ? $review['comment'] : 'Không có nhận xét') ?></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($review['created_at']))) ?></td>
                        <td>
                            <form method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="review_id" value="<?= (int)$review['review_id'] ?>">
                                <input type="hidden" name="new_status" value="<?= $review['status'] === 'visible' ? 'hidden' : 'visible' ?>">
                                <button class="btn btn-sm <?= $review['status'] === 'visible' ? 'btn-danger' : 'btn-primary' ?>" type="submit">
                                    <?= $review['status'] === 'visible' ? 'Ẩn' : 'Hiển thị lại' ?>
                                </button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if (!$reviews): ?>
                    <tr><td colspan="6" class="text-center text-muted">Chưa có đánh giá phù hợp.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <nav class="review-admin-pagination" aria-label="Phân trang đánh giá">
            <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                <?php $pageQuery['page'] = $pageNumber; ?>
                <a class="<?= $pageNumber === $page ? 'active' : '' ?>"
                   href="?<?= e(http_build_query($pageQuery)) ?>"><?= $pageNumber ?></a>
            <?php endfor; ?>
        </nav>
        <?php endif; ?>
    </section>
</main>

<style>
.review-admin-card { padding: 18px; }
.review-admin-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; margin-bottom: 18px; }
.review-admin-filters label { display: grid; gap: 6px; min-width: 150px; color: #475569; font-weight: 600; }
.review-admin-table-wrap { overflow-x: auto; }
.review-admin-table { min-width: 900px; }
.review-admin-table td { vertical-align: top; }
.review-admin-table td small { display: block; margin-top: 5px; color: #64748b; }
.review-admin-rating { color: #d99a00; white-space: nowrap; }
.review-admin-comment { max-width: 320px; white-space: pre-wrap; overflow-wrap: anywhere; }
.review-admin-status { display: block; margin-bottom: 7px; color: #475569; font-size: 12px; }
.review-admin-pagination { display: flex; flex-wrap: wrap; gap: 7px; justify-content: center; margin-top: 18px; }
.review-admin-pagination a { padding: 7px 10px; border: 1px solid #dbe3ee; border-radius: 7px; }
.review-admin-pagination a.active { border-color: #2563eb; background: #2563eb; color: #fff; }
@media (max-width: 600px) { .review-admin-card { padding: 12px; } }
</style>
</body>
</html>
