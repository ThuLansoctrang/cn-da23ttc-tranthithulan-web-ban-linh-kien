<?php
$conn = \App\Core\Database::getConnection();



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


