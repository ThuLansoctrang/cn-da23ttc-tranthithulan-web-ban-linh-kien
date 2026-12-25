<?php
// Hàm dùng chung toàn dự án
if (!function_exists('e')) {
    function e($v) {
        return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
    }
}
if (!function_exists('formatPrice')) {
    function formatPrice($price) {
        return number_format((float)$price, 0, ',', '.') . ' đ';
    }
}
if (!function_exists('statusLabel')) {
    function statusLabel($s) {
        return [
            'pending'   => 'Chờ xác nhận',
            'confirmed' => 'Đã xác nhận',
            'shipping'  => 'Đang giao',
            'completed' => 'Hoàn thành',
            'cancelled' => 'Đã hủy',
        ][$s] ?? $s;
    }
}

$baseUrl = app_url();

$cartCount = 0;
if (!empty($_SESSION['user_id'])) {
    try {
        $cartStmt = $conn->prepare(
            "SELECT COALESCE(SUM(ci.so_luong),0)
             FROM gio_hang c
             JOIN chi_tiet_gio_hang ci ON ci.ma_gio_hang = c.ma_gio_hang
             WHERE c.ma_nguoi_dung = ? AND c.trang_thai = 'active'"
        );
        $cartStmt->execute([$_SESSION['user_id']]);
        $cartCount = (int)$cartStmt->fetchColumn();
    } catch (\Throwable $e) {}
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Computer Store') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link href="<?= $baseUrl ?>assets/css/main.css" rel="stylesheet">
</head>
<body>

<header class="site-header">
    <div class="header-top">
        <div class="container">
            <span><i class="fa-solid fa-phone"></i> Hỗ trợ: 1800-xxxx</span>
            <span>Giao hàng toàn quốc · Thanh toán khi nhận hàng</span>
        </div>
    </div>

    <div class="header-main">
        <div class="container header-main-inner">

            <a href="<?= $baseUrl ?>index.php" class="site-logo">
                <i class="fa-solid fa-microchip"></i>
                <span>TECH<strong>STORE</strong></span>
            </a>

            <form action="<?= $baseUrl ?>products.php" method="GET" class="header-search">
                <input type="text" name="q"
                       value="<?= e($_GET['q'] ?? '') ?>"
                       placeholder="Tìm CPU, RAM, VGA, SSD...">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i></button>
            </form>

            <div class="header-actions">
                <?php if (!empty($_SESSION['user_id'])): ?>
                    <a href="<?= $baseUrl ?>my-orders.php" class="header-action-btn">
                        <i class="fa-regular fa-user"></i>
                        <span><?= e($_SESSION['full_name'] ?? 'Tài khoản') ?></span>
                    </a>
                <?php else: ?>
                    <a href="<?= $baseUrl ?>auth/login.php" class="header-action-btn">
                        <i class="fa-regular fa-user"></i>
                        <span>Đăng nhập</span>
                    </a>
                <?php endif; ?>

                <a href="<?= $baseUrl ?>cart.php" class="header-action-btn cart-btn">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <?php if ($cartCount > 0): ?>
                        <span class="cart-badge"><?= $cartCount ?></span>
                    <?php endif; ?>
                    <span>Giỏ hàng</span>
                </a>
            </div>

        </div>
    </div>

    <nav class="header-nav">
        <div class="container">
            <a href="<?= $baseUrl ?>products.php?cat=1">CPU</a>
            <a href="<?= $baseUrl ?>products.php?cat=2">RAM</a>
            <a href="<?= $baseUrl ?>products.php?cat=3">VGA</a>
            <a href="<?= $baseUrl ?>products.php?cat=4">SSD / HDD</a>
            <a href="<?= $baseUrl ?>products.php?cat=5">Mainboard</a>
            <a href="<?= $baseUrl ?>products.php?cat=6">Nguồn</a>
            <a href="<?= $baseUrl ?>products.php">Tất cả sản phẩm</a>
        </div>
    </nav>
</header>

<main class="site-main">
