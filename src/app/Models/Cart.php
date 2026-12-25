<?php

namespace App\Models;

use App\Core\Model;
use RuntimeException;
use Throwable;

class Cart extends Model
{
    protected string $table = 'gio_hang';
    protected string $primaryKey = 'ma_gio_hang';

    public function getActiveCartId(int $userId): int
    {
        $stmt = $this->query(
            "SELECT ma_gio_hang FROM {$this->table} WHERE ma_nguoi_dung = :u AND trang_thai = 'active' ORDER BY ma_gio_hang DESC LIMIT 1",
            [':u' => $userId]
        );
        $id = $stmt->fetchColumn();
        if ($id) {
            return (int)$id;
        }

        $this->query(
            "INSERT INTO {$this->table} (ma_nguoi_dung, trang_thai) VALUES (:u, 'active')",
            [':u' => $userId]
        );
        return (int)$this->db->lastInsertId();
    }

    public function addItem(int $cartId, int $productId, int $quantity): int
    {
        try {
            $this->db->beginTransaction();

            $ps = $this->query(
                "SELECT ma_san_pham AS product_id, ten_san_pham AS product_name, gia_ban AS price, so_luong AS quantity FROM san_pham WHERE ma_san_pham = :id AND trang_thai = 'active' FOR UPDATE",
                [':id' => $productId]
            );
            $product = $ps->fetch();
            if (!$product) {
                throw new RuntimeException('Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.');
            }
            if ((int)$product['quantity'] < 1) {
                throw new RuntimeException('Sản phẩm đã hết hàng.');
            }

            $is = $this->query(
                'SELECT ma_chi_tiet_gio_hang AS cart_item_id, so_luong AS quantity FROM chi_tiet_gio_hang WHERE ma_gio_hang = :c AND ma_san_pham = :p FOR UPDATE',
                [':c' => $cartId, ':p' => $productId]
            );
            $existing = $is->fetch();
            $newQty = $quantity + ($existing ? (int)$existing['quantity'] : 0);
            if ($newQty > (int)$product['quantity']) {
                throw new RuntimeException('Số lượng vượt quá tồn kho (' . (int)$product['quantity'] . ').');
            }

            if ($existing) {
                $this->query(
                    'UPDATE chi_tiet_gio_hang SET so_luong = :q WHERE ma_chi_tiet_gio_hang = :i',
                    [':q' => $newQty, ':i' => $existing['cart_item_id']]
                );
            } else {
                $this->query(
                    'INSERT INTO chi_tiet_gio_hang (ma_gio_hang, ma_san_pham, so_luong) VALUES (:c, :p, :q)',
                    [':c' => $cartId, ':p' => $productId, ':q' => $quantity]
                );
            }

            $countStmt = $this->query(
                'SELECT COALESCE(SUM(so_luong), 0) FROM chi_tiet_gio_hang WHERE ma_gio_hang = :c',
                [':c' => $cartId]
            );
            $cartCount = (int)$countStmt->fetchColumn();
            $this->db->commit();

            return $cartCount;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateItemQuantity(int $cartId, int $itemId, int $quantity): void
    {
        try {
            $this->db->beginTransaction();

            $stmt = $this->query(
                "SELECT ci.ma_chi_tiet_gio_hang AS cart_item_id, p.so_luong AS stock
                 FROM chi_tiet_gio_hang ci
                 INNER JOIN san_pham p ON p.ma_san_pham = ci.ma_san_pham
                 WHERE ci.ma_chi_tiet_gio_hang = :i AND ci.ma_gio_hang = :c AND p.trang_thai = 'active'
                 FOR UPDATE",
                [':i' => $itemId, ':c' => $cartId]
            );
            $row = $stmt->fetch();
            if (!$row) {
                throw new RuntimeException('Không tìm thấy sản phẩm trong giỏ hàng.');
            }
            if ($quantity > (int)$row['stock']) {
                throw new RuntimeException('Số lượng vượt quá tồn kho (' . (int)$row['stock'] . ').');
            }

            $this->query(
                'UPDATE chi_tiet_gio_hang SET so_luong = :q WHERE ma_chi_tiet_gio_hang = :i AND ma_gio_hang = :c',
                [':q' => $quantity, ':i' => $itemId, ':c' => $cartId]
            );
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function removeItem(int $cartId, int $itemId): void
    {
        $this->query(
            'DELETE FROM chi_tiet_gio_hang WHERE ma_chi_tiet_gio_hang = :i AND ma_gio_hang = :c',
            [':i' => $itemId, ':c' => $cartId]
        );
    }

    public function getItems(int $cartId): array
    {
        $stmt = $this->query(
            "SELECT ci.ma_chi_tiet_gio_hang AS cart_item_id, ci.so_luong AS cart_quantity,
                    p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.gia_ban AS price, p.so_luong AS stock,
                    p.trang_thai AS product_status, c.trang_thai AS category_status,
                    (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
                     WHERE pi.ma_san_pham = p.ma_san_pham
                     ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
             FROM chi_tiet_gio_hang ci
             INNER JOIN san_pham p ON p.ma_san_pham = ci.ma_san_pham
             INNER JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
             WHERE ci.ma_gio_hang = :c
             ORDER BY ci.ngay_tao DESC, ci.ma_chi_tiet_gio_hang DESC",
            [':c' => $cartId]
        );
        return $stmt->fetchAll();
    }
}
