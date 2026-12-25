<?php
session_start();
require_once __DIR__ . '/config/database.php';
$paymentConfig = require __DIR__ . '/config/payment.php';

if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

function eQr($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function fmtQrPrice($p): string
{
    return number_format((float)$p, 0, ',', '.') . ' đ';
}

$token = trim((string)($_GET['token'] ?? ''));
$sessionData = $_SESSION['pending_qr_payment'][$token] ?? null;

if (!$sessionData || (int)$sessionData['user_id'] !== (int)$_SESSION['user_id']) {
    header('Location: checkout.php');
    exit;
}

$paymentCode = $sessionData['payment_code'];
$amount = (float)$sessionData['total_amount'];
$isConfigured = isQrPaymentConfigured($paymentConfig);
$isDemoMode = isPaymentDemoMode($paymentConfig);
$isPaid = !empty($sessionData['used']);
$createdOrderId = (int)($sessionData['order_id'] ?? 0);
$remainingSeconds = $isPaid ? 0 : max(0, (int)$sessionData['expires_at'] - time());
$isExpired = !$isPaid && $remainingSeconds <= 0;
if ($isExpired) {
    $_SESSION['pending_qr_payment'][$token]['expired'] = true;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$qrUrl = '';
if ($isConfigured && ($paymentConfig['provider'] ?? 'sepay') === 'sepay') {
    $qrUrl = 'https://qr.sepay.vn/img?acc=' . urlencode($paymentConfig['account_number'])
        . '&bank=' . urlencode($paymentConfig['bank_code'])
        . '&amount=' . (int)round($amount)
        . '&des=' . urlencode($paymentCode);
}

$bankNames = [
    'MB' => 'MB Bank (Ngân hàng Quân đội)',
    'VCB' => 'Vietcombank',
    'TCB' => 'Techcombank',
    'ACB' => 'Ngân hàng Á Châu (ACB)',
    'VPB' => 'VPBank',
    'TPB' => 'TPBank',
    'BIDV' => 'BIDV',
    'ICB' => 'VietinBank',
];
$bankCode = strtoupper(trim((string)($paymentConfig['bank_code'] ?? '')));
$bankDisplayName = $bankNames[$bankCode] ?? $bankCode;

$currentPage = basename($_SERVER['SCRIPT_NAME']);
$pageTitle = 'Thanh toán QR - Computer Store';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= eQr($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        .qr-page { max-width: 860px; margin: 36px auto 64px; padding: 0 20px; }
        .qr-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 28px; box-shadow: 0 8px 28px rgba(15, 23, 42, .06); }
        .qr-head { text-align: center; margin-bottom: 24px; }
        .qr-head h1 { margin: 0 0 6px; font-size: 24px; font-weight: 800; color: #172554; }
        .qr-head p { margin: 0; color: #64748b; font-size: 14px; }
        .qr-grid { display: grid; grid-template-columns: 290px 1fr; gap: 24px; align-items: start; }
        .qr-box { border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px; text-align: center; background: #f8fafc; }
        .qr-box img { width: 224px; height: 224px; object-fit: contain; border-radius: 10px; background: #fff; padding: 6px; border: 1px solid #e2e8f0; }
        .qr-info { display: grid; gap: 12px; }
        .qr-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 12px 14px; border: 1px solid #e2e8f0; border-radius: 10px; background: #f8fafc; }
        .qr-row span { font-size: 13px; color: #64748b; }
        .qr-row strong { font-size: 14px; color: #0f172a; }
        .qr-copy { display: inline-flex; align-items: center; gap: 5px; padding: 6px 11px; border-radius: 7px; border: 1px solid #cbd5e1; background: #fff; color: #2563eb; font-size: 12.5px; font-weight: 600; cursor: pointer; text-decoration: none; }
        .qr-copy:hover { background: #eff6ff; border-color: #2563eb; }
        .qr-status { padding: 14px 16px; border-radius: 10px; font-weight: 600; font-size: 14px; margin-top: 20px; text-align: center; }
        .qr-status--pending { background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; }
        .qr-status--paid { background: #f0fdf4; border: 1px solid #bbf7d0; color: #15803d; }
        .qr-status--warn { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; text-align: left; line-height: 1.6; }
        .qr-actions { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; margin-top: 22px; }
        html.dark-mode body { background: #0F1118; }
        html.dark-mode .qr-card { background: #171D27; border-color: #374151; }
        html.dark-mode .qr-head h1 { color: #FFFFFF; }
        html.dark-mode .qr-row strong { color: #F1F5F9; }
        html.dark-mode .qr-head p, html.dark-mode .qr-row span { color: #CBD5E1; }
        html.dark-mode .qr-box, html.dark-mode .qr-row, html.dark-mode #qr-timer-wrap { background: #1C2532 !important; border-color: #374151 !important; }
        html.dark-mode #qr-timer-wrap span { color: #CBD5E1 !important; }
        html.dark-mode #qr-timer-wrap > div:last-child { background: #374151 !important; }
        html.dark-mode #qr-countdown { color: #4ADE80 !important; }
        html.dark-mode .qr-copy { background: #1C2532; border-color: #374151; color: #60A5FA; opacity: 1; }
        html.dark-mode .qr-copy:hover { background: #2563EB; border-color: #2563EB; color: #FFFFFF; }
        html.dark-mode .qr-status--pending { background: #1C2532 !important; border-color: #374151 !important; color: #93C5FD !important; opacity: 1 !important; }
        html.dark-mode .qr-status--paid { background: #14532D !important; border-color: #166534 !important; color: #BBF7D0 !important; opacity: 1 !important; }
        html.dark-mode .qr-status--warn { background: #78350F !important; border-color: #92400E !important; color: #FDE68A !important; opacity: 1 !important; }
        html.dark-mode #btn-demo-confirm { background: #15803D !important; color: #FFFFFF !important; opacity: 1 !important; }
        html.dark-mode #btn-retry-pay, html.dark-mode #btn-view-order { background: #2563EB !important; color: #FFFFFF !important; opacity: 1 !important; }
        html.dark-mode .qr-actions .btn-back { color: #FFFFFF !important; opacity: 1 !important; }
        @media (max-width: 720px) { .qr-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . '/includes/navbar.php'; ?>

<main class="qr-page">
    <section class="qr-card">
        <div class="qr-head">
            <h1>Quét mã QR để thanh toán</h1>
            <p>Tổng số tiền cần thanh toán: <strong style="color:#2563eb;"><?= fmtQrPrice($amount) ?></strong></p>
            <?php if ($isDemoMode): ?>
                <div class="qr-status qr-status--warn" style="margin-top:12px;text-align:center;">
                    <strong>Chế độ mô phỏng (Demo):</strong> Hệ thống chưa kết nối xác minh giao dịch ngân hàng trực tiếp. Nút xác nhận bên dưới chỉ dùng để mô phỏng hoàn tất đơn hàng trên môi trường thử nghiệm.
                </div>
            <?php endif; ?>
        </div>

        <?php if (!$isConfigured && !$isDemoMode): ?>
            <div class="qr-status qr-status--warn">
                <strong>Cổng thanh toán chuyển khoản QR chưa sẵn sàng</strong><br>
                Hệ thống chưa được cấu hình tài khoản ngân hàng hoặc thông tin kết nối nhà cung cấp (SePay / payOS).
            </div>
        <?php else: ?>
            <div class="qr-grid">
                <div class="qr-box">
                    <?php if ($isConfigured && $qrUrl !== ''): ?>
                        <div><img src="<?= eQr($qrUrl) ?>" alt="Mã QR thanh toán"></div>
                        <div style="margin-top:12px;">
                            <a href="<?= eQr($qrUrl) ?>" download="vietqr.png" class="qr-copy">Tải mã QR</a>
                        </div>
                    <?php else: ?>
                        <div id="demo-qr-code" style="display:inline-flex;padding:12px;background:#fff;border:1px solid #e2e8f0;border-radius:12px;"></div>
                    <?php endif; ?>
                </div>

                <div class="qr-info">
                    <?php if ($isConfigured): ?>
                        <div class="qr-row">
                            <span>Ngân hàng</span>
                            <strong><?= eQr($bankDisplayName) ?></strong>
                        </div>
                        <div class="qr-row">
                            <span>Chủ tài khoản</span>
                            <strong><?= eQr($paymentConfig['account_name']) ?></strong>
                        </div>
                        <div class="qr-row">
                            <span>Số tài khoản</span>
                            <div style="display:flex;align-items:center;gap:8px;">
                                <strong><?= eQr($paymentConfig['account_number']) ?></strong>
                                <button type="button" class="qr-copy" data-copy="<?= eQr($paymentConfig['account_number']) ?>">Sao chép</button>
                            </div>
                        </div>
                    <?php endif; ?>
                    <div class="qr-row">
                        <span>Số tiền</span>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <strong style="color:#2563eb;"><?= fmtQrPrice($amount) ?></strong>
                            <button type="button" class="qr-copy" data-copy="<?= (int)round($amount) ?>">Sao chép</button>
                        </div>
                    </div>
                    <div class="qr-row">
                        <span>Nội dung chuyển khoản</span>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <strong style="color:#2563eb;"><?= eQr($paymentCode) ?></strong>
                            <button type="button" class="qr-copy" data-copy="<?= eQr($paymentCode) ?>">Sao chép</button>
                        </div>
                    </div>
                </div>
            </div>

            <div id="qr-timer-wrap" style="margin-top:18px;padding:14px 16px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;" <?= ($isPaid || $isExpired) ? 'hidden' : '' ?>>
                <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:8px;">
                    <span style="font-size:13.5px;font-weight:600;color:#475569;">Thời gian thanh toán còn lại</span>
                    <strong id="qr-countdown" style="font-size:18px;font-variant-numeric:tabular-nums;color:#16a34a;">
                        <?= sprintf('%02d:%02d', intdiv($remainingSeconds, 60), $remainingSeconds % 60) ?>
                    </strong>
                </div>
                <div style="height:6px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
                    <div id="qr-progress-bar" style="height:100%;width:<?= round(($remainingSeconds / 300) * 100, 2) ?>%;background:#16a34a;transition:width 1s linear, background-color .3s ease;"></div>
                </div>
            </div>

            <div id="qr-status-box" class="qr-status <?= $isPaid ? 'qr-status--paid' : ($isExpired ? 'qr-status--warn' : 'qr-status--pending') ?>">
                <?php if ($isPaid): ?>
                    Thanh toán thành công! Mã đơn hàng của bạn là #<?= $createdOrderId ?>.
                <?php elseif ($isExpired): ?>
                    Phiên thanh toán đã hết hạn. Vui lòng thực hiện thanh toán lại.
                <?php else: ?>
                    Đang chờ thanh toán...
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="qr-actions">
            <a href="checkout.php" class="btn-back">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại
            </a>
            <?php if ($isDemoMode && !$isPaid && !$isExpired): ?>
                <button type="button" id="btn-demo-confirm" class="btn-back" style="background:#16a34a;color:#fff;">
                    Xác nhận mô phỏng đã chuyển khoản (Demo)
                </button>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php if ($isDemoMode && !$isConfigured): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
(function () {
    var el = document.getElementById('demo-qr-code');
    if (el && typeof QRCode !== 'undefined') {
        new QRCode(el, {
            text: <?= json_encode('AMOUNT:' . (int)round($amount) . '|CODE:' . $paymentCode) ?>,
            width: 210,
            height: 210,
            colorDark: '#0f172a',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.M
        });
    }
})();
</script>
<?php endif; ?>

<script>
document.querySelectorAll('.qr-copy[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        navigator.clipboard.writeText(btn.getAttribute('data-copy')).then(function () {
            var old = btn.textContent;
            btn.textContent = 'Đã chép';
            setTimeout(function () { btn.textContent = old; }, 1500);
        });
    });
});

(function () {
    var box = document.getElementById('qr-status-box');
    var demoBtn = document.getElementById('btn-demo-confirm');
    var viewOrderBtn = document.getElementById('btn-view-order');
    var retryBtn = document.getElementById('btn-retry-pay');
    var timerWrap = document.getElementById('qr-timer-wrap');
    var countdownEl = document.getElementById('qr-countdown');
    var progressEl = document.getElementById('qr-progress-bar');
    var qrGridEl = document.querySelector('.qr-grid');
    var remaining = <?= (int)$remainingSeconds ?>;
    var isPaid = <?= $isPaid ? 'true' : 'false' ?>;

    if (qrGridEl && <?= $isExpired ? 'true' : 'false' ?>) {
        qrGridEl.hidden = true;
    }

    var timerId = null;
    if (!isPaid && remaining > 0 && countdownEl && progressEl) {
        timerId = window.setInterval(function () {
            remaining--;
            if (remaining <= 0) {
                window.clearInterval(timerId);
                countdownEl.textContent = '00:00';
                progressEl.style.width = '0%';
                if (qrGridEl) qrGridEl.hidden = true;
                if (demoBtn) demoBtn.disabled = true;
                if (demoBtn) demoBtn.hidden = true;
                if (retryBtn) retryBtn.hidden = false;
                if (box) {
                    box.className = 'qr-status qr-status--warn';
                    box.textContent = 'Phiên thanh toán đã hết hạn. Vui lòng thực hiện thanh toán lại.';
                }
                return;
            }
            var mins = String(Math.floor(remaining / 60)).padStart(2, '0');
            var secs = String(remaining % 60).padStart(2, '0');
            countdownEl.textContent = mins + ':' + secs;
            progressEl.style.width = ((remaining / 300) * 100).toFixed(2) + '%';
            var color = remaining < 30 ? '#dc2626' : (remaining < 120 ? '#f59e0b' : '#16a34a');
            countdownEl.style.color = color;
            progressEl.style.backgroundColor = color;
        }, 1000);
    }

    if (demoBtn) {
        demoBtn.addEventListener('click', function () {
            demoBtn.disabled = true;
            var fd = new FormData();
            fd.append('token', <?= json_encode($token) ?>);
            fd.append('csrf_token', <?= json_encode($_SESSION['csrf_token']) ?>);
            fetch('payment-demo-confirm.php', { method: 'POST', body: fd })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (d && d.ok && d.order_id) {
                        if (timerId) window.clearInterval(timerId);
                        window.location.href = 'checkout.php?success=' + encodeURIComponent(d.order_id);
                        return;
                    } else if (d && d.ok) {
                        if (timerId) window.clearInterval(timerId);
                        if (timerWrap) timerWrap.hidden = true;
                        if (box) {
                            box.className = 'qr-status qr-status--paid';
                            box.textContent = d.message || 'Thanh toán thành công!';
                        }
                        demoBtn.hidden = true;
                    } else {
                        alert((d && d.message) ? d.message : 'Không thể xác nhận thanh toán.');
                        demoBtn.disabled = false;
                    }
                })
                .catch(function () {
                    alert('Lỗi kết nối máy chủ.');
                    demoBtn.disabled = false;
                });
        });
    }
})();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
</body>
</html>
