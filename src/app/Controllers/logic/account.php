<?php
$conn = \App\Core\Database::getConnection();



function formatAccPrice($price): string {
    return number_format((float)$price, 0, ",", ".") . " đ";
}

if (empty($_SESSION["user_id"])) {
    $_SESSION["redirect_after_login"] = "account.php";
    header("Location: auth/login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
$profileError = "";
$profileSuccess = "";
$pwError = "";
$pwSuccess = "";
$action = "";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_POST["csrf_token"] ?? "";
    $action = $_POST["action"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $profileError = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } elseif ($action === "update_profile") {
        $fullName = trim($_POST["full_name"] ?? "");
        $email = trim($_POST["email"] ?? "");
        $phone = trim($_POST["phone"] ?? "");

        if ($fullName === "" || $email === "") {
            $profileError = "Họ tên và email là thông tin bắt buộc.";
        } elseif (mb_strlen($fullName) > 150 || mb_strlen($email) > 255 || mb_strlen($phone) > 30) {
            $profileError = "Thông tin nhập vào quá dài.";
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $profileError = "Địa chỉ email không hợp lệ.";
        } elseif ($phone !== "" && !preg_match('/^[0-9+\s().-]{9,20}$/', $phone)) {
            $profileError = "Số điện thoại không hợp lệ.";
        } else {
            try {
                $check = $conn->prepare("SELECT ma_nguoi_dung FROM nguoi_dung WHERE email = ? AND ma_nguoi_dung <> ? LIMIT 1");
                $check->execute([$email, $userId]);
                if ($check->fetch()) {
                    $profileError = "Email này đã được sử dụng bởi tài khoản khác.";
                } else {
                    $update = $conn->prepare("UPDATE nguoi_dung SET ho_ten = ?, email = ?, so_dien_thoai = ? WHERE ma_nguoi_dung = ?");
                    $update->execute([$fullName, $email, $phone !== "" ? $phone : null, $userId]);
                    $_SESSION["full_name"] = $fullName;
                    $profileSuccess = "Cập nhật thông tin cá nhân thành công.";
                }
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $profileError = "Không thể cập nhật thông tin. Vui lòng thử lại.";
            }
        }
    } elseif ($action === "change_password") {
        $currentPassword = $_POST["current_password"] ?? "";
        $newPassword = $_POST["new_password"] ?? "";
        $confirmPassword = $_POST["confirm_password"] ?? "";

        if ($currentPassword === "" || $newPassword === "" || $confirmPassword === "") {
            $pwError = "Vui lòng nhập đầy đủ mật khẩu hiện tại, mật khẩu mới và xác nhận mật khẩu.";
        } elseif (strlen($newPassword) < 8) {
            $pwError = "Mật khẩu mới phải có ít nhất 8 ký tự.";
        } elseif (strlen($newPassword) > 72) {
            $pwError = "Mật khẩu mới không được dài quá 72 ký tự.";
        } elseif (!preg_match('/[A-Z]/', $newPassword) || !preg_match('/[a-z]/', $newPassword) || !preg_match('/[0-9]/', $newPassword)) {
            $pwError = "Mật khẩu mới phải bao gồm chữ hoa, chữ thường và ít nhất một chữ số.";
        } elseif ($newPassword !== $confirmPassword) {
            $pwError = "Mật khẩu xác nhận không khớp với mật khẩu mới.";
        } else {
            try {
                $pwStmt = $conn->prepare("SELECT mat_khau FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
                $pwStmt->execute([$userId]);
                $storedHash = (string)$pwStmt->fetchColumn();
                if ($storedHash === "" || !password_verify($currentPassword, $storedHash)) {
                    $pwError = "Mật khẩu hiện tại không chính xác.";
                } else {
                    $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
                    $updatePw = $conn->prepare("UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ?");
                    $updatePw->execute([$newHash, $userId]);
                    $pwSuccess = "Đổi mật khẩu thành công! Hãy ghi nhớ mật khẩu mới của bạn.";
                }
            } catch (PDOException $ex) {
                error_log($ex->getMessage());
                $pwError = "Có lỗi xảy ra khi đổi mật khẩu. Vui lòng thử lại.";
            }
        }
    } elseif (isset($_POST["logout"])) {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), "", time() - 42000, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);
        }
        session_destroy();
        header("Location: index.php");
        exit;
    }
}

$stmt = $conn->prepare("SELECT ma_nguoi_dung AS user_id, ho_ten AS full_name, ten_dang_nhap AS username, email, so_dien_thoai AS phone, vai_tro AS role, trang_thai AS status, ngay_tao AS created_at FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
$stmt->execute([$userId]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$user) {
    header("Location: auth/logout.php");
    exit;
}

$recentOrdersStmt = $conn->prepare(
    "SELECT o.ma_don_hang AS order_id, o.ngay_dat_hang AS order_date, o.tong_tien AS total_amount, o.trang_thai AS status,
            (SELECT COUNT(*) FROM chi_tiet_don_hang od WHERE od.ma_don_hang = o.ma_don_hang) AS item_count,
            (SELECT p.ten_san_pham FROM chi_tiet_don_hang od JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham WHERE od.ma_don_hang = o.ma_don_hang ORDER BY od.ma_chi_tiet_don_hang ASC LIMIT 1) AS first_product_name,
            (SELECT pi.duong_dan_anh FROM chi_tiet_don_hang od JOIN hinh_anh_san_pham pi ON pi.ma_san_pham = od.ma_san_pham WHERE od.ma_don_hang = o.ma_don_hang ORDER BY od.ma_chi_tiet_don_hang ASC, pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS first_product_image
     FROM don_hang o
     WHERE o.ma_nguoi_dung = ?
       AND EXISTS (SELECT 1 FROM chi_tiet_don_hang od JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham WHERE od.ma_don_hang = o.ma_don_hang)
     ORDER BY o.ma_don_hang DESC
     LIMIT 3"
);
$recentOrdersStmt->execute([$userId]);
$recentOrders = $recentOrdersStmt->fetchAll(PDO::FETCH_ASSOC);

$activeTab = (($_GET["tab"] ?? "") === "profile" || $action === "update_profile" || $action === "change_password") ? "profile" : "overview";

$statusMap = [
    "pending"    => ["Chờ xác nhận", "order-status-badge--pending"],
    "confirmed"  => ["Đang chuẩn bị hàng", "order-status-badge--confirmed"],
    "preparing"  => ["Đang chuẩn bị hàng", "order-status-badge--preparing"],
    "processing" => ["Đang chuẩn bị hàng", "order-status-badge--processing"],
    "shipping"   => ["Đang giao hàng", "order-status-badge--shipping"],
    "completed"  => ["Đã giao", "order-status-badge--completed"],
    "delivered"  => ["Đã giao", "order-status-badge--delivered"],
    "cancelled"  => ["Đã hủy", "order-status-badge--cancelled"],
    "failed"     => ["Thất bại", "order-status-badge--failed"],
];

$currentPage = basename($_SERVER["SCRIPT_NAME"]);
$pageTitle = "Tài khoản của tôi - Computer Store";
?>


