<?php
/**
 * Hệ thống ghi nhật ký hoạt động (Activity Logger)
 * - Chỉ ghi sau khi thao tác nghiệp vụ thành công (ưu tiên cùng transaction).
 * - Không lưu mật khẩu, token hoặc dữ liệu nhạy cảm.
 * - Lấy thông tin người thực hiện từ session đã xác thực.
 */

if (!function_exists('get_client_ip')) {
    function get_client_ip(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (!is_string($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return 'unknown';
        }
        return substr($ip, 0, 45);
    }
}

if (!function_exists('sanitize_log_data')) {
    function sanitize_log_data(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }
        $sensitiveKeys = [
            'password', 'password_hash', 'confirm_password', 'new_password', 'old_password',
            'token', 'token_hash', 'csrf_token', 'secret', 'api_key', 'provider_payload',
        ];
        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);
            $isSensitive = false;
            foreach ($sensitiveKeys as $sKey) {
                if (str_contains($lowerKey, $sKey)) {
                    $isSensitive = true;
                    break;
                }
            }
            if ($isSensitive) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = sanitize_log_data($value);
            } elseif (is_bool($value) || is_int($value) || is_float($value) || $value === null) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = (string)$value;
            }
        }
        return $clean;
    }
}

if (!function_exists('compute_log_diff')) {
    /**
     * So sánh dữ liệu trước và sau, chỉ giữ lại những trường thực sự thay đổi.
     * @return array{old: array, new: array}
     */
    function compute_log_diff(array $before, array $after): array
    {
        $before = sanitize_log_data($before) ?? [];
        $after = sanitize_log_data($after) ?? [];
        $allKeys = array_unique(array_merge(array_keys($before), array_keys($after)));
        $old = [];
        $new = [];

        foreach ($allKeys as $key) {
            $bVal = $before[$key] ?? null;
            $aVal = $after[$key] ?? null;
            if ((string)$bVal !== (string)$aVal) {
                $old[$key] = $bVal;
                $new[$key] = $aVal;
            }
        }
        return ['old' => $old, 'new' => $new];
    }
}

if (!function_exists('log_activity')) {
    /**
     * Ghi một bản ghi nhật ký vào bảng `logs`.
     *
     * @param PDO    $conn
     * @param string $action      create|update|delete|login|login_failed|logout|register|status_change
     * @param string $description Mô tả ngắn gọn tiếng Việt
     * @param array  $options     target_type, target_id, old_data, new_data, user_id, username, role
     */
    function log_activity(PDO $conn, string $action, string $description, array $options = []): bool
    {
        try {
            $userId = array_key_exists('user_id', $options)
                ? ($options['user_id'] !== null ? (int)$options['user_id'] : null)
                : (!empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);

            $username = array_key_exists('username', $options)
                ? (string)$options['username']
                : (!empty($_SESSION['username']) ? (string)$_SESSION['username'] : null);

            $role = array_key_exists('role', $options)
                ? (string)$options['role']
                : (!empty($_SESSION['role']) ? (string)$_SESSION['role'] : ($userId ? null : 'guest'));

            $targetType = isset($options['target_type']) && $options['target_type'] !== ''
                ? substr((string)$options['target_type'], 0, 50)
                : null;

            $targetId = isset($options['target_id']) && $options['target_id'] !== ''
                ? substr((string)$options['target_id'], 0, 64)
                : null;

            $oldArr = isset($options['old_data']) && is_array($options['old_data'])
                ? sanitize_log_data($options['old_data'])
                : null;
            $newArr = isset($options['new_data']) && is_array($options['new_data'])
                ? sanitize_log_data($options['new_data'])
                : null;

            $oldJson = ($oldArr !== null && count($oldArr) > 0)
                ? json_encode($oldArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;
            $newJson = ($newArr !== null && count($newArr) > 0)
                ? json_encode($newArr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null;

            $stmt = $conn->prepare(
                "INSERT INTO logs
                    (user_id, username, role, action, target_type, target_id, description, old_data, new_data, ip_address, created_at)
                 VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())"
            );

            return $stmt->execute([
                $userId,
                $username !== null ? substr($username, 0, 100) : null,
                $role !== null ? substr($role, 0, 30) : null,
                substr(trim($action), 0, 100),
                $targetType,
                $targetId,
                $description,
                $oldJson,
                $newJson,
                get_client_ip(),
            ]);
        } catch (Throwable $e) {
            error_log('Activity log failed: ' . $e->getMessage());
            return false;
        }
    }
}
