<?php
/**
 * Search helper for Computer Store
 * - Vietnamese accent-insensitive normalization
 * - Multi-field matching: product_name, category_name, SKU (PC-XXX), description
 * - Relevance scoring & ranking
 * - Typo fallback & "Did you mean" suggestion
 */

if (!function_exists('cs_normalize_vi')) {
    function cs_normalize_vi(string $str): string
    {
        $str = mb_strtolower(trim($str), 'UTF-8');
        $map = [
            'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a',
            'â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a',
            'ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
            'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e',
            'ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
            'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
            'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o',
            'ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o',
            'ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
            'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u',
            'ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
            'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y',
            'đ'=>'d',
        ];
        $str = strtr($str, $map);
        $str = preg_replace('/[^\p{L}\p{N}\s\-]+/u', ' ', $str);
        $str = preg_replace('/\s+/', ' ', $str);
        return trim($str);
    }
}

if (!function_exists('cs_search_products')) {
    /**
     * Search active products with optional filters and relevance ranking.
     *
     * @param PDO    $conn
     * @param string $keyword
     * @param array  $filters ['category_id' => int|null, 'min_price' => float|null, 'max_price' => float|null, 'stock' => string]
     * @return array ['items' => array, 'did_you_mean' => string|null, 'is_fuzzy' => bool]
     */
    function cs_search_products(PDO $conn, string $keyword, array $filters = []): array
    {
        $where = ["p.trang_thai = 'active'"];
        $params = [];

        if (!empty($filters['category_id'])) {
            $where[] = "p.ma_danh_muc = :category_id";
            $params[':category_id'] = (int)$filters['category_id'];
        }
        if (isset($filters['min_price']) && $filters['min_price'] !== '') {
            $where[] = "p.gia_ban >= :min_price";
            $params[':min_price'] = (float)$filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '') {
            $where[] = "p.gia_ban <= :max_price";
            $params[':max_price'] = (float)$filters['max_price'];
        }
        if (($filters['stock'] ?? '') === 'in') {
            $where[] = "p.so_luong > 0";
        } elseif (($filters['stock'] ?? '') === 'out') {
            $where[] = "p.so_luong = 0";
        }

        $sql = "
            SELECT
                p.ma_san_pham AS product_id,
                p.ma_danh_muc AS category_id,
                p.ten_san_pham AS product_name,
                p.mo_ta AS description,
                p.gia_ban AS price,
                (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price,
                p.so_luong AS quantity,
                p.ngay_tao AS created_at,
                c.ten_danh_muc AS category_name,
                (
                    SELECT pi.duong_dan_anh
                    FROM hinh_anh_san_pham pi
                    WHERE pi.ma_san_pham = p.ma_san_pham
                    ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC
                    LIMIT 1
                ) AS image_url
            FROM san_pham p
            LEFT JOIN danh_muc c ON p.ma_danh_muc = c.ma_danh_muc
            WHERE " . implode(' AND ', $where);

        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $normQuery = cs_normalize_vi($keyword);
        if ($normQuery === '') {
            return ['items' => $rows, 'did_you_mean' => null, 'is_fuzzy' => false];
        }

        $tokens = array_values(array_filter(explode(' ', $normQuery), fn($t) => $t !== ''));
        $strictMatches = [];

        foreach ($rows as $row) {
            $sku = 'pc-' . str_pad((string)$row['product_id'], 3, '0', STR_PAD_LEFT);
            $normName = cs_normalize_vi((string)$row['product_name']);
            $normCat  = cs_normalize_vi((string)($row['category_name'] ?? ''));
            $normDesc = cs_normalize_vi((string)($row['description'] ?? ''));
            $combined = $normName . ' ' . $normCat . ' ' . $sku . ' ' . $normDesc;

            // Every token must appear in at least one field
            $allMatch = true;
            foreach ($tokens as $tok) {
                if (strpos($combined, $tok) === false) {
                    $allMatch = false;
                    break;
                }
            }
            if (!$allMatch) {
                continue;
            }

            // Compute relevance score (higher = better)
            $score = 0;
            if ($normName === $normQuery) {
                $score += 1000; // Priority 1: Exact name match
            } elseif (strpos($normName, $normQuery) === 0) {
                $score += 700;  // Priority 2a: Name starts with full query
            } elseif (strpos($normName, $normQuery) !== false) {
                $score += 500;  // Priority 2b: Name contains full query
            }

            if ($sku === $normQuery || strpos($sku, $normQuery) !== false) {
                $score += 450;  // Priority 3: SKU match
            }

            $nameTokens = 0;
            $catTokens = 0;
            $descTokens = 0;
            foreach ($tokens as $tok) {
                if (strpos($normName, $tok) !== false) {
                    $nameTokens++;
                    // Bonus for word-boundary match
                    if (preg_match('/(^|\s|\-)' . preg_quote($tok, '/') . '/u', $normName)) {
                        $score += 30;
                    }
                }
                if (strpos($normCat, $tok) !== false) {
                    $catTokens++;
                }
                if (strpos($normDesc, $tok) !== false) {
                    $descTokens++;
                }
            }

            // Require at least one token to match product_name, category_name, or SKU
            // so generic words in description (e.g. "màn hình" in a CPU description) don't return unrelated products.
            if ($nameTokens === 0 && $catTokens === 0 && strpos($sku, $normQuery) === false) {
                continue;
            }

            if ($nameTokens === count($tokens)) {
                $score += 300;
            } else {
                $score += $nameTokens * 80;
            }
            if ($catTokens === count($tokens)) {
                $score += 180; // Priority 4a: Category match
            } else {
                $score += $catTokens * 40;
            }
            $score += $descTokens * 15; // Priority 4b: Description match

            $row['_search_score'] = $score;
            $strictMatches[] = $row;
        }

        if (!empty($strictMatches)) {
            usort($strictMatches, fn($a, $b) => $b['_search_score'] <=> $a['_search_score']);
            return ['items' => $strictMatches, 'did_you_mean' => null, 'is_fuzzy' => false];
        }

        // Priority 5: Typo / fuzzy fallback only when strict search yields 0 results
        $commonTypos = [
            'keyboad' => 'keyboard',
            'moniter' => 'monitor',
            'intell'  => 'intel',
            'ryzenz'  => 'ryzen',
            'corsai'  => 'corsair',
            'logitec' => 'logitech',
            'samsng'  => 'samsung',
        ];

        $correctedTokens = [];
        $hasCorrection = false;
        foreach ($tokens as $tok) {
            if (isset($commonTypos[$tok])) {
                $correctedTokens[] = $commonTypos[$tok];
                $hasCorrection = true;
            } else {
                $correctedTokens[] = $tok;
            }
        }

        // Also check Levenshtein against vocabulary from product names & categories
        if (!$hasCorrection && count($tokens) === 1 && strlen($tokens[0]) >= 4) {
            $qTok = $tokens[0];
            $bestWord = null;
            $bestDist = 3;
            foreach ($rows as $row) {
                $words = preg_split('/[\s\-]+/', cs_normalize_vi($row['product_name'] . ' ' . ($row['category_name'] ?? '')));
                foreach ($words as $w) {
                    if (strlen($w) < 4) continue;
                    $d = levenshtein($qTok, $w);
                    if ($d > 0 && $d <= 2 && $d < $bestDist) {
                        $bestDist = $d;
                        $bestWord = $w;
                    }
                }
            }
            if ($bestWord !== null) {
                $correctedTokens = [$bestWord];
                $hasCorrection = true;
            }
        }

        if ($hasCorrection) {
            $suggested = implode(' ', $correctedTokens);
            $retry = cs_search_products($conn, $suggested, $filters);
            if (!empty($retry['items'])) {
                return [
                    'items' => $retry['items'],
                    'did_you_mean' => $suggested,
                    'is_fuzzy' => true,
                ];
            }
        }

        return ['items' => [], 'did_you_mean' => null, 'is_fuzzy' => false];
    }
}
