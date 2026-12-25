<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function eAddr($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function formatFullAddress(array $addr): string
{
    $parts = array_filter([
        trim((string)($addr['address_detail'] ?? '')),
        trim((string)($addr['ward'] ?? '')),
        trim((string)($addr['province'] ?? '')),
    ], static fn($p) => $p !== '');
    return implode(', ', $parts);
}

$typeLabels = [
    'home' => 'Nhà riêng',
    'office' => 'Văn phòng',
    'other' => 'Khác',
];

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $msg = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
        $msgType = 'danger';
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'save') {
                $addressId = (int)($_POST['address_id'] ?? 0);
                $recipientName = trim($_POST['recipient_name'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $province = trim($_POST['province'] ?? '');
                $ward = trim($_POST['ward'] ?? '');
                $addressDetail = trim($_POST['address_detail'] ?? '');
                $addressType = in_array($_POST['address_type'] ?? '', ['home', 'office', 'other'], true)
                    ? $_POST['address_type']
                    : 'home';
                $isDefault = isset($_POST['is_default']) ? 1 : 0;

                if ($recipientName === '' || $phone === '' || $province === '' || $ward === '' || $addressDetail === '') {
                    throw new InvalidArgumentException('Vui lòng điền đầy đủ thông tin địa chỉ bắt buộc.');
                }
                if (!preg_match('/^(0|\+84)[0-9]{8,10}$/', $phone)) {
                    throw new InvalidArgumentException('Số điện thoại không hợp lệ (ví dụ: 0901234567).');
                }

                $conn->beginTransaction();

                if ($addressId > 0) {
                    $ownStmt = $conn->prepare('SELECT ma_dia_chi FROM dia_chi WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?');
                    $ownStmt->execute([$addressId, $userId]);
                    if (!$ownStmt->fetch()) {
                        throw new InvalidArgumentException('Bạn không có quyền chỉnh sửa địa chỉ này.');
                    }

                    if ($isDefault === 1) {
                        $conn->prepare('UPDATE dia_chi SET mac_dinh = 0 WHERE ma_nguoi_dung = ?')->execute([$userId]);
                    }

                    $upd = $conn->prepare(
                        'UPDATE dia_chi
                         SET ten_nguoi_nhan = ?, so_dien_thoai = ?, tinh_thanh = ?, quan_huyen = \'\', phuong_xa = ?, dia_chi_chi_tiet = ?, loai_dia_chi = ?, mac_dinh = ?
                         WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?'
                    );
                    $upd->execute([$recipientName, $phone, $province, $ward, $addressDetail, $addressType, $isDefault, $addressId, $userId]);
                    $msg = 'Đã cập nhật địa chỉ giao hàng.';
                    $msgType = 'success';
                } else {
                    $cntStmt = $conn->prepare('SELECT COUNT(*) FROM dia_chi WHERE ma_nguoi_dung = ?');
                    $cntStmt->execute([$userId]);
                    $existingCount = (int)$cntStmt->fetchColumn();
                    if ($existingCount >= 3) {
                        throw new InvalidArgumentException('Bạn đã đạt giới hạn 3 địa chỉ giao hàng.');
                    }

                    if ($existingCount === 0) {
                        $isDefault = 1;
                    }
                    if ($isDefault === 1) {
                        $conn->prepare('UPDATE dia_chi SET mac_dinh = 0 WHERE ma_nguoi_dung = ?')->execute([$userId]);
                    }

                    $ins = $conn->prepare(
                        'INSERT INTO dia_chi (ma_nguoi_dung, ten_nguoi_nhan, so_dien_thoai, tinh_thanh, quan_huyen, phuong_xa, dia_chi_chi_tiet, loai_dia_chi, mac_dinh)
                         VALUES (?, ?, ?, ?, \'\', ?, ?, ?, ?)'
                    );
                    $ins->execute([$userId, $recipientName, $phone, $province, $ward, $addressDetail, $addressType, $isDefault]);
                    $msg = 'Đã thêm địa chỉ giao hàng mới.';
                    $msgType = 'success';
                }

                $conn->commit();
            } elseif ($action === 'delete') {
                $addressId = (int)($_POST['address_id'] ?? 0);
                $conn->beginTransaction();

                $ownStmt = $conn->prepare('SELECT mac_dinh AS is_default FROM dia_chi WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?');
                $ownStmt->execute([$addressId, $userId]);
                $target = $ownStmt->fetch(PDO::FETCH_ASSOC);
                if (!$target) {
                    throw new InvalidArgumentException('Không tìm thấy địa chỉ hoặc bạn không có quyền xóa.');
                }

                $conn->prepare('DELETE FROM dia_chi WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?')->execute([$addressId, $userId]);

                if ((int)$target['is_default'] === 1) {
                    $nextStmt = $conn->prepare('SELECT ma_dia_chi FROM dia_chi WHERE ma_nguoi_dung = ? ORDER BY ma_dia_chi DESC LIMIT 1');
                    $nextStmt->execute([$userId]);
                    $nextId = $nextStmt->fetchColumn();
                    if ($nextId) {
                        $conn->prepare('UPDATE dia_chi SET mac_dinh = 1 WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?')->execute([(int)$nextId, $userId]);
                    }
                }

                $conn->commit();
                $msg = 'Đã xóa địa chỉ giao hàng.';
                $msgType = 'success';
            } elseif ($action === 'set_default') {
                $addressId = (int)($_POST['address_id'] ?? 0);
                $conn->beginTransaction();

                $ownStmt = $conn->prepare('SELECT ma_dia_chi FROM dia_chi WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?');
                $ownStmt->execute([$addressId, $userId]);
                if (!$ownStmt->fetch()) {
                    throw new InvalidArgumentException('Bạn không có quyền thao tác trên địa chỉ này.');
                }

                $conn->prepare('UPDATE dia_chi SET mac_dinh = 0 WHERE ma_nguoi_dung = ?')->execute([$userId]);
                $conn->prepare('UPDATE dia_chi SET mac_dinh = 1 WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?')->execute([$addressId, $userId]);

                $conn->commit();
                $msg = 'Đã đặt làm địa chỉ mặc định.';
                $msgType = 'success';
            }
        } catch (InvalidArgumentException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            $msg = $e->getMessage();
            $msgType = 'danger';
        } catch (PDOException $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log('Address error: ' . $e->getMessage());
            $msg = 'Không thể xử lý địa chỉ. Vui lòng thử lại.';
            $msgType = 'danger';
        }
    }
}

$addrStmt = $conn->prepare('SELECT ma_dia_chi AS address_id, ma_nguoi_dung AS user_id, ten_nguoi_nhan AS recipient_name, so_dien_thoai AS phone, tinh_thanh AS province, quan_huyen AS district, phuong_xa AS ward, dia_chi_chi_tiet AS address_detail, loai_dia_chi AS address_type, mac_dinh AS is_default, ngay_tao AS created_at FROM dia_chi WHERE ma_nguoi_dung = ? ORDER BY mac_dinh DESC, ma_dia_chi DESC');
$addrStmt->execute([$userId]);
$addresses = $addrStmt->fetchAll(PDO::FETCH_ASSOC);
$addressCount = count($addresses);

$pageTitle = 'Địa chỉ giao hàng - Computer Store';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= eAddr($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        .addr-page { max-width: 1160px; min-height: 68vh; margin: 36px auto 64px; padding: 0 20px; font-family: 'Be Vietnam Pro', sans-serif; }
        .addr-header { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 14px; margin-bottom: 22px; }
        .addr-header h1 { margin: 0 0 4px; color: #172554; font-size: 26px; font-weight: 800; }
        .addr-header p { margin: 0; color: #64748b; font-size: 14px; }
        .addr-top-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .addr-alert { padding: 13px 16px; border-radius: 10px; margin-bottom: 18px; font-size: 14px; font-weight: 600; }
        .addr-alert.success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; }
        .addr-alert.danger { background: #fef2f2; border: 1px solid #fecaca; color: #b91c1c; }
        .addr-alert.info { background: #eff6ff; border: 1px solid #bfdbfe; color: #1e40af; }
        .addr-list { display: grid; gap: 14px; }
        .addr-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px 22px; box-shadow: 0 4px 16px rgba(15, 23, 42, .04); }
        .addr-card.is-default { border-color: #2563eb; box-shadow: 0 6px 20px rgba(37, 99, 235, .10); }
        .addr-card-top { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 8px; }
        .addr-name { font-size: 15.5px; font-weight: 700; color: #0f172a; }
        .addr-phone { font-size: 14px; color: #475569; font-weight: 600; }
        .addr-badge { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .addr-badge--type { background: #f1f5f9; color: #334155; }
        .addr-badge--default { background: #dbeafe; color: #1d4ed8; }
        .addr-text { margin: 0 0 14px; color: #475569; font-size: 14px; line-height: 1.55; }
        .addr-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .addr-btn { display: inline-flex; align-items: center; gap: 6px; padding: 8px 14px; border-radius: 9px; font: inherit; font-size: 13px; font-weight: 600; border: 1px solid #cbd5e1; background: #fff; color: #334155; cursor: pointer; text-decoration: none; }
        .addr-btn:hover { background: #f8fafc; border-color: #94a3b8; }
        .addr-btn--primary { background: #2563eb; border-color: #2563eb; color: #fff; }
        .addr-btn--primary:hover { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
        .addr-btn--danger { color: #dc2626; border-color: #fecaca; background: #fef2f2; }
        .addr-btn--danger:hover { background: #dc2626; border-color: #dc2626; color: #fff; }
        .addr-modal { position: fixed; inset: 0; z-index: 1200; display: flex; align-items: center; justify-content: center; padding: 18px; background: rgba(15, 23, 42, .5); backdrop-filter: blur(3px); }
        .addr-modal[hidden] { display: none; }
        .addr-modal-panel { width: min(560px, 100%); max-height: 92vh; overflow-y: auto; background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px; box-shadow: 0 24px 60px rgba(15, 23, 42, .22); }
        .addr-modal-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .addr-modal-head h2 { margin: 0; font-size: 19px; font-weight: 800; color: #172554; }
        .addr-modal-close { width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e2e8f0; background: #f8fafc; color: #475569; font-size: 20px; cursor: pointer; }
        .addr-field { margin-bottom: 13px; }
        .addr-field label { display: block; margin-bottom: 5px; font-size: 13px; font-weight: 600; color: #334155; }
        .addr-field input, .addr-field select { width: 100%; height: 42px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 9px; font: inherit; font-size: 14px; background: #fff; color: #0f172a; }
        .addr-field input:focus, .addr-field select:focus { outline: none; border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37, 99, 235, .14); }
        .addr-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .addr-check { display: flex; align-items: center; gap: 8px; margin: 14px 0 18px; font-size: 13.5px; font-weight: 600; color: #334155; cursor: pointer; }
        .addr-check input { width: 16px; height: 16px; accent-color: #2563eb; }
        html.dark-mode .addr-header h1, html.dark-mode .addr-name, html.dark-mode .addr-modal-head h2 { color: #FFFFFF; }
        html.dark-mode .addr-header p, html.dark-mode .addr-phone, html.dark-mode .addr-text { color: #CBD5E1; }
        html.dark-mode .addr-card, html.dark-mode .addr-modal-panel { background: #161D27; border-color: #303B49; color: #E2E8F0; }
        html.dark-mode .addr-card.is-default { border-color: #3B82F6; }
        html.dark-mode .addr-badge--type { background: #1E3A5F; color: #93C5FD; }
        html.dark-mode .addr-badge--default { background: #14532D; color: #BBF7D0; }
        html.dark-mode .addr-field label, html.dark-mode .addr-check { color: #CBD5E1; }
        html.dark-mode .addr-field input, html.dark-mode .addr-field select { background: #0F141B; border-color: #303B49; color: #F8FAFC; }
        html.dark-mode .addr-btn, html.dark-mode .addr-modal-close { background: #1C2532; border-color: #303B49; color: #FFFFFF; opacity: 1; }
        html.dark-mode .addr-btn:hover, html.dark-mode .addr-modal-close:hover { background: #2A3647; border-color: #60A5FA; color: #FFFFFF; }
        html.dark-mode .addr-btn--primary { background: #2563EB; border-color: #2563EB; color: #FFFFFF; }
        html.dark-mode .addr-btn--primary:hover { background: #1D4ED8; border-color: #1D4ED8; color: #FFFFFF; }
        html.dark-mode .addr-btn--danger { background: #1C2532; border-color: #7F1D1D; color: #FCA5A5; }
        html.dark-mode .addr-btn--danger:hover { background: #B91C1C; border-color: #DC2626; color: #FFFFFF; }
        @media (max-width: 640px) { .addr-grid-2 { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<main class="addr-page">
    <div class="addr-header">
        <div>
            <h1>Địa chỉ giao hàng</h1>
            <p>Bạn đang có <?= $addressCount ?>/3 địa chỉ đã lưu.</p>
        </div>
        <div class="addr-top-actions">
            <a class="btn-back" href="account.php">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại tài khoản
            </a>
        </div>
    </div>

    <?php if ($msg !== ''): ?>
        <div class="addr-alert <?= eAddr($msgType) ?>" role="status"><?= eAddr($msg) ?></div>
    <?php endif; ?>

    <?php if ($addressCount >= 3): ?>
        <div class="addr-alert info">Bạn đã đạt giới hạn 3 địa chỉ giao hàng.</div>
    <?php endif; ?>

    <section class="addr-list" aria-label="Danh sách địa chỉ đã lưu">
        <?php if (!$addresses): ?>
            <div class="addr-card">
                <p class="addr-text" style="margin:0;">Bạn chưa lưu địa chỉ giao hàng nào. Nhấn <strong>+ Thêm địa chỉ</strong> để tạo địa chỉ mới.</p>
            </div>
        <?php else: ?>
            <?php foreach ($addresses as $addr): ?>
                <?php $isDef = (int)$addr['is_default'] === 1; ?>
                <article class="addr-card <?= $isDef ? 'is-default' : '' ?>">
                    <div class="addr-card-top">
                        <span class="addr-name"><?= eAddr($addr['recipient_name']) ?></span>
                        <span class="addr-phone">· <?= eAddr($addr['phone']) ?></span>
                        <span class="addr-badge addr-badge--type"><?= eAddr($typeLabels[$addr['address_type'] ?? 'home'] ?? 'Nhà riêng') ?></span>
                        <?php if ($isDef): ?>
                            <span class="addr-badge addr-badge--default">Mặc định</span>
                        <?php endif; ?>
                    </div>
                    <p class="addr-text"><?= eAddr(formatFullAddress($addr)) ?></p>
                    <div class="addr-actions">
                        <button type="button"
                                class="addr-btn js-edit-addr"
                                data-id="<?= (int)$addr['address_id'] ?>"
                                data-name="<?= eAddr($addr['recipient_name']) ?>"
                                data-phone="<?= eAddr($addr['phone']) ?>"
                                data-province="<?= eAddr($addr['province'] ?? '') ?>"
                                data-ward="<?= eAddr($addr['ward'] ?? '') ?>"
                                data-detail="<?= eAddr($addr['address_detail']) ?>"
                                data-type="<?= eAddr($addr['address_type'] ?? 'home') ?>"
                                data-default="<?= $isDef ? '1' : '0' ?>">
                            Chỉnh sửa
                        </button>
                        <?php if (!$isDef): ?>
                            <form method="POST" action="addresses.php" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= eAddr($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="action" value="set_default">
                                <input type="hidden" name="address_id" value="<?= (int)$addr['address_id'] ?>">
                                <button type="submit" class="addr-btn">Đặt làm mặc định</button>
                            </form>
                        <?php endif; ?>
                        <form method="POST" action="addresses.php" style="display:inline;" onsubmit="return confirm('Địa chỉ này sẽ bị xóa khỏi sổ địa chỉ. Bạn có chắc muốn xóa?');">
                            <input type="hidden" name="csrf_token" value="<?= eAddr($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="address_id" value="<?= (int)$addr['address_id'] ?>">
                            <button type="submit" class="addr-btn addr-btn--danger">Xóa</button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </section>

    <?php if ($addressCount < 3): ?>
        <div style="margin-top:20px;">
            <button type="button" id="btn-open-add-addr" class="addr-btn addr-btn--primary" style="padding:12px 20px;font-size:14px;">
                + Thêm địa chỉ mới
            </button>
        </div>
    <?php endif; ?>
</main>

<div class="addr-modal" id="addr-modal" hidden>
    <section class="addr-modal-panel" role="dialog" aria-modal="true" aria-labelledby="addr-modal-title">
        <div class="addr-modal-head">
            <h2 id="addr-modal-title">Thêm địa chỉ mới</h2>
            <button type="button" class="addr-modal-close" id="addr-modal-close" aria-label="Đóng">&times;</button>
        </div>

        <form method="POST" action="addresses.php" id="addr-modal-form">
            <input type="hidden" name="csrf_token" value="<?= eAddr($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="address_id" id="modal-address-id" value="0">

            <div class="addr-grid-2">
                <div class="addr-field">
                    <label for="modal-recipient-name">Họ tên người nhận *</label>
                    <input id="modal-recipient-name" name="recipient_name" type="text" required>
                </div>
                <div class="addr-field">
                    <label for="modal-phone">Số điện thoại *</label>
                    <input id="modal-phone" name="phone" type="tel" required placeholder="0901234567">
                </div>
            </div>

            <div class="addr-grid-2">
                <div class="addr-field">
                    <label for="modal-province">Tỉnh / Thành phố *</label>
                    <select id="modal-province" name="province" required>
                        <option value="">Đang tải...</option>
                    </select>
                </div>
                <div class="addr-field">
                    <label for="modal-ward">Phường / Xã *</label>
                    <select id="modal-ward" name="ward" required disabled>
                        <option value="">-- Chọn Tỉnh / Thành phố trước --</option>
                    </select>
                </div>
            </div>

            <div class="addr-grid-2">
                <div class="addr-field">
                    <label for="modal-address-detail">Địa chỉ cụ thể *</label>
                    <input id="modal-address-detail" name="address_detail" type="text" required placeholder="Số nhà, tên đường...">
                </div>
                <div class="addr-field">
                    <label for="modal-address-type">Loại địa chỉ</label>
                    <select id="modal-address-type" name="address_type">
                        <option value="home">Nhà riêng</option>
                        <option value="office">Văn phòng</option>
                        <option value="other">Khác</option>
                    </select>
                </div>
            </div>

            <label class="addr-check">
                <input type="checkbox" name="is_default" id="modal-is-default" value="1">
                Đặt làm địa chỉ mặc định
            </label>

            <div class="addr-actions" style="justify-content:flex-end;">
                <button type="button" class="addr-btn" id="addr-modal-cancel">Hủy</button>
                <button type="submit" class="addr-btn addr-btn--primary">Lưu địa chỉ</button>
            </div>
        </form>
    </section>
</div>

<script>
(function () {
    var modal = document.getElementById('addr-modal');
    var titleEl = document.getElementById('addr-modal-title');
    var openAddBtn = document.getElementById('btn-open-add-addr');
    var closeBtn = document.getElementById('addr-modal-close');
    var cancelBtn = document.getElementById('addr-modal-cancel');
    var idInput = document.getElementById('modal-address-id');
    var nameInput = document.getElementById('modal-recipient-name');
    var phoneInput = document.getElementById('modal-phone');
    var provSelect = document.getElementById('modal-province');
    var wardSelect = document.getElementById('modal-ward');
    var detailInput = document.getElementById('modal-address-detail');
    var typeSelect = document.getElementById('modal-address-type');
    var defCheck = document.getElementById('modal-is-default');

    var provincesLoaded = false;

    function loadWards(provinceCode, selectedWard) {
        wardSelect.disabled = true;
        wardSelect.innerHTML = '<option value="">Đang tải Phường / Xã...</option>';
        if (!provinceCode) {
            wardSelect.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố trước --</option>';
            return;
        }
        fetch('https://provinces.open-api.vn/api/v2/p/' + encodeURIComponent(provinceCode) + '?depth=2')
            .then(function (r) { return r.json(); })
            .then(function (data) {
                var wards = Array.isArray(data.wards) ? data.wards : [];
                wardSelect.innerHTML = '<option value="">-- Chọn Phường / Xã --</option>';
                wards.forEach(function (w) {
                    var opt = document.createElement('option');
                    opt.value = w.name;
                    opt.textContent = w.name;
                    if (selectedWard && w.name === selectedWard) opt.selected = true;
                    wardSelect.appendChild(opt);
                });
                wardSelect.disabled = false;
            })
            .catch(function () {
                wardSelect.innerHTML = '<option value="">Không thể tải Phường / Xã</option>';
            });
    }

    function ensureProvinces(callback) {
        if (provincesLoaded) {
            if (callback) callback();
            return;
        }
        fetch('https://provinces.open-api.vn/api/v2/p/')
            .then(function (r) { return r.json(); })
            .then(function (provinces) {
                provSelect.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố --</option>';
                provinces.forEach(function (p) {
                    var opt = document.createElement('option');
                    opt.value = p.name;
                    opt.textContent = p.name;
                    opt.dataset.code = p.code;
                    provSelect.appendChild(opt);
                });
                provincesLoaded = true;
                if (callback) callback();
            })
            .catch(function () {
                provSelect.innerHTML = '<option value="">Không thể tải Tỉnh / Thành phố</option>';
            });
    }

    provSelect.addEventListener('change', function () {
        var opt = provSelect.options[provSelect.selectedIndex];
        loadWards(opt ? opt.dataset.code : '', '');
    });

    function closeModal() {
        modal.hidden = true;
    }

    if (openAddBtn) {
        openAddBtn.addEventListener('click', function () {
            titleEl.textContent = 'Thêm địa chỉ mới';
            idInput.value = '0';
            nameInput.value = '';
            phoneInput.value = '';
            detailInput.value = '';
            typeSelect.value = 'home';
            defCheck.checked = false;
            wardSelect.disabled = true;
            wardSelect.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố trước --</option>';
            ensureProvinces(function () { provSelect.value = ''; });
            modal.hidden = false;
            nameInput.focus();
        });
    }

    document.querySelectorAll('.js-edit-addr').forEach(function (btn) {
        btn.addEventListener('click', function () {
            titleEl.textContent = 'Chỉnh sửa địa chỉ';
            idInput.value = btn.dataset.id;
            nameInput.value = btn.dataset.name || '';
            phoneInput.value = btn.dataset.phone || '';
            detailInput.value = btn.dataset.detail || '';
            typeSelect.value = btn.dataset.type || 'home';
            defCheck.checked = btn.dataset.default === '1';
            var targetProv = btn.dataset.province || '';
            var targetWard = btn.dataset.ward || '';
            ensureProvinces(function () {
                provSelect.value = targetProv;
                var opt = provSelect.options[provSelect.selectedIndex];
                if (opt && opt.dataset.code) {
                    loadWards(opt.dataset.code, targetWard);
                }
            });
            modal.hidden = false;
            nameInput.focus();
        });
    });

    if (closeBtn) closeBtn.addEventListener('click', closeModal);
    if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && !modal.hidden) closeModal(); });

    var editParam = new URLSearchParams(window.location.search).get('edit');
    if (editParam) {
        var targetEditBtn = document.querySelector('.js-edit-addr[data-id="' + editParam + '"]');
        if (targetEditBtn) targetEditBtn.click();
    }
})();
</script>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>

