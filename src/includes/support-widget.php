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

<a href="<?= e($swBase) ?>support-center.php" class="cs-sw-btn" id="cs-sw-toggle" aria-label="Hỗ trợ khách hàng" title="Trung tâm hỗ trợ khách hàng">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" aria-hidden="true">
        <path d="M12 3C6.477 3 2 6.805 2 11.5c0 2.13.924 4.08 2.45 5.57-.26 1.29-.89 2.45-1.65 3.31-.21.24-.04.62.28.6 1.66-.1 3.39-.63 4.67-1.48 1.31.32 2.74.5 4.25.5 5.523 0 10-3.805 10-8.5S17.523 3 12 3Z" fill="#fff"/>
        <circle cx="8.5" cy="11.5" r="1.35" fill="#2563eb"/>
        <circle cx="12" cy="11.5" r="1.35" fill="#2563eb"/>
        <circle cx="15.5" cy="11.5" r="1.35" fill="#2563eb"/>
    </svg>
    <span class="cs-sw-badge" id="cs-sw-badge">0</span>
</a>

<script>
(function () {
    const apiBase = <?= json_encode($swBase . 'support-api.php') ?>;
    const baseSupportUrl = <?= json_encode($swBase . 'support-center.php') ?>;
    const toggle = document.getElementById('cs-sw-toggle');
    const badge = document.getElementById('cs-sw-badge');

    function setUnreadDot(show) {
        const existing = document.getElementById('cs-sw-notify-dot');
        if (show) {
            if (!existing) {
                const dot = document.createElement('span');
                dot.id = 'cs-sw-notify-dot';
                dot.className = 'cs-sw-online-dot';
                dot.style.background = '#22c55e';
                toggle.appendChild(dot);
            }
        } else if (existing) {
            existing.remove();
        }
    }

    function updateUnreadBadge(count, hasUnreadStaff) {
        const n = Number(count) || 0;
        if (hasUnreadStaff && n > 0) {
            setUnreadDot(true);
            badge.textContent = String(n);
            badge.style.display = 'inline-block';
        } else {
            setUnreadDot(false);
            badge.textContent = '0';
            badge.style.display = 'none';
        }
    }

    function checkUnread() {
        fetch(`${apiBase}?action=poll`)
            .then(r => r.json())
            .then(d => {
                if (d && d.ok && d.conversation) {
                    const convId = Number(d.conversation.conversation_id) || 0;
                    if (d.logged_in && convId > 0) {
                        toggle.href = `${baseSupportUrl}?id=${convId}`;
                    } else {
                        toggle.href = baseSupportUrl;
                    }
                    const unread = Number(d.conversation.unread_customer) || 0;
                    const hasStaff = Boolean(d.has_unread_staff);
                    updateUnreadBadge(unread, hasStaff);
                } else {
                    toggle.href = baseSupportUrl;
                    updateUnreadBadge(0, false);
                }
            })
            .catch(() => {});
    }

    checkUnread();
    setInterval(checkUnread, 5000);
})();
</script>
