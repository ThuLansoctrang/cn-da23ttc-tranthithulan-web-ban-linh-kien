<?php
require_once __DIR__ . '/config/database.php';

$keyword = trim($_GET['keyword'] ?? '');
$categoryId = filter_var($_GET['category'] ?? '', FILTER_VALIDATE_INT);
if (!$categoryId || $categoryId < 1) {
    $categoryId = '';
}

$minPrice = $_GET['min_price'] ?? '';
$maxPrice = $_GET['max_price'] ?? '';
if ($minPrice !== '' && (!is_numeric($minPrice) || (float)$minPrice < 0)) {
    $minPrice = '';
}
if ($maxPrice !== '' && (!is_numeric($maxPrice) || (float)$maxPrice < 0)) {
    $maxPrice = '';
}

$sort = $_GET['sort'] ?? 'newest';
$allowedSorts = ['recommended', 'newest', 'price_asc', 'price_desc', 'name_asc'];
if (!in_array($sort, $allowedSorts, true)) {
    $sort = 'newest';
}

$view = $_GET['view'] ?? 'list';
if (!in_array($view, ['list', 'grid'], true)) {
    $view = 'list';
}
$stockFilter = $_GET['stock'] ?? '';
if (!in_array($stockFilter, ['in_stock', 'out_of_stock'], true)) {
    $stockFilter = '';
}

$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = ($page && $page > 0) ? (int)$page : 1;
$perPage = 12;

$priceCeiling = 0;
try {
    $priceCeiling = (int)ceil((float)$conn->query(
        "SELECT COALESCE(MAX(p.gia_ban), 0) FROM san_pham p INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc WHERE p.trang_thai='active' AND c.trang_thai='active'"
    )->fetchColumn());
} catch (Throwable $e) {
    $priceCeiling = 0;
}

if ($minPrice !== '' && $maxPrice !== '' && (float)$minPrice > (float)$maxPrice) {
    [$minPrice, $maxPrice] = [$maxPrice, $minPrice];
}
if ($minPrice !== '' && (float)$minPrice <= 0) {
    $minPrice = '';
}
if ($maxPrice !== '' && $priceCeiling > 0 && (float)$maxPrice >= $priceCeiling) {
    $maxPrice = '';
}

$categories = $conn->query(
    "SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$selectedCategoryName = '';
foreach ($categories as $category) {
    if ((string)$category['category_id'] === (string)$categoryId) {
        $selectedCategoryName = $category['category_name'];
        break;
    }
}

$where = ["p.trang_thai = 'active'", "c.trang_thai = 'active'"];
$params = [];
if ($keyword !== '') {
    $where[] = "(p.ten_san_pham LIKE ? OR c.ten_danh_muc LIKE ?)";
    $params[] = '%' . $keyword . '%';
    $params[] = '%' . $keyword . '%';
}
if ($categoryId !== '') {
    $where[] = "p.ma_danh_muc = ?";
    $params[] = (int)$categoryId;
}
if ($minPrice !== '') {
    $where[] = "p.gia_ban >= ?";
    $params[] = (float)$minPrice;
}
if ($maxPrice !== '') {
    $where[] = "p.gia_ban <= ?";
    $params[] = (float)$maxPrice;
}
if ($stockFilter === 'in_stock') {
    $where[] = "p.so_luong > 0";
} elseif ($stockFilter === 'out_of_stock') {
    $where[] = "p.so_luong <= 0";
}
$whereSql = implode(' AND ', $where);

$orderSql = match ($sort) {
    'price_asc'  => 'p.gia_ban ASC, p.ma_san_pham DESC',
    'price_desc' => 'p.gia_ban DESC, p.ma_san_pham DESC',
    'name_asc'   => 'p.ten_san_pham ASC, p.ma_san_pham DESC',
    default      => 'p.ma_san_pham DESC',
};

$cntStmt = $conn->prepare("SELECT COUNT(*) FROM san_pham p INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc WHERE $whereSql");
$cntStmt->execute($params);
$totalProducts = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalProducts / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$prodStmt = $conn->prepare("
    SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name,
           p.gia_ban AS price,
           (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct
            INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh
            WHERE ct.ma_san_pham = p.ma_san_pham
              AND ctkm.trang_thai = 'active'
              AND ctkm.ngay_bat_dau <= NOW()
              AND ctkm.ngay_ket_thuc >= NOW()
              AND ct.gia_khuyen_mai > 0 AND ct.gia_khuyen_mai < p.gia_ban
            ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price,
           p.so_luong AS quantity, c.ten_danh_muc AS category_name,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
            WHERE pi.ma_san_pham = p.ma_san_pham
            ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM san_pham p
    INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
    WHERE $whereSql
    ORDER BY $orderSql
    LIMIT $perPage OFFSET $offset
");
$prodStmt->execute($params);
$products = $prodStmt->fetchAll(PDO::FETCH_ASSOC);

$didYouMean = null;
$isFuzzy = false;

require __DIR__ . '/app/Views/products/index.php';
