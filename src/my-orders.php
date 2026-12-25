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
                    ngay_giao_du_kien_tu AS estimated_delivery_start, ngay_giao_du_kien_den AS estimated_delivery_end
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
            padding: 14px;
            border-radius: 10px;
            color: #b91c1c;
            background: #fef2f2;
            border: 1px solid #fecaca;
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
    </style>
</head>

<body>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="orders-page">

    <div class="orders-heading">
        <h1>Đơn hàng của tôi</h1>
        <p>Xem lại các đơn hàng và thông tin chi tiết của bạn.</p>
    </div>

    <div class="orders-layout">

        <?php if ($detailError !== ""): ?>
            <div class="orders-message"><?= e($detailError) ?></div>
        <?php endif; ?>

        <?php if ($selectedOrder): ?>

            <section class="orders-card">
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:20px;">
                    <a href="my-orders.php" class="btn-back">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại danh sách đơn hàng
                    </a>
                </div>

                <div class="detail-grid">
                    <div class="detail-box">
                        <span>Ngày đặt hàng</span>
                        <strong><?= e(date("d/m/Y, H:i", strtotime((string)$selectedOrder["order_date"]))) ?></strong>
                    </div>

                    <div class="detail-box">
                        <span>Trạng thái</span>
                        <strong>
                            <span class="order-status-badge order-status-badge--<?= e($statusClasses[$selectedOrder["status"]] ?? "other") ?>">
                                <?= e(statusLabel($selectedOrder["status"])) ?>
                            </span>
                        </strong>
                    </div>

                    <div class="detail-box">
                        <span>Người nhận</span>
                        <strong><?= e($selectedOrder["shipping_name"]) ?></strong>
                    </div>

                    <div class="detail-box">
                        <span>Số điện thoại</span>
                        <strong><?= e($selectedOrder["shipping_phone"]) ?></strong>
                    </div>

                    <div class="detail-box" style="grid-column:1/-1;">
                        <span>Địa chỉ nhận hàng</span>
                        <strong><?= e($selectedOrder["shipping_address"]) ?></strong>
                    </div>

                    <?php if (!in_array($selectedOrder["status"] ?? "", ["completed", "cancelled"], true)): ?>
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
                        <div class="detail-box" style="grid-column:1/-1;background:#eff6ff;border-color:#bfdbfe;">
                            <span style="color:#1d4ed8;">Dự kiến giao hàng</span>
                            <strong style="color:#0f172a;"><?= e($estStartFmt) ?> &ndash; <?= e($estEndFmt) ?></strong>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($selectedOrder["tracking_code"]) && ($selectedOrder["status"] ?? "") !== "cancelled"): ?>
                        <div class="detail-box" style="grid-column:1/-1;">
                            <span>Thông tin vận chuyển</span>
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;margin-top:4px;">
                                <?php if (!empty($selectedOrder["shipping_provider"])): ?>
                                    <strong><?= e($selectedOrder["shipping_provider"]) ?></strong> ·
                                <?php endif; ?>
                                <strong>Mã vận đơn: <?= e($selectedOrder["tracking_code"]) ?></strong>
                                <button type="button" class="mo-btn" style="padding:4px 10px;font-size:12px;"
                                        onclick="navigator.clipboard.writeText('<?= e($selectedOrder['tracking_code']) ?>').then(()=>{this.textContent='Đã chép';})">
                                    Sao chép
                                </button>
                                <?php if (!empty($selectedOrder["tracking_url"]) && preg_match('#^https?://#i', $selectedOrder["tracking_url"])): ?>
                                    <a href="<?= e($selectedOrder["tracking_url"]) ?>" target="_blank" rel="noopener noreferrer" class="mo-btn mo-btn--primary" style="padding:4px 10px;font-size:12px;">
                                        Theo dõi vận chuyển
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    <?php if (($selectedOrder["status"] ?? "") === "cancelled" && !empty($selectedOrder["cancel_reason"])): ?>
                        <div class="detail-box" style="grid-column:1/-1;background:#fef2f2;border-color:#fecaca;">
                            <span style="color:#991b1b;">Lý do hủy đơn hàng</span>
                            <strong style="color:#7f1d1d;"><?= e($selectedOrder["cancel_reason"]) ?></strong>
                        </div>
                    <?php endif; ?>
                </div>

                <h2>Sản phẩm trong đơn hàng</h2>

                <?php if (empty($orderItems)): ?>
                    <p>Không có thông tin sản phẩm trong đơn hàng này.</p>
                <?php else: ?>

                    <div class="orders-table-wrap">
                        <table class="orders-table">
                            <thead>
                                <tr>
                                    <th>Sản phẩm</th>
                                    <th>Đơn giá</th>
                                    <th>Số lượng</th>
                                    <th>Thành tiền</th>
                                    <?php if ($selectedOrder["status"] === "completed"): ?>
                                        <th>Đánh giá</th>
                                    <?php endif; ?>
                                </tr>
                            </thead>

                            <tbody>
                                <?php foreach ($orderItems as $item): ?>
                                    <tr>
                                        <td>
                                            <div class="detail-product">
                                                <?php if (!empty($item["image_url"])): ?>
                                                    <img
                                                        src="<?= e($item["image_url"]) ?>"
                                                        alt="<?= e($item["product_name"] ?? "Sản phẩm") ?>">
                                                <?php endif; ?>

                                                <div class="detail-product-name">
                                                    <?= e($item["product_name"] ?? "Sản phẩm đã ngừng kinh doanh") ?>
                                                </div>
                                            </div>
                                        </td>

                                        <td><?= formatPrice($item["price"]) ?></td>
                                        <td><?= (int)$item["quantity"] ?></td>
                                        <td class="order-total">
                                            <?= formatPrice($item["price"] * $item["quantity"]) ?>
                                        </td>
                                        <?php if ($selectedOrder["status"] === "completed"): ?>
                                        <td class="review-action-cell">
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
                                        </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                <?php endif; ?>

                <?php if (!empty($selectedOrder["note"])): ?>
                    <div class="detail-note">
                        <strong>Ghi chú:</strong>
                        <?= e($selectedOrder["note"]) ?>
                    </div>
                <?php endif; ?>

                <div class="detail-total">
                    <span>Tổng đơn hàng</span>
                    <strong><?= formatPrice($selectedOrder["total_amount"]) ?></strong>
                </div>

                <?php if (($selectedOrder["status"] ?? "") === "pending"): ?>
                    <style>
                        .mo-cancel-footer {
                            margin-top: 20px;
                            display: flex;
                            flex-direction: column;
                            align-items: flex-end;
                            gap: 8px;
                        }
                        .mo-cancel-hint {
                            font-size: 13px;
                            color: #64748b;
                            margin: 0;
                        }
                        .mo-cancel-solid {
                            display: inline-flex;
                            align-items: center;
                            justify-content: center;
                            gap: 8px;
                            height: 42px;
                            padding: 10px 20px;
                            border: none;
                            border-radius: 8px;
                            background: #DC3545;
                            color: #ffffff;
                            font-size: 14px;
                            font-weight: 600;
                            cursor: pointer;
                            transition: background 0.2s ease, box-shadow 0.2s ease, transform 0.12s ease;
                        }
                        .mo-cancel-solid:hover {
                            background: #BB2D3B;
                            box-shadow: 0 6px 16px rgba(220, 53, 69, 0.28);
                        }
                        .mo-cancel-solid:active {
                            transform: scale(0.97);
                        }
                    </style>
                    <div class="mo-cancel-footer">
                        <button type="button" class="mo-cancel-solid" onclick="openCancelOrderModal(<?= (int)$selectedOrder['order_id'] ?>)">
                            <i class="fa-solid fa-trash-can" aria-hidden="true"></i>Hủy đơn hàng
                        </button>
                    </div>
                <?php endif; ?>
            </section>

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

<div id="cancel-order-modal" style="display:none;position:fixed;inset:0;z-index:2100;background:rgba(15,23,42,.5);align-items:center;justify-content:center;padding:16px;">
    <form method="POST" action="my-orders.php?page=<?= $page ?>" id="cancel-order-form" onsubmit="return validateCancelOrderForm()" style="background:#fff;border-radius:16px;max-width:460px;width:100%;padding:22px 24px;box-shadow:0 20px 50px rgba(15,23,42,.24);color:#0f172a;">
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

