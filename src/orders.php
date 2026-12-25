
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
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản lý đơn hàng - Admin</title>

    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

    <style>
        body {
            background: #f1f5f9;
        }

        .admin-page {
            max-width: 1400px;
            margin: 32px auto 60px;
            padding: 0 20px;
        }

        .admin-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 25px;
        }

        .admin-heading h1 {
            margin: 0 0 8px;
            color: #172554;
            font-size: 28px;
        }

        .admin-heading p {
            margin: 0;
            color: #64748b;
        }

        .admin-nav {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .admin-nav a {
            padding: 10px 14px;
            border-radius: 9px;
            background: #fff;
            border: 1px solid #e2e8f0;
            color: #334155;
            text-decoration: none;
        }

        .admin-nav a.active,
        .admin-nav a:hover {
            color: #1d4ed8;
            background: #eff6ff;
            border-color: #bfdbfe;
        }

        .admin-stats {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .stat-card {
            padding: 20px;
            border: 1px solid #e2e8f0;
            border-radius: 13px;
            background: #fff;
        }

        .stat-card span {
            display: block;
            color: #64748b;
            font-size: 14px;
        }

        .stat-card strong {
            display: block;
            margin-top: 10px;
            color: #172554;
            font-size: 27px;
        }

        .admin-card {
            padding: 24px;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            background: #fff;
            box-shadow: 0 5px 20px rgba(15, 23, 42, .04);
        }

        .admin-card h2 {
            margin: 0 0 20px;
            color: #172554;
            font-size: 21px;
        }

        .admin-message {
            padding: 13px 15px;
            margin-bottom: 20px;
            border-radius: 9px;
        }

        .admin-message.error {
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
        }

        .admin-message.success {
            color: #166534;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
        }

        .order-filters {
            display: grid;
            grid-template-columns: minmax(220px, 1fr) 220px auto auto;
            gap: 10px;
            margin-bottom: 22px;
        }

        .order-filters input,
        .order-filters select {
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
            padding: 11px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            background: #fff;
            font: inherit;
        }

        .filter-button,
        .reset-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 15px;
            border-radius: 9px;
            border: 1px solid #e2e8f0;
            text-decoration: none;
            cursor: pointer;
            font: inherit;
            white-space: nowrap;
        }

        .filter-button {
            color: #fff;
            background: #2563eb;
            border-color: #2563eb;
        }

        .reset-button {
            color: #334155;
            background: #fff;
        }

        .orders-table-wrap {
            overflow-x: auto;
        }

        .orders-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        .orders-table th,
        .orders-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .orders-table th {
            color: #64748b;
            background: #f8fafc;
            font-size: 13px;
            white-space: nowrap;
        }

        .orders-table td {
            color: #334155;
            font-size: 14px;
        }

        .order-id {
            color: #1d4ed8;
            font-weight: 800;
        }

        .customer-name {
            color: #1e293b;
            font-weight: 700;
        }

        .customer-phone {
            color: #64748b;
            font-size: 13px;
            margin-top: 5px;
        }

        .order-total {
            color: #1d4ed8 !important;
            font-weight: 800;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status-pending {
            color: #92400e;
            background: #fef3c7;
        }

        .status-confirmed {
            color: #1d4ed8;
            background: #dbeafe;
        }

        .status-shipping {
            color: #6d28d9;
            background: #ede9fe;
        }

        .status-completed {
            color: #166534;
            background: #dcfce7;
        }

        .status-cancelled {
            color: #b91c1c;
            background: #fee2e2;
        }

        .status-form {
            display: flex;
            flex-direction: column;
            gap: 7px;
            min-width: 145px;
        }

        .status-form select {
            width: 100%;
            padding: 8px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            background: #fff;
        }

        .status-form button {
            padding: 8px;
            color: #fff;
            background: #2563eb;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            font-weight: 700;
        }

        .status-form button:hover {
            background: #1d4ed8;
        }

        .detail-link {
            color: #2563eb;
            text-decoration: none;
            font-weight: 700;
            white-space: nowrap;
        }

        .empty-state {
            padding: 35px 15px;
            color: #64748b;
            text-align: center;
        }

        .pagination {
            display: flex;
            justify-content: center;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 24px;
        }

        .pagination a,
        .pagination span {
            padding: 9px 13px;
            color: #334155;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            text-decoration: none;
        }

        .pagination .current {
            color: #fff;
            background: #2563eb;
            border-color: #2563eb;
        }

        @media (max-width: 900px) {
            .admin-stats {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }

            .order-filters {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media (max-width: 520px) {
            .admin-card {
                padding: 16px;
            }

            .order-filters {
                grid-template-columns: 1fr;
            }

            .admin-heading h1 {
                font-size: 24px;
            }
        }
    </style>
</head>

<body>

<header style="background:#fff;border-bottom:1px solid #e2e8f0;padding:18px 20px;">
    <div style="max-width:1400px;margin:auto;display:flex;justify-content:space-between;align-items:center;gap:15px;">
        <a href="index.php"
           style="font-size:22px;font-weight:800;color:#2563eb;text-decoration:none;">
            COMPUTER STORE
        </a>

        <span style="color:#64748b;">
            Quản trị viên: <?= e($_SESSION["full_name"] ?? $_SESSION["username"] ?? "Admin") ?>
        </span>
    </div>
</header>

<main class="admin-page">

    <div class="admin-heading">
        <div>
            <h1>Quản lý đơn hàng</h1>
            <p>Theo dõi và cập nhật đơn hàng của khách hàng.</p>
        </div>

        <nav class="admin-nav">
            <a href="index.php">Xem website</a>
            <a href="orders.php" class="active">Đơn hàng</a>
        </nav>
    </div>

    <section class="admin-stats">
        <div class="stat-card">
            <span>Tổng đơn hàng</span>
            <strong><?= (int)($stats["total"] ?? 0) ?></strong>
        </div>

        <div class="stat-card">
            <span>Chờ xác nhận</span>
            <strong><?= (int)($stats["pending"] ?? 0) ?></strong>
        </div>

        <div class="stat-card">
            <span>Đang giao hàng</span>
            <strong><?= (int)($stats["shipping"] ?? 0) ?></strong>
        </div>

        <div class="stat-card">
            <span>Đã hoàn thành</span>
            <strong><?= (int)($stats["completed"] ?? 0) ?></strong>
        </div>
    </section>

    <section class="admin-card">

        <h2>Danh sách đơn hàng</h2>

        <?php if ($error !== ""): ?>
            <div class="admin-message error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="admin-message success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="GET" action="orders.php" class="order-filters">
            <input
                type="search"
                name="keyword"
                value="<?= e($keyword) ?>"
                placeholder="Tìm mã đơn, tên hoặc số điện thoại">

            <select name="status">
                <option value="">Tất cả trạng thái</option>

                <?php foreach ($allowedStatuses as $status): ?>
                    <option
                        value="<?= e($status) ?>"
                        <?= $filterStatus === $status ? "selected" : "" ?>>
                        <?= e(statusLabel($status)) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="filter-button">
                Tìm kiếm
            </button>

            <a href="orders.php" class="reset-button">
                Xóa lọc
            </a>
        </form>

        <?php if (empty($orders)): ?>

            <div class="empty-state">
                <h3>Không tìm thấy đơn hàng</h3>
                <p>Hãy thử thay đổi từ khóa hoặc trạng thái lọc.</p>
            </div>

        <?php else: ?>

            <div class="orders-table-wrap">
                <table class="orders-table">
                    <thead>
                        <tr>
                            <th>Mã đơn</th>
                            <th>Khách hàng</th>
                            <th>Ngày đặt</th>
                            <th>Số loại sản phẩm</th>
                            <th>Tổng tiền</th>
                            <th>Trạng thái</th>
                            <th>Cập nhật</th>
                            <th>Chi tiết</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($orders as $order): ?>
                            <tr>
                                <td class="order-id">
                                    #<?= (int)$order["order_id"] ?>
                                </td>

                                <td>
                                    <div class="customer-name">
                                        <?= e($order["shipping_name"]) ?>
                                    </div>
                                    <div class="customer-phone">
                                        <?= e($order["shipping_phone"]) ?>
                                    </div>
                                </td>

                                <td><?= e($order["order_date"]) ?></td>

                                <td><?= (int)$order["product_types"] ?></td>

                                <td class="order-total">
                                    <?= formatPrice($order["total_amount"]) ?>
                                </td>

                                <td>
                                    <span class="status-badge status-<?= e($statusClasses[$order["status"]] ?? "pending") ?>">
                                        <?= e(statusLabel($order["status"])) ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (in_array($order["status"], ["completed", "cancelled"], true)): ?>
                                        <span style="color:#64748b;font-size:13px;">
                                            Đã kết thúc
                                        </span>
                                    <?php else: ?>
                                        <form method="POST" action="orders.php" class="status-form">
                                            <input type="hidden" name="csrf_token"
                                                   value="<?= e($_SESSION["csrf_token"]) ?>">
                                            <input type="hidden" name="order_id"
                                                   value="<?= (int)$order["order_id"] ?>">

                                            <select name="status" aria-label="Trạng thái mới">
                                                <?php foreach ($allowedStatuses as $status): ?>
                                                    <?php
                                                    if ($order["status"] === "cancelled"
                                                        && $status !== "cancelled") {
                                                        continue;
                                                    }
                                                    ?>
                                                    <option
                                                        value="<?= e($status) ?>"
                                                        <?= $order["status"] === $status ? "selected" : "" ?>>
                                                        <?= e(statusLabel($status)) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>

                                            <button type="submit">Lưu trạng thái</button>
                                        </form>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a class="detail-link"
                                       href="my-orders.php?order_id=<?= (int)$order["order_id"] ?>">
                                        Xem
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Phân trang">
                    <?php if ($page > 1): ?>
                        <a href="<?= e(pageUrl($page - 1, $keyword, $filterStatus)) ?>">
                            Trước
                        </a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <?php if ($i === $page): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= e(pageUrl($i, $keyword, $filterStatus)) ?>">
                                <?= $i ?>
                            </a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $totalPages): ?>
                        <a href="<?= e(pageUrl($page + 1, $keyword, $filterStatus)) ?>">
                            Sau
                        </a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>

        <?php endif; ?>

    </section>
</main>

<footer style="border-top:1px solid #e2e8f0;padding:22px;text-align:center;color:#64748b;">
    © <?= date("Y") ?> Computer Store - Trang quản trị
</footer>

</body>
</html>
