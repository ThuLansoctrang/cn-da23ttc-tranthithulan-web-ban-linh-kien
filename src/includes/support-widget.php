<?php
if (defined('CS_SUPPORT_WIDGET_RENDERED')) return;
define('CS_SUPPORT_WIDGET_RENDERED', true);
$swBase = defined('APP_BASE_URL') ? APP_BASE_URL : '/';
$swHour = (int)date('G');
$swOnline = ($swHour >= 8 && $swHour < 22);
?>
<style>
.cs-sw-btn {
    position: fixed; right: 24px; bottom: 92px; z-index: 1150;
    width: 60px; height: 60px; border-radius: 50%; border: none;
    background: linear-gradient(135deg, #2563eb, #1d4ed8); color: #fff;
    display: grid; place-items: center; padding: 0;
    box-shadow: 0 10px 26px rgba(37, 99, 235, .38); cursor: pointer;
    transition: transform .18s ease, box-shadow .18s ease;
}
.cs-sw-btn:hover { transform: scale(1.06); box-shadow: 0 12px 30px rgba(37, 99, 235, .48); }
.cs-sw-online-dot {
    position: absolute; top: 3px; right: 3px;
    width: 13px; height: 13px; border-radius: 50%;
    background: <?= $swOnline ? '#22c55e' : '#94a3b8' ?>; border: 2.5px solid #fff;
}
.cs-sw-badge {
    position: absolute; top: -4px; left: -4px;
    background: #ef4444; color: #fff; font-size: 11px; font-weight: 700;
    padding: 2px 6px; border-radius: 99px; display: none;
}
.cs-sw-pop {
    position: fixed; right: 24px; bottom: 162px; z-index: 1150;
    width: 320px; max-width: calc(100vw - 32px);
    background: #fff; border: 1px solid #dbe4f0; border-radius: 16px;
    box-shadow: 0 18px 42px rgba(15, 23, 42, .22);
    display: none; flex-direction: column; overflow: hidden;
}
.cs-sw-head {
    background: #1e3a8a; color: #fff; padding: 12px 14px;
    display: flex; justify-content: space-between; align-items: center;
}
.cs-sw-hbtn { background: transparent; border: none; color: #fff; cursor: pointer; font-size: 16px; padding: 2px 6px; }
.cs-sw-pop-body { padding: 16px; display: flex; flex-direction: column; gap: 12px; }
.cs-sw-go {
    display: block; text-align: center; padding: 10px 16px; border-radius: 10px;
    background: #2563eb; color: #fff; font-weight: 600; font-size: 14px; text-decoration: none;
}
.cs-sw-go:hover { background: #1d4ed8; }
html.dark-mode .cs-sw-pop { background: #161b22; border-color: #303b49; color: #f1f5f9; }
</style>

<button type="button" class="cs-sw-btn" id="cs-sw-toggle" aria-label="Hỗ trợ khách hàng">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M12 3C6.477 3 2 6.805 2 11.5c0 2.13.924 4.08 2.45 5.57-.26 1.29-.89 2.45-1.65 3.31-.21.24-.04.62.28.6 1.66-.1 3.39-.63 4.67-1.48 1.31.32 2.74.5 4.25.5 5.523 0 10-3.805 10-8.5S17.523 3 12 3Z" fill="#fff"/>
        <circle cx="8.5" cy="11.5" r="1.35" fill="#2563eb"/>
        <circle cx="12" cy="11.5" r="1.35" fill="#2563eb"/>
        <circle cx="15.5" cy="11.5" r="1.35" fill="#2563eb"/>
    </svg>
    <span class="cs-sw-online-dot"></span>
    <span class="cs-sw-badge" id="cs-sw-badge">0</span>
</button>

<div class="cs-sw-pop" id="cs-sw-box" role="dialog" aria-label="Hỗ trợ khách hàng">
    <div class="cs-sw-head">
        <div>
            <div style="font-weight:700;font-size:14.5px;">Hỗ trợ khách hàng</div>
            <div style="font-size:11.5px;opacity:.9;"><?= $swOnline ? '● Đang trực tuyến' : '● Ngoài giờ hỗ trợ' ?></div>
        </div>
        <button type="button" class="cs-sw-hbtn" id="cs-sw-close" title="Đóng">✕</button>
    </div>
    <div class="cs-sw-pop-body">
        <p style="margin:0;font-size:13.5px;line-height:1.45;color:#475569;">
            Cần tư vấn linh kiện, kiểm tra đơn hàng hoặc bảo hành? Hãy gửi yêu cầu tại Trung tâm hỗ trợ.
        </p>
        <a href="<?= e($swBase) ?>support-center.php" class="cs-sw-go">Đến trung tâm hỗ trợ →</a>
    </div>
</div>

<script>
(function () {
    const toggle = document.getElementById('cs-sw-toggle');
    const box = document.getElementById('cs-sw-box');
    const badge = document.getElementById('cs-sw-badge');
    toggle.addEventListener('click', () => {
        box.style.display = box.style.display === 'flex' ? 'none' : 'flex';
    });
    document.getElementById('cs-sw-close').addEventListener('click', () => { box.style.display = 'none'; });

    fetch(<?= json_encode($swBase . 'support-api.php?action=init') ?>)
        .then(r => r.json())
        .then(d => {
            if (d.ok && d.conversation && Number(d.conversation.unread_customer) > 0) {
                badge.textContent = d.conversation.unread_customer;
                badge.style.display = 'inline-block';
            }
        }).catch(() => {});
})();
</script>
