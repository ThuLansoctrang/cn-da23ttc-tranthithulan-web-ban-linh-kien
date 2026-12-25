<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/database.php';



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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <style>
        .acc-page { background: #F5F7FB; min-height: 72vh; padding: 28px 0 64px; font-family: 'Be Vietnam Pro', sans-serif; }
        .acc-container { width: min(1320px, calc(100% - 32px)); margin: 0 auto; }
        .acc-breadcrumb { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #64748B; margin-bottom: 12px; }
        .acc-breadcrumb a:hover { color: #2563EB; }
        .acc-head { margin-bottom: 24px; }
        .acc-head h1 { margin: 0 0 6px; font-size: 26px; font-weight: 800; color: #172554; }
        .acc-head p { margin: 0; font-size: 14px; color: #64748B; }
        .acc-layout { display: grid; grid-template-columns: minmax(250px, 25%) 1fr; gap: 24px; align-items: start; }
        .acc-card { background: #FFFFFF; border: 1px solid #E2E8F0; border-radius: 14px; box-shadow: 0 2px 12px rgba(15, 23, 42, .04); }
        .acc-sidebar { padding: 20px 16px; }
        .acc-user { display: flex; align-items: center; gap: 12px; padding-bottom: 16px; margin-bottom: 14px; border-bottom: 1px solid #E2E8F0; }
        .acc-avatar { width: 46px; height: 46px; border-radius: 50%; background: #2563EB; color: #fff; font-size: 18px; font-weight: 800; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .acc-user-meta { min-width: 0; }
        .acc-user-name { font-size: 15px; font-weight: 700; color: #172554; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .acc-user-email { font-size: 12.5px; color: #64748B; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .acc-nav { display: flex; flex-direction: column; gap: 4px; }
        .acc-nav-item { display: flex; align-items: center; gap: 10px; width: 100%; padding: 10px 12px; border-radius: 10px; font-size: 14px; font-weight: 600; color: #475569; background: transparent; border: none; cursor: pointer; text-align: left; text-decoration: none; transition: background .15s, color .15s; }
        .acc-nav-item svg { width: 18px; height: 18px; flex-shrink: 0; }
        .acc-nav-item:hover { background: #F1F5F9; color: #172554; }
        .acc-nav-item.active { background: #EFF6FF; color: #2563EB; }
        .acc-nav-item--logout { color: #DC2626; margin-top: 6px; }
        .acc-nav-item--logout:hover { background: #FEF2F2; color: #B91C1C; }
        .acc-main { display: flex; flex-direction: column; gap: 20px; min-width: 0; }
        .acc-section { padding: 24px; }
        .acc-section-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .acc-section-title { margin: 0 0 4px; font-size: 18px; font-weight: 800; color: #172554; }
        .acc-section-desc { margin: 0; font-size: 13.5px; color: #64748B; }
        .acc-link { font-size: 13.5px; font-weight: 600; color: #2563EB; }
        .acc-link:hover { text-decoration: underline !important; }
        .acc-greet { display: flex; align-items: center; gap: 16px; }
        .acc-greet-icon { width: 48px; height: 48px; border-radius: 12px; background: #EFF6FF; color: #2563EB; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .acc-table-wrap { overflow-x: auto; }
        .acc-table { width: 100%; border-collapse: collapse; font-size: 14px; }
        .acc-table th { text-align: left; padding: 10px 12px; font-size: 12px; font-weight: 700; color: #64748B; border-bottom: 1px solid #E2E8F0; text-transform: uppercase; }
        .acc-table td { padding: 12px; border-bottom: 1px solid #F1F5F9; color: #0F172A; }
        .acc-table tr:last-child td { border-bottom: none; }
        .acc-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }
        .acc-field { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        .acc-field label { font-size: 13px; font-weight: 600; color: #334155; }
        .acc-input-wrap { position: relative; display: flex; align-items: center; }
        .acc-input { width: 100%; height: 42px; padding: 0 13px; border: 1px solid #CBD5E1; border-radius: 9px; font: inherit; font-size: 14px; color: #0F172A; background: #FFFFFF; }
        .acc-input:focus { outline: none; border-color: #2563EB; box-shadow: 0 0 0 3px rgba(37, 99, 235, .14); }
        .acc-input[readonly] { background: #F1F5F9; color: #64748B; cursor: not-allowed; padding-right: 36px; }
        .acc-input-icon { position: absolute; right: 11px; color: #94A3B8; display: inline-flex; align-items: center; background: none; border: none; cursor: pointer; padding: 0; }
        .acc-btn-primary { display: inline-flex; align-items: center; gap: 8px; height: 42px; padding: 0 20px; border-radius: 9px; border: none; background: #2563EB; color: #fff; font: inherit; font-size: 14px; font-weight: 700; cursor: pointer; }
        .acc-btn-primary:hover { background: #1D4ED8; }
        .acc-sec-grid { display: grid; grid-template-columns: 1.25fr .85fr; gap: 22px; align-items: start; }
        .acc-pw-rules { padding: 16px; border-radius: 12px; background: #F8FAFC; border: 1px solid #E2E8F0; font-size: 13px; color: #475569; }
        .acc-pw-rules h4 { margin: 0 0 10px; font-size: 13.5px; font-weight: 700; color: #172554; }
        .acc-pw-rules ul { margin: 0; padding-left: 18px; display: grid; gap: 6px; }
        .acc-alert { padding: 12px 15px; border-radius: 10px; font-size: 13.5px; font-weight: 600; margin-bottom: 16px; }
        .acc-alert--success { background: #F0FDF4; border: 1px solid #BBF7D0; color: #15803D; }
        .acc-alert--error { background: #FEF2F2; border: 1px solid #FECACA; color: #B91C1C; }
        html.dark-mode .acc-page { background: #0D1117; }
        html.dark-mode .acc-head h1, html.dark-mode .acc-user-name, html.dark-mode .acc-section-title, html.dark-mode .acc-pw-rules h4 { color: #F8FAFC; }
        html.dark-mode .acc-breadcrumb, html.dark-mode .acc-head p, html.dark-mode .acc-user-email, html.dark-mode .acc-section-desc, html.dark-mode .acc-table th { color: #94A3B8; }
        html.dark-mode .acc-card { background: #161B22; border-color: #303B49; }
        html.dark-mode .acc-user, html.dark-mode .acc-table th { border-color: #303B49; }
        html.dark-mode .acc-table td { border-color: #252E3A; color: #E2E8F0; }
        html.dark-mode .acc-nav-item { color: #CBD5E1; }
        html.dark-mode .acc-nav-item:hover { background: #1C2532; color: #F8FAFC; }
        html.dark-mode .acc-nav-item.active { background: rgba(37, 99, 235, .2); color: #60A5FA; }
        html.dark-mode .acc-nav-item--logout { color: #F87171; }
        html.dark-mode .acc-nav-item--logout:hover { background: rgba(220, 38, 38, .15); }
        html.dark-mode .acc-field label, html.dark-mode .acc-pw-rules { color: #CBD5E1; }
        html.dark-mode .acc-input { background: #0F141B; border-color: #303B49; color: #F8FAFC; }
        html.dark-mode .acc-input[readonly] { background: #1C2532; color: #94A3B8; }
        html.dark-mode .acc-pw-rules { background: #1C2532; border-color: #303B49; }
        @media (max-width: 900px) { .acc-layout { grid-template-columns: 1fr; } .acc-sec-grid { grid-template-columns: 1fr; } }
        @media (max-width: 640px) { .acc-form-grid { grid-template-columns: 1fr; } .acc-nav { flex-direction: row; overflow-x: auto; } .acc-nav-item { white-space: nowrap; } }
    </style>
</head>
<body>
<?php require_once __DIR__ . "/includes/navbar.php"; ?>

<main class="acc-page">
    <div class="acc-container">
        <nav class="acc-breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Trang chủ</a>
            <span>/</span>
            <span>Tài khoản của tôi</span>
        </nav>

        <header class="acc-head">
            <h1>Tài khoản của tôi</h1>
            <p>Quản lý thông tin cá nhân, địa chỉ giao hàng và đơn hàng của bạn.</p>
        </header>

        <div class="acc-layout">
            <aside class="acc-card acc-sidebar">
                <div class="acc-user">
                    <div class="acc-avatar"><?= e(mb_strtoupper(mb_substr($user["full_name"] ?: $user["username"], 0, 1))) ?></div>
                    <div class="acc-user-meta">
                        <div class="acc-user-name"><?= e($user["full_name"]) ?></div>
                        <div class="acc-user-email"><?= e($user["email"]) ?></div>
                    </div>
                </div>

                <nav class="acc-nav" aria-label="Menu tài khoản">
                    <a href="account.php?tab=overview" class="acc-nav-item <?= $activeTab === 'overview' ? 'active' : '' ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/></svg>
                        <span>Tổng quan</span>
                    </a>
                    <a href="account.php?tab=profile" class="acc-nav-item <?= $activeTab === 'profile' ? 'active' : '' ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                        <span>Thông tin cá nhân</span>
                    </a>
                    <a href="addresses.php" class="acc-nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        <span>Địa chỉ giao hàng</span>
                    </a>
                    <a href="my-orders.php" class="acc-nav-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <span>Lịch sử đơn hàng</span>
                    </a>
                    <form method="POST" action="account.php" style="margin:0;">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                        <button type="submit" name="logout" value="1" class="acc-nav-item acc-nav-item--logout">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                            <span>Đăng xuất</span>
                        </button>
                    </form>
                </nav>
            </aside>

            <div class="acc-main">
                <?php if ($activeTab === "overview"): ?>
                    <section class="acc-card acc-section">
                        <div class="acc-section-head">
                            <h2 class="acc-section-title" style="margin:0;">Đơn hàng gần đây</h2>
                            <a href="my-orders.php" class="acc-link">Xem tất cả đơn hàng</a>
                        </div>

                        <?php if (!$recentOrders): ?>
                            <p class="acc-section-desc">Bạn chưa có đơn hàng nào. <a href="products.php" class="acc-link">Tiếp tục mua sắm</a></p>
                        <?php else: ?>
                            <style>
                                .acc-table-wrap { overflow-x: auto; }
                                .acc-table { width: 100%; border-collapse: collapse; table-layout: auto; }
                                .acc-table th:nth-child(1), .acc-table td:nth-child(1) { width: 46%; }
                                .acc-table th:nth-child(2), .acc-table td:nth-child(2) { width: 16%; white-space: nowrap; }
                                .acc-table th:nth-child(3), .acc-table td:nth-child(3) { width: 15%; white-space: nowrap; }
                                .acc-table th:nth-child(4), .acc-table td:nth-child(4) { width: 15%; white-space: nowrap; }
                                .acc-table th:nth-child(5), .acc-table td:nth-child(5) { width: 8%; white-space: nowrap; text-align: center; }
                                .acc-table td:nth-child(4) .acc-badge { white-space: nowrap; }
                            </style>
                            <div class="acc-table-wrap">
                                <table class="acc-table">
                                    <thead>
                                        <tr>
                                            <th>Sản phẩm đã đặt</th>
                                            <th>Ngày đặt</th>
                                            <th>Tổng tiền</th>
                                            <th>Trạng thái</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                    <?php foreach ($recentOrders as $ord):
                                        [$stLabel, $stClass] = $statusMap[$ord["status"]] ?? [$ord["status"], "order-status-badge--other"];
                                        $itemCount = (int)($ord["item_count"] ?? 0);
                                        $firstName = trim((string)($ord["first_product_name"] ?? ""));
                                        $firstImg = trim((string)($ord["first_product_image"] ?? ""));
                                    ?>
                                        <tr>
                                            <td>
                                                <?php if ($itemCount > 0 && $firstName !== ""): ?>
                                                    <div style="display:flex;align-items:center;gap:10px;min-width:180px;">
                                                        <?php if ($firstImg !== ""): ?>
                                                            <img src="<?= e($firstImg) ?>" alt="<?= e($firstName) ?>" style="width:44px;height:44px;object-fit:contain;border:1px solid #E2E8F0;border-radius:8px;background:#fff;flex-shrink:0;">
                                                        <?php endif; ?>
                                                        <div style="min-width:0;">
                                                            <div style="font-weight:600;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;"><?= e($firstName) ?></div>
                                                            <?php if ($itemCount > 1): ?>
                                                                <small style="color:#64748B;">+ <?= $itemCount - 1 ?> sản phẩm khác</small>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php else: ?>
                                                    <span style="color:#94A3B8;font-size:13px;">Không có thông tin sản phẩm</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= e(date("d/m/Y, H:i", strtotime((string)$ord["order_date"]))) ?></td>
                                            <td><strong><?= formatAccPrice($ord["total_amount"]) ?></strong></td>
                                            <td><span class="order-status-badge <?= e($stClass) ?>"><?= e($stLabel) ?></span></td>
                                            <td><a href="my-orders.php?order_id=<?= (int)$ord["order_id"] ?>" class="acc-link">Chi tiết</a></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                <?php else: ?>
                    <section class="acc-card acc-section">
                        <div style="margin-bottom:18px;">
                            <h2 class="acc-section-title">Thông tin cá nhân</h2>
                            <p class="acc-section-desc">Cập nhật thông tin cá nhân để thuận tiện khi mua sắm.</p>
                        </div>

                        <?php if ($profileSuccess !== ""): ?>
                            <div class="acc-alert acc-alert--success"><?= e($profileSuccess) ?></div>
                        <?php elseif ($profileError !== ""): ?>
                            <div class="acc-alert acc-alert--error"><?= e($profileError) ?></div>
                        <?php endif; ?>

                        <form method="POST" action="account.php?tab=profile">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                            <input type="hidden" name="action" value="update_profile">

                            <div class="acc-form-grid">
                                <div class="acc-field">
                                    <label for="full_name">Họ và tên *</label>
                                    <input id="full_name" name="full_name" type="text" class="acc-input" required value="<?= e($user["full_name"]) ?>">
                                </div>
                                <div class="acc-field">
                                    <label for="username">Tên đăng nhập</label>
                                    <div class="acc-input-wrap">
                                        <input id="username" type="text" class="acc-input" readonly value="<?= e($user["username"]) ?>">
                                        <span class="acc-input-icon" title="Không thể thay đổi">&#128274;</span>
                                    </div>
                                </div>
                                <div class="acc-field">
                                    <label for="email">Email *</label>
                                    <input id="email" name="email" type="email" class="acc-input" required value="<?= e($user["email"]) ?>">
                                </div>
                                <div class="acc-field">
                                    <label for="phone">Số điện thoại</label>
                                    <input id="phone" name="phone" type="tel" class="acc-input" value="<?= e($user["phone"] ?? "") ?>" placeholder="0901234567">
                                </div>
                            </div>

                            <button type="submit" class="acc-btn-primary">Lưu thông tin cá nhân</button>
                        </form>
                    </section>

                    <section class="acc-card acc-section">
                        <div style="margin-bottom:18px;">
                            <h2 class="acc-section-title">Bảo mật tài khoản</h2>
                            <p class="acc-section-desc">Đổi mật khẩu để tăng cường bảo mật cho tài khoản của bạn.</p>
                        </div>

                        <?php if ($pwSuccess !== ""): ?>
                            <div class="acc-alert acc-alert--success"><?= e($pwSuccess) ?></div>
                        <?php elseif ($pwError !== ""): ?>
                            <div class="acc-alert acc-alert--error"><?= e($pwError) ?></div>
                        <?php endif; ?>

                        <div class="acc-sec-grid">
                            <form method="POST" action="account.php?tab=profile">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
                                <input type="hidden" name="action" value="change_password">

                                <div class="acc-field">
                                    <label for="current_password">Mật khẩu hiện tại *</label>
                                    <div class="acc-input-wrap">
                                        <input id="current_password" name="current_password" type="password" class="acc-input" required>
                                        <button type="button" class="acc-input-icon js-toggle-pw" data-target="current_password" aria-label="Hiện/ẩn mật khẩu">&#128065;</button>
                                    </div>
                                </div>
                                <div class="acc-field">
                                    <label for="new_password">Mật khẩu mới *</label>
                                    <div class="acc-input-wrap">
                                        <input id="new_password" name="new_password" type="password" class="acc-input" required minlength="8">
                                        <button type="button" class="acc-input-icon js-toggle-pw" data-target="new_password" aria-label="Hiện/ẩn mật khẩu">&#128065;</button>
                                    </div>
                                </div>
                                <div class="acc-field">
                                    <label for="confirm_password">Xác nhận mật khẩu mới *</label>
                                    <div class="acc-input-wrap">
                                        <input id="confirm_password" name="confirm_password" type="password" class="acc-input" required minlength="8">
                                        <button type="button" class="acc-input-icon js-toggle-pw" data-target="confirm_password" aria-label="Hiện/ẩn mật khẩu">&#128065;</button>
                                    </div>
                                </div>

                                <button type="submit" class="acc-btn-primary">Cập nhật mật khẩu</button>
                            </form>

                            <aside class="acc-pw-rules">
                                <h4>Yêu cầu mật khẩu</h4>
                                <ul>
                                    <li>Ít nhất 8 ký tự.</li>
                                    <li>Bao gồm chữ hoa và chữ thường.</li>
                                    <li>Có ít nhất một chữ số.</li>
                                    <li>Có thể bao gồm ký tự đặc biệt.</li>
                                </ul>
                            </aside>
                        </div>
                    </section>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script>
document.querySelectorAll('.js-toggle-pw').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.getAttribute('data-target'));
        if (!input) return;
        input.type = input.type === 'password' ? 'text' : 'password';
    });
});
</script>

<?php require_once __DIR__ . "/includes/footer.php"; ?>
</body>
</html>

