<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$parentPage  = basename(dirname($_SERVER['PHP_SELF']));
$isManager = ($_SESSION['role'] ?? '') === 'manager';
$adminHome = $isManager ? 'manager/index.php' : 'admin/index.php';

function isActive(string $page): string {
    global $currentPage;
    return $currentPage === $page ? 'active' : '';
}
?>
<header class="admin-topbar<?= $isManager ? ' admin-topbar--manager' : '' ?>">
    <div class="admin-topbar-inner">

        <a href="<?= app_url($adminHome) ?>" class="admin-logo">
            <span class="admin-logo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="7" y="7" width="10" height="10" rx="1"/>
                    <path d="M9 3v2M12 3v2M15 3v2M9 19v2M12 19v2M15 19v2M3 9h2M3 12h2M3 15h2M19 9h2M19 12h2M19 15h2"/>
                </svg>
            </span>
            <span class="admin-logo-text">
                COMPUTER<br><small>STORE <span class="admin-logo-badge"><?= $isManager ? 'MANAGER' : 'ADMIN' ?></span></small>
            </span>
        </a>

        <button class="admin-menu-toggle" type="button" aria-controls="admin-nav"
                aria-expanded="false" aria-label="<?= $isManager ? 'Mở menu quản lý' : 'Mở menu quản trị' ?>">
            <i class="fa-solid fa-bars" aria-hidden="true"></i>
        </button>

        <nav class="admin-nav" id="admin-nav">
            <?php if ($isManager): ?>
            <a href="<?= app_url('manager/index.php') ?>" class="<?= isActive('index.php') ?>">
                <i class="fa-solid fa-gauge"></i> Tổng quan
            </a>
            <a href="<?= app_url('admin/products.php') ?>" class="<?= isActive('products.php') ?>">
                <i class="fa-solid fa-box"></i> Quản lý sản phẩm
            </a>
            <a href="<?= app_url('admin/orders.php') ?>" class="<?= isActive('orders.php') ?>">
                <i class="fa-solid fa-receipt"></i> Quản lý đơn hàng
            </a>
            <a href="<?= app_url('manager/inventory.php') ?>" class="<?= isActive('inventory.php') ?>">
                <i class="fa-solid fa-boxes-stacked"></i> Quản lý kho hàng
            </a>
            <a href="<?= app_url('admin/stats.php') ?>" class="<?= isActive('stats.php') ?>">
                <i class="fa-solid fa-chart-line"></i> Báo cáo kinh doanh
            </a>
            <a href="<?= app_url('admin/flash-sale.php') ?>" class="<?= isActive('flash-sale.php') ?>">
                <i class="fa-solid fa-bolt"></i> Quản lý khuyến mãi
            </a>
            <a href="<?= app_url('admin/reviews.php') ?>" class="<?= isActive('reviews.php') ?>">
                <i class="fa-solid fa-star"></i> Quản lý đánh giá
            </a>
            <?php else: ?>
            <a href="<?= app_url('admin/index.php') ?>"    class="<?= isActive('index.php') ?>">
                <i class="fa-solid fa-gauge"></i> Dashboard
            </a>
            <a href="<?= app_url('admin/categories.php') ?>" class="<?= isActive('categories.php') ?>">
                <i class="fa-solid fa-tags"></i> Danh mục
            </a>
            <a href="<?= app_url('admin/products.php') ?>"  class="<?= isActive('products.php') ?>">
                <i class="fa-solid fa-box"></i> Sản phẩm
            </a>
            <a href="<?= app_url('admin/orders.php') ?>"    class="<?= isActive('orders.php') ?>">
                <i class="fa-solid fa-receipt"></i> Đơn hàng
            </a>
            <a href="<?= app_url('admin/users.php') ?>"     class="<?= isActive('users.php') ?>">
                <i class="fa-solid fa-users"></i> Người dùng
            </a>
            <a href="<?= app_url('admin/stats.php') ?>"     class="<?= isActive('stats.php') ?>">
                <i class="fa-solid fa-chart-line"></i> Thống kê
            </a>
            <a href="<?= app_url('admin/flash-sale.php') ?>" class="<?= isActive('flash-sale.php') ?>">
                <i class="fa-solid fa-bolt"></i> Flash Sale
            </a>
            <a href="<?= app_url('admin/reviews.php') ?>" class="<?= isActive('reviews.php') ?>">
                <i class="fa-solid fa-star"></i> Đánh giá
            </a>
            <?php endif; ?>
        </nav>

        <div class="admin-topbar-right">
            <span class="admin-user">
                <i class="fa-solid <?= $isManager ? 'fa-user-gear' : 'fa-user-shield' ?>"></i>
                <?= e($_SESSION['full_name'] ?? ($isManager ? 'Manager' : 'Admin')) ?>
            </span>
            <a href="<?= app_url('index.php') ?>" class="btn btn-sm btn-switch-store"
               title="Xem trang chủ khách hàng">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round"
                     stroke-linejoin="round" aria-hidden="true">
                    <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                    <polyline points="9 22 9 12 15 12 15 22"/>
                </svg>
                Trang chủ
            </a>
            <a href="<?= app_url('auth/logout.php') ?>" class="btn btn-sm btn-danger">
                <i class="fa-solid fa-right-from-bracket"></i> Đăng xuất
            </a>
        </div>

    </div>
</header>

<script>
(() => {
    const header = document.querySelector('.admin-topbar');
    const toggle = document.querySelector('.admin-menu-toggle');
    if (!header || !toggle) return;

    const setMenuOpen = (open) => {
        header.classList.toggle('is-menu-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        toggle.setAttribute(
            'aria-label',
            open
                ? <?= json_encode($isManager ? 'Đóng menu quản lý' : 'Đóng menu quản trị') ?>
                : <?= json_encode($isManager ? 'Mở menu quản lý' : 'Mở menu quản trị') ?>
        );
    };

    toggle.addEventListener('click', () => {
        setMenuOpen(!header.classList.contains('is-menu-open'));
    });

    header.querySelectorAll('.admin-nav a').forEach((link) => {
        link.addEventListener('click', () => setMenuOpen(false));
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && header.classList.contains('is-menu-open')) {
            setMenuOpen(false);
            toggle.focus();
        }
    });
})();
</script>
<script src="<?= app_url('assets/js/confirm-dialog.js') ?>" defer></script>
