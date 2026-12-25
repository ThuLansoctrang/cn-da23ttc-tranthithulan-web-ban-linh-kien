<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';

if (!function_exists('e')) {  }
function fmtPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; }

require_roles($conn, ['manager', 'admin']);

$monthsCount = (int)($_GET['months'] ?? 6);
if (!in_array($monthsCount, [3, 6, 12], true)) {
    $monthsCount = 6;
}

/* B. Biểu đồ doanh thu N tháng gần nhất (chỉ tính đơn completed) */
$revStmt = $conn->prepare("
    SELECT DATE_FORMAT(ngay_dat_hang, '%Y-%m') AS ym,
           COALESCE(SUM(tong_tien), 0) AS revenue
    FROM don_hang
    WHERE trang_thai = 'completed'
      AND ngay_dat_hang >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL :m MONTH), '%Y-%m-01')
    GROUP BY DATE_FORMAT(ngay_dat_hang, '%Y-%m')
    ORDER BY ym ASC
");
$revStmt->bindValue(':m', $monthsCount - 1, PDO::PARAM_INT);
$revStmt->execute();
$revMap = [];
foreach ($revStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $revMap[$r['ym']] = (float)$r['revenue'];
}

$chartLabels = [];
$chartValues = [];
$now = new DateTimeImmutable('first day of this month', new DateTimeZone('Asia/Ho_Chi_Minh'));
for ($i = $monthsCount - 1; $i >= 0; $i--) {
    $dt = $now->modify("-{$i} months");
    $ym = $dt->format('Y-m');
    $chartLabels[] = 'T' . $dt->format('m/Y');
    $chartValues[] = $revMap[$ym] ?? 0;
}

/* C. Đơn hàng gần đây (tối đa 5) */
$recentOrders = $conn->query("
    SELECT ma_don_hang AS order_id, ten_nguoi_nhan AS shipping_name, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status
    FROM don_hang
    ORDER BY ngay_dat_hang DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [
    'pending'    => ['Chờ xác nhận', 'amber'],
    'confirmed'  => ['Đã xác nhận', 'blue'],
    'processing' => ['Đang chuẩn bị', 'blue'],
    'shipping'   => ['Đang giao hàng', 'blue'],
    'completed'  => ['Hoàn thành', 'green'],
    'cancelled'  => ['Đã hủy', 'red'],
];

/* D. Sản phẩm cần chú ý (hết hàng & sắp hết hàng <= 5) */
$alertProducts = $conn->query("
    SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.so_luong AS quantity,
           (
               SELECT pi.duong_dan_anh
               FROM hinh_anh_san_pham pi
               WHERE pi.ma_san_pham = p.ma_san_pham
               ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
               LIMIT 1
           ) AS image_url
    FROM san_pham p
    WHERE p.trang_thai = 'active' AND p.so_luong <= 5
    ORDER BY p.so_luong ASC, p.ma_san_pham ASC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

/* E. Hoạt động cần xử lý */
$pendingCount = (int)$conn->query("SELECT COUNT(*) FROM don_hang WHERE trang_thai = 'pending'")->fetchColumn();
$outCount     = (int)$conn->query("SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active' AND so_luong = 0")->fetchColumn();
$lowCount     = (int)$conn->query("SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active' AND so_luong > 0 AND so_luong <= 5")->fetchColumn();
$categories   = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);
$actionOrders = $conn->query("
    SELECT ma_don_hang AS order_id, ten_nguoi_nhan AS shipping_name, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status
    FROM don_hang
    WHERE trang_thai IN ('pending', 'confirmed', 'processing', 'shipping')
    ORDER BY ngay_dat_hang DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = 'Tổng quan cửa hàng';
?>




