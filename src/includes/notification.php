<?php
/**
 * Hệ thống thông báo đơn hàng dùng chung (PHP + MySQL).
 * Mỗi cặp (ma_don_hang, loai_thong_bao) là duy nhất → không bao giờ tạo trùng.
 */

if (!function_exists('notification_create')) {
    function notification_create(PDO $conn, int $userId, ?int $orderId, string $type, string $title, string $content, ?string $link = null): bool
    {
        if ($userId <= 0) {
            return false;
        }
        $stmt = $conn->prepare("
            INSERT IGNORE INTO thong_bao (ma_nguoi_dung, ma_don_hang, loai_thong_bao, tieu_de, noi_dung, duong_dan)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$userId, $orderId, $type, $title, $content, $link]);
        return $stmt->rowCount() === 1;
    }
}

if (!function_exists('notification_order_code')) {
    function notification_order_code(int $orderId): string
    {
        return '#DH' . str_pad((string)$orderId, 5, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('notify_order_placed')) {
    /** Gọi bên trong transaction đặt hàng, trước commit. */
    function notify_order_placed(PDO $conn, int $userId, int $orderId): bool
    {
        $code = notification_order_code($orderId);
        $created = notification_create(
            $conn,
            $userId,
            $orderId,
            'order_placed',
            'Đặt hàng thành công!',
            "Đơn hàng {$code} của bạn đã được ghi nhận thành công. Cảm ơn bạn đã mua sắm tại Computer Store!",
            'my-orders.php'
        );
        return $created;
    }
}

if (!function_exists('notify_order_status')) {
    /** Chỉ tạo thông báo khi trạng thái thực sự thay đổi. */
    function notify_order_status(PDO $conn, int $orderId, string $oldStatus, string $newStatus): bool
    {
        if ($oldStatus === $newStatus) {
            return false;
        }
        $map = [
            'confirmed'  => ['Đơn hàng đã được xác nhận', 'Đơn hàng %s đã được Computer Store xác nhận.'],
            'preparing'  => ['Đơn hàng đang được chuẩn bị', 'Đơn hàng %s đang được chuẩn bị hàng.'],
            'processing' => ['Đơn hàng đang được chuẩn bị', 'Đơn hàng %s đang được chuẩn bị hàng.'],
            'shipping'   => ['Đơn hàng đang được giao', 'Đơn hàng %s đang trên đường giao đến bạn.'],
            'completed'  => ['Giao hàng thành công', 'Đơn hàng %s đã được giao thành công. Cảm ơn bạn đã mua sắm tại Computer Store!'],
            'delivered'  => ['Giao hàng thành công', 'Đơn hàng %s đã được giao thành công. Cảm ơn bạn đã mua sắm tại Computer Store!'],
            'cancelled'  => ['Đơn hàng đã bị hủy', 'Đơn hàng %s đã bị hủy.'],
        ];
        if (!isset($map[$newStatus])) {
            return false;
        }
        $uStmt = $conn->prepare("SELECT ma_nguoi_dung FROM don_hang WHERE ma_don_hang = ? LIMIT 1");
        $uStmt->execute([$orderId]);
        $userId = (int)$uStmt->fetchColumn();
        if ($userId <= 0) {
            return false;
        }
        [$title, $tpl] = $map[$newStatus];
        return notification_create(
            $conn,
            $userId,
            $orderId,
            'order_status_' . $newStatus,
            $title,
            sprintf($tpl, notification_order_code($orderId)),
            'my-orders.php'
        );
    }
}
