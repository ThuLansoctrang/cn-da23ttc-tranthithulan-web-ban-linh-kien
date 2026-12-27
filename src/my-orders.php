<?php
require_once __DIR__ . '/config/database.php';



function formatPrice($price) {
    return number_format((float)$price, 0, ",", ".") . " đ";
}

function statusLabel($status) {
    $labels = [
        "pending"   => "Chờ xác nhận",
        "confirmed" => "Đã xác nhận",
        "preparing" => "Đang chuẩn bị hàng",
        "processing" => "Đang xử lý",
        "shipping"  => "Đang giao hàng",
        "completed" => "Đã hoàn thành",
        "delivered" => "Đã giao",
        "cancelled" => "Đã hủy",
        "failed"    => "Thất bại"
    ];

    return $labels[$status] ?? "Không xác định";
}

// Yêu cầu đăng nhập
if (empty($_SESSION["user_id"])) {
    $_SESSION["redirect_after_login"] = "my-orders.php";
    header("Location: auth/login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$cancelMsg = "";
$cancelErr = "";
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "cancel_order") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $cancelErr = "Phiên làm việc không hợp lệ.";
    } else {
        $cancelOrderId = (int)($_POST["order_id"] ?? 0);
        $allowedReasons = [
            "Tôi muốn thay đổi sản phẩm hoặc số lượng.",
            "Tôi muốn thay đổi địa chỉ hoặc thông tin nhận hàng.",
            "Tôi muốn thay đổi phương thức thanh toán.",
            "Tôi tìm được sản phẩm khác phù hợp hơn.",
            "Tôi không còn nhu cầu mua hàng.",
            "Tôi đặt nhầm đơn hàng.",
            "Lý do khác",
        ];
        $reasonChoice = trim((string)($_POST["cancel_reason"] ?? ""));
        $reasonOther  = trim((string)($_POST["cancel_reason_other"] ?? ""));

        if ($reasonChoice === "" || !in_array($reasonChoice, $allowedReasons, true)) {
            $cancelErr = "Vui lòng chọn lý do hủy đơn hàng.";
        } elseif ($reasonChoice === "Lý do khác" && $reasonOther === "") {
            $cancelErr = "Vui lòng nhập lý do hủy đơn hàng cụ thể.";
        } else {
            $finalReason = $reasonChoice === "Lý do khác"
                ? mb_substr("Lý do khác: " . $reasonOther, 0, 500)
                : $reasonChoice;

            try {
                $conn->beginTransaction();
                $chk = $conn->prepare("SELECT trang_thai AS status FROM don_hang WHERE ma_don_hang = ? AND ma_nguoi_dung = ? LIMIT 1 FOR UPDATE");
                $chk->execute([$cancelOrderId, $userId]);
                $ordRow = $chk->fetch(PDO::FETCH_ASSOC);

                if (!$ordRow) {
                    $conn->rollBack();
                    $cancelErr = "Không tìm thấy đơn hàng hoặc bạn không có quyền hủy đơn này.";
                } elseif ($ordRow["status"] !== "pending") {
                    $conn->rollBack();
                    $cancelErr = "Đơn hàng đã được xác nhận, bạn không thể hủy trực tiếp. Vui lòng liên hệ hỗ trợ khách hàng.";
                } else {
                    $upd = $conn->prepare("UPDATE don_hang SET trang_thai = 'cancelled', ly_do_huy = ?, ngay_huy = NOW() WHERE ma_don_hang = ? AND ma_nguoi_dung = ? AND trang_thai = 'pending'");
                    $upd->execute([$finalReason, $cancelOrderId, $userId]);
                    if ($upd->rowCount() !== 1) {
                        $conn->rollBack();
                        $cancelErr = "Đơn hàng đã thay đổi trạng thái, không thể hủy.";
                    } else {
                        // Khôi phục tồn kho đúng 1 lần trong transaction
                        $itStmt = $conn->prepare("SELECT ma_san_pham, so_luong FROM chi_tiet_don_hang WHERE ma_don_hang = ?");
                        $itStmt->execute([$cancelOrderId]);
                        $restockStmt = $conn->prepare("UPDATE san_pham SET so_luong = so_luong + ? WHERE ma_san_pham = ?");
                        foreach ($itStmt->fetchAll(PDO::FETCH_ASSOC) as $itRow) {
                            $restockStmt->execute([(int)$itRow["so_luong"], (int)$itRow["ma_san_pham"]]);
                        }
                        $conn->commit();

                        require_once __DIR__ . '/includes/notification.php';
                        try {
                            notify_order_status($conn, (int)$cancelOrderId, 'pending', 'cancelled');
                        } catch (\Throwable $notiErr) {
                            error_log('notify_order_status: ' . $notiErr->getMessage());
                        }
                        $cancelMsg = "Đã hủy đơn hàng #" . $cancelOrderId . ".";
                    }
                }
            } catch (\Throwable $ex) {
                if ($conn->inTransaction()) {
                    $conn->rollBack();
                }
                error_log('cancel_order error: ' . $ex->getMessage());
                $cancelErr = "Không thể hủy đơn hàng lúc này. Vui lòng thử lại sau.";
            }
        }
    }
}

$accUserStmt = $conn->prepare("SELECT ho_ten AS full_name, ten_dang_nhap AS username, email FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
$accUserStmt->execute([$userId]);
$accUser = $accUserStmt->fetch(PDO::FETCH_ASSOC) ?: ["full_name" => "Khách hàng", "username" => "user", "email" => ""];

// Phân trang
$perPage = 8;
$page = max(1, (int)($_GET["page"] ?? 1));

$countStmt = $conn->prepare(
    "SELECT COUNT(*)
     FROM don_hang
     WHERE ma_nguoi_dung = ?
       AND EXISTS (SELECT 1 FROM chi_tiet_don_hang od JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham WHERE od.ma_don_hang = don_hang.ma_don_hang)"
);
$countStmt->execute([$userId]);

$totalOrders = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

// Lấy danh sách đơn hàng của tài khoản đang đăng nhập
$orderStmt = $conn->prepare(
    "SELECT ma_don_hang AS order_id, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status,
            ten_nguoi_nhan AS shipping_name, so_dien_thoai_nhan AS shipping_phone, dia_chi_giao_hang AS shipping_address,
            ma_van_don AS tracking_code, don_vi_van_chuyen AS shipping_provider, duong_dan_theo_doi AS tracking_url,
            ngay_giao_du_kien_tu AS estimated_delivery_start, ngay_giao_du_kien_den AS estimated_delivery_end,
            ly_do_huy AS cancel_reason, ngay_huy AS cancelled_at
     FROM don_hang
     WHERE ma_nguoi_dung = ?
       AND EXISTS (SELECT 1 FROM chi_tiet_don_hang od JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham WHERE od.ma_don_hang = don_hang.ma_don_hang)
     ORDER BY ngay_dat_hang DESC, ma_don_hang DESC
     LIMIT $perPage OFFSET $offset"
);
$orderStmt->execute([$userId]);
$orders = $orderStmt->fetchAll();

// Lấy danh sách sản phẩm cho từng đơn hàng hiển thị
$orderItemsMap = [];
if (!empty($orders)) {
    $orderIds = array_map(static fn($o) => (int)$o["order_id"], $orders);
    $placeholders = implode(",", array_fill(0, count($orderIds), "?"));
    $batchStmt = $conn->prepare(
        "SELECT od.ma_don_hang AS order_id, od.ma_chi_tiet_don_hang AS order_detail_id, od.ma_san_pham AS product_id, od.so_luong AS quantity, od.don_gia AS price,
                p.ten_san_pham AS product_name, c.ten_danh_muc AS category_name,
                pr.ma_danh_gia AS review_id, pr.so_sao AS rating, pr.binh_luan AS comment,
                (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham = od.ma_san_pham ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
         FROM chi_tiet_don_hang od
         LEFT JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham
         LEFT JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
         LEFT JOIN danh_gia_san_pham pr ON pr.ma_chi_tiet_don_hang = od.ma_chi_tiet_don_hang
         WHERE od.ma_don_hang IN ($placeholders)
         ORDER BY od.ma_chi_tiet_don_hang ASC"
    );
    $batchStmt->execute($orderIds);
    foreach ($batchStmt->fetchAll(PDO::FETCH_ASSOC) as $itemRow) {
        $orderItemsMap[(int)$itemRow["order_id"]][] = $itemRow;
    }
}

// Xem chi tiết một đơn hàng
$selectedOrder = null;
$orderItems = [];
$detailError = "";

if (isset($_GET["order_id"])) {
    $orderId = filter_var(
        $_GET["order_id"],
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    );

    if ($orderId === false || $orderId === null) {
        $detailError = "Mã đơn hàng không hợp lệ.";
    } else {
        // Điều kiện ma_nguoi_dung giúp người dùng không xem được đơn của người khác
        $detailStmt = $conn->prepare(
            "SELECT ma_don_hang AS order_id, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status,
                    ten_nguoi_nhan AS shipping_name, so_dien_thoai_nhan AS shipping_phone, dia_chi_giao_hang AS shipping_address, ghi_chu AS note,
                    ma_van_don AS tracking_code, don_vi_van_chuyen AS shipping_provider, duong_dan_theo_doi AS tracking_url,
                    ngay_giao_du_kien_tu AS estimated_delivery_start, ngay_giao_du_kien_den AS estimated_delivery_end,
                    ly_do_huy AS cancel_reason, ngay_huy AS cancelled_at
             FROM don_hang
             WHERE ma_don_hang = ? AND ma_nguoi_dung = ?
             LIMIT 1"
        );
        $detailStmt->execute([$orderId, $userId]);
        $selectedOrder = $detailStmt->fetch();

        if ($selectedOrder) {
            $itemsStmt = $conn->prepare(
                "SELECT od.ma_chi_tiet_don_hang AS order_detail_id, od.ma_san_pham AS product_id, od.so_luong AS quantity, od.don_gia AS price,
                        p.ten_san_pham AS product_name,
                        pr.ma_danh_gia AS review_id, pr.so_sao AS rating, pr.binh_luan AS comment, pr.trang_thai AS review_status,
                        (
                            SELECT pi.duong_dan_anh
                            FROM hinh_anh_san_pham pi
                            WHERE pi.ma_san_pham = od.ma_san_pham
                            ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
                            LIMIT 1
                        ) AS image_url
                 FROM chi_tiet_don_hang od
                 LEFT JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham
                 LEFT JOIN danh_gia_san_pham pr ON pr.ma_chi_tiet_don_hang = od.ma_chi_tiet_don_hang
                 WHERE od.ma_don_hang = ?
                 ORDER BY od.ma_chi_tiet_don_hang ASC"
            );
            $itemsStmt->execute([$orderId]);
            $orderItems = $itemsStmt->fetchAll();
        } else {
            $detailError = "Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn hàng này.";
        }
    }
}

$statusClasses = [
    "pending"   => "pending",
    "confirmed" => "confirmed",
    "preparing" => "preparing",
    "processing" => "processing",
    "shipping"  => "shipping",
    "completed" => "completed",
    "delivered" => "delivered",
    "cancelled" => "cancelled",
    "failed"    => "failed"
];

// Xác định URL quay lại an toàn (chỉ chấp nhận cùng host/origin và thuộc website)
$listBackUrl = "index.php";
$rawReferer = trim((string)($_SERVER["HTTP_REFERER"] ?? ""));
$currentHost = strtolower((string)($_SERVER["HTTP_HOST"] ?? ""));
$baseDir = rtrim(str_replace("\\", "/", dirname((string)($_SERVER["SCRIPT_NAME"] ?? "/"))), "/");

$isSafeInternalUrl = static function (string $url) use ($currentHost, $baseDir): ?string {
    if ($url === "" || preg_match('/[\r\n]/', $url)) {
        return null;
    }
    $parts = parse_url($url);
    if (!is_array($parts)) {
        return null;
    }
    $scheme = strtolower((string)($parts["scheme"] ?? ""));
    if ($scheme !== "http" && $scheme !== "https") {
        return null;
    }
    $host = strtolower((string)($parts["host"] ?? ""));
    if ($host === "") {
        return null;
    }
    $hostWithPort = isset($parts["port"]) ? ($host . ":" . $parts["port"]) : $host;
    if ($currentHost !== "" && $hostWithPort !== $currentHost && $host !== $currentHost) {
        return null;
    }
    $path = (string)($parts["path"] ?? "/");
    if ($baseDir !== "" && strpos($path, $baseDir . "/") !== 0 && $path !== $baseDir) {
        return null;
    }
    $cleanPath = ltrim($baseDir !== "" ? substr($path, strlen($baseDir)) : $path, "/");
    if ($cleanPath === "") {
        $cleanPath = "index.php";
    }
    if (isset($parts["query"]) && $parts["query"] !== "") {
        $cleanPath .= "?" . $parts["query"];
    }
    return $cleanPath;
};

if ($rawReferer === "") {
    unset($_SESSION["my_orders_back_url"]);
} else {
    $safeRef = $isSafeInternalUrl($rawReferer);
    if ($safeRef !== null) {
        $refFile = strtolower(basename((string)(parse_url($safeRef, PHP_URL_PATH) ?? "")));
        if ($refFile === "my-orders.php") {
            $savedBack = (string)($_SESSION["my_orders_back_url"] ?? "");
            if ($savedBack !== "" && !preg_match('#^(?:https?:)?//#i', $savedBack) && !preg_match('/[\r\n]/', $savedBack)) {
                $listBackUrl = $savedBack;
            }
        } elseif (!in_array($refFile, ["login.php", "logout.php", "register.php"], true)) {
            $listBackUrl = $safeRef;
            $_SESSION["my_orders_back_url"] = $safeRef;
        } else {
            unset($_SESSION["my_orders_back_url"]);
        }
    } else {
        unset($_SESSION["my_orders_back_url"]);
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Đơn hàng của tôi - Computer Store</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

    <style>
        body {
            background: #f8fafc;
        }

        .orders-page {
            max-width: 1120px;
            margin: 36px auto 60px;
            padding: 0 20px;
        }

        .orders-heading {
            margin-bottom: 25px;
        }

        .mo-list-back-wrap {
            margin-bottom: 14px;
        }

        .mo-list-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 38px;
            padding: 8px 15px;
            border: 1px solid #2563eb;
            border-radius: 8px;
            background: #ffffff;
            color: #2563eb;
            font-size: 13.5px;
            font-weight: 600;
            line-height: 1.2;
            text-decoration: none;
            transition: background .16s ease, border-color .16s ease, color .16s ease, box-shadow .16s ease;
        }

        .mo-list-back-btn svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .mo-list-back-btn:hover {
            background: #eff6ff;
            border-color: #1d4ed8;
            color: #1d4ed8;
            box-shadow: 0 2px 8px rgba(37, 99, 235, .14);
        }

        html.dark-mode .mo-list-back-btn {
            background: #171c25;
            border-color: #3b82f6;
            color: #60a5fa;
        }

        html.dark-mode .mo-list-back-btn:hover {
            background: #1e293b;
            border-color: #60a5fa;
            color: #93c5fd;
        }

        .orders-heading h1 {
            margin: 0 0 8px;
            color: #172554;
            font-size: 28px;
        }

        .orders-heading p {
            margin: 0;
            color: #64748b;
        }

        html.dark-mode .orders-heading {
            padding: 0 !important;
            border: 0 !important;
            background: transparent !important;
        }

        html.dark-mode .orders-heading h1,
        html.dark-mode .orders-heading p {
            color: #fff !important;
        }

        .orders-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 24px;
        }

        .orders-card {
            min-width: 0;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 15px;
            padding: 24px;
            box-shadow: 0 5px 20px rgba(15, 23, 42, .04);
        }

        .orders-card h2 {
            margin: 0 0 20px;
            color: #172554;
            font-size: 21px;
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
            padding: 15px 12px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
            white-space: nowrap;
        }

        .orders-table th {
            color: #64748b;
            background: #f8fafc;
            font-size: 13px;
            font-weight: 700;
        }

        .orders-table td {
            color: #334155;
            font-size: 14px;
        }

        .order-number {
            color: #1d4ed8;
            font-weight: 700;
        }

        .order-total {
            color: #1d4ed8 !important;
            font-weight: 700;
        }

        .order-link {
            display: inline-block;
            color: #2563eb;
            text-decoration: none;
            font-weight: 700;
        }

        .order-link:hover {
            text-decoration: underline;
        }

        .orders-empty {
            padding: 35px 15px;
            text-align: center;
            color: #64748b;
        }

        .orders-empty h3 {
            color: #172554;
            margin-bottom: 8px;
        }

        .primary-button {
            display: inline-block;
            padding: 12px 18px;
            margin-top: 10px;
            border-radius: 9px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            font-weight: 700;
        }

        .primary-button:hover {
            background: #1d4ed8;
        }

        .orders-pagination {
            display: flex;
            justify-content: center;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 24px;
        }

        .orders-pagination a,
        .orders-pagination span {
            padding: 9px 13px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fff;
            color: #334155;
            text-decoration: none;
        }

        .orders-pagination .current {
            border-color: #2563eb;
            background: #2563eb;
            color: #fff;
        }

        .detail-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .detail-box {
            padding: 14px;
            border-radius: 10px;
            background: #f8fafc;
            overflow-wrap: anywhere;
        }

        .detail-box span {
            display: block;
            margin-bottom: 6px;
            color: #64748b;
            font-size: 13px;
        }

        .detail-box strong {
            color: #1e293b;
        }

        .detail-product {
            display: flex;
            align-items: center;
            gap: 13px;
            min-width: 240px;
        }

        .detail-product img {
            width: 58px;
            height: 58px;
            object-fit: contain;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #fff;
        }

        .detail-product-name {
            color: #1e293b;
            font-weight: 600;
            white-space: normal;
        }

        .review-action-cell { min-width: 150px; }
        .review-status { display: block; margin-bottom: 6px; color: #64748b; font-size: 12px; }
        .review-status.is-reviewed { color: #15803d; font-weight: 700; }
        .review-button {
            min-height: 34px; padding: 6px 12px; border: 0; border-radius: 7px;
            background: #2563eb; color: #fff; font: inherit; font-size: 12px;
            font-weight: 700; cursor: pointer;
        }
        .review-button:hover { background: #1d4ed8; }
        .review-button.is-edit { background: #eff6ff; color: #1d4ed8; }
        .review-button.is-edit:hover { background: #dbeafe; }

        .review-modal {
            position: fixed; inset: 0; z-index: 1200; display: grid;
            place-items: center; padding: 18px; background: rgba(15, 23, 42, .58);
        }
        .review-modal[hidden] { display: none; }
        .review-dialog {
            width: min(100%, 500px); max-height: min(90vh, 720px); overflow-y: auto;
            padding: 24px; border: 1px solid #e2e8f0; border-radius: 16px;
            background: #fff; box-shadow: 0 24px 70px rgba(15, 23, 42, .25);
        }
        .review-dialog h2 { margin: 0 0 16px; color: #172554; font-size: 21px; }
        .review-product { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .review-product img {
            width: 58px; height: 58px; flex: 0 0 58px; object-fit: contain;
            border: 1px solid #e2e8f0; border-radius: 9px;
        }
        .review-product-name { color: #1e293b; font-weight: 700; }
        .review-product-order { margin-top: 3px; color: #64748b; font-size: 12px; }
        .review-star-picker { display: flex; gap: 6px; margin-bottom: 16px; }
        .review-star {
            padding: 0; border: 0; background: transparent; color: #cbd5e1;
            font-size: 34px; line-height: 1; cursor: pointer;
        }
        .review-star.is-selected, .review-star:hover { color: #f5b301; }
        .review-comment-label { display: block; margin-bottom: 7px; color: #334155; font-weight: 700; }
        .review-comment {
            width: 100%; min-height: 120px; resize: vertical; padding: 11px 12px;
            border: 1px solid #cbd5e1; border-radius: 9px; font: inherit; font-size: 14px;
        }
        .review-comment:focus { outline: 3px solid rgba(37, 99, 235, .15); border-color: #2563eb; }
        .review-form-error { min-height: 20px; margin: 8px 0 0; color: #b91c1c; font-size: 13px; }
        .review-modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
        .review-modal-actions button {
            min-height: 40px; padding: 0 15px; border: 0; border-radius: 8px;
            font: inherit; font-weight: 700; cursor: pointer;
        }
        .review-cancel { background: #f1f5f9; color: #334155; }
        .review-submit { background: #2563eb; color: #fff; }
        .review-submit:disabled { opacity: .65; cursor: wait; }
        .review-toast {
            position: fixed; z-index: 1250; top: 24px; right: 24px;
            max-width: min(380px, calc(100vw - 32px)); padding: 13px 18px;
            border: 1px solid #bbf7d0; border-radius: 10px;
            background: #f0fdf4; color: #166534; font-weight: 700;
            box-shadow: 0 8px 28px rgba(15, 23, 42, .14);
        }
        .review-toast[hidden] { display: none; }
        html.dark-mode .review-dialog { border-color: #303946; background: #171c25; }
        html.dark-mode .review-dialog h2,
        html.dark-mode .review-product-name { color: #f1f5f9; }
        html.dark-mode .review-product-order,
        html.dark-mode .review-comment-label { color: #cbd5e1; }
        html.dark-mode .review-comment { border-color: #475569; background: #202938; color: #f1f5f9; }

        .detail-note {
            margin-top: 20px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
            color: #475569;
            overflow-wrap: anywhere;
        }

        .detail-total {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            font-size: 18px;
            font-weight: 700;
        }

        .detail-total strong {
            color: #1d4ed8;
        }

        .orders-message {
            padding: 14px 16px;
            border-radius: 10px;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
            font-size: 14px;
            font-weight: 600;
        }

        .orders-message--success {
            color: #166534;
            background: #f0fdf4;
            border-color: #bbf7d0;
        }

        html.dark-mode .orders-message {
            background: #3b1719;
            border-color: #7f1d1d;
            color: #fecaca;
        }

        html.dark-mode .orders-message--success {
            background: #123b2a;
            border-color: #166534;
            color: #86efac;
        }

        html.dark-mode #cancel-order-form {
            background: #171c25 !important;
            color: #f1f5f9 !important;
            border: 1px solid #303946;
        }

        html.dark-mode #cancel-order-form h3 {
            color: #f87171 !important;
        }

        html.dark-mode #co-other-text {
            background: #202938;
            color: #f1f5f9;
            border-color: #475569 !important;
        }

        .back-link {
            display: inline-block;
            margin-top: 18px;
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        @media (max-width: 650px) {
            .orders-card {
                padding: 16px;
            }

            .detail-grid {
                grid-template-columns: 1fr;
            }

            .orders-heading h1 {
                font-size: 24px;
            }
        }

        html.dark-mode .orders-layout > .orders-card:last-child {
            padding: 24px;
            border: 1px solid #303946 !important;
            border-radius: 14px;
            background: #171C25 !important;
        }

        html.dark-mode .orders-layout > .orders-card:last-child h2 {
            color: #f3f4f6 !important;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .orders-table {
            min-width: 640px;
            color: #CBD5E1;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .orders-table th {
            height: 54px;
            padding: 12px 16px;
            border-color: #303946 !important;
            background: #202938 !important;
            color: #D1D5DB !important;
            font-weight: 600;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .orders-table td {
            padding: 14px 16px;
            border-color: #303946 !important;
            color: #CBD5E1 !important;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .orders-table tbody tr:hover {
            background: #202938 !important;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .order-number {
            color: #CBD5E1 !important;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .order-total {
            color: #60A5FA !important;
            font-weight: 700;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .order-link {
            color: #60A5FA !important;
            text-decoration: none;
        }

        html.dark-mode .orders-layout > .orders-card:last-child .order-link:hover {
            color: #93C5FD !important;
        }

        @media (max-width: 650px) {
            html.dark-mode .orders-layout > .orders-card:last-child {
                padding: 16px;
            }
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) {
            padding: 24px;
            border: 1px solid #303946 !important;
            border-radius: 14px;
            background: #171C25 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) h2 {
            color: #F1F5F9 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-box {
            padding: 16px;
            border: 1px solid #303946 !important;
            border-radius: 12px;
            background: #202938 !important;
            transition: border-color .2s ease;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-box:hover {
            border-color: #3B82F6 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-box > span {
            color: #94A3B8 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-box strong {
            color: #F1F5F9 !important;
            font-weight: 600;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table {
            width: 100%;
            min-width: 540px;
            background: #171C25 !important;
            color: #CBD5E1 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table thead,
        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table tr {
            background: #171C25 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table th {
            height: 54px;
            padding: 12px 16px;
            border-color: #303946 !important;
            background: #202938 !important;
            color: #CBD5E1 !important;
            font-weight: 600;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table td {
            padding: 12px 16px;
            border-color: #303946 !important;
            background: #171C25 !important;
            color: #CBD5E1 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-product-name {
            color: #F1F5F9 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-product img {
            border-color: #303946;
            background: #fff;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table .order-total,
        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-total strong {
            color: #60A5FA !important;
            font-weight: 700;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-note {
            border: 1px solid #303946;
            background: #202938 !important;
            color: #CBD5E1 !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .detail-total {
            border-color: #303946;
            color: #E5E7EB !important;
        }

        html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .back-link {
            color: #60A5FA !important;
        }

        @media (max-width: 650px) {
            html.dark-mode .orders-layout > .orders-card:has(.detail-grid) {
                padding: 16px;
            }

            html.dark-mode .orders-layout > .orders-card:has(.detail-grid) .orders-table-wrap {
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
        }

        html.dark-mode .orders-layout {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            row-gap: 26px;
            padding: 0;
            border: 0;
            background: transparent !important;
        }

        html.dark-mode .orders-layout > .orders-card {
            position: static;
            margin: 0;
            transform: none;
            border: 1px solid #303946 !important;
            border-radius: 14px;
            box-shadow: 0 6px 18px rgba(0, 0, 0, .18);
        }

        /* =====================================================
           REDESIGNED CUSTOMER ORDER DETAIL VIEW (.od-*)
        ===================================================== */
        .od-shell {
            display: grid;
            gap: 20px;
        }

        .od-breadcrumb {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 6px;
        }

        .od-breadcrumb a {
            color: #64748b;
            text-decoration: none;
            transition: color .15s ease;
        }

        .od-breadcrumb a:hover {
            color: #2563eb;
        }

        .od-breadcrumb-sep {
            color: #94a3b8;
            font-size: 12px;
        }

        .od-breadcrumb-current {
            color: #1e293b;
            font-weight: 600;
        }

        .od-page-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .od-page-header h1 {
            margin: 0;
            font-size: 26px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.015em;
        }

        /* Two-column Order Info + Shipping Info on Desktop */
        .od-two-col {
            display: grid;
            grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr);
            gap: 20px;
            align-items: stretch;
        }

        .od-shipping-body {
            display: flex;
            flex-direction: column;
            gap: 14px;
            height: calc(100% - 38px);
        }

        .od-carrier-row {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .od-carrier-badge {
            width: 42px;
            height: 42px;
            border-radius: 10px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
            color: #1d4ed8;
            font-size: 12px;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            letter-spacing: 0.02em;
        }

        .od-tracking-box {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 2px;
        }

        .od-copy-feedback {
            padding: 8px 12px;
            border-radius: 8px;
            background: #f0fdf4;
            border: 1px solid #bbf7d0;
            color: #15803d;
            font-size: 13px;
            font-weight: 600;
        }

        .od-shipping-empty {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            padding: 16px;
            border-radius: 11px;
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            color: #64748b;
            font-size: 13.5px;
            line-height: 1.55;
        }

        .od-shipping-empty svg {
            width: 20px;
            height: 20px;
            color: #94a3b8;
            flex-shrink: 0;
            margin-top: 1px;
        }

        /* Products Card + Integrated Total Payment Row */
        .od-card--products {
            padding: 0;
            overflow: hidden;
        }

        .od-card--products .od-products-head {
            padding: 20px 24px 14px;
        }

        .od-card--products .od-table-wrap {
            padding: 0 24px 8px;
        }

        .od-total-bar {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 12px;
            width: 100%;
            padding: 18px 24px;
            background: #eff6ff;
            border-top: 1px solid #dbeafe;
            font-variant-numeric: tabular-nums;
        }

        .od-total-bar-label {
            font-size: 15.5px;
            font-weight: 700;
            color: #1e293b;
        }

        .od-total-bar-amount {
            font-size: 22px;
            font-weight: 800;
            color: #1d4ed8;
            letter-spacing: -0.01em;
        }

        /* Compact Status Badge with Icon */
        .od-status-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            width: fit-content;
            max-width: 100%;
            padding: 5px 12px;
            border-radius: 999px;
            border: 1px solid transparent;
            font-size: 13px;
            font-weight: 700;
            line-height: 1.3;
            white-space: nowrap;
        }

        .od-status-badge svg {
            width: 15px;
            height: 15px;
            flex-shrink: 0;
        }

        .od-status-badge--pending {
            background: #fef3c7;
            color: #92400e;
            border-color: #fde68a;
        }

        .od-status-badge--confirmed {
            background: #dbeafe;
            color: #1e40af;
            border-color: #bfdbfe;
        }

        .od-status-badge--shipping,
        .od-status-badge--preparing,
        .od-status-badge--processing {
            background: #ede9fe;
            color: #5b21b6;
            border-color: #ddd6fe;
        }

        .od-status-badge--completed,
        .od-status-badge--delivered {
            background: #dcfce7;
            color: #166534;
            border-color: #bbf7d0;
        }

        .od-status-badge--cancelled,
        .od-status-badge--failed {
            background: #fee2e2;
            color: #991b1b;
            border-color: #fecaca;
        }

        .od-status-badge--other {
            background: #f1f5f9;
            color: #334155;
            border-color: #cbd5e1;
        }

        /* Card Section Base */
        .od-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 22px 24px;
            box-shadow: 0 2px 10px rgba(15, 23, 42, .04);
        }

        .od-section-title {
            margin: 0 0 16px;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .od-section-title svg {
            width: 18px;
            height: 18px;
            color: #2563eb;
            flex-shrink: 0;
        }

        /* 4-Stage Progress Stepper */
        .od-stepper {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 0;
            position: relative;
            padding: 6px 0 2px;
        }

        .od-step {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            padding: 0 8px;
        }

        .od-step::before,
        .od-step::after {
            content: "";
            position: absolute;
            top: 20px;
            height: 3px;
            width: 50%;
            background: #e2e8f0;
            z-index: 0;
        }

        .od-step::before { left: 0; }
        .od-step::after { right: 0; }
        .od-step:first-child::before { display: none; }
        .od-step:last-child::after { display: none; }

        .od-step.is-done::before,
        .od-step.is-done::after,
        .od-step.is-current::before {
            background: #2563eb;
        }

        .od-step-icon {
            position: relative;
            z-index: 1;
            width: 40px;
            height: 40px;
            border-radius: 50%;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            border: 2px solid #cbd5e1;
            color: #94a3b8;
            margin-bottom: 10px;
        }

        .od-step-icon svg {
            width: 18px;
            height: 18px;
        }

        .od-step.is-done .od-step-icon {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        .od-step.is-current .od-step-icon {
            background: #eff6ff;
            border-color: #2563eb;
            color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14);
        }

        .od-step-label {
            font-size: 13px;
            font-weight: 600;
            color: #64748b;
            line-height: 1.35;
        }

        .od-step.is-done .od-step-label {
            color: #1e293b;
        }

        .od-step.is-current .od-step-label {
            color: #1d4ed8;
            font-weight: 700;
        }

        /* Cancelled Banner */
        .od-cancelled-banner {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px 18px;
            border-radius: 12px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        .od-cancelled-banner svg {
            width: 22px;
            height: 22px;
            flex-shrink: 0;
            margin-top: 1px;
            color: #dc2626;
        }

        .od-cancelled-title {
            margin: 0 0 4px;
            font-size: 15px;
            font-weight: 700;
            color: #991b1b;
        }

        .od-cancelled-meta {
            margin: 0;
            font-size: 13.5px;
            color: #7f1d1d;
            line-height: 1.5;
        }

        /* Info Cards Grid */
        .od-info-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 14px;
        }

        .od-info-item {
            padding: 14px 16px;
            border-radius: 11px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            gap: 6px;
            min-width: 0;
        }

        .od-info-item--full {
            grid-column: 1 / -1;
        }

        .od-info-label {
            font-size: 12.5px;
            font-weight: 500;
            color: #64748b;
            line-height: 1.3;
        }

        .od-info-value {
            font-size: 14.5px;
            font-weight: 600;
            color: #0f172a;
            line-height: 1.45;
            overflow-wrap: anywhere;
        }

        .od-delivery-banner {
            grid-column: 1 / -1;
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 14px 16px;
            border-radius: 11px;
            background: #eff6ff;
            border: 1px solid #bfdbfe;
        }

        .od-delivery-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #dbeafe;
            color: #1d4ed8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }

        .od-delivery-icon svg {
            width: 20px;
            height: 20px;
        }

        .od-delivery-label {
            font-size: 12.5px;
            font-weight: 600;
            color: #1d4ed8;
            display: block;
            margin-bottom: 2px;
        }

        .od-delivery-date {
            font-size: 14.5px;
            font-weight: 700;
            color: #0f172a;
        }

        .od-tracking-inline {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 10px;
            margin-top: 2px;
        }

        .od-tracking-code {
            font-weight: 700;
            color: #1d4ed8;
            letter-spacing: 0.02em;
            word-break: break-all;
        }

        .od-copy-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 7px;
            border: 1px solid #bfdbfe;
            background: #ffffff;
            color: #1d4ed8;
            font: inherit;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: background .15s ease, border-color .15s ease;
        }

        .od-copy-btn:hover {
            background: #eff6ff;
            border-color: #2563eb;
        }

        /* Responsive Products Table (Container Query + Media Fallback) */
        .od-table-wrap {
            container-type: inline-size;
            width: 100%;
            overflow-x: auto;
        }

        .od-products-table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
            font-variant-numeric: tabular-nums;
        }

        .od-products-table th {
            padding: 12px 14px;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #64748b;
            font-size: 12.5px;
            font-weight: 700;
            white-space: nowrap;
        }

        .od-products-table td {
            padding: 15px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            font-size: 14px;
            vertical-align: middle;
        }

        .od-products-table tbody tr:last-child td {
            border-bottom: 0;
        }

        .od-col-price,
        .od-col-subtotal {
            text-align: right;
            white-space: nowrap;
        }

        .od-col-qty {
            text-align: center;
            white-space: nowrap;
        }

        .od-col-subtotal {
            color: #2563eb;
            font-weight: 700;
        }

        .od-product-cell {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 220px;
        }

        .od-product-thumb {
            width: 62px;
            height: 62px;
            flex: 0 0 62px;
            object-fit: contain;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            background: #ffffff;
            padding: 4px;
        }

        .od-product-name {
            color: #0f172a;
            font-weight: 600;
            font-size: 14px;
            line-height: 1.45;
        }

        /* Order Summary Card */
        .od-summary-wrap {
            display: flex;
            justify-content: flex-end;
        }

        .od-summary-box {
            width: 100%;
            max-width: 380px;
            display: grid;
            gap: 10px;
            font-variant-numeric: tabular-nums;
        }

        .od-summary-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            font-size: 14px;
            color: #475569;
        }

        .od-summary-row strong {
            color: #0f172a;
            font-weight: 600;
        }

        .od-summary-row--discount strong {
            color: #16a34a;
        }

        .od-summary-divider {
            height: 1px;
            background: #e2e8f0;
            margin: 4px 0;
        }

        .od-summary-row--total {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }

        .od-summary-row--total strong {
            font-size: 20px;
            font-weight: 800;
            color: #2563eb;
        }

        /* Action Buttons Bar */
        .od-actions-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
        }

        .od-actions-group {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .od-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            padding: 0 18px;
            border-radius: 9px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #334155;
            font: inherit;
            font-size: 13.5px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: background .16s ease, border-color .16s ease, color .16s ease, box-shadow .16s ease;
        }

        .od-btn svg {
            width: 16px;
            height: 16px;
            flex-shrink: 0;
        }

        .od-btn:hover {
            background: #f8fafc;
            border-color: #94a3b8;
            color: #0f172a;
        }

        .od-btn--support {
            border-color: #2563eb;
            background: #2563eb;
            color: #ffffff;
        }

        .od-btn--support:hover {
            background: #1d4ed8;
            border-color: #1d4ed8;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(37, 99, 235, .22);
        }

        .od-btn--back {
            border-color: #bfdbfe;
            background: #ffffff;
            color: #1d4ed8;
        }

        .od-btn--back:hover {
            background: #eff6ff;
            border-color: #2563eb;
            color: #1e40af;
        }

        .od-btn--danger {
            border-color: #dc2626;
            background: #dc2626;
            color: #ffffff;
        }

        .od-btn--danger:hover {
            background: #b91c1c;
            border-color: #b91c1c;
            color: #ffffff;
            box-shadow: 0 4px 12px rgba(220, 38, 38, .22);
        }

        /* Responsive Stacked Table via Container Query */
        @container (width < 640px) {
            .od-products-table,
            .od-products-table tbody,
            .od-products-table tr,
            .od-products-table td {
                display: block;
                width: 100%;
            }

            .od-products-table thead {
                display: none;
            }

            .od-products-table tbody {
                display: grid;
                gap: 12px;
            }

            .od-products-table tr {
                border: 1px solid #e2e8f0;
                border-radius: 12px;
                padding: 12px 14px;
                background: #f8fafc;
            }

            .od-products-table td {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 7px 0;
                border-bottom: 1px dashed #e2e8f0;
                text-align: right;
            }

            .od-products-table td:first-child {
                display: block;
                padding-top: 0;
                padding-bottom: 10px;
                text-align: left;
            }

            .od-products-table td:last-child {
                border-bottom: 0;
                padding-bottom: 0;
            }

            .od-products-table td[data-label]::before {
                content: attr(data-label);
                font-size: 12.5px;
                font-weight: 500;
                color: #64748b;
                text-align: left;
            }

            .od-product-cell {
                min-width: 0;
            }

            .od-col-price,
            .od-col-qty,
            .od-col-subtotal {
                text-align: right;
            }
        }

        @media (max-width: 900px) {
            .od-two-col {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 720px) {
            .od-card {
                padding: 16px;
            }

            .od-card--products {
                padding: 0;
            }

            .od-card--products .od-products-head {
                padding: 16px 16px 12px;
            }

            .od-card--products .od-table-wrap {
                padding: 0 16px 12px;
            }

            .od-total-bar {
                padding: 15px 16px;
                justify-content: space-between;
            }

            .od-total-bar-amount {
                font-size: 19px;
            }

            .od-page-header h1 {
                font-size: 22px;
            }

            .od-info-grid {
                grid-template-columns: 1fr;
            }

            .od-stepper {
                grid-template-columns: 1fr;
                gap: 14px;
                padding: 4px 0;
            }

            .od-step {
                flex-direction: row;
                text-align: left;
                gap: 12px;
                padding: 0;
            }

            .od-step::before,
            .od-step::after {
                display: none;
            }

            .od-step-icon {
                width: 36px;
                height: 36px;
                margin-bottom: 0;
                flex-shrink: 0;
            }

            .od-summary-box {
                max-width: 100%;
            }

            .od-actions-bar,
            .od-actions-group {
                flex-direction: column;
                align-items: stretch;
                width: 100%;
            }

            .od-btn {
                width: 100%;
            }
        }

        /* Dark Mode Parity for Redesigned Order Detail */
        html.dark-mode .od-breadcrumb,
        html.dark-mode .od-breadcrumb a {
            color: #94a3b8;
        }

        html.dark-mode .od-breadcrumb a:hover {
            color: #60a5fa;
        }

        html.dark-mode .od-breadcrumb-current,
        html.dark-mode .od-page-header h1,
        html.dark-mode .od-total-bar-label {
            color: #f1f5f9;
        }

        html.dark-mode .od-card {
            background: #171c25;
            border-color: #303946;
            box-shadow: 0 6px 18px rgba(0, 0, 0, .2);
        }

        html.dark-mode .od-carrier-badge {
            background: #172f50;
            border-color: #1d4ed8;
            color: #60a5fa;
        }

        html.dark-mode .od-shipping-empty {
            background: #202938;
            border-color: #374151;
            color: #94a3b8;
        }

        html.dark-mode .od-total-bar {
            background: #17253a;
            border-color: #1e3a5f;
        }

        html.dark-mode .od-total-bar-amount {
            color: #60a5fa;
        }

        html.dark-mode .od-copy-feedback {
            background: #123b2a;
            border-color: #166534;
            color: #4ade80;
        }

        html.dark-mode .od-btn--back {
            background: #202938;
            border-color: #374151;
            color: #93c5fd;
        }

        html.dark-mode .od-btn--back:hover {
            background: #172f50;
            border-color: #2563eb;
            color: #ffffff;
        }

        html.dark-mode .od-section-title,
        html.dark-mode .od-info-value,
        html.dark-mode .od-product-name,
        html.dark-mode .od-delivery-date {
            color: #f1f5f9;
        }

        html.dark-mode .od-info-item {
            background: #202938;
            border-color: #303946;
        }

        html.dark-mode .od-info-label,
        html.dark-mode .od-summary-row,
        html.dark-mode .od-step-label {
            color: #94a3b8;
        }

        html.dark-mode .od-step::before,
        html.dark-mode .od-step::after {
            background: #303946;
        }

        html.dark-mode .od-step.is-done::before,
        html.dark-mode .od-step.is-done::after,
        html.dark-mode .od-step.is-current::before {
            background: #3b82f6;
        }

        html.dark-mode .od-step-icon {
            background: #202938;
            border-color: #475569;
            color: #64748b;
        }

        html.dark-mode .od-step.is-done .od-step-icon {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        html.dark-mode .od-step.is-current .od-step-icon {
            background: #172f50;
            border-color: #60a5fa;
            color: #60a5fa;
            box-shadow: 0 0 0 4px rgba(96, 165, 250, 0.16);
        }

        html.dark-mode .od-step.is-done .od-step-label {
            color: #e2e8f0;
        }

        html.dark-mode .od-step.is-current .od-step-label {
            color: #60a5fa;
        }

        html.dark-mode .od-delivery-banner {
            background: #17253a;
            border-color: #1e3a5f;
        }

        html.dark-mode .od-delivery-icon {
            background: #1e3a5f;
            color: #60a5fa;
        }

        html.dark-mode .od-delivery-label,
        html.dark-mode .od-tracking-code,
        html.dark-mode .od-col-subtotal,
        html.dark-mode .od-summary-row--total strong {
            color: #60a5fa;
        }

        html.dark-mode .od-cancelled-banner {
            background: #3b1719;
            border-color: #7f1d1d;
            color: #fecaca;
        }

        html.dark-mode .od-cancelled-title {
            color: #fca5a5;
        }

        html.dark-mode .od-cancelled-meta {
            color: #fecaca;
        }

        html.dark-mode .od-status-badge--pending {
            background: #422f0b;
            color: #facc15;
            border-color: #713f12;
        }

        html.dark-mode .od-status-badge--confirmed {
            background: #172f50;
            color: #60a5fa;
            border-color: #1d4ed8;
        }

        html.dark-mode .od-status-badge--shipping,
        html.dark-mode .od-status-badge--preparing,
        html.dark-mode .od-status-badge--processing {
            background: #312e81;
            color: #c4b5fd;
            border-color: #4c1d95;
        }

        html.dark-mode .od-status-badge--completed,
        html.dark-mode .od-status-badge--delivered {
            background: #123b2a;
            color: #4ade80;
            border-color: #166534;
        }

        html.dark-mode .od-status-badge--cancelled,
        html.dark-mode .od-status-badge--failed {
            background: #451a1a;
            color: #f87171;
            border-color: #7f1d1d;
        }

        html.dark-mode .od-products-table th {
            background: #202938;
            border-color: #303946;
            color: #cbd5e1;
        }

        html.dark-mode .od-products-table td {
            border-color: #263040;
            color: #cbd5e1;
        }

        html.dark-mode .od-product-thumb {
            border-color: #303946;
            background: #ffffff;
        }

        html.dark-mode .od-summary-divider {
            background: #303946;
        }

        html.dark-mode .od-btn {
            background: #202938;
            border-color: #374151;
            color: #e2e8f0;
        }

        html.dark-mode .od-btn:hover {
            background: #283446;
            border-color: #4b5563;
            color: #ffffff;
        }

        html.dark-mode .od-btn--support {
            background: #172f50;
            border-color: #1d4ed8;
            color: #93c5fd;
        }

        html.dark-mode .od-btn--support:hover {
            background: #1e3a5f;
            color: #ffffff;
        }

        html.dark-mode .od-copy-btn {
            background: #171c25;
            border-color: #374151;
            color: #60a5fa;
        }

        html.dark-mode .od-copy-btn:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: #ffffff;
        }

        @container (width < 640px) {
            html.dark-mode .od-products-table tr {
                background: #202938;
                border-color: #303946;
            }

            html.dark-mode .od-products-table td {
                border-color: #303946;
            }

            html.dark-mode .od-products-table td[data-label]::before {
                color: #94a3b8;
            }
        }
    </style>
</head>

<body>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="orders-page">

    <?php if (!$selectedOrder): ?>
    <div class="mo-list-back-wrap">
        <a href="<?= e($listBackUrl) ?>" class="mo-list-back-btn" id="mo-list-back-btn">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            <span>Quay lại</span>
        </a>
    </div>
    <div class="orders-heading">
        <h1>Đơn hàng của tôi</h1>
        <p>Xem lại các đơn hàng và thông tin chi tiết của bạn.</p>
    </div>
    <?php endif; ?>

    <div class="orders-layout">

        <?php if ($cancelMsg !== ""): ?>
            <div class="orders-message orders-message--success" role="status"><?= e($cancelMsg) ?></div>
        <?php endif; ?>

        <?php if ($cancelErr !== ""): ?>
            <div class="orders-message" role="alert"><?= e($cancelErr) ?></div>
        <?php endif; ?>

        <?php if ($detailError !== ""): ?>
            <div class="orders-message"><?= e($detailError) ?></div>
        <?php endif; ?>

        <?php if ($selectedOrder): ?>
            <?php
            $selStatus = (string)($selectedOrder["status"] ?? "");
            $selStatusKey = $statusClasses[$selStatus] ?? "other";
            $selStatusText = statusLabel($selStatus);

            $isCancelledOrder = in_array($selStatus, ["cancelled", "failed"], true);
            $stepMap = [
                "pending"    => 1,
                "confirmed"  => 2,
                "preparing"  => 2,
                "processing" => 2,
                "shipping"   => 3,
                "completed"  => 4,
                "delivered"  => 4,
            ];
            $currentStep = $stepMap[$selStatus] ?? 1;

            $statusBadgeIcon = static function (string $st): string {
                switch ($st) {
                    case "pending":
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>';
                    case "confirmed":
                    case "preparing":
                    case "processing":
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';
                    case "shipping":
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>';
                    case "completed":
                    case "delivered":
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6L9 17l-5-5"/></svg>';
                    case "cancelled":
                    case "failed":
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>';
                    default:
                        return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>';
                }
            };

            $orderTotalAmount = (float)$selectedOrder["total_amount"];
            $shippingProvider = trim((string)($selectedOrder["shipping_provider"] ?? ""));
            $trackingCode = trim((string)($selectedOrder["tracking_code"] ?? ""));
            $hasShippingInfo = !$isCancelledOrder && ($shippingProvider !== "" || $trackingCode !== "");

            $carrierAbbr = "";
            if ($shippingProvider !== "") {
                $upperProv = mb_strtoupper($shippingProvider, "UTF-8");
                if (strpos($upperProv, "GHN") !== false || strpos($upperProv, "GIAO HÀNG NHANH") !== false) {
                    $carrierAbbr = "GHN";
                } elseif (strpos($upperProv, "GHTK") !== false || strpos($upperProv, "TIẾT KIỆM") !== false) {
                    $carrierAbbr = "GHTK";
                } elseif (strpos($upperProv, "VIETTEL") !== false) {
                    $carrierAbbr = "VTP";
                } elseif (strpos($upperProv, "J&T") !== false) {
                    $carrierAbbr = "J&T";
                } elseif (strpos($upperProv, "SPX") !== false) {
                    $carrierAbbr = "SPX";
                }
            }
            ?>

            <div class="od-shell">
                <!-- Breadcrumb & Title -->
                <div>
                    <nav class="od-breadcrumb" aria-label="Đường dẫn điều hướng">
                        <a href="index.php">Trang chủ</a>
                        <span class="od-breadcrumb-sep" aria-hidden="true">/</span>
                        <a href="my-orders.php">Đơn hàng của tôi</a>
                        <span class="od-breadcrumb-sep" aria-hidden="true">/</span>
                        <span class="od-breadcrumb-current" aria-current="page">Chi tiết đơn hàng</span>
                    </nav>
                    <div class="od-page-header">
                        <h1>Chi tiết đơn hàng #<?= (int)$selectedOrder["order_id"] ?></h1>
                    </div>
                </div>

                <!-- Order Progress Stepper / Cancelled Banner -->
                <section class="od-card" aria-label="Tiến trình đơn hàng">
                    <?php if ($isCancelledOrder): ?>
                        <div class="od-cancelled-banner">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                            <div>
                                <p class="od-cancelled-title">Đơn hàng đã bị hủy</p>
                                <?php if (!empty($selectedOrder["cancel_reason"])): ?>
                                    <p class="od-cancelled-meta"><strong>Lý do:</strong> <?= e($selectedOrder["cancel_reason"]) ?></p>
                                <?php endif; ?>
                                <?php if (!empty($selectedOrder["cancelled_at"])): ?>
                                    <p class="od-cancelled-meta">Thời điểm hủy: <?= e(date("d/m/Y, H:i", strtotime((string)$selectedOrder["cancelled_at"]))) ?></p>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php else: ?>
                        <ol class="od-stepper" style="list-style:none;margin:0;">
                            <?php
                            $stepperStages = [
                                1 => [
                                    "label" => "Chờ xác nhận",
                                    "icon"  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>',
                                ],
                                2 => [
                                    "label" => "Đã xác nhận",
                                    "icon"  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
                                ],
                                3 => [
                                    "label" => "Đang giao",
                                    "icon"  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>',
                                ],
                                4 => [
                                    "label" => "Đã giao",
                                    "icon"  => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="9 12 11 14 15 10"/></svg>',
                                ],
                            ];
                            foreach ($stepperStages as $stepNum => $stage):
                                $stepClass = $stepNum < $currentStep ? "is-done" : ($stepNum === $currentStep ? "is-current" : "");
                            ?>
                                <li class="od-step <?= $stepClass ?>" <?= $stepNum === $currentStep ? 'aria-current="step"' : '' ?>>
                                    <span class="od-step-icon">
                                        <?php if ($stepNum < $currentStep): ?>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"/></svg>
                                        <?php else: ?>
                                            <?= $stage["icon"] ?>
                                        <?php endif; ?>
                                    </span>
                                    <span class="od-step-label"><?= e($stage["label"]) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ol>
                    <?php endif; ?>
                </section>

                <!-- Two Side-by-Side Cards: Order Info (Left) & Shipping Info (Right) -->
                <div class="od-two-col">
                    <!-- Left Card: Order Information -->
                    <section class="od-card">
                        <h2 class="od-section-title">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                            Thông tin đơn hàng
                        </h2>

                        <div class="od-info-grid">
                            <!-- Row 1: Order Date & Status -->
                            <div class="od-info-item">
                                <span class="od-info-label">Ngày đặt hàng</span>
                                <span class="od-info-value"><?= e(date("d/m/Y, H:i", strtotime((string)$selectedOrder["order_date"]))) ?></span>
                            </div>

                            <div class="od-info-item">
                                <span class="od-info-label">Trạng thái đơn hàng</span>
                                <div>
                                    <span class="od-status-badge od-status-badge--<?= e($selStatusKey) ?>">
                                        <?= $statusBadgeIcon($selStatus) ?>
                                        <span><?= e($selStatusText) ?></span>
                                    </span>
                                </div>
                            </div>

                            <!-- Row 2: Recipient & Phone -->
                            <div class="od-info-item">
                                <span class="od-info-label">Người nhận</span>
                                <span class="od-info-value"><?= e($selectedOrder["shipping_name"]) ?></span>
                            </div>

                            <div class="od-info-item">
                                <span class="od-info-label">Số điện thoại</span>
                                <span class="od-info-value"><?= e($selectedOrder["shipping_phone"]) ?></span>
                            </div>

                            <!-- Row 3: Shipping Address -->
                            <div class="od-info-item od-info-item--full">
                                <span class="od-info-label">Địa chỉ nhận hàng</span>
                                <span class="od-info-value"><?= e($selectedOrder["shipping_address"]) ?></span>
                            </div>

                            <!-- Row 4: Estimated Delivery Date -->
                            <?php if (!in_array($selStatus, ["completed", "delivered", "cancelled", "failed"], true)): ?>
                                <?php
                                $estStartRaw = $selectedOrder["estimated_delivery_start"] ?? "";
                                $estEndRaw = $selectedOrder["estimated_delivery_end"] ?? "";
                                if ($estStartRaw === "" || $estEndRaw === "") {
                                    $baseDate = new DateTimeImmutable(substr((string)($selectedOrder["order_date"] ?? "now"), 0, 10) ?: "today");
                                    $estStartRaw = $baseDate->modify("+3 days")->format("Y-m-d");
                                    $estEndRaw = $baseDate->modify("+5 days")->format("Y-m-d");
                                }
                                $estStartFmt = date("d/m/Y", strtotime($estStartRaw));
                                $estEndFmt = date("d/m/Y", strtotime($estEndRaw));
                                ?>
                                <div class="od-delivery-banner">
                                    <span class="od-delivery-icon" aria-hidden="true">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                    </span>
                                    <div>
                                        <span class="od-delivery-label">Ngày giao hàng dự kiến</span>
                                        <span class="od-delivery-date"><?= e($estStartFmt) ?> &ndash; <?= e($estEndFmt) ?></span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>

                    <!-- Right Card: Shipping Information -->
                    <section class="od-card">
                        <h2 class="od-section-title">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                            Thông tin vận chuyển
                        </h2>

                        <div class="od-shipping-body">
                            <?php if ($hasShippingInfo): ?>
                                <div class="od-info-item">
                                    <span class="od-info-label">Đơn vị vận chuyển</span>
                                    <div class="od-carrier-row">
                                        <span class="od-carrier-badge" aria-hidden="true">
                                            <?php if ($carrierAbbr !== ""): ?>
                                                <?= e($carrierAbbr) ?>
                                            <?php else: ?>
                                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13" rx="1"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>
                                            <?php endif; ?>
                                        </span>
                                        <span class="od-info-value"><?= $shippingProvider !== "" ? e($shippingProvider) : "Chưa cập nhật" ?></span>
                                    </div>
                                </div>

                                <div class="od-info-item">
                                    <span class="od-info-label">Mã vận đơn</span>
                                    <?php if ($trackingCode !== ""): ?>
                                        <div class="od-tracking-box">
                                            <span class="od-tracking-code" id="od-tracking-code-text"><?= e($trackingCode) ?></span>
                                            <button type="button" class="od-copy-btn" id="od-copy-tracking-btn"
                                                    data-od-copy="<?= e($trackingCode) ?>">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                                                <span>Sao chép</span>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <span class="od-info-value">Chưa cập nhật</span>
                                    <?php endif; ?>
                                </div>

                                <?php if ($trackingCode !== ""): ?>
                                    <div id="od-copy-feedback" class="od-copy-feedback" role="status" aria-live="polite" hidden>
                                        Đã sao chép mã vận đơn
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($selectedOrder["tracking_url"]) && preg_match('#^https?://#i', $selectedOrder["tracking_url"])): ?>
                                    <div>
                                        <a href="<?= e($selectedOrder["tracking_url"]) ?>" target="_blank" rel="noopener noreferrer" class="od-btn od-btn--back" style="width:100%;">
                                            Theo dõi hành trình vận chuyển
                                        </a>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="od-shipping-empty">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    <div>
                                        <?php if ($isCancelledOrder): ?>
                                            Đơn hàng đã bị hủy nên không có thông tin vận chuyển.
                                        <?php else: ?>
                                            Chưa có thông tin vận chuyển. Đơn vị vận chuyển và mã vận đơn sẽ hiển thị tại đây ngay khi đơn hàng được bàn giao vận chuyển.
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>

                <!-- Products Table Card (Full Width + Integrated Total Payment Row) -->
                <section class="od-card od-card--products">
                    <div class="od-products-head">
                        <h2 class="od-section-title" id="od-products-title" style="margin-bottom:0;">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                            Sản phẩm trong đơn hàng
                        </h2>
                    </div>

                    <?php if (empty($orderItems)): ?>
                        <div style="padding:0 24px 20px;">
                            <p class="od-info-label">Không có thông tin sản phẩm trong đơn hàng này.</p>
                        </div>
                    <?php else: ?>
                        <div tabindex="0" role="region" aria-labelledby="od-products-title" class="od-table-wrap">
                            <table class="od-products-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Sản phẩm</th>
                                        <th scope="col" class="od-col-price">Đơn giá</th>
                                        <th scope="col" class="od-col-qty">Số lượng</th>
                                        <th scope="col" class="od-col-subtotal">Thành tiền</th>
                                        <?php if ($selStatus === "completed"): ?>
                                            <th scope="col">Đánh giá</th>
                                        <?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($orderItems as $item): ?>
                                        <tr>
                                            <td>
                                                <div class="od-product-cell">
                                                    <?php if (!empty($item["image_url"])): ?>
                                                        <img class="od-product-thumb"
                                                             src="<?= e($item["image_url"]) ?>"
                                                             alt="<?= e($item["product_name"] ?? "Sản phẩm") ?>">
                                                    <?php endif; ?>
                                                    <div class="od-product-name">
                                                        <?= e($item["product_name"] ?? "Sản phẩm đã ngừng kinh doanh") ?>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="od-col-price" data-label="Đơn giá"><?= formatPrice($item["price"]) ?></td>
                                            <td class="od-col-qty" data-label="Số lượng"><?= (int)$item["quantity"] ?></td>
                                            <td class="od-col-subtotal" data-label="Thành tiền">
                                                <?= formatPrice((float)$item["price"] * (int)$item["quantity"]) ?>
                                            </td>
                                            <?php if ($selStatus === "completed"): ?>
                                                <td class="review-action-cell" data-label="Đánh giá">
                                                    <div>
                                                        <?php if (!empty($item["review_id"])): ?>
                                                            <span class="review-status is-reviewed"
                                                                  data-review-status="<?= (int)$item["order_detail_id"] ?>">
                                                                Đã đánh giá · <?= (int)$item["rating"] ?>/5 sao
                                                                <?= $item["review_status"] === "hidden" ? '(đang ẩn)' : '' ?>
                                                            </span>
                                                        <?php else: ?>
                                                            <span class="review-status"
                                                                  data-review-status="<?= (int)$item["order_detail_id"] ?>">Chưa đánh giá</span>
                                                        <?php endif; ?>
                                                        <button class="review-button <?= !empty($item["review_id"]) ? 'is-edit' : '' ?>"
                                                                type="button"
                                                                data-review-open
                                                                data-order-detail-id="<?= (int)$item["order_detail_id"] ?>"
                                                                data-product-name="<?= e($item["product_name"] ?? "Sản phẩm") ?>"
                                                                data-product-image="<?= e($item["image_url"] ?? "") ?>"
                                                                data-order-id="<?= (int)$selectedOrder["order_id"] ?>"
                                                                data-rating="<?= (int)($item["rating"] ?? 0) ?>"
                                                                data-comment="<?= e($item["comment"] ?? "") ?>"
                                                                data-review-status="<?= e($item["review_status"] ?? '') ?>"
                                                                data-reviewed="<?= !empty($item["review_id"]) ? '1' : '0' ?>">
                                                            <?= !empty($item["review_id"]) ? 'Chỉnh sửa' : 'Đánh giá' ?>
                                                        </button>
                                                    </div>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>

                    <!-- Integrated Total Payment Row -->
                    <div class="od-total-bar">
                        <span class="od-total-bar-label">Tổng thanh toán:</span>
                        <span class="od-total-bar-amount"><?= formatPrice($orderTotalAmount) ?></span>
                    </div>
                </section>

                <!-- Bottom Action Buttons -->
                <div class="od-actions-bar">
                    <a href="my-orders.php" class="od-btn od-btn--back">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                        Quay lại danh sách đơn hàng
                    </a>

                    <div class="od-actions-group">
                        <?php if ($selStatus === "pending"): ?>
                            <button type="button" class="od-btn od-btn--danger" onclick="openCancelOrderModal(<?= (int)$selectedOrder['order_id'] ?>)">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/></svg>
                                Hủy đơn hàng
                            </button>
                        <?php endif; ?>
                        <a href="support-center.php" class="od-btn od-btn--support">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                            Liên hệ hỗ trợ
                        </a>
                    </div>
                </div>
            </div>

            <script>
            (function () {
                var btn = document.getElementById('od-copy-tracking-btn');
                var fb = document.getElementById('od-copy-feedback');
                if (!btn) return;
                var timer = null;
                var labelEl = btn.querySelector('span');
                function onCopied() {
                    if (labelEl) labelEl.textContent = 'Đã sao chép';
                    if (fb) fb.hidden = false;
                    if (timer) window.clearTimeout(timer);
                    timer = window.setTimeout(function () {
                        if (labelEl) labelEl.textContent = 'Sao chép';
                        if (fb) fb.hidden = true;
                    }, 2200);
                }
                function fallbackCopy(val) {
                    var ta = document.createElement('textarea');
                    ta.value = val;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    var ok = false;
                    try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
                    document.body.removeChild(ta);
                    if (ok) onCopied();
                }
                btn.addEventListener('click', function () {
                    var val = btn.getAttribute('data-od-copy') || '';
                    if (!val) return;
                    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                        navigator.clipboard.writeText(val).then(onCopied).catch(function () { fallbackCopy(val); });
                    } else {
                        fallbackCopy(val);
                    }
                });
            })();
            </script>

        <?php endif; ?>

        <?php if (!$selectedOrder): ?>
        <section class="orders-card">
            <h2>Danh sách đơn hàng</h2>

            <?php if (empty($orders)): ?>

                <div class="orders-empty">
                    <h3>Bạn chưa có đơn hàng nào</h3>
                    <p>Các đơn hàng bạn đặt sẽ xuất hiện tại đây.</p>
                    <a href="products.php" class="primary-button">
                        Khám phá sản phẩm
                    </a>
                </div>

            <?php else: ?>

                <style>
                    .mo-list { display: grid; gap: 16px; }
                    .mo-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 18px 20px; box-shadow: 0 2px 10px rgba(15, 23, 42, .04); }
                    .mo-card-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; padding-bottom: 12px; border-bottom: 1px solid #f1f5f9; margin-bottom: 12px; }
                    .mo-card-id { font-weight: 800; color: #172554; font-size: 15px; }
                    .mo-card-date { color: #64748b; font-size: 13px; margin-left: 8px; }
                    .mo-items { display: grid; gap: 10px; }
                    .mo-item { display: flex; align-items: center; gap: 12px; padding: 6px 0; }
                    .mo-item.is-extra[hidden] { display: none; }
                    .mo-item img { width: 58px; height: 58px; object-fit: contain; border: 1px solid #e2e8f0; border-radius: 8px; background: #fff; flex-shrink: 0; }
                    .mo-item-info { flex: 1; min-width: 0; }
                    .mo-item-name { font-weight: 600; color: #0f172a; font-size: 14px; margin-bottom: 2px; }
                    .mo-item-meta { font-size: 12.5px; color: #64748b; }
                    .mo-item-price { font-weight: 700; color: #0f172a; font-size: 14px; white-space: nowrap; }
                    .mo-more-btn { margin-top: 6px; padding: 6px 12px; border: 1px dashed #cbd5e1; border-radius: 8px; background: #f8fafc; color: #2563eb; font: inherit; font-size: 12.5px; font-weight: 600; cursor: pointer; }
                    .mo-more-btn:hover { background: #eff6ff; border-color: #2563eb; }
                    .mo-card-foot { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 14px; margin-top: 12px; border-top: 1px solid #f1f5f9; }
                    .mo-total { font-size: 14px; color: #475569; }
                    .mo-total strong { font-size: 17px; color: #2563eb; margin-left: 6px; }
                    .mo-actions { display: flex; flex-wrap: wrap; gap: 8px; }
                    .mo-btn { display: inline-flex; align-items: center; padding: 8px 14px; border-radius: 8px; font: inherit; font-size: 13px; font-weight: 600; text-decoration: none; cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #334155; }
                    .mo-btn--primary { background: #2563eb; border-color: #2563eb; color: #fff; }
                    .mo-btn--primary:hover { background: #1d4ed8; }
                    .mo-btn--danger { background: #fef2f2; border-color: #fecaca; color: #dc2626; }
                    .mo-btn--danger:hover { background: #dc2626; border-color: #dc2626; color: #fff; }
                    html.dark-mode .mo-card { background: #161b22; border-color: #303b49; }
                    html.dark-mode .mo-card-head, html.dark-mode .mo-card-foot { border-color: #252e3a; }
                    html.dark-mode .mo-card-id, html.dark-mode .mo-item-name, html.dark-mode .mo-item-price { color: #f8fafc; }
                    html.dark-mode .mo-card-date, html.dark-mode .mo-item-meta, html.dark-mode .mo-total { color: #94a3b8; }
                    html.dark-mode .mo-more-btn { background: #1c2532; border-color: #303b49; color: #60a5fa; }
                </style>

                <div class="mo-list">
                    <?php foreach ($orders as $order):
                        $oid = (int)$order["order_id"];
                        $items = $orderItemsMap[$oid] ?? [];
                        $totalItems = count($items);
                    ?>
                    <article class="mo-card">
                        <div class="mo-card-head">
                            <div style="display:grid;gap:4px;">
                                <?php if (!in_array($order["status"] ?? "", ["completed", "cancelled"], true)):
                                    $cStart = $order["estimated_delivery_start"] ?? "";
                                    $cEnd = $order["estimated_delivery_end"] ?? "";
                                    if ($cStart === "" || $cEnd === "") {
                                        $cBase = new DateTimeImmutable(substr((string)($order["order_date"] ?? "now"), 0, 10) ?: "today");
                                        $cStart = $cBase->modify("+3 days")->format("Y-m-d");
                                        $cEnd = $cBase->modify("+5 days")->format("Y-m-d");
                                    }
                                ?>
                                    <div style="font-size:13.5px;font-weight:700;color:#1d4ed8;">
                                        Dự kiến nhận hàng: <?= e(date("d/m/Y", strtotime($cStart))) ?> &ndash; <?= e(date("d/m/Y", strtotime($cEnd))) ?>
                                    </div>
                                <?php endif; ?>
                                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:12.5px;color:#475569;">
                                    <span>Mã đơn hàng: <strong>#<?= $oid ?></strong></span>
                                </div>
                                <?php if (!empty($order["tracking_code"]) && ($order["status"] ?? "") !== "cancelled"): ?>
                                    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:8px;font-size:12.5px;color:#475569;">
                                        <span>
                                            <?php if (!empty($order["shipping_provider"])): ?>
                                                <?= e($order["shipping_provider"]) ?> ·
                                            <?php endif; ?>
                                            Mã vận chuyển: <strong><?= e($order["tracking_code"]) ?></strong>
                                        </span>
                                        <button type="button" class="mo-btn" style="padding:2px 8px;font-size:11.5px;"
                                                onclick="navigator.clipboard.writeText('<?= e($order['tracking_code']) ?>').then(()=>{var b=this;b.textContent='Đã chép';setTimeout(()=>b.textContent='Sao chép',1500);})">
                                            Sao chép
                                        </button>
                                        <?php if (!empty($order["tracking_url"]) && preg_match('#^https?://#i', $order["tracking_url"])): ?>
                                            <a href="<?= e($order["tracking_url"]) ?>" target="_blank" rel="noopener noreferrer" class="mo-btn mo-btn--primary" style="padding:2px 8px;font-size:11.5px;">
                                                Theo dõi vận chuyển
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <span class="order-status-badge order-status-badge--<?= e($statusClasses[$order["status"]] ?? "other") ?>">
                                <?= e(statusLabel($order["status"])) ?>
                            </span>
                        </div>

                        <div class="mo-items">
                            <?php foreach ($items as $idx => $it):
                                $isExtra = $idx >= 2;
                            ?>
                            <div class="mo-item <?= $isExtra ? 'is-extra' : '' ?>" <?= $isExtra ? 'hidden' : '' ?>>
                                <?php if (!empty($it["image_url"])): ?>
                                    <img src="<?= e($it["image_url"]) ?>" alt="<?= e($it["product_name"]) ?>">
                                <?php endif; ?>
                                <div class="mo-item-info">
                                    <div class="mo-item-name"><?= e($it["product_name"] ?? "Sản phẩm") ?></div>
                                    <div class="mo-item-meta">
                                        <?= e($it["category_name"] ?? "Linh kiện") ?> · SL: <?= (int)$it["quantity"] ?>
                                    </div>
                                </div>
                                <div class="mo-item-price"><?= formatPrice($it["price"]) ?></div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if ($totalItems > 2): ?>
                            <button type="button" class="mo-more-btn js-mo-more" data-extra="<?= $totalItems - 2 ?>">
                                Xem thêm sản phẩm (+<?= $totalItems - 2 ?>)
                            </button>
                        <?php endif; ?>

                        <div class="mo-card-foot">
                            <div class="mo-total">
                                Tổng thanh toán: <strong><?= formatPrice($order["total_amount"]) ?></strong>
                                <small style="display:block;color:#64748b;font-size:12px;margin-top:2px;">Mã đơn: #<?= $oid ?></small>
                                <?php if ($order["status"] === "completed" && $totalItems > 0):
                                    $reviewedCount = count(array_filter($items, static fn($x) => !empty($x["review_id"])));
                                ?>
                                    <span style="margin-left:10px;font-size:12.5px;color:#64748b;">
                                        (Đã đánh giá <?= $reviewedCount ?>/<?= $totalItems ?> sản phẩm)
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="mo-actions">
                                <?php if ($order["status"] === "pending"): ?>
                                    <button type="button" class="mo-btn mo-btn--danger" onclick="openCancelOrderModal(<?= $oid ?>)">Hủy đơn hàng</button>
                                <?php endif; ?>
                                <?php if ($order["status"] === "cancelled" && !empty($order["cancel_reason"])): ?>
                                    <div style="width:100%;font-size:12.5px;color:#991b1b;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:6px 10px;">
                                        <strong>Lý do hủy:</strong> <?= e($order["cancel_reason"]) ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($order["status"] === "completed" && !empty($items)):
                                    $targetItem = $items[0];
                                    foreach ($items as $cand) {
                                        if (empty($cand["review_id"])) {
                                            $targetItem = $cand;
                                            break;
                                        }
                                    }
                                    $allReviewed = !empty($targetItem["review_id"]);
                                ?>
                                    <?php if ($allReviewed): ?>
                                        <a class="mo-btn"
                                           style="background:#f59e0b;border-color:#f59e0b;color:#fff;"
                                           href="product-detail.php?id=<?= (int)$targetItem["product_id"] ?>&review_id=<?= (int)$targetItem["review_id"] ?>">
                                            Đánh giá
                                        </a>
                                    <?php else: ?>
                                        <button type="button"
                                                class="mo-btn js-open-review"
                                                data-review-open
                                                style="background:#f59e0b;border-color:#f59e0b;color:#fff;"
                                                data-order-id="<?= $oid ?>"
                                                data-order-detail-id="<?= (int)$targetItem["order_detail_id"] ?>"
                                                data-product-name="<?= e($targetItem["product_name"] ?? "Sản phẩm") ?>"
                                                data-product-image="<?= e($targetItem["image_url"] ?? "") ?>"
                                                data-rating="5"
                                                data-comment=""
                                                data-mode="create">
                                            Đánh giá
                                        </button>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <a class="mo-btn mo-btn--primary" href="my-orders.php?order_id=<?= $oid ?>&page=<?= $page ?>">
                                    Xem chi tiết
                                </a>
                            </div>
                        </div>
                    </article>
                    <?php endforeach; ?>
                </div>

                <script>
                document.querySelectorAll('.js-mo-more').forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var card = btn.closest('.mo-card');
                        if (!card) return;
                        var extras = card.querySelectorAll('.mo-item.is-extra');
                        var expanded = btn.getAttribute('data-expanded') === '1';
                        extras.forEach(function (el) { el.hidden = expanded; });
                        btn.setAttribute('data-expanded', expanded ? '0' : '1');
                        btn.textContent = expanded ? ('Xem thêm sản phẩm (+' + btn.getAttribute('data-extra') + ')') : 'Thu gọn';
                    });
                });
                </script>

                <?php if ($totalPages > 1): ?>
                    <nav class="orders-pagination" aria-label="Phân trang đơn hàng">
                        <?php if ($page > 1): ?>
                            <a href="my-orders.php?page=<?= $page - 1 ?>">Trước</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <span class="current"><?= $i ?></span>
                            <?php else: ?>
                                <a href="my-orders.php?page=<?= $i ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="my-orders.php?page=<?= $page + 1 ?>">Sau</a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>

            <?php endif; ?>
        </section>
        <?php endif; ?>

    </div>

</main>

<?php if (!empty($_SESSION["user_id"])): ?>
<div class="review-modal" id="review-modal" hidden>
    <section class="review-dialog" role="dialog" aria-modal="true"
             aria-labelledby="review-dialog-title">
        <h2 id="review-dialog-title">Đánh giá sản phẩm</h2>
        <div class="review-product">
            <img id="review-product-image" src="" alt="" hidden>
            <div>
                <div class="review-product-name" id="review-product-name"></div>
                <div class="review-product-order">Đơn hàng #<span id="review-order-id-label"><?= $selectedOrder ? (int)$selectedOrder["order_id"] : "" ?></span></div>
            </div>
        </div>
        <form id="review-form">
            <input type="hidden" name="order_detail_id" id="review-order-detail-id">
            <div class="review-star-picker" role="group" aria-label="Chọn số sao">
                <?php for ($star = 1; $star <= 5; $star++): ?>
                    <button class="review-star" type="button" data-rating="<?= $star ?>"
                            aria-label="<?= $star ?> sao" aria-pressed="false">★</button>
                <?php endfor; ?>
            </div>
            <label class="review-comment-label" for="review-comment">Nhận xét</label>
            <textarea class="review-comment" id="review-comment" name="comment" maxlength="1000"
                      placeholder="Hãy chia sẻ trải nghiệm của bạn về sản phẩm..."></textarea>
            <p class="review-form-error" id="review-form-error" role="alert"></p>
            <div class="review-modal-actions">
                <button class="review-cancel" id="review-cancel" type="button">Hủy</button>
                <button class="review-submit" id="review-submit" type="submit">Gửi đánh giá</button>
            </div>
        </form>
    </section>
</div>
<div class="review-toast" id="review-toast" role="status" aria-live="polite" hidden></div>
<script>
(function () {
    var modal = document.getElementById('review-modal');
    var form = document.getElementById('review-form');
    var stars = Array.from(modal.querySelectorAll('.review-star'));
    var error = document.getElementById('review-form-error');
    var submit = document.getElementById('review-submit');
    var toast = document.getElementById('review-toast');
    var selectedRating = 0;
    var activeButton = null;
    var previousFocus = null;
    var busy = false;

    function setRating(rating) {
        selectedRating = rating;
        stars.forEach(function (star) {
            var selected = Number(star.dataset.rating) <= rating;
            star.classList.toggle('is-selected', selected);
            star.setAttribute('aria-pressed', Number(star.dataset.rating) === rating ? 'true' : 'false');
        });
    }

    function closeModal() {
        if (busy) return;
        modal.hidden = true;
        if (previousFocus) previousFocus.focus();
    }

    document.querySelectorAll('[data-review-open]').forEach(function (button) {
        button.addEventListener('click', function () {
            activeButton = button;
            previousFocus = button;
            document.getElementById('review-order-detail-id').value = button.dataset.orderDetailId;
            var orderIdLabel = document.getElementById('review-order-id-label');
            if (orderIdLabel && button.dataset.orderId) {
                orderIdLabel.textContent = button.dataset.orderId;
            }
            document.getElementById('review-product-name').textContent = button.dataset.productName;
            var image = document.getElementById('review-product-image');
            image.hidden = !button.dataset.productImage;
            image.src = button.dataset.productImage || '';
            image.alt = button.dataset.productName;
            document.getElementById('review-comment').value = button.dataset.comment || '';
            setRating(Number(button.dataset.rating) || 0);
            error.textContent = '';
            var isViewOnly = button.dataset.mode === 'view';
            document.getElementById('review-dialog-title').textContent = isViewOnly ? 'Đánh giá của bạn' : 'Đánh giá sản phẩm';
            document.getElementById('review-comment').readOnly = isViewOnly;
            stars.forEach(function (s) { s.disabled = isViewOnly; });
            submit.hidden = isViewOnly;
            submit.textContent = 'Gửi đánh giá';
            modal.hidden = false;
            if (!isViewOnly) stars[0].focus();
        });
    });

    stars.forEach(function (star) {
        star.addEventListener('click', function () {
            setRating(Number(star.dataset.rating));
            error.textContent = '';
        });
    });

    document.getElementById('review-cancel').addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && !modal.hidden) closeModal();
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        if (busy) return;
        if (selectedRating < 1 || selectedRating > 5) {
            error.textContent = 'Vui lòng chọn số sao trước khi gửi.';
            return;
        }

        busy = true;
        submit.disabled = true;
        submit.textContent = 'Đang gửi...';
        error.textContent = '';

        try {
            var response = await fetch(<?= json_encode(app_url('review-action.php')) ?>, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': <?= json_encode($_SESSION["csrf_token"] ?? "") ?>
                },
                body: JSON.stringify({
                    mode: activeButton.dataset.reviewed === '1' ? 'update' : 'create',
                    order_detail_id: Number(document.getElementById('review-order-detail-id').value),
                    rating: selectedRating,
                    comment: document.getElementById('review-comment').value
                })
            });
            var result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'Không thể lưu đánh giá.');

            var status = document.querySelector('[data-review-status="' + activeButton.dataset.orderDetailId + '"]');
            status.classList.add('is-reviewed');
            status.textContent = 'Đã đánh giá · ' + result.rating + '/5 sao'
                + (activeButton.dataset.reviewStatus === 'hidden' ? ' (đang ẩn)' : '');
            activeButton.classList.add('is-edit');
            activeButton.textContent = 'Chỉnh sửa';
            activeButton.dataset.reviewed = '1';
            activeButton.dataset.rating = String(result.rating);
            activeButton.dataset.comment = result.comment;
            modal.hidden = true;
            toast.textContent = result.message;
            toast.hidden = false;
            window.setTimeout(function () { toast.hidden = true; }, 3500);
        } catch (requestError) {
            error.textContent = requestError.message || 'Đã xảy ra lỗi. Vui lòng thử lại.';
        } finally {
            busy = false;
            submit.disabled = false;
            submit.textContent = activeButton && activeButton.dataset.reviewed === '1' ? 'Lưu chỉnh sửa' : 'Gửi đánh giá';
        }
    });
})();
</script>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php
$cancelFormAction = $selectedOrder
    ? "my-orders.php?order_id=" . (int)$selectedOrder["order_id"] . "&page=" . $page
    : "my-orders.php?page=" . $page;
?>
<div id="cancel-order-modal" onclick="if(event.target===this)closeCancelOrderModal()" style="display:none;position:fixed;inset:0;z-index:2100;background:rgba(15,23,42,.5);align-items:center;justify-content:center;padding:16px;">
    <form method="POST" action="<?= e($cancelFormAction) ?>" id="cancel-order-form" onsubmit="return validateCancelOrderForm()" style="background:#fff;border-radius:16px;max-width:460px;width:100%;padding:22px 24px;box-shadow:0 20px 50px rgba(15,23,42,.24);color:#0f172a;">
        <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
        <input type="hidden" name="action" value="cancel_order">
        <input type="hidden" name="order_id" id="co-order-id" value="">
        <h3 style="margin:0 0 4px;font-size:18px;font-weight:800;color:#b91c1c;">Hủy đơn hàng</h3>
        <div style="font-size:13px;color:#475569;margin-bottom:12px;">Mã đơn hàng: <strong id="co-order-label"></strong></div>
        <p style="margin:0 0 10px;font-size:13.5px;font-weight:600;">Vui lòng chọn lý do bạn muốn hủy đơn hàng.</p>
        <div style="display:flex;flex-direction:column;gap:8px;font-size:13.5px;margin-bottom:12px;">
            <?php foreach ([
                "Tôi muốn thay đổi sản phẩm hoặc số lượng.",
                "Tôi muốn thay đổi địa chỉ hoặc thông tin nhận hàng.",
                "Tôi muốn thay đổi phương thức thanh toán.",
                "Tôi tìm được sản phẩm khác phù hợp hơn.",
                "Tôi không còn nhu cầu mua hàng.",
                "Tôi đặt nhầm đơn hàng.",
                "Lý do khác",
            ] as $idx => $reasonText): ?>
            <label style="display:flex;align-items:flex-start;gap:8px;cursor:pointer;margin:0;">
                <input type="radio" name="cancel_reason" value="<?= e($reasonText) ?>" style="margin-top:3px;" onchange="toggleCancelOtherInput()">
                <span><?= e($reasonText) ?></span>
            </label>
            <?php endforeach; ?>
        </div>
        <div id="co-other-wrap" style="display:none;margin-bottom:12px;">
            <textarea name="cancel_reason_other" id="co-other-text" rows="2" maxlength="400" placeholder="Nhập lý do hủy đơn cụ thể..." style="width:100%;border:1px solid #cbd5e1;border-radius:8px;padding:8px 10px;font-size:13.5px;box-sizing:border-box;"></textarea>
        </div>
        <div id="co-error" style="display:none;color:#b91c1c;background:#fef2f2;border:1px solid #fecaca;border-radius:8px;padding:6px 10px;font-size:12.5px;margin-bottom:12px;"></div>
        <div style="display:flex;justify-content:flex-end;gap:8px;">
            <button type="button" onclick="closeCancelOrderModal()" style="padding:8px 16px;border-radius:8px;border:1px solid #cbd5e1;background:#fff;color:#334155;font-size:13.5px;font-weight:600;cursor:pointer;">Quay lại</button>
            <button type="submit" style="padding:8px 16px;border-radius:8px;border:none;background:#dc2626;color:#fff;font-size:13.5px;font-weight:600;cursor:pointer;">Xác nhận hủy</button>
        </div>
    </form>
</div>
<script>
function openCancelOrderModal(orderId) {
    document.getElementById('co-order-id').value = String(orderId);
    document.getElementById('co-order-label').textContent = '#' + orderId;
    document.querySelectorAll('#cancel-order-form input[name="cancel_reason"]').forEach(r => r.checked = false);
    document.getElementById('co-other-text').value = '';
    document.getElementById('co-other-wrap').style.display = 'none';
    document.getElementById('co-error').style.display = 'none';
    document.getElementById('cancel-order-modal').style.display = 'flex';
}
function closeCancelOrderModal() {
    document.getElementById('cancel-order-modal').style.display = 'none';
}
function toggleCancelOtherInput() {
    const picked = document.querySelector('#cancel-order-form input[name="cancel_reason"]:checked');
    const isOther = picked && picked.value === 'Lý do khác';
    document.getElementById('co-other-wrap').style.display = isOther ? 'block' : 'none';
    if (isOther) document.getElementById('co-other-text').focus();
}
function validateCancelOrderForm() {
    const err = document.getElementById('co-error');
    const picked = document.querySelector('#cancel-order-form input[name="cancel_reason"]:checked');
    if (!picked) {
        err.textContent = 'Vui lòng chọn một lý do hủy đơn hàng.';
        err.style.display = 'block';
        return false;
    }
    if (picked.value === 'Lý do khác' && document.getElementById('co-other-text').value.trim() === '') {
        err.textContent = 'Vui lòng nhập nội dung lý do khác.';
        err.style.display = 'block';
        return false;
    }
    err.style.display = 'none';
    return true;
}
</script>
</body>
</html>

