<?php
$conn = \App\Core\Database::getConnection();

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


