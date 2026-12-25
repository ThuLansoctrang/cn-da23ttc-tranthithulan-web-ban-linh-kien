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

require_roles($conn, ['admin', 'manager']);
$isManager = (($_SESSION['role'] ?? '') === 'manager');

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function handleBannerUpload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Tải ảnh lên thất bại. Vui lòng thử lại.');
    }
    if (($file['size'] ?? 0) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Dung lượng ảnh tối đa là 5MB.');
    }
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowed[$mime])) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh định dạng JPG, PNG, WebP hoặc GIF.');
    }
    $uploadDir = dirname(__DIR__) . '/uploads/banners';
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh banner.');
    }
    $filename = 'banner_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
    $dest = $uploadDir . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        throw new RuntimeException('Không thể lưu file ảnh banner.');
    }
    return 'uploads/banners/' . $filename;
}

function removeBannerFileIfUnused(PDO $conn, ?string $path, int $excludeId = 0): void
{
    if (!$path || strpos($path, 'uploads/banners/') !== 0) {
        return;
    }
    $chk = $conn->prepare("SELECT COUNT(*) FROM banner WHERE duong_dan_anh = ? AND ma_banner <> ?");
    $chk->execute([$path, $excludeId]);
    if ((int)$chk->fetchColumn() > 0) {
        return;
    }
    $full = dirname(__DIR__) . '/' . ltrim($path, '/');
    if (is_file($full)) {
        @unlink($full);
    }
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
            if ($act === 'save_banner') {
                $id     = (int)($_POST['ma_banner'] ?? 0);
                $title  = trim((string)($_POST['tieu_de'] ?? ''));
                $desc   = trim((string)($_POST['noi_dung'] ?? ''));
                $link   = trim((string)($_POST['lien_ket'] ?? ''));
                $order  = (int)($_POST['thu_tu_hien_thi'] ?? 0);
                $status = ($_POST['trang_thai'] ?? '1') === '1' ? 1 : 0;
                $start  = trim((string)($_POST['ngay_bat_dau'] ?? ''));
                $end    = trim((string)($_POST['ngay_ket_thuc'] ?? ''));

                if ($title === '') {
                    throw new InvalidArgumentException('Vui lòng nhập tiêu đề banner.');
                }
                if ($link !== '' && !preg_match('~^(https?://|/|[a-zA-Z0-9._-]+(\.php|\?|$))~i', $link)) {
                    throw new InvalidArgumentException('Liên kết banner không hợp lệ (chỉ chấp nhận đường dẫn nội bộ hoặc http/https).');
                }
                $startSql = ($start !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $start)) ? $start . ' 00:00:00' : null;
                $endSql   = ($end !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $end)) ? $end . ' 23:59:59' : null;
                if ($startSql && $endSql && $end < $start) {
                    throw new InvalidArgumentException('Ngày kết thúc không được trước ngày bắt đầu.');
                }

                $uploaded = handleBannerUpload($_FILES['banner_image'] ?? []);

                if ($id > 0) {
                    $oldStmt = $conn->prepare("SELECT * FROM banner WHERE ma_banner = ?");
                    $oldStmt->execute([$id]);
                    $old = $oldStmt->fetch(PDO::FETCH_ASSOC);
                    if (!$old) {
                        throw new InvalidArgumentException('Không tìm thấy banner.');
                    }
                    $finalImg = $uploaded ?: $old['duong_dan_anh'];
                    $conn->prepare("
                        UPDATE banner
                        SET tieu_de=?, noi_dung=?, duong_dan_anh=?, lien_ket=?, thu_tu_hien_thi=?, trang_thai=?, ngay_bat_dau=?, ngay_ket_thuc=?
                        WHERE ma_banner=?
                    ")->execute([
                        $title, $desc !== '' ? $desc : null, $finalImg, $link !== '' ? $link : null,
                        $order, $status, $startSql, $endSql, $id
                    ]);
                    if ($uploaded && $old['duong_dan_anh'] !== $uploaded) {
                        removeBannerFileIfUnused($conn, $old['duong_dan_anh'], $id);
                    }
                    log_activity($conn, 'update', 'banner', $id, "Cập nhật banner #$id: $title", $old, ['tieu_de' => $title, 'trang_thai' => $status, 'thu_tu_hien_thi' => $order]);
                    $msg = "Đã cập nhật banner #$id.";
                } else {
                    if (!$uploaded) {
                        throw new InvalidArgumentException('Vui lòng chọn hình ảnh banner.');
                    }
                    $conn->prepare("
                        INSERT INTO banner (tieu_de, noi_dung, duong_dan_anh, lien_ket, thu_tu_hien_thi, trang_thai, ngay_bat_dau, ngay_ket_thuc)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ")->execute([
                        $title, $desc !== '' ? $desc : null, $uploaded, $link !== '' ? $link : null,
                        $order, $status, $startSql, $endSql
                    ]);
                    $newId = (int)$conn->lastInsertId();
                    log_activity($conn, 'create', 'banner', $newId, "Thêm banner #$newId: $title", null, ['tieu_de' => $title, 'duong_dan_anh' => $uploaded]);
                    $msg = "Đã thêm banner #$newId.";
                }
            } elseif ($act === 'toggle_status') {
                $id = (int)($_POST['ma_banner'] ?? 0);
                $st = $conn->prepare("SELECT tieu_de, trang_thai FROM banner WHERE ma_banner = ?");
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    throw new InvalidArgumentException('Không tìm thấy banner.');
                }
                $newSt = ((int)$row['trang_thai'] === 1) ? 0 : 1;
                $conn->prepare("UPDATE banner SET trang_thai = ? WHERE ma_banner = ?")->execute([$newSt, $id]);
                log_activity($conn, 'status_update', 'banner', $id, ($newSt ? 'Hiển thị' : 'Ẩn') . " banner #$id ({$row['tieu_de']})", ['trang_thai' => (int)$row['trang_thai']], ['trang_thai' => $newSt]);
                $msg = $newSt ? "Đã bật hiển thị banner #$id." : "Đã ẩn banner #$id.";
            } elseif ($act === 'delete_banner') {
                $id = (int)($_POST['ma_banner'] ?? 0);
                $st = $conn->prepare("SELECT * FROM banner WHERE ma_banner = ?");
                $st->execute([$id]);
                $row = $st->fetch(PDO::FETCH_ASSOC);
                if (!$row) {
                    throw new InvalidArgumentException('Không tìm thấy banner.');
                }
                $conn->prepare("DELETE FROM banner WHERE ma_banner = ?")->execute([$id]);
                removeBannerFileIfUnused($conn, $row['duong_dan_anh'], $id);
                log_activity($conn, 'delete', 'banner', $id, "Xóa banner #$id ({$row['tieu_de']})", $row, null);
                $msg = "Đã xóa banner #$id.";
            }
        } catch (Throwable $ex) {
            $msg = $ex->getMessage();
            $msgType = 'danger';
        }
    }
}

$banners = $conn->query("SELECT * FROM banner ORDER BY thu_tu_hien_thi ASC, ma_banner DESC")->fetchAll(PDO::FETCH_ASSOC);
function bannerImgSrc(string $path): string
{
    return preg_match('~^https?://~i', $path) ? $path : app_url($path);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1.0">
    <title>Quản lý Banner — <?= $isManager ? 'Manager' : 'Admin' ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php $pageHeading = 'Quản lý Banner'; include __DIR__ . '/includes/sidebar.php'; ?>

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

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0 text-uppercase">QUẢN LÝ BANNER TRANG CHỦ</h1>
    </div>

    <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-white border-bottom px-3 py-3 d-flex align-items-center justify-content-between gap-2">
            <h2 class="h6 fw-bold mb-0">Danh sách Banner (<?= count($banners) ?>)</h2>
            <button type="button" class="btn btn-primary btn-sm px-3" onclick="openBannerModal()">
                <i class="fa-solid fa-plus me-1"></i>Thêm banner
            </button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" style="font-size:13.5px;">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">STT</th>
                        <th>Xem trước</th>
                        <th>Tiêu đề &amp; mô tả</th>
                        <th class="text-center">Thứ tự</th>
                        <th>Thời gian áp dụng</th>
                        <th>Trạng thái</th>
                        <th class="text-end pe-3">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($banners)): ?>
                        <tr><td colspan="7" class="text-center py-4 text-muted">Chưa có banner nào.</td></tr>
                    <?php else: ?>
                        <?php foreach ($banners as $i => $b):
                            $isOn = (int)$b['trang_thai'] === 1;
                            $imgUrl = bannerImgSrc((string)$b['duong_dan_anh']);
                            $payload = [
                                'ma_banner'       => (int)$b['ma_banner'],
                                'tieu_de'         => $b['tieu_de'],
                                'noi_dung'        => $b['noi_dung'] ?? '',
                                'lien_ket'        => $b['lien_ket'] ?? '',
                                'thu_tu_hien_thi' => (int)$b['thu_tu_hien_thi'],
                                'trang_thai'      => (int)$b['trang_thai'],
                                'ngay_bat_dau'    => !empty($b['ngay_bat_dau']) ? date('Y-m-d', strtotime($b['ngay_bat_dau'])) : '',
                                'ngay_ket_thuc'   => !empty($b['ngay_ket_thuc']) ? date('Y-m-d', strtotime($b['ngay_ket_thuc'])) : '',
                                'preview'         => $imgUrl,
                            ];
                        ?>
                        <tr>
                            <td class="ps-3 text-muted"><?= $i + 1 ?></td>
                            <td style="width:150px;">
                                <img src="<?= e($imgUrl) ?>" alt="" style="width:136px;height:60px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0;">
                            </td>
                            <td style="min-width:220px;">
                                <div class="fw-semibold"><?= e($b['tieu_de']) ?></div>
                                <?php if (!empty($b['noi_dung'])): ?>
                                    <div class="small text-muted text-truncate" style="max-width:320px;"><?= e($b['noi_dung']) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-center fw-bold"><?= (int)$b['thu_tu_hien_thi'] ?></td>
                            <td class="small text-nowrap">
                                <?php if (!empty($b['ngay_bat_dau']) || !empty($b['ngay_ket_thuc'])): ?>
                                    <div><?= !empty($b['ngay_bat_dau']) ? date('d/m/Y', strtotime($b['ngay_bat_dau'])) : 'Không giới hạn' ?></div>
                                    <div class="text-muted">đến <?= !empty($b['ngay_ket_thuc']) ? date('d/m/Y', strtotime($b['ngay_ket_thuc'])) : 'Không giới hạn' ?></div>
                                <?php else: ?>
                                    <span class="text-muted">Luôn hiển thị</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <span class="badge rounded-pill <?= $isOn ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                    <?= $isOn ? 'Hiển thị' : 'Đang ẩn' ?>
                                </span>
                            </td>
                            <td class="text-end pe-3 text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-banner='<?= e(json_encode($payload, JSON_UNESCAPED_UNICODE)) ?>' onclick="openBannerModal(this)" title="Chỉnh sửa"><i class="fa-solid fa-pen"></i></button>
                                <form method="POST" class="d-inline" data-confirm-title="<?= $isOn ? 'Ẩn banner' : 'Hiển thị banner' ?>" data-confirm="Bạn có chắc chắn muốn <?= $isOn ? 'ẩn' : 'hiển thị' ?> banner này?">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="ma_banner" value="<?= (int)$b['ma_banner'] ?>">
                                    <button type="submit" class="btn <?= $isOn ? 'btn-outline-warning' : 'btn-outline-success' ?> btn-sm" title="<?= $isOn ? 'Ẩn' : 'Hiển thị' ?>">
                                        <i class="fa-solid <?= $isOn ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                    </button>
                                </form>
                                <form method="POST" class="d-inline" data-confirm-title="Xác nhận xóa banner" data-confirm="Bạn có chắc chắn muốn xóa banner này không?">
                                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                    <input type="hidden" name="action" value="delete_banner">
                                    <input type="hidden" name="ma_banner" value="<?= (int)$b['ma_banner'] ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Xóa"><i class="fa-solid fa-trash"></i></button>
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

<!-- Modal Thêm / Sửa Banner -->
<div class="modal fade" id="bannerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" enctype="multipart/form-data" class="modal-content border-0 shadow rounded-4">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save_banner">
            <input type="hidden" name="ma_banner" id="bn-id" value="0">
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold" id="bn-title">Thêm banner mới</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Hình ảnh banner <span class="text-danger" id="bn-img-req">*</span></label>
                    <input type="file" name="banner_image" id="bn-image" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp,image/gif" onchange="previewBannerFile(this)">
                    <div class="mt-2 d-none" id="bn-preview-wrap">
                        <img id="bn-preview-img" src="" alt="Xem trước banner" style="width:100%;max-height:200px;object-fit:cover;border-radius:10px;border:1px solid #cbd5e1;">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tiêu đề chính <span class="text-danger">*</span></label>
                    <input type="text" name="tieu_de" id="bn-heading" class="form-control form-control-sm" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Mô tả ngắn</label>
                    <textarea name="noi_dung" id="bn-desc" class="form-control form-control-sm" rows="2"></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Liên kết khi nhấn vào banner</label>
                        <input type="text" name="lien_ket" id="bn-link" class="form-control form-control-sm" placeholder="VD: products.php?category=1">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Thứ tự hiển thị</label>
                        <input type="number" name="thu_tu_hien_thi" id="bn-order" class="form-control form-control-sm" value="0">
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label small fw-semibold">Trạng thái</label>
                        <select name="trang_thai" id="bn-status" class="form-select form-select-sm">
                            <option value="1">Hiển thị</option>
                            <option value="0">Ẩn</option>
                        </select>
                    </div>
                </div>
                <div class="row g-2">
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold">Ngày bắt đầu (tùy chọn)</label>
                        <input type="date" name="ngay_bat_dau" id="bn-start" lang="vi" class="form-control form-control-sm">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label class="form-label small fw-semibold">Ngày kết thúc (tùy chọn)</label>
                        <input type="date" name="ngay_ket_thuc" id="bn-end" lang="vi" class="form-control form-control-sm">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">Lưu banner</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function previewBannerFile(input) {
    const wrap = document.getElementById('bn-preview-wrap');
    const img  = document.getElementById('bn-preview-img');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function (e) {
            img.src = e.target.result;
            wrap.classList.remove('d-none');
        };
        reader.readAsDataURL(input.files[0]);
    }
}
function openBannerModal(btn) {
    const fileInput = document.getElementById('bn-image');
    fileInput.value = '';
    const wrap = document.getElementById('bn-preview-wrap');
    const img  = document.getElementById('bn-preview-img');
    if (btn) {
        const d = JSON.parse(btn.getAttribute('data-banner'));
        document.getElementById('bn-title').textContent = 'Chỉnh sửa banner #' + d.ma_banner;
        document.getElementById('bn-id').value = d.ma_banner;
        document.getElementById('bn-heading').value = d.tieu_de;
        document.getElementById('bn-desc').value = d.noi_dung || '';
        document.getElementById('bn-link').value = d.lien_ket || '';
        document.getElementById('bn-order').value = d.thu_tu_hien_thi;
        document.getElementById('bn-status').value = d.trang_thai;
        document.getElementById('bn-start').value = d.ngay_bat_dau || '';
        document.getElementById('bn-end').value = d.ngay_ket_thuc || '';
        document.getElementById('bn-img-req').classList.add('d-none');
        fileInput.required = false;
        if (d.preview) {
            img.src = d.preview;
            wrap.classList.remove('d-none');
        } else {
            wrap.classList.add('d-none');
        }
    } else {
        document.getElementById('bn-title').textContent = 'Thêm banner mới';
        document.getElementById('bn-id').value = '0';
        document.getElementById('bn-heading').value = '';
        document.getElementById('bn-desc').value = '';
        document.getElementById('bn-link').value = '';
        document.getElementById('bn-order').value = '0';
        document.getElementById('bn-status').value = '1';
        document.getElementById('bn-start').value = '';
        document.getElementById('bn-end').value = '';
        document.getElementById('bn-img-req').classList.remove('d-none');
        fileInput.required = true;
        wrap.classList.add('d-none');
    }
    new bootstrap.Modal(document.getElementById('bannerModal')).show();
}
</script>
</body>
</html>
