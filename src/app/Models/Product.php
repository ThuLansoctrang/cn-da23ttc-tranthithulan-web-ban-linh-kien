<?php

namespace App\Models;

use App\Core\Model;

require_once dirname(__DIR__, 2) . '/includes/search_helper.php';

class Product extends Model
{
    protected string $table = 'san_pham';
    protected string $primaryKey = 'ma_san_pham';

    public function getFlashSaleProducts(int $limit = 8): array
    {
        $sql = "SELECT
                    p.ma_san_pham AS product_id,
                    p.ten_san_pham AS product_name,
                    p.gia_ban AS price,
                    ct.gia_khuyen_mai AS sale_price,
                    p.so_luong AS quantity,
                    c.ten_danh_muc AS category_name,
                    (
                        SELECT pi.duong_dan_anh
                        FROM hinh_anh_san_pham pi
                        WHERE pi.ma_san_pham = p.ma_san_pham
                        ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
                        LIMIT 1
                    ) AS image_url
                FROM san_pham p
                INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
                INNER JOIN chi_tiet_khuyen_mai ct ON ct.ma_san_pham = p.ma_san_pham
                INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh
                    AND ctkm.trang_thai = 'active'
                    AND ctkm.ngay_bat_dau <= NOW()
                    AND ctkm.ngay_ket_thuc >= NOW()
                WHERE p.trang_thai = 'active'
                  AND c.trang_thai = 'active'
                  AND p.so_luong > 0
                  AND p.gia_ban > 0
                  AND ct.gia_khuyen_mai > 0
                  AND ct.gia_khuyen_mai < p.gia_ban
                ORDER BY ((p.gia_ban - ct.gia_khuyen_mai) / p.gia_ban) DESC
                LIMIT " . (int)$limit;

        return $this->db->query($sql)->fetchAll();
    }

    public function getLatestProducts(int $limit = 8): array
    {
        $sql = "SELECT
                    p.ma_san_pham AS product_id,
                    p.ten_san_pham AS product_name,
                    p.gia_ban AS price,
                    p.so_luong AS quantity,
                    c.ten_danh_muc AS category_name,
                    (
                        SELECT pi.duong_dan_anh
                        FROM hinh_anh_san_pham pi
                        WHERE pi.ma_san_pham = p.ma_san_pham
                        ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
                        LIMIT 1
                    ) AS image_url
                FROM san_pham p
                INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
                WHERE p.trang_thai = 'active'
                  AND c.trang_thai = 'active'
                ORDER BY p.ngay_tao DESC
                LIMIT " . (int)$limit;

        return $this->db->query($sql)->fetchAll();
    }

    public function filterAndPaginate(array $filters, int $page = 1, int $perPage = 12): array
    {
        $keyword = trim((string)($filters['keyword'] ?? ''));
        $categoryId = $filters['category_id'] ?? '';
        $minPrice = $filters['min_price'] ?? '';
        $maxPrice = $filters['max_price'] ?? '';
        $stockFilter = $filters['stock'] ?? '';
        $sort = $filters['sort'] ?? 'newest';

        $sortOptions = [
            'recommended' => 'CASE WHEN p.so_luong > 0 THEN 0 ELSE 1 END ASC, p.ngay_tao DESC, p.ma_san_pham DESC',
            'newest' => 'p.ngay_tao DESC, p.ma_san_pham DESC',
            'price_asc' => 'p.gia_ban ASC, p.ma_san_pham DESC',
            'price_desc' => 'p.gia_ban DESC, p.ma_san_pham DESC',
            'name_asc' => 'p.ten_san_pham ASC',
        ];
        if (!isset($sortOptions[$sort])) {
            $sort = 'newest';
        }

        $didYouMean = null;
        $isFuzzy = false;

        if ($keyword !== '') {
            $searchRes = cs_search_products($this->db, $keyword, [
                'category_id' => $categoryId,
                'min_price' => $minPrice,
                'max_price' => $maxPrice,
                'stock' => $stockFilter,
            ]);
            $allMatched = $searchRes['items'];
            $didYouMean = $searchRes['did_you_mean'];
            $isFuzzy = $searchRes['is_fuzzy'];

            if ($sort === 'price_asc') {
                usort($allMatched, fn($a, $b) => ((float)$a['price']) <=> ((float)$b['price']));
            } elseif ($sort === 'price_desc') {
                usort($allMatched, fn($a, $b) => ((float)$b['price']) <=> ((float)$a['price']));
            } elseif ($sort === 'newest') {
                usort($allMatched, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
            }

            $totalProducts = count($allMatched);
            $totalPages = max(1, (int)ceil($totalProducts / $perPage));
            $page = max(1, min($page, $totalPages));
            $offset = ($page - 1) * $perPage;
            $products = array_slice($allMatched, $offset, $perPage);
        } else {
            $where = ["p.trang_thai='active'", "c.trang_thai='active'"];
            $params = [];

            if ($categoryId !== '') {
                $where[] = 'p.ma_danh_muc = :category_id';
                $params[':category_id'] = (int)$categoryId;
            }
            if ($minPrice !== '') {
                $where[] = 'p.gia_ban >= :min_price';
                $params[':min_price'] = (float)$minPrice;
            }
            if ($maxPrice !== '') {
                $where[] = 'p.gia_ban <= :max_price';
                $params[':max_price'] = (float)$maxPrice;
            }
            if ($stockFilter === 'in') {
                $where[] = 'p.so_luong > 0';
            } elseif ($stockFilter === 'out') {
                $where[] = 'p.so_luong = 0';
            }

            $whereSql = implode(' AND ', $where);
            $countStmt = $this->query(
                "SELECT COUNT(*) FROM san_pham p INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc WHERE $whereSql",
                $params
            );
            $totalProducts = (int)$countStmt->fetchColumn();

            $totalPages = max(1, (int)ceil($totalProducts / $perPage));
            $page = max(1, min($page, $totalPages));
            $offset = ($page - 1) * $perPage;

            $productStmt = $this->query(
                "SELECT
                    p.ma_san_pham AS product_id, p.ten_san_pham AS product_name, p.mo_ta AS description, p.gia_ban AS price,
                    (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price,
                    p.so_luong AS quantity, p.ngay_tao AS created_at, c.ten_danh_muc AS category_name,
                    (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
                     WHERE pi.ma_san_pham = p.ma_san_pham
                     ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
                 FROM san_pham p
                 INNER JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
                 WHERE $whereSql
                 ORDER BY " . $sortOptions[$sort] . "
                 LIMIT $perPage OFFSET $offset",
                $params
            );
            $products = $productStmt->fetchAll();
        }

        return [
            'products' => $products,
            'totalProducts' => $totalProducts,
            'totalPages' => $totalPages,
            'page' => $page,
            'didYouMean' => $didYouMean,
            'isFuzzy' => $isFuzzy,
        ];
    }

    public function searchSuggest(string $keyword, int $limit = 6): array
    {
        $res = cs_search_products($this->db, $keyword);
        $items = array_slice($res['items'], 0, $limit);
        $out = [];

        foreach ($items as $row) {
            $price = (!empty($row['sale_price']) && (float)$row['sale_price'] > 0)
                ? (float)$row['sale_price']
                : (float)$row['price'];
            $qty = max(0, (int)$row['quantity']);
            $out[] = [
                'id' => (int)$row['product_id'],
                'name' => $row['product_name'],
                'category' => $row['category_name'] ?? '',
                'price' => number_format($price, 0, ',', '.') . ' ₫',
                'quantity' => $qty,
                'stock_text' => $qty > 3 ? "Còn {$qty} sản phẩm" : ($qty > 0 ? "Chỉ còn {$qty} sản phẩm" : 'Hết hàng'),
                'stock_cls' => $qty > 3 ? 'in' : ($qty > 0 ? 'low' : 'out'),
                'image' => $row['image_url'] ?? '',
                'url' => 'product-detail.php?id=' . (int)$row['product_id'],
            ];
        }

        return [
            'items' => $out,
            'total' => count($res['items']),
            'did_you_mean' => $res['did_you_mean'],
        ];
    }
}
