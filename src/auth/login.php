<?php
session_start();
require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if (!empty($_SESSION["user_id"])) {
    $landingPage = [
        "admin" => "../admin/index.php",
        "manager" => "../manager/index.php",
    ][$_SESSION["role"] ?? ""] ?? "../index.php";
    header("Location: " . $landingPage);
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$mode = $_POST["mode"] ?? $_GET["mode"] ?? "login";
if (!in_array($mode, ["login", "register"], true)) {
    $mode = "login";
}

$error = "";
$username = "";
$fullName = "";
$email = "";
$phone = "";
$success = isset($_GET["registered"])
    ? "Tài khoản đã được tạo thành công. Hãy đăng nhập."
    : (isset($_GET["reset"]) ? "Mật khẩu đã được cập nhật. Bạn có thể đăng nhập." : "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!is_string($csrfToken) || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } else {
        if ($mode === "register") {
            $fullName = trim($_POST["full_name"] ?? "");
            $username = trim($_POST["username"] ?? "");
            $email = trim($_POST["email"] ?? "");
            $phone = trim($_POST["phone"] ?? "");
            $password = $_POST["password"] ?? "";
            $confirmPassword = $_POST["confirm_password"] ?? "";

            if ($fullName === "" || $username === "" || $email === "" || $password === "" || $confirmPassword === "") {
                $error = "Vui lòng điền đầy đủ các thông tin bắt buộc.";
            } elseif (mb_strlen($fullName) > 150 || mb_strlen($username) > 100 || mb_strlen($email) > 255 || mb_strlen($phone) > 30) {
                $error = "Một hoặc nhiều thông tin vượt quá độ dài cho phép.";
            } elseif (!preg_match('/^[\p{L}\p{N}_-]{3,100}$/u', $username)) {
                $error = "Tên đăng nhập cần có ít nhất 3 ký tự, chỉ gồm chữ, số, dấu gạch dưới hoặc gạch ngang.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Địa chỉ email không hợp lệ.";
            } elseif ($phone !== "" && !preg_match('/^[0-9]{10}$/', $phone)) {
                $error = "Số điện thoại phải gồm đúng 10 chữ số.";
            } elseif (strlen($password) < 8) {
                $error = "Mật khẩu phải có ít nhất 8 ký tự.";
            } elseif (strlen($password) > 72) {
                $error = "Mật khẩu không được dài quá 72 byte.";
            } elseif ($password !== $confirmPassword) {
                $error = "Mật khẩu xác nhận không khớp.";
            } else {
                try {
                    $check = $conn->prepare(
                        "SELECT user_id FROM users WHERE username = ? OR email = ? LIMIT 1"
                    );
                    $check->execute([$username, $email]);

                    if ($check->fetch(PDO::FETCH_ASSOC)) {
                        $error = "Tên đăng nhập hoặc email đã được sử dụng.";
                    } else {
                        $insert = $conn->prepare(
                            "INSERT INTO users
                                (full_name, username, email, password, phone, role, status)
                             VALUES (?, ?, ?, ?, ?, 'customer', 'active')"
                        );
                        $insert->execute([
                            $fullName,
                            $username,
                            $email,
                            password_hash($password, PASSWORD_DEFAULT),
                            $phone !== "" ? $phone : null,
                        ]);
                        header("Location: login.php?registered=1");
                        exit;
                    }
                } catch (PDOException $ex) {
                    error_log($ex->getMessage());
                    $error = $ex->getCode() === "23000"
                        ? "Tên đăng nhập hoặc email đã được sử dụng."
                        : "Không thể tạo tài khoản lúc này. Vui lòng thử lại.";
                }
            }
        } else {
            $username = trim($_POST["username"] ?? "");
            $password = $_POST["password"] ?? "";

            if ($username === "" || $password === "") {
                $error = "Vui lòng nhập tên đăng nhập hoặc email và mật khẩu.";
            } else {
                try {
                    $stmt = $conn->prepare(
                        "SELECT user_id, full_name, username, email, password, role, status
                         FROM users
                         WHERE username = ? OR email = ?
                         LIMIT 1"
                    );
                    $stmt->execute([$username, $username]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$user || !password_verify($password, $user["password"])) {
                        $error = "Tên đăng nhập hoặc mật khẩu không chính xác.";
                    } elseif ($user["status"] !== "active") {
                        $error = "Tài khoản của bạn hiện không hoạt động.";
                    } else {
                        session_regenerate_id(true);
                        $_SESSION["user_id"] = (int)$user["user_id"];
                        $_SESSION["full_name"] = $user["full_name"];
                        $_SESSION["username"] = $user["username"];
                        $_SESSION["role"] = $user["role"];
                        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));

                        if ($user["role"] === "admin") {
                            header("Location: ../admin/index.php");
                            exit;
                        }
                        if ($user["role"] === "manager") {
                            header("Location: ../manager/index.php");
                            exit;
                        }

                        $redirect = $_SESSION["redirect_after_login"] ?? "home";
                        unset($_SESSION["redirect_after_login"]);

                        $allowedRedirects = [
                            "cart.php"     => "../cart.php",
                            "checkout.php" => "../checkout.php",
                            "home"         => "../index.php",
                        ];

                        header("Location: " . ($allowedRedirects[$redirect] ?? "../index.php"));
                        exit;
                    }
                } catch (PDOException $ex) {
                    error_log($ex->getMessage());
                    $error = "Không thể đăng nhập lúc này. Vui lòng thử lại.";
                }
            }
        }
    }
}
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
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= filemtime(__DIR__ . '/../assets/css/auth.css') ?>">
</head>
<body>
<main class="auth-container<?= $mode === "register" ? " active" : "" ?>" id="auth-container">
    <section class="form-box login" aria-labelledby="login-title">
        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="mode" value="login">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
            <p class="eyebrow">COMPUTER STORE</p>
            <h1 id="login-title">Chào mừng trở lại</h1>
            <p class="form-description">Đăng nhập để tiếp tục khám phá thế giới công nghệ.</p>

            <?php if ($success !== ""): ?>
                <div class="notice notice-success" role="status"><?= e($success) ?></div>
            <?php endif; ?>
            <?php if ($error !== "" && $mode === "login"): ?>
                <div class="notice notice-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="field">
                <label for="login-username">Tên đăng nhập hoặc email</label>
                <input type="text" id="login-username" name="username" autocomplete="username"
                       maxlength="255" required value="<?= e($mode === "login" ? $username : "") ?>"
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
            <p class="form-switch mobile-switch">Chưa có tài khoản? <button type="button" class="text-btn register-btn">Đăng ký</button></p>
        </form>
    </section>

    <section class="form-box register" aria-labelledby="register-title">
        <form method="POST" action="login.php" novalidate>
            <input type="hidden" name="mode" value="register">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
            <p class="eyebrow">COMPUTER STORE</p>
            <h1 id="register-title">Tạo tài khoản</h1>
            <p class="form-description">Tham gia cùng Computer Store để mua sắm thuận tiện hơn.</p>

            <?php if ($error !== "" && $mode === "register"): ?>
                <div class="notice notice-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <div class="field-row">
                <div class="field">
                    <label for="full_name">Họ và tên <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" maxlength="150"
                           autocomplete="name" required value="<?= e($fullName) ?>" placeholder="Nguyễn Văn A">
                </div>
                <div class="field">
                    <label for="phone">Điện thoại <span class="optional">(tuỳ chọn)</span></label>
                    <input type="tel" id="phone" name="phone" maxlength="10" autocomplete="tel"
                           value="<?= e($phone) ?>" placeholder="0912345678">
                </div>
            </div>
            <div class="field">
                <label for="register-username">Tên đăng nhập <span class="required">*</span></label>
                <input type="text" id="register-username" name="username" maxlength="100"
                       autocomplete="username" required value="<?= e($mode === "register" ? $username : "") ?>"
                       placeholder="nguyenvana123">
                <p class="field-hint">Tối thiểu 3 ký tự; dùng chữ, số, dấu gạch dưới hoặc gạch ngang.</p>
            </div>
            <div class="field">
                <label for="email">Email <span class="required">*</span></label>
                <input type="email" id="email" name="email" maxlength="255" autocomplete="email"
                       required value="<?= e($email) ?>" placeholder="ban@example.com">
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
