
<?php
require_once __DIR__ . "/config/database.php";
require_once __DIR__ . "/includes/search_helper.php";

/* ===== 1. HAM HO TRO ===== */
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function formatPrice($price)
{
    return number_format((float) $price, 0, ",", ".") . " đ";
}

/* ===== 2. LAY CAC DIEU KIEN TIM KIEM ===== */
$keyword = trim($_GET["keyword"] ?? "");
$categoryId = filter_var(
    $_GET["category"] ?? "",
    FILTER_VALIDATE_INT
);

if (!$categoryId || $categoryId < 1) {
    $categoryId = "";
}

$minPrice = $_GET["min_price"] ?? "";
$maxPrice = $_GET["max_price"] ?? "";

if (
    $minPrice !== "" &&
    (!is_numeric($minPrice) || (float) $minPrice < 0)
) {
    $minPrice = "";
}

if (
    $maxPrice !== "" &&
    (!is_numeric($maxPrice) || (float) $maxPrice < 0)
) {
    $maxPrice = "";
}

$sort = $_GET["sort"] ?? "newest";

/* Chi chap nhan cac cach sap xep duoc quy dinh */
$sortOptions = [
    "recommended" => "CASE WHEN p.quantity > 0 THEN 0 ELSE 1 END ASC, p.created_at DESC, p.product_id DESC",
    "newest"     => "p.created_at DESC, p.product_id DESC",
    "price_asc"  => "p.price ASC, p.product_id DESC",
    "price_desc" => "p.price DESC, p.product_id DESC",
    "name_asc"   => "p.product_name ASC"
];

if (!isset($sortOptions[$sort])) {
    $sort = "newest";
}

$view = $_GET["view"] ?? "list";
if (!in_array($view, ["list", "grid"], true)) {
    $view = "list";
}

/* Tinh trang hang */
$stockFilter = $_GET['stock'] ?? '';
if (!in_array($stockFilter, ['in', 'out', ''], true)) {
    $stockFilter = '';
}

/* ===== 3. LAY DANH MUC ===== */
$categoryStmt = $conn->query("
    SELECT category_id, category_name
    FROM categories
    WHERE status='active'
    ORDER BY category_name ASC
");

$categories = $categoryStmt->fetchAll();

/* ===== 4. TAO DIEU KIEN TRUY VAN ===== */
$where = [
    "p.status='active'",
    "c.status='active'"
];

$params = [];

if ($keyword !== "") {
    // Tach keyword thanh tung tu, tim tat ca deu phai xuat hien (AND)
    $words = array_filter(array_map('trim', preg_split('/\s+/', $keyword)));
    if (count($words) === 1) {
        // 1 tu: LIKE binh thuong, tim trong ten + mo ta + danh muc
        $where[] = "(p.product_name LIKE :keyword OR p.description LIKE :keyword OR c.category_name LIKE :keyword)";
        $params[":keyword"] = "%" . $words[0] . "%";
    } else {
        // Nhieu tu: moi tu phai co mat trong ten hoac mo ta hoac danh muc
        foreach ($words as $i => $word) {
            $key = ":kw$i";
            $where[] = "(p.product_name LIKE $key OR p.description LIKE $key OR c.category_name LIKE $key)";
            $params[$key] = "%" . $word . "%";
        }
    }
}

if ($categoryId !== "") {
    $where[] = "p.category_id = :category_id";
    $params[":category_id"] = (int) $categoryId;
}

if ($minPrice !== "") {
    $where[] = "p.price >= :min_price";
    $params[":min_price"] = (float) $minPrice;
}

if ($maxPrice !== "") {
    $where[] = "p.price <= :max_price";
    $params[":max_price"] = (float) $maxPrice;
}

if ($stockFilter === 'in') {
    $where[] = "p.quantity > 0";
} elseif ($stockFilter === 'out') {
    $where[] = "p.quantity = 0";
}

$whereSql = implode(" AND ", $where);

/* ===== 5-7. TIM KIEM VA PHAN TRANG ===== */
$didYouMean = null;
$isFuzzy = false;
$perPage = 12;

if ($keyword !== "") {
    $searchRes = cs_search_products($conn, $keyword, [
        'category_id' => $categoryId,
        'min_price'   => $minPrice,
        'max_price'   => $maxPrice,
        'stock'       => $stockFilter,
    ]);
    $allMatched = $searchRes['items'];
    $didYouMean = $searchRes['did_you_mean'];
    $isFuzzy    = $searchRes['is_fuzzy'];

    if ($sort === 'price_asc') {
        usort($allMatched, fn($a, $b) => ((float)$a['price']) <=> ((float)$b['price']));
    } elseif ($sort === 'price_desc') {
        usort($allMatched, fn($a, $b) => ((float)$b['price']) <=> ((float)$a['price']));
    } elseif ($sort === 'newest') {
        usort($allMatched, fn($a, $b) => strcmp((string)$b['created_at'], (string)$a['created_at']));
    }

    $totalProducts = count($allMatched);
    $totalPages = max(1, (int) ceil($totalProducts / $perPage));
    $page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT);
    $page = ($page && $page > 0) ? $page : 1;
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;
    $products = array_slice($allMatched, $offset, $perPage);
} else {
    $countSql = "
        SELECT COUNT(*)
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.category_id
        WHERE $whereSql
    ";
    $countStmt = $conn->prepare($countSql);
    $countStmt->execute($params);
    $totalProducts = (int) $countStmt->fetchColumn();

    $totalPages = max(1, (int) ceil($totalProducts / $perPage));
    $page = filter_var($_GET["page"] ?? 1, FILTER_VALIDATE_INT);
    $page = ($page && $page > 0) ? $page : 1;
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $perPage;

    $productSql = "
        SELECT
            p.product_id,
            p.product_name,
            p.description,
            p.price,
            p.sale_price,
            p.quantity,
            p.created_at,
            c.category_name,
            (
                SELECT pi.image_url
                FROM product_images pi
                WHERE pi.product_id = p.product_id
                ORDER BY pi.is_primary DESC, pi.image_id ASC
                LIMIT 1
            ) AS image_url
        FROM products p
        INNER JOIN categories c
            ON p.category_id = c.category_id
        WHERE $whereSql
        ORDER BY " . $sortOptions[$sort] . "
        LIMIT $perPage OFFSET $offset
    ";
    $productStmt = $conn->prepare($productSql);
    $productStmt->execute($params);
    $products = $productStmt->fetchAll();
}

/* ===== 8. GIU DIEU KIEN KHI CHUYEN TRANG ===== */
function pageUrl($pageNumber)
{
    $query = $_GET;
    $query["page"] = $pageNumber;

    return "products.php?" . http_build_query($query);
}

function viewUrl($view)
{
    $query = $_GET;
    $query["view"] = $view;

    return "products.php?" . http_build_query($query);
}

/* Lay ten danh muc dang chon */
$selectedCategoryName = "";

foreach ($categories as $category) {
    if ((string) $category["category_id"] === (string) $categoryId) {
        $selectedCategoryName = $category["category_name"];
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Tất cả sản phẩm | CHUYENNGHANH COMPUTER</title>

    <link rel="stylesheet" href="assets/css/style.css?v=<?= filemtime(__DIR__ . '/assets/css/style.css') ?>">
    <link rel="stylesheet" href="assets/css/comparison.css?v=<?= filemtime(__DIR__ . '/assets/css/comparison.css') ?>">

    <style>
        /* ===== GIAO DIEN TRANG SAN PHAM ===== */

        .catalog-page {
            padding: 28px 0 60px;
            background: #f7f9fc;
            min-height: 65vh;
        }

        .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            gap: 9px;
            margin-bottom: 22px;
            color: #77849a;
            font-size: 13px;
        }

        .breadcrumb a:hover { color: var(--blue-600); }

        .catalog-heading { margin-bottom: 20px; }
        .catalog-heading h1 {
            margin: 0 0 5px;
            font-size: clamp(22px, 3vw, 30px);
            letter-spacing: -0.6px;
        }
        .catalog-heading p { margin: 0; color: var(--muted); font-size: 14px; }

        /* ===== TOOLBAR ===== */
        .catalog-toolbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
            padding: 12px 16px;
            border: 1px solid var(--border);
            border-radius: 12px;
            background: #fff;
        }

        .toolbar-left  { display: flex; align-items: center; gap: 10px; }
        .toolbar-controls { display: contents; }
        .toolbar-right { display: flex; align-items: center; gap: 9px; font-size: 13px; color: #53657d; }

        .result-count  { color: #69788e; font-size: 13px; }
        .result-count strong { color: var(--text); }
        .sort-open-btn,
        .view-toggle { display: none; }

        /* Nút bộ lọc */
        .btn-filter {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 9px 16px;
            border: 2px solid var(--blue-600);
            border-radius: 9px;
            background: var(--blue-600);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            white-space: nowrap;
            transition: background .18s, border-color .18s;
            position: relative;
        }
        .btn-filter:hover { background: var(--blue-800); border-color: var(--blue-800); }
        .btn-filter svg  { flex-shrink: 0; }

        /* Badge số lọc đang active */
        .filter-badge {
            display: none;
            align-items: center;
            justify-content: center;
            width: 18px;
            height: 18px;
            border-radius: 50%;
            background: #fff;
            color: var(--blue-600);
            font-size: 10px;
            font-weight: 800;
        }
        .filter-badge.show { display: inline-flex; }

        /* Select sắp xếp */
        .sort-select {
            padding: 9px 10px;
            border: 1px solid #dce4ef;
            border-radius: 8px;
            background: #fff;
            color: var(--text);
            font: inherit;
            font-size: 13px;
            outline: none;
            cursor: pointer;
        }
        .sort-select:focus {
            border-color: var(--blue-600);
            box-shadow: 0 0 0 3px rgba(37,99,235,.08);
        }

        /* ===== FILTER MODAL (box giữa màn hình) ===== */
        .filter-wrapper {
            position: static;
        }

        .filter-dropdown {
            display: none;
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) scale(0.96);
            z-index: 300;
            width: min(480px, calc(100vw - 32px));
            max-height: calc(100vh - 60px);
            overflow-y: auto;
            padding: 26px 28px;
            background: #fff;
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: 0 24px 64px rgba(15, 30, 60, 0.22);
            opacity: 0;
            transition: opacity .2s ease, transform .2s ease;
        }

        .filter-dropdown.open {
            display: block;
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
            animation: fmodal .2s ease forwards;
        }

        @keyframes fmodal {
            from { opacity: 0; transform: translate(-50%, -52%) scale(0.96); }
            to   { opacity: 1; transform: translate(-50%, -50%) scale(1); }
        }

        .filter-dropdown-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 18px;
        }
        .filter-dropdown-header h3 {
            margin: 0;
            font-size: 16px;
            font-weight: 800;
            color: var(--text);
        }
        .filter-close-btn {
            display: grid;
            place-items: center;
            width: 28px; height: 28px;
            border: 0;
            border-radius: 7px;
            background: #f0f3f9;
            color: #53657d;
            font-size: 16px;
            cursor: pointer;
            line-height: 1;
        }
        .filter-close-btn:hover { background: #e2e8f0; color: var(--text); }

        /* Nhóm lọc */
        .fd-group { margin-bottom: 16px; }
        .fd-label {
            display: block;
            margin-bottom: 7px;
            font-size: 12px;
            font-weight: 700;
            color: #34445c;
            letter-spacing: .3px;
            text-transform: uppercase;
        }
        .fd-input,
        .fd-select {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #dce4ef;
            border-radius: 9px;
            background: #f8faff;
            color: var(--text);
            font: inherit;
            font-size: 13px;
            outline: none;
            transition: border-color .17s, box-shadow .17s;
        }
        .fd-input:focus,
        .fd-select:focus {
            border-color: var(--blue-600);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(37,99,235,.08);
        }

        .fd-price-row { display: grid; grid-template-columns: 1fr 1fr; gap: 9px; }

        /* Tình trạng hàng */
        .fd-stock-row { display: flex; gap: 10px; }
        .fd-stock-opt {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            padding: 9px 10px;
            border: 1.5px solid #dce4ef;
            border-radius: 9px;
            background: #f8faff;
            font-size: 13px;
            font-weight: 600;
            color: #53657d;
            cursor: pointer;
            transition: border-color .15s, background .15s, color .15s;
            user-select: none;
        }
        .fd-stock-opt input[type="radio"] { display: none; }
        .fd-stock-opt.selected,
        .fd-stock-opt:has(input:checked) {
            border-color: var(--blue-600);
            background: #eaf2ff;
            color: var(--blue-600);
        }

        .fd-divider { height: 1px; background: var(--border); margin: 16px 0; }

        /* Actions */
        .fd-actions { display: grid; gap: 9px; }
        .fd-submit {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 42px;
            border: 0;
            border-radius: 9px;
            background: var(--blue-600);
            color: #fff;
            font: inherit;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background .18s;
        }
        .fd-submit:hover { background: var(--blue-800); }
        .fd-reset {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 40px;
            border: 1px solid #dce4ef;
            border-radius: 9px;
            background: #fff;
            color: #53657d;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            transition: background .15s;
        }
        .fd-reset:hover { background: #f5f7fa; color: var(--text); }

        /* ===== DANH SACH SAN PHAM ===== */
        .product-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
        }

        /* pc-card trong product-grid giữ nguyên chiều cao đồng đều */
        .product-grid .pc-card { height: 100%; }

        .product-image-link {
            display: block;
            width: 100%;
            height: 100%;
        }
        .product-image-link img {
            width: 100%;
            height: 100%;
            object-fit: contain;
        }

        .catalog-empty {
            grid-column: 1 / -1;
            padding: 55px 20px;
            border: 1px dashed #cad7e9;
            border-radius: 14px;
            background: #fff;
            text-align: center;
        }
        .catalog-empty h2 { margin: 0 0 8px; font-size: 20px; }
        .catalog-empty p  { margin: 0 0 18px; color: var(--muted); font-size: 14px; }
        .catalog-empty a  {
            display: inline-block;
            padding: 10px 16px;
            border-radius: 8px;
            background: var(--blue-600);
            color: #fff;
            font-size: 13px;
            font-weight: 700;
        }

        .pagination {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
            gap: 7px;
            margin-top: 28px;
        }
        .pagination a,
        .pagination span {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 38px;
            height: 38px;
            padding: 0 11px;
            border: 1px solid #dce4ef;
            border-radius: 8px;
            background: #fff;
            color: #42536b;
            font-size: 13px;
        }
        .pagination .current {
            border-color: var(--blue-600);
            background: var(--blue-600);
            color: #fff;
        }

        .catalog-tag {
            position: absolute;
            top: 12px;
            left: 12px;
            padding: 5px 8px;
            border-radius: 6px;
            background: #e7f7ed;
            color: #197342;
            font-size: 11px;
            font-weight: 700;
        }
        .catalog-tag.sold-out { background: #fff0f0; color: #bd3636; }

        /* Overlay tối phủ toàn màn hình */
        .filter-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 290;
            background: rgba(15, 30, 60, 0.45);
            backdrop-filter: blur(3px);
        }
        .filter-overlay.open { display: block; }

        .sort-sheet-overlay {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 310;
            background: rgba(15, 23, 42, .48);
            backdrop-filter: blur(5px);
        }
        .sort-sheet-overlay.open { display: block; }
        .sort-sheet {
            display: none;
            position: fixed;
            inset: auto 0 0;
            z-index: 311;
            padding: 8px 0 max(12px, env(safe-area-inset-bottom, 0px));
            border-radius: 24px 24px 0 0;
            background: #fff;
            box-shadow: 0 -12px 40px rgba(15, 23, 42, .14);
            transform: translateY(24px);
            opacity: 0;
            transition: opacity .2s ease, transform .2s ease;
        }
        .sort-sheet.open { display: block; transform: translateY(0); opacity: 1; }
        .sort-sheet-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            min-height: 64px;
            padding: 0 22px;
            border-bottom: 1px solid #e8edf5;
        }
        .sort-sheet-header h2 {
            margin: 0;
            color: #172b46;
            font-size: 18px;
            font-weight: 700;
        }
        .sort-sheet-close {
            display: grid;
            place-items: center;
            width: 40px;
            height: 40px;
            border: 0;
            border-radius: 50%;
            background: transparent;
            color: #172b46;
            font-size: 26px;
            cursor: pointer;
        }
        .sort-option {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 100%;
            min-height: 66px;
            padding: 0 22px;
            border: 0;
            border-bottom: 1px solid #edf0f5;
            background: #fff;
            color: #53657d;
            font: inherit;
            font-size: 16px;
            text-align: left;
            cursor: pointer;
        }
        .sort-option:last-child { border-bottom: 0; }
        .sort-option[aria-pressed="true"] {
            background: #f0f5ff;
            color: #1d4ed8;
            font-weight: 700;
        }
        .sort-option-check { font-size: 22px; }
        body.sort-sheet-open { overflow: hidden; }

        @media (max-width: 900px) {
            .product-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        }

        @media (max-width: 650px) {
            .catalog-page { padding: 0 0 24px; }
            .catalog-page > .container { width: 100%; }
            .catalog-page > .container > .breadcrumb,
            .catalog-heading { display: none; }
            .catalog-toolbar {
                display: grid;
                grid-template-columns: minmax(0, 1fr);
                gap: 0;
                margin: 0 0 16px;
                padding: 12px 16px 14px;
                border: 0;
                border-bottom: 1px solid #e2e8f0;
                border-radius: 0;
                background: #fff;
            }
            .toolbar-left { display: contents; }
            .toolbar-controls {
                display: flex;
                align-items: center;
                gap: 9px;
                min-width: 0;
                grid-column: 1;
            }
            .btn-filter,
            .sort-open-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 7px;
                min-height: 44px;
                padding: 0 14px;
                border: 1px solid #dce4ef;
                border-radius: 12px;
                background: #fff;
                color: #475569;
                font: inherit;
                font-size: 14px;
                font-weight: 600;
                white-space: nowrap;
            }
            .btn-filter { color: #475569; }
            .btn-filter:hover { background: #f8fafc; border-color: #cbd5e1; }
            .sort-open-btn { cursor: pointer; }
            .sort-open-btn[aria-expanded="true"] {
                border-color: var(--blue-600);
                color: var(--blue-600);
            }
            .view-toggle {
                display: flex;
                align-items: center;
                gap: 3px;
                margin-left: auto;
                padding: 3px;
                border: 1px solid #dce4ef;
                border-radius: 12px;
                background: #fff;
            }
            .view-toggle a {
                display: grid;
                place-items: center;
                width: 40px;
                height: 38px;
                border-radius: 9px;
                color: #64748b;
            }
            .view-toggle a.is-active {
                background: var(--blue-600);
                color: #fff;
            }
            .view-toggle svg {
                width: 20px;
                height: 20px;
                fill: none;
                stroke: currentColor;
                stroke-width: 1.8;
                stroke-linecap: round;
                stroke-linejoin: round;
            }
            .result-count {
                grid-column: 1 / -1;
                margin-top: 14px;
                color: #64748b;
                font-size: 15px;
                text-align: center;
            }
            .result-count strong { color: #0f172a; }
            .toolbar-right { display: none; }
            .filter-dropdown { width: calc(100vw - 32px); left: 0; }
            .product-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
                padding: 0 12px;
            }
            .product-grid--list { grid-template-columns: minmax(0, 1fr); gap: 12px; }
            .product-grid--list .pc-card {
                display: grid;
                grid-template-columns: minmax(92px, 30%) minmax(0, 1fr);
                align-items: stretch;
                min-height: 190px;
                border-radius: 18px;
                box-shadow: 0 3px 12px rgba(28, 67, 120, .08);
            }
            .product-grid--list .pc-card-media {
                align-self: start;
                height: 154px;
                margin: 14px 0 14px 12px;
                padding: 5px;
                border: 0;
                border-radius: 10px;
            }
            .product-grid--list .pc-card-info {
                min-width: 0;
                padding: 14px 12px 12px;
            }
            .product-grid--list .pc-cat { display: none; }
            .product-grid--list .pc-name {
                display: -webkit-box;
                min-height: 0;
                margin: 0 0 9px;
                overflow: hidden;
                font-size: 14px;
                line-height: 1.4;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
            }
            .product-grid--list .pc-price-row { margin-bottom: 8px; }
            .product-grid--list .pc-price,
            .product-grid--list .pc-price-sale {
                font-size: clamp(15px, 4.2vw, 19px);
            }
            .product-grid--list .pc-meta-row {
                flex-direction: row;
                flex-wrap: wrap;
                align-items: center;
                justify-content: flex-start;
                gap: 5px;
                margin-bottom: 10px;
            }
            .product-grid--list .pc-stock,
            .product-grid--list .pc-warranty {
                display: inline-flex;
                padding: 4px 7px;
                border: 1px solid #dce4ef;
                border-radius: 999px;
                font-size: 10px;
                line-height: 1.2;
                white-space: nowrap;
            }
            .product-grid--list .pc-stock {
                border-color: #c8f1dc;
                background: #f0fdf4;
            }
            .product-grid--list .pc-stock--out {
                border-color: #fee2e2;
                background: #fff1f2;
            }
            .product-grid--list .pc-warranty {
                max-width: 100%;
                overflow: hidden;
                color: #2563eb;
                text-overflow: ellipsis;
            }
            .product-grid--list .pc-actions { gap: 8px; }
            .product-grid--list .pc-actions form { min-width: 0; }
            .product-grid--list .pc-btn-cart {
                min-width: 0;
                height: 42px;
                padding: 0 8px;
                border: 1px solid #bfdbfe;
                background: #eff6ff;
                color: #1d4ed8 !important;
                font-size: 12px;
                white-space: nowrap;
            }
            .product-grid--list .pc-btn-cart:disabled {
                border-color: #e2e8f0;
                background: #f8fafc;
                color: #94a3b8 !important;
            }
            .sort-sheet {
                display: block;
                visibility: hidden;
                pointer-events: none;
            }
            .sort-sheet.open { visibility: visible; pointer-events: auto; }
        }
    </style>
</head>

<body>

<?php
$currentPage = basename($_SERVER['SCRIPT_NAME']);
require_once __DIR__ . '/includes/navbar.php';
?>

<!-- NOI DUNG TRANG SAN PHAM -->
<main class="catalog-page">
    <div class="container">

        <div class="breadcrumb">
            <a href="index.php">Trang chủ</a>
            <span>/</span>
            <span>Tất cả sản phẩm</span>
            <?php if ($selectedCategoryName !== ""): ?>
                <span>/</span>
                <span><?= e($selectedCategoryName) ?></span>
            <?php endif; ?>
        </div>

        <div class="catalog-heading">
            <h1>
                <?= $selectedCategoryName !== "" ? e($selectedCategoryName) : "Tất cả linh kiện máy tính" ?>
            </h1>
            <p>Tìm kiếm và lựa chọn linh kiện phù hợp với nhu cầu của bạn.</p>
        </div>

        <?php
        // Đếm số filter đang active để hiện badge
        $activeFilters = 0;
        if ($keyword   !== "") $activeFilters++;
        if ($categoryId !== "") $activeFilters++;
        if ($minPrice  !== "") $activeFilters++;
        if ($maxPrice  !== "") $activeFilters++;

        // Lấy stock filter từ GET
        $stockFilter = $_GET['stock'] ?? '';
        if ($stockFilter !== '') $activeFilters++;
        ?>

        <!-- TOOLBAR: Bộ lọc + Sắp xếp -->
        <div class="catalog-toolbar">
            <div class="toolbar-left">

                <!-- Overlay đóng dropdown khi bấm ra ngoài -->
                <div class="filter-overlay" id="filterOverlay"></div>

                <div class="toolbar-controls">
                <div class="filter-wrapper">
                    <!-- Nút bộ lọc -->
                    <button class="btn-filter" id="filterToggle" type="button"
                            aria-haspopup="true" aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                             stroke="currentColor" stroke-width="2.2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        Bộ lọc
                        <span class="filter-badge <?= $activeFilters > 0 ? 'show' : '' ?>"
                              id="filterBadge">
                            <?= $activeFilters ?>
                        </span>
                    </button>

                    <!-- Dropdown panel -->
                    <div class="filter-dropdown" id="filterDropdown" role="dialog"
                         aria-label="Bộ lọc sản phẩm">

                        <div class="filter-dropdown-header">
                            <h3>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                     stroke="currentColor" stroke-width="2.2"
                                     stroke-linecap="round" stroke-linejoin="round"
                                     style="vertical-align:-2px;margin-right:5px;">
                                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                </svg>
                                Bộ lọc sản phẩm
                            </h3>
                            <button class="filter-close-btn" id="filterClose"
                                    type="button" aria-label="Đóng bộ lọc">✕</button>
                        </div>

                        <form action="products.php" method="GET" id="filterForm">
                            <input type="hidden" name="sort" value="<?= e($sort) ?>">
                            <input type="hidden" name="view" value="<?= e($view) ?>">

                            <!-- Tên sản phẩm -->
                            <div class="fd-group">
                                <label class="fd-label" for="fd-keyword">Tên sản phẩm</label>
                                <input class="fd-input" type="text" id="fd-keyword"
                                       name="keyword"
                                       placeholder="Nhập tên linh kiện..."
                                       value="<?= e($keyword) ?>">
                            </div>

                            <!-- Danh mục -->
                            <div class="fd-group">
                                <label class="fd-label" for="fd-category">Danh mục</label>
                                <select class="fd-select" id="fd-category" name="category">
                                    <option value="">Tất cả danh mục</option>
                                    <?php foreach ($categories as $cat): ?>
                                        <option value="<?= (int)$cat['category_id'] ?>"
                                            <?= (string)$categoryId === (string)$cat['category_id'] ? 'selected' : '' ?>>
                                            <?= e($cat['category_name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Khoảng giá -->
                            <div class="fd-group">
                                <span class="fd-label">Khoảng giá (VNĐ)</span>
                                <div class="fd-price-row">
                                    <input class="fd-input" type="number"
                                           name="min_price" min="0" step="100000"
                                           placeholder="Từ giá"
                                           aria-label="Giá thấp nhất"
                                           value="<?= e($minPrice) ?>">
                                    <input class="fd-input" type="number"
                                           name="max_price" min="0" step="100000"
                                           placeholder="Đến giá"
                                           aria-label="Giá cao nhất"
                                           value="<?= e($maxPrice) ?>">
                                </div>
                            </div>

                            <!-- Tình trạng hàng -->
                            <div class="fd-group">
                                <span class="fd-label">Tình trạng</span>
                                <div class="fd-stock-row">
                                    <label class="fd-stock-opt <?= $stockFilter === '' ? 'selected' : '' ?>">
                                        <input type="radio" name="stock" value="">
                                        Tất cả
                                    </label>
                                    <label class="fd-stock-opt <?= $stockFilter === 'in' ? 'selected' : '' ?>">
                                        <input type="radio" name="stock" value="in">
                                        ✓ Còn hàng
                                    </label>
                                    <label class="fd-stock-opt <?= $stockFilter === 'out' ? 'selected' : '' ?>">
                                        <input type="radio" name="stock" value="out">
                                        Hết hàng
                                    </label>
                                </div>
                            </div>

                            <div class="fd-divider"></div>

                            <div class="fd-actions">
                                <button type="submit" class="fd-submit">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none"
                                         stroke="currentColor" stroke-width="2.2"
                                         stroke-linecap="round" stroke-linejoin="round">
                                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                                    </svg>
                                    Áp dụng bộ lọc
                                </button>
                                <a href="products.php" class="fd-reset">Xóa bộ lọc</a>
                            </div>
                        </form>

                    </div><!-- /.filter-dropdown -->
                </div><!-- /.filter-wrapper -->

                <button class="sort-open-btn" id="sortOpen" type="button"
                        aria-haspopup="dialog" aria-expanded="false">
                    Sắp xếp
                </button>
                <div class="view-toggle" aria-label="Kiểu hiển thị">
                    <a href="<?= e(viewUrl('grid')) ?>"
                       class="<?= $view === 'grid' ? 'is-active' : '' ?>"
                       aria-label="Hiển thị dạng lưới" aria-pressed="<?= $view === 'grid' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <rect x="3" y="3" width="7" height="7" rx="1"/>
                            <rect x="14" y="3" width="7" height="7" rx="1"/>
                            <rect x="3" y="14" width="7" height="7" rx="1"/>
                            <rect x="14" y="14" width="7" height="7" rx="1"/>
                        </svg>
                    </a>
                    <a href="<?= e(viewUrl('list')) ?>"
                       class="<?= $view === 'list' ? 'is-active' : '' ?>"
                       aria-label="Hiển thị dạng danh sách" aria-pressed="<?= $view === 'list' ? 'true' : 'false' ?>">
                        <svg viewBox="0 0 24 24" aria-hidden="true">
                            <path d="M9 5h12M9 12h12M9 19h12"/>
                            <circle cx="4" cy="5" r="1"/>
                            <circle cx="4" cy="12" r="1"/>
                            <circle cx="4" cy="19" r="1"/>
                        </svg>
                    </a>
                </div>
                </div>

                <div class="result-count">
                    Tìm thấy <strong><?= $totalProducts ?></strong> sản phẩm
                </div>
            </div>

            <!-- Sắp xếp -->
            <div class="toolbar-right">
                <label for="sort-sel">Sắp xếp:</label>
                <form action="products.php" method="GET" id="sortForm" style="display:inline">
                    <input type="hidden" name="keyword"   value="<?= e($keyword) ?>">
                    <input type="hidden" name="category"  value="<?= e($categoryId) ?>">
                    <input type="hidden" name="min_price" value="<?= e($minPrice) ?>">
                    <input type="hidden" name="max_price" value="<?= e($maxPrice) ?>">
                    <input type="hidden" name="stock"     value="<?= e($stockFilter) ?>">
                    <input type="hidden" name="view"      value="<?= e($view) ?>">
                    <select name="sort" id="sort-sel" class="sort-select"
                            onchange="document.getElementById('sortForm').submit()">
                        <option value="recommended" <?= $sort === 'recommended' ? 'selected' : '' ?>>Phù hợp nhất</option>
                        <option value="newest"     <?= $sort === 'newest'     ? 'selected' : '' ?>>Mới nhất</option>
                        <option value="price_asc"  <?= $sort === 'price_asc'  ? 'selected' : '' ?>>Giá thấp đến cao</option>
                        <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>Giá cao đến thấp</option>
                        <option value="name_asc"   <?= $sort === 'name_asc'   ? 'selected' : '' ?>>Tên A – Z</option>
                    </select>
                </form>
            </div>
        </div><!-- /.catalog-toolbar -->

        <div class="sort-sheet-overlay" id="sortSheetOverlay"></div>
        <section class="sort-sheet" id="sortSheet" role="dialog" aria-modal="true" aria-labelledby="sortSheetTitle">
            <div class="sort-sheet-header">
                <h2 id="sortSheetTitle">Sắp xếp</h2>
                <button class="sort-sheet-close" id="sortSheetClose" type="button" aria-label="Đóng sắp xếp">×</button>
            </div>
            <?php
            $sortLabels = [
                'recommended' => 'Phù hợp nhất',
                'newest' => 'Mới đăng',
                'price_asc' => 'Giá thấp đến cao',
                'price_desc' => 'Giá cao đến thấp',
                'name_asc' => 'Tên A – Z',
            ];
            foreach ($sortLabels as $sortValue => $sortLabel):
            ?>
                <button class="sort-option" type="button" data-sort-value="<?= e($sortValue) ?>"
                        aria-pressed="<?= $sort === $sortValue ? 'true' : 'false' ?>">
                    <span><?= e($sortLabel) ?></span>
                    <span class="sort-option-check" aria-hidden="true"><?= $sort === $sortValue ? '✓' : '' ?></span>
                </button>
            <?php endforeach; ?>
        </section>

        <!-- DANH SACH SAN PHAM -->
        <div class="product-grid <?= $view === 'list' ? 'product-grid--list' : 'product-grid--grid' ?>">

            <?php if (count($products) > 0): ?>
                <?php foreach ($products as $product): ?>
                    <?php $card = $product; include __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>

            <?php else: ?>
                <div class="catalog-empty">
                    <h2>Không tìm thấy sản phẩm</h2>
                    <?php if ($keyword !== "" && $didYouMean !== null): ?>
                        <p>Không tìm thấy kết quả chính xác cho "<strong><?= e($keyword) ?></strong>". Bạn có muốn tìm <a href="products.php?keyword=<?= urlencode($didYouMean) ?>" style="color:#2563eb;font-weight:600;"><?= e($didYouMean) ?></a>?</p>
                    <?php endif; ?>
                    <p>Bạn hãy thử đổi từ khóa, danh mục hoặc khoảng giá.</p>
                    <a href="products.php">Xem tất cả sản phẩm</a>
                </div>
            <?php endif; ?>

        </div><!-- /.product-grid -->

        <!-- PHAN TRANG -->
        <?php if ($totalPages > 1): ?>
            <nav class="pagination" aria-label="Phân trang">
                <?php if ($page > 1): ?>
                    <a href="<?= e(pageUrl($page - 1)) ?>">‹ Trước</a>
                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage   = min($totalPages, $page + 2);
                ?>

                <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
                    <?php if ($i === $page): ?>
                        <span class="current" aria-current="page"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= e(pageUrl($i)) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= e(pageUrl($page + 1)) ?>">Sau ›</a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>

    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>

<?php require __DIR__ . '/includes/scroll-top.php'; ?>

<script>
/* Toggle yêu thích */
function pcToggleWish(btn) {
    btn.classList.toggle('wished');
    var svg = btn.querySelector('svg');
    if (btn.classList.contains('wished')) {
        svg.setAttribute('fill', '#ef4444');
        svg.setAttribute('stroke', '#ef4444');
    } else {
        svg.setAttribute('fill', 'none');
        svg.setAttribute('stroke', 'currentColor');
    }
}

(function () {
    const toggle   = document.getElementById('filterToggle');
    const dropdown = document.getElementById('filterDropdown');
    const closeBtn = document.getElementById('filterClose');
    const overlay  = document.getElementById('filterOverlay');
    const sortOpen = document.getElementById('sortOpen');
    const sortSheet = document.getElementById('sortSheet');
    const sortSheetOverlay = document.getElementById('sortSheetOverlay');
    const sortSheetClose = document.getElementById('sortSheetClose');
    const sortSelect = document.getElementById('sort-sel');
    const sortForm = document.getElementById('sortForm');

    function openFilter() {
        dropdown.classList.add('open');
        overlay.classList.add('open');
        toggle.setAttribute('aria-expanded', 'true');
    }

    function closeFilter() {
        dropdown.classList.remove('open');
        overlay.classList.remove('open');
        toggle.setAttribute('aria-expanded', 'false');
    }

    toggle.addEventListener('click', function (e) {
        e.stopPropagation();
        dropdown.classList.contains('open') ? closeFilter() : openFilter();
    });

    closeBtn.addEventListener('click', closeFilter);
    overlay.addEventListener('click', closeFilter);

    function closeSortSheet() {
        sortSheet.classList.remove('open');
        sortSheetOverlay.classList.remove('open');
        sortOpen.setAttribute('aria-expanded', 'false');
        sortSheetOverlay.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('sort-sheet-open');
    }

    function openSortSheet() {
        closeFilter();
        sortSheet.classList.add('open');
        sortSheetOverlay.classList.add('open');
        sortOpen.setAttribute('aria-expanded', 'true');
        sortSheetOverlay.setAttribute('aria-hidden', 'false');
        document.body.classList.add('sort-sheet-open');
        sortSheetClose.focus();
    }

    sortOpen.addEventListener('click', openSortSheet);
    sortSheetClose.addEventListener('click', closeSortSheet);
    sortSheetOverlay.addEventListener('click', closeSortSheet);

    document.querySelectorAll('.sort-option').forEach(function (option) {
        option.addEventListener('click', function () {
            sortSelect.value = option.dataset.sortValue;
            sortForm.submit();
        });
    });

    // Đóng khi nhấn Esc
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            closeFilter();
            closeSortSheet();
        }
    });

    // Radio tình trạng: cập nhật class selected
    document.querySelectorAll('.fd-stock-opt input[type="radio"]').forEach(function (radio) {
        radio.addEventListener('change', function () {
            document.querySelectorAll('.fd-stock-opt').forEach(function (opt) {
                opt.classList.remove('selected');
            });
            radio.closest('.fd-stock-opt').classList.add('selected');
        });
    });
})();
</script>
<script src="assets/js/compare-button.js?v=1"></script>

</body>
</html>
