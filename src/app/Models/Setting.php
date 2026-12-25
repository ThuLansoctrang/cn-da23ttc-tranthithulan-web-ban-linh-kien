<?php

namespace App\Models;

use App\Core\Model;
use PDOException;

class Setting extends Model
{
    protected string $table = 'cai_dat_he_thong';
    protected string $primaryKey = 'khoa_cai_dat';

    public function getValue(string $key, ?string $default = null): ?string
    {
        try {
            $stmt = $this->query(
                "SELECT gia_tri_cai_dat FROM {$this->table} WHERE khoa_cai_dat = ? LIMIT 1",
                [$key]
            );
            $val = $stmt->fetchColumn();
            return $val !== false ? (string)$val : $default;
        } catch (PDOException $e) {
            error_log('Unable to load setting ' . $key . ': ' . $e->getMessage());
            return $default;
        }
    }
}
