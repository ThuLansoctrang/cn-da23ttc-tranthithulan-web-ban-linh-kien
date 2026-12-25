<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1261a8">
    <title>Cấp lại mật khẩu | Computer Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/css/auth.css') ?>">
    <style>
        .password-result-box {
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 12px;
            padding: 20px;
            margin: 18px 0;
            text-align: center;
        }
        .password-display-wrapper {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #ffffff;
            border: 2px dashed #16a34a;
            border-radius: 8px;
            padding: 10px 14px;
            margin: 14px 0;
            gap: 10px;
        }
        .password-code {
            font-family: Consolas, Monaco, "Courier New", monospace;
            font-size: 20px;
            font-weight: 700;
            color: #15803d;
            letter-spacing: 1.5px;
            word-break: break-all;
        }
        .btn-copy {
            background: #16a34a;
            color: #ffffff;
            border: none;
            padding: 8px 14px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            white-space: nowrap;
            transition: background 0.2s ease;
        }
        .btn-copy:hover {
            background: #15803d;
        }
        .password-alert-note {
            font-size: 13px;
            color: #475569;
            line-height: 1.5;
            margin-top: 10px;
            text-align: left;
        }
        .btn-login-now {
            display: block;
            width: 100%;
            background: #1261a8;
            color: #ffffff !important;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            font-weight: 600;
            text-decoration: none;
            margin-top: 14px;
        }
        .btn-login-now:hover {
            background: #0c4d8c;
        }
    </style>
<style>
main section form { display: flex; flex-direction: column; gap: 14px; margin-bottom: 14px; }
main section .btn-primary { width: 100%; }
main section a[href*="login.php"] { display: inline-flex; align-items: center; gap: 6px; width: fit-content; margin-top: 0; }
</style>
</head>
<body>
<main class="recovery-page">
    <section class="recovery-card" aria-labelledby="recovery-title">
        <p class="eyebrow">COMPUTER STORE</p>
        <h1 id="recovery-title">Quên mật khẩu?</h1>

        <?php if ($generatedPassword !== ""): ?>
            <div class="password-result-box">
                <div style="font-size: 15px; font-weight: 600; color: #166534; margin-bottom: 6px;">
                    ✓ Cấp lại mật khẩu thành công!
                </div>
                <div style="font-size: 13px; color: #374151;">
                    Tài khoản: <strong><?= e($accountUsername) ?></strong> (<?= e($email) ?>)
                </div>

                <div class="password-display-wrapper">
                    <span class="password-code" id="newPass"><?= e($generatedPassword) ?></span>
                    <button type="button" class="btn-copy" id="btnCopy" onclick="copyPassword()">Sao chép</button>
                </div>

                <div class="password-alert-note">
                    • <strong>Lưu ý:</strong> Vui lòng sao chép mật khẩu mới này để đăng nhập ngay.<br>
                    • Sau khi đăng nhập, bạn có thể vào phần <strong>Cài đặt tài khoản</strong> để đổi lại mật khẩu cá nhân theo ý muốn.
                </div>

                <a href="login.php?username=<?= urlencode($accountUsername) ?>" class="btn-login-now">Đăng nhập ngay →</a>
            </div>
        <?php else: ?>
            <p class="form-description">Nhập email tài khoản của bạn để nhận ngay mật khẩu mới ngẫu nhiên an toàn.</p>

            <?php if ($error !== ""): ?>
                <div class="notice notice-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="forgot-password.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <div class="field">
                    <label for="email">Email đã đăng ký</label>
                    <input type="email" id="email" name="email" autocomplete="email"
                           maxlength="255" required value="<?= e($email) ?>"
                           placeholder="ví dụ: lan288005@gmail.com">
                </div>
                <button type="submit" class="btn-primary">Tạo mật khẩu mới</button>
            </form>
        <?php endif; ?>

        <a class="btn-back" href="login.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại đăng nhập</a>
    </section>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>

<script>
function copyPassword() {
    const text = document.getElementById("newPass").innerText.trim();
    navigator.clipboard.writeText(text).then(function() {
        const btn = document.getElementById("btnCopy");
        btn.innerText = "Đã sao chép! ✓";
        btn.style.background = "#059669";
        setTimeout(function() {
            btn.innerText = "Sao chép";
            btn.style.background = "#16a34a";
        }, 3000);
    }).catch(function() {
        alert("Không thể tự động sao chép, vui lòng bôi đen mật khẩu và nhấn Ctrl+C.");
    });
}
</script>
</body>
</html>
