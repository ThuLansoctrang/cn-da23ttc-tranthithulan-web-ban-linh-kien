<?php
$currentPage = basename($_SERVER['PHP_SELF']);
$currentDir  = basename(dirname($_SERVER['PHP_SELF']));
$isManager   = ($_SESSION['role'] ?? '') === 'manager';
$adminHome   = $isManager ? 'manager/index.php' : 'admin/index.php';

if (!function_exists('sbIsActive')) {
    function sbIsActive(string $page, ?string $dir = null): string {
        global $currentPage, $currentDir;
        if ($currentPage !== $page) {
            return '';
        }
        if ($dir !== null && $currentDir !== $dir) {
            return '';
        }
        return 'active';
    }
}

$navItems = $isManager
    ? [
        ['url' => 'manager/index.php',     'page' => 'index.php',      'dir' => 'manager', 'icon' => 'fa-gauge',         'label' => 'Tổng quan & Báo cáo'],
        ['url' => 'admin/products.php',    'page' => 'products.php',   'dir' => null,      'icon' => 'fa-box',           'label' => 'Sản phẩm'],
        ['url' => 'admin/categories.php',  'page' => 'categories.php', 'dir' => null,      'icon' => 'fa-tags',          'label' => 'Danh mục'],
        ['url' => 'manager/inventory.php', 'page' => 'inventory.php',  'dir' => 'manager', 'icon' => 'fa-boxes-stacked', 'label' => 'Kho hàng'],
        ['url' => 'admin/orders.php',      'page' => 'orders.php',     'dir' => null,      'icon' => 'fa-receipt',       'label' => 'Đơn hàng'],
        ['url' => 'admin/users.php',       'page' => 'users.php',      'dir' => null,      'icon' => 'fa-users',         'label' => 'Khách hàng'],
        ['url' => 'admin/promotions.php',  'page' => 'promotions.php', 'dir' => null,      'icon' => 'fa-percent',       'label' => 'Quản lý khuyến mãi'],
        ['url' => 'admin/banners.php',     'page' => 'banners.php',    'dir' => null,      'icon' => 'fa-images',        'label' => 'Quản lý Banner'],
        ['url' => 'admin/reviews.php',     'page' => 'reviews.php',    'dir' => null,      'icon' => 'fa-star',          'label' => 'Đánh giá'],
        ['url' => 'admin/support.php',     'page' => 'support.php',    'dir' => null,      'icon' => 'fa-headset',       'label' => 'Hỗ trợ khách hàng'],
        ['url' => 'admin/activity-logs.php','page' => 'activity-logs.php','dir' => null,    'icon' => 'fa-clock-rotate-left', 'label' => 'Nhật ký hoạt động'],
        ['url' => 'manager/backup.php',    'page' => 'backup.php',     'dir' => 'manager', 'icon' => 'fa-database',      'label' => 'Sao lưu dữ liệu'],
    ]
    : [
        ['url' => 'admin/index.php',      'page' => 'index.php',      'dir' => 'admin', 'icon' => 'fa-gauge',      'label' => 'Dashboard'],
        ['url' => 'admin/categories.php', 'page' => 'categories.php', 'dir' => null,    'icon' => 'fa-tags',       'label' => 'Danh mục'],
        ['url' => 'admin/products.php',   'page' => 'products.php',   'dir' => null,    'icon' => 'fa-box',        'label' => 'Sản phẩm'],
        ['url' => 'admin/orders.php',     'page' => 'orders.php',     'dir' => null,    'icon' => 'fa-receipt',    'label' => 'Đơn hàng'],
        ['url' => 'admin/users.php',      'page' => 'users.php',      'dir' => null,    'icon' => 'fa-users',      'label' => 'Người dùng'],
        ['url' => 'manager/backup.php',   'page' => 'backup.php',     'dir' => null,    'icon' => 'fa-database',   'label' => 'Sao lưu dữ liệu'],
        ['url' => 'admin/promotions.php', 'page' => 'promotions.php', 'dir' => null,    'icon' => 'fa-percent',    'label' => 'Quản lý khuyến mãi'],
        ['url' => 'admin/banners.php',    'page' => 'banners.php',    'dir' => null,    'icon' => 'fa-images',     'label' => 'Quản lý Banner'],
        ['url' => 'admin/reviews.php',    'page' => 'reviews.php',    'dir' => null,    'icon' => 'fa-star',       'label' => 'Đánh giá'],
        ['url' => 'admin/support.php',    'page' => 'support.php',    'dir' => null,    'icon' => 'fa-headset',    'label' => 'Hỗ trợ khách hàng'],
        ['url' => 'admin/activity-logs.php','page' => 'activity-logs.php','dir' => null,'icon' => 'fa-clock-rotate-left', 'label' => 'Nhật ký hoạt động'],
    ];

$activePageLabel = $isManager ? 'Tổng quan' : 'Dashboard';
foreach ($navItems as $item) {
    if (sbIsActive($item['page'], $item['dir']) === 'active') {
        $activePageLabel = $item['label'];
        break;
    }
}
?>
<script>
(() => {
    const b = document.body;
    if (!b) return;
    b.classList.add('has-glass-sidebar');
    const saved = localStorage.getItem('cs_glass_sidebar_collapsed');
    if (saved === '1' || (saved === null && window.matchMedia('(min-width: 768px) and (max-width: 1024px)').matches)) {
        b.classList.add('sb-collapsed');
    }
})();
</script>

<div class="glass-sidebar-backdrop" id="glass-sidebar-backdrop" aria-hidden="true"></div>

<aside class="glass-sidebar" id="glass-sidebar" aria-label="<?= $isManager ? 'Menu quản lý' : 'Menu quản trị' ?>">
    <div class="glass-sb-header">
        <a href="<?= app_url($adminHome) ?>" class="glass-sb-brand">
            <span class="glass-sb-logo-icon">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="7" y="7" width="10" height="10" rx="1"/>
                    <path d="M9 3v2M12 3v2M15 3v2M9 19v2M12 19v2M15 19v2M3 9h2M3 12h2M3 15h2M19 9h2M19 12h2M19 15h2"/>
                </svg>
            </span>
            <span class="glass-sb-logo-text">
                <span class="glass-sb-logo-title">COMPUTER</span>
                <span class="glass-sb-logo-sub">
                    STORE
                    <span class="glass-sb-role-badge<?= $isManager ? ' is-manager' : '' ?>">
                        <?= $isManager ? 'MANAGER' : 'ADMIN' ?>
                    </span>
                </span>
            </span>
        </a>

        <button type="button" class="glass-sb-collapse-btn" id="glass-sb-collapse-btn" aria-expanded="true" aria-label="Thu gọn hoặc mở rộng menu" title="Thu gọn menu">
            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
        </button>

        <button type="button" class="glass-sb-mobile-close" id="glass-sb-mobile-close" aria-label="Đóng menu">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <nav class="glass-sb-nav">
        <span class="glass-sb-section-label"><?= $isManager ? 'Quản lý cửa hàng' : 'Quản trị hệ thống' ?></span>
        <?php foreach ($navItems as $item):
            $activeClass = sbIsActive($item['page'], $item['dir']);
        ?>
        <a href="<?= app_url($item['url']) ?>"
           class="glass-sb-link <?= $activeClass ?>"
           data-tooltip="<?= e($item['label']) ?>"
           <?= $activeClass ? 'aria-current="page"' : '' ?>>
            <span class="glass-sb-link-icon"><i class="fa-solid <?= e($item['icon']) ?>" aria-hidden="true"></i></span>
            <span class="glass-sb-link-label"><?= e($item['label']) ?></span>
        </a>
        <?php endforeach; ?>
    </nav>

    <div class="glass-sb-footer">
        <a href="<?= app_url('index.php') ?>" class="glass-sb-link" data-tooltip="Trang chủ cửa hàng">
            <span class="glass-sb-link-icon"><i class="fa-solid fa-house" aria-hidden="true"></i></span>
            <span class="glass-sb-link-label">Trang chủ</span>
        </a>
        <a href="<?= app_url('auth/logout.php') ?>" class="glass-sb-link glass-sb-link--danger" data-tooltip="Đăng xuất">
            <span class="glass-sb-link-icon"><i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i></span>
            <span class="glass-sb-link-label">Đăng xuất</span>
        </a>
    </div>
</aside>

<header class="glass-content-header">
    <div class="glass-content-header-inner">
        <div class="glass-ch-left">
            <button type="button" class="glass-mobile-menu-btn" id="glass-mobile-menu-btn" aria-controls="glass-sidebar" aria-expanded="false" aria-label="Mở menu">
                <i class="fa-solid fa-bars" aria-hidden="true"></i>
            </button>
            <div class="glass-ch-title-wrap">
                <span class="glass-ch-page-title"><?= e($pageHeading ?? $activePageLabel) ?></span>
                <span class="glass-ch-role-pill<?= $isManager ? ' is-manager' : '' ?>">
                    <?= $isManager ? 'MANAGER' : 'ADMIN' ?>
                </span>
            </div>
        </div>

        <div class="glass-ch-right">
            <span class="glass-ch-user">
                <i class="fa-solid <?= $isManager ? 'fa-user-gear' : 'fa-user-shield' ?>" aria-hidden="true"></i>
                <span class="glass-ch-user-name"><?= e($_SESSION['full_name'] ?? ($isManager ? 'Manager' : 'Admin')) ?></span>
            </span>
            <a href="<?= app_url('index.php') ?>" class="glass-ch-btn glass-ch-btn--store" title="Xem trang chủ khách hàng">
                <i class="fa-solid fa-store" aria-hidden="true"></i>
                <span class="glass-ch-btn-text">Trang chủ</span>
            </a>
            <a href="<?= app_url('auth/logout.php') ?>" class="glass-ch-btn glass-ch-btn--logout" title="Đăng xuất">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span class="glass-ch-btn-text">Đăng xuất</span>
            </a>
        </div>
    </div>
</header>

<script src="<?= app_url('assets/js/sidebar-glass.js') ?>" defer></script>
<script src="<?= app_url('assets/js/confirm-dialog.js') ?>" defer></script>
