<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/includes/activity_logger.php';

if (!function_exists('e')) {  }
function fmtPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; }

require_roles($conn, ['admin', 'manager']);
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function getSetting(PDO $conn, string $key, string $default = ''): string
{
    $s = $conn->prepare("SELECT gia_tri_cai_dat FROM cai_dat_he_thong WHERE khoa_cai_dat = ? LIMIT 1");
    $s->execute([$key]);
    $v = $s->fetchColumn();
    return $v !== false ? (string)$v : $default;
}

function saveSetting(PDO $conn, string $key, string $val): void
{
    $conn->prepare("INSERT INTO cai_dat_he_thong (khoa_cai_dat, gia_tri_cai_dat) VALUES (?, ?) ON DUPLICATE KEY UPDATE gia_tri_cai_dat = VALUES(gia_tri_cai_dat)")
         ->execute([$key, $val]);
}

$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Phiên không hợp lệ. Vui lòng tải lại trang.';
        $msgType = 'danger';
    } else {
        $act = $_POST['action'] ?? '';
        try {
            if ($act === 'toggle_sale') {
                $en = ($_POST['enabled'] ?? '') === '1' ? '1' : '0';
                $oldEn = getSetting($conn, 'flash_sale_enabled', '1');
                saveSetting($conn, 'flash_sale_enabled', $en);
                log_activity($conn, 'status_update', 'flash_sale', null, $en === '1' ? 'Bật chương trình Flash Sale' : 'Tắt chương trình Flash Sale', ['trang_thai' => $oldEn], ['trang_thai' => $en]);
                $msg = $en === '1' ? 'Đã bật chương trình Flash Sale.' : 'Đã tắt chương trình Flash Sale.';
            } elseif ($act === 'save_schedule') {
                $st = trim($_POST['flash_start'] ?? '');
                $en = trim($_POST['flash_end'] ?? '');
                if ($st === '' || $en === '' || strtotime($en) <= strtotime($st)) {
                    throw new InvalidArgumentException('Thời gian kết thúc phải sau thời gian bắt đầu.');
                }
                $oldSt = getSetting($conn, 'flash_sale_start', '');
                $oldEn = getSetting($conn, 'flash_sale_end', '');
                saveSetting($conn, 'flash_sale_start', $st);
                saveSetting($conn, 'flash_sale_end', $en);
                log_activity($conn, 'update', 'flash_sale', null, 'Cập nhật lịch trình Flash Sale', ['bat_dau_flash_sale' => $oldSt, 'ket_thuc_flash_sale' => $oldEn], ['bat_dau_flash_sale' => $st, 'ket_thuc_flash_sale' => $en]);
                $msg = 'Đã cập nhật thời gian chương trình Flash Sale.';
            } elseif ($act === 'add_flash_product' || $act === 'edit_flash_product') {
                $pid = (int)($_POST['product_id'] ?? 0);
                $dType = ($_POST['discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
                $dVal = (float)($_POST['discount_value'] ?? 0);
                $ps = $conn->prepare("SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.gia_ban AS price, (SELECT km.gia_khuyen_mai FROM khuyen_mai km WHERE km.ma_san_pham = p.ma_san_pham AND km.trang_thai = 'active' AND km.ngay_bat_dau <= NOW() AND km.ngay_ket_thuc >= NOW() ORDER BY km.gia_khuyen_mai ASC LIMIT 1) AS sale_price, p.so_luong AS quantity, p.trang_thai AS status FROM san_pham p WHERE p.ma_san_pham = ?");
                $ps->execute([$pid]);
                $prod = $ps->fetch(PDO::FETCH_ASSOC);
                if (!$prod || $prod['status'] !== 'active' || (int)$prod['quantity'] <= 0) {
                    throw new InvalidArgumentException('Sản phẩm không hợp lệ hoặc đã hết hàng.');
                }
                if ($dVal <= 0) {
                    throw new InvalidArgumentException('Giá trị giảm phải lớn hơn 0.');
                }
                $orig = (float)$prod['price'];
                $sale = $dType === 'percent' ? round($orig * (1 - $dVal / 100), -3) : round($orig - $dVal, -3);
                if ($sale <= 0 || $sale >= $orig) {
                    throw new InvalidArgumentException('Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc.');
                }
                $activeKm = $conn->prepare("SELECT ma_khuyen_mai FROM khuyen_mai WHERE ma_san_pham = ? AND trang_thai = 'active' AND ngay_bat_dau <= NOW() AND ngay_ket_thuc >= NOW() ORDER BY ma_khuyen_mai DESC LIMIT 1");
                $activeKm->execute([$pid]);
                $kmId = $activeKm->fetchColumn();
                if ($kmId) {
                    $conn->prepare("UPDATE khuyen_mai SET gia_khuyen_mai = ? WHERE ma_khuyen_mai = ?")->execute([$sale, (int)$kmId]);
                } else {
                    $stVal = str_replace('T', ' ', getSetting($conn, 'flash_sale_start', date('Y-m-d H:i:s')));
                    $enVal = str_replace('T', ' ', getSetting($conn, 'flash_sale_end', date('Y-m-d H:i:s', strtotime('+7 days'))));
                    if (strtotime($enVal) <= strtotime($stVal)) {
                        $stVal = date('Y-m-d H:i:s');
                        $enVal = date('Y-m-d H:i:s', strtotime('+7 days'));
                    }
                    $conn->prepare("INSERT INTO khuyen_mai (ma_san_pham, ten_khuyen_mai, gia_khuyen_mai, ngay_bat_dau, ngay_ket_thuc, trang_thai, ma_nguoi_tao) VALUES (?, ?, ?, ?, ?, 'active', ?)")
                         ->execute([$pid, 'Flash Sale - ' . $prod['product_name'], $sale, $stVal, $enVal, !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null]);
                }
                log_activity($conn, $act === 'add_flash_product' ? 'create' : 'update', 'flash_sale', $pid, ($act === 'add_flash_product' ? 'Thêm ' : 'Cập nhật ') . $prod['product_name'] . ' trong Flash Sale', ['gia_khuyen_mai' => $prod['sale_price']], ['gia_khuyen_mai' => $sale]);
                $msg = ($act === 'add_flash_product' ? 'Đã thêm ' : 'Đã cập nhật ') . $prod['product_name'] . ' vào Flash Sale.';
            } elseif ($act === 'remove_flash_product') {
                $pid = (int)($_POST['product_id'] ?? 0);
                $oldSale = $conn->prepare("SELECT p.ten_san_pham, (SELECT km.gia_khuyen_mai FROM khuyen_mai km WHERE km.ma_san_pham = p.ma_san_pham AND km.trang_thai = 'active' AND km.ngay_bat_dau <= NOW() AND km.ngay_ket_thuc >= NOW() LIMIT 1) AS gia_khuyen_mai FROM san_pham p WHERE p.ma_san_pham = ?");
                $oldSale->execute([$pid]);
                $oldRow = $oldSale->fetch(PDO::FETCH_ASSOC);
                $conn->prepare("UPDATE khuyen_mai SET trang_thai = 'ended' WHERE ma_san_pham = ? AND trang_thai = 'active' AND ngay_ket_thuc >= NOW()")->execute([$pid]);
                if ($oldRow) {
                    log_activity($conn, 'delete', 'flash_sale', $pid, 'Gỡ sản phẩm khỏi Flash Sale: ' . $oldRow['ten_san_pham'], ['gia_khuyen_mai' => $oldRow['gia_khuyen_mai']], ['gia_khuyen_mai' => null]);
                }
                $msg = 'Đã gỡ sản phẩm khỏi Flash Sale.';
            } elseif ($act === 'add_coupon') {
                $code = strtoupper(trim($_POST['code'] ?? ''));
                $cType = ($_POST['discount_type'] ?? 'percent') === 'amount' ? 'amount' : 'percent';
                $cVal = (float)($_POST['discount_value'] ?? 0);
                $minOrd = max(0, (float)($_POST['min_order'] ?? 0));
                $exp = trim($_POST['expires_at'] ?? '');
                if ($code === '' || $cVal <= 0) {
                    throw new InvalidArgumentException('Vui lòng nhập mã và mức giảm hợp lệ.');
                }
                $coupons = json_decode(getSetting($conn, 'promo_coupons_json', '[]'), true) ?: [];
                $coupons[] = [
                    'id' => uniqid('cp_'),
                    'code' => $code,
                    'type' => $cType,
                    'value' => $cVal,
                    'min_order' => $minOrd,
                    'expires_at' => $exp,
                    'active' => true,
                ];
                saveSetting($conn, 'promo_coupons_json', json_encode($coupons, JSON_UNESCAPED_UNICODE));
                $msg = "Đã thêm mã khuyến mãi $code.";
            } elseif ($act === 'toggle_coupon' || $act === 'delete_coupon') {
                $cid = trim($_POST['coupon_id'] ?? '');
                $coupons = json_decode(getSetting($conn, 'promo_coupons_json', '[]'), true) ?: [];
                if ($act === 'delete_coupon') {
                    $coupons = array_values(array_filter($coupons, fn($c) => ($c['id'] ?? '') !== $cid));
                    $msg = 'Đã xóa mã khuyến mãi.';
                } else {
                    foreach ($coupons as &$c) {
                        if (($c['id'] ?? '') === $cid) $c['active'] = empty($c['active']);
                    }
                    unset($c);
                    $msg = 'Đã cập nhật trạng thái mã khuyến mãi.';
                }
                saveSetting($conn, 'promo_coupons_json', json_encode($coupons, JSON_UNESCAPED_UNICODE));
            } elseif ($act === 'toggle_product_sale') {
                $pid = (int)($_POST['product_id'] ?? 0);
                $turnOn = ($_POST['turn_on'] ?? '') === '1';
                if ($turnOn) {
                    $ps = $conn->prepare("SELECT gia_ban FROM san_pham WHERE ma_san_pham = ? AND trang_thai = 'active'");
                    $ps->execute([$pid]);
                    $orig = (float)$ps->fetchColumn();
                    if ($orig > 0) {
                        $sale = round($orig * 0.9, -3);
                        if ($sale > 0 && $sale < $orig) {
                            $stVal = date('Y-m-d H:i:s');
                            $enVal = date('Y-m-d H:i:s', strtotime('+7 days'));
                            $conn->prepare("INSERT INTO khuyen_mai (ma_san_pham, ten_khuyen_mai, gia_khuyen_mai, ngay_bat_dau, ngay_ket_thuc, trang_thai, ma_nguoi_tao) VALUES (?, 'Flash Sale nhanh', ?, ?, ?, 'active', ?)")
                                 ->execute([$pid, $sale, $stVal, $enVal, !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null]);
                        }
                    }
                    $msg = 'Đã bật Flash Sale cho sản phẩm.';
                } else {
                    $conn->prepare("UPDATE khuyen_mai SET trang_thai = 'ended' WHERE ma_san_pham = ? AND trang_thai = 'active' AND ngay_ket_thuc >= NOW()")->execute([$pid]);
                    $msg = 'Đã tắt Flash Sale cho sản phẩm.';
                }
            }
        } catch (Throwable $ex) {
            $msg = $ex->getMessage();
            $msgType = 'danger';
        }
    }
}

$saleEnabled = getSetting($conn, 'flash_sale_enabled', '1') === '1';
$flashStart  = getSetting($conn, 'flash_sale_start', date('Y-m-d\T00:00'));
$flashEnd    = getSetting($conn, 'flash_sale_end', date('Y-m-d\T23:59', strtotime('+7 days')));

$q        = trim($_GET['q'] ?? '');
$catId    = max(0, (int)($_GET['category_id'] ?? 0));
$fsStatus = $_GET['fs_status'] ?? '';
$perPage  = (int)($_GET['per_page'] ?? 10);
if (!in_array($perPage, [10, 20, 50], true)) $perPage = 10;
$page     = max(1, (int)($_GET['page'] ?? 1));

$where = ["p.trang_thai = 'active'"];
$params = [];
if ($q !== '') {
    if (preg_match('/^#?(\d+)$/', $q, $m)) {
        $where[] = "(p.ma_san_pham = ? OR p.ten_san_pham LIKE ?)";
        $params[] = (int)$m[1];
        $params[] = '%' . $q . '%';
    } else {
        $where[] = "p.ten_san_pham LIKE ?";
        $params[] = '%' . $q . '%';
    }
}
if ($catId > 0) {
    $where[] = "p.ma_danh_muc = ?";
    $params[] = $catId;
}
$activeKmExists = "EXISTS (SELECT 1 FROM khuyen_mai km WHERE km.ma_san_pham = p.ma_san_pham AND km.trang_thai = 'active' AND km.ngay_bat_dau <= NOW() AND km.ngay_ket_thuc >= NOW() AND km.gia_khuyen_mai > 0 AND km.gia_khuyen_mai < p.gia_ban)";
if ($fsStatus === 'inactive') {
    $where[] = "NOT $activeKmExists";
} else {
    $where[] = "$activeKmExists";
}
$whereSql = implode(' AND ', $where);

$cntStmt = $conn->prepare("SELECT COUNT(*) FROM san_pham p WHERE $whereSql");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$listStmt = $conn->prepare("
    SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.gia_ban AS price,
           (SELECT km.gia_khuyen_mai FROM khuyen_mai km WHERE km.ma_san_pham = p.ma_san_pham AND km.trang_thai = 'active' AND km.ngay_bat_dau <= NOW() AND km.ngay_ket_thuc >= NOW() ORDER BY km.gia_khuyen_mai ASC LIMIT 1) AS sale_price,
           p.so_luong AS quantity,
           COALESCE(c.ten_danh_muc, 'Khác') AS category_name,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham = p.ma_san_pham ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM san_pham p
    LEFT JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
    WHERE $whereSql
    ORDER BY $activeKmExists DESC, p.ma_san_pham DESC
    LIMIT $perPage OFFSET $offset
");
$listStmt->execute($params);
$products = $listStmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);
$addCandidates = $conn->query("SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.gia_ban AS price FROM san_pham p WHERE p.trang_thai = 'active' AND p.so_luong > 0 AND NOT $activeKmExists ORDER BY p.ten_san_pham ASC")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = 'Quản lý Flash Sale';
?>




