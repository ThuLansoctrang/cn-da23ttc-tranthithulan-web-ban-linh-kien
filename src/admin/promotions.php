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

require_roles($conn, ['admin', 'manager']);
$isManager = (($_SESSION['role'] ?? '') === 'manager');

// Chuyển hướng liên kết cũ ?detail=ID sang trang chi tiết riêng
if (!empty($_GET['detail']) && (int)$_GET['detail'] > 0) {
    header('Location: promotion-detail.php?id=' . (int)$_GET['detail']);
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$msg = $_SESSION['promo_flash_msg'] ?? '';
$msgType = $_SESSION['promo_flash_type'] ?? 'success';
unset($_SESSION['promo_flash_msg'], $_SESSION['promo_flash_type']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
        $msgType = 'danger';
    } else {
        $act = $_POST['action'] ?? '';
        try {
            if ($act === 'save_program') {
                $ctId  = (int)($_POST['ma_chuong_trinh'] ?? 0);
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

                if ($ctId > 0) {
                    $oldStmt = $conn->prepare("SELECT ten_chuong_trinh, loai_chuong_trinh, mo_ta, ngay_bat_dau, ngay_ket_thuc, trang_thai FROM chuong_trinh_khuyen_mai WHERE ma_chuong_trinh = ?");
                    $oldStmt->execute([$ctId]);
                    $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$old) {
                        throw new InvalidArgumentException('Không tìm thấy chương trình.');
                    }
                    if ($old['trang_thai'] === 'ended' || strtotime($old['ngay_ket_thuc']) < time()) {
                        throw new InvalidArgumentException('Không thể chỉnh sửa chương trình đã kết thúc.');
                    }
                    $conn->prepare("UPDATE chuong_trinh_khuyen_mai SET ten_chuong_trinh=?, loai_chuong_trinh=?, mo_ta=?, ngay_bat_dau=?, ngay_ket_thuc=? WHERE ma_chuong_trinh=?")
                         ->execute([$name, $type, $desc !== '' ? $desc : null, $startSql, $endSql, $ctId]);
                    log_activity($conn, 'update', 'flash_sale', $ctId, "Cập nhật chương trình khuyến mãi #$ctId: $name", $old, [
                        'ten_chuong_trinh'  => $name,
                        'loai_chuong_trinh' => $type,
                        'mo_ta'             => $desc !== '' ? $desc : null,
                        'ngay_bat_dau'      => $startSql,
                        'ngay_ket_thuc'     => $endSql,
                    ]);
                    $msg = "Đã cập nhật chương trình CT#$ctId.";
                } else {
                    $creatorId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
                    $conn->prepare("INSERT INTO chuong_trinh_khuyen_mai (ten_chuong_trinh, loai_chuong_trinh, mo_ta, ngay_bat_dau, ngay_ket_thuc, trang_thai, ma_nguoi_tao) VALUES (?, ?, ?, ?, ?, 'active', ?)")
                         ->execute([$name, $type, $desc !== '' ? $desc : null, $startSql, $endSql, $creatorId]);
                    $newId = (int)$conn->lastInsertId();
                    log_activity($conn, 'create', 'flash_sale', $newId, "Tạo chương trình khuyến mãi #$newId: $name", null, [
                        'ten_chuong_trinh'  => $name,
                        'loai_chuong_trinh' => $type,
                        'mo_ta'             => $desc !== '' ? $desc : null,
                        'ngay_bat_dau'      => $startSql,
                        'ngay_ket_thuc'     => $endSql,
                        'trang_thai'        => 'active',
                    ]);
                    $msg = "Đã tạo chương trình khuyến mãi CT#$newId.";
                }
            } elseif ($act === 'pause_program' || $act === 'resume_program') {
                $ctId = (int)($_POST['ma_chuong_trinh'] ?? 0);
                $oldStmt = $conn->prepare("SELECT ten_chuong_trinh, trang_thai, ngay_ket_thuc FROM chuong_trinh_khuyen_mai WHERE ma_chuong_trinh = ?");
                $oldStmt->execute([$ctId]);
                $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
                if (!$old) {
                    throw new InvalidArgumentException('Không tìm thấy chương trình.');
                }
                if ($old['trang_thai'] === 'ended' || strtotime($old['ngay_ket_thuc']) < time()) {
                    throw new InvalidArgumentException('Không thể thay đổi trạng thái chương trình đã kết thúc.');
                }
                $newStatus = $act === 'pause_program' ? 'paused' : 'active';
                $label     = $newStatus === 'paused' ? 'Tạm dừng' : 'Kích hoạt';
                $conn->prepare("UPDATE chuong_trinh_khuyen_mai SET trang_thai = ? WHERE ma_chuong_trinh = ?")->execute([$newStatus, $ctId]);
                log_activity($conn, 'status_update', 'flash_sale', $ctId, "$label chương trình CT#$ctId ({$old['ten_chuong_trinh']})", ['trang_thai' => $old['trang_thai']], ['trang_thai' => $newStatus]);
                $msg = "Đã $label chương trình CT#$ctId.";
            } elseif ($act === 'delete_program') {
                $ctId = (int)($_POST['ma_chuong_trinh'] ?? 0);
                $conn->beginTransaction();
                $oldStmt = $conn->prepare("SELECT ten_chuong_trinh, loai_chuong_trinh, ngay_bat_dau, ngay_ket_thuc, trang_thai FROM chuong_trinh_khuyen_mai WHERE ma_chuong_trinh = ?");
                $oldStmt->execute([$ctId]);
                $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
                if (!$old) {
                    $conn->rollBack();
                    throw new InvalidArgumentException('Không tìm thấy chương trình.');
                }
                $conn->prepare("DELETE FROM chi_tiet_khuyen_mai WHERE ma_chuong_trinh = ?")->execute([$ctId]);
                $conn->prepare("DELETE FROM chuong_trinh_khuyen_mai WHERE ma_chuong_trinh = ?")->execute([$ctId]);
                $conn->commit();
                log_activity($conn, 'delete', 'flash_sale', $ctId, "Xóa chương trình CT#$ctId ({$old['ten_chuong_trinh']})", $old, null);
                $msg = "Đã xóa chương trình CT#$ctId.";
            }
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $msg = $ex->getMessage();
            $msgType = 'danger';
        }
    }
}

$statRow = $conn->query("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(CASE WHEN trang_thai = 'active' AND ngay_bat_dau <= NOW() AND ngay_ket_thuc >= NOW() THEN 1 ELSE 0 END), 0) AS active_cnt,
        COALESCE(SUM(CASE WHEN trang_thai = 'active' AND ngay_bat_dau > NOW() THEN 1 ELSE 0 END), 0) AS upcoming_cnt,
        COALESCE(SUM(CASE WHEN trang_thai = 'ended' OR ngay_ket_thuc < NOW() THEN 1 ELSE 0 END), 0) AS ended_cnt
    FROM chuong_trinh_khuyen_mai
")->fetch(PDO::FETCH_ASSOC);

$keyword      = trim((string)($_GET['q'] ?? ''));
$typeFilter   = trim((string)($_GET['type'] ?? ''));
$statusFilter = trim((string)($_GET['status'] ?? ''));
$dateFrom     = trim((string)($_GET['date_from'] ?? ''));
$dateTo       = trim((string)($_GET['date_to'] ?? ''));
$perPage      = 15;
$page         = max(1, (int)($_GET['page'] ?? 1));

$where = ['1=1'];
$params = [];
if ($keyword !== '') {
    $kwNum = preg_replace('/[^0-9]/', '', $keyword);
    if ($kwNum !== '' && (stripos($keyword, 'CT') === 0 || ctype_digit($keyword))) {
        $where[] = '(ctkm.ma_chuong_trinh = ? OR ctkm.ten_chuong_trinh LIKE ?)';
        $params[] = (int)$kwNum;
        $params[] = '%' . $keyword . '%';
    } else {
        $where[] = 'ctkm.ten_chuong_trinh LIKE ?';
        $params[] = '%' . $keyword . '%';
    }
}
if (in_array($typeFilter, ['flash_sale', 'normal'], true)) {
    $where[] = 'ctkm.loai_chuong_trinh = ?';
    $params[] = $typeFilter;
}
if ($statusFilter === 'active') {
    $where[] = "ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW()";
} elseif ($statusFilter === 'upcoming') {
    $where[] = "ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau > NOW()";
} elseif ($statusFilter === 'paused') {
    $where[] = "ctkm.trang_thai = 'paused' AND ctkm.ngay_ket_thuc >= NOW()";
} elseif ($statusFilter === 'ended') {
    $where[] = "(ctkm.trang_thai = 'ended' OR ctkm.ngay_ket_thuc < NOW())";
}
if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
    $where[] = 'ctkm.ngay_ket_thuc >= ?';
    $params[] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
    $where[] = 'ctkm.ngay_bat_dau <= ?';
    $params[] = $dateTo . ' 23:59:59';
}
$whereSql = implode(' AND ', $where);

$cntStmt = $conn->prepare("SELECT COUNT(*) FROM chuong_trinh_khuyen_mai ctkm WHERE $whereSql");
$cntStmt->execute($params);
$totalRows = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$progStmt = $conn->prepare("
    SELECT ctkm.*,
           (SELECT COUNT(*) FROM chi_tiet_khuyen_mai ct WHERE ct.ma_chuong_trinh = ctkm.ma_chuong_trinh) AS product_count,
           CASE
               WHEN ctkm.trang_thai = 'ended' OR ctkm.ngay_ket_thuc < NOW() THEN 'ended'
               WHEN ctkm.trang_thai = 'paused' THEN 'paused'
               WHEN ctkm.ngay_bat_dau > NOW() THEN 'upcoming'
               ELSE 'active'
           END AS computed_status
    FROM chuong_trinh_khuyen_mai ctkm
    WHERE $whereSql
    ORDER BY
        CASE
            WHEN ctkm.trang_thai = 'ended' OR ctkm.ngay_ket_thuc < NOW() THEN 4
            WHEN ctkm.trang_thai = 'paused' THEN 3
            WHEN ctkm.ngay_bat_dau > NOW() THEN 1
            ELSE 2
        END ASC,
        ctkm.ngay_bat_dau ASC,
        ctkm.ma_chuong_trinh ASC
    LIMIT $perPage OFFSET $offset
");
$progStmt->execute($params);
$programs = $progStmt->fetchAll(PDO::FETCH_ASSOC);

$badgeMap = [
    'active'   => ['bg-success-subtle text-success', 'Đang hoạt động'],
    'upcoming' => ['bg-primary-subtle text-primary', 'Sắp diễn ra'],
    'paused'   => ['bg-warning-subtle text-warning-emphasis', 'Tạm dừng'],
    'ended'    => ['bg-secondary-subtle text-secondary', 'Đã kết thúc'],
];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Quản lý khuyến mãi — <?= $isManager ? 'Manager' : 'Admin' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <style>
        #promo-filter-form .form-control,
        #promo-filter-form .form-select {
            height: 40px;
        }
        #promo-filter-btn {
            width: 94px !important;
            height: 32px !important;
            padding: 0 14px !important;
            flex: 0 0 auto !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            line-height: 1.2 !important;
            white-space: nowrap;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 7px !important;
        }
        #promo-filter-btn i {
            font-size: 16px;
            line-height: 1;
            margin: 0 !important;
        }
        #promo-reset-btn {
            width: 94px !important;
            height: 32px !important;
            padding: 0 14px !important;
            flex: 0 0 auto !important;
            font-size: 14px !important;
            font-weight: 600 !important;
            line-height: 1.2 !important;
            white-space: nowrap;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 7px !important;
            color: #334155;
            background-color: #f8fafc;
        }
        #promo-reset-btn i {
            font-size: 15px;
            line-height: 1;
            margin: 0 !important;
        }
    </style>
</head>
<body class="admin-body">
<?php $pageHeading = 'Quản lý khuyến mãi'; include __DIR__ . '/includes/sidebar.php'; ?>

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

    <!-- Thanh tiêu đề -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0 text-uppercase">QUẢN LÝ KHUYẾN MÃI</h1>
    </div>

    <!-- 4 thẻ thống kê -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="small text-muted fw-semibold">Tổng chương trình</div>
                <div class="h3 fw-bold mb-0 text-dark"><?= (int)$statRow['total'] ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="small text-muted fw-semibold">Đang hoạt động</div>
                <div class="h3 fw-bold mb-0 text-success"><?= (int)$statRow['active_cnt'] ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="small text-muted fw-semibold">Sắp diễn ra</div>
                <div class="h3 fw-bold mb-0 text-primary"><?= (int)$statRow['upcoming_cnt'] ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-4 p-3 h-100">
                <div class="small text-muted fw-semibold">Đã kết thúc</div>
                <div class="h3 fw-bold mb-0 text-secondary"><?= (int)$statRow['ended_cnt'] ?></div>
            </div>
        </div>
    </div>

    <!-- Bộ lọc -->
    <div class="card border-0 shadow-sm rounded-4 p-3 mb-3">
        <form method="GET" id="promo-filter-form" class="row g-2 align-items-end">
            <div class="col-12 col-xl">
                <label class="form-label small fw-semibold text-secondary mb-1">Tìm theo mã hoặc tên</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= e($keyword) ?>" placeholder="VD: CT#1 hoặc Tết 2027...">
            </div>
            <div class="col-6 col-md-3 col-xl-auto" style="min-width:165px;">
                <label class="form-label small fw-semibold text-secondary mb-1">Loại chương trình</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">Tất cả</option>
                    <option value="flash_sale" <?= $typeFilter === 'flash_sale' ? 'selected' : '' ?>>Flash Sale</option>
                    <option value="normal" <?= $typeFilter === 'normal' ? 'selected' : '' ?>>Khuyến mãi thường</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-auto" style="min-width:155px;">
                <label class="form-label small fw-semibold text-secondary mb-1">Trạng thái</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Tất cả</option>
                    <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Đang hoạt động</option>
                    <option value="upcoming" <?= $statusFilter === 'upcoming' ? 'selected' : '' ?>>Sắp diễn ra</option>
                    <option value="paused" <?= $statusFilter === 'paused' ? 'selected' : '' ?>>Tạm dừng</option>
                    <option value="ended" <?= $statusFilter === 'ended' ? 'selected' : '' ?>>Đã kết thúc</option>
                </select>
            </div>
            <div class="col-6 col-md-3 col-xl-auto" style="min-width:145px;">
                <label class="form-label small fw-semibold text-secondary mb-1">Từ ngày</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-6 col-md-3 col-xl-auto" style="min-width:145px;">
                <label class="form-label small fw-semibold text-secondary mb-1">Đến ngày</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($dateTo) ?>">
            </div>
            <div class="col-12 col-xl-auto d-flex align-items-center" style="gap:10px;">
                <button type="submit" id="promo-filter-btn" class="btn btn-primary btn-sm"><i class="fa-solid fa-magnifying-glass"></i>Lọc</button>
                <a href="promotions.php" id="promo-reset-btn" class="btn btn-outline-secondary btn-sm"><i class="fa-solid fa-rotate-left"></i>Đặt lại</a>
            </div>
        </form>
    </div>

    <!-- Bảng danh sách chương trình -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-bottom px-3 py-3" style="display:flex;align-items:center;justify-content:space-between;gap:12px;">
            <h2 class="h6 fw-bold mb-0">Danh sách chương trình khuyến mãi</h2>
            <button type="button" class="btn btn-primary btn-sm px-3" onclick="openProgramModal()">
                <i class="fa-solid fa-plus me-1"></i>Thêm chương trình
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:13.5px;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">STT</th>
                        <th>Mã CT</th>
                        <th>Tên chương trình</th>
                        <th>Loại</th>
                        <th>Thời gian áp dụng</th>
                        <th class="text-center">Số sản phẩm</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($programs)): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted">Chưa có chương trình khuyến mãi nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($programs as $i => $ct):
                            $st = $ct['computed_status'];
                            [$bClass, $bText] = $badgeMap[$st] ?? ['bg-secondary-subtle text-secondary', $st];
                            $isFlash = ($ct['loai_chuong_trinh'] ?? 'normal') === 'flash_sale';
                            $editPayload = [
                                'ma_chuong_trinh'   => (int)$ct['ma_chuong_trinh'],
                                'loai_chuong_trinh' => $ct['loai_chuong_trinh'] ?? 'normal',
                                'ten_chuong_trinh'  => $ct['ten_chuong_trinh'],
                                'mo_ta'             => $ct['mo_ta'] ?? '',
                                'ngay_bat_dau'      => date('Y-m-d\TH:i', strtotime($ct['ngay_bat_dau'])),
                                'ngay_ket_thuc'     => date('Y-m-d\TH:i', strtotime($ct['ngay_ket_thuc'])),
                            ];
                        ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $offset + $i + 1 ?></td>
                            <td class="fw-semibold text-nowrap">CT#<?= (int)$ct['ma_chuong_trinh'] ?></td>
                            <td class="fw-semibold" style="min-width:200px;">
                                <a href="promotion-detail.php?id=<?= (int)$ct['ma_chuong_trinh'] ?>" class="text-decoration-none text-dark">
                                    <?= e($ct['ten_chuong_trinh']) ?>
                                </a>
                            </td>
                            <td class="text-nowrap">
                                <?php if ($isFlash): ?>
                                    <span class="badge rounded-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle"><i class="fa-solid fa-bolt me-1"></i>Flash Sale</span>
                                <?php else: ?>
                                    <span class="badge rounded-pill bg-info-subtle text-info-emphasis border border-info-subtle">Khuyến mãi thường</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap small">
                                <div><?= date('d/m/Y H:i', strtotime($ct['ngay_bat_dau'])) ?></div>
                                <div class="text-muted">đến <?= date('d/m/Y H:i', strtotime($ct['ngay_ket_thuc'])) ?></div>
                            </td>
                            <td class="text-center fw-bold"><?= (int)$ct['product_count'] ?></td>
                            <td class="text-nowrap"><span class="badge rounded-pill <?= $bClass ?>"><?= $bText ?></span></td>
                            <td class="text-end pe-3 text-nowrap">
                                <a href="promotion-detail.php?id=<?= (int)$ct['ma_chuong_trinh'] ?>" class="btn btn-outline-info btn-sm" title="Xem chi tiết"><i class="fa-solid fa-eye"></i></a>
                                <?php if ($st !== 'ended'): ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm" data-ct='<?= e(json_encode($editPayload, JSON_UNESCAPED_UNICODE)) ?>' onclick="openProgramModal(this)" title="Chỉnh sửa"><i class="fa-solid fa-pen"></i></button>
                                    <?php if ($st === 'active' || $st === 'upcoming'): ?>
                                        <form method="POST" class="d-inline" data-confirm-title="Xác nhận tạm dừng" data-confirm="Bạn có chắc chắn muốn tạm dừng chương trình khuyến mãi này không?">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="pause_program">
                                            <input type="hidden" name="ma_chuong_trinh" value="<?= (int)$ct['ma_chuong_trinh'] ?>">
                                            <button type="submit" class="btn btn-outline-warning btn-sm" title="Tạm dừng"><i class="fa-solid fa-pause"></i></button>
                                        </form>
                                    <?php elseif ($st === 'paused'): ?>
                                        <form method="POST" class="d-inline" data-confirm-title="Xác nhận kích hoạt" data-confirm="Bạn có chắc chắn muốn kích hoạt chương trình khuyến mãi này không?">
                                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                            <input type="hidden" name="action" value="resume_program">
                                            <input type="hidden" name="ma_chuong_trinh" value="<?= (int)$ct['ma_chuong_trinh'] ?>">
                                            <button type="submit" class="btn btn-outline-success btn-sm" title="Kích hoạt"><i class="fa-solid fa-play"></i></button>
                                        </form>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <button type="button"
                                        class="btn btn-outline-danger btn-sm"
                                        title="Xóa"
                                        data-id="<?= (int)$ct['ma_chuong_trinh'] ?>"
                                        data-code="CT#<?= (int)$ct['ma_chuong_trinh'] ?>"
                                        data-name="<?= e($ct['ten_chuong_trinh']) ?>"
                                        onclick="openDeleteModal(this)">
                                    <i class="fa-solid fa-trash"></i>
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($totalPages > 1): ?>
            <div class="d-flex justify-content-center py-3 border-top">
                <ul class="pagination pagination-sm mb-0">
                    <?php for ($p = 1; $p <= $totalPages; $p++): $qs = $_GET; $qs['page'] = $p; ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>"><a class="page-link" href="?<?= e(http_build_query($qs)) ?>"><?= $p ?></a></li>
                    <?php endfor; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Thêm / Sửa chương trình (không có chọn sản phẩm, giá gốc, giá KM, mức giảm) -->
    <div class="modal fade" id="programModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content border-0 shadow" onsubmit="return validateProgramDates()">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="save_program">
                <input type="hidden" name="ma_chuong_trinh" id="pg-id" value="0">
                <div class="modal-header bg-light">
                    <h5 class="modal-title fw-bold" id="pg-title">Thêm chương trình khuyến mãi</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Loại chương trình <span class="text-danger">*</span></label>
                        <select name="loai_chuong_trinh" id="pg-type" class="form-select form-select-sm">
                            <option value="normal">Khuyến mãi thường</option>
                            <option value="flash_sale">Flash Sale</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Tên chương trình <span class="text-danger">*</span></label>
                        <input type="text" name="ten_chuong_trinh" id="pg-name" class="form-control form-control-sm" required placeholder="VD: Khuyến mãi Tết 2027">
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ngày bắt đầu <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="ngay_bat_dau" id="pg-start" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-semibold">Ngày kết thúc <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="ngay_ket_thuc" id="pg-end" class="form-control form-control-sm" required>
                        </div>
                    </div>
                    <div id="pg-date-err" class="alert alert-danger py-1 px-2 small d-none">Ngày kết thúc phải lớn hơn ngày bắt đầu.</div>
                    <div class="mb-1">
                        <label class="form-label small fw-semibold">Mô tả (không bắt buộc)</label>
                        <textarea name="mo_ta" id="pg-desc" class="form-control form-control-sm" rows="2" placeholder="Ghi chú thêm về chương trình..."></textarea>
                    </div>
                </div>
                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-primary btn-sm px-3">Lưu chương trình</button>
                </div>
            </form>
        </div>
    </div>
    <!-- Modal Xác nhận xóa chương trình -->
    <div class="modal fade" id="deleteProgramModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" style="max-width:440px;">
            <form method="POST" class="modal-content border-0 shadow rounded-4 bg-white overflow-hidden">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="action" value="delete_program">
                <input type="hidden" name="ma_chuong_trinh" id="del-pg-id" value="0">
                <div class="modal-header border-0 pb-0 pt-3 px-4">
                    <h5 class="modal-title fw-bold d-flex align-items-center gap-2 mb-0" style="font-size:16px;color:#b91c1c;">
                        <i class="fa-solid fa-trash-can text-danger"></i>
                        <span>Xác nhận xóa chương trình khuyến mãi</span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                </div>
                <div class="modal-body px-4 py-3">
                    <p class="text-secondary mb-3" style="font-size:14px;">Bạn có chắc chắn muốn xóa chương trình này không?</p>
                    <div class="rounded-3 border bg-light px-3 py-2" style="font-size:13.5px;">
                        <div class="d-flex gap-2 py-1 border-bottom">
                            <span class="text-muted" style="min-width:125px;">Mã chương trình:</span>
                            <strong class="text-dark" id="del-pg-code"></strong>
                        </div>
                        <div class="d-flex gap-2 py-1">
                            <span class="text-muted" style="min-width:125px;">Tên chương trình:</span>
                            <strong class="text-dark" id="del-pg-name"></strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 pb-3 px-4 gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Hủy</button>
                    <button type="submit" class="btn btn-danger btn-sm px-3">Xác nhận xóa</button>
                </div>
            </form>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function validateProgramDates() {
    const s = document.getElementById('pg-start').value;
    const e = document.getElementById('pg-end').value;
    const err = document.getElementById('pg-date-err');
    if (s && e && new Date(e) <= new Date(s)) {
        err.classList.remove('d-none');
        return false;
    }
    err.classList.add('d-none');
    return true;
}
function openProgramModal(btn) {
    document.getElementById('pg-date-err').classList.add('d-none');
    if (btn) {
        const d = JSON.parse(btn.getAttribute('data-ct'));
        document.getElementById('pg-title').textContent = 'Chỉnh sửa chương trình CT#' + d.ma_chuong_trinh;
        document.getElementById('pg-id').value = d.ma_chuong_trinh;
        document.getElementById('pg-type').value = d.loai_chuong_trinh || 'normal';
        document.getElementById('pg-name').value = d.ten_chuong_trinh;
        document.getElementById('pg-start').value = d.ngay_bat_dau;
        document.getElementById('pg-end').value = d.ngay_ket_thuc;
        document.getElementById('pg-desc').value = d.mo_ta || '';
    } else {
        document.getElementById('pg-title').textContent = 'Thêm chương trình khuyến mãi';
        document.getElementById('pg-id').value = '0';
        document.getElementById('pg-type').value = 'normal';
        document.getElementById('pg-name').value = '';
        document.getElementById('pg-desc').value = '';
        const now = new Date();
        const next = new Date(now.getTime() + 7 * 86400000);
        const fmt = dt => dt.toISOString().slice(0, 16);
        document.getElementById('pg-start').value = fmt(now);
        document.getElementById('pg-end').value = fmt(next);
    }
    new bootstrap.Modal(document.getElementById('programModal')).show();
}
function openDeleteModal(btn) {
    document.getElementById('del-pg-id').value = btn.getAttribute('data-id') || '0';
    document.getElementById('del-pg-code').textContent = btn.getAttribute('data-code') || '';
    document.getElementById('del-pg-name').textContent = btn.getAttribute('data-name') || '';
    new bootstrap.Modal(document.getElementById('deleteProgramModal')).show();
}
</script>
</body>
</html>
