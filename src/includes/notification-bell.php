<?php
/**
 * Chuông thông báo + Toast (được include trong navbar.php).
 */
$__nbLogged = !empty($_SESSION['user_id']);
$__nbToast = $_SESSION['cs_toast'] ?? null;
unset($_SESSION['cs_toast']);
$__nbUnread = 0;
if ($__nbLogged) {
    try {
        $__nbConn = (isset($conn) && $conn instanceof PDO)
            ? $conn
            : (class_exists('\App\Core\Database') ? \App\Core\Database::getConnection() : null);
        if ($__nbConn instanceof PDO) {
            $__nbStmt = $__nbConn->prepare("SELECT COUNT(*) FROM thong_bao WHERE ma_nguoi_dung = ? AND da_doc = 0");
            $__nbStmt->execute([(int)$_SESSION['user_id']]);
            $__nbUnread = (int)$__nbStmt->fetchColumn();
        }
    } catch (\Throwable $e) {
        $__nbUnread = 0;
    }
}
$__nbBase = $baseUrl ?? '';
?>
<?php if ($__nbLogged): ?>
<div class="nb-wrap" id="nb-wrap">
    <button type="button" class="nh-icon-btn nb-trigger" id="nb-trigger" aria-label="Thông báo" aria-haspopup="true" aria-expanded="false">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        <span class="nb-badge" id="nb-badge" <?= $__nbUnread > 0 ? '' : 'hidden' ?>><?= $__nbUnread > 99 ? '99+' : $__nbUnread ?></span>
    </button>
    <div class="nb-dropdown" id="nb-dropdown" role="menu" hidden>
        <div class="nb-head">
            <strong>Thông báo</strong>
            <button type="button" class="nb-link-btn" id="nb-mark-all">Đánh dấu đã đọc</button>
        </div>
        <div class="nb-list" id="nb-list">
            <div class="nb-empty">Đang tải...</div>
        </div>
    </div>
</div>
<?php endif; ?>

<style>
.nb-wrap { position: relative; display: inline-flex; }
.nb-trigger { position: relative; background: transparent; border: none; cursor: pointer; }
.nb-badge {
    position: absolute; top: -2px; right: -2px; min-width: 17px; height: 17px; padding: 0 4px;
    border-radius: 99px; background: #ef4444; color: #fff; font-size: 10.5px; font-weight: 700;
    display: inline-flex; align-items: center; justify-content: center; line-height: 1; border: 2px solid #fff;
}
.nb-badge[hidden] { display: none; }
.nb-dropdown {
    position: absolute; top: calc(100% + 10px); right: 0; z-index: 1200;
    width: 340px; max-width: calc(100vw - 24px);
    background: #fff; border: 1px solid #e2e8f0; border-radius: 14px;
    box-shadow: 0 18px 40px rgba(15,23,42,.16); overflow: hidden; text-align: left;
}
.nb-dropdown[hidden] { display: none; }
.nb-head { display: flex; justify-content: space-between; align-items: center; padding: 12px 14px; border-bottom: 1px solid #f1f5f9; font-size: 14px; color: #0f172a; }
.nb-link-btn { border: none; background: none; color: #2563eb; font-size: 12px; font-weight: 600; cursor: pointer; padding: 0; }
.nb-list { max-height: 360px; overflow-y: auto; }
.nb-item { display: block; padding: 11px 14px; border-bottom: 1px solid #f1f5f9; text-decoration: none; color: #1e293b; cursor: pointer; position: relative; }
.nb-item:hover { background: #f8fafc; }
.nb-item.is-unread { background: #eff6ff; }
.nb-item.is-unread::before { content: ''; position: absolute; left: 5px; top: 17px; width: 6px; height: 6px; border-radius: 50%; background: #2563eb; }
.nb-item-title { font-size: 13px; font-weight: 700; margin-bottom: 2px; }
.nb-item-content { font-size: 12.5px; color: #475569; line-height: 1.4; }
.nb-item-time { font-size: 11px; color: #94a3b8; margin-top: 4px; display: flex; justify-content: space-between; }
.nb-item-time span:last-child { color: #2563eb; font-weight: 600; }
.nb-empty { padding: 26px 14px; text-align: center; color: #64748b; font-size: 13px; }
.nb-foot { display: block; text-align: center; padding: 10px; font-size: 12.5px; font-weight: 600; color: #2563eb; text-decoration: none; background: #f8fafc; }

.cs-toast-wrap { position: fixed; top: 18px; right: 18px; z-index: 3000; display: flex; flex-direction: column; gap: 8px; max-width: 360px; width: calc(100vw - 36px); pointer-events: none; }
.cs-toast {
    pointer-events: auto; display: flex; gap: 10px; align-items: flex-start;
    padding: 12px 14px; border-radius: 12px; background: #15803D; border: 1px solid #166534;
    color: #FFFFFF; opacity: 1;
    box-shadow: 0 12px 30px rgba(15,23,42,.22); animation: csToastIn .25s ease;
}
.cs-toast-icon { width: 30px; height: 30px; border-radius: 50%; background: rgba(255,255,255,.18); color: #FFFFFF; display: grid; place-items: center; flex-shrink: 0; }
.cs-toast-title { font-size: 13.5px; font-weight: 700; color: #FFFFFF; opacity: 1; }
.cs-toast-msg { font-size: 12.5px; color: #FFFFFF; opacity: 1; margin-top: 2px; }
.cs-toast-close { border: none; background: none; color: #FFFFFF; opacity: 1; cursor: pointer; font-size: 16px; line-height: 1; padding: 0 2px; margin-left: auto; }
@keyframes csToastIn { from { opacity: 0; transform: translateY(-8px); } to { opacity: 1; transform: none; } }

html.dark-mode .nb-dropdown { background: #161b22; border-color: #303b49; }
html.dark-mode .cs-toast { background: #15803D; border-color: #166534; color: #FFFFFF; opacity: 1; }
html.dark-mode .nb-head, html.dark-mode .nb-item-title { color: #f1f5f9; }
html.dark-mode .cs-toast-title, html.dark-mode .cs-toast-msg, html.dark-mode .cs-toast-close { color: #FFFFFF; opacity: 1; }
html.dark-mode .nb-head, html.dark-mode .nb-item { border-color: #303b49; }
html.dark-mode .nb-item { color: #e2e8f0; }
html.dark-mode .nb-item:hover, html.dark-mode .nb-foot { background: #0f141b; }
html.dark-mode .nb-item.is-unread { background: #1e293b; }
html.dark-mode .nb-item-content { color: #cbd5e1; }
html.dark-mode .nb-badge { border-color: #161b22; }
</style>

<script>
window.csShowToast = window.csShowToast || function (title, message, type) {
    var wrap = document.getElementById('cs-toast-wrap');
    if (!wrap) {
        wrap = document.createElement('div');
        wrap.id = 'cs-toast-wrap';
        wrap.className = 'cs-toast-wrap';
        document.body.appendChild(wrap);
    }
    var el = document.createElement('div');
    el.className = 'cs-toast';
    el.setAttribute('role', 'status');
    el.innerHTML = '<span class="cs-toast-icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg></span>'
        + '<div style="flex:1;min-width:0;"><div class="cs-toast-title"></div><div class="cs-toast-msg"></div></div>'
        + '<button type="button" class="cs-toast-close" aria-label="Đóng">×</button>';
    el.querySelector('.cs-toast-title').textContent = title || '';
    el.querySelector('.cs-toast-msg').textContent = message || '';
    el.querySelector('.cs-toast-close').addEventListener('click', function () { el.remove(); });
    wrap.appendChild(el);
    setTimeout(function () { el.remove(); }, 4500);
};

<?php if (is_array($__nbToast)): ?>
document.addEventListener('DOMContentLoaded', function () {
    window.csShowToast(<?= json_encode((string)($__nbToast['title'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, <?= json_encode((string)($__nbToast['message'] ?? ''), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>, 'success');
});
<?php endif; ?>

<?php if ($__nbLogged): ?>
(function () {
    var api = <?= json_encode($__nbBase . 'notifications-api.php') ?>;
    var base = <?= json_encode($__nbBase) ?>;
    var csrf = <?= json_encode((string)($_SESSION['csrf_token'] ?? '')) ?>;
    var trigger = document.getElementById('nb-trigger');
    var dropdown = document.getElementById('nb-dropdown');
    var list = document.getElementById('nb-list');
    var badge = document.getElementById('nb-badge');
    var markAll = document.getElementById('nb-mark-all');
    if (!trigger || !dropdown) return;

    function setBadge(n) {
        n = Number(n) || 0;
        if (n > 0) { badge.textContent = n > 99 ? '99+' : String(n); badge.hidden = false; }
        else { badge.textContent = ''; badge.hidden = true; }
    }

    function fmtTime(s) {
        var d = new Date(String(s).replace(' ', 'T'));
        if (isNaN(d)) return s;
        var diff = (Date.now() - d.getTime()) / 1000;
        if (diff < 60) return 'Vừa xong';
        if (diff < 3600) return Math.floor(diff / 60) + ' phút trước';
        if (diff < 86400) return Math.floor(diff / 3600) + ' giờ trước';
        return d.toLocaleDateString('vi-VN') + ' ' + d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit' });
    }

    function post(action, extra) {
        var fd = new FormData();
        fd.append('action', action);
        fd.append('csrf_token', csrf);
        Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
        return fetch(api, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) { return r.json(); });
    }

    function render(items) {
        list.innerHTML = '';
        if (!items || !items.length) {
            list.innerHTML = '<div class="nb-empty">Bạn chưa có thông báo nào.</div>';
            return;
        }
        items.forEach(function (it) {
            var a = document.createElement('a');
            a.className = 'nb-item' + (Number(it.is_read) ? '' : ' is-unread');
            a.href = it.link ? base + it.link : '#';
            a.innerHTML = '<div class="nb-item-title"></div><div class="nb-item-content"></div><div class="nb-item-time"><span></span><span>Xem chi tiết</span></div>';
            a.querySelector('.nb-item-title').textContent = it.title;
            a.querySelector('.nb-item-content').textContent = it.content;
            a.querySelector('.nb-item-time span').textContent = fmtTime(it.created_at);
            a.addEventListener('click', function (ev) {
                if (Number(it.is_read)) return;
                ev.preventDefault();
                var href = a.href;
                post('mark_read', { id: it.id }).finally(function () {
                    if (it.link) { window.location.href = href; } else { load(); }
                });
            });
            list.appendChild(a);
        });
    }

    function load() {
        return fetch(api + '?action=list', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d.ok) { setBadge(d.unread); render(d.items); } })
            .catch(function () { list.innerHTML = '<div class="nb-empty">Không thể tải thông báo.</div>'; });
    }

    function close() { dropdown.hidden = true; trigger.setAttribute('aria-expanded', 'false'); }

    trigger.addEventListener('click', function (ev) {
        ev.stopPropagation();
        if (dropdown.hidden) { dropdown.hidden = false; trigger.setAttribute('aria-expanded', 'true'); load(); }
        else { close(); }
    });
    dropdown.addEventListener('click', function (ev) { ev.stopPropagation(); });
    document.addEventListener('click', close);
    document.addEventListener('keydown', function (ev) { if (ev.key === 'Escape') close(); });

    if (markAll) {
        markAll.addEventListener('click', function () {
            post('mark_all_read').then(function () { load(); });
        });
    }

    function syncUnreadCount() {
        fetch(api + '?action=count', { credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) { if (d && d.ok) setBadge(d.unread); })
            .catch(function () {});
    }

    syncUnreadCount();
    setInterval(function () {
        if (!dropdown.hidden) return;
        syncUnreadCount();
    }, 30000);
})();
<?php endif; ?>
</script>
