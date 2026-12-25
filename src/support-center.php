<?php
session_start();
require_once __DIR__ . '/config/database.php';

if (!function_exists('e')) {
    function e($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
}
if (!function_exists('fmtPrice')) {
    function fmtPrice($p): string { return number_format((float)$p, 0, ',', '.') . ' đ'; }
}

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId || $userId < 1) {
    $_SESSION['redirect_after_login'] = 'support-center.php';
    header('Location: auth/login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$convCols = "ma_cuoc_tro_chuyen AS conversation_id, ma_nguoi_dung AS user_id, ma_khach_vang_lai AS guest_token, ten_khach_hang AS customer_name, lien_he_khach_hang AS customer_contact, chu_de AS topic, ma_don_hang AS order_id, trang_thai AS status, ma_nhan_vien_phu_trach AS assigned_to, ten_nhan_vien_phu_trach AS assigned_name, chua_doc_nhan_vien AS unread_staff, chua_doc_khach_hang AS unread_customer, tin_nhan_cuoi_luc AS last_message_at, ngay_tao AS created_at";

$uStmt = $conn->prepare("SELECT ho_ten AS full_name, email, so_dien_thoai AS phone FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
$uStmt->execute([$userId]);
$user = $uStmt->fetch(PDO::FETCH_ASSOC);
$custName = $user['full_name'] ?? ($_SESSION['full_name'] ?? 'Khách hàng');
$custContact = trim(($user['phone'] ?? '') . ' ' . ($user['email'] ?? ''));

$flashErr = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        $flashErr = 'Phiên làm việc không hợp lệ.';
    } else {
        $act = $_POST['act'] ?? '';
        if ($act === 'create_ticket') {
            $topic = trim($_POST['topic'] ?? 'Tư vấn sản phẩm');
            $msg   = trim($_POST['message'] ?? '');
            $oid   = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;
            if ($msg === '') {
                $flashErr = 'Vui lòng nhập nội dung cần hỗ trợ.';
            } else {
                if ($oid !== null) {
                    $chk = $conn->prepare("SELECT ma_don_hang FROM don_hang WHERE ma_don_hang = ? AND ma_nguoi_dung = ? LIMIT 1");
                    $chk->execute([$oid, $userId]);
                    if (!$chk->fetchColumn()) {
                        $oid = null;
                    }
                }
                $ins = $conn->prepare("
                    INSERT INTO cuoc_tro_chuyen_ho_tro (ma_nguoi_dung, ten_khach_hang, lien_he_khach_hang, chu_de, ma_don_hang, trang_thai, chua_doc_nhan_vien, tin_nhan_cuoi_luc)
                    VALUES (?, ?, ?, ?, ?, 'new', 1, NOW())
                ");
                $ins->execute([$userId, $custName, $custContact, $topic, $oid]);
                $cid = (int)$conn->lastInsertId();
                $conn->prepare("INSERT INTO tin_nhan_ho_tro (ma_cuoc_tro_chuyen, loai_nguoi_gui, ma_nguoi_gui, ten_nguoi_gui, noi_dung_tin_nhan) VALUES (?, 'customer', ?, ?, ?)")
                     ->execute([$cid, $userId, $custName, $msg]);
                header('Location: support-center.php?id=' . $cid);
                exit;
            }
        } elseif ($act === 'reply_ticket') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $msg = trim($_POST['message'] ?? '');
            $oid = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;
            $chk = $conn->prepare("SELECT $convCols FROM cuoc_tro_chuyen_ho_tro WHERE ma_cuoc_tro_chuyen = ? AND ma_nguoi_dung = ? LIMIT 1");
            $chk->execute([$cid, $userId]);
            $conv = $chk->fetch(PDO::FETCH_ASSOC);
            if (!$conv) {
                $flashErr = 'Không tìm thấy yêu cầu hỗ trợ.';
            } elseif ($conv['status'] === 'resolved') {
                $flashErr = 'Yêu cầu này đã đóng, vui lòng gửi yêu cầu mới.';
            } elseif ($msg === '') {
                $flashErr = 'Nội dung tin nhắn không được để trống.';
            } else {
                $conn->prepare("INSERT INTO tin_nhan_ho_tro (ma_cuoc_tro_chuyen, loai_nguoi_gui, ma_nguoi_gui, ten_nguoi_gui, noi_dung_tin_nhan) VALUES (?, 'customer', ?, ?, ?)")
                     ->execute([$cid, $userId, $custName, $msg]);
                $newSt = $conv['status'] === 'waiting_customer' ? 'in_progress' : $conv['status'];
                if ($oid !== null && empty($conv['order_id'])) {
                    $ochk = $conn->prepare("SELECT ma_don_hang FROM don_hang WHERE ma_don_hang = ? AND ma_nguoi_dung = ? LIMIT 1");
                    $ochk->execute([$oid, $userId]);
                    if ($ochk->fetchColumn()) {
                        $conn->prepare("UPDATE cuoc_tro_chuyen_ho_tro SET ma_don_hang = ? WHERE ma_cuoc_tro_chuyen = ?")
                             ->execute([$oid, $cid]);
                    }
                }
                $conn->prepare("UPDATE cuoc_tro_chuyen_ho_tro SET trang_thai = ?, chua_doc_nhan_vien = chua_doc_nhan_vien + 1, tin_nhan_cuoi_luc = NOW() WHERE ma_cuoc_tro_chuyen = ?")
                     ->execute([$newSt, $cid]);
                header('Location: support-center.php?id=' . $cid);
                exit;
            }
        }
    }
}

// Fetch user's conversations for switcher
$tStmt = $conn->prepare("SELECT $convCols FROM cuoc_tro_chuyen_ho_tro WHERE ma_nguoi_dung = ? ORDER BY tin_nhan_cuoi_luc DESC, ma_cuoc_tro_chuyen DESC");
$tStmt->execute([$userId]);
$myTickets = $tStmt->fetchAll(PDO::FETCH_ASSOC);

// Determine which conversation to open directly
$forceNew = isset($_GET['new']) && $_GET['new'] === '1';
$viewId = (int)($_GET['id'] ?? 0);
if (!$forceNew && $viewId <= 0 && !empty($myTickets)) {
    // Prefer latest active (non-resolved) conversation
    foreach ($myTickets as $tk) {
        if ($tk['status'] !== 'resolved') {
            $viewId = (int)$tk['conversation_id'];
            break;
        }
    }
    if ($viewId <= 0) {
        $viewId = (int)$myTickets[0]['conversation_id'];
    }
}

$detailConv = null;
$detailMsgs = [];
if ($viewId > 0 && !$forceNew) {
    $ds = $conn->prepare("
        SELECT c.ma_cuoc_tro_chuyen AS conversation_id, c.ma_nguoi_dung AS user_id, c.ten_khach_hang AS customer_name, c.lien_he_khach_hang AS customer_contact,
               c.chu_de AS topic, c.ma_don_hang AS order_id, c.trang_thai AS status, c.ten_nhan_vien_phu_trach AS assigned_name,
               c.chua_doc_nhan_vien AS unread_staff, c.chua_doc_khach_hang AS unread_customer, c.tin_nhan_cuoi_luc AS last_message_at, c.ngay_tao AS created_at,
               o.trang_thai AS order_status, o.tong_tien AS order_total
        FROM cuoc_tro_chuyen_ho_tro c
        LEFT JOIN don_hang o ON c.ma_don_hang = o.ma_don_hang
        WHERE c.ma_cuoc_tro_chuyen = ? AND c.ma_nguoi_dung = ?
        LIMIT 1
    ");
    $ds->execute([$viewId, $userId]);
    $detailConv = $ds->fetch(PDO::FETCH_ASSOC);
    if ($detailConv) {
        if ((int)$detailConv['unread_customer'] > 0) {
            $conn->prepare("UPDATE cuoc_tro_chuyen_ho_tro SET chua_doc_khach_hang = 0 WHERE ma_cuoc_tro_chuyen = ?")->execute([$viewId]);
            $detailConv['unread_customer'] = 0;
        }
        $ms = $conn->prepare("SELECT ma_tin_nhan AS message_id, loai_nguoi_gui AS sender_type, ten_nguoi_gui AS sender_name, noi_dung_tin_nhan AS message_text, ngay_tao AS created_at FROM tin_nhan_ho_tro WHERE ma_cuoc_tro_chuyen = ? ORDER BY ma_tin_nhan ASC");
        $ms->execute([$viewId]);
        $detailMsgs = $ms->fetchAll(PDO::FETCH_ASSOC);
    }
}

// Fetch user's orders with item count and review status (only belonging to $userId)
$ordersStmt = $conn->prepare("
    SELECT o.ma_don_hang AS order_id, o.ngay_dat_hang AS order_date, o.tong_tien AS total_amount, o.trang_thai AS status,
           (SELECT COUNT(*) FROM chi_tiet_don_hang od WHERE od.ma_don_hang = o.ma_don_hang) AS item_count,
           (SELECT COUNT(*) FROM chi_tiet_don_hang od
            LEFT JOIN danh_gia_san_pham dg ON dg.ma_chi_tiet_don_hang = od.ma_chi_tiet_don_hang
            WHERE od.ma_don_hang = o.ma_don_hang AND dg.ma_danh_gia IS NULL) AS unreviewed_count
    FROM don_hang o
    WHERE o.ma_nguoi_dung = ?
    ORDER BY o.ngay_dat_hang DESC, o.ma_don_hang DESC
    LIMIT 30
");
$ordersStmt->execute([$userId]);
$userOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);

$itemStmt = $conn->prepare("
    SELECT od.ma_chi_tiet_don_hang AS order_item_id, od.ma_san_pham AS product_id, od.so_luong AS quantity, od.don_gia AS price, p.ten_san_pham AS product_name,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham = p.ma_san_pham ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM chi_tiet_don_hang od
    INNER JOIN san_pham p ON od.ma_san_pham = p.ma_san_pham
    WHERE od.ma_don_hang = ?
    LIMIT 3
");

$deliveredStatuses = ['completed', 'delivered'];
$orderStatusMeta = [
    'pending'    => ['Chờ xác nhận', 1],
    'confirmed'  => ['Đã xác nhận', 2],
    'preparing'  => ['Đang chuẩn bị hàng', 3],
    'processing' => ['Đang xử lý', 3],
    'shipping'   => ['Đang giao', 4],
    'completed'  => ['Đã giao', 5],
    'delivered'  => ['Đã giao', 5],
    'cancelled'  => ['Đã hủy', 7],
    'failed'     => ['Thất bại', 7],
];

foreach ($userOrders as &$ord) {
    $itemStmt->execute([$ord['order_id']]);
    $ord['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
    $st = strtolower((string)$ord['status']);
    $isDelivered = in_array($st, $deliveredStatuses, true);
    $hasUnreviewed = $isDelivered && (int)$ord['unreviewed_count'] > 0;
    $ord['is_delivered'] = $isDelivered;
    $ord['has_unreviewed'] = $hasUnreviewed;
    if ($isDelivered) {
        $ord['sort_rank'] = $hasUnreviewed ? 5 : 6;
    } else {
        $ord['sort_rank'] = $orderStatusMeta[$st][1] ?? 4;
    }
    $meta = $orderStatusMeta[$st] ?? [ucfirst($st), 4];
    $ord['status_label'] = $meta[0];
    $ord['status_class'] = isset($orderStatusMeta[$st]) ? $st : 'other';
}
unset($ord);

usort($userOrders, function (array $a, array $b): int {
    if ($a['sort_rank'] !== $b['sort_rank']) {
        return $a['sort_rank'] <=> $b['sort_rank'];
    }
    $tA = strtotime((string)$a['order_date']);
    $tB = strtotime((string)$b['order_date']);
    if ($tA !== $tB) {
        return $tB <=> $tA;
    }
    return (int)$b['order_id'] <=> (int)$a['order_id'];
});

$topics = [
    ['label' => 'Tư vấn sản phẩm', 'icon' => 'fa-microchip', 'hint' => 'Xin chào, tôi muốn được tư vấn về sản phẩm phù hợp với nhu cầu của mình.'],
    ['label' => 'Đơn hàng',        'icon' => 'fa-box',       'hint' => 'Tôi muốn hỏi về tình trạng đơn hàng của mình.'],
    ['label' => 'Bảo hành',        'icon' => 'fa-shield-halved', 'hint' => 'Tôi cần hỗ trợ về chính sách bảo hành / đổi trả sản phẩm.'],
    ['label' => 'Giao hàng',       'icon' => 'fa-truck-fast','hint' => 'Tôi muốn hỏi về thời gian và phí giao hàng.'],
    ['label' => 'Thanh toán',      'icon' => 'fa-credit-card','hint' => 'Tôi cần hỗ trợ về phương thức thanh toán.'],
    ['label' => 'Khuyến mãi',      'icon' => 'fa-tags',      'hint' => 'Cho tôi hỏi về các chương trình khuyến mãi hiện có.'],
    ['label' => 'Khác',            'icon' => 'fa-circle-question', 'hint' => 'Tôi cần hỗ trợ thêm về vấn đề khác: '],
];

$convStatusMap = [
    'new'              => ['Mới gửi', '#fee2e2', '#dc2626'],
    'in_progress'      => ['Đang xử lý', '#dbeafe', '#1d4ed8'],
    'waiting_customer' => ['Đã phản hồi', '#fef3c7', '#d97706'],
    'resolved'         => ['Đã đóng', '#dcfce7', '#15803d'],
];

$pageTitle = 'Trung tâm hỗ trợ khách hàng';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<style>
.sc-wrap { max-width: 1240px; margin: 24px auto 48px; padding: 0 16px; }
.sc-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 18px; }
.sc-head h1 { font-size: 23px; font-weight: 800; color: #0f172a; margin: 0; }
.sc-layout { display: grid; grid-template-columns: 1fr 370px; gap: 18px; align-items: start; }
.sc-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; box-shadow: 0 2px 12px rgba(15,23,42,.04); }
.sc-title { font-size: 15.5px; font-weight: 700; color: #0f172a; margin: 0 0 12px; display: flex; align-items: center; gap: 8px; }

/* Topic chips */
.sc-topics-label { font-size: 13.5px; font-weight: 700; color: #1e293b; margin-bottom: 8px; }
.sc-topics { display: flex; flex-wrap: wrap; gap: 7px; margin-bottom: 14px; }
.sc-topic-chip {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 6px 11px; border-radius: 99px;
    border: 1px solid #dbe4f0; background: #f8fafc; color: #334155;
    font-size: 12.5px; font-weight: 600; cursor: pointer; transition: all .15s;
}
.sc-topic-chip:hover { border-color: #2563eb; color: #2563eb; background: #eff6ff; }
.sc-topic-chip.is-active { background: #2563eb; border-color: #2563eb; color: #fff; }

/* Conversation switcher */
.sc-switch { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 12px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; }
.sc-pill {
    padding: 5px 10px; border-radius: 99px; border: 1px solid #e2e8f0;
    background: #fff; color: #475569; font-size: 12px; font-weight: 600;
    text-decoration: none; white-space: nowrap;
}
.sc-pill:hover { border-color: #2563eb; color: #2563eb; }
.sc-pill.is-active { background: #eff6ff; border-color: #2563eb; color: #1d4ed8; }

/* Chat area */
.sc-msgs {
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;
    padding: 14px; height: 390px; overflow-y: auto;
    display: flex; flex-direction: column; gap: 10px; margin-bottom: 12px;
}
.sc-msg { max-width: 78%; padding: 10px 14px; border-radius: 12px; font-size: 13.5px; line-height: 1.45; }
.sc-msg.customer { align-self: flex-end; background: #2563eb; color: #fff; }
.sc-msg.staff { align-self: flex-start; background: #fff; border: 1px solid #e2e8f0; color: #0f172a; }
.sc-msg-empty { margin: auto; text-align: center; color: #64748b; max-width: 340px; }
.sc-msg-empty i { font-size: 30px; color: #93c5fd; margin-bottom: 8px; }
.sc-attached-ord {
    display: none; align-items: center; justify-content: space-between; gap: 8px;
    padding: 8px 12px; margin-bottom: 10px; border-radius: 9px;
    background: #eff6ff; border: 1px solid #bfdbfe; color: #1e3a8a; font-size: 12.5px;
}
.sc-input { width: 100%; padding: 10px 12px; border: 1px solid #cbd5e1; border-radius: 9px; font-size: 13.5px; box-sizing: border-box; font-family: inherit; }
.sc-btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 9px; border: none; background: #2563eb; color: #fff; font-size: 13.5px; font-weight: 600; cursor: pointer; text-decoration: none; white-space: nowrap; }
.sc-btn:hover { background: #1d4ed8; }
.sc-btn-sm { padding: 5px 10px; font-size: 12px; border-radius: 7px; }
.sc-btn-out { background: #fff; color: #1e293b; border: 1px solid #cbd5e1; }
.sc-btn-out:hover { border-color: #2563eb; color: #2563eb; background: #eff6ff; }
.sc-btn-review { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
.sc-btn-review:hover { background: #fde68a; }

/* Orders panel */
.sc-orders-list { display: flex; flex-direction: column; gap: 10px; max-height: 620px; overflow-y: auto; padding-right: 2px; }
.sc-ord-card {
    border: 1px solid #e2e8f0; border-radius: 11px; padding: 11px 12px;
    background: #fff; transition: border-color .15s;
}
.sc-ord-card:hover { border-color: #93c5fd; }
.sc-ord-top { display: flex; justify-content: space-between; align-items: center; gap: 6px; margin-bottom: 6px; }
.sc-ord-badge { display: inline-block; padding: 3px 9px; border-radius: 99px; font-size: 12px; font-weight: 700; white-space: nowrap; }
.sc-ord-item { display: flex; gap: 9px; align-items: center; margin-bottom: 8px; }
.sc-ord-img { width: 42px; height: 42px; object-fit: contain; border-radius: 7px; border: 1px solid #e2e8f0; background: #f8fafc; flex-shrink: 0; }
.sc-ord-review-note { font-size: 11.5px; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; border-radius: 7px; padding: 5px 8px; margin-bottom: 7px; }
.sc-ord-actions { display: flex; flex-wrap: wrap; gap: 6px; }

@media (max-width: 960px) {
    .sc-layout { grid-template-columns: 1fr; }
    .sc-orders-list { max-height: 420px; }
}
@media (max-width: 576px) {
    .sc-topics { display: grid; grid-template-columns: repeat(2, 1fr); }
    .sc-topic-chip { justify-content: center; }
    .sc-msgs { height: 320px; }
}
html.dark-mode .sc-head h1, html.dark-mode .sc-title, html.dark-mode .sc-topics-label { color: #f1f5f9; }
html.dark-mode .sc-card, html.dark-mode .sc-ord-card, html.dark-mode .sc-btn-out, html.dark-mode .sc-pill { background: #161b22; border-color: #303b49; color: #f1f5f9; }
html.dark-mode .sc-msgs, html.dark-mode .sc-input { background: #0f141b; border-color: #303b49; color: #f1f5f9; }
html.dark-mode .sc-msg.staff { background: #1e293b; border-color: #334155; color: #f1f5f9; }
html.dark-mode .sc-topic-chip { background: #1e293b; border-color: #334155; color: #e2e8f0; }
html.dark-mode .sc-topic-chip:hover { border-color: #60a5fa; color: #93c5fd; background: #1e3a5f; }
html.dark-mode .sc-topic-chip.is-active { background: #2563eb; border-color: #2563eb; color: #ffffff; }
html.dark-mode .sc-attached-ord { background: #1e3a5f; border-color: #3b82f6; color: #dbeafe; }
html.dark-mode .sc-msg-empty, html.dark-mode .sc-msg-empty div { color: #cbd5e1 !important; }
html.dark-mode .sc-ord-top strong, html.dark-mode .sc-conv-title, html.dark-mode .sc-ord-prod-name { color: #f8fafc !important; }
html.dark-mode .sc-switch { border-color: #303b49; }
html.dark-mode .sc-pill.is-active { background: #1e3a5f; border-color: #3b82f6; color: #dbeafe; }
</style>

<div class="sc-wrap">
    <div class="sc-head">
        <div>
            <h1>Trung tâm hỗ trợ khách hàng</h1>
            <div style="font-size:13.5px;color:#64748b;margin-top:3px;">Gửi yêu cầu và theo dõi phản hồi từ Computer Store</div>
        </div>
        <a href="support-center.php?new=1" class="sc-btn sc-btn-out sc-btn-sm">
            <i class="fa-solid fa-plus"></i> Yêu cầu mới
        </a>
    </div>

    <?php if ($flashErr): ?>
        <div style="padding:11px 14px;border-radius:10px;background:#fee2e2;color:#991b1b;margin-bottom:14px;font-size:13.5px;"><?= e($flashErr) ?></div>
    <?php endif; ?>

    <div class="sc-layout">
        <!-- Khu vực hội thoại chính -->
        <div class="sc-card">
            <?php if (!empty($myTickets)): ?>
                <div class="sc-switch">
                    <span style="font-size:12px;color:#64748b;font-weight:600;">Hội thoại:</span>
                    <?php foreach (array_slice($myTickets, 0, 5) as $tk):
                        $tkId = (int)$tk['conversation_id'];
                        $isActive = $detailConv && (int)$detailConv['conversation_id'] === $tkId;
                    ?>
                        <a href="support-center.php?id=<?= $tkId ?>" class="sc-pill <?= $isActive ? 'is-active' : '' ?>">
                            #<?= $tkId ?> · <?= e($tk['topic']) ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($detailConv):
                [$cLabel, $cBg, $cFg] = $convStatusMap[$detailConv['status']] ?? [$detailConv['status'], '#f1f5f9', '#334155'];
            ?>
                <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:8px;margin-bottom:12px;">
                    <div>
                        <div class="sc-conv-title" style="font-size:15.5px;font-weight:700;color:#0f172a;">
                            Yêu cầu #<?= (int)$detailConv['conversation_id'] ?> · <?= e($detailConv['topic']) ?>
                            <span class="sc-ord-badge" style="background:<?= $cBg ?>;color:<?= $cFg ?>;margin-left:6px;"><?= e($cLabel) ?></span>
                        </div>
                        <div style="font-size:12.5px;color:#64748b;margin-top:2px;">
                            Ngày tạo: <?= e(date('d/m/Y H:i', strtotime($detailConv['created_at']))) ?>
                            <?php if (!empty($detailConv['assigned_name'])): ?>
                                · Phụ trách: <strong><?= e($detailConv['assigned_name']) ?></strong>
                            <?php endif; ?>
                            <?php if (!empty($detailConv['order_id'])): ?>
                                · Đơn hàng: <strong>#<?= (int)$detailConv['order_id'] ?></strong>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Khu vực chọn chủ đề -->
            <div class="sc-topics-label">Bạn cần hỗ trợ vấn đề gì?</div>
            <div class="sc-topics" id="sc-topics">
                <?php
                $selectedTopic = $detailConv['topic'] ?? 'Tư vấn sản phẩm';
                foreach ($topics as $tp):
                    $activeCls = ($selectedTopic === $tp['label']) ? 'is-active' : '';
                ?>
                    <button type="button"
                            class="sc-topic-chip <?= $activeCls ?>"
                            data-topic="<?= e($tp['label']) ?>"
                            data-hint="<?= e($tp['hint']) ?>">
                        <i class="fa-solid <?= e($tp['icon']) ?>"></i>
                        <span><?= e($tp['label']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>

            <!-- Khung lịch sử hội thoại -->
            <div class="sc-msgs" id="sc-msgs-box">
                <?php if (!empty($detailMsgs)): ?>
                    <?php foreach ($detailMsgs as $m): ?>
                        <div class="sc-msg <?= e($m['sender_type']) ?>">
                            <div style="font-size:11px;font-weight:700;opacity:.85;margin-bottom:3px;"><?= e($m['sender_name']) ?></div>
                            <div><?= nl2br(e($m['message_text'])) ?></div>
                            <div style="font-size:10.5px;opacity:.7;margin-top:4px;"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="sc-msg-empty">
                        <i class="fa-regular fa-comments"></i>
                        <div style="font-weight:700;color:#1e293b;margin-bottom:4px;">Xin chào <?= e($custName) ?>!</div>
                        <div style="font-size:13px;">Hãy chọn chủ đề hỗ trợ, chọn đơn hàng ở cột bên phải (nếu cần) và nhập nội dung bên dưới để bắt đầu trao đổi với Computer Store.</div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Thông tin đơn hàng đang gắn -->
            <div class="sc-attached-ord" id="sc-attached-ord">
                <span><i class="fa-solid fa-box"></i> <span id="sc-attached-text"></span></span>
                <button type="button" id="sc-clear-ord" style="border:none;background:none;color:#dc2626;font-weight:700;cursor:pointer;font-size:12px;">Bỏ chọn</button>
            </div>

            <?php if ($detailConv && $detailConv['status'] === 'resolved'): ?>
                <div style="padding:11px;border-radius:10px;background:#f1f5f9;color:#475569;font-size:13px;text-align:center;">
                    Yêu cầu này đã đóng. <a href="support-center.php?new=1" style="color:#2563eb;font-weight:700;">Bắt đầu yêu cầu mới →</a>
                </div>
            <?php else: ?>
                <form method="POST" style="display:flex;gap:8px;align-items:center;">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="act" value="<?= $detailConv ? 'reply_ticket' : 'create_ticket' ?>">
                    <?php if ($detailConv): ?>
                        <input type="hidden" name="conversation_id" value="<?= (int)$detailConv['conversation_id'] ?>">
                    <?php endif; ?>
                    <input type="hidden" name="topic" id="sc-topic-input" value="<?= e($selectedTopic) ?>">
                    <input type="hidden" name="order_id" id="sc-order-input" value="<?= (int)($detailConv['order_id'] ?? 0) ?: '' ?>">
                    <input type="text" name="message" id="sc-msg-input" class="sc-input" placeholder="Nhập nội dung cần hỗ trợ..." required autocomplete="off">
                    <button type="submit" class="sc-btn"><i class="fa-solid fa-paper-plane"></i> Gửi</button>
                </form>
            <?php endif; ?>
        </div>

        <!-- Khu vực đơn hàng của khách hàng -->
        <aside class="sc-card">
            <h2 class="sc-title"><i class="fa-solid fa-bag-shopping" style="color:#2563eb;"></i> Đơn hàng của bạn</h2>
            <?php if (empty($userOrders)): ?>
                <div style="text-align:center;padding:28px 12px;color:#64748b;font-size:13px;">
                    <i class="fa-solid fa-box-open" style="font-size:26px;color:#cbd5e1;margin-bottom:8px;display:block;"></i>
                    Bạn chưa có đơn hàng nào.
                </div>
            <?php else: ?>
                <div class="sc-orders-list">
                    <?php foreach ($userOrders as $ord):
                        $firstItem = $ord['items'][0] ?? null;
                        $extraCount = max(0, (int)$ord['item_count'] - 1);
                    ?>
                        <div class="sc-ord-card">
                            <div class="sc-ord-top">
                                <strong style="font-size:13px;color:#0f172a;">Đơn #<?= (int)$ord['order_id'] ?></strong>
                                <span class="order-status-badge order-status-badge--<?= e($ord['status_class']) ?>">
                                    <?= e($ord['status_label']) ?>
                                </span>
                            </div>

                            <div style="font-size:11.5px;color:#64748b;margin-bottom:7px;">
                                Ngày đặt: <?= e(date('d/m/Y H:i', strtotime($ord['order_date']))) ?> ·
                                <strong style="color:#2563eb;"><?= fmtPrice($ord['total_amount']) ?></strong>
                            </div>

                            <?php if ($firstItem): ?>
                                <div class="sc-ord-item">
                                    <?php if (!empty($firstItem['image_url'])): ?>
                                        <img src="<?= e($firstItem['image_url']) ?>" alt="" class="sc-ord-img">
                                    <?php else: ?>
                                        <div class="sc-ord-img" style="display:grid;place-items:center;color:#94a3b8;"><i class="fa-solid fa-box"></i></div>
                                    <?php endif; ?>
                                    <div style="min-width:0;flex:1;">
                                        <div class="sc-ord-prod-name" style="font-size:12.5px;font-weight:600;color:#1e293b;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                            <?= e($firstItem['product_name']) ?>
                                        </div>
                                        <div style="font-size:11.5px;color:#64748b;">
                                            SL: <?= (int)$firstItem['quantity'] ?><?= $extraCount > 0 ? " (+{$extraCount} sản phẩm khác)" : '' ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="sc-ord-actions">
                                <button type="button"
                                        class="sc-btn sc-btn-out sc-btn-sm js-support-order"
                                        data-order-id="<?= (int)$ord['order_id'] ?>"
                                        data-order-status="<?= e($ord['status_label']) ?>"
                                        data-order-total="<?= e(fmtPrice($ord['total_amount'])) ?>">
                                    <i class="fa-solid fa-headset"></i> Yêu cầu hỗ trợ đơn này
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<script>
(function () {
    const msgs = document.getElementById('sc-msgs-box');
    const savedScrollY = sessionStorage.getItem('sc_scroll_y');
    if (savedScrollY !== null) {
        if ('scrollRestoration' in history) history.scrollRestoration = 'manual';
        sessionStorage.removeItem('sc_scroll_y');
        window.scrollTo(0, parseInt(savedScrollY, 10) || 0);
        if (msgs) msgs.scrollTop = msgs.scrollHeight;
    } else if (msgs) {
        msgs.scrollTop = msgs.scrollHeight;
    }

    const msgInputEl = document.getElementById('sc-msg-input');
    const chatForm = msgInputEl ? msgInputEl.closest('form') : null;
    if (chatForm) {
        chatForm.addEventListener('submit', async (ev) => {
            ev.preventDefault();
            const submitBtn = chatForm.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;
            try {
                const fd = new FormData(chatForm);
                const res = await fetch(chatForm.getAttribute('action') || window.location.href, {
                    method: 'POST',
                    body: fd,
                    credentials: 'same-origin'
                });
                const finalUrl = res.url || window.location.href;
                const html = await res.text();
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const newMsgs = doc.getElementById('sc-msgs-box');
                if (newMsgs && msgs) {
                    msgs.innerHTML = newMsgs.innerHTML;
                    msgs.scrollTop = msgs.scrollHeight;
                }
                const newForm = doc.querySelector('#sc-msg-input') ? doc.querySelector('#sc-msg-input').closest('form') : null;
                if (newForm) {
                    const newAct = newForm.querySelector('input[name="act"]');
                    const curAct = chatForm.querySelector('input[name="act"]');
                    if (newAct && curAct) curAct.value = newAct.value;
                    const newCid = newForm.querySelector('input[name="conversation_id"]');
                    if (newCid) {
                        let curCid = chatForm.querySelector('input[name="conversation_id"]');
                        if (!curCid) {
                            curCid = document.createElement('input');
                            curCid.type = 'hidden';
                            curCid.name = 'conversation_id';
                            chatForm.appendChild(curCid);
                        }
                        curCid.value = newCid.value;
                    }
                }
                if (finalUrl && finalUrl !== window.location.href && window.history && window.history.replaceState) {
                    window.history.replaceState(null, '', finalUrl);
                }
                if (msgInputEl) {
                    msgInputEl.value = '';
                    msgInputEl.focus({ preventScroll: true });
                }
            } catch (e) {
                chatForm.submit();
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    }

    const topicInput = document.getElementById('sc-topic-input');
    const orderInput = document.getElementById('sc-order-input');
    const msgInput = document.getElementById('sc-msg-input');
    const attachedBox = document.getElementById('sc-attached-ord');
    const attachedText = document.getElementById('sc-attached-text');
    const clearBtn = document.getElementById('sc-clear-ord');
    const chips = document.querySelectorAll('.sc-topic-chip');

    function selectTopic(label, hint, fillHint) {
        if (topicInput) topicInput.value = label;
        chips.forEach(c => c.classList.toggle('is-active', c.dataset.topic === label));
        if (fillHint && msgInput && hint) {
            msgInput.value = hint;
            msgInput.focus();
        }
    }

    chips.forEach(chip => {
        chip.addEventListener('click', () => {
            selectTopic(chip.dataset.topic, chip.dataset.hint, true);
        });
    });

    function setOrder(id, status, total) {
        if (!id) {
            if (orderInput) orderInput.value = '';
            if (attachedBox) attachedBox.style.display = 'none';
            return;
        }
        if (orderInput) orderInput.value = String(id);
        if (attachedText) attachedText.textContent = `Đang hỗ trợ Đơn #${id} (${status}) · ${total}`;
        if (attachedBox) attachedBox.style.display = 'flex';
        selectTopic('Đơn hàng', `Tôi muốn hỏi về tình trạng đơn hàng #${id}.`, true);
    }

    document.querySelectorAll('.js-support-order').forEach(btn => {
        btn.addEventListener('click', () => {
            setOrder(btn.dataset.orderId, btn.dataset.orderStatus, btn.dataset.orderTotal);
        });
    });

    if (clearBtn) {
        clearBtn.addEventListener('click', () => setOrder('', '', ''));
    }
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
