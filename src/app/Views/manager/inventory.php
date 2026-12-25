<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý kho hàng — Manager | Computer Store</title>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/manager.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head>
<body class="admin-body">
<?php $pageHeading = 'Quản lý kho hàng'; include dirname(__DIR__, 3) . '/admin/includes/sidebar.php'; ?>

<main class="admin-container">
    <header class="manager-page-heading">
        <div>
            <h1>Quản lý kho hàng</h1>
            <p>Theo dõi tồn kho và cập nhật số lượng sản phẩm.</p>
        </div>
    </header>

    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= e($messageType) ?>" role="status"><?= e($message) ?></div>
    <?php endif; ?>

    <section class="manager-stat-grid" aria-label="Thống kê kho hàng">
        <article class="manager-stat-card" style="--manager-color:#2563eb;--manager-tint:#dbeafe;">
            <span class="manager-stat-icon"><i class="fa-solid fa-boxes-stacked"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['product_count']) ?></strong><span class="manager-stat-label">Mặt hàng</span></span>
        </article>
        <article class="manager-stat-card" style="--manager-color:#059669;--manager-tint:#d1fae5;">
            <span class="manager-stat-icon"><i class="fa-solid fa-cubes"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['unit_count']) ?></strong><span class="manager-stat-label">Tổng số lượng tồn</span></span>
        </article>
        <article class="manager-stat-card" style="--manager-color:#d97706;--manager-tint:#fef3c7;">
            <span class="manager-stat-icon"><i class="fa-solid fa-triangle-exclamation"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['low_stock_count']) ?></strong><span class="manager-stat-label">Sắp hết (≤ 5)</span></span>
        </article>
        <article class="manager-stat-card" style="--manager-color:#dc2626;--manager-tint:#fee2e2;">
            <span class="manager-stat-icon"><i class="fa-solid fa-circle-xmark"></i></span>
            <span><strong class="manager-stat-value"><?= number_format((int)$summary['out_of_stock_count']) ?></strong><span class="manager-stat-label">Hết hàng</span></span>
        </article>
    </section>

    <section class="admin-card" style="padding:18px;">
        <form class="manager-filter-bar" method="get">
            <input type="search" name="q" value="<?= e($search) ?>" placeholder="Tìm tên sản phẩm..." aria-label="Tìm tên sản phẩm">
            <select name="status" aria-label="Lọc trạng thái">
                <option value="">Tất cả trạng thái</option>
                <option value="active" <?= $statusFilter === 'active' ? 'selected' : '' ?>>Đang bán</option>
                <option value="inactive" <?= $statusFilter === 'inactive' ? 'selected' : '' ?>>Đang ẩn</option>
            </select>
            <?php $sortVal = $_GET['sort'] ?? 'qty_asc'; ?>
            <select name="sort" aria-label="Sắp xếp số lượng">
                <option value="qty_asc" <?= $sortVal === 'qty_asc' ? 'selected' : '' ?>>Số lượng: Ít → Nhiều</option>
                <option value="qty_desc" <?= $sortVal === 'qty_desc' ? 'selected' : '' ?>>Số lượng: Nhiều → Ít</option>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Lọc</button>
            <a href="<?= app_url('manager/inventory.php') ?>" class="btn btn-outline btn-sm">Xóa lọc</a>
        </form>

        <div class="manager-stock-table-wrap">
            <table class="admin-table manager-stock-table">
                <thead><tr><th>Sản phẩm</th><th>Danh mục</th><th>Tồn kho</th><th>Trạng thái</th><th>Cập nhật tồn kho</th></tr></thead>
                <tbody>
                <?php foreach ($products as $product): ?>
                    <tr>
                        <td class="fw-600"><?= e($product['product_name']) ?></td>
                        <td><?= e($product['category_name'] ?? 'Chưa phân loại') ?></td>
                        <td><span class="badge <?= (int)$product['quantity'] === 0 ? 'status-cancelled' : ((int)$product['quantity'] <= 5 ? 'status-pending' : 'status-completed') ?>"><?= number_format((int)$product['quantity']) ?></span></td>
                        <td><?= $product['status'] === 'active' ? 'Đang bán' : 'Đang ẩn' ?></td>
                        <td>
                            <form class="manager-inline-form" method="post">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                                <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                                <input type="number" name="quantity" min="0" max="4294967295" value="<?= (int)$product['quantity'] ?>" required aria-label="Số lượng tồn cho <?= e($product['product_name']) ?>">
                                <button class="btn btn-primary btn-sm" type="submit" name="update_stock" value="1" aria-label="Lưu số lượng tồn"><i class="fa-solid fa-floppy-disk"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$products): ?><tr><td colspan="5" class="text-center text-muted">Không có sản phẩm phù hợp.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="manager-pagination" aria-label="Phân trang sản phẩm tồn kho">
                <?php $query = http_build_query(array_filter(['q' => $search, 'status' => $statusFilter])); ?>
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <a class="<?= $pageNumber === $page ? 'active' : '' ?>" href="?<?= e($query) ?>&amp;page=<?= $pageNumber ?>"><?= $pageNumber ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
