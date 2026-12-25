<?php

use App\Controllers\AccountController;
use App\Controllers\AdminController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CheckoutController;
use App\Controllers\HomeController;
use App\Controllers\ManagerController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Core\Router;

$router = new Router();

// Trang chủ & Sản phẩm
$router->get('/', [HomeController::class, 'index']);
$router->get('/index.php', [HomeController::class, 'index']);
$router->get('/products', [ProductController::class, 'index']);
$router->get('/products.php', [ProductController::class, 'index']);
$router->get('/product-detail', [ProductController::class, 'detail']);
$router->get('/product-detail.php', [ProductController::class, 'detail']);
$router->get('/compare', [ProductController::class, 'compare']);
$router->get('/compare.php', [ProductController::class, 'compare']);
$router->get('/search-suggest', [ProductController::class, 'suggest']);
$router->get('/search-suggest.php', [ProductController::class, 'suggest']);

// Giỏ hàng & Thanh toán
$router->any('/cart', [CartController::class, 'index']);
$router->any('/cart.php', [CartController::class, 'index']);
$router->any('/checkout', [CheckoutController::class, 'index']);
$router->any('/checkout.php', [CheckoutController::class, 'index']);

// Tài khoản & Đơn hàng
$router->any('/account', [AccountController::class, 'index']);
$router->any('/account.php', [AccountController::class, 'index']);
$router->any('/addresses', [AccountController::class, 'addresses']);
$router->any('/addresses.php', [AccountController::class, 'addresses']);
$router->any('/my-orders', [OrderController::class, 'myOrders']);
$router->any('/my-orders.php', [OrderController::class, 'myOrders']);
$router->any('/orders', [OrderController::class, 'orders']);
$router->any('/orders.php', [OrderController::class, 'orders']);

// Xác thực
$router->any('/auth/login', [AuthController::class, 'loginPage']);
$router->any('/auth/login.php', [AuthController::class, 'loginPage']);
$router->any('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
$router->any('/auth/forgot-password.php', [AuthController::class, 'forgotPassword']);
$router->any('/auth/reset-password', [AuthController::class, 'resetPassword']);
$router->any('/auth/reset-password.php', [AuthController::class, 'resetPassword']);
$router->get('/auth/google-login', [AuthController::class, 'googleRedirect']);
$router->get('/auth/google-login.php', [AuthController::class, 'googleRedirect']);
$router->get('/auth/google-callback', [AuthController::class, 'googleCallback']);
$router->get('/auth/google-callback.php', [AuthController::class, 'googleCallback']);
$router->get('/auth/logout', [AuthController::class, 'logout']);
$router->get('/auth/logout.php', [AuthController::class, 'logout']);

// Quản trị (Admin)
$router->any('/admin', [AdminController::class, 'index']);
$router->any('/admin/index.php', [AdminController::class, 'index']);
$router->any('/admin/products.php', [AdminController::class, 'products']);
$router->any('/admin/categories.php', [AdminController::class, 'categories']);
$router->any('/admin/orders.php', [AdminController::class, 'orders']);
$router->any('/admin/users.php', [AdminController::class, 'users']);
$router->any('/admin/flash-sale.php', [AdminController::class, 'flashSale']);
$router->any('/admin/reviews.php', [AdminController::class, 'reviews']);
$router->any('/admin/stats.php', [AdminController::class, 'stats']);
$router->any('/admin/support.php', [AdminController::class, 'support']);

// Quản lý (Manager)
$router->any('/manager', [ManagerController::class, 'index']);
$router->any('/manager/index.php', [ManagerController::class, 'index']);
$router->any('/manager/inventory.php', [ManagerController::class, 'inventory']);
$router->any('/manager/backup.php', [ManagerController::class, 'backup']);

return $router;
