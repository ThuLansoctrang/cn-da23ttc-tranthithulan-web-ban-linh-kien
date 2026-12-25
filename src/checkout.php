<?php
require_once __DIR__ . '/config/database.php';



function formatPrice($price) {
    return number_format((float)$price, 0, ",", ".") . " đ";
}

// Kiểm tra đăng nhập
if (empty($_SESSION["user_id"])) {
    $_SESSION["redirect_after_login"] = "checkout.php";
    header("Location: auth/login.php");
    exit;
}

$userId = (int)$_SESSION["user_id"];

// Tạo mã bảo vệ biểu mẫu
if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$error = "";
$successOrderId = isset($_GET["success"])
    ? (int)$_GET["success"]
    : 0;

// Lấy giỏ hàng đang hoạt động
function getCheckoutCart(PDO $conn, int $userId) {
    $stmt = $conn->prepare(
        "SELECT ma_gio_hang AS cart_id
         FROM gio_hang
         WHERE ma_nguoi_dung = ? AND trang_thai = 'active'
         ORDER BY ma_gio_hang DESC
         LIMIT 1"
    );
    $stmt->execute([$userId]);

    return $stmt->fetch();
}

// Lấy sản phẩm trong giỏ hàng
function getCheckoutItems(PDO $conn, int $cartId) {
    $sql = "
        SELECT
            ci.ma_chi_tiet_gio_hang AS cart_item_id,
            ci.ma_san_pham AS product_id,
            ci.so_luong AS cart_quantity,
            p.ten_san_pham AS product_name,
            COALESCE((SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1), p.gia_ban) AS price,
            p.so_luong AS stock,
            p.trang_thai AS product_status,
            c.trang_thai AS category_status,
            (
                SELECT pi.duong_dan_anh
                FROM hinh_anh_san_pham pi
                WHERE pi.ma_san_pham = p.ma_san_pham
                ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
                LIMIT 1
            ) AS image_url
        FROM chi_tiet_gio_hang ci
        JOIN san_pham p ON p.ma_san_pham = ci.ma_san_pham
        JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
        WHERE ci.ma_gio_hang = ?
        ORDER BY ci.ma_chi_tiet_gio_hang DESC
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([$cartId]);

    return $stmt->fetchAll();
}

$cart = getCheckoutCart($conn, $userId);
$items = $cart ? getCheckoutItems($conn, (int)$cart["cart_id"]) : [];

$totalAmount = 0;

foreach ($items as $item) {
    $totalAmount += (float)$item["price"] * (int)$item["cart_quantity"];
}

// Lấy thông tin tài khoản và danh sách địa chỉ đã lưu
$userStmt = $conn->prepare("SELECT ho_ten AS full_name, so_dien_thoai AS phone FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
$userStmt->execute([$userId]);
$accountUser = $userStmt->fetch(PDO::FETCH_ASSOC) ?: ['full_name' => '', 'phone' => ''];

$addrStmt = $conn->prepare("SELECT ma_dia_chi AS address_id, ma_nguoi_dung AS user_id, ten_nguoi_nhan AS recipient_name, so_dien_thoai AS phone, tinh_thanh AS province, quan_huyen AS district, phuong_xa AS ward, dia_chi_chi_tiet AS address_detail, loai_dia_chi AS address_type, mac_dinh AS is_default, ngay_tao AS created_at FROM dia_chi WHERE ma_nguoi_dung = ? ORDER BY mac_dinh DESC, ma_dia_chi DESC");
$addrStmt->execute([$userId]);
$savedAddresses = $addrStmt->fetchAll(PDO::FETCH_ASSOC);

// Xử lý cập nhật địa chỉ đã lưu ngay tại checkout
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") === "edit_saved_address") {
    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } else {
        $editAddrId = (int)($_POST["address_id"] ?? 0);
        $eName = trim($_POST["recipient_name"] ?? "");
        $ePhone = trim($_POST["phone"] ?? "");
        $eProv = trim($_POST["province"] ?? "");
        $eWard = trim($_POST["ward"] ?? "");
        $eDetail = trim($_POST["address_detail"] ?? "");
        $eType = in_array($_POST["address_type"] ?? "", ["home", "office", "other"], true) ? $_POST["address_type"] : "home";

        if ($editAddrId <= 0 || $eName === "" || $ePhone === "" || $eProv === "" || $eWard === "" || $eDetail === "") {
            $error = "Vui lòng điền đầy đủ thông tin địa chỉ.";
        } elseif (!preg_match('/^(0|\+84)[0-9]{8,10}$/', $ePhone)) {
            $error = "Số điện thoại không hợp lệ.";
        } else {
            $updAddr = $conn->prepare(
                "UPDATE dia_chi SET ten_nguoi_nhan = ?, so_dien_thoai = ?, tinh_thanh = ?, quan_huyen = '', phuong_xa = ?, dia_chi_chi_tiet = ?, loai_dia_chi = ? WHERE ma_dia_chi = ? AND ma_nguoi_dung = ?"
            );
            $updAddr->execute([$eName, $ePhone, $eProv, $eWard, $eDetail, $eType, $editAddrId, $userId]);
            $_SESSION["checkout_addr_success"] = "Đã cập nhật lại địa chỉ giao hàng.";
            header("Location: checkout.php");
            exit;
        }
    }
}

// Xử lý đặt hàng
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["action"] ?? "") !== "edit_saved_address") {
    $addressMode = $_POST["address_mode"] ?? (!empty($savedAddresses) ? "saved" : "account");
    $shippingName = trim($_POST["shipping_name"] ?? "");
    $shippingPhone = trim($_POST["shipping_phone"] ?? "");
    $shippingAddress = trim($_POST["shipping_address"] ?? "");
    $note = trim($_POST["note"] ?? "");
    $csrfToken = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_token"], $csrfToken)) {
        $error = "Phiên làm việc không hợp lệ. Vui lòng tải lại trang.";
    } elseif ($addressMode === "saved") {
        $selectedAddrId = (int)($_POST["selected_address_id"] ?? 0);
        $pickStmt = $conn->prepare("SELECT ma_dia_chi AS address_id, ma_nguoi_dung AS user_id, ten_nguoi_nhan AS recipient_name, so_dien_thoai AS phone, tinh_thanh AS province, quan_huyen AS district, phuong_xa AS ward, dia_chi_chi_tiet AS address_detail, loai_dia_chi AS address_type, mac_dinh AS is_default, ngay_tao AS created_at FROM dia_chi WHERE ma_dia_chi = ? AND ma_nguoi_dung = ? LIMIT 1");
        $pickStmt->execute([$selectedAddrId, $userId]);
        $picked = $pickStmt->fetch(PDO::FETCH_ASSOC);
        if (!$picked) {
            $error = "Vui lòng chọn một địa chỉ giao hàng hợp lệ.";
        } else {
            $shippingName = trim((string)$picked["recipient_name"]);
            $shippingPhone = trim((string)$picked["phone"]);
            $parts = array_filter([
                trim((string)($picked["address_detail"] ?? "")),
                trim((string)($picked["ward"] ?? "")),
                trim((string)($picked["district"] ?? "")),
                trim((string)($picked["province"] ?? "")),
            ], static fn($p) => $p !== "");
            $shippingAddress = implode(", ", $parts);
        }
    } elseif ($addressMode === "account") {
        $accProvince = trim($_POST["account_province"] ?? "");
        $accWard = trim($_POST["account_ward"] ?? "");
        $accDetail = trim($_POST["account_address_detail"] ?? "");
        if ($accProvince !== "" && $accWard !== "" && $accDetail !== "") {
            $shippingAddress = "$accDetail, $accWard, $accProvince";
        } elseif ($shippingAddress === "") {
            $error = "Vui lòng chọn đầy đủ Tỉnh/Thành phố, Phường/Xã và nhập địa chỉ cụ thể.";
        }
    } elseif ($addressMode === "new_address") {
        $newName = trim($_POST["new_recipient_name"] ?? "");
        $newPhone = trim($_POST["new_phone"] ?? "");
        $newProvince = trim($_POST["new_province"] ?? "");
        $newWard = trim($_POST["new_ward"] ?? "");
        $newDetail = trim($_POST["new_address_detail"] ?? "");
        $newType = in_array($_POST["new_address_type"] ?? "", ["home", "office", "other"], true)
            ? $_POST["new_address_type"] : "home";

        if ($newName === "" || $newPhone === "" || $newProvince === "" || $newWard === "" || $newDetail === "") {
            $error = "Vui lòng điền đầy đủ thông tin địa chỉ mới.";
        } elseif (!preg_match('/^(0|\+84)[0-9]{8,10}$/', $newPhone)) {
            $error = "Số điện thoại địa chỉ mới không hợp lệ.";
        } else {
            $shippingName = $newName;
            $shippingPhone = $newPhone;
            $shippingAddress = "$newDetail, $newWard, $newProvince";
            $accProvince = $newProvince;
            $accWard = $newWard;
            $accDetail = $newDetail;
            $accAddrType = $newType;
        }
    }

    if ($error === "" && ($shippingName === "" || $shippingPhone === "" || $shippingAddress === "")) {
        $error = "Vui lòng nhập đầy đủ họ tên, số điện thoại và địa chỉ nhận hàng.";
    } elseif ($error === "" && (
        mb_strlen($shippingName) > 150 ||
        mb_strlen($shippingPhone) > 30 ||
        mb_strlen($shippingAddress) > 500 ||
        mb_strlen($note) > 1000
    )) {
        $error = "Thông tin nhập vào quá dài. Vui lòng kiểm tra lại.";
    } elseif ($error === "" && !preg_match('/^[0-9+\s().-]{9,20}$/', $shippingPhone)) {
        $error = "Số điện thoại không hợp lệ.";
    } elseif ($error === "") {
        try {
            $conn->beginTransaction();

            // Khóa giỏ hàng để tránh xử lý đồng thời
            $cartStmt = $conn->prepare(
                "SELECT ma_gio_hang AS cart_id
                 FROM gio_hang
                 WHERE ma_nguoi_dung = ? AND trang_thai = 'active'
                 ORDER BY ma_gio_hang DESC
                 LIMIT 1
                 FOR UPDATE"
            );
            $cartStmt->execute([$userId]);
            $lockedCart = $cartStmt->fetch();

            if (!$lockedCart) {
                throw new RuntimeException("Giỏ hàng không tồn tại.");
            }

            $cartId = (int)$lockedCart["cart_id"];

            // Đọc lại sản phẩm và khóa các dòng sản phẩm
            $itemStmt = $conn->prepare(
                "SELECT
                    ci.ma_san_pham AS product_id,
                    ci.so_luong AS cart_quantity,
                    p.ten_san_pham AS product_name,
                    COALESCE((SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1), p.gia_ban) AS price,
                    p.so_luong AS stock,
                    p.trang_thai AS product_status,
                    c.trang_thai AS category_status
                 FROM chi_tiet_gio_hang ci
                 JOIN san_pham p ON p.ma_san_pham = ci.ma_san_pham
                 JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
                 WHERE ci.ma_gio_hang = ?
                 ORDER BY ci.ma_san_pham
                 FOR UPDATE"
            );
            $itemStmt->execute([$cartId]);
            $orderItems = $itemStmt->fetchAll();

            if (!$orderItems) {
                throw new RuntimeException("Giỏ hàng của bạn đang trống.");
            }

            $orderTotal = 0;

            foreach ($orderItems as $item) {
                if (
                    $item["product_status"] !== "active" ||
                    $item["category_status"] !== "active" ||
                    (int)$item["stock"] < (int)$item["cart_quantity"]
                ) {
                    throw new RuntimeException(
                        "Sản phẩm \"" . $item["product_name"] .
                        "\" đã hết hàng hoặc không đủ số lượng. Vui lòng quay lại giỏ hàng."
                    );
                }

                if ((float)$item["price"] < 0) {
                    throw new RuntimeException("Giá sản phẩm không hợp lệ.");
                }

                $orderTotal +=
                    (float)$item["price"] * (int)$item["cart_quantity"];
            }

            $rawPaymentMethod = $_POST['payment_method'] ?? '';
            if (!in_array($rawPaymentMethod, ['cod', 'bank_qr'], true)) {
                throw new RuntimeException('Vui lòng chọn phương thức thanh toán hợp lệ.');
            }
            $paymentMethod = $rawPaymentMethod;

            // Nếu đang có phiên thanh toán QR chưa hết hạn cho cùng giỏ hàng, quay lại phiên cũ thay vì tạo đơn trùng
            $activeQrToken = $_SESSION['active_qr_token'] ?? '';
            if ($paymentMethod === 'bank_qr'
                && $activeQrToken !== ''
                && !empty($_SESSION['pending_qr_payment'][$activeQrToken])) {
                $existingQr = $_SESSION['pending_qr_payment'][$activeQrToken];
                if (($existingQr['user_id'] ?? 0) === $userId
                    && ($existingQr['cart_id'] ?? 0) === $cartId
                    && empty($existingQr['used'])
                    && ($existingQr['expires_at'] ?? 0) > time()) {
                    $conn->rollBack();
                    header("Location: payment-qr.php?token=" . urlencode($activeQrToken));
                    exit;
                }
            }

            $isSameCity = mb_stripos($shippingAddress, 'Hồ Chí Minh') !== false
                || mb_stripos($shippingAddress, 'TP.HCM') !== false;
            $estStartDays = $isSameCity ? 1 : 3;
            $estEndDays = $isSameCity ? 2 : 5;
            $estStart = (new DateTimeImmutable('today'))->modify("+{$estStartDays} days")->format('Y-m-d');
            $estEnd = (new DateTimeImmutable('today'))->modify("+{$estEndDays} days")->format('Y-m-d');

            if ($paymentMethod === 'bank_qr') {
                $conn->rollBack();
                $qrToken = bin2hex(random_bytes(16));
                $paymentCode = 'CSQR' . strtoupper(substr($qrToken, 0, 8));
                $_SESSION['pending_qr_payment'][$qrToken] = [
                    'user_id' => $userId,
                    'cart_id' => $cartId,
                    'items' => $items,
                    'total_amount' => $orderTotal,
                    'shipping_name' => $shippingName,
                    'shipping_phone' => $shippingPhone,
                    'shipping_address' => $shippingAddress,
                    'note' => $note !== "" ? $note : null,
                    'address_mode' => $addressMode,
                    'acc_province' => $accProvince ?? '',
                    'acc_ward' => $accWard ?? '',
                    'acc_detail' => $accDetail ?? '',
                    'acc_addr_type' => $accAddrType ?? 'home',
                    'est_start' => $estStart,
                    'est_end' => $estEnd,
                    'payment_code' => $paymentCode,
                    'created_at' => time(),
                    'expires_at' => time() + 300,
                    'used' => false,
                ];
                $_SESSION['active_qr_token'] = $qrToken;
                header("Location: payment-qr.php?token=" . urlencode($qrToken));
                exit;
            }

            // Tạo đơn hàng COD
            $orderStmt = $conn->prepare(
                "INSERT INTO don_hang
                    (ma_nguoi_dung, ngay_dat_hang, tong_tien, trang_thai,
                     ten_nguoi_nhan, so_dien_thoai_nhan, dia_chi_giao_hang, ghi_chu,
                     ngay_giao_du_kien_tu, ngay_giao_du_kien_den)
                 VALUES
                    (?, NOW(), ?, 'pending', ?, ?, ?, ?, ?, ?)"
            );

            $orderStmt->execute([
                $userId,
                $orderTotal,
                $shippingName,
                $shippingPhone,
                $shippingAddress,
                $note !== "" ? $note : null,
                $estStart,
                $estEnd
            ]);

            $orderId = (int)$conn->lastInsertId();
            $payStmt = $conn->prepare(
                "INSERT INTO thanh_toan (ma_don_hang, phuong_thuc_thanh_toan, so_tien, trang_thai_thanh_toan, ma_thanh_toan_qr)
                 VALUES (?, 'cod', ?, 'pending', ?)"
            );
            $payStmt->execute([$orderId, $orderTotal, 'CSORD' . $orderId]);

            // Lưu chi tiết đơn hàng và trừ tồn kho
            $detailStmt = $conn->prepare(
                "INSERT INTO chi_tiet_don_hang
                    (ma_don_hang, ma_san_pham, so_luong, don_gia)
                 VALUES (?, ?, ?, ?)"
            );

            $stockStmt = $conn->prepare(
                "UPDATE san_pham
                 SET so_luong = so_luong - ?
                 WHERE ma_san_pham = ?
                   AND so_luong >= ?
                   AND trang_thai='active'"
            );

            foreach ($orderItems as $item) {
                $productId = (int)$item["product_id"];
                $quantity = (int)$item["cart_quantity"];
                $price = (float)$item["price"];

                $detailStmt->execute([
                    $orderId,
                    $productId,
                    $quantity,
                    $price
                ]);

                $stockStmt->execute([
                    $quantity,
                    $productId,
                    $quantity
                ]);

                if ($stockStmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        "Tồn kho vừa thay đổi. Vui lòng thử đặt hàng lại."
                    );
                }
            }

            // Đánh dấu giỏ hàng đã được đặt
            $cartUpdate = $conn->prepare(
                "UPDATE gio_hang
                 SET trang_thai = 'ordered', ngay_cap_nhat = NOW()
                 WHERE ma_gio_hang = ? AND ma_nguoi_dung = ? AND trang_thai = 'active'"
            );
            $cartUpdate->execute([$cartId, $userId]);

            if ($cartUpdate->rowCount() !== 1) {
                throw new RuntimeException(
                    "Không thể cập nhật trạng thái giỏ hàng."
                );
            }

            // Tự động lưu địa chỉ mới vào sổ địa chỉ sau khi đặt hàng thành công
            if (in_array($addressMode, ['account', 'new_address'], true)
                && !empty($accProvince) && !empty($accWard) && !empty($accDetail)) {
                $dupStmt = $conn->prepare(
                    "SELECT ma_dia_chi FROM dia_chi
                     WHERE ma_nguoi_dung = ? AND ten_nguoi_nhan = ? AND so_dien_thoai = ? AND tinh_thanh = ? AND phuong_xa = ? AND dia_chi_chi_tiet = ?
                     LIMIT 1"
                );
                $dupStmt->execute([$userId, $shippingName, $shippingPhone, $accProvince, $accWard, $accDetail]);
                if (!$dupStmt->fetch()) {
                    $cntStmt = $conn->prepare("SELECT COUNT(*) FROM dia_chi WHERE ma_nguoi_dung = ?");
                    $cntStmt->execute([$userId]);
                    $addrCount = (int)$cntStmt->fetchColumn();
                    if ($addrCount < 3) {
                        $isDef = $addrCount === 0 ? 1 : 0;
                        $addrType = $accAddrType ?? 'home';
                        $insAddr = $conn->prepare(
                            "INSERT INTO dia_chi (ma_nguoi_dung, ten_nguoi_nhan, so_dien_thoai, tinh_thanh, quan_huyen, phuong_xa, dia_chi_chi_tiet, loai_dia_chi, mac_dinh)
                             VALUES (?, ?, ?, ?, '', ?, ?, ?, ?)"
                        );
                        $insAddr->execute([$userId, $shippingName, $shippingPhone, $accProvince, $accWard, $accDetail, $addrType, $isDef]);
                    } else {
                        $_SESSION['checkout_addr_notice'] = 'Đơn hàng đã được đặt thành công. Sổ địa chỉ đã đạt giới hạn 3 địa chỉ nên địa chỉ mới không được lưu.';
                    }
                }
            }

            require_once __DIR__ . '/includes/notification.php';
            notify_order_placed($conn, (int)$userId, $orderId);

            $conn->commit();

            // Chuyển sang màn hình xác nhận đơn hàng
            if ($paymentMethod === 'bank_qr') {
                header("Location: payment-qr.php?order_id=" . $orderId);
                exit;
            }
            header("Location: checkout.php?success=" . $orderId);
            exit;

        } catch (Throwable $ex) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }

            if ($ex instanceof RuntimeException) {
                $error = $ex->getMessage();
            } else {
                error_log($ex->getMessage());
                $error = "Không thể tạo đơn hàng. Vui lòng thử lại sau.";
            }
        }
    }

    // Nếu có lỗi, tải lại giỏ hàng để hiển thị thông tin mới nhất
    $cart = getCheckoutCart($conn, $userId);
    $items = $cart
        ? getCheckoutItems($conn, (int)$cart["cart_id"])
        : [];

    $totalAmount = 0;

    foreach ($items as $item) {
        $totalAmount +=
            (float)$item["price"] * (int)$item["cart_quantity"];
    }
}

// Lấy thông tin đơn hàng vừa tạo để xác nhận
$successOrder = null;

if ($successOrderId > 0) {
    $orderStmt = $conn->prepare(
        "SELECT ma_don_hang AS order_id, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status,
                ten_nguoi_nhan AS shipping_name, so_dien_thoai_nhan AS shipping_phone, dia_chi_giao_hang AS shipping_address
         FROM don_hang
         WHERE ma_don_hang = ? AND ma_nguoi_dung = ?
         LIMIT 1"
    );
    $orderStmt->execute([$successOrderId, $userId]);
    $successOrder = $orderStmt->fetch();
}

if ($successOrderId > 0 && !$successOrder) {
    $error = "Không tìm thấy đơn hàng hoặc bạn không có quyền xem đơn hàng này.";
}

if ($successOrder) {
    $detailStmt = $conn->prepare(
        "SELECT od.so_luong AS quantity, od.don_gia AS price, p.ten_san_pham AS product_name
         FROM chi_tiet_don_hang od
         JOIN san_pham p ON p.ma_san_pham = od.ma_san_pham
         WHERE od.ma_don_hang = ?
         ORDER BY od.ma_chi_tiet_don_hang"
    );
    $detailStmt->execute([$successOrderId]);
    $successItems = $detailStmt->fetchAll();
}
?>
<?php
if (!function_exists('e')) { function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); } }
if (!function_exists('formatPrice')) { function formatPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; } }
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Thanh toán - Computer Store</title>

    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">

    <style>
        .checkout-page {
            max-width: 1120px;
            margin: 36px auto 60px;
            padding: 0 20px;
        }

        .checkout-title {
            margin-bottom: 8px;
            color: #172554;
        }

        .checkout-subtitle {
            color: #64748b;
            margin-bottom: 28px;
        }

        .checkout-layout {
            display: grid;
            grid-template-columns: minmax(0, 1.3fr) minmax(300px, .8fr);
            gap: 24px;
            align-items: start;
        }

        .checkout-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 26px;
            box-shadow: 0 6px 24px rgba(15, 23, 42, .04);
        }

        .checkout-card h2 {
            color: #172554;
            font-size: 20px;
            margin: 0 0 22px;
        }

        .checkout-field {
            margin-bottom: 18px;
        }

        .checkout-field label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #334155;
        }

        .checkout-field input:not([type="radio"]):not([type="checkbox"]),
        .checkout-field select,
        .checkout-field textarea {
            display: block;
            width: 100%;
            box-sizing: border-box;
            border: 1px solid #cbd5e1;
            border-radius: 9px;
            padding: 12px 13px;
            font: inherit;
            outline: none;
            background: #fff;
        }

        .checkout-field input:not([type="radio"]):not([type="checkbox"]):focus,
        .checkout-field select:focus,
        .checkout-field textarea:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, .1);
        }

        .checkout-field textarea {
            min-height: 90px;
            resize: vertical;
        }

        .checkout-error {
            padding: 13px 15px;
            margin-bottom: 20px;
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 10px;
            color: #b91c1c;
        }

        .checkout-success {
            max-width: 760px;
            margin: 0 auto;
            text-align: center;
        }

        .success-mark {
            width: 62px;
            height: 62px;
            display: grid;
            place-items: center;
            margin: 0 auto 18px;
            border-radius: 50%;
            background: #dcfce7;
            color: #15803d;
            font-size: 32px;
            font-weight: 700;
        }

        .success-details {
            text-align: left;
            margin-top: 25px;
            padding: 18px;
            border-radius: 12px;
            background: #f8fafc;
        }

        .checkout-item {
            display: flex;
            gap: 12px;
            padding: 14px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .checkout-item:last-child {
            border-bottom: none;
        }

        .checkout-item img {
            width: 64px;
            height: 64px;
            object-fit: contain;
            border: 1px solid #e2e8f0;
            border-radius: 9px;
            background: #fff;
        }

        .checkout-item-info {
            flex: 1;
            min-width: 0;
        }

        .checkout-item-name {
            font-weight: 600;
            color: #1e293b;
            overflow-wrap: anywhere;
        }

        .checkout-muted {
            color: #64748b;
            font-size: 14px;
            margin-top: 5px;
        }

        .checkout-item-price {
            color: #1d4ed8;
            font-weight: 700;
            white-space: nowrap;
        }

        .checkout-total {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-top: 20px;
            padding-top: 18px;
            border-top: 1px solid #e2e8f0;
            font-weight: 700;
            font-size: 18px;
        }

        .checkout-total strong {
            color: #1d4ed8;
        }

        .checkout-button,
        .checkout-button:visited,
        html.dark-mode .checkout-button,
        html.dark-mode .checkout-button:visited,
        body.dark-mode .checkout-button,
        body.dark-mode .checkout-button:visited {
            display: block;
            width: 100%;
            margin-top: 22px;
            padding: 14px 18px;
            border: none;
            border-radius: 10px;
            background: #2563eb;
            color: #FFFFFF !important;
            opacity: 1 !important;
            filter: none;
            text-shadow: none;
            font-size: 16px;
            font-weight: 700 !important;
            cursor: pointer;
            text-align: center;
            text-decoration: none;
            box-sizing: border-box;
        }

        .checkout-button:hover,
        .checkout-button:focus,
        .checkout-button:focus-visible,
        html.dark-mode .checkout-button:hover,
        html.dark-mode .checkout-button:focus,
        body.dark-mode .checkout-button:hover,
        body.dark-mode .checkout-button:focus {
            background: #1d4ed8;
            color: #FFFFFF;
            opacity: 1;
            filter: none;
            text-shadow: none;
        }

        .checkout-button:disabled,
        .checkout-button[aria-disabled="true"],
        html.dark-mode .checkout-button:disabled,
        body.dark-mode .checkout-button:disabled {
            color: #FFFFFF;
            opacity: 1;
            filter: none;
            text-shadow: none;
        }

        .checkout-back {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            margin-top: 12px;
            padding: 10px 16px;
            border: 1.5px solid #cbd5e1;
            border-radius: 9px;
            color: #475569;
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            transition: border-color .2s, color .2s, background .2s;
        }

        .checkout-back:hover {
            border-color: #2563eb;
            color: #2563eb;
            background: #eff6ff;
        }

        .checkout-empty {
            text-align: center;
            padding: 45px 20px;
        }

        .checkout-empty p {
            color: #64748b;
        }

        .checkout-pay-list { display: grid; gap: 10px; }
        .checkout-pay-card {
            display: flex; align-items: center; gap: 12px;
            padding: 14px 16px; border: 1.5px solid #cbd5e1; border-radius: 12px;
            background: #fff; cursor: pointer; transition: border-color .18s, background-color .18s;
        }
        .checkout-pay-card:hover { border-color: #93c5fd; background: #f8fafc; }
        .checkout-pay-card:has(input:checked) { border-color: #2563eb; background: #eff6ff; }
        .checkout-pay-card input[type="radio"] { width: 18px; height: 18px; flex: 0 0 18px; margin: 0; accent-color: #2563eb; }
        .checkout-actions { display: flex; flex-direction: column; gap: 14px; margin-top: 18px; }
        .checkout-actions .checkout-button { margin-top: 0; width: 100%; }
        .checkout-actions .btn-back { width: 100%; justify-content: center; box-sizing: border-box; }
        html.dark-mode .checkout-pay-card { background: #0f141b; border-color: #303b49; color: #e2e8f0; }
        html.dark-mode .checkout-pay-card:has(input:checked) { border-color: #3b82f6; background: rgba(37, 99, 235, .15); }
        @media (min-width: 761px) {
            .checkout-layout > .checkout-card:last-child { position: sticky; top: 88px; }
        }
        @media (max-width: 760px) {
            .checkout-layout {
                grid-template-columns: 1fr;
            }

            .checkout-card {
                padding: 20px;
            }
        }

        @media (max-width: 430px) {
            .checkout-page {
                margin: 20px auto 36px;
                padding: 0 12px;
            }

            .checkout-card {
                padding: 16px;
                border-radius: 12px;
            }

            .checkout-card h2 {
                margin-bottom: 16px;
                font-size: 18px;
            }

            .checkout-field input,
            .checkout-field textarea {
                font-size: 16px;
            }

            .checkout-item {
                gap: 9px;
            }

            .checkout-item img {
                width: 52px;
                height: 52px;
                flex: 0 0 52px;
            }

            .checkout-item-price {
                white-space: normal;
                text-align: right;
            }

            .checkout-total {
                align-items: flex-start;
                font-size: 16px;
            }

            .checkout-button,
            .checkout-back {
                min-height: 44px;
                justify-content: center;
            }
        }
    </style>
</head>

<body>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="checkout-page">

    <?php if ($successOrder): ?>

        <section class="checkout-card checkout-success">
            <?php
            $statusMap = [
                'pending' => 'Chờ xác nhận',
                'confirmed' => 'Đã xác nhận',
                'processing' => 'Đang chuẩn bị hàng',
                'shipping' => 'Đang giao hàng',
                'completed' => 'Đã giao thành công',
                'cancelled' => 'Đã hủy',
            ];
            $rawStatus = (string)($successOrder['status'] ?? 'pending');
            $statusVi = $statusMap[$rawStatus] ?? $rawStatus;

            $estStartRaw = $successOrder['estimated_delivery_start'] ?? '';
            $estEndRaw = $successOrder['estimated_delivery_end'] ?? '';
            if ($estStartRaw === '' || $estEndRaw === '') {
                $baseDate = new DateTimeImmutable(substr((string)($successOrder['order_date'] ?? 'now'), 0, 10) ?: 'today');
                $estStartRaw = $baseDate->modify('+3 days')->format('Y-m-d');
                $estEndRaw = $baseDate->modify('+5 days')->format('Y-m-d');
            }
            $estStartFmt = date('d/m/Y', strtotime($estStartRaw));
            $estEndFmt = date('d/m/Y', strtotime($estEndRaw));

            $stepIndexMap = ['pending' => 1, 'confirmed' => 2, 'processing' => 2, 'shipping' => 3, 'completed' => 4];
            $currentStep = $stepIndexMap[$rawStatus] ?? 1;
            ?>

            <div style="text-align:center;margin-bottom:22px;">
                <div style="width:56px;height:56px;margin:0 auto 12px;border-radius:50%;background:#dbeafe;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:26px;font-weight:800;">&#10003;</div>
                <h1 class="checkout-title" style="margin-bottom:6px;">Đặt hàng thành công!</h1>
                <p class="checkout-subtitle" style="margin-bottom:0;">
                    Đơn hàng của bạn đã được ghi nhận và đang chờ xác nhận.
                </p>
            </div>

            <?php if (!empty($_SESSION['checkout_addr_notice'])): ?>
                <div style="padding:12px 16px;border-radius:10px;background:#fef3c7;border:1px solid #fde68a;color:#92400e;margin-bottom:18px;font-size:13.5px;font-weight:600;">
                    <?= e($_SESSION['checkout_addr_notice']) ?>
                </div>
                <?php unset($_SESSION['checkout_addr_notice']); ?>
            <?php endif; ?>

            <div class="success-details" style="margin-bottom:18px;">
                <p><strong>Mã đơn hàng:</strong> #<?= (int)$successOrder['order_id'] ?></p>
                <p><strong>Ngày đặt:</strong> <?= e(date('d/m/Y, H:i', strtotime((string)$successOrder['order_date']))) ?></p>
                <p><strong>Trạng thái:</strong> <?= e($statusVi) ?></p>
            </div>

            <?php if ($rawStatus === 'cancelled'): ?>
                <div class="est-cancelled-box">
                    Đơn hàng đã bị hủy.
                </div>
            <?php else: ?>
                <div class="est-delivery-box">
                    <div class="est-delivery-title">
                        <span>&#128666;</span>
                        <span>Dự kiến giao hàng</span>
                    </div>
                    <?php if ($rawStatus === 'completed'): ?>
                        <p class="est-delivery-done">Đơn hàng đã được giao thành công</p>
                    <?php else: ?>
                        <p class="est-delivery-date">
                            Dự kiến nhận hàng: <?= e($estStartFmt) ?> &ndash; <?= e($estEndFmt) ?>
                        </p>
                        <p class="est-delivery-note">
                            Thời gian giao hàng dự kiến, có thể thay đổi tùy tình hình vận chuyển.
                        </p>
                    <?php endif; ?>
                </div>

                <?php
                $steps = [
                    'Đã đặt hàng',
                    'Chờ xác nhận',
                    'Đang chuẩn bị hàng',
                    'Đang giao hàng',
                    'Đã giao hàng',
                ];
                ?>
                <style>
                    .order-stepper-wrap { overflow-x: auto; padding: 6px 2px 10px; margin-bottom: 18px; }
                    .order-stepper { display: flex; align-items: flex-start; justify-content: space-between; min-width: 480px; position: relative; }
                    .order-step { flex: 1; display: flex; flex-direction: column; align-items: center; text-align: center; position: relative; }
                    .order-step:not(:last-child)::after {
                        content: '';
                        position: absolute;
                        top: 19px;
                        left: calc(50% + 22px);
                        width: calc(100% - 44px);
                        height: 3px;
                        background: #e2e8f0;
                        z-index: 0;
                    }
                    .order-step.is-done:not(:last-child)::after { background: #2563eb; }
                    .order-step-circle {
                        width: 40px; height: 40px; border-radius: 50%;
                        display: flex; align-items: center; justify-content: center;
                        font-size: 16px; font-weight: 700; position: relative; z-index: 1;
                        background: #f1f5f9; color: #94a3b8; border: 2px solid #cbd5e1;
                        transition: all .2s ease;
                    }
                    .order-step.is-done .order-step-circle { background: #2563eb; color: #fff; border-color: #2563eb; }
                    .order-step.is-curr .order-step-circle { background: #dbeafe; color: #1d4ed8; border-color: #2563eb; }
                    .order-step-label { margin-top: 8px; font-size: 12px; font-weight: 500; color: #64748b; line-height: 1.35; padding: 0 4px; }
                    .order-step.is-done .order-step-label,
                    .order-step.is-curr .order-step-label { color: #0f172a; font-weight: 700; }
                    html.dark-mode .order-step:not(:last-child)::after { background: #303b49; }
                    html.dark-mode .order-step.is-done:not(:last-child)::after { background: #3b82f6; }
                    html.dark-mode .order-step-circle { background: #1c2532; color: #64748b; border-color: #303b49; }
                    html.dark-mode .order-step.is-done .order-step-circle { background: #2563eb; color: #fff; border-color: #3b82f6; }
                    html.dark-mode .order-step.is-curr .order-step-circle { background: #1e3a8a; color: #93c5fd; border-color: #3b82f6; }
                    html.dark-mode .order-step-label { color: #94a3b8; }
                    html.dark-mode .order-step.is-done .order-step-label,
                    html.dark-mode .order-step.is-curr .order-step-label { color: #f8fafc; }
                </style>
                <div class="order-stepper-wrap">
                    <div class="order-stepper">
                        <?php foreach ($steps as $idx => $label):
                            $isDone = ($rawStatus === 'completed') ? true : ($idx < $currentStep);
                            $isCurr = ($rawStatus !== 'completed') && ($idx === $currentStep);
                            $cls = $isDone ? 'is-done' : ($isCurr ? 'is-curr' : '');
                        ?>
                        <div class="order-step <?= $cls ?>">
                            <div class="order-step-circle"><?= $idx + 1 ?></div>
                            <div class="order-step-label"><?= e($label) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="success-details" style="margin-bottom:18px;">
                <p><strong>Người nhận:</strong> <?= e($successOrder['shipping_name']) ?></p>
                <p><strong>Số điện thoại:</strong> <?= e($successOrder['shipping_phone']) ?></p>
                <p><strong>Địa chỉ giao hàng:</strong> <?= e($successOrder['shipping_address']) ?></p>
            </div>

            <h2 style="text-align:left;margin-top:26px;">Sản phẩm đã đặt</h2>

            <?php foreach ($successItems as $item): ?>
                <div class="checkout-item" style="text-align:left;">
                    <div class="checkout-item-info">
                        <div class="checkout-item-name">
                            <?= e($item["product_name"]) ?>
                        </div>
                        <div class="checkout-muted">
                            Số lượng: <?= (int)$item["quantity"] ?>
                            × <?= formatPrice($item["price"]) ?>
                        </div>
                    </div>
                    <div class="checkout-item-price">
                        <?= formatPrice($item["price"] * $item["quantity"]) ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="checkout-total">
                <span>Tổng đơn hàng</span>
                <strong><?= formatPrice($successOrder["total_amount"]) ?></strong>
            </div>

            <a href="products.php" class="checkout-button">
                Tiếp tục mua sắm
            </a>
        </section>

    <?php else: ?>

        <h1 class="checkout-title">Thanh toán</h1>
        <p class="checkout-subtitle">
            Kiểm tra sản phẩm và nhập thông tin nhận hàng của bạn.
        </p>

        <?php if (!empty($_SESSION["checkout_addr_success"])): ?>
            <div id="checkout-toast" style="position:fixed;top:82px;right:24px;z-index:9999;display:flex;align-items:center;padding:13px 18px;border-radius:12px;background:#16a34a;color:#fff;font-size:14px;font-weight:600;box-shadow:0 10px 28px rgba(22,163,74,.28);transition:opacity .35s ease,transform .35s ease;" role="status">
                <span><?= e($_SESSION["checkout_addr_success"]) ?></span>
            </div>
            <script>
            setTimeout(function(){
                var t = document.getElementById('checkout-toast');
                if(!t) return;
                t.style.opacity = '0';
                t.style.transform = 'translateX(16px)';
                setTimeout(function(){ t.remove(); }, 350);
            }, 3200);
            </script>
            <?php unset($_SESSION["checkout_addr_success"]); ?>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="checkout-error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (empty($items)): ?>

            <section class="checkout-card checkout-empty">
                <h2>Giỏ hàng đang trống</h2>
                <p>Bạn cần thêm sản phẩm vào giỏ hàng trước khi thanh toán.</p>
                <a href="products.php" class="checkout-button">
                    Xem sản phẩm
                </a>
            </section>

        <?php else: ?>

            <form method="POST" action="checkout.php">
                <input type="hidden" name="csrf_token"
                       value="<?= e($_SESSION["csrf_token"]) ?>">

                <div class="checkout-layout">

                    <section class="checkout-card">
                        <h2>Thông tin nhận hàng</h2>
                        <?php
                        $currentMode = $_POST["address_mode"] ?? (!empty($savedAddresses) ? "saved" : "account");
                        ?>
                        <div class="checkout-mode-tabs" style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:16px;">
                            <?php if (!empty($savedAddresses)): ?>
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;font-size:13px;font-weight:600;">
                                <input type="radio" name="address_mode" value="saved" <?= $currentMode === "saved" ? "checked" : "" ?>>
                                Địa chỉ đã lưu (<?= count($savedAddresses) ?>)
                            </label>
                            <?php endif; ?>
                            <?php if (count($savedAddresses) < 3): ?>
                            <label style="display:inline-flex;align-items:center;gap:6px;padding:8px 12px;border:1px solid #cbd5e1;border-radius:8px;cursor:pointer;font-size:13px;font-weight:600;">
                                <input type="radio" name="address_mode" value="new_address" <?= $currentMode === "new_address" ? "checked" : "" ?>>
                                + Thêm địa chỉ mới
                            </label>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($savedAddresses)): ?>
                        <div id="mode-saved-box" style="display:<?= $currentMode === "saved" ? "grid" : "none" ?>;gap:10px;margin-bottom:16px;">
                            <?php foreach ($savedAddresses as $idx => $addr):
                                $parts = array_filter([
                                    trim((string)($addr["address_detail"] ?? "")),
                                    trim((string)($addr["ward"] ?? "")),
                                    trim((string)($addr["district"] ?? "")),
                                    trim((string)($addr["province"] ?? "")),
                                ], static fn($p) => $p !== "");
                                $fullAddrText = implode(", ", $parts);
                                $isChecked = isset($_POST["selected_address_id"])
                                    ? (int)$_POST["selected_address_id"] === (int)$addr["address_id"]
                                    : ($idx === 0);
                            ?>
                            <label style="display:flex;align-items:flex-start;justify-content:space-between;gap:10px;padding:12px 14px;border:1px solid #cbd5e1;border-radius:10px;cursor:pointer;">
                                <span style="display:flex;align-items:flex-start;gap:10px;">
                                    <input type="radio" name="selected_address_id" value="<?= (int)$addr["address_id"] ?>" <?= $isChecked ? "checked" : "" ?> style="margin-top:4px;">
                                    <span>
                                        <strong><?= e($addr["recipient_name"]) ?></strong> · <?= e($addr["phone"]) ?>
                                        <?php if ((int)$addr["is_default"] === 1): ?>
                                            <span style="margin-left:6px;padding:2px 7px;border-radius:99px;background:#dbeafe;color:#1d4ed8;font-size:11px;font-weight:700;">Mặc định</span>
                                        <?php endif; ?>
                                        <br><small style="color:#64748b;"><?= e($fullAddrText) ?></small>
                                    </span>
                                </span>
                                <button type="button"
                                        class="js-checkout-edit-addr"
                                        data-id="<?= (int)$addr["address_id"] ?>"
                                        data-name="<?= e($addr["recipient_name"]) ?>"
                                        data-phone="<?= e($addr["phone"]) ?>"
                                        data-province="<?= e($addr["province"] ?? "") ?>"
                                        data-ward="<?= e($addr["ward"] ?? "") ?>"
                                        data-detail="<?= e($addr["address_detail"]) ?>"
                                        data-type="<?= e($addr["address_type"] ?? "home") ?>"
                                        style="border:none;font-size:12.5px;font-weight:600;color:#2563eb;white-space:nowrap;padding:4px 10px;border-radius:6px;background:#eff6ff;cursor:pointer;">Sửa</button>
                            </label>
                            <?php endforeach; ?>
                            <div><a href="addresses.php" style="font-size:13px;font-weight:600;color:#2563eb;">Quản lý sổ địa chỉ &rarr;</a></div>
                        </div>
                        <?php endif; ?>

                        <div id="mode-account-box" style="display:<?= $currentMode === "account" ? "block" : "none" ?>;">
                        <div class="checkout-field">
                            <label for="shipping_name">Họ và tên người nhận *</label>
                            <input
                                type="text"
                                id="shipping_name"
                                name="shipping_name"
                                maxlength="150"
                                <?= $currentMode === "account" ? "required" : "" ?>
                                value="<?= e($_POST["shipping_name"] ?? $accountUser["full_name"] ?? "") ?>"
                                placeholder="Nhập họ và tên">
                        </div>

                        <div class="checkout-field">
                            <label for="shipping_phone">Số điện thoại *</label>
                            <input
                                type="tel"
                                id="shipping_phone"
                                name="shipping_phone"
                                maxlength="30"
                                <?= $currentMode === "account" ? "required" : "" ?>
                                value="<?= e($_POST["shipping_phone"] ?? $accountUser["phone"] ?? "") ?>"
                                placeholder="Nhập số điện thoại">
                        </div>

                        <div class="checkout-field">
                            <label for="account_province">Tỉnh / Thành phố *</label>
                            <select id="account_province" name="account_province" class="js-vn-province" data-ward-target="account_ward">
                                <option value="">-- Chọn Tỉnh / Thành phố --</option>
                            </select>
                        </div>

                        <div class="checkout-field">
                            <label for="account_ward">Phường / Xã *</label>
                            <select id="account_ward" name="account_ward" disabled>
                                <option value="">-- Vui lòng chọn Tỉnh / Thành phố trước --</option>
                            </select>
                        </div>

                        <div class="checkout-field">
                            <label for="account_address_detail">Địa chỉ cụ thể *</label>
                            <input
                                type="text"
                                id="account_address_detail"
                                name="account_address_detail"
                                maxlength="255"
                                value="<?= e($_POST["account_address_detail"] ?? "") ?>"
                                placeholder="Số nhà, tên đường, tòa nhà...">
                        </div>
                        </div>

                        <?php if (count($savedAddresses) < 3): ?>
                        <div id="mode-new-box" style="display:<?= $currentMode === "new_address" ? "block" : "none" ?>;">
                            <div class="checkout-field">
                                <label for="new_recipient_name">Họ và tên người nhận *</label>
                                <input type="text" id="new_recipient_name" name="new_recipient_name" value="<?= e($_POST["new_recipient_name"] ?? "") ?>" placeholder="Nhập họ và tên">
                            </div>
                            <div class="checkout-field">
                                <label for="new_phone">Số điện thoại *</label>
                                <input type="tel" id="new_phone" name="new_phone" value="<?= e($_POST["new_phone"] ?? "") ?>" placeholder="0901234567">
                            </div>
                            <div class="checkout-field">
                                <label for="new_province">Tỉnh / Thành phố *</label>
                                <select id="new_province" name="new_province" class="js-vn-province" data-ward-target="new_ward">
                                    <option value="">-- Chọn Tỉnh / Thành phố --</option>
                                </select>
                            </div>
                            <div class="checkout-field">
                                <label for="new_ward">Phường / Xã *</label>
                                <select id="new_ward" name="new_ward" disabled>
                                    <option value="">-- Vui lòng chọn Tỉnh / Thành phố trước --</option>
                                </select>
                            </div>
                            <div class="checkout-field">
                                <label for="new_address_detail">Địa chỉ cụ thể *</label>
                                <input type="text" id="new_address_detail" name="new_address_detail" value="<?= e($_POST["new_address_detail"] ?? "") ?>" placeholder="Số nhà, tên đường...">
                            </div>
                            <div class="checkout-field">
                                <label for="new_address_type">Loại địa chỉ</label>
                                <select id="new_address_type" name="new_address_type">
                                    <option value="home">Nhà riêng</option>
                                    <option value="office">Công ty</option>
                                    <option value="other">Khác</option>
                                </select>
                            </div>
                        </div>
                        <?php endif; ?>

                        <script>
                        (function () {
                            var radios = document.querySelectorAll('input[name="address_mode"]');
                            var savedBox = document.getElementById('mode-saved-box');
                            var accountBox = document.getElementById('mode-account-box');
                            var newBox = document.getElementById('mode-new-box');
                            var accInputs = accountBox ? accountBox.querySelectorAll('input, select') : [];
                            var newInputs = newBox ? newBox.querySelectorAll('input[type="text"], input[type="tel"], select') : [];

                            function syncMode() {
                                var checked = document.querySelector('input[name="address_mode"]:checked');
                                var mode = checked ? checked.value : 'account';
                                if (savedBox) savedBox.style.display = mode === 'saved' ? 'grid' : 'none';
                                if (accountBox) accountBox.style.display = mode === 'account' ? 'block' : 'none';
                                if (newBox) newBox.style.display = mode === 'new_address' ? 'block' : 'none';
                                accInputs.forEach(function (el) { el.required = (mode === 'account'); });
                                newInputs.forEach(function (el) { el.required = (mode === 'new_address'); });
                            }
                            radios.forEach(function (r) { r.addEventListener('change', syncMode); });
                            syncMode();

                            // Tải danh sách Tỉnh/Thành phố & Phường/Xã theo mô hình 2 cấp
                            var provinceSelects = document.querySelectorAll('.js-vn-province');
                            if (provinceSelects.length > 0) {
                                provinceSelects.forEach(function (sel) {
                                    sel.innerHTML = '<option value="">Đang tải Tỉnh / Thành phố...</option>';
                                });
                                fetch('https://provinces.open-api.vn/api/v2/p/')
                                    .then(function (res) { return res.json(); })
                                    .then(function (provinces) {
                                        provinceSelects.forEach(function (sel) {
                                            sel.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố --</option>';
                                            provinces.forEach(function (p) {
                                                var opt = document.createElement('option');
                                                opt.value = p.name;
                                                opt.textContent = p.name;
                                                opt.dataset.code = p.code;
                                                sel.appendChild(opt);
                                            });
                                        });
                                    })
                                    .catch(function () {
                                        provinceSelects.forEach(function (sel) {
                                            sel.innerHTML = '<option value="">Không thể tải danh sách Tỉnh / Thành phố</option>';
                                        });
                                    });

                                provinceSelects.forEach(function (sel) {
                                    sel.addEventListener('change', function () {
                                        var wardId = sel.getAttribute('data-ward-target');
                                        var wardSel = wardId ? document.getElementById(wardId) : null;
                                        if (!wardSel) return;

                                        var selectedOpt = sel.options[sel.selectedIndex];
                                        var code = selectedOpt ? selectedOpt.dataset.code : '';
                                        wardSel.innerHTML = '';
                                        if (!code) {
                                            wardSel.disabled = true;
                                            wardSel.innerHTML = '<option value="">-- Vui lòng chọn Tỉnh / Thành phố trước --</option>';
                                            return;
                                        }

                                        wardSel.disabled = true;
                                        wardSel.innerHTML = '<option value="">Đang tải Phường / Xã...</option>';
                                        fetch('https://provinces.open-api.vn/api/v2/p/' + encodeURIComponent(code) + '?depth=2')
                                            .then(function (res) { return res.json(); })
                                            .then(function (data) {
                                                var wards = Array.isArray(data.wards) ? data.wards : [];
                                                wardSel.innerHTML = '<option value="">-- Chọn Phường / Xã --</option>';
                                                wards.forEach(function (w) {
                                                    var opt = document.createElement('option');
                                                    opt.value = w.name;
                                                    opt.textContent = w.name;
                                                    wardSel.appendChild(opt);
                                                });
                                                wardSel.disabled = false;
                                            })
                                            .catch(function () {
                                                wardSel.innerHTML = '<option value="">Không thể tải Phường / Xã</option>';
                                            });
                                    });
                                });
                            }
                        })();
                        </script>

                        <div class="checkout-field">
                            <label>Phương thức thanh toán *</label>
                            <div class="checkout-pay-list">
                                <label class="checkout-pay-card">
                                    <input type="radio" name="payment_method" value="cod" <?= ($_POST['payment_method'] ?? 'cod') === 'cod' ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Thanh toán khi nhận hàng (COD)</strong><br>
                                        <small style="color:#64748b;">Thanh toán bằng tiền mặt khi nhận hàng.</small>
                                    </span>
                                </label>
                                <label class="checkout-pay-card">
                                    <input type="radio" name="payment_method" value="bank_qr" <?= ($_POST['payment_method'] ?? '') === 'bank_qr' ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Chuyển khoản ngân hàng qua mã QR</strong><br>
                                        <small style="color:#64748b;">Quét mã bằng ứng dụng ngân hàng để thanh toán nhanh chóng.</small>
                                    </span>
                                </label>
                            </div>
                        </div>

                        <div class="checkout-field">
                            <label for="note">Ghi chú đơn hàng</label>
                            <textarea
                                id="note"
                                name="note"
                                maxlength="1000"
                                placeholder="Ví dụ: Giao hàng giờ hành chính"><?= e($_POST["note"] ?? "") ?></textarea>
                        </div>
                    </section>

                    <aside class="checkout-card">
                        <h2>Đơn hàng của bạn</h2>

                        <?php foreach ($items as $item): ?>
                            <div class="checkout-item">
                                <?php if (!empty($item["image_url"])): ?>
                                    <img
                                        src="<?= e($item["image_url"]) ?>"
                                        alt="<?= e($item["product_name"]) ?>">
                                <?php else: ?>
                                    <div style="width:64px;height:64px;display:grid;place-items:center;background:#f1f5f9;border-radius:9px;color:#64748b;">
                                        Ảnh
                                    </div>
                                <?php endif; ?>

                                <div class="checkout-item-info">
                                    <div class="checkout-item-name">
                                        <?= e($item["product_name"]) ?>
                                    </div>
                                    <div class="checkout-muted">
                                        Số lượng: <?= (int)$item["cart_quantity"] ?>
                                    </div>
                                    <div class="checkout-item-price" style="margin-top:5px;">
                                        <?= formatPrice($item["price"]) ?>
                                    </div>
                                </div>

                                <div class="checkout-item-price">
                                    <?= formatPrice($item["price"] * $item["cart_quantity"]) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <?php
                        $couponDiscount = (float)($_SESSION['applied_coupon']['discount'] ?? 0);
                        $couponCode = (string)($_SESSION['applied_coupon']['code'] ?? '');
                        $finalTotalAmount = max(0, $totalAmount - min($totalAmount, $couponDiscount));
                        ?>
                        <?php if ($couponDiscount > 0): ?>
                        <div style="display:flex;justify-content:space-between;font-size:13.5px;color:#16a34a;margin:8px 0;">
                            <span>Mã giảm giá (<?= e($couponCode) ?>)</span>
                            <strong>-<?= formatPrice(min($totalAmount, $couponDiscount)) ?></strong>
                        </div>
                        <?php endif; ?>
                        <div class="checkout-total">
                            <span>Tổng thanh toán</span>
                            <strong><?= formatPrice($finalTotalAmount) ?></strong>
                        </div>

                        <p class="checkout-muted" style="margin-top:12px;">
                            Phương thức thanh toán hiện tại: <strong id="summary-payment-method"><?= ($_POST['payment_method'] ?? 'cod') === 'bank_qr' ? 'chuyển khoản ngân hàng qua mã QR' : 'thanh toán khi nhận hàng (COD)' ?></strong>.
                        </p>

                        <div class="checkout-actions">
                            <button type="submit" class="checkout-button">
                                Xác nhận đặt hàng
                            </button>

                            <a href="cart.php" class="btn-back">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg> Quay lại giỏ hàng
                            </a>
                        </div>
                        <script>
                        (function () {
                            var summaryEl = document.getElementById('summary-payment-method');
                            var payRadios = document.querySelectorAll('input[name="payment_method"]');
                            function syncPaySummary() {
                                if (!summaryEl) return;
                                var checked = document.querySelector('input[name="payment_method"]:checked');
                                summaryEl.textContent = (checked && checked.value === 'bank_qr')
                                    ? 'chuyển khoản ngân hàng qua mã QR'
                                    : 'thanh toán khi nhận hàng (COD)';
                            }
                            payRadios.forEach(function (r) { r.addEventListener('change', syncPaySummary); });
                            syncPaySummary();
                        })();
                        </script>
                    </aside>

                </div>
            </form>

        <?php endif; ?>

    <?php endif; ?>

</main>

<div id="checkout-edit-addr-modal" hidden style="position:fixed;inset:0;z-index:1200;display:flex;align-items:center;justify-content:center;padding:18px;background:rgba(15,23,42,.5);backdrop-filter:blur(3px);">
    <section style="width:min(540px,100%);max-height:92vh;overflow-y:auto;background:#fff;border:1px solid #e2e8f0;border-radius:16px;padding:24px;box-shadow:0 24px 60px rgba(15,23,42,.22);">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;">
            <h2 style="margin:0;font-size:19px;font-weight:800;color:#172554;">Chỉnh sửa địa chỉ</h2>
            <button type="button" id="ce-close" style="width:34px;height:34px;border-radius:50%;border:1px solid #e2e8f0;background:#f8fafc;cursor:pointer;font-size:20px;">&times;</button>
        </div>
        <form method="POST" action="checkout.php">
            <input type="hidden" name="csrf_token" value="<?= e($_SESSION["csrf_token"]) ?>">
            <input type="hidden" name="action" value="edit_saved_address">
            <input type="hidden" name="address_id" id="ce-id" value="0">
            <div class="checkout-field"><label for="ce-name">Họ tên người nhận *</label><input id="ce-name" name="recipient_name" type="text" required></div>
            <div class="checkout-field"><label for="ce-phone">Số điện thoại *</label><input id="ce-phone" name="phone" type="tel" required></div>
            <div class="checkout-field"><label for="ce-province">Tỉnh / Thành phố *</label><select id="ce-province" name="province" required><option value="">Đang tải...</option></select></div>
            <div class="checkout-field"><label for="ce-ward">Phường / Xã *</label><select id="ce-ward" name="ward" required disabled><option value="">-- Chọn Tỉnh / Thành phố trước --</option></select></div>
            <div class="checkout-field"><label for="ce-detail">Địa chỉ cụ thể *</label><input id="ce-detail" name="address_detail" type="text" required></div>
            <div class="checkout-field">
                <label for="ce-type">Loại địa chỉ</label>
                <select id="ce-type" name="address_type">
                    <option value="home">Nhà riêng</option>
                    <option value="office">Văn phòng</option>
                    <option value="other">Khác</option>
                </select>
            </div>
            <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:16px;">
                <button type="button" id="ce-cancel" style="padding:10px 16px;border-radius:9px;border:1px solid #cbd5e1;background:#fff;font-weight:600;cursor:pointer;">Hủy</button>
                <button type="submit" style="padding:10px 18px;border-radius:9px;border:none;background:#2563eb;color:#fff;font-weight:700;cursor:pointer;">Lưu địa chỉ</button>
            </div>
        </form>
    </section>
</div>
<script>
(function () {
    var modal = document.getElementById('checkout-edit-addr-modal');
    if (!modal) return;
    modal.style.display = 'none';
    var provSel = document.getElementById('ce-province');
    var wardSel = document.getElementById('ce-ward');
    var loaded = false;

    function loadWards(code, selectedWard) {
        wardSel.disabled = true;
        wardSel.innerHTML = '<option value="">Đang tải...</option>';
        if (!code) return;
        fetch('https://provinces.open-api.vn/api/v2/p/' + encodeURIComponent(code) + '?depth=2')
            .then(function (r) { return r.json(); })
            .then(function (d) {
                wardSel.innerHTML = '<option value="">-- Chọn Phường / Xã --</option>';
                (d.wards || []).forEach(function (w) {
                    var o = document.createElement('option');
                    o.value = w.name; o.textContent = w.name;
                    if (selectedWard && w.name === selectedWard) o.selected = true;
                    wardSel.appendChild(o);
                });
                wardSel.disabled = false;
            });
    }

    function ensureProvinces(cb) {
        if (loaded) { if (cb) cb(); return; }
        fetch('https://provinces.open-api.vn/api/v2/p/')
            .then(function (r) { return r.json(); })
            .then(function (list) {
                provSel.innerHTML = '<option value="">-- Chọn Tỉnh / Thành phố --</option>';
                list.forEach(function (p) {
                    var o = document.createElement('option');
                    o.value = p.name; o.textContent = p.name; o.dataset.code = p.code;
                    provSel.appendChild(o);
                });
                loaded = true;
                if (cb) cb();
            });
    }

    provSel.addEventListener('change', function () {
        var opt = provSel.options[provSel.selectedIndex];
        loadWards(opt ? opt.dataset.code : '', '');
    });

    function closeM() { modal.hidden = true; modal.style.display = 'none'; }
    document.getElementById('ce-close').addEventListener('click', closeM);
    document.getElementById('ce-cancel').addEventListener('click', closeM);
    modal.addEventListener('click', function (e) { if (e.target === modal) closeM(); });

    document.querySelectorAll('.js-checkout-edit-addr').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            document.getElementById('ce-id').value = btn.dataset.id;
            document.getElementById('ce-name').value = btn.dataset.name || '';
            document.getElementById('ce-phone').value = btn.dataset.phone || '';
            document.getElementById('ce-detail').value = btn.dataset.detail || '';
            document.getElementById('ce-type').value = btn.dataset.type || 'home';
            var tp = btn.dataset.province || '', tw = btn.dataset.ward || '';
            ensureProvinces(function () {
                provSel.value = tp;
                var opt = provSel.options[provSel.selectedIndex];
                if (opt && opt.dataset.code) loadWards(opt.dataset.code, tw);
            });
            modal.hidden = false;
            modal.style.display = 'flex';
        });
    });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>

</body>
</html>


