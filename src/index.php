<?php
require_once __DIR__ . '/config/database.php';

// 1. Banner đang hoạt động
$bannerList = [];
try {
    $bannerList = $conn->query("
        SELECT ma_banner AS banner_id, tieu_de AS title, noi_dung, duong_dan_anh AS url,
               lien_ket AS link, thu_tu_hien_thi AS sort_order, trang_thai AS status,
               ngay_bat_dau, ngay_ket_thuc
        FROM banner
        WHERE trang_thai = 1
          AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= NOW())
          AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc >= NOW())
        ORDER BY thu_tu_hien_thi ASC, ma_banner DESC
    ")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    error_log('Home banner load error: ' . $e->getMessage());
}

// 2. Danh mục đang hoạt động
$categories = $conn->query("
    SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name, mo_ta AS description, trang_thai AS status
    FROM danh_muc
    WHERE trang_thai = 'active'
    ORDER BY ten_danh_muc ASC
")->fetchAll(PDO::FETCH_ASSOC);

// 3. Cài đặt Flash Sale
function _homeSetting(PDO $conn, string $key, ?string $default = null): ?string {
    $s = $conn->prepare("SELECT gia_tri_cai_dat FROM cai_dat_he_thong WHERE khoa_cai_dat = ? LIMIT 1");
    $s->execute([$key]);
    $v = $s->fetchColumn();
    return $v === false ? $default : (string)$v;
}

$flashSaleEnabled = _homeSetting($conn, 'flash_sale_enabled') === '1';
$saleProducts = [];
if ($flashSaleEnabled) {
    try {
        $saleProducts = $conn->query("
            SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name,
                   p.gia_ban AS price, ct.gia_khuyen_mai AS sale_price,
                   p.so_luong AS quantity, dm.ten_danh_muc AS category_name,
                   (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
                    WHERE pi.ma_san_pham = p.ma_san_pham
                    ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
            FROM chi_tiet_khuyen_mai ct
            INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh
            INNER JOIN san_pham p ON p.ma_san_pham = ct.ma_san_pham
            LEFT JOIN danh_muc dm ON dm.ma_danh_muc = p.ma_danh_muc
            WHERE ctkm.trang_thai = 'active'
              AND ctkm.loai_chuong_trinh = 'flash_sale'
              AND ctkm.ngay_bat_dau <= NOW()
              AND ctkm.ngay_ket_thuc >= NOW()
              AND p.trang_thai = 'active'
              AND ct.gia_khuyen_mai > 0
              AND ct.gia_khuyen_mai < p.gia_ban
            ORDER BY ct.ma_chi_tiet DESC
            LIMIT 8
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('Home flash sale load error: ' . $e->getMessage());
    }
}

$flashSaleEndTimestamp = null;
$flashSaleEndAt = _homeSetting($conn, 'flash_sale_end_at', getenv('FLASH_SALE_END_AT') ?: '');
if ($flashSaleEndAt !== null && $flashSaleEndAt !== '') {
    $parsed = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:sP', $flashSaleEndAt);
    if ($parsed && $parsed->format('Y-m-d\TH:i:sP') === $flashSaleEndAt) {
        $flashSaleEndTimestamp = $parsed->getTimestamp();
    }
}

// 4. Sản phẩm mới nhất
$products = $conn->query("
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
           p.so_luong AS quantity, dm.ten_danh_muc AS category_name,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
            WHERE pi.ma_san_pham = p.ma_san_pham
            ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM san_pham p
    LEFT JOIN danh_muc dm ON dm.ma_danh_muc = p.ma_danh_muc
    WHERE p.trang_thai = 'active'
    ORDER BY p.ma_san_pham DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

require __DIR__ . '/app/Views/home/index.php';
