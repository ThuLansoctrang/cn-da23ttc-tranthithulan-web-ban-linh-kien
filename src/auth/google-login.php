<?php
require_once dirname(__DIR__) . '/config/database.php';
$google = require dirname(__DIR__) . '/config/google.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: ../index.php');
    exit;
}

if (empty($google['configured'])) {
    $_SESSION['auth_error'] = 'Đăng nhập bằng Google chưa được cấu hình. Vui lòng tạo file config/google.local.php với thông tin OAuth từ Google Cloud Console.';
    header('Location: login.php');
    exit;
}

$state = bin2hex(random_bytes(32));
$_SESSION['google_oauth_state'] = $state;
$_SESSION['google_oauth_state_time'] = time();

$params = [
    'client_id'     => $google['client_id'],
    'redirect_uri'  => $google['redirect_uri'],
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $state,
    'prompt'        => 'select_account',
    'access_type'   => 'online',
];

$authUrl = 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
header('Location: ' . $authUrl);
exit;
