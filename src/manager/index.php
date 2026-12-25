<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';

if (!function_exists('e')) {  }
function fmtPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; }

require_roles($conn, ['manager', 'admin']);

$monthsCount = (int)($_GET['months'] ?? 6);
if (!in_array($monthsCount, [3, 6, 12], true)) {
    $monthsCount = 6;
}

/* B. Biểu đồ doanh thu N tháng gần nhất (chỉ tính đơn completed) */
$revStmt = $conn->prepare("
    SELECT DATE_FORMAT(ngay_dat_hang, '%Y-%m') AS ym,
           COALESCE(SUM(tong_tien), 0) AS revenue
    FROM don_hang
    WHERE trang_thai = 'completed'
      AND ngay_dat_hang >= DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL :m MONTH), '%Y-%m-01')
    GROUP BY DATE_FORMAT(ngay_dat_hang, '%Y-%m')
    ORDER BY ym ASC
");
$revStmt->bindValue(':m', $monthsCount - 1, PDO::PARAM_INT);
$revStmt->execute();
$revMap = [];
foreach ($revStmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $revMap[$r['ym']] = (float)$r['revenue'];
}

$chartLabels = [];
$chartValues = [];
$now = new DateTimeImmutable('first day of this month', new DateTimeZone('Asia/Ho_Chi_Minh'));
for ($i = $monthsCount - 1; $i >= 0; $i--) {
    $dt = $now->modify("-{$i} months");
    $ym = $dt->format('Y-m');
    $chartLabels[] = 'T' . $dt->format('m/Y');
    $chartValues[] = $revMap[$ym] ?? 0;
}

/* C. Đơn hàng gần đây (tối đa 5) */
$recentOrders = $conn->query("
    SELECT ma_don_hang AS order_id, ten_nguoi_nhan AS shipping_name, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status
    FROM don_hang
    ORDER BY ngay_dat_hang DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$statusLabels = [
    'pending'    => ['Chờ xác nhận', 'amber'],
    'confirmed'  => ['Đã xác nhận', 'blue'],
    'processing' => ['Đang chuẩn bị', 'blue'],
    'shipping'   => ['Đang giao hàng', 'blue'],
    'completed'  => ['Hoàn thành', 'green'],
    'cancelled'  => ['Đã hủy', 'red'],
];

/* D. Sản phẩm cần chú ý (hết hàng & sắp hết hàng <= 5) */
$alertProducts = $conn->query("
    SELECT p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.so_luong AS quantity,
           (
               SELECT pi.duong_dan_anh
               FROM hinh_anh_san_pham pi
               WHERE pi.ma_san_pham = p.ma_san_pham
               ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
               LIMIT 1
           ) AS image_url
    FROM san_pham p
    WHERE p.trang_thai = 'active' AND p.so_luong <= 5
    ORDER BY p.so_luong ASC, p.ma_san_pham ASC
    LIMIT 6
")->fetchAll(PDO::FETCH_ASSOC);

/* E. Hoạt động cần xử lý */
$pendingCount = (int)$conn->query("SELECT COUNT(*) FROM don_hang WHERE trang_thai = 'pending'")->fetchColumn();
$outCount     = (int)$conn->query("SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active' AND so_luong = 0")->fetchColumn();
$lowCount     = (int)$conn->query("SELECT COUNT(*) FROM san_pham WHERE trang_thai = 'active' AND so_luong > 0 AND so_luong <= 5")->fetchColumn();
$categories   = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai = 'active' ORDER BY ten_danh_muc ASC")->fetchAll(PDO::FETCH_ASSOC);
$actionOrders = $conn->query("
    SELECT ma_don_hang AS order_id, ten_nguoi_nhan AS shipping_name, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status
    FROM don_hang
    WHERE trang_thai IN ('pending', 'confirmed', 'processing', 'shipping')
    ORDER BY ngay_dat_hang DESC
    LIMIT 8
")->fetchAll(PDO::FETCH_ASSOC);

$pageHeading = 'Tổng quan cửa hàng';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tổng quan cửa hàng | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <style>
        .mg-head { display:flex; justify-content:space-between; align-items:flex-end; flex-wrap:wrap; gap:12px; margin-bottom:20px; }
        .mg-head h1 { font-size:22px; font-weight:800; color:#0f172a; margin:0; }
        .mg-head p { font-size:13.5px; color:#64748b; margin:4px 0 0; }
        .mg-date { font-size:13px; font-weight:600; color:#475569; background:#fff; border:1px solid #e2e8f0; padding:7px 12px; border-radius:8px; }

        .mg-panel { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:18px 20px; margin-bottom:18px; }
        .mg-panel-head { display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px; }
        .mg-panel-title { font-size:15.5px; font-weight:700; color:#0f172a; margin:0; }
        .mg-link-btn { display:inline-flex; align-items:center; gap:6px; padding:7px 12px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; color:#0f172a; font-size:13px; font-weight:600; text-decoration:none; }
        .mg-link-btn:hover { border-color:#2563eb; color:#2563eb; }
        .mg-select { height:34px; padding:0 10px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; font-size:13px; }

        .mg-chart-box { position:relative; height:290px; width:100%; }
        .mg-grid-2 { display:grid; grid-template-columns:repeat(auto-fit, minmax(380px,1fr)); gap:18px; }

        .mg-table { width:100%; border-collapse:collapse; font-size:13.5px; }
        .mg-table th { text-align:left; padding:9px 10px; border-bottom:2px solid #e2e8f0; color:#475569; font-weight:700; white-space:nowrap; }
        .mg-table td { padding:10px; border-bottom:1px solid #f1f5f9; color:#0f172a; vertical-align:middle; }
        .mg-thumb { width:38px; height:38px; border-radius:8px; object-fit:contain; background:#f8fafc; border:1px solid #e2e8f0; }

        .mg-badge { display:inline-block; padding:3px 9px; border-radius:99px; font-size:12px; font-weight:600; white-space:nowrap; }
        .mg-badge.green { background:#dcfce7; color:#15803d; }
        .mg-badge.amber { background:#fef3c7; color:#d97706; }
        .mg-badge.red   { background:#fee2e2; color:#dc2626; }
        .mg-badge.blue  { background:#dbeafe; color:#1d4ed8; }

        .mg-alerts { display:flex; flex-wrap:wrap; gap:10px; }
        .mg-alert-pill { display:inline-flex; align-items:center; gap:8px; padding:9px 14px; border-radius:10px; background:#f8fafc; border:1px solid #e2e8f0; text-decoration:none; color:#0f172a; font-size:13px; font-weight:600; }
        .mg-alert-pill:hover { border-color:#2563eb; color:#2563eb; }

        .mg-tabs { display:flex; flex-wrap:wrap; gap:8px; margin-bottom:14px; }
        .mg-tab-btn { display:inline-flex; align-items:center; gap:8px; padding:9px 15px; border-radius:10px; border:1px solid #dbe4f0; background:#fff; color:#334155; font-size:13.5px; font-weight:600; cursor:pointer; }
        .mg-tab-btn.is-active { background:#2563eb; border-color:#2563eb; color:#fff; }
        .mg-filters { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; margin-bottom:16px; }
        .mg-field { display:flex; flex-direction:column; gap:4px; min-width:160px; }
        .mg-field label { font-size:12px; font-weight:600; color:#475569; text-transform:uppercase; }
        .mg-field select, .mg-field input { height:36px; padding:0 10px; border-radius:8px; border:1px solid #cbd5e1; background:#fff; font-size:13px; }
        .mg-btn { height:36px; padding:0 14px; border-radius:8px; border:none; background:#2563eb; color:#fff; font-size:13px; font-weight:600; cursor:pointer; }
        .mg-kpi-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px,1fr)); gap:14px; margin-bottom:14px; }
        .mg-kpi-card { background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:14px 16px; display:flex; align-items:center; gap:12px; }
        .mg-kpi-icon { width:40px; height:40px; border-radius:10px; display:grid; place-items:center; flex-shrink:0; }
        .mg-kpi-icon.blue { background:#eff6ff; color:#2563eb; } .mg-kpi-icon.green { background:#dcfce7; color:#16a34a; }
        .mg-kpi-icon.amber { background:#fef3c7; color:#d97706; } .mg-kpi-icon.red { background:#fee2e2; color:#dc2626; } .mg-kpi-icon.slate { background:#f1f5f9; color:#475569; }
        .mg-kpi-lbl { font-size:12.5px; color:#475569; font-weight:600; }
        .mg-kpi-val { font-size:18px; font-weight:800; color:#0f172a; margin-top:2px; }
        .mg-pagi { display:flex; gap:6px; justify-content:flex-end; margin-top:12px; }
        .mg-pagi button { padding:5px 10px; border-radius:6px; border:1px solid #cbd5e1; background:#fff; cursor:pointer; font-size:13px; }
        .mg-pagi button.is-active { background:#2563eb; color:#fff; border-color:#2563eb; }

        html.dark-mode .mg-head h1, html.dark-mode .mg-panel-title, html.dark-mode .mg-table td { color:#f1f5f9; }
        html.dark-mode .mg-head p, html.dark-mode .mg-table th { color:#94a3b8; }
        html.dark-mode .mg-panel, html.dark-mode .mg-date, html.dark-mode .mg-link-btn, html.dark-mode .mg-select, html.dark-mode .mg-alert-pill { background:#161b22; border-color:#303b49; color:#e2e8f0; }
        html.dark-mode .mg-thumb { background:#0f141b; border-color:#303b49; }
        html.dark-mode .mg-table th { border-bottom-color:#303b49; }
        html.dark-mode .mg-table td { border-bottom-color:#1e293b; }
    </style>
</head>
<body class="admin-body">
<?php include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>
<main class="admin-container">

    <!-- A. Tiêu đề trang -->
    <div class="mg-head">
        <div>
            <h1>Tổng quan cửa hàng</h1>
            <p>Theo dõi hoạt động kinh doanh và các công việc cần xử lý.</p>
        </div>
        <div class="mg-date">
            <i class="fa-regular fa-calendar"></i> <?= date('d/m/Y') ?>
        </div>
    </div>

    <!-- E. Hoạt động cần xử lý (chỉ hiện khi có việc cần xử lý) -->
    <?php if ($pendingCount > 0 || $outCount > 0 || $lowCount > 0): ?>
    <div class="mg-panel">
        <div class="mg-panel-head" style="margin-bottom:10px;">
            <h2 class="mg-panel-title">Hoạt động cần xử lý</h2>
        </div>
        <div class="mg-alerts">
            <?php if ($pendingCount > 0): ?>
                <a class="mg-alert-pill" href="<?= app_url('admin/orders.php?status=pending') ?>">
                    <span class="mg-badge amber"><?= $pendingCount ?></span> Đơn hàng chờ xác nhận →
                </a>
            <?php endif; ?>
            <?php if ($outCount > 0): ?>
                <a class="mg-alert-pill" href="<?= app_url('manager/inventory.php') ?>">
                    <span class="mg-badge red"><?= $outCount ?></span> Sản phẩm đã hết hàng →
                </a>
            <?php endif; ?>
            <?php if ($lowCount > 0): ?>
                <a class="mg-alert-pill" href="<?= app_url('manager/inventory.php') ?>">
                    <span class="mg-badge amber"><?= $lowCount ?></span> Sản phẩm sắp hết hàng →
                </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

    <!-- B. Thống kê kinh doanh (giống Admin) -->
    <div class="mg-panel">
        <div class="mg-panel-head">
            <h2 class="mg-panel-title">Thống kê kinh doanh</h2>
        </div>
        <div class="mg-tabs" id="mg-tabs">
            <button type="button" class="mg-tab-btn is-active" data-group="revenue"><i data-lucide="trending-up" width="15" height="15"></i> Doanh thu</button>
            <button type="button" class="mg-tab-btn" data-group="products"><i data-lucide="package" width="15" height="15"></i> Sản phẩm</button>
            <button type="button" class="mg-tab-btn" data-group="users"><i data-lucide="users" width="15" height="15"></i> Thành viên</button>
            <button type="button" class="mg-tab-btn" data-group="orders"><i data-lucide="shopping-bag" width="15" height="15"></i> Đơn hàng</button>
            <button type="button" class="mg-tab-btn" data-group="payments"><i data-lucide="credit-card" width="15" height="15"></i> Thanh toán</button>
        </div>
        <div class="mg-filters">
            <div class="mg-field"><label for="mg-sub">Nội dung</label><select id="mg-sub"></select></div>
            <div class="mg-field">
                <label for="mg-preset">Thời gian</label>
                <select id="mg-preset">
                    <option value="today">Hôm nay</option>
                    <option value="7days">7 ngày qua</option>
                    <option value="this_month" selected>Tháng này</option>
                    <option value="last_month">Tháng trước</option>
                    <option value="this_year">Năm nay</option>
                    <option value="custom">Tùy chỉnh</option>
                </select>
            </div>
            <div class="mg-field" id="mg-from-w" style="display:none;"><label>Từ ngày</label><input type="date" id="mg-from" value="<?= date('Y-m-01') ?>"></div>
            <div class="mg-field" id="mg-to-w" style="display:none;"><label>Đến ngày</label><input type="date" id="mg-to" value="<?= date('Y-m-d') ?>"></div>
            <div class="mg-field" id="mg-cat-w" style="display:none;">
                <label>Danh mục</label>
                <select id="mg-cat">
                    <option value="0">Tất cả</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= (int)$c['category_id'] ?>"><?= e($c['category_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div id="mg-sub-kpis" class="mg-kpi-grid"></div>
        <div id="mg-chart-box" class="mg-chart-box" style="display:none;"><canvas id="mg-rev-chart"></canvas></div>
        <div id="mg-table-wrap" style="overflow-x:auto;"></div>
        <div id="mg-pagi" class="mg-pagi"></div>
    </div>

    <!-- Đơn hàng cần xử lý (chỉ hiển thị ở tab Doanh thu) -->
    <div class="mg-panel" id="mg-action-orders">
        <div class="mg-panel-head">
            <h2 class="mg-panel-title">Đơn hàng cần xử lý</h2>
            <a href="<?= app_url('admin/orders.php') ?>" class="mg-link-btn">Quản lý đơn hàng →</a>
        </div>
        <?php if (empty($actionOrders)): ?>
            <p style="color:#64748b;margin:0;">Không có đơn hàng nào đang chờ xử lý.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="mg-table">
                    <thead><tr><th>Mã đơn</th><th>Khách hàng</th><th>Ngày đặt</th><th>Tổng tiền</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
                    <tbody>
                        <?php foreach ($actionOrders as $ao):
                            [$aoText, $aoTone] = $statusLabels[$ao['status']] ?? [$ao['status'], 'blue'];
                        ?>
                        <tr>
                            <td><strong>#<?= (int)$ao['order_id'] ?></strong></td>
                            <td><?= e($ao['shipping_name']) ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($ao['order_date']))) ?></td>
                            <td><?= fmtPrice($ao['total_amount']) ?></td>
                            <td><span class="mg-badge <?= $aoTone ?>"><?= e($aoText) ?></span></td>
                            <td><a class="mg-link-btn" style="padding:4px 10px;font-size:12px;" href="<?= app_url('admin/orders.php?view=' . (int)$ao['order_id']) ?>">Chi tiết</a></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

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
    const subSel = document.getElementById('mg-sub');
    const presetSel = document.getElementById('mg-preset');

    function fillSubs() {
        subSel.innerHTML = (SUBS[group] || []).map(([v, t]) => `<option value="${v}">${t}</option>`).join('');
        document.getElementById('mg-cat-w').style.display = group === 'products' ? 'flex' : 'none';
        const aoBox = document.getElementById('mg-action-orders');
        if (aoBox) aoBox.style.display = group === 'revenue' ? 'block' : 'none';
    }
    function esc(s) { return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m])); }

    async function load() {
        const params = new URLSearchParams({
            group, sub: subSel.value, preset: presetSel.value,
            from: document.getElementById('mg-from').value,
            to: document.getElementById('mg-to').value,
            category_id: document.getElementById('mg-cat').value, page
        });
        const res = await fetch('../admin/stats-api.php?' + params.toString());
        const json = await res.json();
        if (!json.ok) return;
        const d = json.data;

        document.getElementById('mg-sub-kpis').innerHTML = (d.kpis || []).map(k => `
            <div class="mg-kpi-card">
                <div class="mg-kpi-icon ${esc(k.tone||'blue')}"><i data-lucide="${esc(k.icon||'activity')}" width="18" height="18"></i></div>
                <div><div class="mg-kpi-lbl">${esc(k.label)}</div><div class="mg-kpi-val">${esc(k.value)}</div></div>
            </div>
        `).join('');

        const cBox = document.getElementById('mg-chart-box');
        if (d.chart && d.chart.labels && d.chart.labels.length) {
            cBox.style.display = 'block';
            if (chartInst) chartInst.destroy();
            const isDark = document.documentElement.classList.contains('dark-mode');
            chartInst = new Chart(document.getElementById('mg-rev-chart'), {
                type: d.chart.type || 'bar',
                data: { labels: d.chart.labels, datasets: d.chart.datasets.map(ds => ({ label: ds.label, data: ds.data, backgroundColor: 'rgba(37,99,235,0.85)', borderRadius: 6 })) },
                options: {
                    responsive: true, maintainAspectRatio: false,
                    plugins: {
                        legend: { labels: { color: isDark ? '#e2e8f0' : '#334155', font: { weight: '600' } } },
                        tooltip: {
                            backgroundColor: isDark ? '#1e293b' : '#ffffff',
                            titleColor: isDark ? '#f8fafc' : '#0f172a',
                            bodyColor: isDark ? '#e2e8f0' : '#334155',
                            borderColor: isDark ? '#475569' : '#cbd5e1',
                            borderWidth: 1, padding: 10,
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

        const tw = document.getElementById('mg-table-wrap');
        const pg = document.getElementById('mg-pagi');
        if (d.table && d.table.rows && d.table.rows.length) {
            tw.innerHTML = `<table class="mg-table"><thead><tr>${d.table.headers.map(h=>`<th>${esc(h)}</th>`).join('')}</tr></thead><tbody>${d.table.rows.map(r=>`<tr>${r.map(c=>`<td>${esc(c)}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
        } else { tw.innerHTML = '<p style="color:#64748b;margin:8px 0;">Không có dữ liệu phù hợp.</p>'; }
        if (d.pagination && d.pagination.total_pages > 1) {
            let b = '';
            for (let p = 1; p <= d.pagination.total_pages; p++) b += `<button type="button" class="${p===d.pagination.page?'is-active':''}" data-p="${p}">${p}</button>`;
            pg.innerHTML = b;
            pg.querySelectorAll('button').forEach(btn => btn.addEventListener('click', () => { page = Number(btn.dataset.p); load(); }));
        } else { pg.innerHTML = ''; }
        if (window.lucide) lucide.createIcons();
    }

    document.getElementById('mg-tabs').addEventListener('click', e => {
        const b = e.target.closest('.mg-tab-btn'); if (!b) return;
        document.querySelectorAll('.mg-tab-btn').forEach(x => x.classList.remove('is-active'));
        b.classList.add('is-active');
        group = b.dataset.group; page = 1; fillSubs(); load();
    });
    presetSel.addEventListener('change', () => {
        const c = presetSel.value === 'custom';
        document.getElementById('mg-from-w').style.display = c ? 'flex' : 'none';
        document.getElementById('mg-to-w').style.display = c ? 'flex' : 'none';
        if (!c) { page = 1; load(); }
    });
    subSel.addEventListener('change', () => { page = 1; load(); });
    document.getElementById('mg-cat').addEventListener('change', () => { page = 1; load(); });
    document.getElementById('mg-from').addEventListener('change', () => { if (presetSel.value === 'custom') { page = 1; load(); } });
    document.getElementById('mg-to').addEventListener('change', () => { if (presetSel.value === 'custom') { page = 1; load(); } });

    fillSubs(); load();
    if (window.lucide) lucide.createIcons();
})();
</script>
</body>
</html>
