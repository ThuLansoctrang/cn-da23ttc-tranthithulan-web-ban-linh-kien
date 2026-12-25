<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';

if (!function_exists('e')) {  }
function fmtPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; }
function fmtCompactMoney($p) {
    $v = (float)$p;
    if ($v >= 1000000000) {
        return rtrim(rtrim(number_format($v / 1000000000, 2, ',', '.'), '0'), ',') . ' tỷ đ';
    }
    if ($v >= 1000000) {
        return rtrim(rtrim(number_format($v / 1000000, 2, ',', '.'), '0'), ',') . ' triệu đ';
    }
    return fmtPrice($v);
}

require_roles($conn, ['admin']);

$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);

/* Khu vực A – Tổng quan cửa hàng */
$overview = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active') AS total_products,
        (SELECT COUNT(*) FROM don_hang) AS total_orders,
        (SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro = 'customer') AS total_customers,
        (SELECT COALESCE(SUM(tong_tien), 0) FROM don_hang WHERE trang_thai = 'completed') AS total_revenue,
        (SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active' AND so_luong > 0 AND so_luong <= 5) AS low_stock_count
")->fetch(PDO::FETCH_ASSOC);

/* Khu vực C – Đơn hàng cần xử lý */
$actionOrders = $conn->query("
    SELECT o.ma_don_hang AS order_id, o.ten_nguoi_nhan AS shipping_name, o.tong_tien AS total_amount, o.trang_thai AS status, o.ngay_dat_hang AS order_date
    FROM don_hang o
    WHERE o.trang_thai IN ('pending', 'confirmed', 'processing', 'shipping')
    ORDER BY o.ngay_dat_hang DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

/* Khu vực D – Hoạt động gần đây */
$recentOrders = $conn->query("
    SELECT ma_don_hang AS order_id, ten_nguoi_nhan AS shipping_name, tong_tien AS total_amount, trang_thai AS status, ngay_dat_hang AS order_date
    FROM don_hang ORDER BY ma_don_hang DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$lowStockProducts = $conn->query("
    SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.so_luong AS quantity, COALESCE(c.ten_danh_muc, 'Khác') AS category_name
    FROM san_pham p
    LEFT JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
    WHERE p.trang_thai = 'active' AND p.so_luong <= 5
    ORDER BY p.so_luong ASC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$recentPayments = $conn->query("
    SELECT p.ma_thanh_toan AS payment_id, p.ma_don_hang AS order_id, p.phuong_thuc_thanh_toan AS payment_method, p.so_tien AS amount, p.trang_thai_thanh_toan AS payment_status, p.ngay_tao AS created_at
    FROM thanh_toan p
    ORDER BY p.ma_thanh_toan DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = 'Dashboard';
?>




