<?php
session_start();
require_once __DIR__ . "/../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

if (!empty($_SESSION["user_id"])) {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

/**
 * Tạo mật khẩu ngẫu nhiên an toàn (10 ký tự: chữ hoa, chữ thường, số, ký tự đặc biệt)
 */
function generate_secure_password(int $length = 10): string {
    $uppercase = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    $lowercase = 'abcdefghijkmnpqrstuvwxyz';
    $numbers   = '23456789';
    $special   = '@#$%&*';

    // Đảm bảo có đủ các loại ký tự
    $chars = [
        $uppercase[random_int(0, strlen($uppercase) - 1)],
        $lowercase[random_int(0, strlen($lowercase) - 1)],
        $numbers[random_int(0, strlen($numbers) - 1)],
        $special[random_int(0, strlen($special) - 1)],
    ];

    $allChars = $uppercase . $lowercase . $numbers . $special;
    for ($i = 4; $i < $length; $i++) {
        $chars[] = $allChars[random_int(0, strlen($allChars) - 1)];
    }

    shuffle($chars);
    return implode('', $chars);
}

$error = "";
$email = "";
$generatedPassword = "";
$accountUsername = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $emailInput = $_POST["email"] ?? "";
    $email = is_string($emailInput) ? trim($emailInput) : "";
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!is_string($csrfToken) || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } elseif ($email === "" || strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Vui lòng nhập địa chỉ email hợp lệ.";
    } else {
        try {
            $conn->beginTransaction();

            // 1. Kiểm tra tài khoản trong database
            $userStmt = $conn->prepare(
                "SELECT user_id, username, full_name, email, status
                 FROM users
                 WHERE email = ? AND status = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );
            $userStmt->execute([$email]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                $conn->commit();
                $error = "Không tìm thấy tài khoản hoạt động nào liên kết với email này.";
            } else {
                $userId = (int)$user["user_id"];
                $accountUsername = $user["username"];

                // 2. Tạo mật khẩu mới ngẫu nhiên và an toàn
                $newPassword = generate_secure_password(10);
                $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);

                // 3. Cập nhật trực tiếp mật khẩu mới vào bảng users
                $updateStmt = $conn->prepare(
                    "UPDATE users SET password = ? WHERE user_id = ? AND status = 'active'"
                );
                $updateStmt->execute([$newPasswordHash, $userId]);

                // 4. Xóa các token đặt lại cũ (nếu có)
                try {
                    $delStmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?");
                    $delStmt->execute([$userId]);
                } catch (Throwable $t) {
                    // Bỏ qua nếu bảng chưa dùng
                }

                $conn->commit();

                // Lưu lại mật khẩu để hiển thị cho người dùng sao chép
                $generatedPassword = $newPassword;

                // Tái tạo CSRF token mới
                $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
            }
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            error_log("Lỗi tạo mật khẩu mới: " . $ex->getMessage());
            $error = "Có lỗi xảy ra trong quá trình cấp lại mật khẩu. Vui lòng thử lại.";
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
    <title>Cấp lại mật khẩu | Computer Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= filemtime(__DIR__ . '/../assets/css/auth.css') ?>">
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
<?php require __DIR__ . '/../includes/footer.php'; ?>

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
