<?php

namespace App\Models;

use App\Core\Model;

class User extends Model
{
    protected string $table = 'nguoi_dung';
    protected string $primaryKey = 'ma_nguoi_dung';

    public function findByUsernameOrEmail(string $identifier): ?array
    {
        $stmt = $this->query(
            "SELECT ma_nguoi_dung AS user_id, ho_ten AS full_name, ten_dang_nhap AS username, email, mat_khau AS password, vai_tro AS role, trang_thai AS status
             FROM {$this->table}
             WHERE ten_dang_nhap = ? OR email = ?
             LIMIT 1",
            [$identifier, $identifier]
        );
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function existsByUsernameOrEmail(string $username, string $email): bool
    {
        $stmt = $this->query(
            "SELECT ma_nguoi_dung FROM {$this->table} WHERE ten_dang_nhap = ? OR email = ? LIMIT 1",
            [$username, $email]
        );
        return $stmt->fetch() !== false;
    }

    public function findByGoogleIdOrEmail(string $googleId, string $email): ?array
    {
        $stmt = $this->query(
            "SELECT ma_nguoi_dung AS user_id, ho_ten AS full_name, ten_dang_nhap AS username, email, ma_google AS google_id, nha_cung_cap AS provider, vai_tro AS role, trang_thai AS status
             FROM {$this->table}
             WHERE ma_google = ? OR email = ?
             LIMIT 1",
            [$googleId, $email]
        );
        $row = $stmt->fetch();
        return $row !== false ? $row : null;
    }

    public function linkGoogleAccount(int $userId, string $googleId): void
    {
        $this->query(
            "UPDATE {$this->table}
             SET ma_google = ?, nha_cung_cap = CASE WHEN nha_cung_cap = 'local' THEN 'google' ELSE nha_cung_cap END
             WHERE ma_nguoi_dung = ?",
            [$googleId, $userId]
        );
    }

    public function createGoogleCustomer(string $fullName, string $email, string $googleId): int
    {
        $baseUsername = preg_replace('/[^a-zA-Z0-9_-]/', '', strstr($email, '@', true) ?: 'user');
        if (strlen($baseUsername) < 3) {
            $baseUsername = 'gg_' . substr(bin2hex(random_bytes(4)), 0, 8);
        }
        $username = substr($baseUsername, 0, 80);
        $suffix = 1;
        while ($this->existsByUsernameOrEmail($username, '')) {
            $username = substr($baseUsername, 0, 75) . '_' . $suffix++;
        }

        // Không lưu mật khẩu Google; đặt chuỗi ngẫu nhiên không thể dùng để đăng nhập thường
        $randomUnusablePass = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

        $this->query(
            "INSERT INTO {$this->table}
                (ho_ten, ten_dang_nhap, email, ma_google, nha_cung_cap, mat_khau, vai_tro, trang_thai)
             VALUES (?, ?, ?, ?, 'google', ?, 'customer', 'active')",
            [$fullName, $username, $email, $googleId, $randomUnusablePass]
        );
        return (int)$this->db->lastInsertId();
    }

    public function createCustomer(array $data): int
    {
        $this->query(
            "INSERT INTO {$this->table}
                (ho_ten, ten_dang_nhap, email, mat_khau, so_dien_thoai, vai_tro, trang_thai)
             VALUES (?, ?, ?, ?, ?, 'customer', 'active')",
            [
                $data['full_name'],
                $data['username'],
                $data['email'],
                password_hash($data['password'], PASSWORD_DEFAULT),
                $data['phone'] !== '' ? $data['phone'] : null,
            ]
        );
        return (int)$this->db->lastInsertId();
    }
}
