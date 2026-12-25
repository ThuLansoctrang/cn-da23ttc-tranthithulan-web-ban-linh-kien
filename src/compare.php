<?php
require_once __DIR__ . '/config/database.php';
ob_start();
require_once __DIR__ . '/config/database.php';
ob_end_clean();

if (empty($_SESSION['compare_product_ids']) || !is_array($_SESSION['compare_product_ids'])) {
    $_SESSION['compare_product_ids'] = [];
}

function compareEscape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function compareProductSelect(PDO $conn): string
{
    $saleSubquery = "(SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1)";

    return "SELECT p.ma_san_pham AS product_id, p.ma_danh_muc AS category_id, p.ten_san_pham AS product_name, p.gia_ban AS price,
                   $saleSubquery AS sale_price, p.so_luong AS quantity,
                   c.ten_danh_muc AS category_name,
                   (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi
                    WHERE pi.ma_san_pham = p.ma_san_pham
                    ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
            FROM san_pham p
            INNER JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc
            WHERE p.trang_thai = 'active' AND c.trang_thai = 'active'";
}

function compareLoadProducts(PDO $conn, array $ids): array
{
    if (!$ids) {
        return [];
    }

    $ids = array_values(array_map('intval', $ids));
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $conn->prepare(compareProductSelect($conn) . " AND p.ma_san_pham IN ($marks)");
    $stmt->execute($ids);
    $rows = [];
    foreach ($stmt->fetchAll() as $row) {
        $row['specs'] = [];
        $rows[(int)$row['product_id']] = $row;
    }

    $specTable = $conn->query("SHOW TABLES LIKE 'thong_so_san_pham'")->fetchColumn();
    if ($specTable && $rows) {
        $specStmt = $conn->prepare(
            "SELECT ma_san_pham AS product_id, ten_thong_so AS spec_name, gia_tri_thong_so AS spec_value
             FROM thong_so_san_pham
             WHERE ma_san_pham IN ($marks)
             ORDER BY thu_tu_hien_thi ASC, ma_thong_so ASC"
        );
        $specStmt->execute($ids);
        foreach ($specStmt->fetchAll() as $spec) {
            $id = (int)$spec['product_id'];
            $name = trim((string)$spec['spec_name']);
            if ($name !== '' && isset($rows[$id])) {
                $rows[$id]['specs'][$name] = (string)$spec['spec_value'];
            }
        }
    }

    $ordered = [];
    foreach ($ids as $id) {
        if (isset($rows[$id])) {
            $ordered[] = $rows[$id];
        }
    }
    return $ordered;
}

function compareState(PDO $conn): array
{
    $ids = array_slice(array_values(array_unique(array_filter(
        array_map('intval', $_SESSION['compare_product_ids']),
        static function ($id) { return $id > 0; }
    ))), 0, 3);
    $_SESSION['compare_product_ids'] = $ids;

    $products = compareLoadProducts($conn, $ids);
    $ids = array_map(static function ($product) { return (int)$product['product_id']; }, $products);
    $_SESSION['compare_product_ids'] = $ids;
    $categoryId = $products ? (int)$products[0]['category_id'] : null;
    return [
        'products' => $products,
        'categoryId' => $categoryId,
        'csrfToken' => $_SESSION['csrf_token'] ?? ''
    ];
}

function compareRespond(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['compare_action'])) {
    $action = (string)$_POST['compare_action'];
    if ($action !== 'search') {
        $token = $_POST['csrf_token'] ?? '';
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        if (!is_string($token) || $sessionToken === '' || !hash_equals($sessionToken, $token)) {
            compareRespond(['success' => false, 'message' => 'Phiên thao tác hết hạn. Hãy tải lại trang.'], 419);
        }
    }

    try {
        if ($action === 'search') {
            $keyword = trim((string)($_POST['keyword'] ?? ''));
            $state = compareState($conn);
            $sql = compareProductSelect($conn);
            $params = [];
            if ($state['categoryId'] !== null) {
                $sql .= ' AND p.ma_danh_muc = ?';
                $params[] = $state['categoryId'];
            }
            if ($keyword !== '') {
                $sql .= ' AND (p.ten_san_pham LIKE ? OR c.ten_danh_muc LIKE ?)';
                $params[] = '%' . $keyword . '%';
                $params[] = '%' . $keyword . '%';
            }
            $sql .= ' ORDER BY p.ten_san_pham ASC LIMIT 30';
            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            compareRespond(['success' => true, 'items' => $stmt->fetchAll()]);
        }

        if ($action === 'set') {
            $productId = filter_var($_POST['product_id'] ?? null, FILTER_VALIDATE_INT);
            $slot = filter_var($_POST['slot'] ?? null, FILTER_VALIDATE_INT);
            if (!$productId || $productId < 1 || $slot === false || $slot < 0 || $slot > 2) {
                compareRespond(['success' => false, 'message' => 'Sản phẩm hoặc vị trí không hợp lệ.'], 422);
            }

            $ids = array_values($_SESSION['compare_product_ids']);
            if ($slot > count($ids)) {
                compareRespond(['success' => false, 'message' => 'Vui lòng chọn lần lượt các vị trí.'], 422);
            }
            $product = compareLoadProducts($conn, [(int)$productId]);
            if (!$product) {
                compareRespond(['success' => false, 'message' => 'Sản phẩm không tồn tại hoặc đã ngừng kinh doanh.'], 404);
            }

            foreach ($ids as $index => $id) {
                if ($index !== (int)$slot && (int)$id === (int)$productId) {
                    compareRespond(['success' => false, 'message' => 'Sản phẩm này đã có trong danh sách so sánh.'], 422);
                }
            }
            $otherIds = $ids;
            if (isset($otherIds[$slot])) {
                unset($otherIds[$slot]);
            }
            if ($otherIds) {
                $others = compareLoadProducts($conn, array_values($otherIds));
                if ($others && (int)$others[0]['category_id'] !== (int)$product[0]['category_id']) {
                    compareRespond(['success' => false, 'message' => 'Chỉ có thể so sánh sản phẩm cùng danh mục.'], 422);
                }
            }
            if ($slot === count($ids) && count($ids) >= 3) {
                compareRespond(['success' => false, 'message' => 'Bạn chỉ có thể so sánh tối đa 3 sản phẩm.'], 422);
            }
            $ids[$slot] = (int)$productId;
            $_SESSION['compare_product_ids'] = array_values($ids);
        } elseif ($action === 'remove') {
            $slot = filter_var($_POST['slot'] ?? null, FILTER_VALIDATE_INT);
            if ($slot === false || $slot < 0 || $slot > 2) {
                compareRespond(['success' => false, 'message' => 'Vị trí sản phẩm không hợp lệ.'], 422);
            }
            $ids = array_values($_SESSION['compare_product_ids']);
            if (isset($ids[$slot])) {
                array_splice($ids, $slot, 1);
            }
            $_SESSION['compare_product_ids'] = $ids;
        } elseif ($action === 'clear') {
            $_SESSION['compare_product_ids'] = [];
        } else {
            compareRespond(['success' => false, 'message' => 'Thao tác không hợp lệ.'], 400);
        }

        compareRespond(['success' => true, 'state' => compareState($conn)]);
    } catch (PDOException $exception) {
        error_log('Product comparison query failed: ' . $exception->getMessage());
        compareRespond(['success' => false, 'message' => 'Không thể tải dữ liệu so sánh. Vui lòng thử lại.'], 500);
    }
}

$state = compareState($conn);
$pageTitle = 'So sánh sản phẩm | CHUYENNGHANH COMPUTER';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= compareEscape($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/comparison.css?v=<?= filemtime(__DIR__ . '/assets/css/comparison.css') ?>">
</head>
<body>
<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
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
<?php require __DIR__ . '/includes/footer.php'; ?>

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
<script src="assets/js/compare-page.js?v=<?= filemtime(__DIR__ . '/assets/js/compare-page.js') ?>"></script>
</body>
</html>

