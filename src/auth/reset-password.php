<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';



if (!empty($_SESSION["user_id"])) {
    header("Location: ../index.php");
    exit;
}

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$token = $_SERVER["REQUEST_METHOD"] === "POST"
    ? ($_POST["token"] ?? "")
    : ($_GET["token"] ?? "");
$error = "";
$tokenValid = false;

if (!is_string($token) || !preg_match('/\A[a-f0-9]{64}\z/', $token)) {
    $token = "";
} else {
    $tokenHash = hash("sha256", $token);
    $check = $conn->prepare(
        "SELECT u.ma_nguoi_dung
         FROM ma_dat_lai_mat_khau pr
         JOIN nguoi_dung u ON u.ma_nguoi_dung = pr.ma_nguoi_dung
         WHERE pr.ma_bam_token = ? AND pr.ngay_het_han > NOW() AND u.trang_thai = 'active'
         LIMIT 1"
    );
    $check->execute([$tokenHash]);
    $tokenValid = (bool)$check->fetchColumn();
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_POST["csrf_token"] ?? "";
    $password = $_POST["password"] ?? "";
    $confirmPassword = $_POST["confirm_password"] ?? "";

    if (!is_string($csrfToken) || !hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } elseif (!$tokenValid) {
        $error = "Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.";
    } elseif (!is_string($password) || !is_string($confirmPassword)) {
        $error = "Thông tin mật khẩu không hợp lệ.";
    } elseif (strlen($password) < 8) {
        $error = "Mật khẩu phải có ít nhất 8 ký tự.";
    } elseif (strlen($password) > 72) {
        $error = "Mật khẩu không được dài quá 72 byte.";
    } elseif ($password !== $confirmPassword) {
        $error = "Mật khẩu xác nhận không khớp.";
    } else {
        try {
            $conn->beginTransaction();
            $lock = $conn->prepare(
                "SELECT u.ma_nguoi_dung
                 FROM ma_dat_lai_mat_khau pr
                 JOIN nguoi_dung u ON u.ma_nguoi_dung = pr.ma_nguoi_dung
                 WHERE pr.ma_bam_token = ? AND pr.ngay_het_han > NOW() AND u.trang_thai = 'active'
                 LIMIT 1
                 FOR UPDATE"
            );
            $lock->execute([$tokenHash]);
            $userId = $lock->fetchColumn();

            if (!$userId) {
                throw new RuntimeException("Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn. Hãy yêu cầu liên kết mới.");
            }

            $update = $conn->prepare(
                "UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ? AND trang_thai = 'active'"
            );
            $update->execute([password_hash($password, PASSWORD_DEFAULT), (int)$userId]);

            $delete = $conn->prepare(
                "DELETE FROM ma_dat_lai_mat_khau WHERE ma_nguoi_dung = ? AND ma_bam_token = ?"
            );
            $delete->execute([(int)$userId, $tokenHash]);

            if ($update->rowCount() !== 1 || $delete->rowCount() !== 1) {
                throw new RuntimeException("Không thể cập nhật mật khẩu. Vui lòng yêu cầu liên kết mới.");
            }

            $conn->commit();
            header("Location: login.php?reset=1");
            exit;
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            if ($ex instanceof RuntimeException) {
                $error = $ex->getMessage();
            } else {
                error_log("Password reset failed: " . $ex->getMessage());
                $error = "Không thể cập nhật mật khẩu lúc này. Vui lòng thử lại.";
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
    <meta name="referrer" content="no-referrer">
    <title>Đặt lại mật khẩu | Computer Store</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css?v=<?= filemtime(dirname(__DIR__) . '/assets/css/auth.css') ?>">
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
<?php require dirname(__DIR__) . '/includes/footer.php'; ?>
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
