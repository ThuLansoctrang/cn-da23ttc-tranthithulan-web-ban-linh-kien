<?php
require_once dirname(__DIR__) . '/config/database.php';
$google = require dirname(__DIR__) . '/config/google.php';

function failGoogleLogin(string $message): void
{
    unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_state_time']);
    $_SESSION['auth_error'] = $message;
    header('Location: login.php');
    exit;
}

if (empty($google['configured'])) {
    failGoogleLogin('Đăng nhập bằng Google chưa được cấu hình trên máy chủ.');
}

// Handle user cancellation or error returned by Google
if (!empty($_GET['error'])) {
    failGoogleLogin('Bạn đã hủy hoặc từ chối đăng nhập bằng Google.');
}

$code = $_GET['code'] ?? '';
$state = $_GET['state'] ?? '';
$expectedState = $_SESSION['google_oauth_state'] ?? '';
$stateTime = (int)($_SESSION['google_oauth_state_time'] ?? 0);

// Clear temporary OAuth state immediately after reading
unset($_SESSION['google_oauth_state'], $_SESSION['google_oauth_state_time']);

if (!is_string($code) || $code === '' || !is_string($state) || $state === '' || $expectedState === '') {
    failGoogleLogin('Yêu cầu xác thực Google không hợp lệ. Vui lòng thử lại.');
}

if (!hash_equals($expectedState, $state) || (time() - $stateTime) > 600) {
    failGoogleLogin('Phiên xác thực Google đã hết hạn hoặc không hợp lệ (CSRF). Vui lòng thử lại.');
}

// 1. Exchange authorization code for tokens (server-side only)
$ch = curl_init('https://oauth2.googleapis.com/token');
curl_setopt_array($ch, [
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => http_build_query([
        'code'          => $code,
        'client_id'     => $google['client_id'],
        'client_secret' => $google['client_secret'],
        'redirect_uri'  => $google['redirect_uri'],
        'grant_type'    => 'authorization_code',
    ]),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
    CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
]);
$tokenResp = curl_exec($ch);
$httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$tokenData = is_string($tokenResp) ? json_decode($tokenResp, true) : null;
if ($httpCode !== 200 || empty($tokenData['id_token'])) {
    failGoogleLogin('Không thể trao đổi mã xác thực với Google. Vui lòng kiểm tra cấu hình OAuth.');
}

$idToken = (string)$tokenData['id_token'];

// 2. Verify ID Token via Google tokeninfo endpoint
$verifyCh = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
curl_setopt_array($verifyCh, [
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 15,
]);
$verifyResp = curl_exec($verifyCh);
$verifyHttp = (int)curl_getinfo($verifyCh, CURLINFO_HTTP_CODE);
curl_close($verifyCh);

$claims = is_string($verifyResp) ? json_decode($verifyResp, true) : null;
if ($verifyHttp !== 200 || !is_array($claims)) {
    failGoogleLogin('Không thể xác minh ID Token từ Google.');
}

$validIssuers = ['accounts.google.com', 'https://accounts.google.com'];
$iss = (string)($claims['iss'] ?? '');
$aud = (string)($claims['aud'] ?? '');
$exp = (int)($claims['exp'] ?? 0);
$emailVerified = ($claims['email_verified'] ?? false) === true || ($claims['email_verified'] ?? '') === 'true';
$googleId = trim((string)($claims['sub'] ?? ''));
$email = strtolower(trim((string)($claims['email'] ?? '')));
$fullName = trim((string)($claims['name'] ?? ''));

if (!in_array($iss, $validIssuers, true) || $aud !== $google['client_id'] || $exp < time()) {
    failGoogleLogin('ID Token của Google không hợp lệ hoặc đã hết hạn.');
}

if (!$emailVerified || $googleId === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    failGoogleLogin('Email từ tài khoản Google chưa được xác minh.');
}

if ($fullName === '') {
    $fullName = explode('@', $email)[0];
}
$fullName = mb_substr($fullName, 0, 100);

try {
    // 3. Case A: Find by Google ID
    $stmt = $conn->prepare('SELECT ma_nguoi_dung, ho_ten, ten_dang_nhap, vai_tro, trang_thai, ma_google FROM nguoi_dung WHERE ma_google = ? LIMIT 1');
    $stmt->execute([$googleId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        // 4. Case B: Find by verified email
        $stmt = $conn->prepare('SELECT ma_nguoi_dung, ho_ten, ten_dang_nhap, vai_tro, trang_thai, ma_google FROM nguoi_dung WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            if ($user['trang_thai'] !== 'active') {
                failGoogleLogin('Tài khoản của bạn hiện đang bị khóa hoặc không hoạt động.');
            }
            if (!empty($user['ma_google']) && $user['ma_google'] !== $googleId) {
                failGoogleLogin('Email này đã được liên kết với một tài khoản Google khác.');
            }
            // Safely link Google ID without changing password or role
            $upd = $conn->prepare('UPDATE nguoi_dung SET ma_google = ? WHERE ma_nguoi_dung = ?');
            $upd->execute([$googleId, (int)$user['ma_nguoi_dung']]);
        } else {
            // 5. Case C: Create new Customer account
            $baseUsername = preg_replace('/[^a-zA-Z0-9_-]/', '', explode('@', $email)[0]);
            if (strlen($baseUsername) < 3) {
                $baseUsername = 'user';
            }
            $baseUsername = substr($baseUsername, 0, 38);
            $username = $baseUsername;
            $checkStmt = $conn->prepare('SELECT 1 FROM nguoi_dung WHERE ten_dang_nhap = ? LIMIT 1');
            $suffix = 1;
            while (true) {
                $checkStmt->execute([$username]);
                if (!$checkStmt->fetchColumn()) {
                    break;
                }
                $username = $baseUsername . '_' . $suffix;
                $suffix++;
            }

            // Random unguessable password hash (user logs in via Google or password reset)
            $randomHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
            $ins = $conn->prepare("
                INSERT INTO nguoi_dung (ho_ten, ten_dang_nhap, email, mat_khau, ma_google, nha_cung_cap, vai_tro, trang_thai)
                VALUES (?, ?, ?, ?, ?, 'google', 'customer', 'active')
            ");
            $ins->execute([$fullName, $username, $email, $randomHash, $googleId]);
            $newId = (int)$conn->lastInsertId();

            $user = [
                'ma_nguoi_dung' => $newId,
                'ho_ten'        => $fullName,
                'ten_dang_nhap' => $username,
                'vai_tro'       => 'customer',
                'trang_thai'    => 'active',
            ];
        }
    }

    if ($user['trang_thai'] !== 'active') {
        failGoogleLogin('Tài khoản của bạn hiện đang bị khóa hoặc không hoạt động.');
    }

    // 6. Regenerate session ID and log in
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
} catch (Throwable $e) {
    error_log('Google OAuth callback error: ' . $e->getMessage());
    failGoogleLogin('Đã xảy ra lỗi khi xử lý đăng nhập Google. Vui lòng thử lại.');
}
