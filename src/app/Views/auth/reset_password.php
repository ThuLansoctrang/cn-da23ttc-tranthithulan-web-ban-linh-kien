<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1261a8">
    <meta name="referrer" content="no-referrer">
    <title>Đặt lại mật khẩu | Computer Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/css/auth.css') ?>">
</head>
<body>
<main class="recovery-page">
    <section class="recovery-card" aria-labelledby="recovery-title">
        <p class="eyebrow">COMPUTER STORE</p>
        <h1 id="recovery-title">Tạo mật khẩu mới</h1>
        <p class="form-description">Mật khẩu mới cần có ít nhất 8 ký tự.</p>

        <?php if ($error !== ""): ?>
            <div class="notice notice-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($tokenValid): ?>
            <form method="POST" action="reset-password.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <input type="hidden" name="token" value="<?= e($token) ?>">
                <div class="field">
                    <label for="password">Mật khẩu mới</label>
                    <div class="password-field">
                        <input type="password" id="password" name="password" minlength="8"
                               maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="text-toggle" data-toggle="password">Hiện</button>
                    </div>
                </div>
                <div class="field">
                    <label for="confirm_password">Xác nhận mật khẩu</label>
                    <div class="password-field">
                        <input type="password" id="confirm_password" name="confirm_password"
                               minlength="8" maxlength="72" autocomplete="new-password" required>
                        <button type="button" class="text-toggle" data-toggle="confirm_password">Hiện</button>
                    </div>
                </div>
                <button type="submit" class="btn-primary">Cập nhật mật khẩu</button>
            </form>
        <?php elseif ($error === ""): ?>
            <div class="notice notice-error" role="alert">
                Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.
            </div>
        <?php endif; ?>

        <a class="recovery-back" href="forgot-password.php">Yêu cầu liên kết mới</a>
        <br>
        <a class="btn-back" href="login.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại đăng nhập</a>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>
<script>
document.querySelectorAll("[data-toggle]").forEach(function (button) {
    button.addEventListener("click", function () {
        const input = document.getElementById(button.dataset.toggle);
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.textContent = show ? "Ẩn" : "Hiện";
        input.focus();
    });
});
</script>
</body>
</html>
