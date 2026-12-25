<?php
require_once dirname(__DIR__) . '/config/database.php';

if (!empty($_SESSION['user_id'])) {
    $landingPage = [
        'admin' => '../admin/index.php',
        'manager' => '../manager/index.php',
    ][$_SESSION['role'] ?? ''] ?? '../index.php';
    header('Location: ' . $landingPage);
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$mode = $_POST['mode'] ?? $_GET['mode'] ?? 'login';
if (!in_array($mode, ['login', 'register'], true)) {
    $mode = 'login';
}

$error = $_SESSION['auth_error'] ?? '';
unset($_SESSION['auth_error']);
$username = '';
$fullName = '';
$email = '';
$phone = '';
$success = isset($_GET['registered'])
    ? 'Tài khoản đã được tạo thành công. Hãy đăng nhập.'
    : (isset($_GET['reset']) ? 'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập.' : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfToken = $_POST['csrf_token'] ?? '';
    if (!is_string($csrfToken) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
        $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
    } elseif ($mode === 'register') {
        $fullName = trim($_POST['full_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $phone = trim($_POST['phone'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';

        if ($fullName === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
            $error = 'Vui lòng điền đầy đủ các thông tin bắt buộc.';
        } elseif (!preg_match('/^[\p{L}\p{N}_-]{3,100}$/u', $username)) {
            $error = 'Tên đăng nhập cần có ít nhất 3 ký tự, chỉ gồm chữ, số, dấu gạch dưới hoặc gạch ngang.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Địa chỉ email không hợp lệ.';
        } elseif ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
            $error = 'Số điện thoại phải gồm đúng 10 chữ số.';
        } elseif (strlen($password) < 8 || strlen($password) > 72) {
            $error = 'Mật khẩu phải có từ 8 đến 72 ký tự.';
        } elseif ($password !== $confirmPassword) {
            $error = 'Mật khẩu xác nhận không khớp.';
        } else {
            $chk = $conn->prepare('SELECT 1 FROM nguoi_dung WHERE ten_dang_nhap = ? OR email = ? LIMIT 1');
            $chk->execute([$username, $email]);
            if ($chk->fetchColumn()) {
                $error = 'Tên đăng nhập hoặc email đã được sử dụng.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $ins = $conn->prepare("INSERT INTO nguoi_dung (ho_ten, ten_dang_nhap, email, mat_khau, so_dien_thoai, vai_tro, trang_thai) VALUES (?, ?, ?, ?, ?, 'customer', 'active')");
                $ins->execute([$fullName, $username, $email, $hash, $phone !== '' ? $phone : null]);
                header('Location: login.php?registered=1');
                exit;
            }
        }
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        if ($username === '' || $password === '') {
            $error = 'Vui lòng nhập tên đăng nhập hoặc email và mật khẩu.';
        } else {
            $stmt = $conn->prepare('SELECT ma_nguoi_dung, ho_ten, ten_dang_nhap, mat_khau, vai_tro, trang_thai FROM nguoi_dung WHERE ten_dang_nhap = ? OR email = ? LIMIT 1');
            $stmt->execute([$username, $username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$user || !password_verify($password, $user['mat_khau'])) {
                $error = 'Tên đăng nhập hoặc mật khẩu không chính xác.';
            } elseif ($user['trang_thai'] !== 'active') {
                $error = 'Tài khoản của bạn hiện không hoạt động.';
            } else {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['ma_nguoi_dung'];
                $_SESSION['full_name'] = $user['ho_ten'];
                $_SESSION['username'] = $user['ten_dang_nhap'];
                $_SESSION['role'] = $user['vai_tro'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                if ($user['vai_tro'] === 'admin') {
                    header('Location: ../admin/index.php');
                    exit;
                }
                if ($user['vai_tro'] === 'manager') {
                    header('Location: ../manager/index.php');
                    exit;
                }
                $redirect = $_SESSION['redirect_after_login'] ?? 'home';
                unset($_SESSION['redirect_after_login']);
                $allowed = ['cart.php' => '../cart.php', 'checkout.php' => '../checkout.php', 'home' => '../index.php'];
                header('Location: ' . ($allowed[$redirect] ?? '../index.php'));
                exit;
            }
        }
    }
}

require dirname(__DIR__) . '/app/Views/auth/login.php';
