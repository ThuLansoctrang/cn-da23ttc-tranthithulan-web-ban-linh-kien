<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Models\User;
use PDOException;

class AuthController extends Controller
{
    private User $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function loginPage(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $landingPage = [
                'admin' => '../admin/index.php',
                'manager' => '../manager/index.php',
            ][$_SESSION['role'] ?? ''] ?? '../index.php';
            $this->redirect($landingPage);
        }

        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        $mode = $_POST['mode'] ?? $_GET['mode'] ?? 'login';
        if (!in_array($mode, ['login', 'register'], true)) {
            $mode = 'login';
        }

        $error = (string)($_SESSION['google_auth_error'] ?? '');
        unset($_SESSION['google_auth_error']);
        $username = '';
        $fullName = '';
        $email = '';
        $phone = '';
        $success = isset($_GET['registered'])
            ? 'Tài khoản đã được tạo thành công. Hãy đăng nhập.'
            : (isset($_GET['reset']) ? 'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập.' : '');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $csrfToken = $_POST['csrf_token'] ?? null;
            if (!$this->verifyCsrf(is_string($csrfToken) ? $csrfToken : null)) {
                $error = 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.';
            } elseif ($mode === 'register') {
                $fullName = trim($_POST['full_name'] ?? '');
                $username = trim($_POST['username'] ?? '');
                $email = trim($_POST['email'] ?? '');
                $phone = trim($_POST['phone'] ?? '');
                $password = $_POST['password'] ?? '';
                $confirmPassword = $_POST['confirm_password'] ?? '';

                $error = $this->handleRegister($fullName, $username, $email, $phone, $password, $confirmPassword);
            } else {
                $username = trim($_POST['username'] ?? '');
                $password = $_POST['password'] ?? '';
                $error = $this->handleLogin($username, $password);
            }
        }

        $this->view('auth/login', [
            'mode' => $mode,
            'error' => $error,
            'success' => $success,
            'username' => $username,
            'fullName' => $fullName,
            'email' => $email,
            'phone' => $phone,
        ], null);
    }

    public function forgotPassword(): void
    {
        require __DIR__ . '/logic/forgot_password.php';
        $this->view('auth/forgot_password', get_defined_vars(), null);
    }

    public function resetPassword(): void
    {
        require __DIR__ . '/logic/reset_password.php';
        $this->view('auth/reset_password', get_defined_vars(), null);
    }

    public function googleRedirect(): void
    {
        $cfg = require dirname(__DIR__, 2) . '/config/google.php';
        if (empty($cfg['client_id']) || empty($cfg['client_secret'])) {
            $_SESSION['google_auth_error'] = 'Chức năng đăng nhập Google chưa được cấu hình Client ID / Client Secret.';
            $this->redirect('login.php');
        }

        $state = bin2hex(random_bytes(24));
        $nonce = bin2hex(random_bytes(24));
        $_SESSION['google_oauth_state'] = $state;
        $_SESSION['google_oauth_nonce'] = $nonce;

        $params = http_build_query([
            'client_id' => $cfg['client_id'],
            'redirect_uri' => $cfg['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'nonce' => $nonce,
            'prompt' => 'select_account',
        ]);

        $this->redirect('https://accounts.google.com/o/oauth2/v2/auth?' . $params);
    }

    public function googleCallback(): void
    {
        if (!empty($_GET['error'])) {
            $_SESSION['google_auth_error'] = 'Bạn đã hủy hoặc không hoàn tất đăng nhập Google.';
            $this->redirect('login.php');
        }

        $state = (string)($_GET['state'] ?? '');
        $sessionState = (string)($_SESSION['google_oauth_state'] ?? '');
        unset($_SESSION['google_oauth_state']);

        if ($state === '' || $sessionState === '' || !hash_equals($sessionState, $state)) {
            $_SESSION['google_auth_error'] = 'Phiên xác thực Google không hợp lệ (state mismatch). Vui lòng thử lại.';
            $this->redirect('login.php');
        }

        $code = (string)($_GET['code'] ?? '');
        if ($code === '') {
            $_SESSION['google_auth_error'] = 'Thiếu mã xác thực từ Google.';
            $this->redirect('login.php');
        }

        $cfg = require dirname(__DIR__, 2) . '/config/google.php';
        $tokenData = $this->exchangeGoogleCode($code, $cfg);
        if (empty($tokenData['id_token'])) {
            $_SESSION['google_auth_error'] = 'Không thể lấy ID Token từ Google.';
            $this->redirect('login.php');
        }

        $payload = $this->verifyGoogleIdToken($tokenData['id_token'], $cfg['client_id']);
        $sessionNonce = (string)($_SESSION['google_oauth_nonce'] ?? '');
        unset($_SESSION['google_oauth_nonce']);

        if (!$payload || ($sessionNonce !== '' && ($payload['nonce'] ?? '') !== $sessionNonce)) {
            $_SESSION['google_auth_error'] = 'Token Google không hợp lệ hoặc đã hết hạn.';
            $this->redirect('login.php');
        }

        if (($payload['email_verified'] ?? '') !== 'true' && ($payload['email_verified'] ?? false) !== true) {
            $_SESSION['google_auth_error'] = 'Email Google chưa được xác minh nên không thể đăng nhập.';
            $this->redirect('login.php');
        }

        $googleId = (string)($payload['sub'] ?? '');
        $email = trim((string)($payload['email'] ?? ''));
        $fullName = trim((string)($payload['name'] ?? 'Khách hàng Google'));

        if ($googleId === '' || $email === '') {
            $_SESSION['google_auth_error'] = 'Không lấy được thông tin định danh từ Google.';
            $this->redirect('login.php');
        }

        $user = $this->userModel->findByGoogleIdOrEmail($googleId, $email);
        if ($user) {
            if (in_array($user['role'], ['admin', 'manager'], true)) {
                $_SESSION['google_auth_error'] = 'Tài khoản quản trị không được phép đăng nhập bằng Google.';
                $this->redirect('login.php');
            }
            if ($user['status'] !== 'active') {
                $_SESSION['google_auth_error'] = 'Tài khoản của bạn hiện đang bị khóa hoặc không hoạt động.';
                $this->redirect('login.php');
            }
            if (empty($user['google_id'])) {
                $this->userModel->linkGoogleAccount((int)$user['user_id'], $googleId);
            }
        } else {
            $newId = $this->userModel->createGoogleCustomer($fullName, $email, $googleId);
            $user = $this->userModel->findById($newId);
        }

        session_regenerate_id(true);
        $_SESSION['user_id'] = (int)$user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->redirect('../index.php');
    }

    private function exchangeGoogleCode(string $code, array $cfg): array
    {
        $ch = curl_init('https://oauth2.googleapis.com/token');
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_POSTFIELDS => http_build_query([
                'code' => $code,
                'client_id' => $cfg['client_id'],
                'client_secret' => $cfg['client_secret'],
                'redirect_uri' => $cfg['redirect_uri'],
                'grant_type' => 'authorization_code',
            ]),
        ];
        $caPath = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
        if (is_file($caPath)) {
            $opts[CURLOPT_CAINFO] = $caPath;
        }
        curl_setopt_array($ch, $opts);
        $res = curl_exec($ch);
        if ($res === false) {
            error_log('Google OAuth cURL error: ' . curl_error($ch));
        }
        curl_close($ch);
        $data = json_decode((string)$res, true) ?: [];
        if (empty($data['id_token'])) {
            error_log('Google OAuth token response: ' . (string)$res);
        }
        return $data;
    }

    private function verifyGoogleIdToken(string $idToken, string $expectedClientId): ?array
    {
        $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 15,
        ];
        $caPath = 'C:\\xampp\\apache\\bin\\curl-ca-bundle.crt';
        if (is_file($caPath)) {
            $opts[CURLOPT_CAINFO] = $caPath;
        }
        curl_setopt_array($ch, $opts);
        $res = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($httpCode !== 200) {
            return null;
        }
        $data = json_decode((string)$res, true);
        if (!is_array($data) || ($data['aud'] ?? '') !== $expectedClientId) {
            return null;
        }
        return $data;
    }

    public function logout(): void
    {
        require_once dirname(__DIR__, 2) . '/includes/activity_logger.php';
        if (!empty($_SESSION['user_id'])) {
            $conn = \App\Core\Database::getConnection();
            log_activity($conn, 'logout', 'xac_thuc', (int)$_SESSION['user_id'], 'Đăng xuất hệ thống: ' . ($_SESSION['username'] ?? ('#' . $_SESSION['user_id'])));
        }
        session_unset();
        session_destroy();
        $this->redirect('../index.php');
    }

    private function handleRegister(
        string $fullName,
        string $username,
        string $email,
        string $phone,
        string $password,
        string $confirmPassword
    ): string {
        if ($fullName === '' || $username === '' || $email === '' || $password === '' || $confirmPassword === '') {
            return 'Vui lòng điền đầy đủ các thông tin bắt buộc.';
        }
        if (mb_strlen($fullName) > 150 || mb_strlen($username) > 100 || mb_strlen($email) > 255 || mb_strlen($phone) > 30) {
            return 'Một hoặc nhiều thông tin vượt quá độ dài cho phép.';
        }
        if (!preg_match('/^[\p{L}\p{N}_-]{3,100}$/u', $username)) {
            return 'Tên đăng nhập cần có ít nhất 3 ký tự, chỉ gồm chữ, số, dấu gạch dưới hoặc gạch ngang.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Địa chỉ email không hợp lệ.';
        }
        if ($phone !== '' && !preg_match('/^[0-9]{10}$/', $phone)) {
            return 'Số điện thoại phải gồm đúng 10 chữ số.';
        }
        if (strlen($password) < 8) {
            return 'Mật khẩu phải có ít nhất 8 ký tự.';
        }
        if (strlen($password) > 72) {
            return 'Mật khẩu không được dài quá 72 byte.';
        }
        if ($password !== $confirmPassword) {
            return 'Mật khẩu xác nhận không khớp.';
        }

        try {
            if ($this->userModel->existsByUsernameOrEmail($username, $email)) {
                return 'Tên đăng nhập hoặc email đã được sử dụng.';
            }

            $this->userModel->createCustomer([
                'full_name' => $fullName,
                'username' => $username,
                'email' => $email,
                'password' => $password,
                'phone' => $phone,
            ]);

            $this->redirect('login.php?registered=1');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return $ex->getCode() === '23000'
                ? 'Tên đăng nhập hoặc email đã được sử dụng.'
                : 'Không thể tạo tài khoản lúc này. Vui lòng thử lại.';
        }

        return '';
    }

    private function handleLogin(string $username, string $password): string
    {
        if ($username === '' || $password === '') {
            return 'Vui lòng nhập tên đăng nhập hoặc email và mật khẩu.';
        }

        try {
            $user = $this->userModel->findByUsernameOrEmail($username);
            if (!$user || !password_verify($password, $user['password'])) {
                require_once dirname(__DIR__, 2) . '/includes/activity_logger.php';
                $conn = \App\Core\Database::getConnection();
                log_activity($conn, 'login_failed', 'xac_thuc', null, 'Đăng nhập thất bại với tài khoản: ' . $username, null, null, ['id' => null, 'role' => null, 'name' => $username]);
                return 'Tên đăng nhập hoặc mật khẩu không chính xác.';
            }
            if ($user['status'] !== 'active') {
                return 'Tài khoản của bạn hiện không hoạt động.';
            }

            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['user_id'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            require_once dirname(__DIR__, 2) . '/includes/activity_logger.php';
            $conn = \App\Core\Database::getConnection();
            log_activity($conn, 'login', 'xac_thuc', (int)$user['user_id'], 'Đăng nhập thành công: ' . $user['username']);

            if ($user['role'] === 'admin') {
                $this->redirect('../admin/index.php');
            }
            if ($user['role'] === 'manager') {
                $this->redirect('../manager/index.php');
            }

            $redirect = $_SESSION['redirect_after_login'] ?? 'home';
            unset($_SESSION['redirect_after_login']);

            $allowedRedirects = [
                'cart.php' => '../cart.php',
                'checkout.php' => '../checkout.php',
                'home' => '../index.php',
            ];

            $this->redirect($allowedRedirects[$redirect] ?? '../index.php');
        } catch (PDOException $ex) {
            error_log($ex->getMessage());
            return 'Không thể đăng nhập lúc này. Vui lòng thử lại.';
        }

        return '';
    }
}
