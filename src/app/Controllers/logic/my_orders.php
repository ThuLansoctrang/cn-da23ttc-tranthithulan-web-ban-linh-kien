
<?php
$conn = \App\Core\Database::getConnection();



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

                        require_once dirname(__DIR__, 3) . '/includes/notification.php';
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


