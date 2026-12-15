<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <h3>CHUYENNGHANH COMPUTER</h3>
                <p>
                    Website giới thiệu và kinh doanh linh kiện
                    máy tính phục vụ học tập, làm việc và giải trí.
                </p>
            </div>

            <div>
                <h4>Khám phá</h4>
                <div class="footer-links">
                    <a href="<?= app_url('index.php') ?>">Trang chủ</a>
                    <a href="<?= app_url('products.php') ?>">Sản phẩm</a>
                    <a href="<?= app_url('products.php') ?>">Danh mục</a>
                    <a href="<?= app_url('compare.php') ?>">So sánh sản phẩm</a>
                </div>
            </div>

            <div>
                <h4>Tài khoản</h4>
                <div class="footer-links">
                    <a href="<?= app_url('auth/login.php') ?>">Đăng nhập</a>
                    <a href="<?= app_url('auth/login.php?mode=register') ?>">Đăng ký</a>
                    <a href="<?= app_url('cart.php') ?>">Giỏ hàng</a>
                    <a href="<?= app_url('my-orders.php') ?>">Đơn hàng</a>
                </div>
            </div>

            <div>
                <h4>Thông tin</h4>
                <div class="footer-links">
                    <a href="<?= app_url('products.php') ?>">Chính sách mua hàng</a>
                    <a href="<?= app_url('products.php') ?>">Chính sách bảo hành</a>
                    <a href="<?= app_url('index.php') ?>">Liên hệ cửa hàng</a>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            &copy; <?= date('Y') ?> Chuyennghanh Computer.
            Website bán linh kiện máy tính.
        </div>
    </div>
</footer>

<?php include __DIR__ . '/support-widget.php'; ?>
