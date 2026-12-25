<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/mailer.php';

if (!empty($_SESSION["user_id"])) {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";
$email = "";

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
            $userStmt = $conn->prepare(
                "SELECT ma_nguoi_dung AS user_id, ho_ten AS full_name, email
                 FROM nguoi_dung
                 WHERE email = ? AND trang_thai = 'active'
                 LIMIT 1"
            );
            $userStmt->execute([$email]);
            $user = $userStmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                $userId = (int)$user["user_id"];
                $tableExists = (bool)$conn->query("SHOW TABLES LIKE 'ma_dat_lai_mat_khau'")->fetchColumn();
                if ($tableExists) {
                    $rawToken = bin2hex(random_bytes(32));
                    $tokenHash = hash("sha256", $rawToken);

                    $conn->prepare("DELETE FROM ma_dat_lai_mat_khau WHERE ma_nguoi_dung = ?")->execute([$userId]);
                    $conn->prepare(
                        "INSERT INTO ma_dat_lai_mat_khau (ma_nguoi_dung, ma_bam_token, ngay_het_han) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 1 HOUR))"
                    )->execute([$userId, $tokenHash]);

                    $resetUrl = get_site_base_url() . '/auth/reset-password.php?token=' . urlencode($rawToken);
                    $mailErr = null;
                    send_password_reset_email($user["email"], (string)$user["full_name"], $resetUrl, $mailErr);
                } else {
                    log_mail_event('WARN', 'Password reset table ma_dat_lai_mat_khau does not exist', $email);
                }
            }

            // Luôn trả thông báo chung để tránh lộ sự tồn tại của email và tuyệt đối không hiển thị mật khẩu trực tiếp
            $success = "Nếu địa chỉ email tồn tại và đang hoạt động trong hệ thống, liên kết đặt lại mật khẩu (hiệu lực 1 giờ) đã được gửi tới hộp thư của bạn.";
            $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
        } catch (Throwable $ex) {
            error_log("Password reset request error: " . $ex->getMessage());
            $error = "Không thể xử lý yêu cầu lúc này. Vui lòng thử lại sau.";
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
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/auth.css') ?>">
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

        <?php if ($success !== ""): ?>
            <div class="notice notice-success" role="status"><?= e($success) ?></div>
        <?php else: ?>
            <p class="form-description">Nhập địa chỉ email đã đăng ký để nhận liên kết đặt lại mật khẩu an toàn qua email.</p>

            <?php if ($error !== ""): ?>
                <div class="notice notice-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="forgot-password.php">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                <div class="field">
                    <label for="email">Email đã đăng ký</label>
                    <input type="email" id="email" name="email" autocomplete="email"
                           maxlength="255" required value="<?= e($email) ?>"
                           placeholder="ví dụ: example@gmail.com">
                </div>
                <button type="submit" class="btn-primary">Gửi liên kết đặt lại mật khẩu</button>
            </form>
        <?php endif; ?>

        <a class="btn-back" href="login.php"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại đăng nhập</a>
    </section>
</main>
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>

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
