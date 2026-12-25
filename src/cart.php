<?php
require_once __DIR__ . '/config/database.php';

if (empty($_SESSION['user_id'])) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    header('Location: auth/login.php');
    exit;
}

$userId = (int)$_SESSION['user_id'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function _cartOutJson(array $data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function _cartGetActiveId(PDO $conn, int $userId): int {
    $st = $conn->prepare("SELECT ma_gio_hang FROM gio_hang WHERE ma_nguoi_dung = ? AND trang_thai = 'active' LIMIT 1");
    $st->execute([$userId]);
    $id = (int)$st->fetchColumn();
    if ($id > 0) {
        return $id;
    }
    $ins = $conn->prepare("INSERT INTO gio_hang (ma_nguoi_dung, trang_thai) VALUES (?, 'active')");
    $ins->execute([$userId]);
    return (int)$conn->lastInsertId();
}

function _cartTotalQty(PDO $conn, int $cartId): int {
    $st = $conn->prepare("SELECT COALESCE(SUM(so_luong), 0) FROM chi_tiet_gio_hang WHERE ma_gio_hang = ?");
    $st->execute([$cartId]);
    return (int)$st->fetchColumn();
}

$message = '';
$error = '';
$cartId = _cartGetActiveId($conn, $userId);

$isAjaxAdd = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'add'
    && (
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || strpos(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
    );

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Phiên thao tác không hợp lệ. Vui lòng tải lại trang.';
        if ($isAjaxAdd) {
            _cartOutJson(['success' => false, 'message' => $error, 'csrfToken' => $_SESSION['csrf_token']], 419);
        }
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'add') {
                $prodId = (int)($_POST['product_id'] ?? 0);
                $qty = max(1, (int)($_POST['quantity'] ?? 1));
                $pSt = $conn->prepare("SELECT ma_san_pham, ten_san_pham, so_luong, trang_thai FROM san_pham WHERE ma_san_pham = ? LIMIT 1");
                $pSt->execute([$prodId]);
                $prod = $pSt->fetch(PDO::FETCH_ASSOC);
                if (!$prod || $prod['trang_thai'] !== 'active') {
                    throw new RuntimeException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
                }
                if ((int)$prod['so_luong'] < 1) {
                    throw new RuntimeException('Sản phẩm đã hết hàng.');
                }

                $ex = $conn->prepare("SELECT ma_chi_tiet_gio_hang, so_luong FROM chi_tiet_gio_hang WHERE ma_gio_hang = ? AND ma_san_pham = ? LIMIT 1");
                $ex->execute([$cartId, $prodId]);
                $row = $ex->fetch(PDO::FETCH_ASSOC);
                if ($row) {
                    $newQty = min((int)$prod['so_luong'], (int)$row['so_luong'] + $qty);
                    $conn->prepare("UPDATE chi_tiet_gio_hang SET so_luong = ? WHERE ma_chi_tiet_gio_hang = ?")->execute([$newQty, (int)$row['ma_chi_tiet_gio_hang']]);
                } else {
                    $newQty = min((int)$prod['so_luong'], $qty);
                    $conn->prepare("INSERT INTO chi_tiet_gio_hang (ma_gio_hang, ma_san_pham, so_luong) VALUES (?, ?, ?)")->execute([$cartId, $prodId, $newQty]);
                }

                if ($isAjaxAdd) {
                    _cartOutJson([
                        'success'   => true,
                        'message'   => 'Đã thêm sản phẩm vào giỏ hàng.',
                        'cartCount' => _cartTotalQty($conn, $cartId),
                        'csrfToken' => $_SESSION['csrf_token'],
                    ]);
                }
                if (!empty($_POST['buy_now'])) {
                    header('Location: checkout.php');
                    exit;
                }
                header('Location: cart.php?success=added');
                exit;
            } elseif ($action === 'update') {
                $detailId = (int)($_POST['cart_item_id'] ?? 0);
                $qty = max(1, (int)($_POST['quantity'] ?? 1));
                $chkItem = $conn->prepare("
                    SELECT ci.ma_chi_tiet_gio_hang, p.so_luong AS stock, p.trang_thai AS status
                    FROM chi_tiet_gio_hang ci
                    INNER JOIN san_pham p ON p.ma_san_pham = ci.ma_san_pham
                    WHERE ci.ma_chi_tiet_gio_hang = ? AND ci.ma_gio_hang = ?
                    LIMIT 1
                ");
                $chkItem->execute([$detailId, $cartId]);
                $itemRow = $chkItem->fetch(PDO::FETCH_ASSOC);
                if (!$itemRow || $itemRow['status'] !== 'active') {
                    throw new RuntimeException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
                }
                $maxStock = (int)$itemRow['stock'];
                if ($maxStock < 1) {
                    throw new RuntimeException('Sản phẩm đã hết hàng.');
                }
                if ($qty > $maxStock) {
                    $qty = $maxStock;
                    $conn->prepare("UPDATE chi_tiet_gio_hang SET so_luong = ? WHERE ma_chi_tiet_gio_hang = ? AND ma_gio_hang = ?")
                         ->execute([$qty, $detailId, $cartId]);
                    throw new RuntimeException('Số lượng đã được điều chỉnh về mức tồn kho tối đa (' . $maxStock . ').');
                }
                $conn->prepare("UPDATE chi_tiet_gio_hang SET so_luong = ? WHERE ma_chi_tiet_gio_hang = ? AND ma_gio_hang = ?")
                     ->execute([$qty, $detailId, $cartId]);
                header('Location: cart.php?success=updated');
                exit;
            } elseif ($action === 'remove') {
                $detailId = (int)($_POST['cart_item_id'] ?? 0);
                $conn->prepare("DELETE FROM chi_tiet_gio_hang WHERE ma_chi_tiet_gio_hang = ? AND ma_gio_hang = ?")
                     ->execute([$detailId, $cartId]);
                header('Location: cart.php?success=removed');
                exit;
            } elseif ($action === 'remove_all') {
                $conn->prepare("DELETE FROM chi_tiet_gio_hang WHERE ma_gio_hang = ?")
                     ->execute([$cartId]);
                header('Location: cart.php?success=removed');
                exit;
            } else {
                throw new RuntimeException('Thao tác không hợp lệ.');
            }
        } catch (Throwable $ex) {
            $error = ($ex instanceof PDOException) ? 'Không thể cập nhật giỏ hàng. Vui lòng thử lại.' : $ex->getMessage();
            if ($isAjaxAdd) {
                _cartOutJson(['success' => false, 'message' => $error, 'csrfToken' => $_SESSION['csrf_token']], 400);
            }
        }
    }
}

$itemsStmt = $conn->prepare("
    SELECT ci.ma_chi_tiet_gio_hang AS cart_item_id, ci.ma_san_pham AS product_id, ci.so_luong AS cart_quantity,
           p.ten_san_pham AS product_name,
           COALESCE(
               (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct
                INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh
                WHERE ct.ma_san_pham = p.ma_san_pham
                  AND ctkm.trang_thai = 'active'
                  AND ctkm.ngay_bat_dau <= NOW()
                  AND ctkm.ngay_ket_thuc >= NOW()
                  AND ct.gia_khuyen_mai > 0 AND ct.gia_khuyen_mai < p.gia_ban
                ORDER BY ct.gia_khuyen_mai ASC LIMIT 1),
               p.gia_ban
           ) AS price,
           p.gia_ban AS original_price,
           p.so_luong AS stock,
           p.so_luong AS stock_quantity,
           p.trang_thai AS product_status,
           c.trang_thai AS category_status,
           c.ten_danh_muc AS category_name,
           (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
            WHERE pi.ma_san_pham = p.ma_san_pham
            ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
    FROM chi_tiet_gio_hang ci
    INNER JOIN san_pham p ON p.ma_san_pham = ci.ma_san_pham
    LEFT JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
    WHERE ci.ma_gio_hang = ?
    ORDER BY ci.ma_chi_tiet_gio_hang DESC
");
$itemsStmt->execute([$cartId]);
$cartItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

$totalQuantity = 0;
$totalAmount = 0;
foreach ($cartItems as $item) {
    $totalQuantity += (int)$item['cart_quantity'];
    $totalAmount += (float)$item['price'] * (int)$item['cart_quantity'];
}

if (($_GET['success'] ?? '') === 'added') {
    $message = '';
} elseif (($_GET['success'] ?? '') === 'updated') {
    $message = 'Đã cập nhật số lượng sản phẩm.';
} elseif (($_GET['success'] ?? '') === 'removed') {
    $message = 'Đã xóa sản phẩm khỏi giỏ hàng.';
}

require __DIR__ . '/app/Views/cart/index.php';
