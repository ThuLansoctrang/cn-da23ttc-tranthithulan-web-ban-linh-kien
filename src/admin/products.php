<?php
require_once dirname(__DIR__) . '/config/database.php';

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';
require_once dirname(__DIR__) . '/includes/activity_logger.php';



if (!function_exists('e')) {  }

if (!function_exists('formatPrice')) { function formatPrice($p) { return number_format((float)$p, 0, ',', '.') . ' đ'; } }



require_roles($conn, ['admin', 'manager']);



if (empty($_SESSION['csrf_token'])) {

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

}



$msg = ''; $msgType = '';

$action = $_GET['action'] ?? 'list';

$editId = (int)($_GET['id'] ?? 0);



/* ── Lấy danh mục ── */

$categories = $conn->query("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name FROM danh_muc WHERE trang_thai='active' ORDER BY ten_danh_muc")->fetchAll();



/* ================================================

   XỬ LÝ FORM (thêm / sửa / xóa / ảnh)

\================================================ */

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {

        $msg = 'Phiên không hợp lệ.'; $msgType = 'danger';

    } else {



        /* ─ XÓA SẢN PHẨM ─ */

        if (isset($_POST['delete_id'])) {

            $delId = (int)$_POST['delete_id'];

            // Kiểm tra có order_detail không

            $oldProdStmt = $conn->prepare("SELECT ma_san_pham, ma_danh_muc, ten_san_pham, gia_ban, so_luong, trang_thai FROM san_pham WHERE ma_san_pham = ?");
            $oldProdStmt->execute([$delId]);
            $oldProd = $oldProdStmt->fetch(PDO::FETCH_ASSOC) ?: null;

            $used = $conn->prepare("SELECT 1 FROM chi_tiet_don_hang WHERE ma_san_pham = ? LIMIT 1");

            $used->execute([$delId]);

            if ($used->fetch()) {

                // Ẩn thay vì xóa

                $conn->prepare("UPDATE san_pham SET trang_thai='inactive' WHERE ma_san_pham=?")->execute([$delId]);
                if ($oldProd) {
                    log_activity($conn, 'status_update', 'san_pham', $delId, 'Ẩn sản phẩm (đã có trong đơn hàng): ' . ($oldProd['ten_san_pham'] ?? ('#' . $delId)), ['trang_thai' => $oldProd['trang_thai']], ['trang_thai' => 'inactive']);
                }

                $msg = 'Sản phẩm đã có trong đơn hàng, chuyển sang ẩn thay vì xóa.'; $msgType = 'info';

            } else {

                $conn->prepare("DELETE FROM san_pham WHERE ma_san_pham=?")->execute([$delId]);
                if ($oldProd) {
                    log_activity($conn, 'delete', 'san_pham', $delId, 'Xóa sản phẩm: ' . ($oldProd['ten_san_pham'] ?? ('#' . $delId)), $oldProd, null);
                }

                $msg = 'Đã xóa sản phẩm.'; $msgType = 'success';

            }

            $action = 'list';

        }



        /* ─ XÓA ẢNH ─ */

        elseif (isset($_POST['delete_image_id'])) {

            $imgId = (int)$_POST['delete_image_id'];

            $imgRow = $conn->prepare("SELECT duong_dan_anh AS image_url, ma_san_pham AS product_id FROM hinh_anh_san_pham WHERE ma_hinh_anh=?");

            $imgRow->execute([$imgId]);

            $imgData = $imgRow->fetch();

            if ($imgData) {

                $filePath = __DIR__ . '/../uploads/products/' . basename($imgData['image_url']);

                if (file_exists($filePath)) @unlink($filePath);

                $conn->prepare("DELETE FROM hinh_anh_san_pham WHERE ma_hinh_anh=?")->execute([$imgId]);

                $msg = 'Đã xóa ảnh.'; $msgType = 'success';

            }

            $action = 'images'; $editId = (int)($imgData['product_id'] ?? 0);

        }



        /* ─ ĐẶT ẢNH ĐẠI DIỆN ─ */

        elseif (isset($_POST['set_primary_image_id'])) {

            $imgId = (int)$_POST['set_primary_image_id'];

            $pId   = (int)$_POST['product_id'];

            $conn->prepare("UPDATE hinh_anh_san_pham SET anh_chinh=0 WHERE ma_san_pham=?")->execute([$pId]);

            $conn->prepare("UPDATE hinh_anh_san_pham SET anh_chinh=1 WHERE ma_hinh_anh=?")->execute([$imgId]);

            $msg = 'Đã đặt ảnh đại diện.'; $msgType = 'success';

            $action = 'images'; $editId = $pId;

        }



        /* ─ UPLOAD ẢNH ─ */
        elseif (isset($_POST['upload_image']) && !empty($_FILES['image']['name'])) {
            $pId     = (int)$_POST['product_id'];
            $file    = $_FILES['image'];
            $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg','jpeg','png','webp','gif'];
            $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
            $uploadDir = __DIR__ . '/../uploads/products/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

            $mime = '';
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])) {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = (string)$finfo->file($file['tmp_name']);
            }

            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $msg = 'Tải ảnh lên thất bại.'; $msgType = 'danger';
            } elseif (!in_array($ext, $allowed, true) || !in_array($mime, $allowedMimes, true)) {
                $msg = 'Chỉ chấp nhận file ảnh hợp lệ (JPG, PNG, WEBP, GIF).'; $msgType = 'danger';
            } elseif ($file['size'] > 3 * 1024 * 1024) {
                $msg = 'File tối đa 3MB.'; $msgType = 'danger';
            } else {
                $newName = 'prod_' . $pId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {
                    $count = $conn->prepare("SELECT COUNT(*) FROM hinh_anh_san_pham WHERE ma_san_pham=?");
                    $count->execute([$pId]);
                    $isPrimary = (int)$count->fetchColumn() === 0 ? 1 : 0;
                    $conn->prepare("INSERT INTO hinh_anh_san_pham (ma_san_pham,duong_dan_anh,anh_chinh) VALUES (?,?,?)")
                         ->execute([$pId, 'uploads/products/' . $newName, $isPrimary]);
                    $msg = 'Tải ảnh lên thành công.'; $msgType = 'success';
                } else {
                    $msg = 'Không thể tải ảnh lên.'; $msgType = 'danger';
                }
            }
            $action = 'images'; $editId = $pId;
        }



        /* ─ THÊM / SỬA SẢN PHẨM ─ */

        elseif (isset($_POST['save_product'])) {

            $name   = trim($_POST['product_name'] ?? '');

            $catId  = (int)($_POST['category_id'] ?? 0);

            $price  = (float)($_POST['price'] ?? 0);

            $qty    = (int)($_POST['quantity'] ?? 0);

            $desc   = trim($_POST['description'] ?? '');

            $status = in_array($_POST['status'] ?? '', ['active','inactive']) ? $_POST['status'] : 'active';

            $pid    = (int)($_POST['product_id'] ?? 0);



            if ($name === '' || $catId === 0) {

                $msg = 'Tên sản phẩm và danh mục không được để trống.'; $msgType = 'danger';

            } elseif ($price < 0 || $qty < 0) {

                $msg = 'Giá và tồn kho không được âm.'; $msgType = 'danger';

            } else {

                if ($pid > 0) {
                    $oldProdStmt = $conn->prepare("SELECT ma_danh_muc, ten_san_pham, mo_ta, gia_ban, so_luong, trang_thai FROM san_pham WHERE ma_san_pham=?");
                    $oldProdStmt->execute([$pid]);
                    $oldProd = $oldProdStmt->fetch(PDO::FETCH_ASSOC) ?: null;

                    $conn->prepare("UPDATE san_pham SET ma_danh_muc=?,ten_san_pham=?,mo_ta=?,gia_ban=?,so_luong=?,trang_thai=? WHERE ma_san_pham=?")

                         ->execute([$catId,$name,$desc,$price,$qty,$status,$pid]);

                    log_activity($conn, 'update', 'san_pham', $pid, 'Cập nhật sản phẩm: ' . $name, $oldProd, [
                        'ma_danh_muc' => $catId,
                        'ten_san_pham' => $name,
                        'mo_ta' => $desc,
                        'gia_ban' => $price,
                        'so_luong' => $qty,
                        'trang_thai' => $status,
                    ]);

                    $msg = 'Đã cập nhật sản phẩm.'; $msgType = 'success';

                    $editId = $pid;

                } else {

                    $conn->prepare("INSERT INTO san_pham (ma_danh_muc,ten_san_pham,mo_ta,gia_ban,so_luong,trang_thai) VALUES (?,?,?,?,?,?)")

                         ->execute([$catId,$name,$desc,$price,$qty,$status]);

                    $editId = (int)$conn->lastInsertId();

                    log_activity($conn, 'create', 'san_pham', $editId, 'Thêm sản phẩm mới: ' . $name, null, [
                        'ma_danh_muc' => $catId,
                        'ten_san_pham' => $name,
                        'mo_ta' => $desc,
                        'gia_ban' => $price,
                        'so_luong' => $qty,
                        'trang_thai' => $status,
                    ]);

                    if (!empty($_FILES['product_image']['name']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK && ($_FILES['product_image']['size'] ?? 0) <= 3 * 1024 * 1024) {
                        $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                        $finfo = new finfo(FILEINFO_MIME_TYPE);
                        $mime = is_uploaded_file($_FILES['product_image']['tmp_name']) ? (string)$finfo->file($_FILES['product_image']['tmp_name']) : '';
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true) && in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                            $uploadDir = __DIR__ . '/../uploads/products';
                            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
                            $fname = 'prod_' . $editId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                            if (move_uploaded_file($_FILES['product_image']['tmp_name'], $uploadDir . '/' . $fname)) {
                                $conn->prepare("INSERT INTO hinh_anh_san_pham (ma_san_pham, duong_dan_anh, anh_chinh) VALUES (?, ?, 1)")
                                     ->execute([$editId, 'uploads/products/' . $fname]);
                            }
                        }
                    }

                    $msg = 'Đã thêm sản phẩm thành công.'; $msgType = 'success';

                    $action = 'images';

                }

            }

            if ($action !== 'images') $action = 'edit';

        }



    } // end csrf ok

}



/* ── Lấy dữ liệu sản phẩm đang edit/xem ảnh ── */

$editProduct = null;

if ($editId > 0 && in_array($action, ['edit','images'])) {

    $s = $conn->prepare("SELECT ma_san_pham AS product_id, ma_danh_muc AS category_id, ten_san_pham AS product_name, mo_ta AS description, gia_ban AS price, (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = san_pham.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price, so_luong AS quantity, trang_thai AS status, ngay_tao AS created_at, ngay_cap_nhat AS updated_at FROM san_pham WHERE ma_san_pham=?");

    $s->execute([$editId]);

    $editProduct = $s->fetch();

}



/* ── Danh sách ảnh ── */

$productImages = [];

if ($action === 'images' && $editId > 0) {

    $s = $conn->prepare("SELECT ma_hinh_anh AS image_id, ma_san_pham AS product_id, duong_dan_anh AS image_url, anh_chinh AS is_primary, ngay_tao AS created_at FROM hinh_anh_san_pham WHERE ma_san_pham=? ORDER BY anh_chinh DESC, ma_hinh_anh ASC");

    $s->execute([$editId]);

    $productImages = $s->fetchAll();

}



/* ── Danh sách sản phẩm (phân trang + lọc) ── */

$products = []; $totalPages = 1; $page = 1;

if ($action === 'list') {

    $perPage = 15;

    $page    = max(1, (int)($_GET['page'] ?? 1));

    $search  = trim($_GET['q'] ?? '');

    $catFilter = (int)($_GET['cat'] ?? 0);

    $where = '1=1';

    $params = [];

    if ($search !== '') { $where .= ' AND p.ten_san_pham LIKE ?'; $params[] = "%$search%"; }

    if ($catFilter > 0) { $where .= ' AND p.ma_danh_muc = ?';   $params[] = $catFilter; }

    $countStmt = $conn->prepare("SELECT COUNT(*) FROM san_pham p WHERE $where");

    $countStmt->execute($params);

    $total      = (int)$countStmt->fetchColumn();

    $totalPages = max(1, (int)ceil($total / $perPage));

    $page       = min($page, $totalPages);

    $offset     = ($page - 1) * $perPage;



    $listStmt = $conn->prepare(

        "SELECT p.ma_san_pham AS product_id, p.ma_danh_muc AS category_id, p.ten_san_pham AS product_name, p.mo_ta AS description, p.gia_ban AS price, (SELECT ct.gia_khuyen_mai FROM chi_tiet_khuyen_mai ct INNER JOIN chuong_trinh_khuyen_mai ctkm ON ctkm.ma_chuong_trinh = ct.ma_chuong_trinh WHERE ct.ma_san_pham = p.ma_san_pham AND ctkm.trang_thai = 'active' AND ctkm.ngay_bat_dau <= NOW() AND ctkm.ngay_ket_thuc >= NOW() ORDER BY ct.gia_khuyen_mai ASC LIMIT 1) AS sale_price, p.so_luong AS quantity, p.trang_thai AS status, p.ngay_tao AS created_at, p.ngay_cap_nhat AS updated_at, c.ten_danh_muc AS category_name,

                (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham=p.ma_san_pham AND pi.anh_chinh=1 LIMIT 1) AS thumb

         FROM san_pham p

         LEFT JOIN danh_muc c ON c.ma_danh_muc = p.ma_danh_muc

         WHERE $where

         ORDER BY " . match($_GET['sort'] ?? 'qty_asc') {
             'qty_desc'   => 'p.so_luong DESC, p.ma_san_pham DESC',
             'price_asc'  => 'p.gia_ban ASC, p.ma_san_pham DESC',
             'price_desc' => 'p.gia_ban DESC, p.ma_san_pham DESC',
             'newest'     => 'p.ma_san_pham DESC',
             default      => 'p.so_luong ASC, p.ma_san_pham DESC',
         } . "

         LIMIT $perPage OFFSET $offset"

    );

    $listStmt->execute($params);

    $products = $listStmt->fetchAll();

}

?>
<!DOCTYPE html>

<html lang="vi">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Quản lý sản phẩm — Admin</title>

    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

    <link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
    <link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">

    <style>
    /* Modern product admin UI */
    .admin-container{width:min(1500px,calc(100% - 40px));margin:0 auto;padding:30px 0 50px;color:#172033}
    .admin-container .page-header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:22px}
    .admin-container .page-title{margin:0;color:#172033;font-size:28px;font-weight:800;letter-spacing:-.5px}
    .admin-container .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:38px;padding:9px 14px;border-radius:9px;font-size:13px;font-weight:700;text-decoration:none;cursor:pointer;transition:all .2s}
    .admin-container .btn-primary{color:#fff;background:#2563eb;border:1px solid #2563eb;box-shadow:0 3px 8px #2563eb26}
    .admin-container .btn-primary:hover{background:#1d4ed8;transform:translateY(-1px)}
    .admin-container .btn-outline{color:#2563eb;background:#fff;border:1px solid #d5dfed}
    .admin-container .btn-outline:hover{background:#eff6ff;border-color:#2563eb}
    .admin-container .btn-danger{color:#fff;background:#ef4444;border:1px solid #ef4444}
    .admin-container .btn-danger:hover{background:#dc2626}
    .admin-container .btn-sm{min-width:36px;min-height:36px;padding:7px 10px}
    .admin-container .filter-bar{display:flex;align-items:center;flex-wrap:wrap;gap:12px;padding:15px;margin-bottom:18px;background:#fff;border:1px solid #e2e8f0;border-radius:13px;box-shadow:0 3px 12px #0f172a09}
    .admin-container .filter-bar input[type=text],.admin-container .filter-bar select{height:42px;min-width:180px;padding:0 13px;color:#334155;background:#fff;border:1px solid #dbe3ef;border-radius:9px;outline:none;font-family:inherit;font-size:13px;transition:border-color .2s,box-shadow .2s}
    .admin-container .filter-bar input[type=text]{width:260px}
    .admin-container .filter-bar input:focus,.admin-container .filter-bar select:focus{border-color:#3b82f6;box-shadow:0 0 0 3px #3b82f61f}
    .admin-container .filter-bar label{display:inline-flex;align-items:center;gap:7px;color:#475569;font-size:13px;font-weight:600;cursor:pointer}
    .admin-container .filter-bar input[type=checkbox]{width:17px;height:17px;accent-color:#2563eb;cursor:pointer}
    .admin-container .admin-card{overflow:hidden;background:#fff;border:1px solid #e2e8f0;border-radius:14px;box-shadow:0 4px 16px #0f172a0b}
    .admin-container .admin-table{width:100%;border-collapse:separate;border-spacing:0}
    .admin-container .admin-table thead th{padding:16px 15px;color:#64748b;background:#f8fafc;border-bottom:1px solid #e2e8f0;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.45px;text-align:left;white-space:nowrap}
    .admin-container .admin-table tbody td{padding:9px 15px;color:#334155;border-bottom:1px solid #edf1f6;font-size:13px;vertical-align:middle}
    .admin-container .admin-table tbody tr{transition:background .18s}
    .admin-container .admin-table tbody tr:hover{background:#f8fbff}
    .admin-container .admin-table tbody tr:last-child td{border-bottom:0}
    .admin-container .admin-table td.text-muted{color:#94a3b8;font-weight:600}
    .admin-container .admin-table td.fw-600{min-width:220px;color:#172033;font-size:13px;font-weight:700;line-height:1.5}
    .admin-container .admin-table td.text-blue{color:#2563eb;font-size:14px;font-weight:800;white-space:nowrap}
    .admin-container .admin-table tbody td img{display:block;width:68px!important;height:68px!important;padding:5px;object-fit:contain;background:#fff;border:1px solid #e2e8f0;border-radius:11px!important;transition:transform .2s,box-shadow .2s}
    .admin-container .admin-table tbody tr:hover td img{transform:scale(1.04);box-shadow:0 4px 12px #0f172a14}
    .admin-container .product-image-fallback{width:68px;height:68px;display:grid;place-items:center;color:#94a3b8;background:#f1f5f9;border:1px dashed #cbd5e1;border-radius:11px;font-size:20px}
    .admin-container .admin-table .badge{display:inline-flex;align-items:center;justify-content:center;min-width:38px;padding:5px 11px;border-radius:20px;font-size:11px;font-weight:800;white-space:nowrap}
    .admin-container .admin-table .status-completed{color:#047857;background:#d1fae5}
    .admin-container .admin-table .status-pending{color:#b45309;background:#fef3c7}
    .admin-container .admin-table .status-cancelled{color:#dc2626;background:#fee2e2}
    .admin-container .admin-table td>div{display:flex;align-items:center;gap:7px!important;flex-wrap:nowrap!important}
    .admin-container .admin-table td .btn{width:36px;min-width:36px;height:36px;min-height:36px;padding:0;border-radius:9px}
    .admin-container .admin-table td .btn i{font-size:13px}
    .admin-container .pagination{display:flex;justify-content:center;align-items:center;gap:8px;margin-top:22px}
    .admin-container .pagination a{display:grid;place-items:center;min-width:38px;height:38px;padding:0 10px;color:#475569;background:#fff;border:1px solid #dbe3ef;border-radius:9px;text-decoration:none;font-size:13px;font-weight:700;transition:all .2s}
    .admin-container .pagination a:hover,.admin-container .pagination a.active{color:#fff;background:#2563eb;border-color:#2563eb}
    .admin-container .alert{padding:13px 16px;margin-bottom:18px;border-radius:10px;font-size:13px;font-weight:600}
    @media(max-width:900px){.admin-container{width:calc(100% - 28px);padding-top:22px}.admin-container .filter-bar{align-items:stretch}.admin-container .filter-bar input[type=text],.admin-container .filter-bar select{width:100%;min-width:0}.admin-container .admin-card{overflow-x:auto}.admin-container .admin-table{min-width:850px}}
    @media(max-width:600px){.admin-container .page-header{align-items:flex-start;flex-direction:column}.admin-container .page-title{font-size:23px}}
    </style>

</head>

<body class="admin-body">

<?php $pageHeading = ($_SESSION['role'] ?? '') === 'manager' ? 'Quản lý sản phẩm' : 'Sản phẩm'; include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>



<div class="admin-container">



<?php if ($msg): ?>

    <div class="alert alert-<?= $msgType ?>"><?= e($msg) ?></div>

<?php endif; ?>



<?php if ($action === 'list'): ?>

<!-- ════════════════════════════════════════

     DANH SÁCH SẢN PHẨM

════════════════════════════════════════ -->

<div class="page-header">

    <h1 class="page-title">Sản phẩm</h1>

    <a href="?action=edit" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Thêm sản phẩm</a>

</div>



<form method="GET" class="filter-bar">

    <input type="hidden" name="action" value="list">

    <input type="text" name="q" placeholder="Tìm sản phẩm..." value="<?= e($_GET['q'] ?? '') ?>">

    <select name="cat">

        <option value="">Tất cả danh mục</option>

        <?php foreach ($categories as $cat): ?>

        <option value="<?= $cat['category_id'] ?>" <?= ((int)($_GET['cat'] ?? 0) === (int)$cat['category_id']) ? 'selected' : '' ?>>

            <?= e($cat['category_name']) ?>

        </option>

        <?php endforeach; ?>

    </select>

    <?php $sortVal = $_GET['sort'] ?? 'qty_asc'; ?>
    <select name="sort" class="form-control" style="width:auto;min-width:170px;">
        <option value="qty_asc" <?= $sortVal === 'qty_asc' ? 'selected' : '' ?>>Số lượng: Ít → Nhiều</option>
        <option value="qty_desc" <?= $sortVal === 'qty_desc' ? 'selected' : '' ?>>Số lượng: Nhiều → Ít</option>
        <option value="price_asc" <?= $sortVal === 'price_asc' ? 'selected' : '' ?>>Giá: Thấp → Cao</option>
        <option value="price_desc" <?= $sortVal === 'price_desc' ? 'selected' : '' ?>>Giá: Cao → Thấp</option>
        <option value="newest" <?= $sortVal === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
    </select>

    <button type="submit" class="btn btn-primary btn-sm">Lọc</button>

    <a href="?action=list" class="btn btn-outline btn-sm">Xóa lọc</a>

</form>



<div class="admin-card">

<table class="admin-table">

    <thead>

        <tr>

            <th width="50">ID</th>

            <th width="60">Ảnh</th>

            <th>Tên sản phẩm</th>

            <th>Danh mục</th>

            <th>Giá</th>

            <th>Số lượng</th>

            <th>Trạng thái</th>

            <th width="140">Thao tác</th>

        </tr>

    </thead>

    <tbody>

    <?php foreach ($products as $p): ?>

    <tr>

        <td class="text-muted"><?= $p['product_id'] ?></td>

        <td>

            <?php if (!empty($p['thumb'])): ?>
                <?php
                    $thumbPath = str_replace('\\', '/', trim($p['thumb']));
                    if (strpos($thumbPath, 'uploads/') === 0) {
                        $thumbUrl = app_url($thumbPath);
                    } else {
                        $thumbUrl = app_url('uploads/products/' . basename($thumbPath));
                    }
                ?>
                <img src="<?= e($thumbUrl) ?>" alt="<?= e($p['product_name']) ?>"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='grid';">
                <div class="product-image-fallback" style="display:none;"><i class="fa-regular fa-image"></i></div>
            <?php else: ?>
                <div class="product-image-fallback"><i class="fa-regular fa-image"></i></div>
            <?php endif; ?>

        </td>

        <td class="fw-600"><?= e($p['product_name']) ?></td>

        <td class="text-muted"><?= e($p['category_name'] ?? '—') ?></td>

        <td class="text-blue fw-700"><?= formatPrice($p['price']) ?></td>

        <td>

            <span class="badge <?= $p['quantity'] <= 0 ? 'status-cancelled' : ($p['quantity'] <= 5 ? 'status-pending' : 'status-completed') ?>">

                <?= (int)$p['quantity'] ?>

            </span>

        </td>

        <td>

            <span class="badge <?= $p['status'] === 'active' ? 'status-completed' : 'status-cancelled' ?>">

                <?= $p['status'] === 'active' ? 'Đang bán' : 'Ẩn' ?>

            </span>

        </td>

        <td>

            <div style="display:flex;gap:6px;flex-wrap:wrap;">

                <a href="?action=edit&id=<?= $p['product_id'] ?>" class="btn btn-outline btn-sm" title="Sửa">

                    <i class="fa-solid fa-pen"></i>

                </a>

                <a href="?action=images&id=<?= $p['product_id'] ?>" class="btn btn-outline btn-sm" title="Ảnh">

                    <i class="fa-regular fa-image"></i>

                </a>

                <form method="POST" style="display:inline;" data-confirm="Xóa sản phẩm này?">

                    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                    <input type="hidden" name="delete_id" value="<?= $p['product_id'] ?>">

                    <button type="submit" class="btn btn-danger btn-sm" title="Xóa">

                        <i class="fa-solid fa-trash"></i>

                    </button>

                </form>

            </div>

        </td>

    </tr>

    <?php endforeach; ?>

    <?php if (!$products): ?>

    <tr><td colspan="8" class="text-center text-muted" style="padding:30px;">Không có sản phẩm nào.</td></tr>

    <?php endif; ?>

    </tbody>

</table>

</div>



<!-- Phân trang -->

<?php if ($totalPages > 1): ?>

<div class="pagination">

    <?php

    $qs = http_build_query(array_filter(['q'=>$_GET['q']??'','cat'=>$_GET['cat']??'','action'=>'list']));

    for ($i = 1; $i <= $totalPages; $i++): ?>

    <a href="?<?= $qs ?>&page=<?= $i ?>" class="<?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>

    <?php endfor; ?>

</div>

<?php endif; ?>





<?php elseif ($action === 'edit'): ?>

<!-- ════════════════════════════════════════

     THÊM / SỬA SẢN PHẨM

════════════════════════════════════════ -->

<div class="page-header" style="justify-content:center;text-align:center;position:relative;">

    <h1 class="page-title"><?= $editProduct ? 'Sửa sản phẩm' : 'Thêm sản phẩm' ?></h1>

    <a href="?action=list" class="btn-back" style="position:absolute;right:0;"><i class="fa-solid fa-arrow-left"></i> Quay lại</a>

</div>



<div class="admin-card" style="max-width:700px;margin-left:auto;margin-right:auto;">

<form method="POST" enctype="multipart/form-data" class="admin-form">

    <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

    <input type="hidden" name="save_product" value="1">

    <input type="hidden" name="product_id" value="<?= (int)($editProduct['product_id'] ?? 0) ?>">



    <div class="form-row">

        <div class="form-group">

            <label class="form-label">Tên sản phẩm *</label>

            <input type="text" name="product_name" class="form-control"

                   value="<?= e($editProduct['product_name'] ?? '') ?>" required maxlength="200">

        </div>

        <div class="form-group">

            <label class="form-label">Danh mục *</label>

            <select name="category_id" class="form-control" required>

                <option value="">-- Chọn danh mục --</option>

                <?php foreach ($categories as $cat): ?>

                <option value="<?= $cat['category_id'] ?>"

                    <?= (int)($editProduct['category_id'] ?? 0) === (int)$cat['category_id'] ? 'selected' : '' ?>>

                    <?= e($cat['category_name']) ?>

                </option>

                <?php endforeach; ?>

            </select>

        </div>

    </div>



    <div class="form-row">

        <div class="form-group">

            <label class="form-label">Giá (đ) *</label>

            <input type="number" name="price" class="form-control" min="0" step="1000"

                   value="<?= htmlspecialchars($editProduct['price'] ?? '0') ?>" required>

        </div>

        <div class="form-group">

            <label class="form-label">Số lượng *</label>

            <input type="number" name="quantity" class="form-control" min="0"

                   value="<?= (int)($editProduct['quantity'] ?? 0) ?>" required>

        </div>

    </div>



    <div class="form-group">
        <label class="form-label">Hình ảnh sản phẩm (JPG, PNG, WEBP)</label>
        <input type="file" name="product_image" class="form-control" accept="image/jpeg,image/png,image/webp">
    </div>

    <div class="form-group">

        <label class="form-label">Mô tả sản phẩm</label>

        <textarea name="description" class="form-control" rows="5"><?= e($editProduct['description'] ?? '') ?></textarea>

    </div>



    <div class="form-group">

        <label class="form-label">Trạng thái</label>

        <select name="status" class="form-control">

            <option value="active"   <?= ($editProduct['status'] ?? 'active') === 'active'   ? 'selected' : '' ?>>Đang bán</option>

            <option value="inactive" <?= ($editProduct['status'] ?? '')        === 'inactive' ? 'selected' : '' ?>>Ẩn</option>

        </select>

    </div>



    <div style="display:flex;gap:12px;margin-top:8px;">

        <button type="submit" class="btn btn-primary">

            <i class="fa-solid fa-floppy-disk"></i>

            <?= $editProduct ? 'Cập nhật' : 'Thêm sản phẩm' ?>

        </button>

        <?php if ($editProduct): ?>

        <a href="?action=images&id=<?= $editProduct['product_id'] ?>" class="btn btn-outline">

            <i class="fa-regular fa-image"></i> Quản lý ảnh

        </a>

        <?php endif; ?>

        <a href="?action=list" class="btn btn-outline">Hủy</a>

    </div>

</form>

</div>





<?php elseif ($action === 'images' && $editProduct): ?>

<!-- ════════════════════════════════════════

     QUẢN LÝ ẢNH SẢN PHẨM

════════════════════════════════════════ -->

<div class="page-header">

    <h1 class="page-title">Ảnh — <?= e($editProduct['product_name']) ?></h1>

    <a href="?action=edit&id=<?= $editId ?>" class="btn btn-outline"><i class="fa-solid fa-pen"></i> Sửa thông tin</a>

</div>



<!-- Upload ảnh mới -->

<div class="admin-card" style="max-width:500px;margin-bottom:24px;">

    <div class="admin-card-header">Tải ảnh lên</div>

    <form method="POST" enctype="multipart/form-data" class="admin-form">

        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

        <input type="hidden" name="upload_image" value="1">

        <input type="hidden" name="product_id" value="<?= $editId ?>">

        <div class="form-group">

            <label class="form-label">Chọn ảnh (JPG, PNG, WEBP — tối đa 3MB)</label>

            <input type="file" name="image" class="form-control" accept="image/*" required>

        </div>

        <button type="submit" class="btn btn-primary"><i class="fa-solid fa-upload"></i> Tải lên</button>

    </form>

</div>



<!-- Danh sách ảnh -->

<div class="image-grid">

    <?php foreach ($productImages as $img): ?>

    <div class="image-item <?= $img['is_primary'] ? 'primary' : '' ?>">

        <img src="<?= e(app_url($img['image_url'])) ?>" alt="">

        <?php if ($img['is_primary']): ?>

            <span class="image-badge">Ảnh đại diện</span>

        <?php endif; ?>

        <div class="image-actions">

            <?php if (!$img['is_primary']): ?>

            <form method="POST" style="display:inline;">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="set_primary_image_id" value="<?= $img['image_id'] ?>">

                <input type="hidden" name="product_id" value="<?= $editId ?>">

                <button type="submit" class="btn btn-outline btn-sm" title="Đặt làm ảnh đại diện">

                    <i class="fa-regular fa-star"></i>

                </button>

            </form>

            <?php endif; ?>

            <form method="POST" style="display:inline;" data-confirm="Xóa ảnh này?">

                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">

                <input type="hidden" name="delete_image_id" value="<?= $img['image_id'] ?>">

                <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>

            </form>

        </div>

    </div>

    <?php endforeach; ?>

    <?php if (!$productImages): ?>

    <p class="text-muted">Sản phẩm chưa có ảnh nào. Hãy tải ảnh lên.</p>

    <?php endif; ?>

</div>



<?php endif; ?>



</div><!-- /.admin-container -->

</body>

</html>
