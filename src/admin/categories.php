<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';
require_once dirname(__DIR__) . '/includes/activity_logger.php';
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
<!DOCTYPE html><html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Quản lý danh mục — Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
<link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
</head><body class="admin-body">
<?php $pageHeading = 'Danh mục sản phẩm'; include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>

<?php if($msg): ?>
<div id="toast-msg" class="toast-msg toast-<?= e($msgType) ?>">
    <i class="fa-solid <?= $msgType==='success' ? 'fa-circle-check' : 'fa-circle-exclamation' ?>"></i>
    <?= e($msg) ?>
</div>
<script>
(function(){
    var t = document.getElementById('toast-msg');
    if(!t) return;
    setTimeout(function(){ t.classList.add('toast-hide'); }, 2800);
    setTimeout(function(){ t.remove(); }, 3300);
})();
</script>
<?php endif; ?>

<style>
.toast-msg {
    position: fixed;
    top: 72px;
    right: 24px;
    z-index: 9999;
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px 18px;
    border-radius: 10px;
    font-size: 14px;
    font-weight: 600;
    box-shadow: 0 8px 28px rgba(15,23,42,.14);
    opacity: 1;
    transform: translateX(0);
    transition: opacity .4s ease, transform .4s ease;
    max-width: 340px;
    pointer-events: none;
}
.toast-msg.toast-success { background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0; }
.toast-msg.toast-danger  { background: #fef2f2; color: #b91c1c; border: 1px solid #fecaca; }
.toast-msg.toast-info    { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
.toast-msg.toast-hide    { opacity: 0; transform: translateX(20px); }
</style>

<div class="admin-container">
<div id="cat-layout">

<div>
<div class="page-header" style="display:flex;justify-content:space-between;align-items:center;gap:12px;">
    <h1 class="page-title">Danh mục sản phẩm</h1>
    <button type="button" class="btn btn-primary" onclick="document.getElementById('cat-form-col').style.display='flex';">
        <i class="fa-solid fa-plus"></i> Thêm danh mục
    </button>
</div>
<div class="admin-card">
<form method="GET" class="filter-bar" style="padding:14px 16px;border-bottom:1px solid #e2e8f0;display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
    <input type="text" name="q" class="form-control" style="max-width:280px;" placeholder="Tìm tên danh mục..." value="<?= e($searchQ) ?>">
    <button type="submit" class="btn btn-primary btn-sm">Tìm kiếm</button>
    <?php if ($searchQ !== ''): ?>
        <a href="categories.php" class="btn btn-outline btn-sm">Xóa lọc</a>
    <?php endif; ?>
    <span style="margin-left:auto;font-size:13px;color:#64748b;">Tổng: <strong><?= $totalCats ?></strong> danh mục</span>
</form>
<table class="admin-table category-table">
<colgroup>
    <col style="width:10%;">
    <col style="width:27%;">
    <col style="width:15%;">
    <col style="width:24%;">
    <col style="width:24%;">
</colgroup>
<thead><tr><th>ID</th><th>Tên danh mục</th><th>Số SP</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
<tbody>
<?php foreach($cats as $c):?>
<tr>
    <td class="text-muted"><?=$c['category_id']?></td>
    <td class="fw-600 category-name-cell" title="<?=e($c['category_name'])?>"><?=e($c['category_name'])?></td>
    <td><?=(int)$c['product_count']?></td>
    <td><span class="badge <?=$c['status']==='active'?'status-completed':'status-cancelled'?>"><?=$c['status']==='active'?'Hoạt động':'Ẩn'?></span></td>
    <td>
        <a href="?edit=<?=$c['category_id']?>" class="btn btn-outline btn-sm"><i class="fa-solid fa-pen"></i></a>
        <form method="POST" style="display:inline;" data-confirm="Xóa danh mục này?">
            <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
            <input type="hidden" name="delete_id" value="<?=$c['category_id']?>">
            <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i></button>
        </form>
    </td>
</tr>
<?php endforeach;?>
<?php if(!$cats):?><tr><td colspan="5" class="text-center text-muted" style="padding:24px;">Chưa có danh mục.</td></tr><?php endif;?>
</tbody>
</table>
<?php if ($totalPages > 1): ?>
<div style="display:flex;justify-content:space-between;align-items:center;padding:12px 16px;border-top:1px solid #e2e8f0;flex-wrap:wrap;gap:10px;">
    <span style="font-size:13px;color:#64748b;">Trang <?= $page ?> / <?= $totalPages ?></span>
    <div style="display:flex;gap:6px;">
        <?php for ($p = 1; $p <= $totalPages; $p++):
            $qs = http_build_query(array_filter(['q' => $searchQ, 'page' => $p]));
        ?>
            <a href="?<?= $qs ?>" class="btn btn-sm <?= $p === $page ? 'btn-primary' : 'btn-outline' ?>"><?= $p ?></a>
        <?php endfor; ?>
    </div>
</div>
<?php endif; ?>
</div>
</div>

<div id="cat-form-col" onclick="if(event.target===this)this.style.display='none';" style="display:<?=$editCat?'flex':'none'?>;position:fixed;inset:0;background:rgba(15,23,42,.5);align-items:center;justify-content:center;z-index:1200;padding:16px;">
<div class="admin-card" style="width:100%;max-width:460px;margin:0;box-shadow:0 20px 45px rgba(15,23,42,.22);">
<div class="admin-card-header"><?=$editCat?'Sửa danh mục':'Thêm danh mục'?></div>
<form method="POST" class="admin-form">
    <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
    <input type="hidden" name="save_cat" value="1">
    <input type="hidden" name="category_id" value="<?=(int)($editCat['category_id']??0)?>">
    <div class="form-group">
        <label class="form-label">Tên danh mục *</label>
        <input type="text" name="category_name" class="form-control" value="<?=e($editCat['category_name']??'')?>" required maxlength="100">
    </div>
    <div class="form-group">
        <label class="form-label">Mô tả</label>
        <textarea name="description" class="form-control" rows="3"><?=e($editCat['description']??'')?></textarea>
    </div>
    <div class="form-group">
        <label class="form-label">Trạng thái</label>
        <select name="status" class="form-control">
            <option value="active" <?=($editCat['status']??'active')==='active'?'selected':''?>>Hoạt động</option>
            <option value="inactive" <?=($editCat['status']??'')==='inactive'?'selected':''?>>Ẩn</option>
        </select>
    </div>
    <div style="display:flex;gap:10px;">
        <button type="submit" class="btn btn-primary"><?=$editCat?'Cập nhật':'Thêm mới'?></button>
        <?php if($editCat):?><a href="?" class="btn btn-outline">Hủy</a><?php endif;?>
    </div>
</form>
</div>
</div>

</div>
</div></body></html>
