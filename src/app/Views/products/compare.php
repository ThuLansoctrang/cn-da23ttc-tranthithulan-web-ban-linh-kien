<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= compareEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/comparison.css?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/css/comparison.css') ?>">
</head>
<body>
<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once dirname(__DIR__, 3) . '/includes/navbar.php';
?>
<main class="compare-page">
    <div class="compare-container">
        <header class="compare-heading">
            <span class="compare-eyebrow">TƯ VẤN CHỌN LINH KIỆN</span>
            <h1>SO SÁNH SẢN PHẨM</h1>
            <p>So sánh thông số kỹ thuật để lựa chọn linh kiện phù hợp</p>
        </header>

        <div class="compare-toolbar">
            <span id="compare-count"><?= count($state['products']) ?>/3 sản phẩm đã chọn</span>
            <div class="compare-toolbar-actions">
                <label class="compare-difference-toggle">
                    <input type="checkbox" id="compare-differences">
                    <span class="compare-switch" aria-hidden="true"></span>
                    Chỉ hiển thị điểm khác biệt
                </label>
                <button class="compare-clear" id="compare-clear" type="button" <?= !$state['products'] ? 'disabled' : '' ?>>
                    Xóa tất cả
                </button>
            </div>
        </div>

        <section class="compare-slots" id="compare-slots" aria-label="Sản phẩm được chọn">
            <?php for ($slot = 0; $slot < 3; $slot++): ?>
                <?php $product = $state['products'][$slot] ?? null; ?>
                <article class="compare-slot<?= $product ? ' is-filled' : '' ?>">
                    <span class="compare-slot-number">SẢN PHẨM <?= $slot + 1 ?></span>
                    <div class="compare-slot-content">
                        <?php if ($product): ?>
                            <?php if (!empty($product['image_url'])): ?>
                                <img src="<?= compareEscape($product['image_url']) ?>" alt="<?= compareEscape($product['product_name']) ?>">
                            <?php else: ?>
                                <span class="compare-slot-placeholder">Ảnh</span>
                            <?php endif; ?>
                            <strong><?= compareEscape($product['product_name']) ?></strong>
                            <span class="compare-slot-price">
                                <?= compareEscape(number_format((float)($product['sale_price'] ?: $product['price']), 0, ',', '.')) ?> đ
                            </span>
                        <?php else: ?>
                            <span class="compare-slot-placeholder">+</span>
                            <strong>Chưa chọn sản phẩm</strong>
                        <?php endif; ?>
                    </div>
                    <div class="compare-slot-actions">
                        <button class="compare-pick" type="button" data-slot="<?= $slot ?>">
                            <?= $product ? 'Thay đổi' : 'Chọn sản phẩm' ?>
                        </button>
                        <?php if ($product): ?>
                            <button class="compare-remove" type="button" data-slot="<?= $slot ?>" aria-label="Xóa <?= compareEscape($product['product_name']) ?>">
                                ×
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endfor; ?>
        </section>

        <section id="compare-content" aria-live="polite">
            <?php if (!$state['products']): ?>
                <div class="compare-empty">
                    <span class="compare-empty-icon" aria-hidden="true">↔</span>
                    <h2>Bắt đầu so sánh sản phẩm</h2>
                    <p>Chọn ít nhất 2 sản phẩm cùng danh mục để xem chi tiết và tìm ra lựa chọn phù hợp.</p>
                    <button class="compare-pick" type="button" data-slot="0">Chọn sản phẩm đầu tiên</button>
                </div>
            <?php else: ?>
                <div class="compare-table-wrap compare-table-wrap--<?= count($state['products']) ?>">
                    <table class="compare-table compare-table--<?= count($state['products']) ?>" id="compare-table">
                        <thead><tr>
                            <th scope="col">TIÊU CHÍ</th>
                            <?php foreach ($state['products'] as $index => $product): ?>
                                <th scope="col">SẢN PHẨM <?= $index + 1 ?></th>
                            <?php endforeach; ?>
                        </tr></thead>
                        <tbody>
                        <?php
                        $specNames = [];
                        foreach ($state['products'] as $product) {
                            foreach (array_keys($product['specs']) as $specName) {
                                if (!in_array($specName, $specNames, true)) {
                                    $specNames[] = $specName;
                                }
                            }
                        }
                        $compareRows = [
                            ['Hình ảnh', 'image'],
                            ['Tên sản phẩm', 'name'],
                            ['Giá bán', 'price'],
                            ['Giá khuyến mãi', 'sale'],
                            ['Danh mục', 'category'],
                            ['Tình trạng', 'stock']
                        ];
                        $currentPrices = array_map(static function ($product) {
                            return (float)(!empty($product['sale_price']) ? $product['sale_price'] : $product['price']);
                        }, $state['products']);
                        $priceHasDifference = count($currentPrices) > 1 && count(array_unique($currentPrices)) > 1;
                        $lowestCurrentPrice = $priceHasDifference ? min($currentPrices) : null;
                        foreach ($compareRows as [$label, $key]):
                            $values = [];
                            foreach ($state['products'] as $product) {
                                if ($key === 'image') $values[] = (string)($product['image_url'] ?? '');
                                elseif ($key === 'name') $values[] = (string)$product['product_name'];
                                elseif ($key === 'price') $values[] = (float)$product['price'];
                                elseif ($key === 'sale') $values[] = !empty($product['sale_price']) ? (float)$product['sale_price'] : null;
                                elseif ($key === 'category') $values[] = (string)$product['category_name'];
                                else $values[] = (int)$product['quantity'] > 0 ? 'Còn hàng' : 'Hết hàng';
                            }
                            $normalized = array_map(static function ($value) {
                                return is_string($value) ? mb_strtolower(trim($value), 'UTF-8') : (string)$value;
                            }, $values);
                            $different = count(array_unique($normalized)) > 1;
                        ?>
                            <tr class="<?= $different ? 'compare-different' : 'compare-same' ?>">
                                <th scope="row"><?= compareEscape($label) ?></th>
                                <?php foreach ($state['products'] as $index => $product): ?>
                                    <?php
                                    $isBestEffectivePrice = $priceHasDifference
                                        && $currentPrices[$index] === $lowestCurrentPrice
                                        && (($key === 'price' && empty($product['sale_price']))
                                            || ($key === 'sale' && !empty($product['sale_price'])));
                                    ?>
                                    <td class="<?= $isBestEffectivePrice ? 'compare-best' : '' ?>">
                                        <?php if ($key === 'image'): ?>
                                            <?php if (!empty($product['image_url'])): ?>
                                                <img class="compare-product-image" src="<?= compareEscape($product['image_url']) ?>" alt="<?= compareEscape($product['product_name']) ?>">
                                            <?php else: ?>—<?php endif; ?>
                                        <?php elseif ($key === 'name'): ?>
                                            <a class="compare-product-name" href="product-detail.php?id=<?= (int)$product['product_id'] ?>"><?= compareEscape($product['product_name']) ?></a>
                                        <?php elseif ($key === 'price'): ?>
                                            <strong><?= compareEscape(number_format($values[$index], 0, ',', '.')) ?> đ</strong>
                                        <?php elseif ($key === 'sale'): ?>
                                            <?= $values[$index] !== null ? compareEscape(number_format($values[$index], 0, ',', '.') . ' đ') : '—' ?>
                                        <?php elseif ($key === 'category'): ?>
                                            <?= compareEscape($values[$index]) ?>
                                        <?php else: ?>
                                            <span class="<?= (int)$product['quantity'] > 0 ? 'compare-stock-in' : 'compare-stock-out' ?>"><?= $values[$index] ?></span>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <?php foreach ($specNames as $specName):
                            $values = [];
                            foreach ($state['products'] as $product) {
                                $values[] = trim((string)($product['specs'][$specName] ?? ''));
                            }
                            $present = array_values(array_filter($values, static function ($value) { return $value !== ''; }));
                            $different = count(array_unique(array_map(static function ($value) {
                                return mb_strtolower($value, 'UTF-8');
                            }, $present))) > 1 || (count($present) > 0 && count($present) < count($values));
                        ?>
                            <tr class="<?= $different ? 'compare-different' : 'compare-same' ?>">
                                <th scope="row"><?= compareEscape($specName) ?></th>
                                <?php foreach ($values as $value): ?>
                                    <td>
                                        <?= $value !== '' ? nl2br(compareEscape($value)) : '—' ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                            <tr class="compare-action-row">
                                <th scope="row">Thao tác</th>
                                <?php foreach ($state['products'] as $product): ?>
                                    <td>
                                        <a class="compare-detail-link" href="product-detail.php?id=<?= (int)$product['product_id'] ?>">Xem chi tiết</a>
                                        <?php if ((int)$product['quantity'] > 0): ?>
                                            <form action="cart.php" method="POST" class="compare-cart-form">
                                                <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">
                                                <input type="hidden" name="quantity" value="1">
                                                <input type="hidden" name="action" value="add">
                                                <input type="hidden" name="csrf_token" value="<?= compareEscape($_SESSION['csrf_token'] ?? '') ?>">
                                                <button type="submit">Thêm vào giỏ</button>
                                            </form>
                                        <?php else: ?>
                                            <button type="button" class="compare-unavailable" disabled>Hết hàng</button>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p class="compare-note">Chỉ hiển thị thông số có trong cơ sở dữ liệu. Dấu “—” nghĩa là chưa có dữ liệu.</p>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require dirname(__DIR__, 3) . '/includes/footer.php'; ?>

<div class="compare-modal" id="compare-modal" aria-hidden="true">
    <div class="compare-modal-backdrop" data-close-modal></div>
    <section class="compare-modal-panel" role="dialog" aria-modal="true" aria-labelledby="compare-modal-title">
        <header>
            <div><h2 id="compare-modal-title">Chọn sản phẩm</h2><p>Tìm kiếm sản phẩm trong cùng danh mục</p></div>
            <button type="button" class="compare-modal-close" data-close-modal aria-label="Đóng">&times;</button>
        </header>
        <label class="compare-search">
            <input id="compare-search-input" type="search" placeholder="Nhập tên sản phẩm..." autocomplete="off">
        </label>
        <div class="compare-search-results" id="compare-search-results"></div>
    </section>
</div>
<div class="compare-toast" id="compare-toast" role="status" aria-live="polite"></div>

<script>
window.compareConfig = {
    csrfToken: <?= json_encode($_SESSION['csrf_token'] ?? '') ?>,
    products: <?= json_encode($state['products'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>
};
</script>
<script src="assets/js/compare-page.js?v=<?= filemtime(dirname(__DIR__, 3) . '/assets/js/compare-page.js') ?>"></script>
</body>
</html>

