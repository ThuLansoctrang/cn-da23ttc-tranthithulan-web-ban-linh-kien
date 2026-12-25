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




