<?php
$e = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$cssPath = dirname(__DIR__, 3) . '/assets/css/auth.css';
$cssVer = is_file($cssPath) ? filemtime($cssPath) : time();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#1261a8">
    <title>Đăng nhập / Đăng ký | Computer Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= $cssVer ?>">
    <style>
    .auth-divider {
        display: flex;
        align-items: center;
        gap: 12px;
        margin: 14px 0;
        color: #64748b;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .04em;
    }
    .auth-divider::before,
    .auth-divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: #e2e8f0;
    }
    .btn-google {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 10px;
        width: 100%;
        padding: 11px 16px;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        background: #ffffff;
        color: #1e293b;
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        cursor: pointer;
        box-sizing: border-box;
        transition: background-color .18s ease, border-color .18s ease, box-shadow .18s ease;
    }
    .btn-google:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        box-shadow: 0 2px 8px rgba(15, 23, 42, .06);
    }
    </style>
</head>
<body>
<main class="auth-container<?= $mode === 'register' ? ' active' : '' ?>" id="auth-container">
    <section class="form-box login" aria-labelledby="login-title">
        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="mode" value="login">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <p class="eyebrow">COMPUTER STORE</p>
            <h1 id="login-title">Chào mừng trở lại</h1>
            <p class="form-description">Đăng nhập để tiếp tục khám phá thế giới công nghệ.</p>

            <?php if ($success !== ''): ?>
                <div class="notice notice-success" role="status"><?= $e($success) ?></div>
            <?php endif; ?>
            <?php if ($error !== '' && $mode === 'login'): ?>
                <div class="notice notice-error" role="alert"><?= $e($error) ?></div>
            <?php endif; ?>

            <div class="field">
                <label for="login-username">Tên đăng nhập hoặc email</label>
                <input type="text" id="login-username" name="username" autocomplete="username"
                       maxlength="255" required value="<?= $e($mode === 'login' ? $username : '') ?>"
                       placeholder="Nhập tên đăng nhập hoặc email">
            </div>
            <div class="field">
                <label for="login-password">Mật khẩu</label>
                <div class="password-field">
                    <input type="password" id="login-password" name="password"
                           autocomplete="current-password" required placeholder="Nhập mật khẩu">
                    <button type="button" class="text-toggle" data-toggle="login-password">Hiện</button>
                </div>
            </div>
            <p class="forgot-link"><a href="forgot-password.php">Quên mật khẩu?</a></p>
            <button type="submit" class="btn-primary">Đăng nhập</button>
            <div class="auth-divider">HOẶC</div>
            <a href="google-login.php" class="btn-google">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.3 14.6 2.4 12 2.4 6.7 2.4 2.4 6.7 2.4 12s4.3 9.6 9.6 9.6c5.5 0 9.2-3.9 9.2-9.4 0-.6-.1-1.1-.2-1.6H12z"/>
                    <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6.6 12 6.6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.3 14.6 2.4 12 2.4 8.3 2.4 5.1 4.5 3.5 7.4z"/>
                    <path fill="#FBBC05" d="M12 21.6c2.5 0 4.7-.8 6.3-2.3l-2.9-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5C4.8 19.5 8.1 21.6 12 21.6z"/>
                    <path fill="#4285F4" d="M21.2 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.5c-.3 1.2-1 2.2-2.1 2.9l2.9 2.4c1.7-1.6 2.9-4 2.9-7.6z"/>
                </svg>
                Tiếp tục với Google
            </a>
            <p class="form-switch mobile-switch">Chưa có tài khoản? <button type="button" class="text-btn register-btn">Đăng ký</button></p>
        </form>
    </section>

    <section class="form-box register" aria-labelledby="register-title">
        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="mode" value="register">
            <input type="hidden" name="csrf_token" value="<?= $e($_SESSION['csrf_token'] ?? '') ?>">
            <p class="eyebrow">COMPUTER STORE</p>
            <h1 id="register-title">Tạo tài khoản</h1>
            <p class="form-description">Tham gia cùng Computer Store để mua sắm thuận tiện hơn.</p>

            <?php if ($error !== '' && $mode === 'register'): ?>
                <div class="notice notice-error" role="alert"><?= $e($error) ?></div>
            <?php endif; ?>

            <div class="field-row">
                <div class="field">
                    <label for="full_name">Họ và tên <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" maxlength="150"
                           autocomplete="name" required value="<?= $e($fullName) ?>" placeholder="Nguyễn Văn A">
                </div>
                <div class="field">
                    <label for="phone">Điện thoại <span class="optional">(tuỳ chọn)</span></label>
                    <input type="tel" id="phone" name="phone" maxlength="10" autocomplete="tel"
                           value="<?= $e($phone) ?>" placeholder="0912345678">
                </div>
            </div>
            <div class="field">
                <label for="register-username">Tên đăng nhập <span class="required">*</span></label>
                <input type="text" id="register-username" name="username" maxlength="100"
                       autocomplete="username" required value="<?= $e($mode === 'register' ? $username : '') ?>"
                       placeholder="nguyenvana123">
                <p class="field-hint">Tối thiểu 3 ký tự; dùng chữ, số, dấu gạch dưới hoặc gạch ngang.</p>
            </div>
            <div class="field">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" maxlength="255" autocomplete="email"
                       required value="<?= $e($email) ?>" placeholder="ban@example.com">
            </div>
            <div class="field">
                <label for="register-password">Mật khẩu <span class="required">*</span></label>
                <div class="password-field">
                    <input type="password" id="register-password" name="password"
                           minlength="8" maxlength="72" autocomplete="new-password"
                           required placeholder="Ít nhất 8 ký tự">
                    <button type="button" class="text-toggle" data-toggle="register-password">Hiện</button>
                </div>
                <div class="strength-track"><span id="strength-fill"></span></div>
                <p class="field-hint" id="strength-label" aria-live="polite">Mật khẩu nên có chữ hoa, chữ thường và số.</p>
            </div>
            <div class="field">
                <label for="confirm_password">Xác nhận mật khẩu <span class="required">*</span></label>
                <div class="password-field">
                    <input type="password" id="confirm_password" name="confirm_password"
                           minlength="8" maxlength="72" autocomplete="new-password"
                           required placeholder="Nhập lại mật khẩu">
                    <button type="button" class="text-toggle" data-toggle="confirm_password">Hiện</button>
                </div>
            </div>
            <button type="submit" class="btn-primary">Tạo tài khoản</button>
            <div class="auth-divider">HOẶC</div>
            <a href="google-login.php" class="btn-google">
                <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#EA4335" d="M12 10.2v3.9h5.5c-.2 1.3-1.5 3.8-5.5 3.8-3.3 0-6-2.7-6-6s2.7-6 6-6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.3 14.6 2.4 12 2.4 6.7 2.4 2.4 6.7 2.4 12s4.3 9.6 9.6 9.6c5.5 0 9.2-3.9 9.2-9.4 0-.6-.1-1.1-.2-1.6H12z"/>
                    <path fill="#34A853" d="M3.5 7.4l3.2 2.3C7.6 7.9 9.6 6.6 12 6.6c1.9 0 3.1.8 3.8 1.5l2.6-2.5C16.7 3.3 14.6 2.4 12 2.4 8.3 2.4 5.1 4.5 3.5 7.4z"/>
                    <path fill="#FBBC05" d="M12 21.6c2.5 0 4.7-.8 6.3-2.3l-2.9-2.4c-.8.6-1.9 1-3.4 1-2.6 0-4.8-1.7-5.6-4.1l-3.2 2.5C4.8 19.5 8.1 21.6 12 21.6z"/>
                    <path fill="#4285F4" d="M21.2 12.2c0-.6-.1-1.1-.2-1.6H12v3.9h5.5c-.3 1.2-1 2.2-2.1 2.9l2.9 2.4c1.7-1.6 2.9-4 2.9-7.6z"/>
                </svg>
                Tiếp tục với Google
            </a>
            <p class="form-switch mobile-switch">Đã có tài khoản? <button type="button" class="text-btn login-btn">Đăng nhập</button></p>
        </form>
    </section>

    <div class="toggle-box">
        <section class="toggle-panel toggle-left" aria-label="Chào mừng">
            <a class="store-mark" href="../index.php" aria-label="Computer Store - Trang chủ">
                <span class="brand-mark" aria-hidden="true">CS</span> COMPUTER STORE
            </a>
            <div>
                <h2>Công nghệ cho mọi hành trình</h2>
                <p>Đăng nhập để tiếp tục mua sắm và khám phá các sản phẩm dành riêng cho bạn.</p>
            </div>
            <div class="panel-action">
                <span>Chưa có tài khoản?</span>
                <button type="button" class="btn-secondary register-btn">Đăng ký</button>
            </div>
        </section>
        <section class="toggle-panel toggle-right" aria-label="Tạo tài khoản">
            <a class="store-mark" href="../index.php" aria-label="Computer Store - Trang chủ">
                <span class="brand-mark" aria-hidden="true">CS</span> COMPUTER STORE
            </a>
            <div>
                <h2>Bắt đầu hành trình của bạn</h2>
                <p>Tạo tài khoản để có trải nghiệm mua sắm công nghệ thuận tiện hơn.</p>
            </div>
            <div class="panel-action">
                <span>Đã có tài khoản?</span>
                <button type="button" class="btn-secondary login-btn">Đăng nhập</button>
            </div>
        </section>
    </div>
</main>

<script>
const authContainer = document.getElementById("auth-container");
const loginForm = document.querySelector(".form-box.login form");
const registerForm = document.querySelector(".form-box.register form");
function setAuthMode(register) {
    authContainer.classList.toggle("active", register);
    loginForm.querySelectorAll("input, button").forEach(function (control) {
        control.disabled = register;
    });
    registerForm.querySelectorAll("input, button").forEach(function (control) {
        control.disabled = !register;
    });
}
setAuthMode(authContainer.classList.contains("active"));
document.querySelectorAll(".register-btn").forEach(function (button) {
    button.addEventListener("click", function () {
        setAuthMode(true);
        history.replaceState(null, "", "login.php?mode=register");
    });
});
document.querySelectorAll(".login-btn").forEach(function (button) {
    button.addEventListener("click", function () {
        setAuthMode(false);
        history.replaceState(null, "", "login.php");
    });
});
document.querySelectorAll("[data-toggle]").forEach(function (button) {
    button.addEventListener("click", function () {
        const input = document.getElementById(button.dataset.toggle);
        const show = input.type === "password";
        input.type = show ? "text" : "password";
        button.textContent = show ? "Ẩn" : "Hiện";
        input.focus();
    });
});
const passwordInput = document.getElementById("register-password");
const strengthFill = document.getElementById("strength-fill");
const strengthLabel = document.getElementById("strength-label");
passwordInput.addEventListener("input", function () {
    const value = passwordInput.value;
    let score = 0;
    if (value.length >= 8) score++;
    if (value.length >= 12) score++;
    if (/[A-Z]/.test(value)) score++;
    if (/[a-z]/.test(value)) score++;
    if (/[0-9]/.test(value)) score++;
    if (/[^A-Za-z0-9]/.test(value)) score++;
    const levels = [
        { width: "0%", color: "#cbd5e1", label: "Nhập mật khẩu để kiểm tra độ mạnh." },
        { width: "20%", color: "#dc2626", label: "Rất yếu" },
        { width: "40%", color: "#ea580c", label: "Yếu" },
        { width: "60%", color: "#ca8a04", label: "Trung bình" },
        { width: "80%", color: "#16a34a", label: "Mạnh" },
        { width: "100%", color: "#15803d", label: "Rất mạnh" }
    ];
    const level = value.length === 0 ? levels[0] : levels[Math.min(score, 5)];
    strengthFill.style.width = level.width;
    strengthFill.style.backgroundColor = level.color;
    strengthLabel.textContent = level.label;
    strengthLabel.style.color = level.color;
});
</script>
</body>
</html>
