
<?php
require_once __DIR__ . "/../config/database.php";



function formatPrice($price) {
    return number_format((float)$price, 0, ",", ".") . " đ";
}

function statusLabel($status) {
    $labels = [
        "pending"   => "Chờ xác nhận",
        "confirmed" => "Đã xác nhận",
        "shipping"  => "Đang giao hàng",
        "completed" => "Đã hoàn thành",
        "cancelled" => "Đã hủy"
    ];

    return $labels[$status] ?? "Không xác định";
}

$statusClasses = [
    "pending"   => "pending",
    "confirmed" => "confirmed",
    "shipping"  => "shipping",
    "completed" => "completed",
    "cancelled" => "cancelled"
];

$allowedStatuses = [
    "pending",
    "confirmed",
    "shipping",
    "completed",
    "cancelled"
];

// Chỉ admin mới được truy cập
if (empty($_SESSION["user_id"]) || ($_SESSION["role"] ?? "") !== "admin") {
    http_response_code(403);
    exit("Bạn không có quyền truy cập trang quản trị.");
}

// Tạo mã bảo vệ biểu mẫu
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$success = "";

// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_POST["csrf_token"] ?? "";
    $orderId = filter_var(
        $_POST["order_id"] ?? null,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );
    $newStatus = $_POST["status"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } elseif ($orderId === false || $orderId === null) {
        $error = "Mã đơn hàng không hợp lệ.";
    } elseif (!in_array($newStatus, $allowedStatuses, true)) {
        $error = "Trạng thái đơn hàng không hợp lệ.";
    } else {
        try {
            $check = $conn->prepare(
                "SELECT ma_don_hang AS order_id, trang_thai AS status
                 FROM don_hang
                 WHERE ma_don_hang = ?
                 LIMIT 1"
            );
            $check->execute([$orderId]);
            $existingOrder = $check->fetch();

            if (!$existingOrder) {
                $error = "Không tìm thấy đơn hàng.";
            } elseif ($existingOrder["status"] === "cancelled"
                      && $newStatus !== "cancelled") {
                $error = "Đơn hàng đã hủy không thể chuyển sang trạng thái khác.";
            } elseif ($existingOrder["status"] === "completed"
                      && $newStatus !== "completed") {
                $error = "Đơn hàng đã hoàn thành không thể đổi trạng thái tại đây.";
            } else {
                $update = $conn->prepare(
                    "UPDATE don_hang
                     SET trang_thai = ?
                     WHERE ma_don_hang = ?"
                );
                $update->execute([$newStatus, $orderId]);

                $success = "Đã cập nhật trạng thái đơn hàng #" .
                    $orderId . " thành \"" . statusLabel($newStatus) . "\".";
            }
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            $error = "Không thể cập nhật đơn hàng. Vui lòng thử lại.";
        }
    }
}

// Bộ lọc
$keyword = trim($_GET["keyword"] ?? "");
$filterStatus = $_GET["status"] ?? "";

if (!in_array($filterStatus, $allowedStatuses, true)) {
    $filterStatus = "";
}

// Phân trang
$perPage = 10;
$page = max(1, (int)($_GET["page"] ?? 1));

// Tạo điều kiện tìm kiếm
$where = [];
$params = [];

if ($keyword !== "") {
    if (ctype_digit($keyword)) {
        $where[] = "(o.ma_don_hang = ? OR o.ten_nguoi_nhan LIKE ? OR o.so_dien_thoai_nhan LIKE ?)";
        $params[] = (int)$keyword;
        $params[] = "%" . $keyword . "%";
        $params[] = "%" . $keyword . "%";
    } else {
        $where[] = "(o.ten_nguoi_nhan LIKE ? OR o.so_dien_thoai_nhan LIKE ?)";
        $params[] = "%" . $keyword . "%";
        $params[] = "%" . $keyword . "%";
    }
}

if ($filterStatus !== "") {
    $where[] = "o.trang_thai = ?";
    $params[] = $filterStatus;
}

$whereSql = $where ? "WHERE " . implode(" AND ", $where) : "";

// Đếm tổng số đơn hàng
$countSql = "SELECT COUNT(*) FROM don_hang o $whereSql";
$countStmt = $conn->prepare($countSql);
$countStmt->execute($params);
$totalOrders = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Lấy danh sách đơn hàng
$listSql = "
    SELECT
        o.ma_don_hang AS order_id,
        o.ma_nguoi_dung AS user_id,
        o.ngay_dat_hang AS order_date,
        o.tong_tien AS total_amount,
        o.trang_thai AS status,
        o.ten_nguoi_nhan AS shipping_name,
        o.so_dien_thoai_nhan AS shipping_phone,
        (
            SELECT COUNT(*)
            FROM chi_tiet_don_hang od
            WHERE od.ma_don_hang = o.ma_don_hang
        ) AS product_types
    FROM don_hang o
    $whereSql
    ORDER BY o.ngay_dat_hang DESC, o.ma_don_hang DESC
    LIMIT $perPage OFFSET $offset
";

$listStmt = $conn->prepare($listSql);
$listStmt->execute($params);
$orders = $listStmt->fetchAll();

// Thống kê tổng quan
$statsStmt = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(trang_thai = 'pending') AS pending,
        SUM(trang_thai = 'shipping') AS shipping,
        SUM(trang_thai = 'completed') AS completed
     FROM don_hang"
);
$stats = $statsStmt->fetch();

// Giữ bộ lọc khi chuyển trang
function pageUrl($page, $keyword, $status) {
    return "orders.php?" . http_build_query([
        "page" => $page,
        "keyword" => $keyword,
        "status" => $status
    ]);
}
?>


