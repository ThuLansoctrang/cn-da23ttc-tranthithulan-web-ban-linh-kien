<?php
/**
 * Partial: thẻ sản phẩm dùng chung (pc-card)
 * Set $card trước khi include.
 */

if (!isset($baseUrl)) { $baseUrl = ''; }
if (!isset($card))    { return; }

$_cid     = (int)($card['product_id'] ?? 0);
$_cname   = htmlspecialchars((string)($card['product_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$_ccat    = htmlspecialchars((string)($card['category_name'] ?? ''), ENT_QUOTES, 'UTF-8');
$_cimg    = htmlspecialchars((string)($card['image_url'] ?? ''), ENT_QUOTES, 'UTF-8');
$_cprice  = (float)($card['price'] ?? 0);
$_csale   = !empty($card['sale_price']) && (float)$card['sale_price'] > 0
            ? (float)$card['sale_price'] : null;
$_cqty    = (int)($card['quantity'] ?? 0);
$_instock = $_cqty > 0;
$_pct     = ($_csale && $_cprice > 0) ? round((1 - $_csale / $_cprice) * 100) : 0;

// Dùng function_exists để tránh lỗi redeclare khi include nhiều lần
if (!function_exists('_pcFmt')) {
    function _pcFmt($p) {
        return number_format((float)$p, 0, ',', '.') . ' đ';
    }
}
if (!function_exists('_pcFmtSold')) {
    function _pcFmtSold(int $n): string {
        if ($n >= 1000) {
            return str_replace('.', ',', rtrim(rtrim(number_format($n / 1000, 1, '.', ''), '0'), '.')) . 'k';
        }
        return number_format($n, 0, ',', '.');
    }
}
if (!function_exists('_pcGetSoldCount')) {
    function _pcGetSoldCount(int $productId): int {
        static $soldMap = null;
        if ($soldMap === null) {
            $soldMap = [];
            try {
                global $conn;
                $db = ($conn instanceof \PDO) ? $conn : (class_exists('\App\Core\Database') ? \App\Core\Database::getConnection() : null);
                if (!$db) {
                    $soldMap = [];
                    return 0;
                }
                $rows = $db->query("
                    SELECT od.ma_san_pham, COALESCE(SUM(od.so_luong), 0) AS sold_count
                    FROM chi_tiet_don_hang od
                    INNER JOIN don_hang o ON o.ma_don_hang = od.ma_don_hang
                    WHERE o.trang_thai IN ('completed', 'delivered')
                    GROUP BY od.ma_san_pham
                ")->fetchAll(\PDO::FETCH_ASSOC);
                foreach ($rows as $r) {
                    $soldMap[(int)$r['ma_san_pham']] = (int)$r['sold_count'];
                }
            } catch (\Throwable $e) {
                $soldMap = [];
            }
        }
        return $soldMap[$productId] ?? 0;
    }
}
$_csold = isset($card['sold_count']) ? (int)$card['sold_count'] : _pcGetSoldCount($_cid);
?>
<article class="pc-card">

    <!-- Khu vực ảnh -->
    <div class="pc-card-media">
        <?php if ($_pct > 0): ?>
            <span class="pc-sale-badge">-<?= $_pct ?>%</span>
        <?php endif; ?>

        <a href="<?= $baseUrl ?>product-detail.php?id=<?= $_cid ?>">
            <?php if ($_cimg): ?>
                <img src="<?= $_cimg ?>" alt="<?= $_cname ?>" loading="lazy">
            <?php else: ?>
                <span class="pc-placeholder">▦</span>
            <?php endif; ?>
        </a>
    </div>

    <!-- Khu vực thông tin -->
    <div class="pc-card-info">

        <!-- Danh mục: căn phải, chữ hoa xanh -->
        <div class="pc-cat"><?= $_ccat ?></div>

        <!-- Tên sản phẩm -->
        <a class="pc-name"
           href="<?= $baseUrl ?>product-detail.php?id=<?= $_cid ?>">
            <?= $_cname ?>
        </a>

        <!-- Giá -->
        <div class="pc-price-row<?= $_csale ? ' pc-price-row--sale' : '' ?>">
            <?php if ($_csale): ?>
                <span class="pc-price-sale"><?= _pcFmt($_csale) ?></span>
                <span class="pc-price-old"><?= _pcFmt($_cprice) ?></span>
            <?php else: ?>
                <span class="pc-price"><?= _pcFmt($_cprice) ?></span>
            <?php endif; ?>
        </div>

        <!-- Tình trạng + Bảo hành -->
        <div class="pc-meta-row">
            <?php if ($_instock): ?>
                <?php if ($_cqty <= 3): ?>
                    <span class="pc-stock" style="color:#d97706;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="3" stroke-linecap="round">
                            <circle cx="12" cy="12" r="9"/>
                            <line x1="12" y1="8" x2="12" y2="12"/>
                            <line x1="12" y1="16" x2="12.01" y2="16"/>
                        </svg>
                        Chỉ còn <?= $_cqty ?> sản phẩm
                    </span>
                <?php else: ?>
                    <span class="pc-stock" style="color:#16a34a;">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="3" stroke-linecap="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        Còn <?= $_cqty ?> sản phẩm
                    </span>
                <?php endif; ?>
            <?php else: ?>
                <span class="pc-stock pc-stock--out">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
                        <line x1="18" y1="6" x2="6" y2="18"/>
                        <line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                    Hết hàng
                </span>
            <?php endif; ?>
            <span class="pc-warranty">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                </svg>
                Bảo hành theo linh kiện
            </span>
            <span class="pc-sold" style="font-size:12px;color:#64748b;font-weight:500;width:100%;">
                Đã bán: <?= _pcFmtSold($_csold) ?>
            </span>
        </div>

        <!-- Nút chức năng -->
        <?php if (($pcCardMode ?? '') === 'buy_now_and_add'): ?>
        <div class="pc-actions">
            <?php if ($_instock): ?>
            <form action="<?= $baseUrl ?>cart.php" method="POST" data-buy-now="1" style="flex:1;display:flex;">
                <input type="hidden" name="product_id" value="<?= $_cid ?>">
                <input type="hidden" name="quantity"   value="1">
                <input type="hidden" name="action"     value="add">
                <input type="hidden" name="buy_now"    value="1">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="pc-btn-cart">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="9"  cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Mua ngay
                </button>
            </form>
            <?php else: ?>
            <button class="pc-btn-cart" disabled>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="9"  cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                Hết hàng
            </button>
            <?php endif; ?>
        </div>
        <button type="button" class="compare-add-btn js-pc-add-stay"
                data-product-id="<?= $_cid ?>"
                data-cart-url="<?= $baseUrl ?>cart.php"
                data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                <?= !$_instock ? 'disabled' : '' ?>>
            Thêm vào giỏ hàng
        </button>
        <span class="compare-add-status js-pc-add-status" aria-live="polite"></span>
        <?php else: ?>
        <div class="pc-actions">
            <?php if ($_instock): ?>
            <form action="<?= $baseUrl ?>cart.php" method="POST" style="flex:1;display:flex;">
                <input type="hidden" name="product_id" value="<?= $_cid ?>">
                <input type="hidden" name="quantity"   value="1">
                <input type="hidden" name="action"     value="add">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" class="pc-btn-cart">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <circle cx="9"  cy="21" r="1"/>
                        <circle cx="20" cy="21" r="1"/>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                    </svg>
                    Thêm vào giỏ
                </button>
            </form>
            <?php else: ?>
            <button class="pc-btn-cart" disabled>
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <circle cx="9"  cy="21" r="1"/>
                    <circle cx="20" cy="21" r="1"/>
                    <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                </svg>
                Hết hàng
            </button>
            <?php endif; ?>
        </div>
        <button type="button" class="compare-add-btn"
                data-product-id="<?= $_cid ?>"
                data-slot="<?= isset($_SESSION['compare_product_ids']) ? count($_SESSION['compare_product_ids']) : 0 ?>"
                data-csrf-token="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            So sánh
        </button>
        <span class="compare-add-status" aria-live="polite"></span>
        <?php endif; ?>

    </div><!-- /pc-card-info -->
</article>
