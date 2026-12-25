<?php
$conn = \App\Core\Database::getConnection();
require_once dirname(__DIR__, 4) . '/includes/authorization.php';
require_once dirname(__DIR__, 4) . '/includes/activity_logger.php';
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




