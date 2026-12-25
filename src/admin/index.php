<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';

if (!function_exists('e')) {  }
function fmtPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; }
function fmtCompactMoney($p) {
    $v = (float)$p;
    if ($v >= 1000000000) {
        return rtrim(rtrim(number_format($v / 1000000000, 2, ',', '.'), '0'), ',') . ' tỷ đ';
    }
    if ($v >= 1000000) {
        return rtrim(rtrim(number_format($v / 1000000, 2, ',', '.'), '0'), ',') . ' triệu đ';
    }
    return fmtPrice($v);
}

require_roles($conn, ['admin']);

$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);

/* Khu vực A – Tổng quan cửa hàng */
$overview = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active') AS total_products,
        (SELECT COUNT(*) FROM don_hang) AS total_orders,
        (SELECT COUNT(*) FROM nguoi_dung WHERE vai_tro = 'customer') AS total_customers,
        (SELECT COALESCE(SUM(tong_tien), 0) FROM don_hang WHERE trang_thai = 'completed') AS total_revenue,
        (SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active' AND so_luong > 0 AND so_luong <= 5) AS low_stock_count
")->fetch(PDO::FETCH_ASSOC);

/* Khu vực C – Đơn hàng cần xử lý */
$actionOrders = $conn->query("
    SELECT o.ma_don_hang AS order_id, o.ten_nguoi_nhan AS shipping_name, o.tong_tien AS total_amount, o.trang_thai AS status, o.ngay_dat_hang AS order_date
    FROM don_hang o
    WHERE o.trang_thai IN ('pending', 'confirmed', 'processing', 'shipping')
    ORDER BY o.ngay_dat_hang DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

/* Khu vực D – Hoạt động gần đây */
$recentOrders = $conn->query("
    SELECT ma_don_hang AS order_id, ten_nguoi_nhan AS shipping_name, tong_tien AS total_amount, trang_thai AS status, ngay_dat_hang AS order_date
    FROM don_hang ORDER BY ma_don_hang DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$lowStockProducts = $conn->query("
    SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.so_luong AS quantity, COALESCE(c.ten_danh_muc, 'Khác') AS category_name
    FROM san_pham p
    LEFT JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
    WHERE p.trang_thai = 'active' AND p.so_luong <= 5
    ORDER BY p.so_luong ASC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$recentPayments = $conn->query("
    SELECT p.ma_thanh_toan AS payment_id, p.ma_don_hang AS order_id, p.phuong_thuc_thanh_toan AS payment_method, p.so_tien AS amount, p.trang_thai_thanh_toan AS payment_status, p.ngay_tao AS created_at
    FROM thanh_toan p
    ORDER BY p.ma_thanh_toan DESC LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = 'Dashboard';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        .db-sec { margin-bottom: 22px; }
        .db-sec-title { font-size: 16px; font-weight: 700; color: #0f172a; margin: 0 0 12px; }
        .db-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(195px,1fr)); gap:14px; }
        .db-kpi-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 18px; box-shadow:0 2px 10px rgba(15,23,42,.04); display:flex; align-items:center; gap:14px; min-width:0; }
        .db-kpi-card > div:last-child { min-width:0; flex:1; }
        .db-kpi-icon { width:44px; height:44px; border-radius:11px; display:grid; place-items:center; flex-shrink:0; }
        .db-kpi-icon.blue  { background:#eff6ff; color:#2563eb; }
        .db-kpi-icon.green { background:#dcfce7; color:#16a34a; }
        .db-kpi-icon.amber { background:#fef3c7; color:#d97706; }
        .db-kpi-icon.red   { background:#fee2e2; color:#dc2626; }
        .db-kpi-icon.slate { background:#f1f5f9; color:#475569; }
        .db-kpi-lbl { font-size:12.5px; color:#64748b; font-weight:600; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
        .db-kpi-val { font-size:clamp(16px, 1.5vw, 20px); font-weight:800; color:#0f172a; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }

        .db-panel { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:18px 20px; box-shadow:0 2px 10px rgba(15,23,42,.04); margin-bottom:16px; }
        .db-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; }
        .db-tab-btn { display:inline-flex; align-items:center; gap:8px; padding:9px 15px; border-radius:10px; border:1px solid #dbe4f0; background:#fff; color:#334155; font-size:13.5px; font-weight:600; cursor:pointer; }
        .db-tab-btn.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }
        .db-filters { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; margin-bottom:16px; }
        .db-field { display:flex; flex-direction:column; gap:4px; min-width:160px; }
        .db-field label { font-size:11.5px; font-weight:600; color:#64748b; text-transform:uppercase; }
        .db-field select, .db-field input { height:36px; padding:0 10px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; font-size:13px; }
        .db-btn { height:36px; padding:0 14px; border-radius:8px; border:none; background:#2563eb; color:#fff; font-size:13px; font-weight:600; cursor:pointer; text-decoration:none; display:inline-flex; align-items:center; gap:6px; }
        .db-btn-outline { background:#fff; color:#0f172a; border:1px solid #cbd5e1; }
        .db-table { width:100%; border-collapse:collapse; font-size:13.5px; }
        .db-table th { text-align:left; padding:9px 10px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:700; white-space:nowrap; }
        .db-table td { padding:9px 10px; border-bottom:1px solid #f1f5f9; color:#0f172a; }
        .db-grid-3 { display:grid; grid-template-columns:repeat(auto-fit, minmax(320px,1fr)); gap:16px; }
        .db-chart-box { position:relative; height:280px; width:100%; margin-bottom:16px; }
        .db-pagi { display:flex; gap:6px; justify-content:flex-end; margin-top:12px; }
        .db-pagi button { padding:5px 10px; border-radius:6px; border:1px solid #cbd5e1; background:#fff; cursor:pointer; font-size:12.5px; }
        .db-pagi button.is-active { background:#2563eb; color:#fff; border-color:#2563eb; }

        html.dark-mode .db-sec-title, html.dark-mode .db-kpi-val, html.dark-mode .db-table td { color:#f1f5f9; }
        html.dark-mode .db-kpi-card, html.dark-mode .db-panel, html.dark-mode .db-tab-btn, html.dark-mode .db-btn-outline, html.dark-mode .db-pagi button { background:#161b22; border-color:#303b49; color:#e2e8f0; }
        html.dark-mode .db-tab-btn.is-active, html.dark-mode .db-pagi button.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }
        html.dark-mode .db-field select, html.dark-mode .db-field input { background:#0f141b; border-color:#303b49; color:#f1f5f9; }
        html.dark-mode .db-table th { border-bottom-color:#303b49; color:#94a3b8; }
        html.dark-mode .db-table td { border-bottom-color:#1e293b; }
    </style>
</head>
<body class="admin-body">
<?php include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>
<main class="admin-container">

    <!-- KHU VỰC A – TỔNG QUAN CỬA HÀNG -->
    <section class="db-sec">
        <h2 class="db-sec-title">Tổng quan cửa hàng</h2>
        <div class="db-kpi-grid">
            <div class="db-kpi-card" title="<?= number_format((int)$overview['total_products'], 0, ',', '.') ?> sản phẩm">
                <div class="db-kpi-icon blue"><i data-lucide="package" width="20" height="20"></i></div>
                <div><div class="db-kpi-lbl">Tổng sản phẩm</div><div class="db-kpi-val"><?= number_format((int)$overview['total_products'], 0, ',', '.') ?></div></div>
            </div>
            <div class="db-kpi-card" title="<?= number_format((int)$overview['total_orders'], 0, ',', '.') ?> đơn hàng">
                <div class="db-kpi-icon slate"><i data-lucide="shopping-bag" width="20" height="20"></i></div>
                <div><div class="db-kpi-lbl">Tổng đơn hàng</div><div class="db-kpi-val"><?= number_format((int)$overview['total_orders'], 0, ',', '.') ?></div></div>
            </div>
            <div class="db-kpi-card" title="<?= number_format((int)$overview['total_customers'], 0, ',', '.') ?> khách hàng">
                <div class="db-kpi-icon blue"><i data-lucide="users" width="20" height="20"></i></div>
                <div><div class="db-kpi-lbl">Tổng khách hàng</div><div class="db-kpi-val"><?= number_format((int)$overview['total_customers'], 0, ',', '.') ?></div></div>
            </div>
            <div class="db-kpi-card" title="<?= e(fmtPrice($overview['total_revenue'])) ?>">
                <div class="db-kpi-icon green"><i data-lucide="wallet" width="20" height="20"></i></div>
                <div><div class="db-kpi-lbl">Doanh thu hoàn thành</div><div class="db-kpi-val"><?= e(fmtCompactMoney($overview['total_revenue'])) ?></div></div>
            </div>
            <div class="db-kpi-card" title="<?= number_format((int)$overview['low_stock_count'], 0, ',', '.') ?> sản phẩm sắp hết hàng">
                <div class="db-kpi-icon amber"><i data-lucide="alert-triangle" width="20" height="20"></i></div>
                <div><div class="db-kpi-lbl">SP sắp hết hàng</div><div class="db-kpi-val"><?= number_format((int)$overview['low_stock_count'], 0, ',', '.') ?></div></div>
            </div>
        </div>
    </section>

    <!-- KHU VỰC B – THỐNG KÊ KINH DOANH -->
    <section class="db-sec">
        <h2 class="db-sec-title">Thống kê kinh doanh</h2>
        <div class="db-panel">
            <div class="db-tabs" id="db-tabs">
                <button type="button" class="db-tab-btn is-active" data-group="revenue"><i data-lucide="trending-up" width="15" height="15"></i> Doanh thu</button>
                <button type="button" class="db-tab-btn" data-group="products"><i data-lucide="package" width="15" height="15"></i> Sản phẩm</button>
                <button type="button" class="db-tab-btn" data-group="users"><i data-lucide="users" width="15" height="15"></i> Thành viên</button>
                <button type="button" class="db-tab-btn" data-group="orders"><i data-lucide="shopping-bag" width="15" height="15"></i> Đơn hàng</button>
                <button type="button" class="db-tab-btn" data-group="payments"><i data-lucide="credit-card" width="15" height="15"></i> Thanh toán</button>
            </div>

            <div class="db-filters">
                <div class="db-field">
                    <label for="db-sub">Nội dung</label>
                    <select id="db-sub"></select>
                </div>
                <div class="db-field">
                    <label for="db-preset">Thời gian</label>
                    <select id="db-preset">
                        <option value="today">Hôm nay</option>
                        <option value="7days">7 ngày qua</option>
                        <option value="this_month" selected>Tháng này</option>
                        <option value="last_month">Tháng trước</option>
                        <option value="this_year">Năm nay</option>
                        <option value="custom">Tùy chỉnh</option>
                    </select>
                </div>
                <div class="db-field" id="db-from-w" style="display:none;"><label>Từ ngày</label><input type="date" id="db-from" value="<?= date('Y-m-01') ?>"></div>
                <div class="db-field" id="db-to-w" style="display:none;"><label>Đến ngày</label><input type="date" id="db-to" value="<?= date('Y-m-d') ?>"></div>
                <div class="db-field" id="db-cat-w" style="display:none;">
                    <label>Danh mục</label>
                    <select id="db-cat">
                        <option value="0">Tất cả</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int)$c['category_id'] ?>"><?= e($c['category_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="button" class="db-btn" id="db-apply">Áp dụng</button>
            </div>

            <div id="db-sub-kpis" class="db-kpi-grid" style="margin-bottom:14px;"></div>
            <div id="db-chart-box" class="db-chart-box" style="display:none;"><canvas id="db-chart"></canvas></div>
            <div id="db-table-wrap" style="overflow-x:auto;"></div>
            <div id="db-pagi" class="db-pagi"></div>
        </div>
    </section>

    <!-- KHU VỰC C – ĐƠN HÀNG CẦN XỬ LÝ -->
    <section class="db-sec">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <h2 class="db-sec-title" style="margin:0;">Đơn hàng cần xử lý</h2>
            <a href="<?= app_url('admin/orders.php') ?>" class="db-btn db-btn-outline">Quản lý đơn hàng →</a>
        </div>
        <div class="db-panel">
            <?php if (empty($actionOrders)): ?>
                <p style="color:#64748b;margin:0;">Không có đơn hàng nào đang chờ xử lý.</p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="db-table">
                        <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                        <tbody>
                            <?php foreach ($actionOrders as $o): ?>
                                <tr>
                                    <td>#<?= (int)$o['order_id'] ?></td>
                                    <td><?= e($o['shipping_name']) ?></td>
                                    <td><?= e(date('d/m/Y H:i', strtotime($o['order_date']))) ?></td>
                                    <td><?= fmtPrice($o['total_amount']) ?></td>
                                    <td><?= e($o['status']) ?></td>
                                    <td><a class="db-btn db-btn-outline" style="height:28px;padding:0 10px;font-size:12px;" href="<?= app_url('admin/orders.php?view=' . (int)$o['order_id']) ?>">Chi tiết</a></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </section>

</main>

<script>
(function () {
    const SUBS = {
        revenue: [['daily','Theo ngày'],['monthly','Theo tháng'],['yearly','Theo năm'],['by_category','Theo danh mục'],['by_product','Theo sản phẩm']],
        products: [['best_selling','Bán chạy'],['slow_selling','Bán chậm'],['unsold','Chưa bán được'],['low_stock','Sắp hết hàng'],['out_of_stock','Hết hàng']],
        users: [['most_orders','Mua nhiều nhất'],['top_spenders','Chi tiêu nhiều nhất'],['most_cancelled','Hủy đơn nhiều nhất']],
        orders: [['all','Tất cả đơn'],['pending','Chờ xác nhận'],['completed','Hoàn thành'],['cancelled','Đã hủy']],
        payments: [['cod','Thanh toán khi nhận hàng (COD)'],['bank_qr','Thanh toán qua QR']]
    };
    let group = 'revenue', page = 1, chartInst = null;
    const subSel = document.getElementById('db-sub');
    const presetSel = document.getElementById('db-preset');

    function fillSubs() {
        subSel.innerHTML = (SUBS[group] || []).map(([v, t]) => `<option value="${v}">${t}</option>`).join('');
        document.getElementById('db-cat-w').style.display = group === 'products' ? 'flex' : 'none';
    }
    function esc(s) { return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

    async function load() {
        const params = new URLSearchParams({
            group, sub: subSel.value, preset: presetSel.value,
            from: document.getElementById('db-from').value,
            to: document.getElementById('db-to').value,
            category_id: document.getElementById('db-cat').value, page
        });
        const res = await fetch('stats-api.php?' + params.toString());
        const json = await res.json();
        if (!json.ok) return;
        const d = json.data;

        document.getElementById('db-sub-kpis').innerHTML = (d.kpis || []).map(k => `
            <div class="db-kpi-card">
                <div class="db-kpi-icon ${esc(k.tone||'blue')}"><i data-lucide="${esc(k.icon||'activity')}" width="18" height="18"></i></div>
                <div><div class="db-kpi-lbl">${esc(k.label)}</div><div class="db-kpi-val">${esc(k.value)}</div></div>
            </div>
        `).join('');

        const cBox = document.getElementById('db-chart-box');
        if (d.chart && d.chart.labels && d.chart.labels.length) {
            cBox.style.display = 'block';
            if (chartInst) chartInst.destroy();
            const isDark = document.documentElement.classList.contains('dark-mode');
            chartInst = new Chart(document.getElementById('db-chart'), {
                type: d.chart.type || 'bar',
                data: { labels: d.chart.labels, datasets: d.chart.datasets.map(ds => ({ label: ds.label, data: ds.data, backgroundColor: 'rgba(37,99,235,0.85)', borderRadius: 6 })) },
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
                            callbacks: { label: ctx => ctx.dataset.label + ': ' + Number(ctx.raw).toLocaleString('vi-VN') + ' đ' }
                        }
                    },
                    scales: {
                        x: { ticks: { color: isDark ? '#94a3b8' : '#475569' }, grid: { color: isDark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.06)' } },
                        y: { ticks: { color: isDark ? '#94a3b8' : '#475569' }, grid: { color: isDark ? 'rgba(148,163,184,0.12)' : 'rgba(15,23,42,0.06)' } }
                    }
                }
            });
        } else { cBox.style.display = 'none'; }

        const tw = document.getElementById('db-table-wrap');
        const pg = document.getElementById('db-pagi');
        if (d.table && d.table.rows && d.table.rows.length) {
            tw.innerHTML = `<table class="db-table"><thead><tr>${d.table.headers.map(h=>`<th>${esc(h)}</th>`).join('')}</tr></thead><tbody>${d.table.rows.map(r=>`<tr>${r.map(c=>`<td>${esc(c)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
        } else {
            tw.innerHTML = '<p style="color:#64748b;margin:8px 0;">Không có dữ liệu phù hợp.</p>';
        }
        if (d.pagination && d.pagination.total_pages > 1) {
            let b = '';
            for (let p = 1; p <= d.pagination.total_pages; p++) b += `<button type="button" class="${p===d.pagination.page?'is-active':''}" data-p="${p}">${p}</button>`;
            pg.innerHTML = b;
            pg.querySelectorAll('button').forEach(btn => btn.addEventListener('click', () => { page = Number(btn.dataset.p); load(); }));
        } else { pg.innerHTML = ''; }
        if (window.lucide) lucide.createIcons();
    }

    document.getElementById('db-tabs').addEventListener('click', e => {
        const b = e.target.closest('.db-tab-btn'); if (!b) return;
        document.querySelectorAll('.db-tab-btn').forEach(x => x.classList.remove('is-active'));
        b.classList.add('is-active');
        group = b.dataset.group; page = 1; fillSubs(); load();
    });
    presetSel.addEventListener('change', () => {
        const c = presetSel.value === 'custom';
        document.getElementById('db-from-w').style.display = c ? 'flex' : 'none';
        document.getElementById('db-to-w').style.display = c ? 'flex' : 'none';
        if (!c) { page = 1; load(); }
    });
    subSel.addEventListener('change', () => { page = 1; load(); });
    document.getElementById('db-cat').addEventListener('change', () => { page = 1; load(); });
    document.getElementById('db-apply').addEventListener('click', () => { page = 1; load(); });

    fillSubs(); load();
    if (window.lucide) lucide.createIcons();
})();
</script>
</body>
</html>
