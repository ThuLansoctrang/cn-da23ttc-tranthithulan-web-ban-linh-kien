<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/includes/activity_logger.php';
if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);
if(empty($_SESSION['csrf_token'])){$_SESSION['csrf_token']=bin2hex(random_bytes(32));}

$msg='';$msgType='';
$editCat=null;

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']??'')){$msg='Phiên không hợp lệ.';$msgType='danger';}
    elseif(isset($_POST['delete_id'])){
        $id=(int)$_POST['delete_id'];
        $used=$conn->prepare("SELECT 1 FROM san_pham WHERE ma_danh_muc=? LIMIT 1");$used->execute([$id]);
        if($used->fetch()){$msg='Danh mục đang có sản phẩm, không thể xóa.';$msgType='danger';}
        else{
            $oldCatStmt=$conn->prepare("SELECT ma_danh_muc, ten_danh_muc, mo_ta, trang_thai FROM danh_muc WHERE ma_danh_muc=?");
            $oldCatStmt->execute([$id]);
            $oldCat=$oldCatStmt->fetch(PDO::FETCH_ASSOC) ?: null;
            $conn->prepare("DELETE FROM danh_muc WHERE ma_danh_muc=?")->execute([$id]);
            if($oldCat){
                log_activity($conn,'delete','danh_muc',$id,'Xóa danh mục: '.($oldCat['ten_danh_muc']??('#'.$id)),$oldCat,null);
            }
            $msg='Đã xóa danh mục.';$msgType='success';
        }
    }elseif(isset($_POST['save_cat'])){
        $name=trim($_POST['category_name']??'');
        $desc=trim($_POST['description']??'');
        $status=in_array($_POST['status']??'',['active','inactive'])?$_POST['status']:'active';
        $cid=(int)($_POST['category_id']??0);
        if($name===''){$msg='Tên danh mục không được trống.';$msgType='danger';}
        else{
            if($cid>0){
                $oldCatStmt=$conn->prepare("SELECT ten_danh_muc, mo_ta, trang_thai FROM danh_muc WHERE ma_danh_muc=?");
                $oldCatStmt->execute([$cid]);
                $oldCat=$oldCatStmt->fetch(PDO::FETCH_ASSOC) ?: null;
                $conn->prepare("UPDATE danh_muc SET ten_danh_muc=?,mo_ta=?,trang_thai=? WHERE ma_danh_muc=?")->execute([$name,$desc,$status,$cid]);
                $newCat=['ten_danh_muc'=>$name,'mo_ta'=>$desc,'trang_thai'=>$status];
                log_activity($conn,'update','danh_muc',$cid,'Cập nhật danh mục: '.$name,$oldCat,$newCat);
                $msg='Đã cập nhật danh mục.';$msgType='success';
            }
            else{
                $conn->prepare("INSERT INTO danh_muc(ten_danh_muc,mo_ta,trang_thai)VALUES(?,?,?)")->execute([$name,$desc,$status]);
                $newCatId=(int)$conn->lastInsertId();
                log_activity($conn,'create','danh_muc',$newCatId,'Thêm danh mục mới: '.$name,null,['ten_danh_muc'=>$name,'mo_ta'=>$desc,'trang_thai'=>$status]);
                $msg='Đã thêm danh mục.';$msgType='success';
            }
        }
    }
}
$editId=(int)($_GET['edit']??0);
if($editId>0){$s=$conn->prepare("SELECT ma_danh_muc AS category_id, ten_danh_muc AS category_name, mo_ta AS description, trang_thai AS status, ngay_tao AS created_at FROM danh_muc WHERE ma_danh_muc=?");$s->execute([$editId]);$editCat=$s->fetch();}
$searchQ = trim($_GET['q'] ?? '');
$perPage = 10;
$page = max(1, (int)($_GET['page'] ?? 1));
$whereSql = $searchQ !== '' ? "WHERE c.ten_danh_muc LIKE :q" : "";

$cntStmt = $conn->prepare("SELECT COUNT(*) FROM danh_muc c $whereSql");
if ($searchQ !== '') $cntStmt->bindValue(':q', '%' . $searchQ . '%', PDO::PARAM_STR);
$cntStmt->execute();
$totalCats = (int)$cntStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalCats / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$catStmt = $conn->prepare("
    SELECT c.ma_danh_muc AS category_id, c.ten_danh_muc AS category_name, c.mo_ta AS description, c.trang_thai AS status, c.ngay_tao AS created_at,
           (SELECT COUNT(*) FROM san_pham p WHERE p.ma_danh_muc = c.ma_danh_muc) AS product_count
    FROM danh_muc c
    $whereSql
    ORDER BY c.ma_danh_muc ASC
    LIMIT $perPage OFFSET $offset
");
if ($searchQ !== '') $catStmt->bindValue(':q', '%' . $searchQ . '%', PDO::PARAM_STR);
$catStmt->execute();
$cats = $catStmt->fetchAll(PDO::FETCH_ASSOC);
?>




