<?php
$conn = \App\Core\Database::getConnection();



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
                "SELECT ma_nguoi_dung AS user_id, ten_dang_nhap AS username, ho_ten AS full_name, email, trang_thai AS status
                 FROM nguoi_dung
                 WHERE email = ? AND trang_thai = 'active'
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

                // 3. Cập nhật trực tiếp mật khẩu mới vào bảng nguoi_dung
                $updateStmt = $conn->prepare(
                    "UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ? AND trang_thai = 'active'"
                );
                $updateStmt->execute([$newPasswordHash, $userId]);

                // 4. Xóa các token đặt lại cũ (nếu có)
                try {
                    $delStmt = $conn->prepare("DELETE FROM ma_dat_lai_mat_khau WHERE ma_nguoi_dung = ?");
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


