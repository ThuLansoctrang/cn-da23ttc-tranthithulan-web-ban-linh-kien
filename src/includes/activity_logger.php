<?php
/**
 * Centralized System Activity Logger (Nhật ký hoạt động hệ thống)
 * Uses table `nhat_ky_he_thong` via PDO prepared statements.
 */

if (!function_exists('activity_sensitive_keys')) {
    function activity_sensitive_keys(): array
    {
        return [
            'password', 'mat_khau', 'password_hash', 'new_password', 'old_password', 'confirm_password',
            'token', 'csrf_token', 'reset_token', 'access_token', 'refresh_token',
            'secret', 'api_key', 'ma_google', 'otp', 'signature', 'authorization',
        ];
    }
}

if (!function_exists('activity_sanitize_data')) {
    /**
     * Remove sensitive keys recursively before storing in activity log.
     */
    function activity_sanitize_data(?array $data): ?array
    {
        if ($data === null) {
            return null;
        }
        $sensitive = activity_sensitive_keys();
        $clean = [];
        foreach ($data as $key => $value) {
            $lowerKey = strtolower((string)$key);
            if (in_array($lowerKey, $sensitive, true)) {
                continue;
            }
            if (is_array($value)) {
                $clean[$key] = activity_sanitize_data($value);
            } elseif (is_bool($value)) {
                $clean[$key] = $value ? 'Có' : 'Không';
            } elseif (is_scalar($value) || $value === null) {
                $clean[$key] = $value;
            } else {
                $clean[$key] = json_encode($value, JSON_UNESCAPED_UNICODE);
            }
        }
        return $clean;
    }
}

if (!function_exists('activity_compute_diff')) {
    /**
     * Return [beforeChanged, afterChanged] containing only fields that actually changed.
     */
    function activity_compute_diff(?array $before, ?array $after): array
    {
        $bClean = activity_sanitize_data($before);
        $aClean = activity_sanitize_data($after);

        if ($bClean === null || $aClean === null) {
            return [$bClean, $aClean];
        }

        $bDiff = [];
        $aDiff = [];
        $keys = array_unique(array_merge(array_keys($bClean), array_keys($aClean)));

        foreach ($keys as $key) {
            $bVal = $bClean[$key] ?? null;
            $aVal = $aClean[$key] ?? null;

            $bNorm = is_numeric($bVal) ? (string)(float)$bVal : (string)($bVal ?? '');
            $aNorm = is_numeric($aVal) ? (string)(float)$aVal : (string)($aVal ?? '');

            if ($bNorm !== $aNorm) {
                $bDiff[$key] = $bVal;
                $aDiff[$key] = $aVal;
            }
        }

        return [
            empty($bDiff) ? null : $bDiff,
            empty($aDiff) ? null : $aDiff,
        ];
    }
}

if (!function_exists('activity_client_ip')) {
    /**
     * Safely resolve client IP address without blindly trusting client headers.
     */
    function activity_client_ip(): ?string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? null;
        if (is_string($ip) && filter_var($ip, FILTER_VALIDATE_IP)) {
            return $ip;
        }
        return null;
    }
}

if (!function_exists('log_activity')) {
    /**
     * Record a real activity into `nhat_ky_he_thong`.
     * Call this AFTER the business DB operation succeeds (ideally inside the same transaction).
     *
     * @param PDO         $conn        Active PDO connection
     * @param string      $action      create|update|delete|login|logout|login_failed|status_update|register|...
     * @param string      $entity      san_pham|danh_muc|don_hang|nguoi_dung|xac_thuc|danh_gia|flash_sale|ton_kho|sao_luu|he_thong
     * @param int|string|null $entityId Affected record ID
     * @param string      $description Human-readable description
     * @param array|null  $before      Data before change (sanitized, diffed if $after provided)
     * @param array|null  $after       Data after change (sanitized, diffed if $before provided)
     * @param array       $actorOverride Optional explicit actor ['id' => int|null, 'role' => string|null, 'name' => string|null] (use ONLY for auth events)
     */
    function log_activity(
        PDO $conn,
        string $action,
        string $entity,
        $entityId = null,
        string $description = '',
        ?array $before = null,
        ?array $after = null,
        array $actorOverride = []
    ): bool {
        try {
            $userId = array_key_exists('id', $actorOverride)
                ? ($actorOverride['id'] !== null ? (int)$actorOverride['id'] : null)
                : (!empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null);

            $role = array_key_exists('role', $actorOverride)
                ? ($actorOverride['role'] !== null ? strtolower(trim((string)$actorOverride['role'])) : null)
                : (!empty($_SESSION['role']) ? strtolower(trim((string)$_SESSION['role'])) : null);

            $actorName = array_key_exists('name', $actorOverride)
                ? ($actorOverride['name'] !== null ? trim((string)$actorOverride['name']) : null)
                : (trim((string)($_SESSION['username'] ?? $_SESSION['full_name'] ?? '')) ?: null);

            if ($userId !== null && $actorName === null) {
                $stmtUser = $conn->prepare('SELECT ten_dang_nhap FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1');
                $stmtUser->execute([$userId]);
                $actorName = $stmtUser->fetchColumn() ?: null;
            }

            if ($before !== null && $after !== null) {
                [$beforeDiff, $afterDiff] = activity_compute_diff($before, $after);
            } else {
                $beforeDiff = activity_sanitize_data($before);
                $afterDiff  = activity_sanitize_data($after);
            }

            $beforeJson = $beforeDiff !== null ? json_encode($beforeDiff, JSON_UNESCAPED_UNICODE) : null;
            $afterJson  = $afterDiff !== null ? json_encode($afterDiff, JSON_UNESCAPED_UNICODE) : null;

            $stmt = $conn->prepare(
                'INSERT INTO nhat_ky_he_thong
                    (ma_nguoi_dung, vai_tro, ten_nguoi_thuc_hien, hanh_dong, doi_tuong, ma_doi_tuong, mo_ta, du_lieu_truoc, du_lieu_sau, dia_chi_ip)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );

            return $stmt->execute([
                $userId,
                $role,
                $actorName,
                strtolower(trim($action)),
                strtolower(trim($entity)),
                $entityId !== null ? (string)$entityId : null,
                trim($description),
                $beforeJson,
                $afterJson,
                activity_client_ip(),
            ]);
        } catch (Throwable $e) {
            error_log('Activity log failed: ' . $e->getMessage());
            return false;
        }
    }
}

if (!function_exists('activity_action_label')) {
    function activity_action_label(string $action): string
    {
        $map = [
            'create'        => 'Thêm mới',
            'update'        => 'Chỉnh sửa',
            'delete'        => 'Xóa',
            'login'         => 'Đăng nhập',
            'logout'        => 'Đăng xuất',
            'login_failed'  => 'Đăng nhập thất bại',
            'register'      => 'Đăng ký',
            'status_update' => 'Cập nhật trạng thái',
            'backup'        => 'Sao lưu',
            'restore'       => 'Khôi phục',
        ];
        return $map[strtolower($action)] ?? $action;
    }
}

if (!function_exists('activity_action_badge')) {
    function activity_action_badge(string $action): string
    {
        $map = [
            'create'        => 'bg-success-subtle text-success border border-success-subtle',
            'update'        => 'bg-primary-subtle text-primary border border-primary-subtle',
            'delete'        => 'bg-danger-subtle text-danger border border-danger-subtle',
            'login'         => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'logout'        => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
            'login_failed'  => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'register'      => 'bg-success-subtle text-success border border-success-subtle',
            'status_update' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'backup'        => 'bg-info-subtle text-info-emphasis border border-info-subtle',
            'restore'       => 'bg-danger-subtle text-danger border border-danger-subtle',
        ];
        return $map[strtolower($action)] ?? 'bg-secondary-subtle text-secondary';
    }
}

if (!function_exists('activity_entity_label')) {
    function activity_entity_label(?string $entity): string
    {
        if (!$entity) {
            return 'Hệ thống';
        }
        $map = [
            'san_pham'   => 'Sản phẩm',
            'danh_muc'   => 'Danh mục',
            'don_hang'   => 'Đơn hàng',
            'nguoi_dung' => 'Người dùng',
            'xac_thuc'   => 'Xác thực',
            'danh_gia'   => 'Đánh giá',
            'flash_sale' => 'Flash Sale',
            'ton_kho'    => 'Tồn kho',
            'sao_luu'    => 'Sao lưu',
            'he_thong'   => 'Hệ thống',
        ];
        return $map[strtolower($entity)] ?? $entity;
    }
}

if (!function_exists('activity_role_label')) {
    function activity_role_label(?string $role): string
    {
        if (!$role) {
            return 'Khách';
        }
        $map = [
            'admin'    => 'Admin',
            'manager'  => 'Manager',
            'customer' => 'Customer',
        ];
        return $map[strtolower($role)] ?? ucfirst($role);
    }
}

if (!function_exists('activity_role_badge')) {
    function activity_role_badge(?string $role): string
    {
        $map = [
            'admin'    => 'bg-danger-subtle text-danger border border-danger-subtle',
            'manager'  => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
            'customer' => 'bg-light text-dark border',
        ];
        return $map[strtolower((string)$role)] ?? 'bg-secondary-subtle text-secondary';
    }
}

if (!function_exists('activity_field_label')) {
    function activity_field_label(string $field): string
    {
        $map = [
            'ten_san_pham'       => 'Tên sản phẩm',
            'ma_danh_muc'        => 'Mã danh mục',
            'thuong_hieu'        => 'Thương hiệu',
            'gia_ban'            => 'Giá bán',
            'gia_giam'           => 'Giá giảm',
            'so_luong'           => 'Số lượng tồn kho',
            'trang_thai'         => 'Trạng thái',
            'mo_ta'              => 'Mô tả',
            'ten_danh_muc'       => 'Tên danh mục',
            'duong_dan'          => 'Đường dẫn (slug)',
            'trang_thai_don'     => 'Trạng thái đơn hàng',
            'trang_thai_thanh_toan' => 'Trạng thái thanh toán',
            'tong_tien'          => 'Tổng tiền',
            'ho_ten'             => 'Họ tên',
            'ten_dang_nhap'      => 'Tên đăng nhập',
            'email'              => 'Email',
            'so_dien_thoai'      => 'Số điện thoại',
            'vai_tro'            => 'Vai trò',
            'so_sao'             => 'Số sao',
            'binh_luan'          => 'Bình luận',
            'phan_hoi_admin'     => 'Phản hồi quản trị',
            'bat_dau_flash_sale' => 'Bắt đầu Flash Sale',
            'ket_thuc_flash_sale'=> 'Kết thúc Flash Sale',
            'phan_tram_giam'     => 'Phần trăm giảm',
            'ma_van_don'         => 'Mã vận đơn',
            'don_vi_van_chuyen'  => 'Đơn vị vận chuyển',
        ];
        return $map[$field] ?? $field;
    }
}
