<?php

$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/includes/activity_logger.php';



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

            $pId    = (int)$_POST['product_id'];

            $file   = $_FILES['image'];

            $ext    = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

            $allowed = ['jpg','jpeg','png','webp','gif'];

            $uploadDir = __DIR__ . '/../uploads/products/';

            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);



            if (!in_array($ext, $allowed)) {

                $msg = 'Chỉ chấp nhận JPG, PNG, WEBP, GIF.'; $msgType = 'danger';

            } elseif ($file['size'] > 3 * 1024 * 1024) {

                $msg = 'File tối đa 3MB.'; $msgType = 'danger';

            } else {

                $newName = 'prod_' . $pId . '_' . time() . '.' . $ext;

                if (move_uploaded_file($file['tmp_name'], $uploadDir . $newName)) {

                    // Nếu chưa có ảnh nào thì đặt làm primary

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

                    if (!empty($_FILES['product_image']['name']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
                        $ext = strtolower(pathinfo($_FILES['product_image']['name'], PATHINFO_EXTENSION));
                        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                            $uploadDir = __DIR__ . '/../uploads/products';
                            if (!is_dir($uploadDir)) @mkdir($uploadDir, 0755, true);
                            $fname = 'prod_' . $editId . '_' . time() . '.' . $ext;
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





