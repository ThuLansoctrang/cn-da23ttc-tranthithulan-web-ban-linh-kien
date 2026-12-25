<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';
require_once dirname(__DIR__) . '/includes/activity_logger.php';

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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý Flash Sale | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <style>
        .fs-tabs { display:flex; gap:8px; margin-bottom:18px; }
        .fs-tab { display:inline-flex; align-items:center; gap:7px; padding:9px 16px; border-radius:10px; border:1px solid #dbe4f0; background:#fff; color:#334155; font-size:13.5px; font-weight:600; text-decoration:none; }
        .fs-tab.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }

        .fs-top-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(320px,1fr)); gap:16px; margin-bottom:18px; }
        .fs-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 20px; box-shadow:0 2px 10px rgba(15,23,42,.04); display:flex; align-items:center; justify-content:space-between; gap:14px; }
        .fs-card-left { display:flex; align-items:center; gap:14px; }
        .fs-switch { position:relative; width:46px; height:26px; display:inline-block; flex-shrink:0; }
        .fs-switch input { opacity:0; width:0; height:0; }
        .fs-slider { position:absolute; inset:0; background:#cbd5e1; border-radius:99px; cursor:pointer; transition:.2s; }
        .fs-slider:before { content:""; position:absolute; width:20px; height:20px; left:3px; top:3px; background:#fff; border-radius:50%; transition:.2s; }
        .fs-switch input:checked + .fs-slider { background:#16a34a; }
        .fs-switch input:checked + .fs-slider:before { transform:translateX(20px); }

        .fs-pill { padding:4px 10px; border-radius:99px; font-size:12px; font-weight:600; white-space:nowrap; }
        .fs-pill.green { background:#dcfce7; color:#15803d; }
        .fs-pill.gray  { background:#f1f5f9; color:#64748b; }
        .fs-pill.blue  { background:#eff6ff; color:#2563eb; }
        .fs-pill.red   { background:#fee2e2; color:#dc2626; }

        .fs-panel { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 18px; box-shadow:0 2px 10px rgba(15,23,42,.04); }
        .fs-filters { display:flex; flex-wrap:wrap; gap:10px; align-items:center; margin-bottom:14px; }
        .fs-filters input[type="search"] { flex:1; min-width:200px; height:38px; padding:0 12px; border:1px solid #cbd5e1; border-radius:9px; font-size:13.5px; }
        .fs-filters select { height:38px; padding:0 12px; border:1px solid #cbd5e1; border-radius:9px; font-size:13.5px; background:#fff; }

        .fs-table { width:100%; border-collapse:collapse; font-size:13.5px; }
        .fs-table th { text-align:left; padding:10px 12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:700; white-space:nowrap; }
        .fs-table td { padding:10px 12px; border-bottom:1px solid #f1f5f9; vertical-align:middle; }
        .fs-prod-cell { display:flex; align-items:center; gap:10px; }
        .fs-thumb { width:40px; height:40px; border-radius:8px; object-fit:contain; background:#f8fafc; border:1px solid #e2e8f0; flex-shrink:0; }
        .fs-icon-btn { width:32px; height:32px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; display:inline-grid; place-items:center; cursor:pointer; color:#2563eb; }
        .fs-icon-btn.del { color:#dc2626; border-color:#fecaca; }

        .fs-footer { display:flex; justify-content:flex-end; align-items:center; gap:12px; margin-top:14px; flex-wrap:wrap; }
        .fs-pagi { display:flex; gap:6px; }
        .fs-pagi a { padding:6px 11px; border-radius:7px; border:1px solid #cbd5e1; background:#fff; color:#0f172a; text-decoration:none; font-size:13px; }
        .fs-pagi a.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }

        html.dark-mode .fs-card, html.dark-mode .fs-panel, html.dark-mode .fs-tab, html.dark-mode .fs-icon-btn, html.dark-mode .fs-pagi a { background:#161b22; border-color:#303b49; color:#e2e8f0; }
        html.dark-mode .fs-tab.is-active, html.dark-mode .fs-pagi a.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }
        html.dark-mode .fs-filters input, html.dark-mode .fs-filters select { background:#0f141b; border-color:#303b49; color:#f1f5f9; }
        html.dark-mode .fs-table th { border-bottom-color:#303b49; color:#94a3b8; }
        html.dark-mode .fs-table td { border-bottom-color:#1e293b; color:#f1f5f9; }
    </style>
</head>
<body class="admin-body">
<?php include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>
<main class="admin-container">

    <?php if ($msg !== ''): ?>
        <div class="alert alert-<?= e($msgType) ?>" style="margin-bottom:14px;padding:10px 14px;border-radius:10px;background:<?= $msgType==='success'?'#dcfce7':'#fee2e2' ?>;color:<?= $msgType==='success'?'#166534':'#991b1b' ?>;">
            <?= e($msg) ?>
        </div>
    <?php endif; ?>

    <?php $activeTab = ($_GET['tab'] ?? 'flash') === 'coupons' ? 'coupons' : 'flash'; ?>
    <div class="fs-tabs">
        <a href="flash-sale.php" class="fs-tab <?= $activeTab === 'flash' ? 'is-active' : '' ?>"><i class="fa-solid fa-bolt"></i> Flash Sale</a>
        <a href="flash-sale.php?tab=coupons" class="fs-tab <?= $activeTab === 'coupons' ? 'is-active' : '' ?>"><i class="fa-solid fa-ticket"></i> Mã khuyến mãi</a>
    </div>

    <?php if ($activeTab === 'coupons'):
        $coupons = json_decode(getSetting($conn, 'promo_coupons_json', '[]'), true) ?: [];
    ?>
    <div class="fs-panel">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
            <h2 style="font-size:16px;font-weight:700;margin:0;">Danh sách mã khuyến mãi</h2>
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('cp-add-modal').style.display='flex';">
                <i class="fa-solid fa-plus"></i> Thêm mã khuyến mãi
            </button>
        </div>
        <div style="overflow-x:auto;">
            <table class="fs-table">
                <thead><tr><th>Mã</th><th>Mức giảm</th><th>Đơn tối thiểu</th><th>Hạn sử dụng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                <tbody>
                    <?php if (empty($coupons)): ?>
                        <tr><td colspan="6" style="text-align:center;color:#64748b;padding:24px;">Chưa có mã khuyến mãi nào.</td></tr>
                    <?php else: foreach ($coupons as $cp): ?>
                        <tr>
                            <td><strong><?= e($cp['code']) ?></strong></td>
                            <td style="color:#dc2626;font-weight:700;"><?= $cp['type'] === 'percent' ? ('-' . (int)$cp['value'] . '%') : ('-' . fmtPrice($cp['value'])) ?></td>
                            <td><?= fmtPrice($cp['min_order'] ?? 0) ?></td>
                            <td><?= !empty($cp['expires_at']) ? e(date('d/m/Y', strtotime($cp['expires_at']))) : 'Không giới hạn' ?></td>
                            <td><span class="fs-pill <?= !empty($cp['active']) ? 'green' : 'gray' ?>"><?= !empty($cp['active']) ? 'Đang áp dụng' : 'Đã tắt' ?></span></td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="toggle_coupon">
                                        <input type="hidden" name="coupon_id" value="<?= e($cp['id']) ?>">
                                        <button type="submit" class="fs-icon-btn" title="Bật/Tắt"><i class="fa-solid fa-power-off"></i></button>
                                    </form>
                                    <form method="POST" style="margin:0;" data-confirm-title="Xác nhận xóa" data-confirm="Bạn có chắc chắn muốn xóa mã khuyến mãi này không?">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="delete_coupon">
                                        <input type="hidden" name="coupon_id" value="<?= e($cp['id']) ?>">
                                        <button type="submit" class="fs-icon-btn del" title="Xóa"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div id="cp-add-modal" onclick="if(event.target===this)this.style.display='none';" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);align-items:center;justify-content:center;z-index:1200;padding:16px;">
        <div class="admin-card" style="width:100%;max-width:440px;margin:0;padding:20px;">
            <h3 style="margin:0 0 14px;font-size:17px;">Thêm mã khuyến mãi</h3>
            <form method="POST" class="admin-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="add_coupon">
                <div class="form-group"><label class="form-label">Mã khuyến mãi *</label><input type="text" name="code" class="form-control" placeholder="VD: GIAM10" required></div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Loại giảm</label><select name="discount_type" class="form-control"><option value="percent">Phần trăm (%)</option><option value="amount">Số tiền (đ)</option></select></div>
                    <div class="form-group"><label class="form-label">Giá trị *</label><input type="number" name="discount_value" class="form-control" min="1" required></div>
                </div>
                <div class="form-row">
                    <div class="form-group"><label class="form-label">Đơn tối thiểu (đ)</label><input type="number" name="min_order" class="form-control" min="0" value="0"></div>
                    <div class="form-group"><label class="form-label">Hạn sử dụng</label><input type="date" name="expires_at" class="form-control"></div>
                </div>
                <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px;">
                    <button type="button" class="btn btn-outline" onclick="document.getElementById('cp-add-modal').style.display='none';">Hủy</button>
                    <button type="submit" class="btn btn-primary">Lưu</button>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>

    <!-- 2 thẻ trạng thái & thời gian -->
    <div class="fs-top-grid">
        <div class="fs-card">
            <div class="fs-card-left">
                <form method="POST" style="margin:0;">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="toggle_sale">
                    <input type="hidden" name="enabled" value="<?= $saleEnabled ? '0' : '1' ?>">
                    <label class="fs-switch" title="Bật/tắt Flash Sale">
                        <input type="checkbox" <?= $saleEnabled ? 'checked' : '' ?> onchange="this.form.submit()">
                        <span class="fs-slider"></span>
                    </label>
                </form>
                <div>
                    <div style="font-weight:700;font-size:15px;">Trạng thái Flash Sale</div>
                </div>
            </div>
            <span class="fs-pill <?= $saleEnabled ? 'green' : 'gray' ?>"><?= $saleEnabled ? 'Đang hoạt động' : 'Đã tắt' ?></span>
        </div>

        <div class="fs-card">
            <div class="fs-card-left">
                <div style="width:40px;height:40px;border-radius:10px;background:#eff6ff;color:#2563eb;display:grid;place-items:center;">
                    <i class="fa-regular fa-calendar"></i>
                </div>
                <div>
                    <div style="font-weight:700;font-size:15px;">Thời gian chương trình</div>
                    <div style="font-size:12.5px;color:#64748b;">
                        Từ: <strong><?= e(date('d/m/Y H:i', strtotime($flashStart))) ?></strong> – Đến: <strong><?= e(date('d/m/Y H:i', strtotime($flashEnd))) ?></strong>
                    </div>
                </div>
            </div>
            <button type="button" class="btn btn-outline btn-sm" onclick="document.getElementById('fs-time-modal').style.display='flex';">
                <i class="fa-regular fa-pen-to-square"></i> Cập nhật
            </button>
        </div>
    </div>

    <!-- Thanh tìm kiếm, lọc & bảng -->
    <div class="fs-panel">
        <form method="GET" class="fs-filters">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Tìm tên hoặc mã sản phẩm...">
            <select name="category_id" onchange="this.form.submit()">
                <option value="0">Tất cả danh mục</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['category_id'] ?>" <?= $catId === (int)$c['category_id'] ? 'selected' : '' ?>><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
            <select name="fs_status" onchange="this.form.submit()">
                <option value="">Tất cả</option>
                <option value="active" <?= $fsStatus === 'active' ? 'selected' : '' ?>>Đang áp dụng</option>
                <option value="inactive" <?= $fsStatus === 'inactive' ? 'selected' : '' ?>>Không áp dụng</option>
            </select>
            <button type="button" class="btn btn-primary btn-sm" onclick="document.getElementById('fs-add-modal').style.display='flex';">
                <i class="fa-solid fa-plus"></i> Thêm sản phẩm
            </button>
        </form>

        <div style="overflow-x:auto;">
            <table class="fs-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Danh mục</th>
                        <th>Giá gốc</th>
                        <th>Giá khuyến mãi</th>
                        <th>Giảm</th>
                        <th>Trạng thái</th>
                        <th>Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr><td colspan="7" style="text-align:center;color:#64748b;padding:24px;">Không có sản phẩm phù hợp.</td></tr>
                    <?php else: foreach ($products as $p):
                        $orig = (float)$p['price'];
                        $sale = (float)($p['sale_price'] ?? 0);
                        $isOn = $sale > 0 && $sale < $orig;
                        $pct  = $isOn ? max(1, (int)round((1 - $sale / $orig) * 100)) : 0;
                    ?>
                        <tr>
                            <td>
                                <div class="fs-prod-cell">
                                    <?php if (!empty($p['image_url'])): ?>
                                        <img class="fs-thumb" src="<?= app_url($p['image_url']) ?>" alt="">
                                    <?php endif; ?>
                                    <div>
                                        <div style="font-weight:600;"><?= e($p['product_name']) ?></div>
                                        <div style="font-size:12px;color:#64748b;">#<?= (int)$p['product_id'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><span class="fs-pill blue"><?= e($p['category_name']) ?></span></td>
                            <td><?= fmtPrice($orig) ?></td>
                            <td style="color:#dc2626;font-weight:700;"><?= $isOn ? fmtPrice($sale) : '—' ?></td>
                            <td><?= $isOn ? '<span class="fs-pill red">-' . $pct . '%</span>' : '—' ?></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <form method="POST" style="margin:0;">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="toggle_product_sale">
                                        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                        <input type="hidden" name="turn_on" value="<?= $isOn ? '0' : '1' ?>">
                                        <label class="fs-switch" style="transform:scale(0.82);" title="Bật/tắt Flash Sale sản phẩm">
                                            <input type="checkbox" <?= $isOn ? 'checked' : '' ?> onchange="this.form.submit()">
                                            <span class="fs-slider"></span>
                                        </label>
                                    </form>
                                    <span class="fs-pill <?= $isOn ? 'green' : 'gray' ?>"><?= $isOn ? 'Đang áp dụng' : 'Không áp dụng' ?></span>
                                </div>
                            </td>
                            <td>
                                <div style="display:flex;gap:6px;">
                                    <button type="button" class="fs-icon-btn" title="Sửa"
                                            onclick="openEditModal(<?= (int)$p['product_id'] ?>, '<?= e(addslashes($p['product_name'])) ?>', <?= $orig ?>, <?= $isOn ? $sale : 0 ?>)">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <?php if ($isOn): ?>
                                    <form method="POST" style="margin:0;" data-confirm-title="Xác nhận gỡ sản phẩm" data-confirm="Bạn có chắc chắn muốn gỡ sản phẩm này khỏi Flash Sale không?">
                                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                        <input type="hidden" name="action" value="remove_flash_product">
                                        <input type="hidden" name="product_id" value="<?= (int)$p['product_id'] ?>">
                                        <button type="submit" class="fs-icon-btn del" title="Xóa khỏi Flash Sale"><i class="fa-solid fa-trash"></i></button>
                                    </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>

        <div class="fs-footer">
            <form method="GET" style="margin:0;">
                <input type="hidden" name="q" value="<?= e($q) ?>">
                <input type="hidden" name="category_id" value="<?= $catId ?>">
                <input type="hidden" name="fs_status" value="<?= e($fsStatus) ?>">
                <select name="per_page" class="form-control" style="height:34px;padding:0 10px;" onchange="this.form.submit()">
                    <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>10 / trang</option>
                    <option value="20" <?= $perPage === 20 ? 'selected' : '' ?>>20 / trang</option>
                    <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50 / trang</option>
                </select>
            </form>
            <?php if ($totalPages > 1): ?>
            <div class="fs-pagi">
                <?php for ($i = 1; $i <= $totalPages; $i++):
                    $qs = http_build_query(array_filter(['q' => $q, 'category_id' => $catId, 'fs_status' => $fsStatus, 'per_page' => $perPage, 'page' => $i]));
                ?>
                    <a href="?<?= $qs ?>" class="<?= $i === $page ? 'is-active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</main>

<!-- Modal Cập nhật thời gian -->
<div id="fs-time-modal" onclick="if(event.target===this)this.style.display='none';" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);align-items:center;justify-content:center;z-index:1200;padding:16px;">
    <div class="admin-card" style="width:100%;max-width:420px;margin:0;padding:20px;">
        <h3 style="margin:0 0 14px;font-size:17px;">Cập nhật thời gian Flash Sale</h3>
        <form method="POST" class="admin-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save_schedule">
            <div class="form-group"><label class="form-label">Thời gian bắt đầu</label><input type="datetime-local" name="flash_start" class="form-control" value="<?= e($flashStart) ?>" required></div>
            <div class="form-group"><label class="form-label">Thời gian kết thúc</label><input type="datetime-local" name="flash_end" class="form-control" value="<?= e($flashEnd) ?>" required></div>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('fs-time-modal').style.display='none';">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Thêm sản phẩm -->
<div id="fs-add-modal" onclick="if(event.target===this)this.style.display='none';" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);align-items:center;justify-content:center;z-index:1200;padding:16px;">
    <div class="admin-card" style="width:100%;max-width:460px;margin:0;padding:20px;">
        <h3 style="margin:0 0 14px;font-size:17px;">Thêm sản phẩm vào Flash Sale</h3>
        <form method="POST" class="admin-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="add_flash_product">
            <div class="form-group">
                <label class="form-label">Chọn sản phẩm *</label>
                <select name="product_id" class="form-control" required>
                    <option value="">-- Chọn sản phẩm --</option>
                    <?php foreach ($addCandidates as $ap): ?>
                        <option value="<?= (int)$ap['product_id'] ?>"><?= e($ap['product_name']) ?> (<?= fmtPrice($ap['price']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Cách giảm</label><select name="discount_type" class="form-control"><option value="percent">Theo phần trăm (%)</option><option value="amount">Theo số tiền (đ)</option></select></div>
                <div class="form-group"><label class="form-label">Giá trị giảm *</label><input type="number" name="discount_value" class="form-control" min="1" step="any" required></div>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('fs-add-modal').style.display='none';">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Sửa sản phẩm -->
<div id="fs-edit-modal" onclick="if(event.target===this)this.style.display='none';" style="display:none;position:fixed;inset:0;background:rgba(15,23,42,.5);align-items:center;justify-content:center;z-index:1200;padding:16px;">
    <div class="admin-card" style="width:100%;max-width:460px;margin:0;padding:20px;">
        <h3 style="margin:0 0 14px;font-size:17px;">Cập nhật giảm giá Flash Sale</h3>
        <form method="POST" class="admin-form">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="edit_flash_product">
            <input type="hidden" name="product_id" id="edit-pid">
            <div class="form-group"><label class="form-label">Sản phẩm</label><input type="text" id="edit-pname" class="form-control" readonly></div>
            <div class="form-row">
                <div class="form-group"><label class="form-label">Cách giảm</label><select name="discount_type" class="form-control"><option value="percent">Theo phần trăm (%)</option><option value="amount">Theo số tiền (đ)</option></select></div>
                <div class="form-group"><label class="form-label">Giá trị giảm *</label><input type="number" name="discount_value" id="edit-dval" class="form-control" min="1" step="any" required></div>
            </div>
            <div style="display:flex;gap:10px;justify-content:flex-end;margin-top:12px;">
                <button type="button" class="btn btn-outline" onclick="document.getElementById('fs-edit-modal').style.display='none';">Hủy</button>
                <button type="submit" class="btn btn-primary">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(id, name, orig, sale) {
    document.getElementById('edit-pid').value = id;
    document.getElementById('edit-pname').value = name + ' (' + Number(orig).toLocaleString('vi-VN') + ' đ)';
    document.getElementById('edit-dval').value = sale > 0 ? Math.max(1, Math.round((1 - sale / orig) * 100)) : 10;
    document.getElementById('fs-edit-modal').style.display = 'flex';
}
</script>
</body>
</html>
