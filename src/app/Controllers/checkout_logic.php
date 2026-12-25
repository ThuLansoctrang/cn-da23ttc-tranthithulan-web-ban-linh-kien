
<?php
$conn = \App\Core\Database::getConnection();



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

            require_once dirname(__DIR__, 2) . '/includes/notification.php';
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

