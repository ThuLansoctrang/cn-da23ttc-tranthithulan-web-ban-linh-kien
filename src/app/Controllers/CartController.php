<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Cart;
use App\Models\Setting;
use PDOException;
use RuntimeException;
use Throwable;

class CartController extends Controller
{
    private Cart $cartModel;
    private Setting $settingModel;

    public function __construct()
    {
        $this->cartModel = new Cart();
        $this->settingModel = new Setting();
    }

    public function index(): void
    {
        if (isset($_GET['apply_coupon'])) {
            $this->handleApplyCoupon();
        }

        $userId = Auth::requireLogin('cart.php');
        $message = '';
        $error = '';
        $cartId = $this->cartModel->getActiveCartId($userId);

        $isAjaxAdd = $_SERVER['REQUEST_METHOD'] === 'POST'
            && ($_POST['action'] ?? '') === 'add'
            && (
                strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest'
                || strpos(strtolower($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json') !== false
            );

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $token = $_POST['csrf_token'] ?? null;
            if (!$this->verifyCsrf(is_string($token) ? $token : null)) {
                $error = 'Phiên thao tác không hợp lệ. Vui lòng tải lại trang.';
                if ($isAjaxAdd) {
                    $this->json([
                        'success' => false,
                        'message' => $error,
                        'csrfToken' => $_SESSION['csrf_token'] ?? '',
                    ], 419);
                }
            } else {
                $action = $_POST['action'] ?? '';
                try {
                    if ($action === 'add') {
                        $this->handleAdd($cartId, $isAjaxAdd);
                    } elseif ($action === 'update') {
                        $this->handleUpdate($cartId);
                    } elseif ($action === 'remove') {
                        $this->handleRemove($cartId);
                    } else {
                        throw new RuntimeException('Thao tác không hợp lệ.');
                    }
                } catch (Throwable $ex) {
                    $error = ($ex instanceof PDOException)
                        ? 'Không thể cập nhật giỏ hàng. Vui lòng thử lại.'
                        : $ex->getMessage();
                    if ($isAjaxAdd) {
                        $this->json(['success' => false, 'message' => $error], 400);
                    }
                }
            }
        }

        $cartItems = $this->cartModel->getItems($cartId);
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

        $this->view('cart/index', [
            'cartItems' => $cartItems,
            'totalQuantity' => $totalQuantity,
            'totalAmount' => $totalAmount,
            'message' => $message,
            'error' => $error,
        ], null);
    }

    private function handleApplyCoupon(): void
    {
        $code = strtoupper(trim($_GET['code'] ?? ''));
        $subtotal = max(0, (float)($_GET['subtotal'] ?? 0));
        if ($code === '') {
            $this->json(['ok' => false, 'error' => 'Vui lòng nhập mã giảm giá.']);
        }

        $coupons = json_decode((string)$this->settingModel->getValue('promo_coupons_json', '[]'), true) ?: [];
        $found = null;
        foreach ($coupons as $c) {
            if (strtoupper(trim($c['code'] ?? '')) === $code) {
                $found = $c;
                break;
            }
        }

        if (!$found || empty($found['active'])) {
            $this->json(['ok' => false, 'error' => 'Mã giảm giá không tồn tại hoặc đã bị tắt.']);
        }
        if (!empty($found['expires_at']) && strtotime($found['expires_at'] . ' 23:59:59') < time()) {
            $this->json(['ok' => false, 'error' => 'Mã giảm giá đã hết hạn.']);
        }

        $minOrd = (float)($found['min_order'] ?? 0);
        if ($subtotal < $minOrd) {
            $this->json([
                'ok' => false,
                'error' => 'Đơn tối thiểu ' . number_format($minOrd, 0, ',', '.') . ' đ để áp dụng mã này.',
            ]);
        }

        $discount = ($found['type'] ?? 'percent') === 'percent'
            ? round($subtotal * ((float)$found['value'] / 100), -3)
            : (float)$found['value'];
        $discount = min($subtotal, max(0, $discount));
        $_SESSION['applied_coupon'] = ['code' => $code, 'discount' => $discount];

        $this->json([
            'ok' => true,
            'code' => $code,
            'discount' => $discount,
            'message' => 'Đã áp dụng mã ' . $code . ' (-' . number_format($discount, 0, ',', '.') . ' đ)',
        ]);
    }

    private function handleAdd(int $cartId, bool $isAjaxAdd): void
    {
        $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? 1, FILTER_VALIDATE_INT);
        if (!$productId || $productId < 1) {
            throw new RuntimeException('Sản phẩm không hợp lệ.');
        }
        if (!$quantity || $quantity < 1) {
            throw new RuntimeException('Số lượng phải lớn hơn 0.');
        }

        $cartCount = $this->cartModel->addItem($cartId, (int)$productId, (int)$quantity);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        if ($isAjaxAdd) {
            $this->json([
                'success' => true,
                'message' => 'Đã thêm sản phẩm vào giỏ hàng.',
                'cartCount' => $cartCount,
                'csrfToken' => $_SESSION['csrf_token'],
            ]);
        }
        $this->redirect('cart.php?success=added');
    }

    private function handleUpdate(int $cartId): void
    {
        $itemId = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
        $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT);
        if (!$itemId || $itemId < 1) {
            throw new RuntimeException('Sản phẩm trong giỏ không hợp lệ.');
        }
        if (!$quantity || $quantity < 1) {
            throw new RuntimeException('Số lượng phải lớn hơn 0.');
        }

        $this->cartModel->updateItemQuantity($cartId, (int)$itemId, (int)$quantity);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $this->redirect('cart.php?success=updated');
    }

    private function handleRemove(int $cartId): void
    {
        $itemId = filter_var($_POST['cart_item_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$itemId || $itemId < 1) {
            throw new RuntimeException('Sản phẩm không hợp lệ.');
        }

        $this->cartModel->removeItem($cartId, (int)$itemId);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $this->redirect('cart.php?success=removed');
    }
}
