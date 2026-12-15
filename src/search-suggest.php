<?php
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/search_helper.php';

$q = trim($_GET['q'] ?? '');
if ($q === '' || mb_strlen($q, 'UTF-8') < 1) {
    echo json_encode(['items' => [], 'did_you_mean' => null, 'total' => 0]);
    exit;
}

try {
    $res = cs_search_products($conn, $q);
    $items = array_slice($res['items'], 0, 6);
    $out = [];
    foreach ($items as $row) {
        $price = (!empty($row['sale_price']) && (float)$row['sale_price'] > 0)
            ? (float)$row['sale_price']
            : (float)$row['price'];
        $qty = max(0, (int)$row['quantity']);
        $out[] = [
            'id'        => (int)$row['product_id'],
            'name'      => $row['product_name'],
            'category'  => $row['category_name'] ?? '',
            'price'     => number_format($price, 0, ',', '.') . ' ₫',
            'quantity'  => $qty,
            'stock_text'=> $qty > 3 ? "Còn {$qty} sản phẩm" : ($qty > 0 ? "Chỉ còn {$qty} sản phẩm" : "Hết hàng"),
            'stock_cls' => $qty > 3 ? 'in' : ($qty > 0 ? 'low' : 'out'),
            'image'     => $row['image_url'] ?? '',
            'url'       => 'product-detail.php?id=' . (int)$row['product_id'],
        ];
    }
    echo json_encode([
        'items'        => $out,
        'total'        => count($res['items']),
        'did_you_mean' => $res['did_you_mean'],
    ], JSON_UNESCAPED_UNICODE);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['items' => [], 'error' => 'Search error']);
}
