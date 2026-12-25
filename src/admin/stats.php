<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';
require_once dirname(__DIR__) . '/admin/includes/stats_service.php';

if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);

$role = (string)($_SESSION['role'] ?? 'manager');
$allowedGroups = cs_stats_allowed_groups($role);
$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = $role === 'manager' ? 'Báo cáo kinh doanh' : 'Thống kê & Báo cáo';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageHeading) ?> | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>
<script src="https://unpkg.com/lucide@latest"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<style>
.cs-stats-wrap { padding: 20px 24px 40px; max-width: 1400px; margin: 0 auto; }
.cs-stats-header { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px; margin-bottom:18px; }
.cs-stats-title { font-size:22px; font-weight:700; color:#0f172a; margin:0; }
.cs-stats-sub { font-size:13.5px; color:#64748b; margin-top:4px; }

.cs-group-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; }
.cs-group-btn {
    display:inline-flex; align-items:center; gap:8px;
    padding:10px 16px; border-radius:10px; border:1px solid #dbe4f0;
    background:#fff; color:#334155; font-size:14px; font-weight:600;
    cursor:pointer; transition:all .15s;
}
.cs-group-btn:hover { border-color:#2563eb; color:#2563eb; }
.cs-group-btn.is-active { background:#2563eb; border-color:#2563eb; color:#fff; box-shadow:0 4px 12px rgba(37,99,235,.22); }

.cs-controls-card {
    background:#fff; border:1px solid #e2e8f0; border-radius:14px;
    padding:16px 18px; margin-bottom:18px;
    box-shadow:0 2px 10px rgba(15,23,42,.04);
    display:flex; flex-wrap:wrap; gap:14px; align-items:flex-end;
}
.cs-ctrl-field { display:flex; flex-direction:column; gap:5px; min-width:170px; }
.cs-ctrl-field label { font-size:12px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:.03em; }
.cs-ctrl-field select, .cs-ctrl-field input {
    height:38px; padding:0 12px; border-radius:8px; border:1px solid #cbd5e1;
    background:#fff; color:#0f172a; font-size:13.5px;
}
.cs-apply-btn {
    height:38px; padding:0 16px; border-radius:8px; border:none;
    background:#2563eb; color:#fff; font-size:13.5px; font-weight:600; cursor:pointer;
}
.cs-apply-btn:hover { background:#1d4ed8; }

.cs-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(200px, 1fr)); gap:14px; margin-bottom:18px; }
.cs-kpi-card {
    background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 18px;
    box-shadow:0 2px 10px rgba(15,23,42,.04); display:flex; align-items:center; gap:14px;
}
.cs-kpi-icon { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; flex-shrink:0; }
.cs-kpi-icon.blue  { background:#eff6ff; color:#2563eb; }
.cs-kpi-icon.green { background:#dcfce7; color:#16a34a; }
.cs-kpi-icon.amber { background:#fef3c7; color:#d97706; }
.cs-kpi-icon.red   { background:#fee2e2; color:#dc2626; }
.cs-kpi-icon.slate { background:#f1f5f9; color:#475569; }
.cs-kpi-label { font-size:12.5px; color:#64748b; font-weight:600; }
.cs-kpi-val { font-size:20px; font-weight:800; color:#0f172a; margin-top:2px; }

.cs-panel-card {
    background:#fff; border:1px solid #e2e8f0; border-radius:14px;
    padding:18px 20px; margin-bottom:18px; box-shadow:0 2px 10px rgba(15,23,42,.04);
}
.cs-panel-title { font-size:15px; font-weight:700; color:#0f172a; margin:0 0 14px; }
.cs-chart-box { position:relative; height:300px; width:100%; }

.cs-table-wrap { overflow-x:auto; }
.cs-table { width:100%; border-collapse:collapse; font-size:13.5px; }
.cs-table th { text-align:left; padding:10px 12px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:700; white-space:nowrap; }
.cs-table td { padding:10px 12px; border-bottom:1px solid #f1f5f9; color:#0f172a; }
.cs-empty { text-align:center; padding:36px 16px; color:#64748b; font-size:14px; }
.cs-err { background:#fee2e2; color:#b91c1c; padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13.5px; }
.cs-pagi { display:flex; gap:6px; justify-content:flex-end; margin-top:14px; }
.cs-pagi button { padding:6px 12px; border-radius:7px; border:1px solid #cbd5e1; background:#fff; cursor:pointer; font-size:13px; }
.cs-pagi button.is-active { background:#2563eb; color:#fff; border-color:#2563eb; }

html.dark-mode .cs-stats-title, html.dark-mode .cs-kpi-val, html.dark-mode .cs-panel-title, html.dark-mode .cs-table td { color:#f1f5f9; }
html.dark-mode .cs-stats-sub, html.dark-mode .cs-ctrl-field label, html.dark-mode .cs-kpi-label, html.dark-mode .cs-table th { color:#94a3b8; }
html.dark-mode .cs-group-btn, html.dark-mode .cs-controls-card, html.dark-mode .cs-kpi-card, html.dark-mode .cs-panel-card, html.dark-mode .cs-pagi button {
    background:#161b22; border-color:#303b49; color:#e2e8f0;
}
html.dark-mode .cs-group-btn.is-active, html.dark-mode .cs-pagi button.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }
html.dark-mode .cs-ctrl-field select, html.dark-mode .cs-ctrl-field input { background:#0f141b; border-color:#303b49; color:#f1f5f9; }
html.dark-mode .cs-table th { border-bottom-color:#303b49; }
html.dark-mode .cs-table td { border-bottom-color:#1e293b; }
</style>

<main class="admin-container">
<div class="cs-stats-wrap" style="padding:0;">
    <div class="cs-stats-header">
        <div>
            <h1 class="cs-stats-title">Thống kê & Báo cáo</h1>
            <div class="cs-stats-sub">Chọn nhóm thống kê → Chọn nội dung → Chọn bộ lọc để xem báo cáo chi tiết</div>
        </div>
    </div>

    <div class="cs-group-tabs" id="cs-group-tabs">
        <?php
        $allTabs = [
            'overview' => ['Tổng quan', 'layout-dashboard'],
            'revenue'  => ['Doanh thu', 'trending-up'],
            'products' => ['Sản phẩm', 'package'],
            'users'    => ['Thành viên', 'users'],
            'orders'   => ['Đơn hàng', 'shopping-bag'],
            'payments' => ['Thanh toán', 'credit-card'],
        ];
        foreach ($allTabs as $key => [$label, $icon]):
            if (!in_array($key, $allowedGroups, true)) continue;
        ?>
            <button type="button" class="cs-group-btn <?= $key === 'overview' ? 'is-active' : '' ?>" data-group="<?= $key ?>">
                <i data-lucide="<?= $icon ?>" width="16" height="16"></i>
                <span><?= $label ?></span>
            </button>
        <?php endforeach; ?>
    </div>

    <div class="cs-controls-card">
        <div class="cs-ctrl-field" id="cs-sub-wrap">
            <label for="cs-sub">Nội dung thống kê</label>
            <select id="cs-sub"></select>
        </div>
        <div class="cs-ctrl-field">
            <label for="cs-preset">Khoảng thời gian</label>
            <select id="cs-preset">
                <option value="today">Hôm nay</option>
                <option value="7days">7 ngày qua</option>
                <option value="this_month" selected>Tháng này</option>
                <option value="last_month">Tháng trước</option>
                <option value="this_year">Năm nay</option>
                <option value="custom">Tùy chỉnh</option>
            </select>
        </div>
        <div class="cs-ctrl-field" id="cs-from-wrap" style="display:none;">
            <label for="cs-from">Từ ngày</label>
            <input type="date" id="cs-from" value="<?= date('Y-m-01') ?>">
        </div>
        <div class="cs-ctrl-field" id="cs-to-wrap" style="display:none;">
            <label for="cs-to">Đến ngày</label>
            <input type="date" id="cs-to" value="<?= date('Y-m-d') ?>">
        </div>
        <div class="cs-ctrl-field" id="cs-cat-wrap" style="display:none;">
            <label for="cs-cat">Danh mục</label>
            <select id="cs-cat">
                <option value="0">Tất cả danh mục</option>
                <?php foreach ($categories as $c): ?>
                    <option value="<?= (int)$c['category_id'] ?>"><?= e($c['category_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="button" class="cs-apply-btn" id="cs-apply">Áp dụng</button>
    </div>

    <div id="cs-error" class="cs-err" style="display:none;"></div>
    <div id="cs-kpis" class="cs-kpi-grid"></div>
    <div id="cs-chart-card" class="cs-panel-card" style="display:none;">
        <h3 class="cs-panel-title" id="cs-chart-title"></h3>
        <div class="cs-chart-box"><canvas id="cs-chart-canvas"></canvas></div>
    </div>
    <div id="cs-table-card" class="cs-panel-card" style="display:none;">
        <h3 class="cs-panel-title" id="cs-table-title">Dữ liệu chi tiết</h3>
        <div class="cs-table-wrap" id="cs-table-wrap"></div>
        <div class="cs-pagi" id="cs-pagi"></div>
    </div>
</div>
</main>

<script>
(function () {
    const SUB_OPTIONS = {
        overview: [
            ['latest_orders', 'Đơn hàng mới nhất'],
            ['low_stock', 'Sản phẩm sắp hết hàng'],
            ['best_selling', 'Sản phẩm bán chạy']
        ],
        revenue: [
            ['daily', 'Doanh thu theo ngày'],
            ['monthly', 'Doanh thu theo tháng'],
            ['yearly', 'Doanh thu theo năm'],
            ['by_category', 'Doanh thu theo danh mục'],
            ['by_product', 'Doanh thu theo sản phẩm']
        ],
        products: [
            ['best_selling', 'Sản phẩm bán chạy'],
            ['slow_selling', 'Sản phẩm bán chậm (≤ 2)'],
            ['unsold', 'Sản phẩm chưa bán được'],
            ['low_stock', 'Sản phẩm sắp hết hàng (≤ 5)'],
            ['out_of_stock', 'Sản phẩm hết hàng']
        ],
        users: [
            ['most_orders', 'Thành viên mua nhiều nhất'],
            ['top_spenders', 'Thành viên chi tiêu nhiều nhất'],
            ['most_cancelled', 'Thành viên hủy đơn nhiều nhất']
        ],
        orders: [
            ['all', 'Tất cả đơn hàng'],
            ['pending', 'Đơn chờ xác nhận'],
            ['completed', 'Đơn hoàn thành'],
            ['cancelled', 'Đơn đã hủy']
        ],
        payments: [
            ['by_method', 'Theo phương thức thanh toán']
        ]
    };

    let currentGroup = 'overview';
    let currentPage = 1;
    let chartInst = null;

    const subSel = document.getElementById('cs-sub');
    const presetSel = document.getElementById('cs-preset');
    const fromWrap = document.getElementById('cs-from-wrap');
    const toWrap = document.getElementById('cs-to-wrap');
    const catWrap = document.getElementById('cs-cat-wrap');
    const errBox = document.getElementById('cs-error');

    function populateSubs() {
        const list = SUB_OPTIONS[currentGroup] || [];
        subSel.innerHTML = list.map(([v, t]) => `<option value="${v}">${t}</option>`).join('');
        catWrap.style.display = currentGroup === 'products' ? 'flex' : 'none';
    }

    presetSel.addEventListener('change', () => {
        const isCustom = presetSel.value === 'custom';
        fromWrap.style.display = isCustom ? 'flex' : 'none';
        toWrap.style.display = isCustom ? 'flex' : 'none';
        if (!isCustom) { currentPage = 1; loadStats(); }
    });

    document.getElementById('cs-group-tabs').addEventListener('click', e => {
        const btn = e.target.closest('.cs-group-btn');
        if (!btn) return;
        document.querySelectorAll('.cs-group-btn').forEach(b => b.classList.remove('is-active'));
        btn.classList.add('is-active');
        currentGroup = btn.dataset.group;
        currentPage = 1;
        populateSubs();
        loadStats();
    });

    subSel.addEventListener('change', () => { currentPage = 1; loadStats(); });
    document.getElementById('cs-cat').addEventListener('change', () => { currentPage = 1; loadStats(); });
    document.getElementById('cs-apply').addEventListener('click', () => { currentPage = 1; loadStats(); });

    function esc(s) {
        return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    async function loadStats() {
        errBox.style.display = 'none';
        const params = new URLSearchParams({
            group: currentGroup,
            sub: subSel.value,
            preset: presetSel.value,
            from: document.getElementById('cs-from').value,
            to: document.getElementById('cs-to').value,
            category_id: document.getElementById('cs-cat').value,
            page: currentPage
        });
        try {
            const res = await fetch('stats-api.php?' + params.toString());
            const json = await res.json();
            if (!json.ok) {
                errBox.textContent = json.error || 'Lỗi tải dữ liệu.';
                errBox.style.display = 'block';
                return;
            }
            renderData(json.data);
        } catch (err) {
            errBox.textContent = 'Không thể kết nối máy chủ.';
            errBox.style.display = 'block';
        }
    }

    function renderData(d) {
        const kpisEl = document.getElementById('cs-kpis');
        kpisEl.innerHTML = (d.kpis || []).map(k => `
            <div class="cs-kpi-card">
                <div class="cs-kpi-icon ${esc(k.tone || 'blue')}"><i data-lucide="${esc(k.icon || 'activity')}" width="20" height="20"></i></div>
                <div>
                    <div class="cs-kpi-label">${esc(k.label)}</div>
                    <div class="cs-kpi-val">${esc(k.value)}</div>
                </div>
            </div>
        `).join('');

        const chartCard = document.getElementById('cs-chart-card');
        if (d.chart && d.chart.labels && d.chart.labels.length) {
            chartCard.style.display = 'block';
            document.getElementById('cs-chart-title').textContent = d.chart.title || '';
            if (chartInst) chartInst.destroy();
            const isDark = document.documentElement.classList.contains('dark-mode');
            chartInst = new Chart(document.getElementById('cs-chart-canvas'), {
                type: d.chart.type || 'bar',
                data: {
                    labels: d.chart.labels,
                    datasets: d.chart.datasets.map(ds => ({
                        label: ds.label,
                        data: ds.data,
                        backgroundColor: 'rgba(37, 99, 235, 0.85)',
                        borderRadius: 6
                    }))
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: isDark ? '#e2e8f0' : '#334155', font: { weight: '600' } } },
                        tooltip: {
                            backgroundColor: isDark ? '#1e293b' : '#ffffff',
                            titleColor: isDark ? '#f8fafc' : '#0f172a',
                            bodyColor: isDark ? '#e2e8f0' : '#334155',
                            borderColor: isDark ? '#475569' : '#cbd5e1',
                            borderWidth: 1,
                            padding: 10,
                            callbacks: {
                                label: ctx => ctx.dataset.label + ': ' + Number(ctx.raw).toLocaleString('vi-VN') + ' đ'
                            }
                        }
                    },
                    scales: {
                        x: { ticks: { color: isDark ? '#94a3b8' : '#475569' }, grid: { color: isDark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.06)' } },
                        y: { ticks: { color: isDark ? '#94a3b8' : '#475569' }, grid: { color: isDark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.06)' } }
                    }
                }
            });
        } else {
            chartCard.style.display = 'none';
        }

        const tableCard = document.getElementById('cs-table-card');
        const tableWrap = document.getElementById('cs-table-wrap');
        const pagiEl = document.getElementById('cs-pagi');
        if (d.table) {
            tableCard.style.display = 'block';
            if (!d.table.rows || !d.table.rows.length) {
                tableWrap.innerHTML = '<div class="cs-empty">Không có dữ liệu phù hợp trong khoảng thời gian đã chọn.</div>';
            } else {
                const ths = d.table.headers.map(h => `<th>${esc(h)}</th>`).join('');
                const trs = d.table.rows.map(r => `<tr>${r.map(c => `<td>${esc(c)}</td>`).join('')}</tr>`).join('');
                tableWrap.innerHTML = `<table class="cs-table"><thead><tr>${ths}</tr></thead><tbody>${trs}</tbody></table>`;
            }
            if (d.pagination && d.pagination.total_pages > 1) {
                let btns = '';
                for (let p = 1; p <= d.pagination.total_pages; p++) {
                    btns += `<button type="button" class="${p === d.pagination.page ? 'is-active' : ''}" data-p="${p}">${p}</button>`;
                }
                pagiEl.innerHTML = btns;
                pagiEl.querySelectorAll('button').forEach(b => b.addEventListener('click', () => {
                    currentPage = Number(b.dataset.p);
                    loadStats();
                }));
            } else {
                pagiEl.innerHTML = '';
            }
        } else {
            tableCard.style.display = 'none';
        }

        if (window.lucide) lucide.createIcons();
    }

    populateSubs();
    loadStats();
})();
</script>
</body>
</html>
