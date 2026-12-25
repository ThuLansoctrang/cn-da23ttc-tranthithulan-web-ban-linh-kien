<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/database.php';

if (!function_exists('e')) {  }
if (!function_exists('formatPrice')) { function formatPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; } }
function reviewNameInitials($name) {
    $words = preg_split('/\s+/u', trim((string)$name), -1, PREG_SPLIT_NO_EMPTY);
    if (!$words) return 'Khách hàng';
    return implode(' ', array_map(function($word) {
        return mb_substr($word, 0, 1, 'UTF-8') . '.';
    }, $words));
}

/* ── 1. ID sản phẩm ─────────────────────────────── */
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$notFound = false;
$product  = null;
$images   = [];

if (!$id || $id < 1) {
    http_response_code(404);
    $notFound = true;
} else {
    /* ── 2. Thông tin sản phẩm ──────────────────── */
    $stmt = $conn->prepare("
        SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.mo_ta AS description,
               p.gia_ban AS price, (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price, p.so_luong AS quantity, p.ngay_tao AS created_at,
               c.ma_danh_muc AS category_id, c.ten_danh_muc AS category_name
        FROM san_pham p
        INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
        WHERE p.ma_san_pham = :id AND p.trang_thai='active' AND c.trang_thai='active'
        LIMIT 1
    ");
    $stmt->execute([':id' => $id]);
    $product  = $stmt->fetch();
    $notFound = !$product;

    $soldCount = 0;
    if ($product) {
        $soldStmt = $conn->prepare("
            SELECT COALESCE(SUM(od.so_luong), 0)
            FROM chi_tiet_don_hang od
            INNER JOIN don_hang o ON o.ma_don_hang = od.ma_don_hang
            WHERE od.ma_san_pham = :id
              AND o.trang_thai IN ('completed', 'delivered')
        ");
        $soldStmt->execute([':id' => $id]);
        $soldCount = (int)$soldStmt->fetchColumn();
    }

    /* ── 3. Ảnh sản phẩm ────────────────────────── */
    if ($product) {
        $imgStmt = $conn->prepare("
            SELECT duong_dan_anh AS image_url, anh_chinh AS is_primary FROM hinh_anh_san_pham
            WHERE ma_san_pham = :id
            ORDER BY anh_chinh DESC, ma_hinh_anh ASC
        ");
        $imgStmt->execute([':id' => $id]);
        $images = $imgStmt->fetchAll();
    }

    /* ── 3b. Thông số kỹ thuật từ thong_so_san_pham ─── */
    $productSpecs = [];
    if ($product) {
        try {
            $specStmt = $conn->prepare("
                SELECT ten_thong_so AS spec_name, gia_tri_thong_so AS spec_value
                FROM thong_so_san_pham
                WHERE ma_san_pham = :id
                ORDER BY thu_tu_hien_thi ASC, ma_thong_so ASC
            ");
            $specStmt->execute([':id' => $id]);
            $productSpecs = $specStmt->fetchAll();
        } catch (\Throwable $e) {
            $productSpecs = [];
        }
    }
}

/* ── 4. Sản phẩm liên quan ──────────────────────── */
$relatedProducts = [];
if (!$notFound && $product) {
    $relStmt = $conn->prepare("
        SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.gia_ban AS price, (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price, p.so_luong AS quantity,
               c.ten_danh_muc AS category_name,
               (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
                WHERE pi.ma_san_pham = p.ma_san_pham
                ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
        FROM san_pham p
        INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
        WHERE p.ma_danh_muc = :cat AND p.ma_san_pham <> :pid
          AND p.trang_thai='active' AND c.trang_thai='active'
        ORDER BY p.ngay_tao DESC LIMIT 8
    ");
    $relStmt->execute([':cat' => $product['category_id'], ':pid' => $product['product_id']]);
    $relatedProducts = $relStmt->fetchAll();
}

/* ── 5. Lưu lịch sử đã xem (session) ──────────── */
if (!$notFound && $product) {
    if (!isset($_SESSION['viewed'])) $_SESSION['viewed'] = [];
    $_SESSION['viewed'] = array_values(array_filter(
        $_SESSION['viewed'], fn($v) => (int)$v !== (int)$id
    ));
    array_unshift($_SESSION['viewed'], (int)$id);
    $_SESSION['viewed'] = array_slice($_SESSION['viewed'], 0, 10);
}

/* ── 6. Sản phẩm đã xem gần đây ─────────────── */
$recentProducts = [];
if (!$notFound && !empty($_SESSION['viewed'])) {
    $recentIds = array_filter($_SESSION['viewed'], fn($v) => (int)$v !== (int)$id);
    $recentIds = array_slice(array_values($recentIds), 0, 8);
    if (!empty($recentIds)) {
        $ph = implode(',', array_fill(0, count($recentIds), '?'));
        $recStmt = $conn->prepare("
            SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.gia_ban AS price, (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price, p.so_luong AS quantity,
                   c.ten_danh_muc AS category_name,
                   (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
                    WHERE pi.ma_san_pham = p.ma_san_pham
                    ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
            FROM san_pham p
            INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
            WHERE p.ma_san_pham IN ($ph) AND p.trang_thai='active'
        ");
        $recStmt->execute($recentIds);
        $recentProducts = $recStmt->fetchAll();
    }
}

/* Đánh giá công khai chỉ lấy từ đơn hàng đã hoàn thành và chưa bị ẩn. */
$reviewSummary = ['average_rating' => 0, 'review_count' => 0];
$productReviews = [];
$reviewPage = max(1, (int)($_GET['review_page'] ?? 1));
$reviewsPerPage = 5;
$totalReviewPages = 1;
if (!$notFound && $product) {
    $summaryStmt = $conn->prepare(
        "SELECT COUNT(*) AS review_count, COALESCE(AVG(pr.so_sao), 0) AS average_rating
         FROM danh_gia_san_pham pr
         INNER JOIN chi_tiet_don_hang od ON od.ma_chi_tiet_don_hang = pr.ma_chi_tiet_don_hang
         INNER JOIN don_hang o ON o.ma_don_hang = od.ma_don_hang
         WHERE od.ma_san_pham = ? AND pr.trang_thai = 'visible' AND o.trang_thai = 'completed'"
    );
    $summaryStmt->execute([(int)$product['product_id']]);
    $reviewSummary = $summaryStmt->fetch() ?: $reviewSummary;
    $totalReviewPages = max(1, (int)ceil((int)$reviewSummary['review_count'] / $reviewsPerPage));
    $reviewPage = min($reviewPage, $totalReviewPages);
    $reviewOffset = ($reviewPage - 1) * $reviewsPerPage;

    $reviewsStmt = $conn->prepare(
        "SELECT pr.so_sao AS rating, pr.binh_luan AS comment, pr.ngay_tao AS created_at, u.ho_ten AS full_name
         FROM danh_gia_san_pham pr
         INNER JOIN chi_tiet_don_hang od ON od.ma_chi_tiet_don_hang = pr.ma_chi_tiet_don_hang
         INNER JOIN don_hang o ON o.ma_don_hang = od.ma_don_hang
         INNER JOIN nguoi_dung u ON u.ma_nguoi_dung = o.ma_nguoi_dung
         WHERE od.ma_san_pham = ? AND pr.trang_thai = 'visible' AND o.trang_thai = 'completed'
         ORDER BY pr.ngay_tao DESC, pr.ma_danh_gia DESC
         LIMIT $reviewsPerPage OFFSET $reviewOffset"
    );
    $reviewsStmt->execute([(int)$product['product_id']]);
    $productReviews = $reviewsStmt->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $product ? e($product['product_name']).' | CHUYENNGHANH COMPUTER' : 'Không tìm thấy sản phẩm' ?></title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<link rel="stylesheet" href="assets/css/comparison.css?v=<?= filemtime(__DIR__ . '/assets/css/comparison.css') ?>">
<style>
/* ═══════ TRANG CHI TIẾT SẢN PHẨM ═══════ */
.dp-page { background:#f4f6fb; padding:28px 0 60px; min-height:70vh; }
.dp-compare-row { margin-top:10px; }
.dp-compare-row .compare-add-btn { width:100%; min-height:44px; }
.dp-compare-row .compare-add-status { display:block; margin-top:5px; }

/* breadcrumb */
.dp-breadcrumb {
    display:flex; flex-wrap:wrap; gap:6px;
    font-size:13px; color:#8a9ab5; margin-bottom:20px;
}
.dp-breadcrumb a:hover { color:var(--blue-600,#2563eb); }
.dp-breadcrumb span { color:#c0cce0; }

/* layout 2 cột */
.dp-panel {
    display:grid;
    grid-template-columns: 480px 1fr;
    gap:28px;
    background:#fff;
    border:1px solid var(--border,#e5ebf4);
    border-radius:20px;
    padding:28px;
    box-shadow:0 4px 20px rgba(28,67,120,.07);
}

/* ── Cột trái: gallery ── */
.dp-gallery { min-width:0; }

.dp-main-img {
    position:relative;
    height:380px;
    border-radius:14px;
    background:#f7f9fc;
    display:flex; align-items:center; justify-content:center;
    overflow:hidden; padding:20px;
}
.dp-main-img img { width:100%; height:100%; object-fit:contain; transition:transform .3s; }
.dp-main-img:hover img { transform:scale(1.04); }

.dp-thumbs {
    display:flex; flex-wrap:wrap; gap:9px; margin-top:12px;
}
.dp-thumb {
    width:68px; height:68px; padding:5px;
    border:1.5px solid #e5ebf4; border-radius:10px;
    background:#fff; cursor:pointer; overflow:hidden;
    transition:border-color .18s;
}
.dp-thumb.active, .dp-thumb:hover { border-color:var(--blue-600,#2563eb); }
.dp-thumb img { width:100%; height:100%; object-fit:contain; }

/* ── Cột phải: info ── */
.dp-info { min-width:0; display:flex; flex-direction:column; gap:12px; }

.dp-badges { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }

.dp-badge-stock {
    display:inline-flex; align-items:center; gap:5px;
    padding:4px 10px; border-radius:6px;
    font-size:12px; font-weight:700;
}
.dp-badge-stock.in  { background:#ecfdf5; color:#15803d; }
.dp-badge-stock.out { background:#fff1f0; color:#dc2626; }
.dp-badge-stock.pre { background:#fef9c3; color:#a16207; }

.dp-badge-sku {
    font-size:12px; color:#8a9ab5;
}
.dp-badge-warranty {
    display:inline-flex; align-items:center; gap:5px;
    font-size:12px; color:#2563eb; font-weight:600;
}

.dp-name {
    font-size:clamp(20px,2.5vw,26px);
    font-weight:800; line-height:1.35;
    color:#0f172a; margin:0;
}

.dp-title-row {
    display:flex; align-items:flex-start; gap:12px;
}
.dp-title-row .dp-name { flex:1; }
.dp-share-button {
    position:relative; flex:0 0 42px; width:42px; height:42px;
    display:inline-flex; align-items:center; justify-content:center;
    border:1px solid #dce4ef; border-radius:10px;
    background:#fff; color:#475569; cursor:pointer;
    transition:background .18s, border-color .18s, color .18s;
}
.dp-share-button:hover, .dp-share-button:focus-visible {
    border-color:#2563eb; background:#eff6ff; color:#2563eb;
}
.dp-share-button svg { width:19px; height:19px; }

.dp-meta {
    display:flex; flex-wrap:wrap; gap:12px;
    font-size:13px; color:#6b7a90;
}
.dp-meta a { color:var(--blue-600,#2563eb); font-weight:600; }

/* Giá */
.dp-price-box {
    background:#fff8f0;
    border:1px solid #ffe4c4;
    border-radius:12px;
    padding:14px 18px;
}
.dp-price-label {
    font-size:11px; font-weight:700; color:#ea580c;
    text-transform:uppercase; letter-spacing:.06em;
    margin-bottom:4px;
}
.dp-price-main {
    font-size:clamp(26px,3vw,32px);
    font-weight:900; color:#dc2626; line-height:1;
}
.dp-price-old {
    font-size:14px; color:#94a3b8;
    text-decoration:line-through; margin-left:10px;
}
.dp-price-note { font-size:12px; color:#6b7a90; margin-top:5px; }

/* Thông số nổi bật */
.dp-specs-grid {
    display:grid; grid-template-columns:1fr 1fr; gap:8px;
}
.dp-spec-item {
    display:flex; align-items:flex-start; gap:7px;
    font-size:13px; color:#374151;
}
.dp-spec-item svg { flex-shrink:0; color:#16a34a; margin-top:2px; }

/* Số lượng */
.dp-qty-row {
    display:flex; align-items:center; flex-wrap:wrap; gap:12px;
    font-size:14px; font-weight:600;
}
.dp-qty-ctrl {
    display:inline-flex; align-items:center;
    border:1.5px solid #dce4ef; border-radius:9px; overflow:hidden;
}
.dp-qty-ctrl button {
    width:36px; height:40px; border:none;
    background:#f8faff; font-size:18px; font-weight:700;
    color:#2563eb; cursor:pointer;
    transition:background .15s;
}
.dp-qty-ctrl button:hover { background:#e0ecff; }
.dp-qty-ctrl input {
    width:52px; height:40px; border:none; border-left:1.5px solid #dce4ef;
    border-right:1.5px solid #dce4ef;
    text-align:center; font:inherit; font-size:15px; font-weight:700;
    outline:none; background:#fff;
}

/* Nút hành động */
.dp-actions { display:flex; flex-wrap:wrap; gap:10px; }

.dp-btn {
    flex:1; min-width:130px;
    display:inline-flex; align-items:center; justify-content:center; gap:8px;
    height:46px; padding:0 18px;
    border-radius:10px; border:none;
    font:inherit; font-size:14px; font-weight:700;
    cursor:pointer; text-decoration:none !important;
    transition:background .18s, transform .15s, box-shadow .18s;
}
.dp-btn:hover { transform:translateY(-2px); }

.dp-btn-buy   { background:#2563eb; color:#fff !important; box-shadow:0 4px 14px rgba(37,99,235,.3); }
.dp-btn-buy:hover { background:#1d4ed8; box-shadow:0 6px 18px rgba(37,99,235,.4); }

.dp-btn-cart  { background:#fff; color:#2563eb !important; border:2px solid #2563eb; }
.dp-btn-cart:hover { background:#eff6ff; }

.dp-btn-secondary { background:#f1f5f9; color:#475569 !important; }
.dp-btn-secondary:hover { background:#e2e8f0; }

/* Hỗ trợ */
.dp-support-grid {
    display:grid; grid-template-columns:repeat(4,1fr); gap:10px;
    padding:14px 0; border-top:1px solid #e5ebf4;
}
.dp-support-item { text-align:center; font-size:12px; color:#6b7a90; }
.dp-support-item svg { display:block; margin:0 auto 5px; color:#2563eb; }
.dp-support-item strong { display:block; color:#1e293b; font-size:12px; margin-bottom:2px; }

/* ═══════ TAB THÔNG SỐ / MÔ TẢ / ĐÁNH GIÁ ═══════ */
.dp-tabs-section {
    background:#fff;
    border:1px solid var(--border,#e5ebf4);
    border-radius:20px;
    overflow:hidden;
    margin-top:24px;
    box-shadow:0 4px 20px rgba(28,67,120,.07);
}

.dp-tab-nav {
    display:flex; border-bottom:1px solid #e5ebf4;
    background:#f8faff; overflow-x:auto; scrollbar-width:none;
}
.dp-tab-nav::-webkit-scrollbar { display:none; }

.dp-tab-btn {
    flex-shrink:0;
    padding:14px 24px; border:none; border-bottom:3px solid transparent;
    background:transparent; font:inherit; font-size:14px; font-weight:600;
    color:#6b7a90; cursor:pointer; white-space:nowrap;
    transition:color .18s, border-color .18s;
}
.dp-tab-btn:hover { color:#2563eb; }
.dp-tab-btn.active { color:#2563eb; border-bottom-color:#2563eb; background:#fff; }

.dp-tab-content { display:none; padding:28px; }
.dp-tab-content.active { display:block; }

/* Bảng thông số */
.dp-spec-table {
    width:100%; border-collapse:collapse; font-size:14px;
}
.dp-spec-table th {
    text-align:left; padding:10px 14px;
    background:#f8faff; color:#374151; font-weight:700;
    border-bottom:1px solid #e5ebf4; font-size:13px;
}
.dp-spec-table td {
    padding:10px 14px; border-bottom:1px solid #f0f3f9;
    vertical-align:top;
}
.dp-spec-table tr:last-child td { border-bottom:none; }
.dp-spec-table td:first-child { font-weight:600; color:#1e293b; width:120px; }
.dp-spec-table td a { color:#2563eb; }
.dp-spec-table td:nth-child(3),
.dp-spec-table td:nth-child(4) { text-align:center; color:#6b7a90; }

.dp-spec-title { font-size:18px; font-weight:800; margin:0 0 4px; }
.dp-spec-subtitle { font-size:13px; color:#6b7a90; margin:0 0 18px; }
.dp-spec-subtitle a { color:#2563eb; font-weight:600; }
.dp-spec-group-title { font-size:15px; font-weight:700; margin:20px 0 10px; }

/* ═══════ SẢN PHẨM LIÊN QUAN / ĐÃ XEM ═══════ */
.dp-related-section { margin-top:28px; }
.dp-related-section .pc-carousel-wrap { box-sizing:border-box; width:100%; max-width:100%; }
.dp-related-section .pc-carousel-viewport { flex:1 1 auto; min-width:0; overflow:hidden; }
.dp-related-section .pc-carousel-track { display:flex; gap:16px; }
.dp-related-section .pc-carousel-track .pc-card {
    box-sizing:border-box;
    flex:0 0 calc((100% - 48px) / 4);
    min-width:0;
}
@media (max-width:1024px) {
    .dp-related-section .pc-carousel-track .pc-card { flex:0 0 calc((100% - 32px) / 3); }
}
@media (max-width:768px) {
    .dp-related-section .pc-carousel-track .pc-card { flex:0 0 calc((100% - 16px) / 2); }
}
@media (max-width:480px) {
    .dp-related-section .pc-carousel-track .pc-card { flex:0 0 100%; }
}
.dp-related-section .pc-actions { margin-top:auto; padding-top:10px; }
.dp-related-section .pc-btn-detail {
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:100%;
    box-sizing:border-box;
    background:#2563eb;
    color:#ffffff;
    border-radius:8px;
    font-weight:600;
    font-size:13.5px;
    padding:10px 16px;
    text-decoration:none;
    cursor:pointer;
    transition:all 0.2s ease;
}
.dp-related-section .pc-btn-detail:hover {
    background:#1d4ed8;
    color:#ffffff;
    transform:translateY(-1px);
}
html.dark-mode .dp-related-section .pc-btn-detail {
    background:#3b82f6;
    color:#ffffff;
}
html.dark-mode .dp-related-section .pc-btn-detail:hover {
    background:#2563eb;
}

.dp-related-tabs {
    display:flex; gap:0;
    border-bottom:1px solid #e5ebf4; margin-bottom:20px;
}
.dp-related-tab-btn {
    padding:12px 20px; border:none; border-bottom:2px solid transparent;
    background:transparent; font:inherit; font-size:14px; font-weight:600;
    color:#6b7a90; cursor:pointer; transition:color .18s, border-color .18s;
}
.dp-related-tab-btn.active { color:#2563eb; border-bottom-color:#2563eb; }

/* ═══════ 404 ═══════ */
.dp-not-found {
    padding:60px 24px; text-align:center;
    background:#fff; border:1px solid var(--border,#e5ebf4);
    border-radius:20px;
}
.dp-not-found h1 { margin:0 0 10px; }
.dp-not-found p  { margin:0 0 20px; color:#6b7a90; }

.dp-rating-summary { display:inline-flex; align-items:center; gap:5px; }
.dp-rating-summary .dp-rating-stars,
.dp-review-stars { color:#f5b301; letter-spacing:1px; }
.dp-rating-summary .dp-rating-count { color:#6b7a90; }
.dp-reviews-summary {
    display:flex; flex-wrap:wrap; align-items:center; gap:10px;
    margin-bottom:18px; padding:16px; border:1px solid #e5ebf4;
    border-radius:12px; background:#f8faff;
}
.dp-reviews-average { color:#0f172a; font-size:24px; font-weight:800; }
.dp-review-item { padding:18px 0; border-top:1px solid #e5ebf4; scroll-margin-top:90px; transition:background-color .4s ease; }
.dp-review-item.is-highlighted { background:#eff6ff; border-radius:10px; padding:18px 14px; }
.dp-review-header { display:flex; flex-wrap:wrap; align-items:center; gap:9px; }
.dp-review-author { color:#1e293b; font-weight:700; }
.dp-review-verified {
    padding:3px 8px; border-radius:999px; background:#ecfdf5;
    color:#15803d; font-size:11px; font-weight:700;
}
.dp-review-date { margin-left:auto; color:#94a3b8; font-size:12px; }
.dp-review-comment { margin:10px 0 0; color:#475569; font-size:14px; line-height:1.75; white-space:pre-wrap; overflow-wrap:anywhere; }
.dp-review-pagination { display:flex; flex-wrap:wrap; gap:8px; margin-top:18px; }
.dp-review-pagination a,
.dp-review-pagination span {
    min-width:36px; padding:7px 10px; border:1px solid #dce4ef;
    border-radius:7px; color:#334155; text-align:center;
}
.dp-review-pagination .active { border-color:#2563eb; background:#2563eb; color:#fff; }
html.dark-mode .dp-page { background:#0d1117; color:#cbd5e1; }
html.dark-mode .dp-breadcrumb { color:#94a3b8; }
html.dark-mode .dp-breadcrumb span { color:#64748b; }
html.dark-mode .dp-breadcrumb a:hover { color:#60a5fa; }
html.dark-mode .dp-panel,
html.dark-mode .dp-tabs-section,
html.dark-mode .dp-not-found { background:#161b22; border-color:#303b49; box-shadow:0 4px 20px rgba(0,0,0,.35); }
html.dark-mode .dp-main-img { background:#0f141b; }
html.dark-mode .dp-thumb { background:#0f141b; border-color:#303b49; }
html.dark-mode .dp-thumb.active,
html.dark-mode .dp-thumb:hover { border-color:#60a5fa; }
html.dark-mode .dp-name,
html.dark-mode .dp-spec-title,
html.dark-mode .dp-spec-group-title,
html.dark-mode .dp-not-found h1 { color:#f8fafc; }
html.dark-mode .dp-badge-sku,
html.dark-mode .dp-meta,
html.dark-mode .dp-price-note,
html.dark-mode .dp-support-item,
html.dark-mode .dp-spec-subtitle,
html.dark-mode .dp-not-found p { color:#94a3b8; }
html.dark-mode .dp-meta a,
html.dark-mode .dp-badge-warranty,
html.dark-mode .dp-spec-subtitle a,
html.dark-mode .dp-spec-table td a { color:#60a5fa; }
html.dark-mode .dp-share-button { background:#202938; border-color:#303b49; color:#e2e8f0; }
html.dark-mode .dp-share-button:hover,
html.dark-mode .dp-share-button:focus-visible { background:#1c2b3d; border-color:#60a5fa; color:#60a5fa; }
html.dark-mode .dp-price-box { background:#1f1b16; border-color:#4a3520; }
html.dark-mode .dp-price-label { color:#fb923c; }
html.dark-mode .dp-price-main { color:#f87171; }
html.dark-mode .dp-price-old { color:#94a3b8; }
html.dark-mode .dp-spec-item { color:#cbd5e1; }
html.dark-mode .dp-qty-row { color:#e2e8f0; }
html.dark-mode .dp-qty-ctrl { border-color:#303b49; }
html.dark-mode .dp-qty-ctrl button { background:#1c2532; color:#60a5fa; }
html.dark-mode .dp-qty-ctrl button:hover { background:#263345; }
html.dark-mode .dp-qty-ctrl input { background:#0f141b; border-color:#303b49; color:#f8fafc; }
html.dark-mode .dp-btn-cart { background:#161b22; border-color:#3b82f6; color:#60a5fa !important; }
html.dark-mode .dp-btn-cart:hover { background:#1c2b3d; }
html.dark-mode .dp-btn-secondary { background:#1c2532; color:#cbd5e1 !important; }
html.dark-mode .dp-btn-secondary:hover { background:#263345; }
html.dark-mode .dp-support-grid { border-color:#303b49; }
html.dark-mode .dp-support-item strong { color:#e2e8f0; }
html.dark-mode .dp-tab-nav { background:#1c2532; border-color:#303b49; }
html.dark-mode .dp-tab-btn { color:#94a3b8; }
html.dark-mode .dp-tab-btn:hover { color:#60a5fa; }
html.dark-mode .dp-tab-btn.active { color:#60a5fa; border-bottom-color:#60a5fa; background:#161b22; }
html.dark-mode .dp-tab-content { color:#cbd5e1; }
html.dark-mode .dp-spec-table th { background:#1c2532; color:#e2e8f0; border-color:#303b49; }
html.dark-mode .dp-spec-table td { color:#cbd5e1; border-color:#252e3a; }
html.dark-mode .dp-spec-table td:first-child { color:#f1f5f9; }
html.dark-mode .dp-spec-table td:nth-child(3),
html.dark-mode .dp-spec-table td:nth-child(4) { color:#94a3b8; }
html.dark-mode .dp-related-tabs { border-color:#303b49; }
html.dark-mode .dp-related-tab-btn { color:#94a3b8; }
html.dark-mode .dp-related-tab-btn.active { color:#60a5fa; border-bottom-color:#60a5fa; }
html.dark-mode .dp-reviews-summary { border-color:#303946; background:#202938; }
html.dark-mode .dp-reviews-average,
html.dark-mode .dp-review-author { color:#f8fafc; }
html.dark-mode .dp-rating-summary .dp-rating-count,
html.dark-mode .dp-review-comment { color:#cbd5e1; }
html.dark-mode .dp-review-item { border-color:#303946; }
html.dark-mode .dp-review-verified { background:#123323; color:#86efac; }
html.dark-mode .dp-review-date { color:#94a3b8; }
html.dark-mode .dp-review-pagination a,
html.dark-mode .dp-review-pagination span { background:#1c2532; border-color:#303b49; color:#cbd5e1; }

/* Chia sẻ sản phẩm */
.dp-share-modal {
    position:fixed; inset:0; z-index:1100;
    display:flex; align-items:center; justify-content:center;
    padding:20px; background:rgba(15,23,42,.55);
}
.dp-share-modal[hidden] { display:none; }
.dp-share-dialog {
    width:min(100%, 440px); padding:24px;
    border:1px solid #e5ebf4; border-radius:16px;
    background:#fff; box-shadow:0 20px 60px rgba(15,23,42,.25);
}
.dp-share-dialog h2 { margin:0 0 8px; color:#0f172a; font-size:20px; }
.dp-share-dialog p { margin:0 0 16px; color:#64748b; font-size:14px; }
.dp-share-url {
    width:100%; min-height:42px; padding:9px 11px;
    border:1px solid #dce4ef; border-radius:8px;
    color:#334155; background:#f8fafc; font:inherit; font-size:13px;
}
.dp-share-modal-actions {
    display:flex; justify-content:flex-end; gap:10px; margin-top:18px;
}
.dp-share-modal-actions button {
    min-height:40px; padding:0 14px; border:0; border-radius:8px;
    font:inherit; font-size:14px; font-weight:700; cursor:pointer;
}
.dp-share-copy { background:#2563eb; color:#fff; }
.dp-share-copy:hover { background:#1d4ed8; }
.dp-share-close { background:#f1f5f9; color:#475569; }
.dp-share-close:hover { background:#e2e8f0; }

/* Responsive */
@media(max-width:900px) {
    .dp-panel { grid-template-columns:1fr; gap:20px; padding:20px; }
    .dp-main-img { height:300px; }
    .dp-support-grid { grid-template-columns:repeat(2,1fr); }
}
@media(max-width:600px) {
    .dp-page { padding:16px 0 36px; }
    .dp-breadcrumb { gap:4px; margin-bottom:12px; font-size:12px; }
    .dp-panel { gap:16px; padding:12px; border-radius:16px; }
    .dp-main-img { height:clamp(190px, 62vw, 250px); padding:12px; }
    .dp-info { gap:10px; }
    .dp-badges { gap:6px; }
    .dp-badge-warranty { font-size:11px; }
    .dp-name { font-size:clamp(20px, 5.4vw, 25px); line-height:1.3; }
    .dp-price-box { padding:12px 14px; }
    .dp-specs-grid { grid-template-columns:1fr; gap:7px; }
    .dp-actions { gap:8px; }
    .dp-btn { min-width:0; flex-basis:calc(50% - 4px); padding:0 8px; font-size:13px; }
    .dp-support-grid { grid-template-columns:repeat(2,1fr); }
    .dp-tabs-section { margin-top:16px; border-radius:16px; }
    .dp-tab-btn { padding:12px 16px; font-size:13px; }
    .dp-tab-content { padding:18px 14px; }
    .dp-related-section { margin-top:20px; }
}
</style>
</head>
<body>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="dp-page">
<div class="container">

<?php if ($notFound): ?>
    <div class="dp-not-found">
        <h1>Không tìm thấy sản phẩm</h1>
        <p>Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.</p>
        <a href="products.php" class="dp-btn dp-btn-buy" style="display:inline-flex;max-width:220px;">
            Xem sản phẩm khác
        </a>
    </div>
<?php else:
    $mainImg  = $images[0]['image_url'] ?? '';
    $hasStock = (int)$product['quantity'] > 0;
    $salePrice = !empty($product['sale_price']) && $product['sale_price'] > 0 ? $product['sale_price'] : null;
    $displayPrice = $salePrice ?? $product['price'];
?>

<!-- Breadcrumb -->
<nav class="dp-breadcrumb" aria-label="Breadcrumb">
    <a href="index.php">Trang chủ</a>
    <span>/</span>
    <a href="products.php">Sản phẩm</a>
    <span>/</span>
    <a href="products.php?category=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a>
    <span>/</span>
    <span><?= e($product['product_name']) ?></span>
</nav>

<!-- Panel 2 cột -->
<section class="dp-panel">

    <!-- ── Cột trái: Gallery ── -->
    <div class="dp-gallery">
        <div class="dp-main-img">
            <?php if ($mainImg): ?>
                <img src="<?= e($mainImg) ?>" alt="<?= e($product['product_name']) ?>"
                     id="dp-main-image">
            <?php else: ?>
                <span style="font-size:80px;color:#b0c4de">▦</span>
            <?php endif; ?>

        </div>

        <?php if (count($images) > 1): ?>
        <div class="dp-thumbs">
            <?php foreach ($images as $i => $img): ?>
            <button class="dp-thumb <?= $i===0?'active':'' ?>" type="button"
                    data-img="<?= e($img['image_url']) ?>"
                    onclick="dpSwitchImg(this)"
                    aria-label="Xem ảnh <?= $i+1 ?>">
                <img src="<?= e($img['image_url']) ?>" alt="" loading="lazy">
            </button>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- ── Cột phải: Thông tin ── -->
    <div class="dp-info">

        <!-- Badges -->
        <div class="dp-badges">
            <span class="dp-badge-sku">SKU: PC-<?= str_pad($product['product_id'], 3, '0', STR_PAD_LEFT) ?></span>
            <span class="dp-badge-warranty">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                Bảo hành theo linh kiện
            </span>
        </div>

        <!-- Tên -->
        <div class="dp-title-row">
            <h1 class="dp-name"><?= e($product['product_name']) ?></h1>
            <button class="dp-share-button" id="dp-share-button" type="button"
                    title="Chia sẻ sản phẩm" aria-label="Chia sẻ sản phẩm"
                    data-product-id="<?= (int)$product['product_id'] ?>"
                    data-product-name="<?= e($product['product_name']) ?>">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                     aria-hidden="true">
                    <circle cx="18" cy="5" r="3"></circle>
                    <circle cx="6" cy="12" r="3"></circle>
                    <circle cx="18" cy="19" r="3"></circle>
                    <line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line>
                    <line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line>
                </svg>
            </button>
        </div>

        <!-- Meta -->
        <div class="dp-meta">
            <span class="dp-rating-summary">
                <span class="dp-rating-stars" aria-label="Điểm đánh giá trung bình">
                    <?= (int)$reviewSummary['review_count'] > 0 ? '★' : '☆' ?>
                </span>
                <?php if ((int)$reviewSummary['review_count'] > 0): ?>
                    <?= number_format((float)$reviewSummary['average_rating'], 1) ?>
                    <span class="dp-rating-count">(<?= (int)$reviewSummary['review_count'] ?> đánh giá)</span>
                <?php else: ?>
                    <span class="dp-rating-count">Chưa có đánh giá</span>
                <?php endif; ?>
            </span>
            <span>Danh mục: <a href="products.php?category=<?= (int)$product['category_id'] ?>"><?= e($product['category_name']) ?></a></span>
        </div>

        <!-- Giá -->
        <div class="dp-price-box">
            <?php if ($salePrice): ?>
                <div class="dp-price-label">GIÁ ƯU ĐÃI</div>
                <div>
                    <span class="dp-price-main"><?= formatPrice($salePrice) ?></span>
                    <span class="dp-price-old"><?= formatPrice($product['price']) ?></span>
                </div>
            <?php else: ?>
                <div class="dp-price-label">GIÁ BÁN</div>
                <div class="dp-price-main"><?= formatPrice($product['price']) ?></div>
            <?php endif; ?>
            <div class="dp-price-note">Hỗ trợ trả góp · Giao hàng toàn quốc · Thanh toán khi nhận hàng.</div>
        </div>

        <?php
        /* Phân tích mô tả thành thông số nổi bật (lấy tối đa 6 dòng đầu) */
        $descLines = [];
        if (!empty($product['description'])) {
            $rawLines = preg_split('/\r\n|\r|\n/', trim($product['description']));
            foreach ($rawLines as $line) {
                $line = trim($line);
                if ($line !== '' && count($descLines) < 6) {
                    $descLines[] = $line;
                }
            }
        }
        ?>
        <?php if (!empty($descLines)): ?>
        <div>
            <div class="dp-specs-heading" style="font-size:13px;font-weight:700;color:#1e293b;margin-bottom:8px;">THÔNG SỐ NỔI BẬT</div>
            <div class="dp-specs-grid">
                <?php foreach ($descLines as $line): ?>
                <div class="dp-spec-item">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    <span><?= e($line) ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Số lượng + Form -->
        <?php $stockQty = max(0, (int)($product['quantity'] ?? 0)); ?>
        <?php if ($hasStock): ?>
        <form action="cart.php" method="POST" id="dp-cart-form">
            <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
            <input type="hidden" name="action"     value="add">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            <div class="dp-qty-row">
                <span>Số lượng</span>
                <div class="dp-qty-ctrl">
                    <button type="button" onclick="dpQty(-1)">−</button>
                    <input type="number" name="quantity" id="dp-qty" value="1"
                           min="1" max="<?= $stockQty ?>" required>
                    <button type="button" onclick="dpQty(1)">+</button>
                </div>
                <?php if ($stockQty > 3): ?>
                    <span class="dp-badge-stock in">Còn <?= $stockQty ?> sản phẩm</span>
                    <span class="dp-badge-stock" style="background:#f1f5f9;color:#475569;border:1px solid #e2e8f0;">Đã bán: <?= (int)($soldCount ?? 0) >= 1000 ? str_replace('.', ',', rtrim(rtrim(number_format((int)$soldCount / 1000, 1, '.', ''), '0'), '.')) . 'k' : number_format((int)($soldCount ?? 0), 0, ',', '.') ?></span>
                <?php else: ?>
                    <span class="dp-badge-stock low" style="background:#fef3c7;color:#d97706;">Chỉ còn <?= $stockQty ?> sản phẩm</span>
                <?php endif; ?>
            </div>
            <div class="dp-actions" style="margin-top:12px;">
                <button type="submit" class="dp-btn dp-btn-buy">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2 3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    Mua ngay
                </button>
                <button type="submit" class="dp-btn dp-btn-cart">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    Thêm vào giỏ
                </button>
            </div>
        </form>
        <?php else: ?>
        <div class="dp-qty-row" style="margin-bottom:12px;">
            <span class="dp-badge-stock out">● Hết hàng</span>
        </div>
        <div class="dp-actions">
            <a href="products.php" class="dp-btn dp-btn-secondary">Xem sản phẩm khác</a>
        </div>
        <?php endif; ?>
        <div class="dp-compare-row">
            <button type="button" class="compare-add-btn"
                    data-product-id="<?= (int)$product['product_id'] ?>"
                    data-slot="<?= isset($_SESSION['compare_product_ids']) ? count($_SESSION['compare_product_ids']) : 0 ?>"
                    data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                So sánh sản phẩm
            </button>
            <span class="compare-add-status" aria-live="polite"></span>
        </div>

        <!-- Hỗ trợ -->
        <div class="dp-support-grid">
            <div class="dp-support-item">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="1" y="3" width="15" height="13" rx="2"/><path d="M16 8h4l3 5v3h-7V8z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                <strong>Hỗ trợ giao hàng</strong>Theo khu vực kiểm tra linh kiện
            </div>
            <div class="dp-support-item">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                <strong>Bảo hành theo linh kiện</strong>Quy trình bảo hành chuyên nghiệp
            </div>
            <div class="dp-support-item">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                <strong>Hỗ trợ trả góp 0%</strong>Tư vấn theo chính sách riêng
            </div>
            <div class="dp-support-item">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07A19.5 19.5 0 0 1 4.69 13a19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 3.6 2.18h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L7.91 9.91a16 16 0 0 0 6.12 6.12l.91-.91a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <strong>Tư vấn cấu hình</strong>Hotline hỗ trợ build PC theo nhu cầu
            </div>
        </div>

    </div><!-- /dp-info -->
</section>

<div class="dp-share-modal" id="dp-share-modal" hidden>
    <div class="dp-share-dialog" role="dialog" aria-modal="true"
         aria-labelledby="dp-share-modal-title" aria-describedby="dp-share-modal-description">
        <h2 id="dp-share-modal-title">Chia sẻ sản phẩm</h2>
        <p id="dp-share-modal-description">Sao chép đường dẫn để gửi sản phẩm này cho người khác.</p>
        <input class="dp-share-url" id="dp-share-url" type="url" readonly
               aria-label="Đường dẫn sản phẩm">
        <div class="dp-share-modal-actions">
            <button class="dp-share-close" id="dp-share-close" type="button">Đóng</button>
            <button class="dp-share-copy" id="dp-share-copy" type="button">Sao chép liên kết</button>
        </div>
    </div>
</div>

<!-- ═══ TABS: Thông số / Mô tả / Đánh giá / Bảo hành ═══ -->
<div class="dp-tabs-section" id="dp-tabs-section">
    <div class="dp-tab-nav" role="tablist">
        <button class="dp-tab-btn active" role="tab" aria-selected="true"
                data-tab="spec" onclick="dpSwitchTab(this,'spec')">Thông số kỹ thuật</button>
        <button class="dp-tab-btn" role="tab" aria-selected="false"
                data-tab="desc" onclick="dpSwitchTab(this,'desc')">Mô tả sản phẩm</button>
        <button class="dp-tab-btn" role="tab" aria-selected="false"
                data-tab="review" onclick="dpSwitchTab(this,'review')">Đánh giá</button>
        <button class="dp-tab-btn" role="tab" aria-selected="false"
                data-tab="warranty" onclick="dpSwitchTab(this,'warranty')">Chính sách bảo hành</button>
    </div>

    <!-- Tab 1: Thông số -->
    <div class="dp-tab-content active" id="dp-tab-spec">
        <p class="dp-spec-title">Thông số kỹ thuật</p>
        <p class="dp-spec-subtitle">
            Cấu hình nổi bật của
            <a href="#"><?= e($product['product_name']) ?></a>.
        </p>
        <?php if (!empty($productSpecs)): ?>
        <table class="dp-spec-table">
            <thead>
                <tr>
                    <th style="width:200px;">Thông số</th>
                    <th>Giá trị</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($productSpecs as $spec): ?>
                <tr>
                    <td><?= e($spec['spec_name']) ?></td>
                    <td><?= nl2br(e($spec['spec_value'])) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php else: ?>
        <p style="color:#6b7a90;">Thông số kỹ thuật đang được cập nhật.</p>
        <?php endif; ?>
    </div>

    <!-- Tab 2: Mô tả -->
    <div class="dp-tab-content" id="dp-tab-desc">
        <?php if (!empty(trim((string)$product['description']))): ?>
            <div style="font-size:14px;line-height:1.85;color:#374151;">
                <?= nl2br(e($product['description'])) ?>
            </div>
        <?php else: ?>
            <p style="color:#6b7a90;">Mô tả sản phẩm đang được cập nhật.</p>
        <?php endif; ?>
    </div>

    <!-- Tab 3: Đánh giá -->
    <div class="dp-tab-content" id="dp-tab-review">
        <?php if ((int)$reviewSummary['review_count'] === 0): ?>
            <p style="color:#6b7a90;font-size:14px;">Chưa có đánh giá nào cho sản phẩm này.</p>
        <?php else: ?>
            <div class="dp-reviews-summary">
                <strong class="dp-reviews-average"><?= number_format((float)$reviewSummary['average_rating'], 1) ?>/5</strong>
                <span class="dp-review-stars" aria-label="<?= number_format((float)$reviewSummary['average_rating'], 1) ?> trên 5 sao">
                    <?= str_repeat('★', (int)round((float)$reviewSummary['average_rating'])) ?>
                    <?= str_repeat('☆', 5 - (int)round((float)$reviewSummary['average_rating'])) ?>
                </span>
                <span><?= (int)$reviewSummary['review_count'] ?> đánh giá đã xác minh</span>
            </div>
            <?php foreach ($productReviews as $review): ?>
            <?php $highlightReviewId = (int)($_GET['review_id'] ?? 0); ?>
            <article class="dp-review-item <?= ($highlightReviewId > 0 && $highlightReviewId === (int)($review['review_id'] ?? 0)) ? 'is-highlighted' : '' ?>" id="review-<?= (int)($review['review_id'] ?? 0) ?>">
                <div class="dp-review-header">
                    <strong class="dp-review-author"><?= e(reviewNameInitials($review['full_name'])) ?></strong>
                    <span class="dp-review-verified">Đã mua hàng</span>
                    <span class="dp-review-date"><?= e(date('d/m/Y', strtotime($review['created_at']))) ?></span>
                </div>
                <div class="dp-review-stars" aria-label="<?= (int)$review['rating'] ?> trên 5 sao">
                    <?= str_repeat('★', (int)$review['rating']) ?><?= str_repeat('☆', 5 - (int)$review['rating']) ?>
                </div>
                <?php if (trim((string)$review['comment']) !== ''): ?>
                    <p class="dp-review-comment"><?= e($review['comment']) ?></p>
                <?php endif; ?>
            </article>
            <?php endforeach; ?>

            <?php if ($totalReviewPages > 1): ?>
            <nav class="dp-review-pagination" aria-label="Phân trang đánh giá">
                <?php for ($pageNumber = 1; $pageNumber <= $totalReviewPages; $pageNumber++): ?>
                    <?php if ($pageNumber === $reviewPage): ?>
                        <span class="active" aria-current="page"><?= $pageNumber ?></span>
                    <?php else: ?>
                        <a href="?id=<?= (int)$product['product_id'] ?>&amp;review_page=<?= $pageNumber ?>#dp-tabs-section">
                            <?= $pageNumber ?>
                        </a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- Tab 4: Bảo hành -->
    <div class="dp-tab-content" id="dp-tab-warranty">
        <div style="font-size:14px;line-height:1.85;color:#374151;">
            <p><strong>Chính sách bảo hành linh kiện:</strong></p>
            <ul>
                <li>CPU, RAM, Mainboard: Bảo hành 36 tháng.</li>
                <li>VGA, SSD, PSU: Bảo hành 36 tháng.</li>
                <li>Case, Tản nhiệt: Bảo hành 12 tháng.</li>
                <li>Bảo hành tại cửa hàng trong vòng 7 ngày đầu có thể đổi mới nếu lỗi nhà sản xuất.</li>
            </ul>
            <p>Vui lòng liên hệ hotline để được tư vấn chi tiết.</p>
        </div>
    </div>
</div>

<!-- ═══ SẢN PHẨM LIÊN QUAN & ĐÃ XEM GẦN ĐÂY ═══ -->
<?php if (!empty($relatedProducts) || !empty($recentProducts)): ?>
<div class="dp-related-section">
    <div class="dp-related-tabs">
        <?php if (!empty($relatedProducts)): ?>
        <button class="dp-related-tab-btn active" data-panel="related"
                onclick="dpRelatedTab(this,'related')">Sản phẩm liên quan</button>
        <?php endif; ?>
        <?php if (!empty($recentProducts)): ?>
        <button class="dp-related-tab-btn <?= empty($relatedProducts)?'active':'' ?>"
                data-panel="recent" onclick="dpRelatedTab(this,'recent')">Đã xem gần đây</button>
        <?php endif; ?>
    </div>

    <?php if (!empty($relatedProducts)): ?>
    <div id="dp-panel-related">
        <div class="pc-carousel-wrap" id="carousel-related">
            <button class="pc-arrow pc-arrow-left" aria-label="Trước" disabled>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
            <div class="pc-carousel-viewport">
                <div class="pc-carousel-track">
                    <?php foreach ($relatedProducts as $rel): ?>
                    <article class="pc-card">
                        <a class="pc-card-media" href="product-detail.php?id=<?= (int)$rel['product_id'] ?>">
                            <?php if (!empty($rel['image_url'])): ?>
                                <img src="<?= e($rel['image_url']) ?>" alt="<?= e($rel['product_name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="pc-placeholder">▧</span>
                            <?php endif; ?>
                        </a>
                        <div class="pc-card-info">
                            <div class="pc-cat"><?= e($rel['category_name']) ?></div>
                            <a class="pc-name" href="product-detail.php?id=<?= (int)$rel['product_id'] ?>"><?= e($rel['product_name']) ?></a>
                            <div class="pc-price-row">
                                <?php if (!empty($rel['sale_price']) && $rel['sale_price'] > 0): ?>
                                    <span class="pc-price-old"><?= formatPrice($rel['price']) ?></span>
                                    <span class="pc-price-sale"><?= formatPrice($rel['sale_price']) ?></span>
                                <?php else: ?>
                                    <span class="pc-price"><?= formatPrice($rel['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ((int)$rel['quantity'] > 0): ?>
                                <div class="pc-stock">✓ Còn hàng</div>
                            <?php else: ?>
                                <div class="pc-stock pc-stock--out">Hết hàng</div>
                            <?php endif; ?>
                            <div class="pc-actions">
                                <a class="pc-btn-detail" href="product-detail.php?id=<?= (int)$rel['product_id'] ?>">Xem chi tiết</a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="pc-arrow pc-arrow-right" aria-label="Tiếp theo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        </div>
    </div>
    <?php endif; ?>

    <?php if (!empty($recentProducts)): ?>
    <div id="dp-panel-recent" style="display:<?= empty($relatedProducts)?'block':'none' ?>">
        <div class="pc-carousel-wrap" id="carousel-recent">
            <button class="pc-arrow pc-arrow-left" aria-label="Trước" disabled>
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M15 18l-6-6 6-6"/></svg>
            </button>
            <div class="pc-carousel-viewport">
                <div class="pc-carousel-track">
                    <?php foreach ($recentProducts as $rec): ?>
                    <article class="pc-card">
                        <a class="pc-card-media" href="product-detail.php?id=<?= (int)$rec['product_id'] ?>">
                            <?php if (!empty($rec['image_url'])): ?>
                                <img src="<?= e($rec['image_url']) ?>" alt="<?= e($rec['product_name']) ?>" loading="lazy">
                            <?php else: ?>
                                <span class="pc-placeholder">▧</span>
                            <?php endif; ?>
                        </a>
                        <div class="pc-card-info">
                            <div class="pc-cat"><?= e($rec['category_name']) ?></div>
                            <a class="pc-name" href="product-detail.php?id=<?= (int)$rec['product_id'] ?>"><?= e($rec['product_name']) ?></a>
                            <div class="pc-price-row">
                                <?php if (!empty($rec['sale_price']) && $rec['sale_price'] > 0): ?>
                                    <span class="pc-price-old"><?= formatPrice($rec['price']) ?></span>
                                    <span class="pc-price-sale"><?= formatPrice($rec['sale_price']) ?></span>
                                <?php else: ?>
                                    <span class="pc-price"><?= formatPrice($rec['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if ((int)$rec['quantity'] > 0): ?>
                                <div class="pc-stock">✓ Còn hàng</div>
                            <?php else: ?>
                                <div class="pc-stock pc-stock--out">Hết hàng</div>
                            <?php endif; ?>
                            <div class="pc-actions">
                                <a class="pc-btn-detail" href="product-detail.php?id=<?= (int)$rec['product_id'] ?>">Xem chi tiết</a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>
            </div>
            <button class="pc-arrow pc-arrow-right" aria-label="Tiếp theo">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M9 18l6-6-6-6"/></svg>
            </button>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; // end !notFound ?>

</div><!-- /container -->
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script>
/* ── Đổi ảnh chính ── */
function dpSwitchImg(btn) {
    var img = document.getElementById('dp-main-image');
    if (img) img.src = btn.dataset.img;
    document.querySelectorAll('.dp-thumb').forEach(function(t){ t.classList.remove('active'); });
    btn.classList.add('active');
}


/* ── Điều chỉnh số lượng ── */
function dpQty(delta) {
    var inp = document.getElementById('dp-qty');
    if (!inp) return;
    var val = parseInt(inp.value) + delta;
    val = Math.max(parseInt(inp.min)||1, Math.min(parseInt(inp.max)||999, val));
    inp.value = val;
}

/* ── Chia sẻ sản phẩm ── */
(function(){
    var shareButton = document.getElementById('dp-share-button');
    var modal = document.getElementById('dp-share-modal');
    var urlInput = document.getElementById('dp-share-url');
    var copyButton = document.getElementById('dp-share-copy');
    var closeButton = document.getElementById('dp-share-close');
    if (!shareButton || !modal || !urlInput || !copyButton || !closeButton) return;

    var toast;
    var toastTimer;
    var previousFocus;

    function getProductUrl() {
        var url = new URL(window.location.href);
        url.search = '';
        url.searchParams.set('id', shareButton.dataset.productId);
        url.hash = '';
        return url.href;
    }

    function showToast(message, isError) {
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'cart-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.toggle('is-error', Boolean(isError));
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function(){ toast.classList.remove('is-visible'); }, 3000);
    }

    function openModal(url) {
        urlInput.value = url;
        previousFocus = document.activeElement;
        modal.hidden = false;
        closeButton.focus();
    }

    function closeModal() {
        modal.hidden = true;
        if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
    }

    async function copyUrl() {
        try {
            var copied = false;
            if (navigator.clipboard && window.isSecureContext) {
                try {
                    await navigator.clipboard.writeText(urlInput.value);
                    copied = true;
                } catch (error) {
                    copied = false;
                }
            }
            if (!copied) {
                urlInput.focus();
                urlInput.select();
                copied = document.execCommand('copy');
            }
            if (!copied) throw new Error('Clipboard copy was rejected');
            closeModal();
            showToast('Đã sao chép liên kết');
        } catch (error) {
            showToast('Không thể sao chép liên kết. Vui lòng sao chép thủ công.', true);
        }
    }

    shareButton.addEventListener('click', async function(){
        var url = getProductUrl();
        if (navigator.share) {
            try {
                await navigator.share({
                    title: shareButton.dataset.productName,
                    text: 'Xem sản phẩm này',
                    url: url
                });
                return;
            } catch (error) {
                if (error.name === 'AbortError') return;
            }
        }
        openModal(url);
    });

    copyButton.addEventListener('click', copyUrl);
    closeButton.addEventListener('click', closeModal);
    modal.addEventListener('click', function(event){
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', function(event){
        if (event.key === 'Escape' && !modal.hidden) closeModal();
    });
})();

/* ── Tab thông số ── */
function dpSwitchTab(btn, tabId) {
    document.querySelectorAll('.dp-tab-btn').forEach(function(b){ b.classList.remove('active'); });
    document.querySelectorAll('.dp-tab-content').forEach(function(c){ c.classList.remove('active'); });
    btn.classList.add('active');
    var el = document.getElementById('dp-tab-'+tabId);
    if (el) el.classList.add('active');
}

/* ── Tab liên quan / đã xem ── */
function dpRelatedTab(btn, panelId) {
    document.querySelectorAll('.dp-related-tab-btn').forEach(function(b){ b.classList.remove('active'); });
    btn.classList.add('active');
    ['related','recent'].forEach(function(id){
        var el = document.getElementById('dp-panel-'+id);
        if (el) el.style.display = (id === panelId) ? 'block' : 'none';
    });
}

var urlParams = new URLSearchParams(window.location.search);
if (urlParams.has('review_page') || urlParams.has('review_id') || window.location.hash.indexOf('#review-') === 0 || window.location.hash === '#product-reviews') {
    var reviewTabButton = document.querySelector('.dp-tab-btn[data-tab="review"]');
    if (reviewTabButton) dpSwitchTab(reviewTabButton, 'review');
    var targetEl = (urlParams.has('review_id') ? document.getElementById('review-' + urlParams.get('review_id')) : null)
        || (window.location.hash ? document.querySelector(window.location.hash) : null)
        || document.querySelector('.dp-review-item.is-highlighted')
        || document.querySelector('.dp-tabs-section');
    if (targetEl) {
        window.addEventListener('load', function () {
            window.setTimeout(function () {
                targetEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 180);
        });
    }
}

/* ── Carousel (dùng chung với index.php) ── */
(function(){
    function getVis(){ var w=window.innerWidth; return w>=1024?4:w>=768?3:w>=376?2:1; }

    function initCarousel(wrap){
        var track=wrap.querySelector('.pc-carousel-track');
        var vp=wrap.querySelector('.pc-carousel-viewport');
        var bl=wrap.querySelector('.pc-arrow-left');
        var br=wrap.querySelector('.pc-arrow-right');
        var cards=Array.from(track.querySelectorAll('.pc-card'));
        if(!cards.length) return;
        var idx=0, vis=getVis(), gap=16;

        function setW(){
            vis=getVis();
            var w=(vp.offsetWidth - gap*(vis-1))/vis;
            cards.forEach(function(c){ c.style.width=w+'px'; });
        }
        function move(){
            var w=cards[0]?cards[0].offsetWidth:0;
            track.style.transform='translateX(-'+(idx*(w+gap))+'px)';
        }
        function updBtn(){
            bl.disabled=idx<=0;
            br.disabled=idx+vis>=cards.length;
        }
        br.addEventListener('click',function(){
            if(idx+vis<cards.length){ idx=Math.min(idx+vis,cards.length-vis); move(); updBtn(); }
        });
        bl.addEventListener('click',function(){
            if(idx>0){ idx=Math.max(idx-vis,0); move(); updBtn(); }
        });
        var rt;
        window.addEventListener('resize',function(){
            clearTimeout(rt); rt=setTimeout(function(){
                var nv=getVis();
                if(nv!==vis){ vis=nv; if(idx+vis>cards.length) idx=Math.max(0,cards.length-vis); }
                setW(); move(); updBtn();
            },120);
        });
        setW(); move(); updBtn();
    }

    document.querySelectorAll('.pc-carousel-wrap').forEach(initCarousel);
})();
</script>
<script src="assets/js/compare-button.js?v=1"></script>
</body>
</html>

