<?php

function require_roles(PDO $conn, array $allowedRoles): void
{
    if (empty($_SESSION['user_id'])) {
        header('Location: ' . app_url('auth/login.php'));
        exit;
    }

    $userStmt = $conn->prepare('SELECT vai_tro AS role, trang_thai AS status FROM nguoi_dung WHERE ma_nguoi_dung = ?');
    $userStmt->execute([(int)$_SESSION['user_id']]);
    $user = $userStmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || $user['status'] !== 'active') {
        http_response_code(403);
        exit('Tài khoản không hoạt động hoặc không tồn tại.');
    }

    $_SESSION['role'] = $user['role'];

    if (!in_array($user['role'], $allowedRoles, true)) {
        http_response_code(403);
        exit('Bạn không có quyền truy cập trang này.');
    }
}
