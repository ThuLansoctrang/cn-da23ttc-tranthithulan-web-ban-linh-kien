<?php
/**
 * Layout chính cho Storefront, tái sử dụng header/navbar/footer hiện có.
 * Biến $contentFile được truyền từ Controller::view().
 */
$rootDir = dirname(__DIR__, 3);
require_once $rootDir . '/includes/header.php';
require_once $rootDir . '/includes/navbar.php';

if (isset($contentFile) && is_file($contentFile)) {
    require $contentFile;
}

require_once $rootDir . '/includes/footer.php';
