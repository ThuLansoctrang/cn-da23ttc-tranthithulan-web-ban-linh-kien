<?php
$conn = \App\Core\Database::getConnection();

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

