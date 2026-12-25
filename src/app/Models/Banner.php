<?php

namespace App\Models;

use App\Core\Model;
use Throwable;

class Banner extends Model
{
    protected string $table = 'banner';
    protected string $primaryKey = 'ma_banner';

    public function getActiveBanners(): array
    {
        try {
            return $this->db->query(
                "SELECT ma_banner AS banner_id, tieu_de AS title, noi_dung, duong_dan_anh AS url, lien_ket AS link
                 FROM {$this->table}
                 WHERE trang_thai = 1
                   AND (ngay_bat_dau IS NULL OR ngay_bat_dau <= NOW())
                   AND (ngay_ket_thuc IS NULL OR ngay_ket_thuc >= NOW())
                 ORDER BY thu_tu_hien_thi ASC, ma_banner ASC"
            )->fetchAll();
        } catch (Throwable $e) {
            return [];
        }
    }
}
