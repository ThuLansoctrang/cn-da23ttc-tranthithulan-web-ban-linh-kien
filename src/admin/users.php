<?php
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/authorization.php';
require_once dirname(__DIR__) . '/includes/activity_logger.php';
if (!function_exists('e')) {  }
require_roles($conn, ['admin', 'manager']);
$isManager = (($_SESSION['role'] ?? '') === 'manager');
if(empty($_SESSION['csrf_token'])){$_SESSION['csrf_token']=bin2hex(random_bytes(32));}

$msg='';$msgType='';

// Toggle trang thai
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['toggle_status'])){
    if(!hash_equals($_SESSION['csrf_token'],$_POST['csrf_token']??'')){$msg='Phien khong hop le.';$msgType='danger';}
    else{
        $uid=(int)$_POST['user_id'];
        if($uid===(int)$_SESSION['user_id']){$msg='Khong the khoa chinh minh.';$msgType='danger';}
        else{
            $s=$conn->prepare("SELECT trang_thai AS status, vai_tro AS role, ho_ten AS full_name, ten_dang_nhap AS username FROM nguoi_dung WHERE ma_nguoi_dung=?");$s->execute([$uid]);$row=$s->fetch();
            if($isManager && (!$row || $row['role']!=='customer')){$msg='Bạn chỉ có quyền khóa/mở khóa tài khoản khách hàng.';$msgType='danger';}
            else{
                $newStatus=$row&&$row['status']==='active'?'inactive':'active';
                $conn->prepare("UPDATE nguoi_dung SET trang_thai=? WHERE ma_nguoi_dung=?")->execute([$newStatus,$uid]);
                $actText = $newStatus==='active'?'Mở khóa':'Khóa';
                log_activity($conn,'status_update','nguoi_dung',$uid,$actText.' tài khoản: '.($row['username']??$row['full_name']??('#'.$uid)),['trang_thai'=>$row['status']??null],['trang_thai'=>$newStatus]);
                $msg='Da '.($newStatus==='active'?'mo khoa':'khoa').' tai khoan.';$msgType='success';
            }
        }
    }
}

// Set user role
if($_SERVER['REQUEST_METHOD']==='POST'&&isset($_POST['set_role'])){
    if($isManager){$msg='Bạn không có quyền thay đổi vai trò tài khoản.';$msgType='danger';}
    else{
    $csrfToken=$_POST['csrf_token']??'';
    if(!is_string($csrfToken)||!hash_equals($_SESSION['csrf_token'],$csrfToken)){$msg='Phien khong hop le.';$msgType='danger';}
    else{
        $uid=filter_var($_POST['user_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $newRole=$_POST['new_role']??'';
        if($uid===false){$msg='Tai khoan khong hop le.';$msgType='danger';}
        elseif($uid===(int)$_SESSION['user_id']){$msg='Khong the tu doi quyen chinh minh.';$msgType='danger';}
        elseif(!in_array($newRole,['customer','manager','admin'],true)){$msg='Vai tro khong hop le.';$msgType='danger';}
        else{
            $s=$conn->prepare("SELECT vai_tro AS role, ho_ten AS full_name FROM nguoi_dung WHERE ma_nguoi_dung=?");$s->execute([$uid]);$row=$s->fetch();
            if(!$row){$msg='Khong tim thay nguoi dung.';$msgType='danger';}
            elseif($row['role']===$newRole){$msg='Tai khoan da co vai tro nay.';$msgType='danger';}
            else{
                $conn->prepare("UPDATE nguoi_dung SET vai_tro=? WHERE ma_nguoi_dung=?")->execute([$newRole,$uid]);
                $roleLabels=['customer'=>'Khach hang','manager'=>'Manager','admin'=>'Admin'];
                log_activity($conn,'update','nguoi_dung',$uid,'Thay đổi vai trò tài khoản "'.$row['full_name'].'": '.$row['role'].' → '.$newRole,['vai_tro'=>$row['role']],['vai_tro'=>$newRole]);
                $msg='Da cap vai tro '.$roleLabels[$newRole].' cho "'.$row['full_name'].'".';$msgType='success';
            }
        }
    }
    }
}

$perPage=20;$page=max(1,(int)($_GET['page']??1));
$search=trim($_GET['q']??'');
$roleFilter=$_GET['role']??'';

$where='1=1';$params=[];
if($search!==''){$where.=' AND (ho_ten LIKE ? OR email LIKE ? OR ten_dang_nhap LIKE ?)';$params[]="%$search%";$params[]="%$search%";$params[]="%$search%";}
if(in_array($roleFilter,['customer','manager','admin'],true)){$where.=' AND vai_tro=?';$params[]=$roleFilter;}
else{$roleFilter='';}

$countS=$conn->prepare("SELECT COUNT(*) FROM nguoi_dung WHERE $where" . ($isManager ? " AND vai_tro='customer'" : ""));$countS->execute($params);$total=(int)$countS->fetchColumn();
$totalPages=max(1,(int)ceil($total/$perPage));$page=min($page,$totalPages);$offset=($page-1)*$perPage;

$listS=$conn->prepare("SELECT ma_nguoi_dung AS user_id, ten_dang_nhap AS username, ho_ten AS full_name, email, so_dien_thoai AS phone, vai_tro AS role, trang_thai AS status, ngay_tao AS created_at FROM nguoi_dung WHERE $where" . ($isManager ? " AND vai_tro='customer'" : "") . " ORDER BY ma_nguoi_dung DESC LIMIT $perPage OFFSET $offset");
$listS->execute($params);$users=$listS->fetchAll();
?>
<!DOCTYPE html><html lang="vi"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Quản lý người dùng - Admin</title>
<link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link href="<?= app_url('assets/css/admin.css') ?>" rel="stylesheet">
<link href="<?= app_url('assets/css/sidebar-glass.css') ?>" rel="stylesheet">
<style>
.toast-msg {
    position: fixed; top: 72px; right: 24px; z-index: 9999;
    display: flex; align-items: center; gap: 10px;
    padding: 13px 18px; border-radius: 10px;
    font-size: 14px; font-weight: 600;
    box-shadow: 0 8px 28px rgba(15,23,42,.14);
    opacity: 1; transform: translateX(0);
    transition: opacity .4s ease, transform .4s ease;
    max-width: 360px; pointer-events: none;
}
.toast-msg.toast-success { background:#f0fdf4; color:#166534; border:1px solid #bbf7d0; }
.toast-msg.toast-danger  { background:#fef2f2; color:#b91c1c; border:1px solid #fecaca; }
.toast-msg.toast-hide    { opacity:0; transform:translateX(20px); }

.user-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.user-action-form {
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 0;
}
.user-actions .btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 88px;
    min-height: 36px;
    height: 36px;
    padding: 0 12px;
    border-radius: var(--radius-sm);
    white-space: nowrap;
}
.user-actions .btn-danger,
.user-actions .btn-primary { color: #fff; }
.user-role-control {
    position: relative;
    display: inline-flex;
    flex: 0 1 140px;
    min-width: 120px;
}
.user-role-control::after {
    position: absolute;
    top: 50%;
    right: 12px;
    width: 7px;
    height: 7px;
    border-right: 1.5px solid #64748b;
    border-bottom: 1.5px solid #64748b;
    content: "";
    pointer-events: none;
    transform: translateY(-70%) rotate(45deg);
}
.user-role-select {
    width: 100%;
    height: 36px;
    padding: 0 30px 0 10px;
    appearance: none;
    -webkit-appearance: none;
    border: 1px solid var(--border);
    border-radius: var(--radius-sm);
    outline: none;
    background: #fff;
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
}
.user-role-select:focus {
    border-color: var(--blue);
    box-shadow: 0 0 0 3px rgba(37,99,235,.12);
}
@media (max-width: 600px) {
    .user-actions,
    .user-action-form { gap: 6px; }
    .user-action-form--role { flex: 1 1 100%; }
    .user-role-control { flex: 1 1 120px; }
}
</style>
</head><body class="admin-body">
<?php $pageHeading = 'Người dùng'; include dirname(__DIR__) . '/admin/includes/sidebar.php'; ?>

<?php if($msg): ?>
<div id="toast-msg" class="toast-msg toast-<?=e($msgType)?>">
    <i class="fa-solid <?=$msgType==='success'?'fa-circle-check':'fa-circle-exclamation'?>"></i>
    <?=e($msg)?>
</div>
<script>
(function(){
    var t=document.getElementById('toast-msg');
    if(!t)return;
    setTimeout(function(){t.classList.add('toast-hide');},2800);
    setTimeout(function(){t.remove();},3300);
})();
</script>
<?php endif; ?>

<div class="admin-container">

<div class="page-header">
    <h1 class="page-title">Người dùng</h1>
    <span class="text-muted">Tổng: <?=number_format($total)?> tài khoản</span>
</div>

<form method="GET" class="filter-bar">
    <input type="text" name="q" placeholder="Tên, email, tên đăng nhập..." value="<?=e($search)?>">
    <select name="role">
        <option value="">Tất cả vai trò</option>
        <option value="customer" <?=$roleFilter==='customer'?'selected':''?>>Khách hàng</option>
        <option value="manager"  <?=$roleFilter==='manager'?'selected':''?>>Manager</option>
        <option value="admin"    <?=$roleFilter==='admin'?'selected':''?>>Admin</option>
    </select>
    <button type="submit" class="btn btn-primary btn-sm">Lọc</button>
    <a href="?" class="btn btn-outline btn-sm">Xóa lọc</a>
</form>

<div class="admin-card">
<table class="admin-table">
<thead>
    <tr>
        <th>ID</th>
        <th>Tên đăng nhập</th>
        <th>Họ tên</th>
        <th>Email</th>
        <th>Vai trò</th>
        <th>Trạng thái</th>
        <th>Ngày tạo</th>
        <th>Thao tác</th>
    </tr>
</thead>
<tbody>
<?php foreach($users as $u):?>
<tr>
    <td class="text-muted"><?=$u['user_id']?></td>
    <td class="fw-600"><?=e($u['username'])?></td>
    <td><?=e($u['full_name'])?></td>
    <td class="text-muted"><?= $u['email'] !== null && $u['email'] !== '' ? e($u['email']) : '&mdash;' ?></td>
    <td>
        <span class="badge <?=$u['role']==='admin'?'status-confirmed':($u['role']==='manager'?'status-pending':'status-shipping')?>">
            <?=$u['role']==='admin'?'Admin':($u['role']==='manager'?'Manager':'Khách hàng')?>
        </span>
    </td>
    <td>
        <span class="badge <?=$u['status']==='active'?'status-completed':'status-cancelled'?>">
            <?=$u['status']==='active'?'Hoạt động':'Đã khóa'?>
        </span>
    </td>
    <td class="text-muted"><?=date('d/m/Y',strtotime($u['created_at']))?></td>
    <td>
        <div class="user-actions">

            <!-- Nút khóa / mở khóa -->
            <?php if($u['user_id']!==(int)$_SESSION['user_id']): ?>
            <form method="POST" class="user-action-form user-action-form--lock"
                  <?=$u['status']==='active'?'data-confirm="Bạn chắc chắn muốn khóa tài khoản này không?"':''?>>
                <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
                <input type="hidden" name="toggle_status" value="1">
                <input type="hidden" name="user_id" value="<?=$u['user_id']?>">
                <button type="submit" class="btn btn-sm <?=$u['status']==='active'?'btn-danger':'btn-outline'?>"
                        title="<?=$u['status']==='active'?'Khóa tài khoản':'Mở khóa'?>">
                    <i class="fa-solid <?=$u['status']==='active'?'fa-lock':'fa-lock-open'?>"></i>
                    <?=$u['status']==='active'?'Khóa':'Mở khóa'?>
                </button>
            </form>

            <!-- Chọn vai trò (chỉ Admin) -->
            <?php if (!$isManager): ?>
            <form method="POST" class="user-action-form user-action-form--role">
                <input type="hidden" name="csrf_token" value="<?=e($_SESSION['csrf_token'])?>">
                <input type="hidden" name="set_role" value="1">
                <input type="hidden" name="user_id" value="<?=$u['user_id']?>">
                <span class="user-role-control">
                    <select class="user-role-select" name="new_role" aria-label="Vai trò mới cho <?=e($u['username'])?>">
                        <option value="customer" <?=$u['role']==='customer'?'selected':''?>>Khách hàng</option>
                        <option value="manager" <?=$u['role']==='manager'?'selected':''?>>Manager</option>
                        <option value="admin" <?=$u['role']==='admin'?'selected':''?>>Admin</option>
                    </select>
                </span>
                <button type="submit" class="btn btn-sm btn-primary" title="Lưu vai trò">
                    <i class="fa-solid fa-floppy-disk"></i> Lưu
                </button>
            </form>
            <?php endif; ?>
            <?php else: ?>
            <span class="text-muted" style="font-size:12px;padding:6px 4px;">Tài khoản bản thân</span>
            <?php endif; ?>

        </div>
    </td>
</tr>
<?php endforeach;?>
<?php if(!$users):?>
<tr><td colspan="8" class="text-center text-muted" style="padding:24px;">Không có tài khoản nào.</td></tr>
<?php endif;?>
</tbody>
</table>
</div>

<?php if($totalPages>1):?>
<div class="pagination">
<?php $qs=http_build_query(array_filter(['q'=>$search,'role'=>$roleFilter]));
for($i=1;$i<=$totalPages;$i++):?>
<a href="?<?=$qs?>&page=<?=$i?>" class="<?=$i===$page?'active':''?>"><?=$i?></a>
<?php endfor;?>
</div>
<?php endif;?>

</div></body></html>
