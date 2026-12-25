<?php
ob_start();
$conn = \App\Core\Database::getConnection();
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
