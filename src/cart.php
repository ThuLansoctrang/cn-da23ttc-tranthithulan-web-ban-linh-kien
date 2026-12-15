<?php
session_start();
require_once __DIR__ . "/config/database.php";

if (isset($_GET['apply_coupon'])) {
    header('Content-Type: application/json; charset=UTF-8');
    $code = strtoupper(trim($_GET['code'] ?? ''));
    $subtotal = max(0, (float)($_GET['subtotal'] ?? 0));
    if ($code === '') {
        echo json_encode(['ok' => false, 'error' => 'Vui lòng nhập mã giảm giá.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $s = $conn->prepare("SELECT setting_value FROM site_settings WHERE setting_key = 'promo_coupons_json' LIMIT 1");
    $s->execute();
    $coupons = json_decode((string)$s->fetchColumn(), true) ?: [];
    $found = null;
    foreach ($coupons as $c) {
        if (strtoupper(trim($c['code'] ?? '')) === $code) { $found = $c; break; }
    }
    if (!$found || empty($found['active'])) {
        echo json_encode(['ok' => false, 'error' => 'Mã giảm giá không tồn tại hoặc đã bị tắt.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    if (!empty($found['expires_at']) && strtotime($found['expires_at'] . ' 23:59:59') < time()) {
        echo json_encode(['ok' => false, 'error' => 'Mã giảm giá đã hết hạn.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $minOrd = (float)($found['min_order'] ?? 0);
    if ($subtotal < $minOrd) {
        echo json_encode(['ok' => false, 'error' => 'Đơn tối thiểu ' . number_format($minOrd, 0, ',', '.') . ' đ để áp dụng mã này.'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $discount = ($found['type'] ?? 'percent') === 'percent'
        ? round($subtotal * ((float)$found['value'] / 100), -3)
        : (float)$found['value'];
    $discount = min($subtotal, max(0, $discount));
    $_SESSION['applied_coupon'] = ['code' => $code, 'discount' => $discount];
    echo json_encode(['ok' => true, 'code' => $code, 'discount' => $discount, 'message' => 'Đã áp dụng mã ' . $code . ' (-' . number_format($discount, 0, ',', '.') . ' đ)'], JSON_UNESCAPED_UNICODE);
    exit;
}

function e($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); }
function formatPrice($price) { return number_format((float)$price, 0, ',', '.') . ' đ'; }

$userId = filter_var($_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$userId || $userId < 1) {
    $_SESSION['redirect_after_login'] = 'cart.php';
    header('Location: auth/login.php');
    exit;
}

$message = '';
$error   = '';

function getActiveCartId(PDO $conn, int $userId): int {
    $s = $conn->prepare("SELECT cart_id FROM carts WHERE user_id=:u AND status='active' ORDER BY cart_id DESC LIMIT 1");
    $s->execute([':u' => $userId]);
    $id = $s->fetchColumn();
    if ($id) return (int)$id;
    $i = $conn->prepare("INSERT INTO carts (user_id,status) VALUES (:u,'active')");
    $i->execute([':u' => $userId]);
    return (int)$conn->lastInsertId();
}

$cartId = getActiveCartId($conn, (int)$userId);
$isAjaxAdd = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'add'
    && (
        strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
        || strpos(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
    );

function respondCartAddJson(array $payload, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    if (!is_string($token) || $token === '' || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
        $error = 'Phiên thao tác không hợp lệ. Vui lòng tải lại trang.';
        if ($isAjaxAdd) {
            respondCartAddJson([
                'success' => false,
                'message' => $error,
                'csrfToken' => $sessionToken
            ], 419);
        }
    } else {
        $action = $_POST['action'] ?? '';
        try {
            if ($action === 'add') {
                $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity  = filter_var($_POST['quantity']   ?? 1,    FILTER_VALIDATE_INT);
                if (!$productId || $productId < 1) throw new RuntimeException('Sản phẩm không hợp lệ.');
                if (!$quantity  || $quantity  < 1) throw new RuntimeException('Số lượng phải lớn hơn 0.');
                $conn->beginTransaction();
                $ps = $conn->prepare("SELECT product_id,product_name,price,quantity FROM products WHERE product_id=:id AND status='active' FOR UPDATE");
                $ps->execute([':id' => $productId]);
                $p = $ps->fetch();
                if (!$p) throw new RuntimeException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
                if ((int)$p['quantity'] < 1) throw new RuntimeException('Sản phẩm đã hết hàng.');
                $is = $conn->prepare("SELECT cart_item_id,quantity FROM cart_items WHERE cart_id=:c AND product_id=:p FOR UPDATE");
                $is->execute([':c' => $cartId, ':p' => $productId]);
                $existing = $is->fetch();
                $newQty = $quantity + ($existing ? (int)$existing['quantity'] : 0);
                if ($newQty > (int)$p['quantity']) throw new RuntimeException('Số lượng vượt quá tồn kho (' . (int)$p['quantity'] . ').');
                if ($existing) {
                    $conn->prepare("UPDATE cart_items SET quantity=:q WHERE cart_item_id=:i")->execute([':q'=>$newQty,':i'=>$existing['cart_item_id']]);
                } else {
                    $conn->prepare("INSERT INTO cart_items (cart_id,product_id,quantity) VALUES (:c,:p,:q)")->execute([':c'=>$cartId,':p'=>$productId,':q'=>$quantity]);
                }
                $countStmt = $conn->prepare("SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE cart_id=:c");
                $countStmt->execute([':c' => $cartId]);
                $cartCount = (int)$countStmt->fetchColumn();
                $conn->commit();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                if ($isAjaxAdd) {
                    respondCartAddJson([
                        'success' => true,
                        'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                        'cartCount' => $cartCount,
                        'csrfToken' => $_SESSION['csrf_token']
                    ]);
                }
                header('Location: cart.php?success=added'); exit;
            }

            if ($action === 'update') {
                $itemId   = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
                $quantity = filter_var($_POST['quantity']     ?? null, FILTER_VALIDATE_INT);
                if (!$itemId   || $itemId   < 1) throw new RuntimeException('Sản phẩm trong giỏ không hợp lệ.');
                if (!$quantity || $quantity < 1) throw new RuntimeException('Số lượng phải lớn hơn 0.');
                $conn->beginTransaction();
                $s = $conn->prepare("SELECT ci.cart_item_id,p.quantity AS stock FROM cart_items ci INNER JOIN products p ON p.product_id=ci.product_id WHERE ci.cart_item_id=:i AND ci.cart_id=:c AND p.status='active' FOR UPDATE");
                $s->execute([':i'=>$itemId,':c'=>$cartId]);
                $row = $s->fetch();
                if (!$row) throw new RuntimeException('Không tìm thấy sản phẩm trong giỏ hàng.');
                if ($quantity > (int)$row['stock']) throw new RuntimeException('Số lượng vượt quá tồn kho (' . (int)$row['stock'] . ').');
                $conn->prepare("UPDATE cart_items SET quantity=:q WHERE cart_item_id=:i AND cart_id=:c")->execute([':q'=>$quantity,':i'=>$itemId,':c'=>$cartId]);
                $conn->commit();
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: cart.php?success=updated'); exit;
            }

            if ($action === 'remove') {
                $itemId = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
                if (!$itemId || $itemId < 1) throw new RuntimeException('Sản phẩm không hợp lệ.');
                $conn->prepare("DELETE FROM cart_items WHERE cart_item_id=:i AND cart_id=:c")->execute([':i'=>$itemId,':c'=>$cartId]);
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: cart.php?success=removed'); exit;
            }

            throw new RuntimeException('Thao tác không hợp lệ.');
        } catch (Throwable $ex) {
            if ($conn->inTransaction()) $conn->rollBack();
            $error = ($ex instanceof PDOException) ? 'Không thể cập nhật giỏ hàng. Vui lòng thử lại.' : $ex->getMessage();
            if ($isAjaxAdd) {
                respondCartAddJson(['success' => false, 'message' => $error], 400);
            }
        }
    }
}

/* Lấy sản phẩm trong giỏ */
$stmt = $conn->prepare("
    SELECT ci.cart_item_id, ci.quantity AS cart_quantity,
           p.product_id, p.product_name, p.price, p.quantity AS stock,
           p.status AS product_status, c.status AS category_status,
           (SELECT pi.image_url FROM product_images pi
            WHERE pi.product_id=p.product_id
            ORDER BY pi.is_primary DESC, pi.image_id ASC LIMIT 1) AS image_url
    FROM cart_items ci
    INNER JOIN products p ON p.product_id=ci.product_id
    INNER JOIN categories c ON c.category_id=p.category_id
    WHERE ci.cart_id=:c
    ORDER BY ci.created_at DESC, ci.cart_item_id DESC
");
$stmt->execute([':c' => $cartId]);
$cartItems = $stmt->fetchAll();

$totalQuantity = 0;
$totalAmount   = 0;
foreach ($cartItems as $item) {
    $totalQuantity += (int)$item['cart_quantity'];
    $totalAmount   += (float)$item['price'] * (int)$item['cart_quantity'];
}

if (($_GET['success'] ?? '') === 'added')   $message = 'Đã thêm sản phẩm vào giỏ hàng.';
if (($_GET['success'] ?? '') === 'updated') $message = 'Đã cập nhật số lượng sản phẩm.';
if (($_GET['success'] ?? '') === 'removed') $message = 'Đã xóa sản phẩm khỏi giỏ hàng.';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Giỏ hàng | CHUYENNGHANH COMPUTER</title>
<link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
<style>
/* ══════════════════════════════════════════════
   CART PAGE – Dark Navy v3  (giống hình 1)
   ══════════════════════════════════════════════ */

/* ── Light mode (mặc định) ── */
:root {
    --ct-bg      : #f4f6fb;
    --ct-panel   : #ffffff;
    --ct-darker  : #f0f3f9;
    --ct-border  : #dde5f0;
    --ct-text    : #0f172a;
    --ct-muted   : #64748b;
    --ct-blue    : #2563EB;
    --ct-blue-h  : #1D4ED8;
    --ct-red     : #e53e3e;
    --ct-green   : #059669;
    --ct-radius  : 22px;
}

/* ── Dark mode ── */
html.dark-mode {
    --ct-bg      : #0B0F19;
    --ct-panel   : #111A2E;
    --ct-darker  : #020617;
    --ct-border  : #26344D;
    --ct-text    : #F1F5F9;
    --ct-muted   : #94A3B8;
    --ct-red     : #FF4D55;
    --ct-green   : #00C58A;
}

body { background: var(--ct-bg); color: var(--ct-text); }

.cart-page {
    min-height: 80vh;
    padding: 24px 0 56px;
    background: var(--ct-bg);
}

/* Heading */
.cart-heading { margin-bottom: 20px; }
.cart-heading h1 { margin: 0 0 4px; font-size: clamp(20px,2.6vw,26px); color: var(--ct-text); }
.cart-heading p  { margin: 0; color: var(--ct-muted); font-size: 13.5px; }

/* Thông báo – chỉ text, không khung */
.cart-notice { margin-bottom: 14px; padding: 3px 0; font-size: 13px; }
.cart-notice.success { color: #4ade80; }
.cart-notice.error   { color: #f87171; }

/* ── Layout 2 cột (72 / 28) ── */
.cart-layout {
    display: grid;
    grid-template-columns: minmax(0,1fr) 296px;
    align-items: start;
    gap: 14px;
}

/* ── Panel trái ── */
.cart-items-panel {
    background: var(--ct-panel);
    border: 1px solid var(--ct-border);
    border-radius: var(--ct-radius);
    overflow: hidden;
}

/* Header panel */
.cart-panel-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 13px 18px;
    border-bottom: 1px solid var(--ct-border);
}

.cart-check-all-wrap {
    display: flex;
    align-items: center;
    gap: 9px;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--ct-text);
    cursor: pointer;
    user-select: none;
}

/* Checkbox */

.cart-check-all-wrap input[type="checkbox"]:checked,
.cart-item-checkbox:checked {
    background: #3b82f6;
}
.cart-check-all-wrap input[type="checkbox"]:checked::after,
.cart-item-checkbox:checked::after {
    content: '';
    position: absolute;
    left: 5px; top: 3px;
    width: 6px; height: 10px;
    border: 2.5px solid #fff;
    border-top: none; border-left: none;
    transform: rotate(45deg);
}
.cart-check-all-wrap input[type="checkbox"]:hover,
.cart-item-checkbox:hover { background: #1e3060; }

/* Dark mode: giữ nguyên style trên */
html.dark-mode .cart-check-all-wrap input[type="checkbox"],
html.dark-mode .cart-item-checkbox { background: #1a2744; }
html.dark-mode .cart-check-all-wrap input[type="checkbox"]:checked,
html.dark-mode .cart-item-checkbox:checked { background: #3b82f6; }

.cart-del-all-btn {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 12.5px;
    color: var(--ct-muted);
    background: none; border: none;
    cursor: pointer;
    transition: color .15s;
    padding: 0;
}
.cart-del-all-btn:hover { color: var(--ct-red); }

/* Từng sản phẩm */
.cart-item {
    display: grid;
    grid-template-columns: 20px 64px minmax(0,1fr) auto;
    align-items: center;
    gap: 12px;
    padding: 12px 18px;
    border-bottom: 1px solid var(--ct-border);
    transition: background .15s;
}
.cart-item:last-child { border-bottom: none; }
.cart-item:hover      { background: rgba(37,99,235,.035); }

.cart-item-check { display:flex; align-items:center; }

.cart-item-img {
    width: 64px; height: 64px;
    border-radius: 10px;
    background: #0f1a2e;
    border: 1px solid #1e3050;
    display: flex; align-items: center; justify-content: center;
    overflow: hidden; padding: 4px; flex-shrink: 0;
}
.cart-item-img img { width:100%; height:100%; object-fit:contain; }
.cart-img-placeholder { color:#334155; font-size:24px; }

.cart-item-body { min-width: 0; }

.cart-item-name {
    display: block;
    font-size: 13.5px;
    font-weight: 600;
    color: var(--ct-text);
    line-height: 1.4;
    margin-bottom: 2px;
    text-decoration: none !important;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.cart-item-name:hover { color: #60a5fa; }

.cart-item-sku {
    font-size: 11.5px;
    color: var(--ct-muted);
    margin-bottom: 8px;
}

.cart-item-actions {
    display: flex;
    align-items: center;
    gap: 10px;
}

/* Qty ctrl */
.qty-ctrl {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid var(--ct-border);
    border-radius: 7px;
    overflow: hidden;
    background: var(--ct-darker);
}
.qty-btn {
    width: 28px; height: 28px;
    border: none;
    background: transparent;
    color: #60a5fa;
    font-size: 15px; font-weight: 700;
    cursor: pointer;
    display: grid; place-items: center;
    transition: background .15s;
}
.qty-btn:hover:not(:disabled) { background: rgba(96,165,250,.12); }
.qty-btn:disabled { color: #334155; cursor: default; }
.qty-input {
    width: 38px; height: 28px;
    border: none;
    border-left: 1.5px solid var(--ct-border);
    border-right: 1.5px solid var(--ct-border);
    background: var(--ct-darker);
    color: var(--ct-text);
    text-align: center;
    font: inherit; font-size: 12.5px; font-weight: 700;
    outline: none;
    -moz-appearance: textfield;
}
.qty-input::-webkit-outer-spin-button,
.qty-input::-webkit-inner-spin-button { -webkit-appearance: none; }

/* Nút xóa */
.cart-remove-btn {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 12px;
    color: var(--ct-muted);
    background: none; border: none;
    cursor: pointer;
    transition: color .15s;
    padding: 0;
    font: inherit;
}
.cart-remove-btn:hover { color: var(--ct-red); }

/* Cột phải item: giá + bảo hành */
.cart-item-right {
    text-align: right;
    flex-shrink: 0;
    min-width: 120px;
}
.cart-item-price {
    font-size: 14px;
    font-weight: 800;
    color: var(--ct-red);
    display: block;
    margin-bottom: 3px;
}
.cart-item-warranty {
    font-size: 11px;
    color: var(--ct-muted);
}

.cart-unavailable { font-size:11.5px; color: var(--ct-red); margin-top:3px; }
.cart-stock-warn  { font-size:11.5px; color: #f59e0b; margin-top:3px; }

/* ── Cart summary (cột phải trang) ── */
.cart-summary {
    background: var(--ct-panel);
    border: 1px solid var(--ct-border);
    border-radius: var(--ct-radius);
    padding: 18px;
    position: sticky;
    top: 84px;
}

.cart-summary h2 {
    margin: 0 0 14px;
    font-size: 17px;
    font-weight: 800;
    color: var(--ct-text);
}

/* Mã giảm giá */
.cart-coupon-row {
    display: flex;
    gap: 7px;
    margin-bottom: 14px;
}
.cart-coupon-input {
    flex: 1;
    height: 38px;
    padding: 0 11px;
    background: var(--ct-darker);
    border: 1px solid var(--ct-border);
    border-radius: 8px;
    color: var(--ct-text);
    font: inherit;
    font-size: 13px;
    outline: none;
    transition: border-color .18s;
}
.cart-coupon-input::placeholder { color: var(--ct-muted); opacity:1; }
.cart-coupon-input:focus { border-color: var(--ct-blue); }
.cart-coupon-btn {
    flex-shrink: 0;
    height: 38px;
    padding: 0 14px;
    background: var(--ct-blue);
    border: none;
    border-radius: 8px;
    color: #fff;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    transition: background .18s;
}
.cart-coupon-btn:hover { background: var(--ct-blue-h); }

/* Khung tóm tắt */
.cart-summary-box {
    background: var(--ct-darker);
    border: 1px solid var(--ct-border);
    border-radius: 12px;
    padding: 13px 14px;
    margin-bottom: 14px;
}
.summary-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 5px 0;
    font-size: 13px;
    color: var(--ct-muted);
}
.summary-row strong {
    color: var(--ct-text);
    font-weight: 600;
}
.summary-row.total-row {
    padding-top: 10px;
    margin-top: 6px;
    border-top: 1px solid var(--ct-border);
}
.summary-row.total-row span {
    color: var(--ct-text);
    font-weight: 700;
    font-size: 13.5px;
}
.summary-row.total-row strong {
    color: var(--ct-red);
    font-size: 18px;
    font-weight: 800;
}

/* Ghi chú */
.cart-note-label {
    font-size: 12.5px;
    font-weight: 600;
    color: var(--ct-muted);
    margin-bottom: 6px;
    display: block;
}
.cart-note-input {
    width: 100%;
    min-height: 72px;
    padding: 9px 11px;
    background: var(--ct-darker);
    border: 1px solid var(--ct-border);
    border-radius: 10px;
    color: var(--ct-text);
    font: inherit;
    font-size: 12.5px;
    resize: vertical;
    outline: none;
    margin-bottom: 13px;
    transition: border-color .18s;
}
.cart-note-input::placeholder { color: #4a5568; opacity:1; }
.cart-note-input:focus { border-color: var(--ct-blue); }

/* Các nút */
.cart-btn-primary {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 100%;
    height: 44px;
    margin-bottom: 8px;
    border: none;
    border-radius: 10px;
    background: var(--ct-blue);
    color: #fff;
    font: inherit;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none !important;
    transition: background .18s, transform .14s;
}
.cart-btn-primary:hover:not(:disabled) { background: var(--ct-blue-h); transform: translateY(-1px); }
.cart-btn-primary:disabled { background: #1a2035; color: #3d4f6e; cursor: not-allowed; transform: none; }

.cart-btn-white {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    width: 100%;
    height: 42px;
    margin-bottom: 8px;
    border: none;
    border-radius: 10px;
    background: #fff;
    color: #0f1f3d;
    font: inherit;
    font-size: 13.5px;
    font-weight: 700;
    cursor: pointer;
    text-decoration: none !important;
    transition: background .18s;
}
.cart-btn-white:hover { background: #e8f0fe; }

.cart-btn-outline {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 100%;
    height: 40px;
    margin-bottom: 12px;
    border: 1.5px solid var(--ct-border);
    border-radius: 10px;
    background: transparent;
    color: var(--ct-text);
    font: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    text-decoration: none !important;
    transition: border-color .18s, background .18s;
}
.cart-btn-outline:hover { border-color: #60a5fa; background: rgba(96,165,250,.06); }

/* Thông báo bảo mật */
.cart-confirm-note {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 10px 12px;
    background: rgba(37,99,235,.07);
    border: 1px solid rgba(37,99,235,.18);
    border-radius: 10px;
    font-size: 12px;
    color: #93b4d8;
    line-height: 1.55;
}
.cart-confirm-note svg { flex-shrink: 0; color: #60a5fa; margin-top: 1px; }

/* Giỏ trống */
.cart-empty-wrap {
    padding: 56px 20px;
    text-align: center;
    background: var(--ct-panel);
    border: 1px solid var(--ct-border);
    border-radius: var(--ct-radius);
}
.cart-empty-icon { font-size: 48px; margin-bottom: 12px; }
.cart-empty-wrap h2 { color: var(--ct-text); margin: 0 0 7px; }
.cart-empty-wrap p  { color: var(--ct-muted); margin: 0 0 18px; font-size: 13.5px; }

/* Scrollbar tối giản */
::-webkit-scrollbar { width: 4px; height: 4px; }
::-webkit-scrollbar-track { background: transparent; }
::-webkit-scrollbar-thumb { background: #26344D; border-radius: 4px; }
::-webkit-scrollbar-thumb:hover { background: #3a4f6e; }
::-webkit-scrollbar-button { display: none; }
* { scrollbar-width: thin; scrollbar-color: #26344D transparent; }

/* Responsive */
@media (max-width: 900px) {
    .cart-layout { grid-template-columns: 1fr; }
    .cart-summary { position: static; }
}
@media (max-width: 560px) {
    .cart-item { grid-template-columns: 20px 56px minmax(0,1fr); gap: 8px; padding: 11px 14px; }
    .cart-item-right { grid-column: 3; margin-top: 2px; text-align: left; }
    .cart-item-img { width: 56px; height: 56px; }
}

/* Checkbox */
.cart-check-all-wrap input[type="checkbox"],
.cart-item-checkbox {
    appearance: none;
    -webkit-appearance: none;

    width: 16px;
    height: 16px;
    min-width: 16px;

    background-color: #ffffff;
    border: 1px solid #9ca3af;
    border-radius: 3px;

    cursor: pointer;
    position: relative;
    flex-shrink: 0;

    transition: all 0.15s ease;
    margin: 0;
}

/* Khi được chọn */
.cart-check-all-wrap input[type="checkbox"]:checked,
.cart-item-checkbox:checked {
    background-color: #2563eb;
    border-color: #2563eb;
}

/* Dấu tích */
.cart-check-all-wrap input[type="checkbox"]:checked::after,
.cart-item-checkbox:checked::after {
    content: "";
    position: absolute;

    left: 4px;
    top: 1px;

    width: 5px;
    height: 9px;

    border: solid #ffffff;
    border-width: 0 2px 2px 0;

    transform: rotate(45deg);
}

/* Khung ảnh sản phẩm trong giỏ hàng */
.cart-item-img {
    width: 80px;
    height: 80px;
    min-width: 80px;

    display: flex;
    align-items: center;
    justify-content: center;

    background: #ffffff;
    border: 1px solid #dbe3ef;
    border-radius: 10px;

    overflow: hidden;
    padding: 4px;
    flex-shrink: 0;
}

/* Ảnh sản phẩm */
.cart-item-img img {
    width: 100%;
    height: 100%;

    object-fit: contain;
    object-position: center;

    display: block;
}

/* Khu vực mỗi sản phẩm */
.cart-item {
    display: grid;
    grid-template-columns: 24px 88px minmax(0, 1fr) auto;
    align-items: center;
    gap: 14px;
    padding: 16px 18px;
}

/* Thông tin sản phẩm */
.cart-item-body {
    min-width: 0;
    display: flex;
    flex-direction: column;
    gap: 6px;
}

/* Tên sản phẩm */
.cart-item-body .cart-item-name {
    font-size: 15px;
    font-weight: 600;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

/* =====================================
   CHECKBOX - GIỮ MÀU XANH KHI DARK MODE
===================================== */

/* Trạng thái chưa chọn */
.cart-check-all-wrap input[type="checkbox"],
.cart-item-checkbox {
    appearance: none;
    -webkit-appearance: none;

    width: 18px;
    height: 18px;
    min-width: 18px;

    border: 1px solid #9ca3af !important;
    border-radius: 4px;

    background: #ffffff !important;
    cursor: pointer;

    position: relative;
    flex-shrink: 0;
    margin: 0;

    transition: all 0.15s ease;
}

/* Trạng thái đã chọn - luôn màu xanh */
.cart-check-all-wrap input[type="checkbox"]:checked,
.cart-item-checkbox:checked {
    background-color: #2563eb !important;
    border-color: #2563eb !important;
}

/* Dấu tích màu trắng */
.cart-check-all-wrap input[type="checkbox"]:checked::after,
.cart-item-checkbox:checked::after {
    content: "";

    position: absolute;
    left: 5px;
    top: 1px;

    width: 5px;
    height: 10px;

    border: solid #ffffff;
    border-width: 0 2px 2px 0;

    transform: rotate(45deg);
}

/* Hiệu ứng rê chuột */
.cart-check-all-wrap input[type="checkbox"]:hover,
.cart-item-checkbox:hover {
    border-color: #2563eb !important;
}

/* Không thay đổi màu checkbox khi bật Dark Mode */
html.dark-mode .cart-check-all-wrap input[type="checkbox"]:checked,
html.dark-mode .cart-item-checkbox:checked {
    background-color: #2563eb !important;
    border-color: #2563eb !important;
}

@media (max-width: 560px) {
    .cart-page {
        padding: 18px 0 36px;
    }

    .cart-item {
        grid-template-columns: 20px 56px minmax(0, 1fr);
        gap: 8px;
        padding: 12px 10px;
    }

    .cart-item-img {
        width: 56px;
        height: 56px;
        min-width: 56px;
    }

    .cart-item-body .cart-item-name {
        white-space: normal;
        font-size: 14px;
    }

    .cart-item-right {
        grid-column: 3;
        min-width: 0;
        margin-top: 2px;
        text-align: left;
    }

    .cart-item-actions {
        flex-wrap: wrap;
        gap: 6px;
    }

    .qty-btn,
    .qty-input {
        min-width: 44px;
        height: 44px;
        font-size: 16px;
    }

    .cart-remove-btn {
        min-height: 44px;
        padding: 0 8px;
    }

    .cart-panel-header,
    .cart-summary {
        padding: 14px;
    }
}

@media (max-width: 375px) {
    .cart-item {
        grid-template-columns: 18px 48px minmax(0, 1fr);
        gap: 7px;
        padding-right: 8px;
        padding-left: 8px;
    }

    .cart-item-img {
        width: 48px;
        height: 48px;
        min-width: 48px;
    }

    .cart-heading p {
        font-size: 14px;
    }
}
</style>
</head>
<body>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
?>

<main class="cart-page">
<div class="container">

    <div class="cart-heading">
        <div style="font-size:12px;font-weight:700;color:#60a5fa;letter-spacing:.08em;text-transform:uppercase;margin-bottom:6px;">GIỎ HÀNG</div>
        <h1>Giỏ hàng của bạn</h1>
        <p>Xem lại sản phẩm đã chọn, áp dụng mã giảm giá và đặt hàng. Shop sẽ liên hệ xác nhận trước khi giao.</p>
    </div>

    <?php if ($message): ?>
        <div class="cart-notice success"><?= e($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="cart-notice error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (empty($cartItems)): ?>
        <div class="cart-empty-wrap">
            <div class="cart-empty-icon">🛒</div>
            <h2>Giỏ hàng đang trống</h2>
            <p>Hãy chọn những linh kiện bạn muốn mua.</p>
            <a href="products.php" class="cart-btn-primary" style="max-width:220px;margin:0 auto;">
                Khám phá sản phẩm
            </a>
        </div>

    <?php else: ?>
    <div class="cart-layout">

        <!-- ── CỘT TRÁI: Danh sách sản phẩm ── -->
        <section class="cart-items-panel">

            <div class="cart-panel-header">
                <label class="cart-check-all-wrap">
                    <input type="checkbox" id="cart-check-all" checked>
                    <span id="cart-select-label">Chọn tất cả · <?= count($cartItems) ?> sản phẩm</span>
                </label>
                <form action="cart.php" method="POST" id="form-clear-all"
                      data-confirm="Xóa tất cả sản phẩm trong giỏ?">
                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                    <input type="hidden" name="action" value="remove_all">
                </form>
            </div>

            <?php foreach ($cartItems as $item):
                $stock        = (int)$item['stock'];
                $itemQty      = (int)$item['cart_quantity'];
                $unavailable  = $item['product_status'] !== 'active' || $item['category_status'] !== 'active' || $stock < 1;
                $lineTotal    = (float)$item['price'] * $itemQty;
                $sku          = 'SP-' . str_pad($item['product_id'], 3, '0', STR_PAD_LEFT);
            ?>
            <article class="cart-item">

                <!-- Checkbox -->
                <div class="cart-item-check">
                    <input type="checkbox" class="cart-item-checkbox" checked
                           data-price="<?= (float)$item['price'] ?>"
                           data-qty="<?= $itemQty ?>">
                </div>

                <!-- Ảnh -->
                <a href="product-detail.php?id=<?= (int)$item['product_id'] ?>" class="cart-item-img">
                    <?php if (!empty($item['image_url'])): ?>
                        <img src="<?= e($item['image_url']) ?>" alt="<?= e($item['product_name']) ?>" loading="lazy">
                    <?php else: ?>
                        <span class="cart-img-placeholder">▦</span>
                    <?php endif; ?>
                </a>

                <!-- Thông tin -->
                <div class="cart-item-body">
                    <a class="cart-item-name" href="product-detail.php?id=<?= (int)$item['product_id'] ?>">
                        <?= e($item['product_name']) ?>
                    </a>
                    <div class="cart-item-sku">Mã: <?= e($sku) ?></div>

                    <?php if ($unavailable): ?>
                        <p class="cart-unavailable">Sản phẩm hiện không thể đặt mua.</p>
                    <?php elseif ($itemQty > $stock): ?>
                        <p class="cart-stock-warn">Số lượng vượt quá tồn kho (<?= $stock ?>).</p>
                    <?php endif; ?>

                    <div class="cart-item-actions">
                        <!-- Qty ctrl -->
                        <form action="cart.php" method="POST"
                              class="cart-qty-form" id="qty-form-<?= (int)$item['cart_item_id'] ?>">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                            <div class="qty-ctrl">
                                <button type="button" class="qty-btn qty-minus"
                                        data-id="<?= (int)$item['cart_item_id'] ?>">−</button>
                                <input id="qty-<?= (int)$item['cart_item_id'] ?>"
                                       type="number" name="quantity"
                                       class="qty-input"
                                       value="<?= $itemQty ?>"
                                       min="1" max="<?= max(1,$stock) ?>"
                                       data-id="<?= (int)$item['cart_item_id'] ?>"
                                       data-price="<?= (float)$item['price'] ?>"
                                       data-max="<?= max(1,$stock) ?>"
                                       required>
                                <button type="button" class="qty-btn qty-plus"
                                        data-id="<?= (int)$item['cart_item_id'] ?>"
                                        data-max="<?= max(1,$stock) ?>">+</button>
                            </div>
                        </form>

                        <!-- Xóa -->
                        <form action="cart.php" method="POST"
                              class="cart-remove-form"
                              data-confirm="Xóa sản phẩm này?">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                            <input type="hidden" name="action" value="remove">
                            <input type="hidden" name="cart_item_id" value="<?= (int)$item['cart_item_id'] ?>">
                            <button type="submit" class="cart-remove-btn">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2" stroke-linecap="round">
                                    <polyline points="3 6 5 6 21 6"/>
                                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                    <path d="M10 11v6M14 11v6"/>
                                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                </svg>
                                Xóa
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Giá + bảo hành -->
                <div class="cart-item-right">
                    <span class="cart-item-price" id="line-<?= (int)$item['cart_item_id'] ?>">
                        <?= formatPrice($lineTotal) ?>
                    </span>
                    <span class="cart-item-warranty">Bảo hành theo linh kiện</span>
                </div>

            </article>
            <?php endforeach; ?>

        </section>

        <!-- ── CỘT PHẢI: Tổng đơn hàng ── -->
        <aside class="cart-summary">
            <h2>Tổng đơn hàng</h2>

            <!-- Mã giảm giá -->
            <div class="cart-coupon-row">
                <input type="text" id="cart-coupon-input" class="cart-coupon-input" placeholder="Mã giảm giá" value="<?= e($_SESSION['applied_coupon']['code'] ?? '') ?>">
                <button type="button" id="cart-coupon-btn" class="cart-coupon-btn">Áp dụng</button>
            </div>
            <div id="cart-coupon-msg" style="font-size:12.5px;margin-top:6px;"></div>

            <!-- Tóm tắt -->
            <div class="cart-summary-box">
                <div class="summary-row">
                    <span>Sản phẩm đã chọn</span>
                    <strong id="summary-count"><?= $totalQuantity ?></strong>
                </div>
                <div class="summary-row">
                    <span>Vận chuyển</span>
                    <strong>Kiểm tra khi đặt</strong>
                </div>
                <div class="summary-row">
                    <span>Giảm giá</span>
                    <strong id="summary-discount" style="color:#00C58A;">– 0đ</strong>
                </div>
                <div class="summary-row total-row">
                    <span>Tạm tính</span>
                    <strong id="summary-total"><?= formatPrice($totalAmount) ?></strong>
                </div>
            </div>

            <!-- Ghi chú -->
            <label class="cart-note-label">Ghi chú đơn hàng</label>
            <textarea class="cart-note-input"
                      placeholder="Ghi chú chung cho cả đơn (tùy chọn) — vd: giao giờ hành chính, gọi trước khi giao..."></textarea>

            <!-- Nút đặt hàng -->
            <a href="checkout.php" class="cart-btn-primary" id="btn-checkout">
                Tiến hành đặt hàng
            </a>

            <a href="products.php" class="cart-btn-outline">Tiếp tục mua hàng</a>

            <div class="cart-confirm-note">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                Thông tin thanh toán & bảo hành được Shop xác nhận trước khi giao hàng.
            </div>
        </aside>

    </div>
    <?php endif; ?>

</div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<script>
(function () {
'use strict';

var CSRF = <?= json_encode($_SESSION['csrf_token']) ?>;

/* ── Định dạng tiền ── */
function fmtVND(n) {
    return n.toLocaleString('vi-VN') + ' đ';
}

/* ── Tính lại tổng theo checkbox ── */
function recalc() {
    var total = 0, count = 0;
    document.querySelectorAll('.cart-item').forEach(function(article) {
        var cb  = article.querySelector('.cart-item-checkbox');
        var inp = article.querySelector('.qty-input');
        if (!cb || !inp) return;
        if (cb.checked) {
            var qty   = parseInt(inp.value) || 0;
            var price = parseFloat(inp.dataset.price) || 0;
            total += qty * price;
            count += qty;
        }
    });
    var totalEl = document.getElementById('summary-total');
    var countEl = document.getElementById('summary-count');
    if (totalEl) totalEl.textContent = fmtVND(total);
    if (countEl) countEl.textContent = count;

    // Cập nhật label "Chọn tất cả"
    var labelEl  = document.getElementById('cart-select-label');
    var allCbs   = document.querySelectorAll('.cart-item-checkbox');
    var checked  = document.querySelectorAll('.cart-item-checkbox:checked').length;
    if (labelEl) labelEl.textContent = 'Chọn tất cả · ' + checked + '/' + allCbs.length + ' sản phẩm';

    // Disable nút đặt hàng nếu không chọn gì
    var btn = document.getElementById('btn-checkout');
    var countEls = document.querySelectorAll('.btn-selected-count');
    if (btn) {
        if (count === 0) {
            btn.style.pointerEvents = 'none';
            btn.style.opacity = '0.4';
        } else {
            btn.style.pointerEvents = '';
            btn.style.opacity = '';
        }
    }
    // Cập nhật số trong nút trả góp
    countEls.forEach(function(el){ el.textContent = checked; });
    // Cập nhật số trong nút đặt hàng
    var bcEl = document.getElementById('btn-checkout-count');
    if (bcEl) bcEl.textContent = checked;
}

/* ── Cập nhật giá dòng ── */
function updateLine(id, qty) {
    var inp = document.getElementById('qty-' + id);
    if (!inp) return;
    var price = parseFloat(inp.dataset.price) || 0;
    var lineEl = document.getElementById('line-' + id);
    if (lineEl) lineEl.textContent = fmtVND(price * qty);
    recalc();
}

/* ── Gửi AJAX update số lượng ── */
var saveTimers = {};
function saveQty(id, qty) {
    clearTimeout(saveTimers[id]);
    saveTimers[id] = setTimeout(function () {
        var body = new URLSearchParams({
            csrf_token: CSRF, action: 'update',
            cart_item_id: id, quantity: qty
        });
        fetch('cart.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() })
            .catch(function () { window.location.reload(); });
    }, 500);
}

/* ── Nút + / - ── */
document.querySelectorAll('.qty-plus').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id  = btn.dataset.id;
        var max = parseInt(btn.dataset.max) || 999;
        var inp = document.getElementById('qty-' + id);
        if (!inp) return;
        var v = parseInt(inp.value) || 1;
        if (v < max) { inp.value = v + 1; updateLine(id, v + 1); saveQty(id, v + 1); }
    });
});
document.querySelectorAll('.qty-minus').forEach(function(btn) {
    btn.addEventListener('click', function() {
        var id  = btn.dataset.id;
        var inp = document.getElementById('qty-' + id);
        if (!inp) return;
        var v = parseInt(inp.value) || 1;
        if (v > 1) { inp.value = v - 1; updateLine(id, v - 1); saveQty(id, v - 1); }
    });
});
document.querySelectorAll('.qty-input').forEach(function(inp) {
    inp.addEventListener('input', function() {
        var id  = inp.dataset.id;
        var max = parseInt(inp.dataset.max) || 999;
        var v   = parseInt(inp.value) || 1;
        if (v < 1) { v = 1; inp.value = 1; }
        if (v > max) { v = max; inp.value = max; }
        updateLine(id, v);
        saveQty(id, v);
    });
});

/* ── Checkbox từng sản phẩm ── */
document.querySelectorAll('.cart-item-checkbox').forEach(function(cb) {
    cb.addEventListener('change', recalc);
});

/* ── Checkbox chọn tất cả ── */
var checkAll = document.getElementById('cart-check-all');
if (checkAll) {
    checkAll.addEventListener('change', function() {
        document.querySelectorAll('.cart-item-checkbox').forEach(function(cb) {
            cb.checked = checkAll.checked;
        });
        recalc();
    });
}

/* Khởi tạo */
recalc();

})();
</script>
<script>
(function(){
    const btn = document.getElementById('cart-coupon-btn');
    const inp = document.getElementById('cart-coupon-input');
    const msg = document.getElementById('cart-coupon-msg');
    const discEl = document.getElementById('summary-discount');
    const totEl = document.getElementById('summary-total');
    if (!btn || !inp || !totEl) return;
    const baseTotal = <?= (float)$totalAmount ?>;
    btn.addEventListener('click', async function(){
        const code = inp.value.trim();
        const res = await fetch('cart.php?apply_coupon=1&code=' + encodeURIComponent(code) + '&subtotal=' + baseTotal);
        const data = await res.json();
        if (!data.ok) {
            msg.style.color = '#dc2626';
            msg.textContent = data.error || 'Không thể áp dụng mã.';
            return;
        }
        msg.style.color = '#16a34a';
        msg.textContent = data.message;
        if (discEl) discEl.textContent = '– ' + Number(data.discount).toLocaleString('vi-VN') + 'đ';
        totEl.textContent = Math.max(0, baseTotal - Number(data.discount)).toLocaleString('vi-VN') + ' đ';
    });
})();
</script>
</body>
</html>
