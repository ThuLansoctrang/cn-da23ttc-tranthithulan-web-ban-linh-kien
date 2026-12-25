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

// Chỉ Admin và Manager được phép truy cập (Customer bị chặn 403 ở Backend)
require_roles($conn, ['admin', 'manager']);

$isManager = (($_SESSION['role'] ?? '') === 'manager');
$managerAllowedEntities = ['san_pham', 'danh_muc', 'don_hang', 'ton_kho', 'flash_sale', 'danh_gia', 'sao_luu'];

$errorMsg = '';
$stats = [
    'total'  => 0,
    'today'  => 0,
    'create' => 0,
    'update' => 0,
    'delete' => 0,
];
$logs = [];
$totalRows = 0;
$perPage = 20;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalPages = 1;

// Bộ lọc
$keyword  = trim((string)($_GET['q'] ?? ''));
$role     = trim((string)($_GET['role'] ?? ''));
$action   = trim((string)($_GET['action'] ?? ''));
$entity   = trim((string)($_GET['entity'] ?? ''));
$dateFrom = trim((string)($_GET['date_from'] ?? ''));
$dateTo   = trim((string)($_GET['date_to'] ?? ''));

$allowedRoles   = ['customer', 'manager', 'admin'];
$allowedActions = ['create', 'update', 'status_update', 'delete', 'login', 'logout', 'login_failed', 'register', 'backup', 'restore'];
$allEntities    = ['san_pham', 'danh_muc', 'don_hang', 'nguoi_dung', 'ton_kho', 'flash_sale', 'danh_gia', 'xac_thuc', 'sao_luu', 'he_thong'];
$availableEntities = $isManager ? $managerAllowedEntities : $allEntities;

if (!in_array($role, $allowedRoles, true)) $role = '';
if (!in_array($action, $allowedActions, true)) $action = '';
if (!in_array($entity, $availableEntities, true)) $entity = '';
if ($dateFrom !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) $dateFrom = '';
if ($dateTo !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) $dateTo = '';

try {
    // Chỉ hiển thị nhật ký hoạt động của Manager (quản lý)
    $scopeSql = "COALESCE(nk.vai_tro, u.vai_tro) = 'manager'";
    $scopeParams = [];
    if ($isManager) {
        $placeholders = implode(',', array_fill(0, count($managerAllowedEntities), '?'));
        $scopeSql .= " AND nk.doi_tuong IN ($placeholders)";
        $scopeParams = $managerAllowedEntities;
    }

    $statStmt = $conn->prepare("
        SELECT
            COUNT(*) AS total,
            COALESCE(SUM(CASE WHEN DATE(nk.ngay_tao) = CURDATE() THEN 1 ELSE 0 END), 0) AS today,
            COALESCE(SUM(CASE WHEN nk.hanh_dong = 'create' THEN 1 ELSE 0 END), 0) AS create_cnt,
            COALESCE(SUM(CASE WHEN nk.hanh_dong IN ('update', 'status_update') THEN 1 ELSE 0 END), 0) AS update_cnt,
            COALESCE(SUM(CASE WHEN nk.hanh_dong = 'delete' THEN 1 ELSE 0 END), 0) AS delete_cnt
        FROM nhat_ky_he_thong nk
        LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = nk.ma_nguoi_dung
        WHERE $scopeSql
    ");
    $statStmt->execute($scopeParams);
    $rowStat = $statStmt->fetch(PDO::FETCH_ASSOC);
    if ($rowStat) {
        $stats = [
            'total'  => (int)$rowStat['total'],
            'today'  => (int)$rowStat['today'],
            'create' => (int)$rowStat['create_cnt'],
            'update' => (int)$rowStat['update_cnt'],
            'delete' => (int)$rowStat['delete_cnt'],
        ];
    }

    // 2. Xây dựng WHERE cho bộ lọc
    $where = [$scopeSql];
    $params = $scopeParams;

    if ($keyword !== '') {
        $where[] = '(nk.ten_nguoi_thuc_hien LIKE ? OR u.ten_dang_nhap LIKE ? OR u.ho_ten LIKE ? OR nk.mo_ta LIKE ? OR nk.ma_doi_tuong LIKE ?)';
        $kw = '%' . $keyword . '%';
        array_push($params, $kw, $kw, $kw, $kw, $kw);
    }
    if ($role !== '') {
        $where[] = 'COALESCE(nk.vai_tro, u.vai_tro) = ?';
        $params[] = $role;
    }
    if ($action !== '') {
        $where[] = 'nk.hanh_dong = ?';
        $params[] = $action;
    }
    if ($entity !== '') {
        $where[] = 'nk.doi_tuong = ?';
        $params[] = $entity;
    }
    if ($dateFrom !== '') {
        $where[] = 'nk.ngay_tao >= ?';
        $params[] = $dateFrom . ' 00:00:00';
    }
    if ($dateTo !== '') {
        $where[] = 'nk.ngay_tao <= ?';
        $params[] = $dateTo . ' 23:59:59';
    }

    $whereSql = implode(' AND ', $where);

    $countStmt = $conn->prepare("
        SELECT COUNT(*)
        FROM nhat_ky_he_thong nk
        LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = nk.ma_nguoi_dung
        WHERE $whereSql
    ");
    $countStmt->execute($params);
    $totalRows = (int)$countStmt->fetchColumn();
    $totalPages = max(1, (int)ceil($totalRows / $perPage));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $listSql = "
        SELECT
            nk.ma_nhat_ky,
            nk.ma_nguoi_dung,
            COALESCE(nk.vai_tro, u.vai_tro) AS vai_tro,
            COALESCE(nk.ten_nguoi_thuc_hien, u.ten_dang_nhap, u.ho_ten, 'Hệ thống') AS nguoi_thuc_hien,
            u.ho_ten,
            nk.hanh_dong,
            nk.doi_tuong,
            nk.ma_doi_tuong,
            nk.mo_ta,
            nk.du_lieu_truoc,
            nk.du_lieu_sau,
            nk.dia_chi_ip,
            nk.ngay_tao
        FROM nhat_ky_he_thong nk
        LEFT JOIN nguoi_dung u ON u.ma_nguoi_dung = nk.ma_nguoi_dung
        WHERE $whereSql
        ORDER BY nk.ngay_tao DESC, nk.ma_nhat_ky DESC
        LIMIT $perPage OFFSET $offset
    ";
    $listStmt = $conn->prepare($listSql);
    $listStmt->execute($params);
    $logs = $listStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    error_log('Activity logs query failed: ' . $ex->getMessage());
    $errorMsg = 'Không thể tải dữ liệu nhật ký hoạt động. Vui lòng thử lại sau.';
}

function build_log_page_url(int $p): string
{
    $qs = $_GET;
    $qs['page'] = $p;
    return '?' . http_build_query($qs);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Nhật ký hoạt động hệ thống — <?= $isManager ? 'Manager' : 'Admin' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <style>
        .log-stat-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 18px 20px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
            display: flex;
            align-items: center;
            gap: 14px;
            height: 100%;
        }
        .log-stat-icon {
            width: 46px;
            height: 46px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 19px;
            flex-shrink: 0;
        }
        .log-stat-val {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            line-height: 1.1;
        }
        .log-stat-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #64748b;
            margin-top: 3px;
        }
        .log-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }
        .log-table th {
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .log-table td {
            vertical-align: middle;
            font-size: 13.5px;
            color: #1e293b;
        }
        .diff-before {
            background: #fef2f2;
            color: #b91c1c;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12.5px;
        }
        .diff-after {
            background: #f0fdf4;
            color: #15803d;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
            font-size: 12.5px;
        }
    </style>
</head>
<body class="admin-body">
<?php
$pageHeading = 'Nhật ký hoạt động hệ thống';
include __DIR__ . '/includes/sidebar.php';
?>

<main class="admin-main container-fluid px-3 px-md-4 py-4">
    <?php if ($errorMsg !== ''): ?>
        <div class="alert alert-danger d-flex align-items-center gap-2" role="alert">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?= e($errorMsg) ?></span>
        </div>
    <?php endif; ?>

    <!-- Thẻ thống kê -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-4 col-xl">
            <div class="log-stat-card">
                <div class="log-stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-list-check"></i></div>
                <div>
                    <div class="log-stat-val"><?= number_format($stats['total']) ?></div>
                    <div class="log-stat-label">Tổng số hoạt động</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="log-stat-card">
                <div class="log-stat-icon bg-info-subtle text-info-emphasis"><i class="fa-solid fa-calendar-day"></i></div>
                <div>
                    <div class="log-stat-val"><?= number_format($stats['today']) ?></div>
                    <div class="log-stat-label">Hoạt động trong ngày</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-4 col-xl">
            <div class="log-stat-card">
                <div class="log-stat-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-plus"></i></div>
                <div>
                    <div class="log-stat-val"><?= number_format($stats['create']) ?></div>
                    <div class="log-stat-label">Số lượt thêm mới</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-6 col-xl">
            <div class="log-stat-card">
                <div class="log-stat-icon bg-warning-subtle text-warning-emphasis"><i class="fa-solid fa-pen-to-square"></i></div>
                <div>
                    <div class="log-stat-val"><?= number_format($stats['update']) ?></div>
                    <div class="log-stat-label">Số lượt chỉnh sửa</div>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-6 col-xl">
            <div class="log-stat-card">
                <div class="log-stat-icon bg-danger-subtle text-danger"><i class="fa-solid fa-trash-can"></i></div>
                <div>
                    <div class="log-stat-val"><?= number_format($stats['delete']) ?></div>
                    <div class="log-stat-label">Số lượt xóa</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bộ lọc tìm kiếm -->
    <div class="log-card p-3 p-md-4 mb-4">
        <style>
            .log-filter-form {
                display: grid;
                grid-template-columns: minmax(150px, 1.8fr) minmax(115px, 1fr) minmax(115px, 1fr) 126px 126px auto;
                align-items: center;
                gap: 8px;
                width: 100%;
            }
            .log-filter-form > div {
                min-width: 0;
            }
            .log-filter-form .form-label {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                display: block;
            }
            .log-filter-form .form-control,
            .log-filter-form .form-select {
                width: 100%;
            }
            .log-filter-form .lf-actions {
                display: flex;
                align-items: center;
                align-self: end;
                gap: 6px;
                white-space: nowrap;
            }
            .log-filter-form .lf-actions .btn {
                white-space: nowrap;
                flex: 0 0 auto;
                padding-left: 10px;
                padding-right: 10px;
            }
            @media (max-width: 991.98px) {
                .log-filter-form {
                    grid-template-columns: repeat(2, minmax(0, 1fr));
                }
                .log-filter-form .lf-search,
                .log-filter-form .lf-actions {
                    grid-column: 1 / -1;
                }
                .log-filter-form .lf-actions {
                    justify-content: flex-start;
                }
            }
        </style>
        <form method="GET" action="" class="log-filter-form">
            <div class="lf-search">
                <label class="form-label small fw-semibold text-secondary mb-1">Người thực hiện / Nội dung</label>
                <input type="text" name="q" class="form-control form-control-sm" value="<?= e($keyword) ?>" placeholder="Tên tài khoản, mô tả, mã...">
            </div>
            <div class="lf-select">
                <label class="form-label small fw-semibold text-secondary mb-1">Hành động</label>
                <select name="action" class="form-select form-select-sm">
                    <option value="">Tất cả hành động</option>
                    <?php foreach ($allowedActions as $actOpt): ?>
                        <option value="<?= e($actOpt) ?>" <?= $action === $actOpt ? 'selected' : '' ?>><?= e(activity_action_label($actOpt)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="lf-select">
                <label class="form-label small fw-semibold text-secondary mb-1">Đối tượng</label>
                <select name="entity" class="form-select form-select-sm">
                    <option value="">Tất cả đối tượng</option>
                    <?php foreach ($availableEntities as $entOpt): ?>
                        <option value="<?= e($entOpt) ?>" <?= $entity === $entOpt ? 'selected' : '' ?>><?= e(activity_entity_label($entOpt)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="lf-date">
                <label class="form-label small fw-semibold text-secondary mb-1">Từ ngày</label>
                <input type="date" name="date_from" class="form-control form-control-sm" value="<?= e($dateFrom) ?>">
            </div>
            <div class="lf-date">
                <label class="form-label small fw-semibold text-secondary mb-1">Đến ngày</label>
                <input type="date" name="date_to" class="form-control form-control-sm" value="<?= e($dateTo) ?>">
            </div>
            <div class="lf-actions">
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>Tìm kiếm
                </button>
                <a href="activity-logs.php" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="fa-solid fa-rotate-left me-1"></i>Đặt lại bộ lọc
                </a>
            </div>
        </form>
    </div>

    <!-- Bảng nhật ký -->
    <div class="log-card overflow-hidden">
        <div class="d-flex align-items-center justify-content-between px-3 px-md-4 py-3 border-bottom bg-light-subtle">
            <span class="fw-semibold text-dark" style="font-size:14px;">
                Danh sách nhật ký <span class="text-muted fw-normal">(<?= number_format($totalRows) ?> bản ghi)</span>
            </span>
            <span class="text-muted small">Trang <?= $page ?> / <?= $totalPages ?></span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover log-table mb-0">
                <thead>
                    <tr>
                        <th class="ps-3" style="width:60px;">STT</th>
                        <th style="width:155px;">Thời gian</th>
                        <th style="width:150px;">Người thực hiện</th>
                        <th style="width:105px;">Vai trò</th>
                        <th style="width:145px;">Hành động</th>
                        <th style="width:125px;">Đối tượng</th>
                        <th>Nội dung</th>
                        <th class="text-end pe-3" style="width:100px;">Chi tiết</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-inbox fa-2x mb-2 d-block opacity-50"></i>
                                Không tìm thấy dữ liệu nhật ký phù hợp.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $idx => $row):
                            $stt = $offset + $idx + 1;
                            $beforeData = $row['du_lieu_truoc'] ? json_decode($row['du_lieu_truoc'], true) : null;
                            $afterData  = $row['du_lieu_sau'] ? json_decode($row['du_lieu_sau'], true) : null;
                            $detailPayload = [
                                'id'          => (int)$row['ma_nhat_ky'],
                                'actor'       => $row['nguoi_thuc_hien'],
                                'full_name'   => $row['ho_ten'] ?? '',
                                'role'        => activity_role_label($row['vai_tro']),
                                'time'        => date('H:i:s d/m/Y', strtotime($row['ngay_tao'])),
                                'ip'          => $row['dia_chi_ip'] ?: 'Không xác định',
                                'action'      => $row['hanh_dong'],
                                'action_label'=> activity_action_label($row['hanh_dong']),
                                'entity'      => activity_entity_label($row['doi_tuong']),
                                'entity_id'   => $row['ma_doi_tuong'] ?: '—',
                                'description' => $row['mo_ta'] ?: '—',
                                'before'      => is_array($beforeData) ? $beforeData : null,
                                'after'       => is_array($afterData) ? $afterData : null,
                            ];
                        ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $stt ?></td>
                            <td class="text-nowrap">
                                <div class="fw-semibold"><?= date('H:i d/m/Y', strtotime($row['ngay_tao'])) ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= e($row['nguoi_thuc_hien']) ?></div>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= e(activity_role_badge($row['vai_tro'])) ?>">
                                    <?= e(activity_role_label($row['vai_tro'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="badge rounded-pill <?= e(activity_action_badge($row['hanh_dong'])) ?>">
                                    <?= e(activity_action_label($row['hanh_dong'])) ?>
                                </span>
                            </td>
                            <td>
                                <span class="fw-medium"><?= e(activity_entity_label($row['doi_tuong'])) ?></span>
                                <?php if (!empty($row['ma_doi_tuong'])): ?>
                                    <span class="text-muted small">#<?= e($row['ma_doi_tuong']) ?></span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($row['mo_ta'] ?: '—') ?></td>
                            <td class="text-end pe-3 text-nowrap">
                                <button type="button"
                                        class="btn btn-outline-primary btn-sm text-nowrap"
                                        data-log='<?= e(json_encode($detailPayload, JSON_UNESCAPED_UNICODE)) ?>'
                                        onclick="openLogDetail(this)">
                                    <i class="fa-solid fa-eye me-1"></i>Chi tiết
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
        <div class="d-flex justify-content-center py-3 border-top bg-light-subtle">
            <nav aria-label="Phân trang nhật ký">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(build_log_page_url(max(1, $page - 1))) ?>">&laquo; Trước</a>
                    </li>
                    <?php
                    $startP = max(1, $page - 2);
                    $endP   = min($totalPages, $page + 2);
                    for ($p = $startP; $p <= $endP; $p++):
                    ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= e(build_log_page_url($p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= e(build_log_page_url(min($totalPages, $page + 1))) ?>">Sau &raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
    </div>
</main>

<!-- Modal Chi tiết nhật ký -->
<div class="modal fade" id="logDetailModal" tabindex="-1" aria-labelledby="logDetailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="logDetailModalLabel">
                    <i class="fa-solid fa-circle-info text-primary me-2"></i>Chi tiết nhật ký #<span id="md-log-id"></span>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="small text-muted">Người thực hiện</div>
                        <div class="fw-semibold" id="md-actor"></div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Vai trò</div>
                        <div class="fw-semibold" id="md-role"></div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Thời gian thao tác</div>
                        <div class="fw-semibold" id="md-time"></div>
                    </div>
                    <div class="col-md-6">
                        <div class="small text-muted">Địa chỉ IP</div>
                        <div class="fw-semibold font-monospace" id="md-ip"></div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-muted">Loại hành động</div>
                        <div class="fw-semibold" id="md-action"></div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-muted">Đối tượng bị tác động</div>
                        <div class="fw-semibold" id="md-entity"></div>
                    </div>
                    <div class="col-md-4">
                        <div class="small text-muted">Mã bản ghi</div>
                        <div class="fw-semibold font-monospace" id="md-entity-id"></div>
                    </div>
                    <div class="col-12">
                        <div class="small text-muted">Nội dung mô tả</div>
                        <div class="p-2 rounded bg-light border" id="md-desc"></div>
                    </div>
                </div>

                <div id="md-diff-wrap"></div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const FIELD_LABELS = {
    ten_san_pham: 'Tên sản phẩm',
    ma_danh_muc: 'Mã danh mục',
    thuong_hieu: 'Thương hiệu',
    gia_ban: 'Giá bán',
    gia_giam: 'Giá giảm',
    so_luong: 'Số lượng tồn kho',
    trang_thai: 'Trạng thái',
    mo_ta: 'Mô tả',
    ten_danh_muc: 'Tên danh mục',
    don_vi_van_chuyen: 'Đơn vị vận chuyển',
    ma_van_don: 'Mã vận đơn',
    duong_dan_theo_doi: 'Link theo dõi',
    vai_tro: 'Vai trò',
    bat_dau_flash_sale: 'Bắt đầu Flash Sale',
    ket_thuc_flash_sale: 'Kết thúc Flash Sale',
    ho_ten: 'Họ tên',
    ten_dang_nhap: 'Tên đăng nhập',
    email: 'Email',
    so_dien_thoai: 'Số điện thoại',
};

function escHtml(v) {
    if (v === null || v === undefined || v === '') return '—';
    return String(v).replace(/[&<>"']/g, function(ch) {
        return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[ch];
    });
}

function fmtVal(k, v) {
    if (v === null || v === undefined || v === '') return '—';
    if ((k === 'gia_ban' || k === 'gia_giam' || k === 'tong_tien') && !isNaN(Number(v))) {
        return Number(v).toLocaleString('vi-VN') + ' đ';
    }
    return escHtml(v);
}

function openLogDetail(btn) {
    const data = JSON.parse(btn.getAttribute('data-log'));
    document.getElementById('md-log-id').textContent = data.id;
    document.getElementById('md-actor').textContent = data.actor + (data.full_name && data.full_name !== data.actor ? ' (' + data.full_name + ')' : '');
    document.getElementById('md-role').textContent = data.role;
    document.getElementById('md-time').textContent = data.time;
    document.getElementById('md-ip').textContent = data.ip;
    document.getElementById('md-action').textContent = data.action_label;
    document.getElementById('md-entity').textContent = data.entity;
    document.getElementById('md-entity-id').textContent = data.entity_id;
    document.getElementById('md-desc').textContent = data.description;

    const wrap = document.getElementById('md-diff-wrap');
    const b = data.before;
    const a = data.after;

    if (b && a) {
        const keys = Array.from(new Set([...Object.keys(b), ...Object.keys(a)]));
        let rows = '';
        keys.forEach(k => {
            rows += `<tr>
                <td class="fw-semibold">${escHtml(FIELD_LABELS[k] || k)}</td>
                <td class="diff-before">${fmtVal(k, b[k])}</td>
                <td class="diff-after">${fmtVal(k, a[k])}</td>
            </tr>`;
        });
        wrap.innerHTML = `<h6 class="fw-bold mb-2">So sánh dữ liệu thay đổi</h6>
            <div class="table-responsive border rounded">
                <table class="table table-sm mb-0">
                    <thead class="table-light">
                        <tr><th>Trường dữ liệu</th><th>Giá trị trước</th><th>Giá trị sau</th></tr>
                    </thead>
                    <tbody>${rows}</tbody>
                </table>
            </div>`;
    } else if (a) {
        let rows = '';
        Object.keys(a).forEach(k => {
            rows += `<tr><td class="fw-semibold" style="width:35%;">${escHtml(FIELD_LABELS[k] || k)}</td><td class="diff-after">${fmtVal(k, a[k])}</td></tr>`;
        });
        wrap.innerHTML = `<h6 class="fw-bold mb-2">Dữ liệu được tạo</h6>
            <div class="table-responsive border rounded">
                <table class="table table-sm mb-0"><tbody>${rows}</tbody></table>
            </div>`;
    } else if (b) {
        let rows = '';
        Object.keys(b).forEach(k => {
            rows += `<tr><td class="fw-semibold" style="width:35%;">${escHtml(FIELD_LABELS[k] || k)}</td><td class="diff-before">${fmtVal(k, b[k])}</td></tr>`;
        });
        wrap.innerHTML = `<h6 class="fw-bold mb-2">Dữ liệu trước khi xóa</h6>
            <div class="table-responsive border rounded">
                <table class="table table-sm mb-0"><tbody>${rows}</tbody></table>
            </div>`;
    } else {
        wrap.innerHTML = '<div class="text-muted small fst-italic">Không có dữ liệu chi tiết trước/sau cho thao tác này.</div>';
    }

    const modal = new bootstrap.Modal(document.getElementById('logDetailModal'));
    modal.show();
}
</script>
</body>
</html>
