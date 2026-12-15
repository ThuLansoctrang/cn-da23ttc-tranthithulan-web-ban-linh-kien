<?php
session_start();
require_once __DIR__ . '/config/database.php';

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function fmtPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; }

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId || $userId < 1) {
    $_SESSION['redirect_after_login'] = 'support-center.php';
    header('Location: auth/login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$uStmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE user_id = ? LIMIT 1");
$uStmt->execute([$userId]);
$user = $uStmt->fetch(PDO::FETCH_ASSOC);
$custName = $user['full_name'] ?? ($_SESSION['full_name'] ?? 'Khách hàng');
$custContact = trim(($user['phone'] ?? '') . ' ' . ($user['email'] ?? ''));

$flashOk = '';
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
                    $chk = $conn->prepare("SELECT order_id FROM orders WHERE order_id = ? AND user_id = ? LIMIT 1");
                    $chk->execute([$oid, $userId]);
                    if (!$chk->fetchColumn()) $oid = null;
                }
                $fullTopic = $topic;
                $ins = $conn->prepare("INSERT INTO support_conversations (user_id, customer_name, customer_contact, topic, order_id, status, unread_staff, last_message_at) VALUES (?, ?, ?, ?, ?, 'new', 1, NOW())");
                $ins->execute([$userId, $custName, $custContact, $fullTopic, $oid]);
                $cid = (int)$conn->lastInsertId();
                $conn->prepare("INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, message_text) VALUES (?, 'customer', ?, ?, ?)")
                     ->execute([$cid, $userId, $custName, $msg]);
                header('Location: support-center.php?id=' . $cid);
                exit;
            }
        } elseif ($act === 'reply_ticket') {
            $cid = (int)($_POST['conversation_id'] ?? 0);
            $msg = trim($_POST['message'] ?? '');
            $chk = $conn->prepare("SELECT * FROM support_conversations WHERE conversation_id = ? AND user_id = ? LIMIT 1");
            $chk->execute([$cid, $userId]);
            $conv = $chk->fetch(PDO::FETCH_ASSOC);
            if (!$conv) {
                $flashErr = 'Không tìm thấy yêu cầu hỗ trợ.';
            } elseif ($conv['status'] === 'resolved') {
                $flashErr = 'Yêu cầu này đã đóng, không thể gửi thêm tin nhắn.';
            } elseif ($msg === '') {
                $flashErr = 'Nội dung tin nhắn không được để trống.';
            } else {
                $conn->prepare("INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, message_text) VALUES (?, 'customer', ?, ?, ?)")
                     ->execute([$cid, $userId, $custName, $msg]);
                $newSt = $conv['status'] === 'waiting_customer' ? 'in_progress' : $conv['status'];
                $conn->prepare("UPDATE support_conversations SET status = ?, unread_staff = unread_staff + 1, last_message_at = NOW() WHERE conversation_id = ?")
                     ->execute([$newSt, $cid]);
                header('Location: support-center.php?id=' . $cid);
                exit;
            }
        }
    }
}

$viewId = (int)($_GET['id'] ?? 0);
$detailConv = null;
$detailMsgs = [];
if ($viewId > 0) {
    $ds = $conn->prepare("
        SELECT c.*, o.status AS order_status, o.total_amount AS order_total
        FROM support_conversations c
        LEFT JOIN orders o ON c.order_id = o.order_id
        WHERE c.conversation_id = ? AND c.user_id = ? LIMIT 1
    ");
    $ds->execute([$viewId, $userId]);
    $detailConv = $ds->fetch(PDO::FETCH_ASSOC);
    if ($detailConv) {
        $conn->prepare("UPDATE support_conversations SET unread_customer = 0 WHERE conversation_id = ?")->execute([$viewId]);
        $ms = $conn->prepare("SELECT * FROM support_messages WHERE conversation_id = ? ORDER BY message_id ASC");
        $ms->execute([$viewId]);
        $detailMsgs = $ms->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $flashErr = 'Bạn không có quyền xem yêu cầu này.';
    }
}

// Fetch user's orders for Area A
$ordersStmt = $conn->prepare("SELECT order_id, order_date, total_amount, status FROM orders WHERE user_id = ? ORDER BY order_id DESC LIMIT 15");
$ordersStmt->execute([$userId]);
$userOrders = $ordersStmt->fetchAll(PDO::FETCH_ASSOC);
$itemStmt = $conn->prepare("
    SELECT od.quantity, od.price, p.product_name,
           (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.is_primary DESC, pi.image_id ASC LIMIT 1) AS image_url
    FROM order_details od INNER JOIN products p ON od.product_id = p.product_id WHERE od.order_id = ?
");
foreach ($userOrders as &$ord) {
    $itemStmt->execute([$ord['order_id']]);
    $ord['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
}
unset($ord);

// Fetch user's tickets for Area B
$stFilter = $_GET['st'] ?? '';
$tWhere = "user_id = ?";
$tParams = [$userId];
if (in_array($stFilter, ['new', 'in_progress', 'waiting_customer', 'resolved'], true)) {
    $tWhere .= " AND status = ?";
    $tParams[] = $stFilter;
}
$tStmt = $conn->prepare("SELECT * FROM support_conversations WHERE $tWhere ORDER BY last_message_at DESC");
$tStmt->execute($tParams);
$myTickets = $tStmt->fetchAll(PDO::FETCH_ASSOC);

$statusMap = [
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
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>
<style>
.sc-wrap { max-width: 1200px; margin: 28px auto 48px; padding: 0 16px; }
.sc-head { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
.sc-head h1 { font-size: 24px; font-weight: 800; color: #0f172a; margin: 0; }
.sc-grid { display: grid; grid-template-columns: 2fr 3fr; gap: 22px; align-items: start; }
.sc-st-tabs { display: flex; flex-wrap: wrap; gap: 6px; }
.sc-st-tab {
    padding: 6px 12px; border-radius: 99px; border: 1px solid #dbe4f0;
    background: #f8fafc; color: #475569; font-size: 12.5px; font-weight: 600;
    text-decoration: none; white-space: nowrap; transition: all .15s;
}
.sc-st-tab:hover { border-color: #2563eb; color: #2563eb; }
.sc-st-tab.is-active { background: #2563eb; border-color: #2563eb; color: #fff; }
.sc-empty { text-align: center; padding: 44px 20px; color: #64748b; }
.sc-empty-ico { width: 56px; height: 56px; border-radius: 50%; background: #eff6ff; color: #2563eb; display: grid; place-items: center; margin: 0 auto 12px; font-size: 22px; }
.sc-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 20px; box-shadow: 0 2px 12px rgba(15,23,42,.04); }
.sc-title { font-size: 16.5px; font-weight: 700; color: #0f172a; margin: 0 0 14px; }
.sc-field { margin-bottom: 12px; }
.sc-field label { display: block; font-size: 13px; font-weight: 600; color: #334155; margin-bottom: 5px; }
.sc-input { width: 100%; max-width: 100%; padding: 9px 12px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 13.5px; box-sizing: border-box; }
textarea.sc-input { resize: vertical; min-height: 96px; }
.sc-btn { display: inline-flex; align-items: center; gap: 6px; padding: 10px 18px; border-radius: 9px; border: none; background: #2563eb; color: #fff; font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none; }
.sc-btn:hover { background: #1d4ed8; }
.sc-btn-out { background: #fff; color: #0f172a; border: 1px solid #cbd5e1; }
.sc-badge { display: inline-block; padding: 3px 9px; border-radius: 99px; font-size: 12px; font-weight: 600; }
.sc-msgs { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; max-height: 420px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; margin-bottom: 14px; }
.sc-msg { max-width: 78%; padding: 10px 14px; border-radius: 12px; font-size: 13.5px; line-height: 1.45; }
.sc-msg.customer { align-self: flex-end; background: #2563eb; color: #fff; }
.sc-msg.staff { align-self: flex-start; background: #fff; border: 1px solid #e2e8f0; color: #0f172a; }
.sc-table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
.sc-table th { text-align: left; padding: 10px; border-bottom: 2px solid #e2e8f0; color: #475569; }
.sc-table td { padding: 10px; border-bottom: 1px solid #f1f5f9; }
@media (max-width: 960px) { .sc-grid { grid-template-columns: 1fr; } }
html.dark-mode .sc-head h1, html.dark-mode .sc-title, html.dark-mode .sc-table td { color: #f1f5f9; }
html.dark-mode .sc-card, html.dark-mode .sc-btn-out, html.dark-mode .sc-msg.customer { background: #161b22; border-color: #303b49; color: #f1f5f9; }
html.dark-mode .sc-msgs { background: #0f141b; border-color: #303b49; }
html.dark-mode .sc-input { background: #0f141b; border-color: #303b49; color: #f1f5f9; }
</style>

<div class="sc-wrap">
    <div class="sc-head">
        <div>
            <h1>Trung tâm hỗ trợ khách hàng</h1>
            <div style="font-size:13.5px;color:#64748b;margin-top:4px;">Gửi yêu cầu và theo dõi phản hồi từ Computer Store</div>
        </div>
        <?php if ($detailConv): ?>
            <a href="support-center.php" class="sc-btn sc-btn-out">← Quay lại danh sách</a>
        <?php endif; ?>
    </div>

    <?php if ($flashErr): ?>
        <div style="padding:12px 16px;border-radius:10px;background:#fee2e2;color:#991b1b;margin-bottom:16px;"><?= e($flashErr) ?></div>
    <?php endif; ?>

    <?php if ($detailConv):
        [$stLabel, $stBg, $stFg] = $statusMap[$detailConv['status']] ?? [$detailConv['status'], '#f1f5f9', '#334155'];
    ?>
        <div class="sc-card">
            <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                <div>
                    <h2 class="sc-title" style="margin-bottom:4px;">Yêu cầu #<?= (int)$detailConv['conversation_id'] ?> · <?= e($detailConv['topic']) ?></h2>
                    <div style="font-size:13px;color:#64748b;">
                        Ngày gửi: <?= e(date('d/m/Y H:i', strtotime($detailConv['created_at']))) ?>
                        <?php if (!empty($detailConv['assigned_name'])): ?>
                            · Phụ trách: <strong><?= e($detailConv['assigned_name']) ?></strong>
                        <?php endif; ?>
                        <?php if (!empty($detailConv['order_id'])): ?>
                            · Đơn hàng: <strong>#<?= (int)$detailConv['order_id'] ?></strong> (<?= e($detailConv['order_status'] ?? '') ?>)
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="sc-msgs" id="sc-msgs-box">
                <?php foreach ($detailMsgs as $m): ?>
                    <div class="sc-msg <?= e($m['sender_type']) ?>">
                        <div style="font-size:11px;font-weight:700;opacity:.8;margin-bottom:3px;"><?= e($m['sender_name']) ?></div>
                        <div><?= nl2br(e($m['message_text'])) ?></div>
                        <div style="font-size:10.5px;opacity:.7;margin-top:4px;"><?= e(date('d/m/Y H:i', strtotime($m['created_at']))) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if ($detailConv['status'] === 'resolved'): ?>
                <div style="padding:12px;border-radius:10px;background:#f1f5f9;color:#475569;font-size:13.5px;text-align:center;">
                    Yêu cầu này đã đóng. Nếu cần hỗ trợ thêm, vui lòng <a href="support-center.php" style="color:#2563eb;font-weight:600;">tạo yêu cầu mới</a>.
                </div>
            <?php else: ?>
                <form method="POST" style="display:flex;gap:10px;">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="act" value="reply_ticket">
                    <input type="hidden" name="conversation_id" value="<?= (int)$detailConv['conversation_id'] ?>">
                    <input type="text" name="message" class="sc-input" placeholder="Nhập nội dung phản hồi..." required autocomplete="off">
                    <button type="submit" class="sc-btn">Gửi</button>
                </form>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <div class="sc-grid">
            <!-- A. Gửi yêu cầu hỗ trợ -->
            <div class="sc-card">
                <h2 class="sc-title">Gửi yêu cầu hỗ trợ</h2>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="act" value="create_ticket">
                    <input type="hidden" name="order_id" id="sc-order-id" value="">

                    <div class="sc-field">
                        <label>Loại hỗ trợ</label>
                        <select name="topic" id="sc-topic" class="sc-input">
                            <option value="Tư vấn sản phẩm">Tư vấn sản phẩm</option>
                            <option value="Hỏi về đơn hàng">Hỏi về đơn hàng</option>
                            <option value="Thanh toán">Thanh toán</option>
                            <option value="Giao hàng">Giao hàng</option>
                            <option value="Đổi trả và bảo hành">Đổi trả và bảo hành</option>
                            <option value="Khuyến mãi">Khuyến mãi</option>
                            <option value="Tài khoản">Tài khoản</option>
                            <option value="Vấn đề khác">Vấn đề khác</option>
                        </select>
                    </div>

                    <?php if (!empty($userOrders)): ?>
                    <div class="sc-field" id="sc-order-wrap" style="display:none;border:1px solid #e2e8f0;border-radius:10px;padding:10px;background:#f8fafc;">
                        <label>Đơn hàng liên quan (tùy chọn)</label>
                        <input type="search" id="sc-order-q" class="sc-input" placeholder="Tìm mã đơn hoặc tên sản phẩm..." style="margin-bottom:8px;">
                        <div id="sc-order-list" style="max-height:170px;overflow-y:auto;display:flex;flex-direction:column;gap:6px;"></div>
                        <div id="sc-order-prev" style="display:none;margin-top:8px;padding:8px;background:#fff;border:1px solid #bfdbfe;border-radius:8px;font-size:12.5px;"></div>
                    </div>
                    <?php endif; ?>

                    <div class="sc-field">
                        <label>Nội dung cần hỗ trợ *</label>
                        <textarea name="message" rows="4" class="sc-input" placeholder="Mô tả chi tiết vấn đề bạn đang gặp..." required></textarea>
                    </div>

                    <button type="submit" class="sc-btn" style="width:100%;justify-content:center;">Gửi yêu cầu</button>
                </form>
            </div>

            <!-- B. Yêu cầu hỗ trợ của tôi -->
            <div class="sc-card">
                <div style="margin-bottom:14px;">
                    <h2 class="sc-title" style="margin:0;">Yêu cầu hỗ trợ của tôi</h2>
                </div>

                <?php if (empty($myTickets)): ?>
                    <div class="sc-empty">
                        <div class="sc-empty-ico"><i class="fa-regular fa-comments"></i></div>
                        <div style="font-size:15.5px;font-weight:700;color:#0f172a;margin-bottom:4px;">Bạn chưa có yêu cầu hỗ trợ nào</div>
                        <div style="font-size:13px;">Các yêu cầu hỗ trợ bạn gửi sẽ được hiển thị tại đây.</div>
                    </div>
                <?php else: ?>
                    <div style="overflow-x:auto;">
                        <table class="sc-table">
                            <thead><tr><th>Mã</th><th>Chủ đề / Tiêu đề</th><th>Đơn hàng</th><th>Cập nhật</th><th></th></tr></thead>
                            <tbody>
                                <?php foreach ($myTickets as $tk): ?>
                                    <tr>
                                        <td><strong>#<?= (int)$tk['conversation_id'] ?></strong></td>
                                        <td><?= e($tk['topic']) ?></td>
                                        <td><?= !empty($tk['order_id']) ? '#' . (int)$tk['order_id'] : '—' ?></td>
                                        <td><?= e(date('d/m H:i', strtotime($tk['last_message_at']))) ?></td>
                                        <td><a href="?id=<?= (int)$tk['conversation_id'] ?>" class="sc-btn sc-btn-out" style="padding:5px 10px;font-size:12px;">Xem chi tiết</a></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
(function () {
    const msgs = document.getElementById('sc-msgs-box');
    if (msgs) msgs.scrollTop = msgs.scrollHeight;

    const topicSel = document.getElementById('sc-topic');
    const ordWrap  = document.getElementById('sc-order-wrap');
    const ordData  = <?= json_encode($userOrders, JSON_UNESCAPED_UNICODE) ?>;
    if (!topicSel || !ordWrap) return;

    function esc(s) { return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

    function toggleOrderBox() {
        const orderTopics = ['Hỏi về đơn hàng', 'Thanh toán', 'Giao hàng', 'Đổi trả và bảo hành'];
        ordWrap.style.display = orderTopics.includes(topicSel.value) ? 'block' : 'none';
    }
    topicSel.addEventListener('change', toggleOrderBox);
    toggleOrderBox();

    function renderOrders(q) {
        const list = document.getElementById('sc-order-list');
        const kw = (q || '').toLowerCase().trim();
        const rows = ordData.filter(o => !kw || ('#' + o.order_id).includes(kw) || (o.items || []).some(i => i.product_name.toLowerCase().includes(kw)));
        if (!rows.length) { list.innerHTML = '<div style="font-size:12px;color:#64748b;padding:6px;">Không tìm thấy đơn hàng.</div>'; return; }
        list.innerHTML = rows.map(o => {
            const f = (o.items && o.items[0]) || {};
            const qty = (o.items || []).reduce((s, x) => s + Number(x.quantity), 0);
            return `<div class="sc-ord-item" data-oid="${o.order_id}" style="display:flex;gap:8px;align-items:center;padding:6px 8px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;cursor:pointer;">
                ${f.image_url ? `<img src="${esc(f.image_url)}" style="width:34px;height:34px;object-fit:contain;border-radius:6px;">` : ''}
                <div style="flex:1;min-width:0;">
                    <div style="font-size:12px;font-weight:700;">#${o.order_id} · ${esc(o.status)}</div>
                    <div style="font-size:11.5px;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(f.product_name || 'Đơn hàng')} (${qty} SP)</div>
                </div>
                <strong style="font-size:12px;color:#2563eb;">${Number(o.total_amount).toLocaleString('vi-VN')} đ</strong>
            </div>`;
        }).join('');
        list.querySelectorAll('.sc-ord-item').forEach(el => el.addEventListener('click', () => pickOrder(Number(el.dataset.oid))));
    }

    function pickOrder(oid) {
        const hid = document.getElementById('sc-order-id');
        const prev = document.getElementById('sc-order-prev');
        const o = ordData.find(x => Number(x.order_id) === oid);
        if (!o) { hid.value = ''; prev.style.display = 'none'; return; }
        hid.value = o.order_id;
        prev.style.display = 'block';
        prev.innerHTML = `<div style="font-weight:700;margin-bottom:4px;">Đã chọn Đơn #${o.order_id} (${esc(o.status)})</div>` +
            (o.items || []).map(i => `<div style="display:flex;justify-content:space-between;"><span>${esc(i.product_name)} ×${i.quantity}</span><span>${Number(i.price).toLocaleString('vi-VN')} đ</span></div>`).join('') +
            `<div style="margin-top:6px;display:flex;justify-content:space-between;"><strong>Tổng: ${Number(o.total_amount).toLocaleString('vi-VN')} đ</strong><button type="button" id="sc-clear-ord" style="border:none;background:none;color:#dc2626;cursor:pointer;font-size:12px;">Bỏ chọn</button></div>`;
        document.getElementById('sc-clear-ord').addEventListener('click', () => pickOrder(0));
    }

    document.getElementById('sc-order-q').addEventListener('input', function () { renderOrders(this.value); });
    renderOrders('');
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
