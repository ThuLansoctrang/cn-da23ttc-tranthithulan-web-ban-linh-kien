<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';

if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);

$pageHeading = 'Hỗ trợ khách hàng';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hỗ trợ khách hàng | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <style>
        .sp-wrap { display:grid; grid-template-columns:340px 1fr; gap:16px; height:calc(100vh - 130px); min-height:520px; }
        .sp-col { background:#fff; border:1px solid #e2e8f0; border-radius:14px; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 2px 10px rgba(15,23,42,.04); }
        .sp-list-head { padding:12px; border-bottom:1px solid #e2e8f0; display:flex; flex-direction:column; gap:8px; }
        .sp-list-head input, .sp-list-head select { width:100%; height:36px; padding:0 10px; border:1px solid #cbd5e1; border-radius:8px; font-size:13px; box-sizing:border-box; }
        .sp-list { flex:1; overflow-y:auto; }
        .sp-item { padding:12px 14px; border-bottom:1px solid #f1f5f9; cursor:pointer; transition:background .15s; }
        .sp-item:hover, .sp-item.is-active { background:#eff6ff; }
        .sp-item-top { display:flex; justify-content:space-between; align-items:center; gap:8px; }
        .sp-name { font-weight:700; font-size:13.5px; color:#0f172a; }
        .sp-unread { background:#ef4444; color:#fff; font-size:11px; font-weight:700; padding:1px 6px; border-radius:99px; }
        .sp-last { font-size:12.5px; color:#64748b; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; margin-top:3px; }
        .sp-meta { display:flex; justify-content:space-between; align-items:center; margin-top:6px; font-size:11px; color:#94a3b8; }
        .sp-badge { padding:2px 8px; border-radius:99px; font-size:11px; font-weight:600; }
        .sp-badge.new { background:#fee2e2; color:#dc2626; }
        .sp-badge.in_progress { background:#dbeafe; color:#1d4ed8; }
        .sp-badge.waiting_customer { background:#fef3c7; color:#d97706; }
        .sp-badge.resolved { background:#dcfce7; color:#15803d; }

        .sp-chat-head { padding:14px 18px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; }
        .sp-msgs { flex:1; overflow-y:auto; padding:16px; background:#f8fafc; display:flex; flex-direction:column; gap:10px; }
        .sp-msg { max-width:75%; padding:10px 14px; border-radius:12px; font-size:13.5px; line-height:1.45; }
        .sp-msg.customer { align-self:flex-start; background:#fff; border:1px solid #e2e8f0; color:#0f172a; }
        .sp-msg.staff { align-self:flex-end; background:#2563eb; color:#fff; }
        .sp-msg-time { font-size:11px; opacity:.75; margin-top:4px; }
        .sp-reply { padding:12px; border-top:1px solid #e2e8f0; display:flex; gap:10px; }
        .sp-reply input { flex:1; height:40px; padding:0 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13.5px; }
        .sp-reply button { height:40px; padding:0 18px; border:none; border-radius:8px; background:#2563eb; color:#fff; font-weight:600; cursor:pointer; }

        @media (max-width: 900px) { .sp-wrap { grid-template-columns:1fr; height:auto; } .sp-col { min-height:380px; } }
        html.dark-mode .sp-col, html.dark-mode .sp-msg.customer { background:#161b22; border-color:#303b49; color:#f1f5f9; }
        html.dark-mode .sp-msgs { background:#0f141b; }
        html.dark-mode .sp-name { color:#f1f5f9; }
        html.dark-mode .sp-item:hover, html.dark-mode .sp-item.is-active { background:#1e293b; }
        html.dark-mode .sp-list-head input, html.dark-mode .sp-list-head select, html.dark-mode .sp-reply input { background:#0f141b; border-color:#303b49; color:#f1f5f9; }
    </style>
</head>
<body class="admin-body">
<?php include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>
<main class="admin-container">
    <div class="sp-wrap">
        <div class="sp-col">
            <div class="sp-list-head">
                <input type="search" id="sp-search" placeholder="Tìm tên khách hoặc #mã...">
            </div>
            <div class="sp-list" id="sp-list"></div>
        </div>

        <div class="sp-col">
            <div id="sp-empty" style="margin:auto;color:#64748b;font-size:14px;">Chọn một cuộc hội thoại bên trái để xem và trả lời.</div>
            <div id="sp-chat-area" style="display:none;flex-direction:column;height:100%;">
                <div class="sp-chat-head">
                    <div>
                        <div id="sp-cust-name" style="font-weight:700;font-size:15px;"></div>
                        <div id="sp-cust-meta" style="font-size:12.5px;color:#64748b;"></div>
                    </div>
                    <select id="sp-status-select" aria-label="Trạng thái hội thoại" style="height:34px;padding:0 10px;border:1px solid #cbd5e1;border-radius:8px;font-size:13px;font-weight:600;background:#fff;color:#0f172a;">
                        <option value="new">Mới gửi</option>
                        <option value="in_progress">Đang xử lý</option>
                        <option value="waiting_customer">Đã phản hồi</option>
                        <option value="resolved">Đã đóng</option>
                    </select>
                </div>
                <div id="sp-conv-tabs" style="display:none;flex-wrap:wrap;gap:6px;padding:8px 14px;border-bottom:1px solid #e2e8f0;background:#f8fafc;"></div>
                <div class="sp-msgs" id="sp-msgs"></div>
                <form class="sp-reply" id="sp-reply-form">
                    <input type="text" id="sp-reply-input" placeholder="Nhập nội dung trả lời khách hàng..." autocomplete="off">
                    <button type="submit">Gửi</button>
                </form>
            </div>
        </div>
    </div>
</main>

<script>
(function () {
    const api = '../support-api.php';
    const csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;
    const STATUS_LABELS = {
        new: 'Chưa xử lý',
        in_progress: 'Đang xử lý',
        waiting_customer: 'Đang xử lý',
        resolved: 'Đã xử lý'
    };
    let activeId = null;
    let activeCustomerKey = null;
    let customersCache = [];
    let lastMsgSignature = '';

    function esc(s) { return String(s || '').replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

    function renderConvTabs() {
        const tabs = document.getElementById('sp-conv-tabs');
        const cust = customersCache.find(c => c.customer_key === activeCustomerKey);
        if (!cust || !cust.requests || cust.requests.length <= 1) {
            tabs.style.display = 'none';
            tabs.innerHTML = '';
            return;
        }
        tabs.style.display = 'flex';
        tabs.innerHTML = cust.requests.map(r => `
            <button type="button" data-cid="${r.conversation_id}" style="border:1px solid ${Number(r.conversation_id) === activeId ? '#2563eb' : '#cbd5e1'};background:${Number(r.conversation_id) === activeId ? '#eff6ff' : '#fff'};color:${Number(r.conversation_id) === activeId ? '#1d4ed8' : '#334155'};border-radius:99px;padding:4px 10px;font-size:12px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:5px;">
                #${r.conversation_id} · ${esc(r.topic)}
                ${Number(r.unread_staff) > 0 ? `<span class="sp-unread">${r.unread_staff}</span>` : ''}
            </button>
        `).join('');
        tabs.querySelectorAll('button').forEach(btn => {
            btn.addEventListener('click', () => openConv(Number(btn.dataset.cid), activeCustomerKey));
        });
    }

    async function loadList() {
        const q = document.getElementById('sp-search').value.trim();
        const res = await fetch(`${api}?action=staff_list&q=${encodeURIComponent(q)}`);
        const d = await res.json();
        if (!d.ok) return;
        customersCache = d.conversations || [];
        const el = document.getElementById('sp-list');
        if (!customersCache.length) {
            el.innerHTML = '<div style="padding:20px;text-align:center;color:#64748b;font-size:13px;">Không có yêu cầu nào.</div>';
            return;
        }
        el.innerHTML = customersCache.map(c => `
            <div class="sp-item ${c.customer_key === activeCustomerKey ? 'is-active' : ''}" data-id="${c.conversation_id}" data-key="${esc(c.customer_key)}">
                <div class="sp-item-top">
                    <span class="sp-name">${esc(c.customer_name)}</span>
                    ${Number(c.unread_staff) > 0 ? `<span class="sp-unread">${c.unread_staff}</span>` : ''}
                </div>
                <div class="sp-last">${esc(c.last_message || c.topic)}</div>
                <div class="sp-meta">
                    <span>${esc((c.last_message_at || '').slice(11, 16))}</span>
                    <span class="sp-badge in_progress">${Number(c.total_requests || 1)} yêu cầu</span>
                </div>
            </div>
        `).join('');
        el.querySelectorAll('.sp-item').forEach(it => it.addEventListener('click', () => openConv(Number(it.dataset.id), it.dataset.key)));
        renderConvTabs();
    }

    async function openConv(id, customerKey) {
        activeId = id;
        if (customerKey) activeCustomerKey = customerKey;
        const res = await fetch(`${api}?action=staff_detail&conversation_id=${id}`);
        const d = await res.json();
        if (!d.ok) return;
        document.getElementById('sp-empty').style.display = 'none';
        document.getElementById('sp-chat-area').style.display = 'flex';
        const c = d.conversation;
        document.getElementById('sp-cust-name').textContent = `${c.customer_name} (#${c.conversation_id})`;
        let meta = `${c.customer_contact} · Chủ đề: ${c.topic}`;
        if (c.order_id) meta += ` · Đơn #${c.order_id} (${c.order_status || ''})`;
        if (c.assigned_name) meta += ` · Phụ trách: ${c.assigned_name}`;
        document.getElementById('sp-cust-meta').textContent = meta;

        const statusSel = document.getElementById('sp-status-select');
        if (statusSel && c.status) statusSel.value = c.status;

        const mBox = document.getElementById('sp-msgs');
        const sig = id + ':' + (d.messages || []).length + ':' + ((d.messages && d.messages.length) ? d.messages[d.messages.length - 1].message_id : 0);
        if (sig !== lastMsgSignature) {
            const wasNearBottom = (mBox.scrollHeight - mBox.scrollTop - mBox.clientHeight) < 80 || lastMsgSignature === '';
            lastMsgSignature = sig;
            mBox.innerHTML = d.messages.map(m => `
                <div class="sp-msg ${m.sender_type}">
                    <div style="font-size:11px;font-weight:700;margin-bottom:2px;opacity:.85;">${esc(m.sender_name)}</div>
                    <div>${esc(m.message_text)}</div>
                    <div class="sp-msg-time">${esc(m.created_at)}</div>
                </div>
            `).join('');
            if (wasNearBottom) {
                mBox.scrollTop = mBox.scrollHeight;
            }
        }
        loadList();
    }

    const statusSelectEl = document.getElementById('sp-status-select');
    if (statusSelectEl) {
        statusSelectEl.addEventListener('change', async () => {
            if (!activeId) return;
            const fd = new FormData();
            fd.append('action', 'staff_status');
            fd.append('conversation_id', activeId);
            fd.append('status', statusSelectEl.value);
            fd.append('csrf_token', csrfToken);
            await fetch(api, { method: 'POST', body: fd });
            loadList();
        });
    }

    document.getElementById('sp-reply-form').addEventListener('submit', async (e) => {
        e.preventDefault();
        const inp = document.getElementById('sp-reply-input');
        const txt = inp.value.trim();
        if (!txt || !activeId) return;
        inp.value = '';
        const fd = new FormData();
        fd.append('action', 'staff_reply');
        fd.append('conversation_id', activeId);
        fd.append('message', txt);
        fd.append('csrf_token', csrfToken);
        await fetch(api, { method: 'POST', body: fd });
        lastMsgSignature = '';
        openConv(activeId);
    });

    document.getElementById('sp-search').addEventListener('input', loadList);

    loadList();
    setInterval(() => {
        loadList();
        if (activeId) openConv(activeId);
    }, 4500);
})();
</script>
</body>
</html>
