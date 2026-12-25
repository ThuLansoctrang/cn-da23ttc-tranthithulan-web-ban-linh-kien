<?php

namespace App\Models;

use App\Core\Model;

class Category extends Model
{
    protected string $table = 'danh_muc';
    protected string $primaryKey = 'ma_danh_muc';

    public function getActiveCategories(): array
    {
        return $this->db->query(
            "SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name
             FROM {$this->table}
             WHERE trang_thai = 'active'
             ORDER BY ten_danh_muc ASC"
        )->fetchAll();
    }
}
