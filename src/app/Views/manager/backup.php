<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sao lưu dữ liệu | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
    <style>
        .bk-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px,1fr)); gap:14px; margin-bottom:18px; }
        .bk-card { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px 18px; box-shadow:0 2px 10px rgba(15,23,42,.04); }
        .bk-lbl { font-size:12.5px; color:#64748b; font-weight:600; }
        .bk-val { font-size:18px; font-weight:800; color:#0f172a; margin-top:4px; }
        .bk-panel { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:18px 20px; margin-bottom:18px; box-shadow:0 2px 10px rgba(15,23,42,.04); }
        .bk-title { font-size:16px; font-weight:700; color:#0f172a; margin:0 0 12px; }
        .bk-actions { display:flex; flex-wrap:wrap; gap:10px; margin-bottom:18px; }
        .bk-btn { display:inline-flex; align-items:center; gap:8px; padding:10px 16px; border-radius:10px; border:1px solid #cbd5e1; background:#fff; color:#0f172a; font-size:13.5px; font-weight:600; cursor:pointer; text-decoration:none; }
        .bk-btn-primary { background:#2563eb; border-color:#2563eb; color:#fff; }
        .bk-btn-primary:hover { background:#1d4ed8; }
        .bk-alert { padding:12px 16px; border-radius:10px; margin-bottom:16px; font-size:13.5px; font-weight:500; }
        .bk-alert.ok { background:#dcfce7; color:#166534; border:1px solid #bbf7d0; }
        .bk-alert.err { background:#fee2e2; color:#991b1b; border:1px solid #fecaca; }
        .bk-input { width:100%; max-width:520px; height:40px; padding:0 12px; border-radius:8px; border:1px solid #cbd5e1; font-size:13.5px; }
        .bk-table { width:100%; border-collapse:collapse; font-size:13.5px; }
        .bk-table th { text-align:left; padding:10px 12px; border-bottom:2px solid #e2e8f0; color:#475569; }
        .bk-table td { padding:10px 12px; border-bottom:1px solid #f1f5f9; }
        .bk-badge { padding:3px 9px; border-radius:99px; font-size:12px; font-weight:600; }
        .bk-badge.ok { background:#dcfce7; color:#15803d; }
        .bk-badge.err { background:#fee2e2; color:#dc2626; }
        html.dark-mode .bk-card, html.dark-mode .bk-panel, html.dark-mode .bk-btn { background:#161b22; border-color:#303b49; color:#e2e8f0; }
        html.dark-mode .bk-val, html.dark-mode .bk-title, html.dark-mode .bk-table td { color:#f1f5f9; }
        html.dark-mode .bk-input { background:#0f141b; border-color:#303b49; color:#f1f5f9; }
    </style>
</head>
<body class="admin-body">
<?php include dirname(__DIR__, 3) . '/admin/includes/sidebar.php'; ?>
<main class="admin-container">
    <?php if ($flashSuccess !== ''): ?>
        <div class="bk-alert ok"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
        <div class="bk-alert err"><?= e($flashError) ?></div>
    <?php endif; ?>

    <div class="bk-grid">
        <div class="bk-card">
            <div class="bk-lbl">Trạng thái sao lưu tự động</div>
            <div class="bk-val" style="color:#16a34a;"><?= !empty($meta['auto_enabled']) ? 'Đang hoạt động' : 'Tạm tắt' ?></div>
        </div>
        <div class="bk-card">
            <div class="bk-lbl">Sao lưu gần nhất</div>
            <div class="bk-val"><?= $latestOk ? e(date('d/m/Y H:i', strtotime($latestOk['finished_at']))) : 'Chưa có' ?></div>
        </div>
        <div class="bk-card">
            <div class="bk-lbl">Sao lưu tiếp theo (02:00)</div>
            <div class="bk-val"><?= e($nextRun->format('d/m/Y H:i')) ?></div>
        </div>
        <div class="bk-card">
            <div class="bk-lbl">Dung lượng bản gần nhất</div>
            <div class="bk-val"><?= $latestOk ? number_format($latestOk['size'] / 1024, 1) . ' KB' : '—' ?></div>
        </div>
    </div>

    <div class="bk-actions">
        <form method="POST" style="display:inline;">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
            <input type="hidden" name="act" value="backup_now">
            <button type="submit" class="bk-btn bk-btn-primary">
                <i class="fa-solid fa-database"></i> Sao lưu ngay
            </button>
        </form>
        <a href="#bk-history" class="bk-btn">
            <i class="fa-solid fa-clock-rotate-left"></i> Xem lịch sử sao lưu
        </a>
    </div>

    <div class="bk-panel">
        <h3 class="bk-title">Cấu hình lưu trữ</h3>
        <form method="POST" style="display:flex;flex-wrap:wrap;gap:10px;align-items:center;">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
            <input type="text" name="backup_dir" class="bk-input" value="<?= e($_POST['backup_dir'] ?? $meta['backup_dir']) ?>" placeholder="Ví dụ: C:\ComputerStore\Backups">
            <label style="font-size:13px;display:inline-flex;align-items:center;gap:6px;">
                <input type="checkbox" name="create_if_missing" value="1" <?= !empty($_POST['create_if_missing']) ? 'checked' : '' ?>>
                Tạo thư mục nếu chưa tồn tại
            </label>
            <button type="submit" name="act" value="check_dir" class="bk-btn">Kiểm tra</button>
            <button type="submit" name="act" value="save_dir" class="bk-btn bk-btn-primary">Lưu thay đổi</button>
        </form>
    </div>

    <div class="bk-panel" id="bk-history">
        <h3 class="bk-title">Lịch sử các lần sao lưu</h3>
        <?php if (empty($history)): ?>
            <p style="color:#64748b;font-size:13.5px;">Chưa có bản sao lưu nào. Nhấn "Sao lưu ngay" để tạo bản sao lưu đầu tiên.</p>
        <?php else: ?>
            <div style="overflow-x:auto;">
                <table class="bk-table">
                    <thead>
                        <tr>
                            <th>Thời gian</th>
                            <th>Tên file</th>
                            <th>Dung lượng</th>
                            <th>Loại</th>
                            <th>Người thực hiện</th>
                            <th>Trạng thái</th>
                            <th>Thao tác</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $h): ?>
                            <tr>
                                <td><?= e(date('d/m/Y H:i:s', strtotime($h['finished_at']))) ?></td>
                                <td><?= e($h['file'] ?: '—') ?></td>
                                <td><?= !empty($h['size']) ? number_format($h['size'] / 1024, 1) . ' KB' : '—' ?></td>
                                <td><?= ($h['triggered_by'] ?? '') === 'auto' ? 'Tự động' : 'Thủ công' ?></td>
                                <td><?= e($h['actor'] ?? '—') ?></td>
                                <td>
                                    <?php if (($h['status'] ?? '') === 'success'): ?>
                                        <span class="bk-badge ok">Thành công</span>
                                    <?php else: ?>
                                        <span class="bk-badge err" title="<?= e($h['error'] ?? '') ?>">Thất bại</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (($h['status'] ?? '') === 'success' && is_file($h['path'])): ?>
                                        <a class="bk-btn" style="padding:5px 10px;font-size:12.5px;" href="?download=<?= urlencode($h['id']) ?>">
                                            <i class="fa-solid fa-download"></i> Tải về
                                        </a>
                                    <?php else: ?>
                                        —
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</main>
</body>
</html>
