<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/authorization.php';
require_once __DIR__ . '/../includes/activity_logger.php';

if (!function_exists('e')) {
    function e($s): string
    {
        return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('fmtMoney')) {
    function fmtMoney($v): string
    {
        return number_format((float)$v, 0, ',', '.') . ' đ';
    }
}
if (!function_exists('fmtPct')) {
    function fmtPct(float $orig, float $sale): string
    {
        if ($orig <= 0 || $sale >= $orig) {
            return '0,00%';
        }
        $pct = (($orig - $sale) / $orig) * 100;
        return number_format($pct, 2, ',', '.') . '%';
    }
}

require_roles($conn, ['admin', 'manager']);
$isManager = (($_SESSION['role'] ?? '') === 'manager');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$ctId = max(0, (int)($_GET['id'] ?? $_POST['ma_chuong_trinh'] ?? 0));
if ($ctId <= 0) {
    header('Location: promotions.php');
    exit;
}

$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
        $msgType = 'danger';
    } else {
        $act = $_POST['action'] ?? '';
        try {
            $ctStmt = $conn->prepare("SELECT * FROM chuong_trinh_khuyen_mai WHERE ma_chuong_trinh = ?");
            $ctStmt->execute([$ctId]);
            $ctRow = $ctStmt->fetch(PDO::FETCH_ASSOC);
            if (!$ctRow) {
                throw new InvalidArgumentException('Không tìm thấy chương trình khuyến mãi.');
            }

            if ($act === 'update_program') {
                $type  = ($_POST['loai_chuong_trinh'] ?? 'normal') === 'flash_sale' ? 'flash_sale' : 'normal';
                $name  = trim((string)($_POST['ten_chuong_trinh'] ?? ''));
                $desc  = trim((string)($_POST['mo_ta'] ?? ''));
                $start = trim((string)($_POST['ngay_bat_dau'] ?? ''));
                $end   = trim((string)($_POST['ngay_ket_thuc'] ?? ''));

                if ($name === '') {
                    throw new InvalidArgumentException('Vui lòng nhập tên chương trình khuyến mãi.');
                }
                $startTs = strtotime($start);
                $endTs   = strtotime($end);
                if (!$startTs || !$endTs || $endTs <= $startTs) {
                    throw new InvalidArgumentException('Ngày kết thúc phải lớn hơn ngày bắt đầu.');
                }
                $startSql = date('Y-m-d H:i:s', $startTs);
                $endSql   = date('Y-m-d H:i:s', $endTs);

                $old = [
                    'ten_chuong_trinh'  => $ctRow['ten_chuong_trinh'],
                    'loai_chuong_trinh' => $ctRow['loai_chuong_trinh'],
                    'mo_ta'             => $ctRow['mo_ta'],
                    'ngay_bat_dau'      => $ctRow['ngay_bat_dau'],
                    'ngay_ket_thuc'     => $ctRow['ngay_ket_thuc'],
                ];
                $conn->prepare("UPDATE chuong_trinh_khuyen_mai SET ten_chuong_trinh=?, loai_chuong_trinh=?, mo_ta=?, ngay_bat_dau=?, ngay_ket_thuc=? WHERE ma_chuong_trinh=?")
                     ->execute([$name, $type, $desc !== '' ? $desc : null, $startSql, $endSql, $ctId]);
                log_activity($conn, 'update', 'flash_sale', $ctId, "Cập nhật chương trình khuyến mãi CT#$ctId: $name", $old, [
                    'ten_chuong_trinh'  => $name,
                    'loai_chuong_trinh' => $type,
                    'mo_ta'             => $desc !== '' ? $desc : null,
                    'ngay_bat_dau'      => $startSql,
                    'ngay_ket_thuc'     => $endSql,
                ]);
                $msg = "Đã cập nhật thông tin chương trình CT#$ctId.";
            } elseif ($act === 'pause_program' || $act === 'resume_program') {
                $newStatus = $act === 'pause_program' ? 'paused' : 'active';
                $label     = $newStatus === 'paused' ? 'Tạm dừng' : 'Kích hoạt';
                $conn->prepare("UPDATE chuong_trinh_khuyen_mai SET trang_thai = ? WHERE ma_chuong_trinh = ?")->execute([$newStatus, $ctId]);
                log_activity($conn, 'status_update', 'flash_sale', $ctId, "$label chương trình CT#$ctId ({$ctRow['ten_chuong_trinh']})", ['trang_thai' => $ctRow['trang_thai']], ['trang_thai' => $newStatus]);
                $msg = "Đã $label chương trình CT#$ctId.";
            } elseif ($act === 'add_item') {
                $prodId = (int)($_POST['ma_san_pham'] ?? 0);
                $rawSale = trim((string)($_POST['gia_khuyen_mai'] ?? ''));
                if (!preg_match('/^\d+$/', $rawSale)) {
                    throw new InvalidArgumentException('Giá khuyến mãi phải là số nguyên dương (VNĐ).');
                }
                $salePr = (float)$rawSale;

                $ps = $conn->prepare("SELECT ma_san_pham, ten_san_pham, gia_ban FROM san_pham WHERE ma_san_pham = ?");
                $ps->execute([$prodId]);
                $prod = $ps->fetch(PDO::FETCH_ASSOC);
                if (!$prod) {
                    throw new InvalidArgumentException('Vui lòng chọn một sản phẩm hợp lệ.');
                }

                $origPrice = (float)$prod['gia_ban'];
                if ($salePr <= 0 || $salePr >= $origPrice) {
                    throw new InvalidArgumentException('Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc (' . fmtMoney($origPrice) . ').');
                }

                // Không cho trùng sản phẩm trong cùng chương trình
                $dup = $conn->prepare("SELECT 1 FROM chi_tiet_khuyen_mai WHERE ma_chuong_trinh = ? AND ma_san_pham = ? LIMIT 1");
                $dup->execute([$ctId, $prodId]);
                if ($dup->fetch()) {
                    throw new InvalidArgumentException('Sản phẩm "' . $prod['ten_san_pham'] . '" đã có trong chương trình này.');
                }

                // Kiểm tra xung đột thời gian với chương trình active khác
                $ov = $conn->prepare("
                    SELECT ctkm.ma_chuong_trinh, ctkm.ten_chuong_trinh
                    FROM chi_tiet_khuyen_mai ct
                    INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh
                    WHERE ct.ma_san_pham = ?
                      AND ctkm.ma_chuong_trinh <> ?
                      AND ctkm.trang_thai = 'active'
                      AND ctkm.ngay_bat_dau <= ?
                      AND ctkm.ngay_ket_thuc >= ?
                    LIMIT 1
                ");
                $ov->execute([$prodId, $ctId, $ctRow['ngay_ket_thuc'], $ctRow['ngay_bat_dau']]);
                $ovRow = $ov->fetch(PDO::FETCH_ASSOC);
                if ($ovRow) {
                    throw new InvalidArgumentException('Xung đột: Sản phẩm đang áp dụng trong chương trình "' . $ovRow['ten_chuong_trinh'] . '" (CT#' . $ovRow['ma_chuong_trinh'] . ').');
                }

                $conn->prepare("INSERT INTO chi_tiet_khuyen_mai (ma_chuong_trinh, ma_san_pham, gia_khuyen_mai) VALUES (?, ?, ?)")
                     ->execute([$ctId, $prodId, $salePr]);
                log_activity($conn, 'create', 'flash_sale', $ctId, "Thêm SP#{$prodId} ({$prod['ten_san_pham']}) vào CT#{$ctId}", null, [
                    'ma_san_pham'    => $prodId,
                    'gia_khuyen_mai' => $salePr,
                ]);
                $msg = 'Đã thêm "' . $prod['ten_san_pham'] . '" vào chương trình.';
            } elseif ($act === 'edit_item') {
                $dtId    = (int)($_POST['ma_chi_tiet'] ?? 0);
                $rawSale = trim((string)($_POST['gia_khuyen_mai'] ?? ''));
                if (!preg_match('/^\d+$/', $rawSale)) {
                    throw new InvalidArgumentException('Giá khuyến mãi phải là số nguyên dương (VNĐ).');
                }
                $salePr = (float)$rawSale;

                $itStmt = $conn->prepare("
                    SELECT ct.ma_chi_tiet, ct.ma_san_pham, ct.gia_khuyen_mai, p.ten_san_pham, p.gia_ban
                    FROM chi_tiet_khuyen_mai ct
                    INNER JOIN san_pham p ON p.ma_san_pham = ct.ma_san_pham
                    WHERE ct.ma_chi_tiet = ? AND ct.ma_chuong_trinh = ?
                ");
                $itStmt->execute([$dtId, $ctId]);
                $itRow = $itStmt->fetch(PDO::FETCH_ASSOC);
                if (!$itRow) {
                    throw new InvalidArgumentException('Không tìm thấy sản phẩm trong chương trình.');
                }

                $origPrice = (float)$itRow['gia_ban'];
                if ($salePr <= 0 || $salePr >= $origPrice) {
                    throw new InvalidArgumentException('Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc (' . fmtMoney($origPrice) . ').');
                }

                $oldSale = (float)$itRow['gia_khuyen_mai'];
                $conn->prepare("UPDATE chi_tiet_khuyen_mai SET gia_khuyen_mai = ? WHERE ma_chi_tiet = ? AND ma_chuong_trinh = ?")
                     ->execute([$salePr, $dtId, $ctId]);
                log_activity($conn, 'update', 'flash_sale', $ctId, "Cập nhật giá KM SP#{$itRow['ma_san_pham']} ({$itRow['ten_san_pham']}) trong CT#{$ctId}", ['gia_khuyen_mai' => $oldSale], ['gia_khuyen_mai' => $salePr]);
                $msg = 'Đã cập nhật giá khuyến mãi cho "' . $itRow['ten_san_pham'] . '".';
            } elseif ($act === 'remove_item') {
                $dtId = (int)($_POST['ma_chi_tiet'] ?? 0);
                $oldStmt = $conn->prepare("
                    SELECT ct.ma_san_pham, ct.gia_khuyen_mai, p.ten_san_pham
                    FROM chi_tiet_khuyen_mai ct
                    INNER JOIN san_pham p ON p.ma_san_pham = ct.ma_san_pham
                    WHERE ct.ma_chi_tiet = ? AND ct.ma_chuong_trinh = ?
                ");
                $oldStmt->execute([$dtId, $ctId]);
                $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
                if (!$old) {
                    throw new InvalidArgumentException('Không tìm thấy liên kết sản phẩm.');
                }
                $conn->prepare("DELETE FROM chi_tiet_khuyen_mai WHERE ma_chi_tiet = ? AND ma_chuong_trinh = ?")->execute([$dtId, $ctId]);
                log_activity($conn, 'delete', 'flash_sale', $ctId, "Gỡ SP#{$old['ma_san_pham']} ({$old['ten_san_pham']}) khỏi CT#{$ctId}", [
                    'ma_san_pham'    => (int)$old['ma_san_pham'],
                    'gia_khuyen_mai' => (float)$old['gia_khuyen_mai'],
                ], null);
                $msg = 'Đã gỡ "' . $old['ten_san_pham'] . '" khỏi chương trình.';
            }
        } catch (Throwable $ex) {
            $msg = $ex->getMessage();
            $msgType = 'danger';
        }
    }
}

// Tải thông tin chương trình + người tạo
$ps = $conn->prepare("
    SELECT ctkm.*,
           u.ho_ten AS creator_name,
           u.email AS creator_email,
           CASE
               WHEN ctkm.trang_thai = 'ended' OR ctkm.ngay_ket_thuc < NOW() THEN 'ended'
               WHEN ctkm.trang_thai = 'paused' THEN 'paused'
               WHEN ctkm.ngay_bat_dau > NOW() THEN 'upcoming'
               ELSE 'active'
           END AS computed_status
    FROM chuong_trinh_khuyen_mai ctkm
    LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = ctkm.ma_nguoi_tao
    WHERE ctkm.ma_chuong_trinh = ?
");
$ps->execute([$ctId]);
$program = $ps->fetch(PDO::FETCH_ASSOC);
if (!$program) {
    $_SESSION['promo_flash_msg'] = 'Không tìm thấy chương trình khuyến mãi.';
    $_SESSION['promo_flash_type'] = 'danger';
    header('Location: promotions.php');
    exit;
}

// Danh sách sản phẩm trong chương trình
$is = $conn->prepare("
    SELECT ct.ma_chi_tiet, ct.ma_san_pham, ct.gia_khuyen_mai,
           p.ten_san_pham, p.gia_ban,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham = p.ma_san_pham ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM chi_tiet_khuyen_mai ct
    INNER JOIN san_pham p ON p.ma_san_pham = ct.ma_san_pham
    WHERE ct.ma_chuong_trinh = ?
    ORDER BY ct.ma_chi_tiet DESC
");
$is->execute([$ctId]);
$detailItems = $is->fetchAll(PDO::FETCH_ASSOC);
$inProgramIds = array_column($detailItems, 'ma_san_pham');

// Danh sách sản phẩm để chọn thêm (từ database)
$allProducts = $conn->query("
    SELECT p.ma_san_pham, p.ten_san_pham, p.gia_ban,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham = p.ma_san_pham ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM san_pham p
    ORDER BY p.ten_san_pham ASC
")->fetchAll(PDO::FETCH_ASSOC);

$badgeMap = [
    'active'   => ['bg-success-subtle text-success', 'Đang hoạt động'],
    'upcoming' => ['bg-primary-subtle text-primary', 'Sắp diễn ra'],
    'paused'   => ['bg-warning-subtle text-warning-emphasis', 'Tạm dừng'],
    'ended'    => ['bg-secondary-subtle text-secondary', 'Đã kết thúc'],
];
$st = $program['computed_status'];
[$bClass, $bText] = $badgeMap[$st] ?? ['bg-secondary-subtle text-secondary', $st];
$isFlash = ($program['loai_chuong_trinh'] ?? 'normal') === 'flash_sale';

$editProgPayload = [
    'loai_chuong_trinh' => $program['loai_chuong_trinh'] ?? 'normal',
    'ten_chuong_trinh'  => $program['ten_chuong_trinh'],
    'mo_ta'             => $program['mo_ta'] ?? '',
    'ngay_bat_dau'      => date('Y-m-d\TH:i', strtotime($program['ngay_bat_dau'])),
    'ngay_ket_thuc'     => date('Y-m-d\TH:i', strtotime($program['ngay_ket_thuc'])),
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Chi tiết CT#<?= (int)$program['ma_chuong_trinh'] ?> — <?= e($program['ten_chuong_trinh']) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php $pageHeading = 'Chi tiết chương trình khuyến mãi'; include __DIR__ . '/includes/sidebar.php'; ?>

<main class="admin-main container-fluid px-3 px-md-4 py-3">
    <?php if ($msg !== ''): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof window.csToast === 'function') {
                    window.csToast(<?= json_encode($msg, JSON_UNESCAPED_UNICODE) ?>, <?= json_encode($msgType === 'danger' ? 'error' : $msgType) ?>);
                }
            });
        </script>
    <?php endif; ?>

    <!-- Nút Quay lại danh sách (hàng riêng phía trên) -->
    <div class="mb-3">
        <a href="promotions.php" class="btn btn-primary btn-sm text-nowrap px-3">
            <i class="fa-solid fa-arrow-left me-1"></i>Quay lại danh sách
        </a>
    </div>

    <!-- KHU VỰC 1: THANH TIÊU ĐỀ CHƯƠNG TRÌNH -->
    <div class="card border-0 shadow-sm rounded-4 px-3 py-3 mb-3">
        <div class="d-flex flex-wrap flex-md-nowrap align-items-center justify-content-between gap-3">
            <div class="flex-grow-1" style="min-width:0;">
                <h1 class="h5 fw-bold mb-0" style="display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;line-height:1.35;" title="CT#<?= (int)$program['ma_chuong_trinh'] ?> — <?= e($program['ten_chuong_trinh']) ?>">
                    CT#<?= (int)$program['ma_chuong_trinh'] ?> — <?= e($program['ten_chuong_trinh']) ?>
                </h1>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm rounded-4 p-3 p-md-4 mb-4">
        <div class="row g-3 small">
            <div class="col-6 col-md-3 col-lg-2">
                <div class="text-muted">Mã chương trình</div>
                <div class="fw-bold fs-6">CT#<?= (int)$program['ma_chuong_trinh'] ?></div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <div class="text-muted">Loại chương trình</div>
                <?php if ($isFlash): ?>
                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="fa-solid fa-bolt me-1"></i>Flash Sale</span>
                <?php else: ?>
                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">Khuyến mãi thường</span>
                <?php endif; ?>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <div class="text-muted">Ngày bắt đầu</div>
                <div class="fw-semibold"><?= date('d/m/Y H:i', strtotime($program['ngay_bat_dau'])) ?></div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <div class="text-muted">Ngày kết thúc</div>
                <div class="fw-semibold"><?= date('d/m/Y H:i', strtotime($program['ngay_ket_thuc'])) ?></div>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <div class="text-muted">Trạng thái</div>
                <span class="badge rounded-pill <?= $bClass ?>"><?= $bText ?></span>
            </div>
            <div class="col-6 col-md-3 col-lg-2">
                <div class="text-muted">Người tạo</div>
                <div class="fw-semibold"><?= e($program['creator_name'] ?: ($program['creator_email'] ?: 'Hệ thống')) ?></div>
            </div>
            <div class="col-12">
                <div class="text-muted">Mô tả</div>
                <div><?= $program['mo_ta'] ? nl2br(e($program['mo_ta'])) : '<span class="text-muted fst-italic">Không có mô tả</span>' ?></div>
            </div>
        </div>
    </div>

    <!-- KHU VỰC 2: SẢN PHẨM TRONG CHƯƠNG TRÌNH -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h6 fw-bold mb-0 text-uppercase"><i class="fa-solid fa-boxes-stacked text-primary me-2"></i>SẢN PHẨM TRONG CHƯƠNG TRÌNH (<?= count($detailItems) ?>)</h2>
        <button type="button" class="btn btn-primary btn-sm px-3" onclick="openAddProductModal()">
            <i class="fa-solid fa-plus me-1"></i>Thêm sản phẩm
        </button>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:13.5px;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">STT</th>
                        <th>Sản phẩm</th>
                        <th class="text-end">Giá gốc</th>
                        <th class="text-end">Giá khuyến mãi</th>
                        <th class="text-end">Tiền giảm</th>
                        <th class="text-end">Phần trăm giảm</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($detailItems)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Chưa có sản phẩm nào trong chương trình này. Nhấn <strong>+ Thêm sản phẩm</strong> để bắt đầu.</td></tr>
                    <?php else: ?>
                        <?php foreach ($detailItems as $i => $it):
                            $orig = (float)$it['gia_ban'];
                            $sale = (float)$it['gia_khuyen_mai'];
                            $diff = max(0, $orig - $sale);
                            $img  = !empty($it['image_url']) ? app_url($it['image_url']) : '';
                            $editItPayload = [
                                'ma_chi_tiet'    => (int)$it['ma_chi_tiet'],
                                'ten_san_pham'   => $it['ten_san_pham'],
                                'gia_ban'        => $orig,
                                'gia_khuyen_mai' => $sale,
                            ];
                        ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                            <td style="min-width:260px;">
                                <div class="d-flex align-items-center gap-2">
                                    <?php if ($img): ?>
                                        <img src="<?= e($img) ?>" alt="" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;flex-shrink:0;">
                                    <?php else: ?>
                                        <div class="bg-light border rounded-3 d-flex align-items-center justify-content-center text-muted" style="width:44px;height:44px;flex-shrink:0;"><i class="fa-regular fa-image"></i></div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-semibold"><?= e($it['ten_san_pham']) ?></div>
                                        <div class="small text-muted">Mã SP: #<?= (int)$it['ma_san_pham'] ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-end text-muted text-decoration-line-through text-nowrap"><?= fmtMoney($orig) ?></td>
                            <td class="text-end fw-bold text-danger text-nowrap"><?= fmtMoney($sale) ?></td>
                            <td class="text-end text-success fw-semibold text-nowrap"><?= fmtMoney($diff) ?></td>
                            <td class="text-end text-nowrap"><span class="badge bg-danger-subtle text-danger"><?= fmtPct($orig, $sale) ?></span></td>
                            <td class="text-nowrap"><span class="badge rounded-pill <?= $bClass ?>"><?= $bText ?></span></td>
                            <td class="text-end pe-3 text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-item='<?= e(json_encode($editItPayload, JSON_UNESCAPED_UNICODE)) ?>' onclick="openEditItemModal(this)" title="Chỉnh sửa giá khuyến mãi"><i class="fa-solid fa-pen"></i></button>
                                <form method="POST" class="d-inline" data-confirm-title="Xác nhận gỡ sản phẩm" data-confirm="Gỡ sản phẩm này khỏi chương trình? (Không xóa sản phẩm khỏi hệ thống)">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="remove_item">
                                    <input type="hidden" name="ma_chi_tiet" value="<?= (int)$it['ma_chi_tiet'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Gỡ khỏi chương trình"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<!-- Modal Thêm sản phẩm vào chương trình -->
<div class="modal fade" id="addProductModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow" onsubmit="return validateAddItem()">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="add_item">
            <input type="hidden" name="ma_san_pham" id="ap-prod-id" value="">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Thêm sản phẩm vào chương trình</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Tìm kiếm sản phẩm theo tên hoặc mã</label>
                    <input type="text" id="ap-search" class="form-control form-control-sm" placeholder="Nhập tên hoặc mã sản phẩm..." oninput="filterProductList()">
                </div>
                <div class="border rounded-3 mb-3" style="max-height:220px;overflow-y:auto;" id="ap-list">
                    <?php foreach ($allProducts as $p):
                        $pId   = (int)$p['ma_san_pham'];
                        $pImg  = !empty($p['image_url']) ? app_url($p['image_url']) : '';
                        $added = in_array($pId, $inProgramIds, false);
                    ?>
                    <button type="button"
                            class="list-group-item list-group-item-action w-100 text-start border-0 border-bottom px-3 py-2 d-flex align-items-center justify-content-between gap-2 ap-row <?= $added ? 'bg-light text-muted' : '' ?>"
                            data-id="<?= $pId ?>"
                            data-name="<?= e($p['ten_san_pham']) ?>"
                            data-price="<?= (float)$p['gia_ban'] ?>"
                            data-img="<?= e($pImg) ?>"
                            data-added="<?= $added ? '1' : '0' ?>"
                            onclick="selectProduct(this)"
                            <?= $added ? 'disabled' : '' ?>>
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <?php if ($pImg): ?>
                                <img src="<?= e($pImg) ?>" alt="" style="width:36px;height:36px;object-fit:cover;border-radius:6px;flex-shrink:0;">
                            <?php else: ?>
                                <div class="bg-light border rounded d-flex align-items-center justify-content-center" style="width:36px;height:36px;flex-shrink:0;"><i class="fa-regular fa-image small"></i></div>
                            <?php endif; ?>
                            <div class="text-truncate">
                                <div class="fw-semibold small text-truncate"><?= e($p['ten_san_pham']) ?></div>
                                <div class="text-muted" style="font-size:11px;">Mã SP: #<?= $pId ?></div>
                            </div>
                        </div>
                        <div class="text-end text-nowrap">
                            <div class="small fw-semibold"><?= fmtMoney($p['gia_ban']) ?></div>
                            <?php if ($added): ?>
                                <span class="badge bg-secondary-subtle text-secondary" style="font-size:10px;">Đã có</span>
                            <?php endif; ?>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>

                <!-- Thông tin sản phẩm đã chọn -->
                <div id="ap-selected-box" class="bg-light rounded-3 p-3 border d-none">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <img id="ap-sel-img" src="" alt="" style="width:48px;height:48px;object-fit:cover;border-radius:8px;border:1px solid #cbd5e1;" class="d-none">
                        <div>
                            <div class="fw-bold small" id="ap-sel-name"></div>
                            <div class="text-muted" style="font-size:12px;" id="ap-sel-code"></div>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Giá bán gốc</label>
                            <input type="text" id="ap-orig" class="form-control form-control-sm bg-white" readonly value="0 đ">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Giá khuyến mãi <span class="text-danger">*</span></label>
                            <input type="number" name="gia_khuyen_mai" id="ap-sale" class="form-control form-control-sm" min="1" step="1" required oninput="calcAddDiscount()">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Tiền giảm</label>
                            <input type="text" id="ap-diff" class="form-control form-control-sm bg-white text-success fw-semibold" readonly value="0 đ">
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label small fw-semibold mb-1">Phần trăm giảm</label>
                            <input type="text" id="ap-pct" class="form-control form-control-sm bg-white text-danger fw-semibold" readonly value="0,00%">
                        </div>
                    </div>
                </div>
                <div id="ap-err" class="alert alert-danger py-1 px-2 small mt-2 d-none"></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">Lưu sản phẩm</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Chỉnh sửa giá khuyến mãi -->
<div class="modal fade" id="editItemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow" onsubmit="return validateEditItem()">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="edit_item">
            <input type="hidden" name="ma_chi_tiet" id="ei-id" value="0">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Chỉnh sửa giá khuyến mãi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="fw-semibold mb-3" id="ei-name"></div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Giá gốc hiện tại</label>
                        <input type="text" id="ei-orig" class="form-control form-control-sm bg-light" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Giá khuyến mãi mới <span class="text-danger">*</span></label>
                        <input type="number" name="gia_khuyen_mai" id="ei-sale" class="form-control form-control-sm" min="1" step="1" required oninput="calcEditDiscount()">
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Tiền giảm</label>
                        <input type="text" id="ei-diff" class="form-control form-control-sm bg-light text-success fw-semibold" readonly>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Phần trăm giảm</label>
                        <input type="text" id="ei-pct" class="form-control form-control-sm bg-light text-danger fw-semibold" readonly>
                    </div>
                </div>
                <div id="ei-err" class="alert alert-danger py-1 px-2 small mt-2 d-none"></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Chỉnh sửa chương trình -->
<div class="modal fade" id="editProgramModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" class="modal-content border-0 shadow">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="update_program">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Chỉnh sửa chương trình CT#<?= (int)$program['ma_chuong_trinh'] ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Loại chương trình <span class="text-danger">*</span></label>
                    <select name="loai_chuong_trinh" id="ep-type" class="form-select form-select-sm">
                        <option value="normal">Khuyến mãi thường</option>
                        <option value="flash_sale">Flash Sale</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tên chương trình <span class="text-danger">*</span></label>
                    <input type="text" name="ten_chuong_trinh" id="ep-name" class="form-control form-control-sm" required>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ngày bắt đầu <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="ngay_bat_dau" id="ep-start" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Ngày kết thúc <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="ngay_ket_thuc" id="ep-end" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label small fw-semibold">Mô tả (không bắt buộc)</label>
                    <textarea name="mo_ta" id="ep-desc" class="form-control form-control-sm" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const EDIT_PROG = <?= json_encode($editProgPayload, JSON_UNESCAPED_UNICODE) ?>;
let apOrigPrice = 0;
let eiOrigPrice = 0;

function fmtVnd(n) {
    return Math.round(n).toLocaleString('vi-VN') + ' đ';
}
function fmtPercent(orig, sale) {
    if (orig <= 0 || sale <= 0 || sale >= orig) return '0,00%';
    return (((orig - sale) / orig) * 100).toFixed(2).replace('.', ',') + '%';
}

function openEditProgramModal() {
    document.getElementById('ep-type').value = EDIT_PROG.loai_chuong_trinh;
    document.getElementById('ep-name').value = EDIT_PROG.ten_chuong_trinh;
    document.getElementById('ep-start').value = EDIT_PROG.ngay_bat_dau;
    document.getElementById('ep-end').value = EDIT_PROG.ngay_ket_thuc;
    document.getElementById('ep-desc').value = EDIT_PROG.mo_ta;
    new bootstrap.Modal(document.getElementById('editProgramModal')).show();
}

function openAddProductModal() {
    document.getElementById('ap-search').value = '';
    document.getElementById('ap-prod-id').value = '';
    document.getElementById('ap-sale').value = '';
    document.getElementById('ap-selected-box').classList.add('d-none');
    document.getElementById('ap-err').classList.add('d-none');
    apOrigPrice = 0;
    filterProductList();
    new bootstrap.Modal(document.getElementById('addProductModal')).show();
}

function filterProductList() {
    const q = document.getElementById('ap-search').value.trim().toLowerCase();
    document.querySelectorAll('.ap-row').forEach(row => {
        const name = (row.getAttribute('data-name') || '').toLowerCase();
        const id   = (row.getAttribute('data-id') || '').toLowerCase();
        const match = !q || name.includes(q) || ('#' + id).includes(q) || id.includes(q);
        row.classList.toggle('d-none', !match);
    });
}

function selectProduct(btn) {
    document.querySelectorAll('.ap-row').forEach(r => r.classList.remove('active'));
    btn.classList.add('active');
    const id    = btn.getAttribute('data-id');
    const name  = btn.getAttribute('data-name');
    const img   = btn.getAttribute('data-img');
    apOrigPrice = parseFloat(btn.getAttribute('data-price') || '0');

    document.getElementById('ap-prod-id').value = id;
    document.getElementById('ap-sel-name').textContent = name;
    document.getElementById('ap-sel-code').textContent = 'Mã SP: #' + id;
    const imgEl = document.getElementById('ap-sel-img');
    if (img) {
        imgEl.src = img;
        imgEl.classList.remove('d-none');
    } else {
        imgEl.classList.add('d-none');
    }
    document.getElementById('ap-orig').value = fmtVnd(apOrigPrice);
    document.getElementById('ap-sale').value = '';
    document.getElementById('ap-diff').value = '0 đ';
    document.getElementById('ap-pct').value = '0,00%';
    document.getElementById('ap-selected-box').classList.remove('d-none');
    document.getElementById('ap-err').classList.add('d-none');
    document.getElementById('ap-sale').focus();
}

function calcAddDiscount() {
    const sale = parseFloat(document.getElementById('ap-sale').value || '0');
    if (apOrigPrice > 0 && sale > 0 && sale < apOrigPrice) {
        document.getElementById('ap-diff').value = fmtVnd(apOrigPrice - sale);
        document.getElementById('ap-pct').value = fmtPercent(apOrigPrice, sale);
    } else {
        document.getElementById('ap-diff').value = '0 đ';
        document.getElementById('ap-pct').value = '0,00%';
    }
}

function validateAddItem() {
    const err = document.getElementById('ap-err');
    const prodId = document.getElementById('ap-prod-id').value;
    const sale = parseFloat(document.getElementById('ap-sale').value || '0');
    if (!prodId) {
        err.textContent = 'Vui lòng chọn một sản phẩm từ danh sách.';
        err.classList.remove('d-none');
        return false;
    }
    if (sale <= 0 || sale >= apOrigPrice) {
        err.textContent = 'Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc (' + fmtVnd(apOrigPrice) + ').';
        err.classList.remove('d-none');
        return false;
    }
    err.classList.add('d-none');
    return true;
}

function openEditItemModal(btn) {
    const d = JSON.parse(btn.getAttribute('data-item'));
    eiOrigPrice = parseFloat(d.gia_ban || '0');
    document.getElementById('ei-id').value = d.ma_chi_tiet;
    document.getElementById('ei-name').textContent = d.ten_san_pham;
    document.getElementById('ei-orig').value = fmtVnd(eiOrigPrice);
    document.getElementById('ei-sale').value = d.gia_khuyen_mai;
    document.getElementById('ei-err').classList.add('d-none');
    calcEditDiscount();
    new bootstrap.Modal(document.getElementById('editItemModal')).show();
}

function calcEditDiscount() {
    const sale = parseFloat(document.getElementById('ei-sale').value || '0');
    if (eiOrigPrice > 0 && sale > 0 && sale < eiOrigPrice) {
        document.getElementById('ei-diff').value = fmtVnd(eiOrigPrice - sale);
        document.getElementById('ei-pct').value = fmtPercent(eiOrigPrice, sale);
    } else {
        document.getElementById('ei-diff').value = '0 đ';
        document.getElementById('ei-pct').value = '0,00%';
    }
}

function validateEditItem() {
    const err = document.getElementById('ei-err');
    const sale = parseFloat(document.getElementById('ei-sale').value || '0');
    if (sale <= 0 || sale >= eiOrigPrice) {
        err.textContent = 'Giá khuyến mãi phải lớn hơn 0 và nhỏ hơn giá gốc (' + fmtVnd(eiOrigPrice) + ').';
        err.classList.remove('d-none');
        return false;
    }
    err.classList.add('d-none');
    return true;
}
</script>
</body>
</html>
