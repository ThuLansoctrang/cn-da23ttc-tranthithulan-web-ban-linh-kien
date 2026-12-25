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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_stock'])) {
    $csrfToken = $_POST['csrf_token'] ?? '';
    $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $rawQuantity = $_POST['quantity'] ?? '';

    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $message = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
        $messageType = 'danger';
    } elseif ($productId === false || !is_string($rawQuantity) || !preg_match('/^\d+$/', $rawQuantity)
        || (float)$rawQuantity > 4294967295) {
        $message = 'Mã sản phẩm hoặc số lượng không hợp lệ.';
        $messageType = 'danger';
    } else {
        $exists = $conn->prepare('SELECT ten_san_pham, so_luong FROM san_pham WHERE ma_san_pham = ?');
        $exists->execute([(int)$productId]);
        $prodRow = $exists->fetch(PDO::FETCH_ASSOC);
        if (!$prodRow) {
            $message = 'Không tìm thấy sản phẩm cần cập nhật.';
            $messageType = 'danger';
        } else {
            $productName = $prodRow['ten_san_pham'];
            $oldQty = (int)$prodRow['so_luong'];
            $newQty = (int)$rawQuantity;
            $conn->prepare('UPDATE san_pham SET so_luong = ? WHERE ma_san_pham = ?')
                ->execute([$newQty, (int)$productId]);
            log_activity($conn, 'update', 'ton_kho', (int)$productId, "Cập nhật tồn kho $productName: $oldQty → $newQty", ['so_luong' => $oldQty], ['so_luong' => $newQty]);
            $message = 'Đã cập nhật tồn kho cho ' . $productName . '.';
            $messageType = 'success';
        }
    }
}

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = $_GET['status'] ?? '';
if (!in_array($statusFilter, ['', 'active', 'inactive'], true)) {
    $statusFilter = '';
}
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$where = [];
$params = [];
if ($search !== '') {
    $where[] = 'p.ten_san_pham LIKE ?';
    $params[] = '%' . $search . '%';
}
if ($statusFilter !== '') {
    $where[] = 'p.trang_thai = ?';
    $params[] = $statusFilter;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$summary = $conn->query(
    "SELECT COUNT(*) AS product_count,
            COALESCE(SUM(so_luong), 0) AS unit_count,
            COALESCE(SUM(CASE WHEN trang_thai='active' AND so_luong <= 5 THEN 1 ELSE 0 END), 0) AS low_stock_count,
            COALESCE(SUM(CASE WHEN trang_thai='active' AND so_luong = 0 THEN 1 ELSE 0 END), 0) AS out_of_stock_count
     FROM san_pham"
)->fetch();

$countStmt = $conn->prepare("SELECT COUNT(*) FROM san_pham p $whereSql");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $conn->prepare(
    "SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.so_luong AS quantity, p.trang_thai AS status, c.ten_danh_muc AS category_name
     FROM san_pham p
     LEFT JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
     $whereSql
     ORDER BY " . (($_GET['sort'] ?? 'qty_asc') === 'qty_desc' ? 'p.so_luong DESC' : 'p.so_luong ASC') . ", p.ten_san_pham ASC
     LIMIT $perPage OFFSET $offset"
);
$listStmt->execute($params);
$products = $listStmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý kho hàng — Manager | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/manager.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php $pageHeading = 'Quản lý kho hàng'; include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>

<main class="admin-container">
    <header class="manager-page-heading">
        <div>
            <h1>Quản lý kho hàng</h1>
            <p>Theo dõi tồn kho và cập nhật số lượng sản phẩm.</p>
        </div>
    </header>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?>" role="status"><?= e($message) ?></div>
    <?php endif; ?>

    <section class="manager-stat-grid" aria-label="Thống kê kho hàng">
        <article class="manager-stat-card" style="--manager-color:#2563eb;--manager-tint:#dbeafe;">
            <span class="manager-stat-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['product_count']) ?></strong><span class="manager-stat-label">Mặt hàng</span></span>
        </article>
        <article class="manager-stat-card" style="--manager-color:#059669;--manager-tint:#d1fae5;">
            <span class="manager-stat-icon"><i class="fa-solid fa-cubes"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['unit_count']) ?></strong><span class="manager-stat-label">Tổng số lượng tồn</span></span>
        </article>
        <article class="manager-stat-card" style="--manager-color:#d97706;--manager-tint:#fef3c7;">
            <span class="manager-stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['low_stock_count']) ?></strong><span class="manager-stat-label">Sắp hết (≤ 5)</span></span>
        </article>
        <article class="manager-stat-card" style="--manager-color:#dc2626;--manager-tint:#fee2e2;">
            <span class="manager-stat-icon"><i class="fa-solid fa-circle-xmark"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['out_of_stock_count']) ?></strong><span class="manager-stat-label">Hết hàng</span></span>
        </article>
    </section>

    <section class="admin-card" style="padding:18px;">
        <form class="manager-filter-bar" method="get">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm tên sản phẩm..." aria-label="Tìm tên sản phẩm">
            <select name="status" aria-label="Lọc trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Đang bán</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Đang ẩn</option>
            </select>
            <?php $sortVal = $_GET['sort'] ?? 'qty_asc'; ?>
            <select name="sort" aria-label="Sắp xếp số lượng">
                <option value="qty_asc" <?= $sortVal === 'qty_asc' ? 'selected' : '' ?>>Số lượng: Ít → Nhiều</option>
                <option value="qty_desc" <?= $sortVal === 'qty_desc' ? 'selected' : '' ?>>Số lượng: Nhiều → Ít</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Lọc</button>
            <a href="<?= app_url('manager/inventory.php') ?>" class="btn btn-outline btn-sm">Xóa lọc</a>
        </form>

        <div class="manager-stock-table-wrap">
            <table class="admin-table manager-stock-table">
                <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Tồn kho</th><th>Trạng thái</th><th>Cập nhật tồn kho</th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td class="fw-600"><?= e($product['product_name']) ?></td>
                        <td><?= e($product['category_name'] ?? 'Chưa phân loại') ?></td>
                        <td><span class="badge <?= (int)$product['quantity'] === 0 ? 'status-cancelled' : ((int)$product['quantity'] <= 5 ? 'status-pending' : 'status-completed') ?>"><?= number_format((int)$product['quantity']) ?></span></td>
                        <td><?= $product['status'] === 'active' ? 'Đang bán' : 'Đang ẩn' ?></td>
                        <td>
                            <form class="manager-inline-form" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                                <input type="number" name="quantity" min="0" max="4294967295" value="<?= (int)$product['quantity'] ?>" required aria-label="Số lượng tồn cho <?= e($product['product_name']) ?>">
                                <button class="btn btn-primary btn-sm" type="submit" name="update_stock" value="1" aria-label="Lưu số lượng tồn"><i class="fa-solid fa-floppy-disk"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?><tr><td colspan="5" class="text-center text-muted">Không có sản phẩm phù hợp.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="manager-pagination" aria-label="Phân trang sản phẩm tồn kho">
                <?php $query = http_build_query(array_filter(['q' => $search, 'status' => $statusFilter])); ?>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <a class="<?= $pageNumber === $page ? 'active' : '' ?>" href="?<?= e($query) ?>&amp;page=<?= $pageNumber ?>"><?= $pageNumber ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
