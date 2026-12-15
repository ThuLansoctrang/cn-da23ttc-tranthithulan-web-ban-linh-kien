<?php
session_start();
session_unset();
session_destroy();

// Chuyển về trang chủ sau khi đăng xuất
header('Location: ../index.php');
exit;
