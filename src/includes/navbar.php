<?php
/**
 * navbar.php – Header 1 hàng + Mega Menu 3 cột
 * Logo | Search | Danh mục ↓ | So sánh | Dark | Tài khoản | Giỏ hàng
 */

if (!isset($baseUrl))    { $baseUrl    = function_exists('app_url') ? app_url() : ''; }
if (!isset($currentPage)){ $currentPage = basename($_SERVER['SCRIPT_NAME']); }

// ── Giỏ hàng ──────────────────────────────────────────
$_cartCount = 0;
$_compareCount = isset($_SESSION['compare_product_ids']) && is_array($_SESSION['compare_product_ids'])
    ? min(3, count($_SESSION['compare_product_ids'])) : 0;
if (!empty($_SESSION['user_id']) && isset($conn)) {
    try {
        $__s = $conn->prepare(
            "SELECT COALESCE(SUM(ci.quantity),0)
             FROM carts c JOIN cart_items ci ON ci.cart_id=c.cart_id
             WHERE c.user_id=? AND c.status='active'"
        );
        $__s->execute([$_SESSION['user_id']]);
        $_cartCount = (int)$__s->fetchColumn();
    } catch (\Throwable $e) {}
}

// ── Tất cả danh mục từ DB ─────────────────────────────
$_allCats = [];
if (isset($conn)) {
    try {
        $_allCats = $conn->query(
            "SELECT category_id, category_name FROM categories WHERE status='active' ORDER BY category_name ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    } catch (\Throwable $e) {}
}

// ── Định nghĩa 3 nhóm mega menu ──────────────────────
// Mỗi nhóm có: title, color, icon (SVG path), và danh sách item tĩnh kèm icon
// Các item sẽ được link tới products.php?keyword=... hoặc category_id nếu tìm được match
$_megaCols = [
    [
        'title' => 'LINH KIỆN MÁY TÍNH',
        'color' => '#2563eb',
        'icon'  => '<path d="M9 3H5a2 2 0 0 0-2 2v4m6-6h10a2 2 0 0 1 2 2v4M9 3v18m0 0h10a2 2 0 0 0 2-2V9M9 21H5a2 2 0 0 1-2-2V9m0 0h18"/>',
        'items' => [
            ['label'=>'Mainboard - Bo mạch chủ', 'kw'=>'mainboard'],
            ['label'=>'CPU - Bộ vi xử lý',       'kw'=>'cpu'],
            ['label'=>'RAM - Bộ nhớ trong',       'kw'=>'ram'],
            ['label'=>'VGA - Card màn hình',       'kw'=>'vga'],
            ['label'=>'PSU - Nguồn máy tính',      'kw'=>'nguon'],
            ['label'=>'SSD - Ổ cứng thể rắn',     'kw'=>'ssd'],
            ['label'=>'HDD - Ổ cứng lưu trữ',     'kw'=>'hdd'],
            ['label'=>'NAS - Lưu trữ mạng',       'kw'=>'nas'],
            ['label'=>'Case - Vỏ máy tính',        'kw'=>'case'],
            ['label'=>'Tản nhiệt CPU',             'kw'=>'tan nhiet'],
            ['label'=>'Fan case - Quạt thùng máy', 'kw'=>'fan case'],
        ],
    ],
    [
        'title' => 'PHỤ KIỆN MÁY TÍNH',
        'color' => '#7c3aed',
        'icon'  => '<rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/>',
        'items' => [
            ['label'=>'Bàn phím máy tính',   'kw'=>'ban phim'],
            ['label'=>'Chuột máy tính',       'kw'=>'chuot'],
            ['label'=>'Pad - Bàn di chuột',   'kw'=>'pad chuot'],
            ['label'=>'Arm - Giá treo màn hình','kw'=>'arm man hinh'],
            ['label'=>'Thiết bị nghe nhìn',   'kw'=>'tai nghe'],
            ['label'=>'USB Bluetooth',         'kw'=>'usb bluetooth'],
            ['label'=>'Giá đỡ VGA',           'kw'=>'gia do vga'],
            ['label'=>'Ốp tai nghe',          'kw'=>'op tai nghe'],
            ['label'=>'Các loại dây cáp',     'kw'=>'day cap'],
            ['label'=>'Box SSD - HDD',        'kw'=>'box ssd'],
            ['label'=>'Thiết bị mạng',        'kw'=>'thiet bi mang'],
        ],
    ],
    [
        'title' => 'MÀN HÌNH',
        'color' => '#059669',
        'icon'  => '<rect x="2" y="3" width="20" height="14" rx="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/>',
        'items' => [
            ['label'=>'Màn hình máy tính', 'kw'=>'man hinh'],
        ],
        'sub_sections' => [
            [
                'title' => 'PHẦN MỀM',
                'color' => '#d97706',
                'items' => [
                    ['label'=>'Phần mềm bản quyền', 'kw'=>'phan mem'],
                ],
            ],
            [
                'title' => 'MÁY IN CÁC LOẠI',
                'color' => '#dc2626',
                'items' => [
                    ['label'=>'Máy in các loại', 'kw'=>'may in'],
                ],
            ],
            [
                'title' => 'LAPTOP',
                'color' => '#7c3aed',
                'items' => [
                    ['label'=>'Laptop', 'kw'=>'laptop'],
                ],
            ],
        ],
    ],
];

// Helper: tìm category_id từ DB theo từ khóa
function _findCatId(array $cats, string $kw): ?int {
    $kw = mb_strtolower($kw, 'UTF-8');
    foreach ($cats as $c) {
        if (mb_strpos(mb_strtolower($c['category_name'], 'UTF-8'), $kw) !== false) {
            return (int)$c['category_id'];
        }
    }
    return null;
}

function _catUrl(string $baseUrl, array $cats, string $kw): string {
    $id = _findCatId($cats, $kw);
    return $id
        ? $baseUrl . 'products.php?category=' . $id
        : $baseUrl . 'products.php?keyword=' . urlencode($kw);
}
?>

<header class="nh-header" id="nh-header">
    <div class="nh-inner">

        <!-- ① LOGO -->
        <a href="<?= $baseUrl ?>index.php" class="nh-brand" aria-label="Trang chủ">
            <span class="nh-logo-mark">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="7" y="7" width="10" height="10" rx="1"/>
                    <path d="M9 3v2M12 3v2M15 3v2M9 19v2M12 19v2M15 19v2M3 9h2M3 12h2M3 15h2M19 9h2M19 12h2M19 15h2"/>
                </svg>
            </span>
            <span class="nh-logo-text">COMPUTER<br><small>STORE</small></span>
        </a>

        <button class="nh-menu-toggle" id="nh-menu-toggle" type="button"
                aria-controls="nh-mobile-drawer" aria-expanded="false" aria-label="Mở menu">
            <span></span><span></span><span></span>
        </button>

        <button class="nh-search-toggle" id="nh-search-toggle" type="button"
                aria-controls="nh-search" aria-expanded="false" aria-label="Mở tìm kiếm">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>
            </svg>
        </button>

        <div class="nh-inner-menu" id="nh-inner-menu">
        <!-- ② THANH TÌM KIẾM -->
        <form action="<?= $baseUrl ?>products.php" method="GET" class="nh-search" id="nh-search" role="search">
            <svg class="nh-search-icon" width="17" height="17" viewBox="0 0 24 24"
                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/><path d="M20 20l-3.5-3.5"/>
            </svg>
            <input type="search" name="keyword" id="nh-search-input" autocomplete="off"
                   value="<?= htmlspecialchars($_GET['keyword'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Tìm sản phẩm: CPU, RAM, Card đồ họa..."
                   aria-label="Tìm kiếm sản phẩm">
            <button type="submit">Tìm kiếm</button>
            <div class="nh-search-dropdown" id="nh-search-dropdown" hidden></div>
        </form>

        <!-- ③ DANH MỤC – Mega Menu -->
        <div class="nh-cat-wrap" id="nh-cat-wrap">
            <button class="nh-nav-btn nh-cat-trigger" id="nh-cat-trigger"
                    type="button" aria-haspopup="true" aria-expanded="false">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                Danh mục
                <svg class="nh-chevron" width="13" height="13" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                    <path d="M6 9l6 6 6-6"/>
                </svg>
            </button>

        </div><!-- /nh-cat-wrap -->

        <a href="<?= $baseUrl ?>compare.php" class="nh-nav-btn" aria-label="So sánh sản phẩm">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M12 3v18M5 7h14M5 7l-3 5h6L5 7zm14 0-3 5h6l-3-5zM8 21h8"/>
            </svg>
            So sánh <span data-compare-count <?= $_compareCount === 0 ? 'hidden' : '' ?>><?= $_compareCount ?></span>
        </a>

        <!-- ④ DARK MODE TOGGLE -->
        <button class="nh-icon-btn nh-dark-toggle" type="button" id="nh-dark-toggle"
                title="Chuyển đổi giao diện sáng/tối" aria-label="Chuyển đổi giao diện">
            <svg class="nh-icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
            </svg>
            <svg class="nh-icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="5"/>
                <line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/>
                <line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/>
                <line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/>
                <line x1="4.22" y1="19.78" x2="5.64" y2="18.36"/><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"/>
            </svg>
        </button>

        <!-- ⑥ TÀI KHOẢN -->
        <?php if (!empty($_SESSION['user_id'])):
            $__fullName  = $_SESSION['full_name'] ?? 'Tài khoản';
            $__words     = preg_split('/\s+/', trim($__fullName));
            $__shortName = count($__words) >= 2 ? $__words[0].' '.$__words[1] : $__words[0];
        ?>
            <?php if (in_array($_SESSION['role'] ?? '', ['admin', 'manager'], true)): ?>
            <a href="<?= $baseUrl ?><?= ($_SESSION['role'] ?? '') === 'manager' ? 'manager/index.php' : 'admin/index.php' ?>"
               class="nh-icon-btn nh-admin-btn"
               title="<?= ($_SESSION['role'] ?? '') === 'manager' ? 'Vào khu vực quản lý' : 'Vào trang quản trị' ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round"
                     stroke-linejoin="round" aria-hidden="true">
                    <rect x="3" y="3" width="7" height="7" rx="1"/>
                    <rect x="14" y="3" width="7" height="7" rx="1"/>
                    <rect x="3" y="14" width="7" height="7" rx="1"/>
                    <rect x="14" y="14" width="7" height="7" rx="1"/>
                </svg>
                <span><?= ($_SESSION['role'] ?? '') === 'manager' ? 'Quản lý' : 'Quản trị' ?></span>
            </a>
            <?php endif; ?>
            <div class="nh-user-wrap">
                <a href="<?= $baseUrl ?>account.php" class="nh-icon-btn nh-user-trigger">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>
                    </svg>
                    <span><?= htmlspecialchars($__shortName, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            </div>
        <?php else: ?>
            <a href="<?= $baseUrl ?>auth/login.php" class="nh-icon-btn">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/>
                </svg>
                <span>Tài khoản</span>
            </a>
        <?php endif; ?>

        <!-- ⑦ GIỎ HÀNG -->
        <a href="<?= $baseUrl ?>cart.php" class="nh-cart-btn">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/>
                <path d="M2 3h3l2.6 12.4a1 1 0 0 0 1 .8h9.3a1 1 0 0 0 1-.8L21 7H6"/>
            </svg>
            <?php if ($_cartCount > 0): ?>
                <span class="nh-cart-badge" id="nh-cart-badge"><?= $_cartCount ?></span>
            <?php else: ?>
                <span class="nh-cart-badge" id="nh-cart-badge" hidden></span>
            <?php endif; ?>
            Giỏ hàng
        </a>
        </div><!-- /nh-inner-menu -->

    </div><!-- /nh-inner -->

    <!-- Overlay làm mờ nền khi mega menu mở -->
    <div class="nh-overlay" id="nh-overlay" aria-hidden="true"></div>
</header>

<div class="nh-mobile-overlay" id="nh-mobile-overlay" aria-hidden="true"></div>
<nav class="nh-mobile-drawer" id="nh-mobile-drawer" aria-label="Menu chính" aria-hidden="true">
    <div class="nh-drawer-header">
        <a href="<?= $baseUrl ?>index.php" class="nh-brand" aria-label="Trang chủ">
            <span class="nh-logo-mark">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <rect x="7" y="7" width="10" height="10" rx="1"/>
                    <path d="M9 3v2M12 3v2M15 3v2M9 19v2M12 19v2M15 19v2M3 9h2M3 12h2M3 15h2M19 9h2M19 12h2M19 15h2"/>
                </svg>
            </span>
            <span class="nh-logo-text">COMPUTER<br><small>STORE</small></span>
        </a>
        <button class="nh-drawer-close" id="nh-drawer-close" type="button" aria-label="Đóng menu">×</button>
    </div>

    <div class="nh-drawer-content">
        <section class="nh-drawer-section">
            <h2>Danh mục sản phẩm</h2>
            <?php
            $mobileGroupTitles = [
                'Linh kiện máy tính',
                'Phụ kiện máy tính',
                'Màn hình & Phần mềm & Máy in các loại & Laptop',
            ];
            ?>
            <?php foreach ($_megaCols as $groupIndex => $group): ?>
                <details class="nh-drawer-group">
                    <summary><?= htmlspecialchars($mobileGroupTitles[$groupIndex] ?? $group['title'], ENT_QUOTES, 'UTF-8') ?></summary>
                    <div class="nh-drawer-group-links">
                        <?php foreach ($group['items'] as $item): ?>
                            <a class="nh-drawer-link" href="<?= htmlspecialchars(_catUrl($baseUrl, $_allCats, $item['kw']), ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                        <?php foreach ($group['sub_sections'] ?? [] as $subSection): ?>
                            <?php foreach ($subSection['items'] as $item): ?>
                                <a class="nh-drawer-link" href="<?= htmlspecialchars(_catUrl($baseUrl, $_allCats, $item['kw']), ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                                </a>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    </div>
                </details>
            <?php endforeach; ?>
            <a class="nh-drawer-link nh-drawer-all" href="<?= $baseUrl ?>products.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
                Xem tất cả sản phẩm
            </a>
        </section>

        <section class="nh-drawer-section">
            <h2>Mua hàng</h2>
            <a class="nh-drawer-link" href="<?= $baseUrl ?>compare.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3v18M5 7h14M5 7l-3 5h6L5 7zm14 0-3 5h6l-3-5zM8 21h8"/></svg>
                So sánh sản phẩm
            </a>
            <a class="nh-drawer-link" href="<?= $baseUrl ?>index.php">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/></svg>
                Hệ thống showroom
            </a>
        </section>
    </div>
</nav>

<!-- MEGA PANEL – đặt ngoài header để tránh bị ảnh hưởng bởi transform/filter của ancestor -->
<div class="nh-mega" id="nh-mega" role="dialog" aria-label="Danh mục sản phẩm" aria-hidden="true">
    <div class="nh-mega-body">
        <div class="nh-mega-cols">

            <!-- Cột 1: Linh kiện máy tính -->
            <div class="nh-mega-col">
                <div class="nh-col-title" style="color:<?= $_megaCols[0]['color'] ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <?= $_megaCols[0]['icon'] ?>
                    </svg>
                    <?= $_megaCols[0]['title'] ?>
                </div>
                <div class="nh-col-divider"></div>
                <?php foreach ($_megaCols[0]['items'] as $item): ?>
                    <a href="<?= _catUrl($baseUrl, $_allCats, $item['kw']) ?>" class="nh-mega-item">
                        <span class="nh-item-arrow">›</span>
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Cột 2: Phụ kiện máy tính -->
            <div class="nh-mega-col">
                <div class="nh-col-title" style="color:<?= $_megaCols[1]['color'] ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <?= $_megaCols[1]['icon'] ?>
                    </svg>
                    <?= $_megaCols[1]['title'] ?>
                </div>
                <div class="nh-col-divider"></div>
                <?php foreach ($_megaCols[1]['items'] as $item): ?>
                    <a href="<?= _catUrl($baseUrl, $_allCats, $item['kw']) ?>" class="nh-mega-item">
                        <span class="nh-item-arrow">›</span>
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Cột 3: Màn hình + sub sections -->
            <div class="nh-mega-col">
                <div class="nh-col-title" style="color:<?= $_megaCols[2]['color'] ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true">
                        <?= $_megaCols[2]['icon'] ?>
                    </svg>
                    <?= $_megaCols[2]['title'] ?>
                </div>
                <div class="nh-col-divider"></div>
                <?php foreach ($_megaCols[2]['items'] as $item): ?>
                    <a href="<?= _catUrl($baseUrl, $_allCats, $item['kw']) ?>" class="nh-mega-item">
                        <span class="nh-item-arrow">›</span>
                        <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php endforeach; ?>
                <?php foreach ($_megaCols[2]['sub_sections'] as $sub): ?>
                    <div class="nh-col-title nh-col-title--sub" style="color:<?= $sub['color'] ?>">
                        <?= $sub['title'] ?>
                    </div>
                    <div class="nh-col-divider"></div>
                    <?php foreach ($sub['items'] as $item): ?>
                        <a href="<?= _catUrl($baseUrl, $_allCats, $item['kw']) ?>" class="nh-mega-item">
                            <span class="nh-item-arrow">›</span>
                            <?= htmlspecialchars($item['label'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            </div>

        </div><!-- /nh-mega-cols -->
    </div><!-- /nh-mega-body -->

    <div class="nh-mega-footer">
        <span>Không tìm thấy danh mục cần tìm? Yêu cầu tư vấn cấu hình theo nhu cầu riêng.</span>
        <a href="<?= $baseUrl ?>products.php" class="nh-mega-footer-btn">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                <circle cx="12" cy="12" r="3"/>
                <path d="M12 1v4M12 19v4M4.22 4.22l2.83 2.83M16.95 16.95l2.83 2.83M1 12h4M19 12h4M4.22 19.78l2.83-2.83M16.95 7.05l2.83-2.83"/>
            </svg>
            Xây dựng theo nhu cầu
        </a>
    </div>
</div><!-- /nh-mega -->

<?php
$mobileAccountUrl = !empty($_SESSION['user_id']) ? 'account.php' : 'auth/login.php';
$isAccountPage = in_array($currentPage, ['account.php', 'my-orders.php'], true)
    || (strpos(str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? ''), '/auth/') !== false);
$isProductsPage = in_array($currentPage, ['products.php', 'product-detail.php'], true);
?>
<nav class="nh-bottom-nav" aria-label="Điều hướng nhanh">
    <a href="<?= $baseUrl ?>index.php" class="<?= $currentPage === 'index.php' ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/></svg>
        <span>Trang chủ</span>
    </a>
    <a href="<?= $baseUrl ?>products.php" class="<?= $isProductsPage ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M8 21h8m-4-4v4"/></svg>
        <span>Sản phẩm</span>
    </a>
    <a href="<?= $baseUrl ?>cart.php" class="<?= $currentPage === 'cart.php' ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 3h2l3 13h12l3-9H5"/></svg>
        <?php if ($_cartCount > 0): ?>
            <span class="nh-cart-badge" id="nh-mobile-cart-badge"><?= $_cartCount ?></span>
        <?php else: ?>
            <span class="nh-cart-badge" id="nh-mobile-cart-badge" hidden></span>
        <?php endif; ?>
        <span>Giỏ hàng</span>
    </a>
    <a href="<?= $baseUrl ?><?= $mobileAccountUrl ?>" class="<?= $isAccountPage ? 'is-active' : '' ?>">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-6 8-6s8 2 8 6"/></svg>
        <span>Tài khoản</span>
    </a>
</nav>

<!-- ═══════════════ SCRIPTS ═══════════════ -->
<script>
(function () {
    'use strict';

    /* ── 1. Dark mode ───────────────────────────────── */
    const toggleBtn = document.getElementById('nh-dark-toggle');
    const root      = document.documentElement;
    const DARK      = 'dark-mode';

    function applyTheme(dark) {
        root.classList.toggle(DARK, dark);
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    }

    applyTheme(localStorage.getItem('theme') === 'dark');

    if (toggleBtn) {
        toggleBtn.addEventListener('click', function () {
            applyTheme(!root.classList.contains(DARK));
        });
    }

    const menuToggle = document.getElementById('nh-menu-toggle');
    const mainMenu = document.getElementById('nh-inner-menu');
    const mobileDrawer = document.getElementById('nh-mobile-drawer');
    const mobileOverlay = document.getElementById('nh-mobile-overlay');
    const drawerClose = document.getElementById('nh-drawer-close');
    const searchToggle = document.getElementById('nh-search-toggle');
    const searchForm = document.getElementById('nh-search');

    function setMenuOpen(open) {
        if (!menuToggle || !mobileDrawer || !mobileOverlay) return;
        mobileDrawer.classList.toggle('is-open', open);
        mobileOverlay.classList.toggle('is-visible', open);
        mobileDrawer.setAttribute('aria-hidden', open ? 'false' : 'true');
        mobileOverlay.setAttribute('aria-hidden', open ? 'false' : 'true');
        menuToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        menuToggle.setAttribute('aria-label', open ? 'Đóng menu' : 'Mở menu');
        document.body.classList.toggle('nh-drawer-open', open);
    }

    if (menuToggle && mobileDrawer) {
        menuToggle.addEventListener('click', function () {
            setSearchOpen(false);
            const open = !mobileDrawer.classList.contains('is-open');
            setMenuOpen(open);
            if (open && drawerClose) drawerClose.focus();
        });

        mobileDrawer.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                setMenuOpen(false);
            });
        });

        mobileOverlay.addEventListener('click', function () {
            setMenuOpen(false);
        });
        drawerClose.addEventListener('click', function () {
            setMenuOpen(false);
            menuToggle.focus();
        });
    }

    function setSearchOpen(open) {
        if (!searchToggle || !mainMenu) return;
        mainMenu.classList.toggle('is-search-open', open);
        searchToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        searchToggle.setAttribute('aria-label', open ? 'Đóng tìm kiếm' : 'Mở tìm kiếm');
        if (open && searchForm) searchForm.querySelector('input').focus();
    }

    if (searchToggle) {
        searchToggle.addEventListener('click', function () {
            setMenuOpen(false);
            setSearchOpen(!mainMenu.classList.contains('is-search-open'));
        });
    }

    window.addEventListener('resize', function () {
        if (window.matchMedia('(min-width: 801px)').matches) {
            setMenuOpen(false);
            setSearchOpen(false);
        }
    });

    /* ── 2. Mega Menu – hover với delay an toàn ─────── */
    const catWrap    = document.getElementById('nh-cat-wrap');
    const catTrigger = document.getElementById('nh-cat-trigger');
    const megaPanel  = document.getElementById('nh-mega');
    const overlay    = document.getElementById('nh-overlay');

    if (!catWrap || !megaPanel || !catTrigger) return;

    let closeTimer = null;
    const DELAY    = 180; // ms

    function openMega() {
        clearTimeout(closeTimer);
        megaPanel.classList.add('is-open');
        megaPanel.setAttribute('aria-hidden', 'false');
        catTrigger && catTrigger.setAttribute('aria-expanded', 'true');
        if (overlay) overlay.classList.add('is-visible');
    }

    function closeMega() {
        clearTimeout(closeTimer);
        closeTimer = setTimeout(function () {
            megaPanel.classList.remove('is-open');
            megaPanel.setAttribute('aria-hidden', 'true');
            catTrigger && catTrigger.setAttribute('aria-expanded', 'false');
            if (overlay) overlay.classList.remove('is-visible');
        }, DELAY);
    }

    function cancelClose() {
        clearTimeout(closeTimer);
    }

    // Nút Danh mục
    catTrigger.addEventListener('mouseenter', openMega);
    catTrigger.addEventListener('mouseleave', closeMega);

    // Mega panel – giữ mở khi chuột ở trong
    megaPanel.addEventListener('mouseenter', cancelClose);
    megaPanel.addEventListener('mouseleave', closeMega);

    // Cảm ứng – nhấn để toggle
    catTrigger.addEventListener('click', function (e) {
        if (window.matchMedia('(pointer: coarse)').matches) {
            e.preventDefault();
            if (megaPanel.classList.contains('is-open')) {
                clearTimeout(closeTimer);
                megaPanel.classList.remove('is-open');
                megaPanel.setAttribute('aria-hidden', 'true');
                catTrigger.setAttribute('aria-expanded', 'false');
                if (overlay) overlay.classList.remove('is-visible');
            } else {
                openMega();
            }
        }
    });

    // Nhấn overlay để đóng
    if (overlay) {
        overlay.addEventListener('click', function () {
            clearTimeout(closeTimer);
            megaPanel.classList.remove('is-open');
            megaPanel.setAttribute('aria-hidden', 'true');
            catTrigger && catTrigger.setAttribute('aria-expanded', 'false');
            overlay.classList.remove('is-visible');
        });
    }

    // Phím Escape để đóng
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && mobileDrawer && mobileDrawer.classList.contains('is-open')) {
            setMenuOpen(false);
            menuToggle && menuToggle.focus();
        }
        if (e.key === 'Escape' && mainMenu && mainMenu.classList.contains('is-search-open')) {
            setSearchOpen(false);
            searchToggle && searchToggle.focus();
        }
        if (e.key === 'Escape' && megaPanel.classList.contains('is-open')) {
            clearTimeout(closeTimer);
            megaPanel.classList.remove('is-open');
            megaPanel.setAttribute('aria-hidden', 'true');
            catTrigger && catTrigger.setAttribute('aria-expanded', 'false');
            if (overlay) overlay.classList.remove('is-visible');
            catTrigger && catTrigger.focus();
        }
    });

})();
</script>
<script src="<?= app_url('assets/js/confirm-dialog.js') ?>" defer></script>

<script>
(function () {
    'use strict';

    /* CSRF token hien tai tu session - duoc embed khi render */
    var _csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;

    function syncAllCsrf(token) {
        if (!token) return;
        _csrfToken = token;
        document.querySelectorAll('input[name="csrf_token"]').forEach(function(inp) {
            inp.value = token;
        });
    }

    /* Dong bo ngay khi script chay */
    syncAllCsrf(_csrfToken);

    var addInProgress = false;
    var toastTimer;
    var toast;

    function showCartToast(message, isError) {
        if (!toast) {
            toast = document.createElement('div');
            toast.className = 'cart-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }

        toast.textContent = message;
        toast.classList.toggle('is-error', Boolean(isError));
        toast.classList.add('is-visible');
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            toast.classList.remove('is-visible');
        }, 2800);
    }

    function updateCartBadges(count) {
        ['nh-cart-badge', 'nh-mobile-cart-badge'].forEach(function (id) {
            var badge = document.getElementById(id);
            if (!badge) return;
            badge.textContent = String(count);
            badge.hidden = count < 1;
        });
    }

    async function sendCartAdd(form) {
        var endpoint = new URL(form.getAttribute('action') || '', document.baseURI).href;
        var response = await fetch(endpoint, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        });

        if (response.redirected) {
            window.location.assign(response.url);
            return null;
        }

        var result;
        try {
            result = await response.json();
        } catch (error) {
            throw new Error('Máy chủ trả về phản hồi không hợp lệ (HTTP ' + response.status + ').');
        }

        if (response.status === 419 && result.csrfToken) {
            syncAllCsrf(result.csrfToken);
            response = await fetch(endpoint, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            });

            if (response.redirected) {
                window.location.assign(response.url);
                return null;
            }
            result = await response.json();
        }

        if (!response.ok || !result.success) {
            if (result.csrfToken) syncAllCsrf(result.csrfToken);
            showCartToast(result.message || 'Không thể thêm sản phẩm vào giỏ hàng.', true);
            return null;
        }

        return result;
    }

    document.addEventListener('submit', async function (event) {
        var form = event.target;
        if (!(form instanceof HTMLFormElement)) return;

        var action = form.querySelector('input[name="action"]');
        if (!action || action.value !== 'add') return;

        var submitter = event.submitter;
        if (form.id === 'dp-cart-form'
            && (!submitter || submitter.classList.contains('dp-btn-buy'))) {
            return;
        }

        event.preventDefault();
        if (addInProgress) return;
        addInProgress = true;

        var submitButtons = Array.from(form.querySelectorAll('button[type="submit"]'));
        submitButtons.forEach(function (button) {
            button.disabled = true;
        });

        try {
            // Dam bao form dung CSRF token moi nhat
            var csrfInput = form.querySelector('input[name="csrf_token"]');
            if (csrfInput) csrfInput.value = _csrfToken;

            var result = await sendCartAdd(form);
            if (!result) return;

            updateCartBadges(Number(result.cartCount) || 0);
            syncAllCsrf(result.csrfToken);
            showCartToast(result.message, false);
        } catch (error) {
            console.error('Add-to-cart request failed:', error);
            showCartToast(error.message || 'Không thể kết nối để cập nhật giỏ hàng. Vui lòng thử lại.', true);
        } finally {
            addInProgress = false;
            submitButtons.forEach(function (button) {
                button.disabled = false;
            });
        }
    });
})();
</script>
<style>
.nh-search { position: relative; }
.nh-search-dropdown {
    position: absolute;
    top: calc(100% + 6px);
    left: 0;
    right: 0;
    background: #fff;
    border: 1px solid #dbe4f0;
    border-radius: 12px;
    box-shadow: 0 14px 32px rgba(15, 23, 42, .14);
    z-index: 1200;
    max-height: 420px;
    overflow-y: auto;
    padding: 6px;
}
.nh-sd-status {
    padding: 14px 12px;
    text-align: center;
    font-size: 13.5px;
    color: #64748b;
}
.nh-sd-item {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 8px 10px;
    border-radius: 8px;
    text-decoration: none;
    color: #0f172a;
    transition: background .15s;
}
.nh-sd-item:hover, .nh-sd-item.is-active {
    background: #eff6ff;
}
.nh-sd-thumb {
    width: 44px;
    height: 44px;
    border-radius: 8px;
    object-fit: contain;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    flex-shrink: 0;
}
.nh-sd-info { flex: 1; min-width: 0; }
.nh-sd-name {
    font-size: 13.5px;
    font-weight: 600;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.nh-sd-meta {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 2px;
    font-size: 12.5px;
}
.nh-sd-price { color: #dc2626; font-weight: 700; }
.nh-sd-stock { font-size: 11.5px; font-weight: 600; padding: 1px 6px; border-radius: 99px; }
.nh-sd-stock.in  { color: #15803d; background: #dcfce7; }
.nh-sd-stock.low { color: #d97706; background: #fef3c7; }
.nh-sd-stock.out { color: #dc2626; background: #fee2e2; }
.nh-sd-all {
    display: block;
    text-align: center;
    padding: 8px;
    margin-top: 4px;
    border-top: 1px solid #e2e8f0;
    font-size: 13px;
    font-weight: 600;
    color: #2563eb;
    text-decoration: none;
}
.nh-sd-all:hover { text-decoration: underline; }
html.dark-mode .nh-search-dropdown {
    background: #161b22;
    border-color: #303b49;
    box-shadow: 0 14px 32px rgba(0, 0, 0, .45);
}
html.dark-mode .nh-sd-item { color: #e2e8f0; }
html.dark-mode .nh-sd-item:hover, html.dark-mode .nh-sd-item.is-active { background: #1e293b; }
html.dark-mode .nh-sd-thumb { background: #0f141b; border-color: #303b49; }
html.dark-mode .nh-sd-status { color: #94a3b8; }
html.dark-mode .nh-sd-all { border-color: #303b49; color: #60a5fa; }
</style>
<script>
(function () {
    const input = document.getElementById('nh-search-input');
    const dropdown = document.getElementById('nh-search-dropdown');
    const form = document.getElementById('nh-search');
    if (!input || !dropdown || !form) return;

    let timer = null;
    let activeIdx = -1;
    let controller = null;
    const baseUrl = <?= json_encode($baseUrl) ?>;

    function esc(s) {
        return String(s).replace(/[&<>"']/g, m => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
    }

    function hide() {
        dropdown.hidden = true;
        activeIdx = -1;
    }

    function renderItems(data, q) {
        const items = data.items || [];
        if (!items.length) {
            let msg = `Không tìm thấy sản phẩm cho "<strong>${esc(q)}</strong>".`;
            if (data.did_you_mean) {
                msg += ` Bạn có muốn tìm <a href="${baseUrl}products.php?keyword=${encodeURIComponent(data.did_you_mean)}" style="color:#2563eb;font-weight:600;">${esc(data.did_you_mean)}</a>?`;
            }
            dropdown.innerHTML = `<div class="nh-sd-status">${msg}</div>`;
            dropdown.hidden = false;
            return;
        }
        let html = items.map(it => `
            <a class="nh-sd-item" href="${baseUrl}${esc(it.url)}">
                ${it.image ? `<img class="nh-sd-thumb" src="${baseUrl}${esc(it.image)}" alt="">` : `<div class="nh-sd-thumb"></div>`}
                <div class="nh-sd-info">
                    <div class="nh-sd-name">${esc(it.name)}</div>
                    <div class="nh-sd-meta">
                        <span class="nh-sd-price">${esc(it.price)}</span>
                        <span class="nh-sd-stock ${esc(it.stock_cls)}">${esc(it.stock_text)}</span>
                    </div>
                </div>
            </a>
        `).join('');
        html += `<a class="nh-sd-all" href="${baseUrl}products.php?keyword=${encodeURIComponent(q)}">Xem tất cả ${data.total} kết quả →</a>`;
        dropdown.innerHTML = html;
        dropdown.hidden = false;
        activeIdx = -1;
    }

    input.addEventListener('input', function () {
        const q = input.value.trim();
        clearTimeout(timer);
        if (!q) { hide(); return; }
        dropdown.innerHTML = '<div class="nh-sd-status">Đang tìm kiếm...</div>';
        dropdown.hidden = false;

        timer = setTimeout(async function () {
            if (controller) controller.abort();
            controller = new AbortController();
            try {
                const res = await fetch(`${baseUrl}search-suggest.php?q=${encodeURIComponent(q)}`, { signal: controller.signal });
                const data = await res.json();
                renderItems(data, q);
            } catch (e) {
                if (e.name !== 'AbortError') hide();
            }
        }, 280);
    });

    input.addEventListener('keydown', function (e) {
        if (dropdown.hidden) return;
        const links = dropdown.querySelectorAll('.nh-sd-item');
        if (!links.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIdx = (activeIdx + 1) % links.length;
            links.forEach((el, i) => el.classList.toggle('is-active', i === activeIdx));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIdx = (activeIdx - 1 + links.length) % links.length;
            links.forEach((el, i) => el.classList.toggle('is-active', i === activeIdx));
        } else if (e.key === 'Enter' && activeIdx >= 0) {
            e.preventDefault();
            links[activeIdx].click();
        } else if (e.key === 'Escape') {
            hide();
        }
    });

    document.addEventListener('click', function (e) {
        if (!form.contains(e.target)) hide();
    });
})();
</script>
