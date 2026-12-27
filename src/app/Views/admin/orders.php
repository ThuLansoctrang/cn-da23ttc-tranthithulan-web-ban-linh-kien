<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng — Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <style>
        .order-detail-grid { display: grid; grid-template-columns: 1fr 340px; gap: 20px; align-items: start; }
        .shipping-readonly { padding: 18px 20px; display: grid; gap: 12px; font-size: 14px; }
        .shipping-info-row { display: flex; flex-direction: column; gap: 4px; padding: 10px 12px; border: 1px solid #e2e8f0; border-radius: 8px; background: #f8fafc; }
        .shipping-info-label { font-size: 12.5px; color: #64748b; font-weight: 500; }
        .shipping-info-value { font-size: 14px; color: #0f172a; font-weight: 600; word-break: break-word; }
        .tracking-code-line { display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap; }
        .tracking-code-value { font-size: 14px; color: #1d4ed8; font-weight: 700; letter-spacing: 0.02em; word-break: break-all; }
        .btn-copy-tracking { white-space: nowrap; flex-shrink: 0; }
        .tracking-copy-feedback { padding: 8px 12px; border-radius: 8px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; font-size: 13px; font-weight: 600; }
        .shipping-missing-notice { padding: 10px 12px; border-radius: 8px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 13px; line-height: 1.5; }
        @media (max-width: 900px) {
            .order-detail-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="admin-body">
<?php $pageHeading = ($_SESSION['role'] ?? '') === 'manager' ? 'Quản lý đơn hàng' : 'Đơn hàng'; include dirname(__DIR__, 3) . '/admin/includes/sidebar.php'; ?>

<div class="admin-container">

<?php if ($msg): ?>
<div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div>
<?php endif; ?>

<!-- ════════ XEM CHI TIẾT ════════ -->
<?php if ($viewOrder): ?>
<div class="page-header">
    <h1 class="page-title">Đơn hàng #<?= $viewOrder['order_id'] ?></h1>
    <a href="?action=list" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Danh sách</a>
</div>

<div class="order-detail-grid">

    <div>
        <div class="admin-card" style="margin-bottom:20px;">
            <div class="admin-card-header">Sản phẩm đặt mua</div>
            <table class="admin-table">
                <thead>
                    <tr><th>Sản phẩm</th><th>Đơn giá</th><th>SL</th><th>Thành tiền</th></tr>
                </thead>
                <tbody>
                <?php foreach ($orderDetails as $d): ?>
                <tr>
                    <td>
                        <div style="display:flex;align-items:center;gap:10px;">
                            <?php if ($d['thumb']): ?>
                            <img src="<?= e(app_url($d['thumb'])) ?>"
                                 style="width:44px;height:44px;object-fit:contain;border:1px solid #e2e8f0;border-radius:6px;">
                            <?php endif; ?>
                            <span class="fw-600"><?= e($d['product_name']) ?></span>
                        </div>
                    </td>
                    <td class="text-muted"><?= formatPrice($d['price']) ?></td>
                    <td><?= (int)$d['quantity'] ?></td>
                    <td class="text-blue fw-700"><?= formatPrice($d['price'] * $d['quantity']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" style="text-align:right;font-weight:700;padding:14px 16px;">Tổng đơn hàng</td>
                        <td class="text-blue fw-700" style="padding:14px 16px;"><?= formatPrice($viewOrder['total_amount']) ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div>
        <div class="admin-card" style="margin-bottom:16px;">
            <div class="admin-card-header">Thông tin nhận hàng</div>
            <div style="padding:16px;font-size:14px;line-height:1.8;">
                <p><strong>Người nhận:</strong> <?= e($viewOrder['shipping_name']) ?></p>
                <p><strong>Số điện thoại:</strong> <?= e($viewOrder['shipping_phone']) ?></p>
                <p><strong>Địa chỉ:</strong> <?= e($viewOrder['shipping_address']) ?></p>
                <?php if ($viewOrder['note']): ?>
                <p><strong>Ghi chú:</strong> <?= e($viewOrder['note']) ?></p>
                <?php endif; ?>
                <p><strong>Ngày đặt:</strong> <?= date('d/m/Y H:i', strtotime($viewOrder['order_date'])) ?></p>
                <p><strong>Trạng thái:</strong>
                    <span class="badge <?= $statusCss[$viewOrder['status']] ?? '' ?>">
                        <?= e($statusLabels[$viewOrder['status']] ?? $viewOrder['status']) ?>
                    </span>
                </p>
                <?php if (($viewOrder['status'] ?? '') === 'cancelled' && !empty($viewOrder['cancel_reason'])): ?>
                <p style="margin-top:8px;padding:10px 12px;border-radius:8px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;">
                    <strong>Lý do hủy:</strong> <?= e($viewOrder['cancel_reason']) ?>
                    <?php if (!empty($viewOrder['cancelled_at'])): ?>
                    <br><small style="color:#7f1d1d;">Thời gian hủy: <?= date('d/m/Y H:i', strtotime($viewOrder['cancelled_at'])) ?></small>
                    <?php endif; ?>
                </p>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card" style="margin-bottom:16px;">
            <div class="admin-card-header">Thông tin vận chuyển</div>
            <?php
            $orderStatus = (string)($viewOrder['status'] ?? '');
            $isConfirmedOrLater = in_array($orderStatus, ['confirmed', 'shipping', 'completed', 'cancelled'], true);
            $shippingProvider = trim((string)($viewOrder['shipping_provider'] ?? ''));
            $trackingCode = trim((string)($viewOrder['tracking_code'] ?? ''));
            ?>
            <?php if (!$isConfirmedOrLater): ?>
            <form method="POST" action="orders.php?view=<?= (int)$viewOrder['order_id'] ?>" style="padding:18px 20px;display:grid;gap:12px;">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="order_id" value="<?= (int)$viewOrder['order_id'] ?>">
                <input type="hidden" name="save_tracking" value="1">
                <div class="form-group" style="margin:0;">
                    <label style="display:block;font-weight:600;margin-bottom:5px;">Đơn vị vận chuyển *</label>
                    <select name="shipping_provider" class="form-control" required style="width:100%;height:40px;padding:0 10px;border:1px solid #cbd5e1;border-radius:8px;">
                        <option value="">-- Chọn đơn vị --</option>
                        <?php foreach (['Giao Hàng Nhanh (GHN)', 'Giao Hàng Tiết Kiệm (GHTK)', 'Viettel Post', 'J&T Express', 'SPX Express', 'Khác'] as $prov): ?>
                            <option value="<?= e($prov) ?>" <?= $shippingProvider === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0;">
                    <label style="display:block;font-weight:600;margin-bottom:5px;">Mã vận đơn *</label>
                    <input type="text" name="tracking_code" required maxlength="100"
                           value="<?= e($trackingCode) ?>"
                           placeholder="Ví dụ: GHN88419204"
                           style="width:100%;height:40px;padding:0 12px;border:1px solid #cbd5e1;border-radius:8px;">
                </div>
                <button type="submit" class="btn btn-primary">Lưu thông tin vận chuyển</button>
            </form>
            <?php else: ?>
            <div class="shipping-readonly">
                <div class="shipping-info-row">
                    <span class="shipping-info-label">Đơn vị vận chuyển</span>
                    <span class="shipping-info-value"><?= $shippingProvider !== '' ? e($shippingProvider) : 'Chưa cập nhật' ?></span>
                </div>
                <div class="shipping-info-row">
                    <span class="shipping-info-label">Mã vận đơn</span>
                    <?php if ($trackingCode !== ''): ?>
                    <div class="tracking-code-line">
                        <span class="tracking-code-value" id="tracking-code-text"><?= e($trackingCode) ?></span>
                        <button type="button" class="btn btn-outline btn-sm btn-copy-tracking" id="btn-copy-tracking" data-copy-tracking="<?= e($trackingCode) ?>">
                            <i class="fa-regular fa-copy"></i> Sao chép
                        </button>
                    </div>
                    <?php else: ?>
                    <span class="shipping-info-value text-muted">Chưa cập nhật</span>
                    <?php endif; ?>
                </div>
                <?php if ($trackingCode !== ''): ?>
                <div id="tracking-copy-feedback" class="tracking-copy-feedback" role="status" aria-live="polite" hidden>
                    Đã sao chép mã vận đơn
                </div>
                <?php endif; ?>
                <?php if ($shippingProvider === '' || $trackingCode === ''): ?>
                <div class="shipping-missing-notice">
                    Đơn hàng đã ở trạng thái <strong><?= e($statusLabels[$orderStatus] ?? $orderStatus) ?></strong> nhưng chưa có đầy đủ thông tin vận chuyển trong hệ thống.
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Cập nhật trạng thái -->
        <?php $nextStatuses = $allowedTransitions[$viewOrder['status']] ?? []; ?>
        <?php if ($nextStatuses): ?>
        <div class="admin-card">
            <div class="admin-card-header">Cập nhật trạng thái</div>
            <form method="POST" style="padding:16px;">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="order_id" value="<?= $viewOrder['order_id'] ?>">
                <select name="new_status" class="form-control" style="margin-bottom:12px;">
                    <?php foreach ($nextStatuses as $ns): ?>
                    <option value="<?= $ns ?>"><?= e($statusLabels[$ns] ?? $ns) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fa-solid fa-check"></i> Cập nhật
                </button>
            </form>
        </div>
        <?php else: ?>
        <div class="alert alert-info">Đơn hàng đã ở trạng thái kết thúc.</div>
        <?php endif; ?>
    </div>

</div>

<?php else: ?>
<!-- ════════ DANH SÁCH ════════ -->
<div class="page-header">
    <h1 class="page-title">Đơn hàng</h1>
    <span class="text-muted">Tổng: <?= number_format($total) ?> đơn</span>
</div>

<form method="GET" class="filter-bar">
    <input type="text" name="q" placeholder="Tên, SĐT, mã đơn..." value="<?= e($search) ?>">
    <select name="status">
        <option value="">Tất cả trạng thái</option>
        <?php foreach ($statusLabels as $k => $v): ?>
        <option value="<?= $k ?>" <?= $statusFilter === $k ? 'selected' : '' ?>><?= $v ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
    <a href="?" class="btn btn-outline btn-sm">Xóa lọc</a>
</form>

<div class="admin-card">
<table class="admin-table">
    <thead>
        <tr>
            <th>#Đơn</th>
            <th>Người nhận</th>
            <th>Số điện thoại</th>
            <th>Tổng tiền</th>
            <th>Trạng thái</th>
            <th>Ngày đặt</th>
            <th>Thao tác</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($orders as $o): ?>
    <tr>
        <td class="fw-700 text-blue">#<?= $o['order_id'] ?></td>
        <td class="fw-600"><?= e($o['shipping_name']) ?></td>
        <td class="text-muted"><?= e($o['shipping_phone']) ?></td>
        <td class="fw-700"><?= formatPrice($o['total_amount']) ?></td>
        <td><span class="badge <?= $statusCss[$o['status']] ?? '' ?>"><?= e($statusLabels[$o['status']] ?? $o['status']) ?></span></td>
        <td class="text-muted"><?= date('d/m/Y H:i', strtotime($o['order_date'])) ?></td>
        <td>
            <a href="?view=<?= $o['order_id'] ?>" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-eye"></i> Xem
            </a>
        </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$orders): ?>
    <tr><td colspan="7" class="text-center text-muted" style="padding:30px;">Không có đơn hàng nào.</td></tr>
    <?php endif; ?>
    </tbody>
</table>
</div>

<?php if ($totalPages > 1): ?>
<div class="pagination">
    <?php
    $qs = http_build_query(array_filter(['q'=>$search,'status'=>$statusFilter]));
    for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?<?= $qs ?>&page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
    <?php endfor; ?>
</div>
<?php endif; ?>

<?php endif; ?>

</div>
<script>
(function () {
    var copyBtn = document.getElementById('btn-copy-tracking');
    var feedback = document.getElementById('tracking-copy-feedback');
    if (!copyBtn) return;

    var feedbackTimer = null;
    function showCopiedState() {
        copyBtn.innerHTML = '<i class="fa-solid fa-check"></i> Đã sao chép';
        if (feedback) {
            feedback.textContent = 'Đã sao chép mã vận đơn';
            feedback.hidden = false;
        }
        if (feedbackTimer) window.clearTimeout(feedbackTimer);
        feedbackTimer = window.setTimeout(function () {
            copyBtn.innerHTML = '<i class="fa-regular fa-copy"></i> Sao chép';
            if (feedback) feedback.hidden = true;
        }, 2500);
    }

    function fallbackCopy(text) {
        var ta = document.createElement('textarea');
        ta.value = text;
        ta.setAttribute('readonly', '');
        ta.style.position = 'fixed';
        ta.style.opacity = '0';
        document.body.appendChild(ta);
        ta.select();
        var ok = false;
        try {
            ok = document.execCommand('copy');
        } catch (err) {
            ok = false;
        }
        document.body.removeChild(ta);
        if (ok) showCopiedState();
    }

    copyBtn.addEventListener('click', function () {
        var code = copyBtn.getAttribute('data-copy-tracking') || '';
        if (!code) return;
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(code).then(showCopiedState).catch(function () {
                fallbackCopy(code);
            });
        } else {
            fallbackCopy(code);
        }
    });
})();
</script>
</body>
</html>
