<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/config/database.php';

$action = $_REQUEST['action'] ?? '';
$userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$role   = 'guest';
$isStaff = false;

if ($userId) {
    $uRoleStmt = $conn->prepare("SELECT vai_tro, trang_thai FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
    $uRoleStmt->execute([$userId]);
    $uRoleRow = $uRoleStmt->fetch(PDO::FETCH_ASSOC);
    if ($uRoleRow && $uRoleRow['trang_thai'] === 'active') {
        $role = (string)$uRoleRow['vai_tro'];
        $_SESSION['role'] = $role;
        $isStaff = in_array($role, ['admin', 'manager'], true);
    }
}

function requireSupportPostCsrf(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonOut(['ok' => false, 'error' => 'Phương thức không hợp lệ.'], 405);
    }
    $token = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($_SESSION['csrf_token']) || !is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {
        jsonOut(['ok' => false, 'error' => 'Phiên làm việc không hợp lệ. Vui lòng tải lại trang.'], 403);
    }
}

if (empty($_SESSION['support_guest_token'])) {
    $_SESSION['support_guest_token'] = bin2hex(random_bytes(16));
}
$guestToken = $_SESSION['support_guest_token'];

function jsonOut(array $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $convCols = "ma_cuoc_tro_chuyen AS conversation_id, ma_nguoi_dung AS user_id, ma_khach_vang_lai AS guest_token, ten_khach_hang AS customer_name, lien_he_khach_hang AS customer_contact, chu_de AS topic, ma_don_hang AS order_id, trang_thai AS status, ma_nhan_vien_phu_trach AS assigned_to, ten_nhan_vien_phu_trach AS assigned_name, chua_doc_nhan_vien AS unread_staff, chua_doc_khach_hang AS unread_customer, tin_nhan_cuoi_luc AS last_message_at, ngay_tao AS created_at";

    // ── CUSTOMER / GUEST ACTIONS ──────────────────────────────────────────
    if ($action === 'init' || $action === 'poll') {
        $conv = null;
        if ($userId) {
            $s = $conn->prepare("SELECT $convCols FROM cuoc_tro_chuyen_ho_tro WHERE ma_nguoi_dung = ? ORDER BY ma_cuoc_tro_chuyen DESC LIMIT 1");
            $s->execute([$userId]);
            $conv = $s->fetch(PDO::FETCH_ASSOC);
        } else {
            $s = $conn->prepare("SELECT $convCols FROM cuoc_tro_chuyen_ho_tro WHERE ma_khach_vang_lai = ? ORDER BY ma_cuoc_tro_chuyen DESC LIMIT 1");
            $s->execute([$guestToken]);
            $conv = $s->fetch(PDO::FETCH_ASSOC);
        }

        $messages = [];
        $hasUnreadStaff = false;
        if ($conv) {
            $ms = $conn->prepare("SELECT ma_tin_nhan AS message_id, loai_nguoi_gui AS sender_type, ten_nguoi_gui AS sender_name, noi_dung_tin_nhan AS message_text, ngay_tao AS created_at FROM tin_nhan_ho_tro WHERE ma_cuoc_tro_chuyen = ? ORDER BY ma_tin_nhan ASC");
            $ms->execute([$conv['conversation_id']]);
            $messages = $ms->fetchAll(PDO::FETCH_ASSOC);

            $staffCntStmt = $conn->prepare("SELECT COUNT(*) FROM tin_nhan_ho_tro WHERE ma_cuoc_tro_chuyen = ? AND loai_nguoi_gui = 'staff'");
            $staffCntStmt->execute([$conv['conversation_id']]);
            $hasStaffMessage = (int)$staffCntStmt->fetchColumn() > 0;

            if (!empty($_REQUEST['mark_read']) && (int)$conv['unread_customer'] > 0) {
                $conn->prepare("UPDATE cuoc_tro_chuyen_ho_tro SET chua_doc_khach_hang = 0 WHERE ma_cuoc_tro_chuyen = ?")
                     ->execute([$conv['conversation_id']]);
                $conv['unread_customer'] = 0;
            }

            if (!$hasStaffMessage) {
                $conv['unread_customer'] = 0;
            }
            $hasUnreadStaff = $hasStaffMessage && (int)$conv['unread_customer'] > 0;
        }

        $orders = [];
        if ($action === 'init' && $userId) {
            $os = $conn->prepare("SELECT ma_don_hang AS order_id, ngay_dat_hang AS order_date, tong_tien AS total_amount, trang_thai AS status FROM don_hang WHERE ma_nguoi_dung = ? ORDER BY ma_don_hang DESC LIMIT 15");
            $os->execute([$userId]);
            $orders = $os->fetchAll(PDO::FETCH_ASSOC);
            $itemStmt = $conn->prepare("
                SELECT od.so_luong AS quantity, od.don_gia AS price, p.ten_san_pham AS product_name,
                       (SELECT pi.duong_dan_anh FROM hinh_anh_san_pham pi WHERE pi.ma_san_pham = p.ma_san_pham ORDER BY pi.anh_chinh DESC, pi.ma_hinh_anh ASC LIMIT 1) AS image_url
                FROM chi_tiet_don_hang od
                INNER JOIN san_pham p ON od.ma_san_pham = p.ma_san_pham
                WHERE od.ma_don_hang = ?
            ");
            foreach ($orders as &$ord) {
                $itemStmt->execute([$ord['order_id']]);
                $ord['items'] = $itemStmt->fetchAll(PDO::FETCH_ASSOC);
            }
            unset($ord);
        }

        $hour = (int)date('G');
        $isOnline = ($hour >= 8 && $hour < 22);

        jsonOut([
            'ok' => true,
            'logged_in' => (bool)$userId,
            'user_name' => $_SESSION['full_name'] ?? '',
            'is_online' => $isOnline,
            'conversation' => $conv ?: null,
            'has_unread_staff' => $hasUnreadStaff,
            'messages' => $messages,
            'orders' => $orders,
        ]);
    }

    if ($action === 'start') {
        requireSupportPostCsrf();
        $topic   = trim($_POST['topic'] ?? 'Tư vấn sản phẩm');
        $orderId = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;
        $text    = trim($_POST['message'] ?? '');
        if ($text === '') {
            jsonOut(['ok' => false, 'error' => 'Vui lòng nhập nội dung cần hỗ trợ.'], 400);
        }

        // Kiểm tra quyền sở hữu đơn hàng (tránh IDOR)
        if ($orderId !== null) {
            if (!$userId) {
                $orderId = null;
            } else {
                $ordChk = $conn->prepare("SELECT ma_don_hang FROM don_hang WHERE ma_don_hang = ? AND ma_nguoi_dung = ? LIMIT 1");
                $ordChk->execute([$orderId, $userId]);
                if (!$ordChk->fetchColumn()) {
                    $orderId = null;
                }
            }
        }

        if ($userId) {
            $uStmt = $conn->prepare("SELECT ho_ten AS full_name, email, so_dien_thoai AS phone FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1");
            $uStmt->execute([$userId]);
            $u = $uStmt->fetch(PDO::FETCH_ASSOC);
            $custName = $u['full_name'] ?? ($_SESSION['full_name'] ?? 'Khách hàng');
            $custContact = trim(($u['phone'] ?? '') . ' ' . ($u['email'] ?? ''));
        } else {
            $custName = trim($_POST['customer_name'] ?? '');
            $custContact = trim($_POST['customer_contact'] ?? '');
            if ($custName === '' || $custContact === '') {
                jsonOut(['ok' => false, 'error' => 'Vui lòng nhập họ tên và SĐT/Email liên hệ.'], 400);
            }
        }

        $ins = $conn->prepare("
            INSERT INTO cuoc_tro_chuyen_ho_tro (ma_nguoi_dung, ma_khach_vang_lai, ten_khach_hang, lien_he_khach_hang, chu_de, ma_don_hang, trang_thai, chua_doc_nhan_vien, tin_nhan_cuoi_luc)
            VALUES (?, ?, ?, ?, ?, ?, 'new', 1, NOW())
        ");
        $ins->execute([$userId, $userId ? null : $guestToken, $custName, $custContact, $topic, $orderId]);
        $convId = (int)$conn->lastInsertId();

        $conn->prepare("INSERT INTO tin_nhan_ho_tro (ma_cuoc_tro_chuyen, loai_nguoi_gui, ma_nguoi_gui, ten_nguoi_gui, noi_dung_tin_nhan) VALUES (?, 'customer', ?, ?, ?)")
             ->execute([$convId, $userId, $custName, $text]);

        jsonOut(['ok' => true, 'conversation_id' => $convId]);
    }

    if ($action === 'send') {
        requireSupportPostCsrf();
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $text   = trim($_POST['message'] ?? '');
        if ($convId <= 0 || $text === '') {
            jsonOut(['ok' => false, 'error' => 'Nội dung tin nhắn không được để trống.'], 400);
        }

        $s = $conn->prepare("SELECT $convCols FROM cuoc_tro_chuyen_ho_tro WHERE ma_cuoc_tro_chuyen = ? LIMIT 1");
        $s->execute([$convId]);
        $conv = $s->fetch(PDO::FETCH_ASSOC);
        if (!$conv) {
            jsonOut(['ok' => false, 'error' => 'Không tìm thấy cuộc hội thoại.'], 404);
        }
        // Ownership check
        if ($userId) {
            if ((int)$conv['user_id'] !== $userId) jsonOut(['ok' => false, 'error' => 'Không có quyền.'], 403);
        } else {
            if ($conv['guest_token'] !== $guestToken) jsonOut(['ok' => false, 'error' => 'Không có quyền.'], 403);
        }

        $conn->prepare("INSERT INTO tin_nhan_ho_tro (ma_cuoc_tro_chuyen, loai_nguoi_gui, ma_nguoi_gui, ten_nguoi_gui, noi_dung_tin_nhan) VALUES (?, 'customer', ?, ?, ?)")
             ->execute([$convId, $userId, $conv['customer_name'], $text]);

        $newStatus = $conv['status'] === 'resolved' ? 'new' : ($conv['status'] === 'waiting_customer' ? 'in_progress' : $conv['status']);
        $conn->prepare("UPDATE cuoc_tro_chuyen_ho_tro SET trang_thai = ?, chua_doc_nhan_vien = chua_doc_nhan_vien + 1, tin_nhan_cuoi_luc = NOW() WHERE ma_cuoc_tro_chuyen = ?")
             ->execute([$newStatus, $convId]);

        jsonOut(['ok' => true]);
    }

    // ── STAFF (ADMIN / MANAGER) ACTIONS ───────────────────────────────────
    if (!$isStaff) {
        jsonOut(['ok' => false, 'error' => 'Bạn không có quyền truy cập.'], 403);
    }

    if ($action === 'staff_list') {
        $status = trim($_GET['status'] ?? '');
        $q      = trim($_GET['q'] ?? '');
        $where  = [];
        $params = [];
        if (in_array($status, ['new', 'in_progress', 'waiting_customer', 'resolved'], true)) {
            $where[] = 'c.trang_thai = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(c.ten_khach_hang LIKE ? OR c.ma_cuoc_tro_chuyen = ?)';
            $params[] = '%' . $q . '%';
            $params[] = (int)ltrim($q, '#');
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "
            SELECT c.ma_cuoc_tro_chuyen AS conversation_id, c.ma_nguoi_dung AS user_id, c.ma_khach_vang_lai AS guest_token, c.ten_khach_hang AS customer_name, c.lien_he_khach_hang AS customer_contact, c.chu_de AS topic, c.ma_don_hang AS order_id, c.trang_thai AS status, c.ma_nhan_vien_phu_trach AS assigned_to, c.ten_nhan_vien_phu_trach AS assigned_name, c.chua_doc_nhan_vien AS unread_staff, c.chua_doc_khach_hang AS unread_customer, c.tin_nhan_cuoi_luc AS last_message_at, c.ngay_tao AS created_at,
                   (SELECT m.noi_dung_tin_nhan FROM tin_nhan_ho_tro m WHERE m.ma_cuoc_tro_chuyen = c.ma_cuoc_tro_chuyen ORDER BY m.ma_tin_nhan DESC LIMIT 1) AS last_message
            FROM cuoc_tro_chuyen_ho_tro c
            $whereSql
            ORDER BY c.tin_nhan_cuoi_luc DESC, c.ma_cuoc_tro_chuyen DESC
            LIMIT 200
        ";
        $st = $conn->prepare($sql);
        $st->execute($params);
        $rows = $st->fetchAll(PDO::FETCH_ASSOC);

        // Nhóm theo danh tính khách hàng: ma_nguoi_dung (đã đăng nhập) hoặc ma_khach_vang_lai (vãng lai)
        $grouped = [];
        foreach ($rows as $row) {
            if (!empty($row['user_id'])) {
                $key = 'u:' . (int)$row['user_id'];
            } elseif (!empty($row['guest_token'])) {
                $key = 'g:' . (string)$row['guest_token'];
            } else {
                $key = 'c:' . (int)$row['conversation_id'];
            }
            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'customer_key'     => $key,
                    'conversation_id'  => (int)$row['conversation_id'],
                    'user_id'          => $row['user_id'] ? (int)$row['user_id'] : null,
                    'customer_name'    => $row['customer_name'],
                    'customer_contact' => $row['customer_contact'],
                    'topic'            => $row['topic'],
                    'last_message'     => $row['last_message'],
                    'last_message_at'  => $row['last_message_at'],
                    'unread_staff'     => 0,
                    'total_requests'   => 0,
                    'requests'         => [],
                ];
            }
            $grouped[$key]['unread_staff'] += (int)$row['unread_staff'];
            $grouped[$key]['total_requests']++;
            $grouped[$key]['requests'][] = [
                'conversation_id' => (int)$row['conversation_id'],
                'topic'           => $row['topic'],
                'status'          => $row['status'],
                'unread_staff'    => (int)$row['unread_staff'],
                'last_message_at' => $row['last_message_at'],
            ];
        }
        $list = array_values($grouped);
        usort($list, function (array $a, array $b): int {
            return strcmp((string)$b['last_message_at'], (string)$a['last_message_at']);
        });
        $totalUnread = (int)$conn->query("SELECT COALESCE(SUM(chua_doc_nhan_vien), 0) FROM cuoc_tro_chuyen_ho_tro")->fetchColumn();
        jsonOut(['ok' => true, 'conversations' => $list, 'total_unread' => $totalUnread]);
    }

    if ($action === 'staff_detail') {
        $convId = (int)($_GET['conversation_id'] ?? 0);
        $s = $conn->prepare("
            SELECT c.ma_cuoc_tro_chuyen AS conversation_id, c.ma_nguoi_dung AS user_id, c.ma_khach_vang_lai AS guest_token, c.ten_khach_hang AS customer_name, c.lien_he_khach_hang AS customer_contact, c.chu_de AS topic, c.ma_don_hang AS order_id, c.trang_thai AS status, c.ma_nhan_vien_phu_trach AS assigned_to, c.ten_nhan_vien_phu_trach AS assigned_name, c.chua_doc_nhan_vien AS unread_staff, c.chua_doc_khach_hang AS unread_customer, c.tin_nhan_cuoi_luc AS last_message_at, c.ngay_tao AS created_at,
                   o.trang_thai AS order_status, o.tong_tien AS order_total
            FROM cuoc_tro_chuyen_ho_tro c
            LEFT JOIN don_hang o ON c.ma_don_hang = o.ma_don_hang
            WHERE c.ma_cuoc_tro_chuyen = ? LIMIT 1
        ");
        $s->execute([$convId]);
        $conv = $s->fetch(PDO::FETCH_ASSOC);
        if (!$conv) jsonOut(['ok' => false, 'error' => 'Không tìm thấy hội thoại.'], 404);

        $conn->prepare("UPDATE cuoc_tro_chuyen_ho_tro SET chua_doc_nhan_vien = 0 WHERE ma_cuoc_tro_chuyen = ?")->execute([$convId]);

        $ms = $conn->prepare("SELECT ma_tin_nhan AS message_id, loai_nguoi_gui AS sender_type, ten_nguoi_gui AS sender_name, noi_dung_tin_nhan AS message_text, ngay_tao AS created_at FROM tin_nhan_ho_tro WHERE ma_cuoc_tro_chuyen = ? ORDER BY ma_tin_nhan ASC");
        $ms->execute([$convId]);
        jsonOut(['ok' => true, 'conversation' => $conv, 'messages' => $ms->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($action === 'staff_reply') {
        requireSupportPostCsrf();
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $text   = trim($_POST['message'] ?? '');
        if ($convId <= 0 || $text === '') jsonOut(['ok' => false, 'error' => 'Vui lòng nhập nội dung trả lời.'], 400);

        $existsConv = $conn->prepare("SELECT 1 FROM cuoc_tro_chuyen_ho_tro WHERE ma_cuoc_tro_chuyen = ? LIMIT 1");
        $existsConv->execute([$convId]);
        if (!$existsConv->fetchColumn()) {
            jsonOut(['ok' => false, 'error' => 'Không tìm thấy cuộc hội thoại.'], 404);
        }

        $staffName = ($_SESSION['full_name'] ?? 'Nhân viên') . ' (' . strtoupper($role) . ')';
        $conn->prepare("INSERT INTO tin_nhan_ho_tro (ma_cuoc_tro_chuyen, loai_nguoi_gui, ma_nguoi_gui, ten_nguoi_gui, noi_dung_tin_nhan) VALUES (?, 'staff', ?, ?, ?)")
             ->execute([$convId, $userId, $staffName, $text]);

        $conn->prepare("
            UPDATE cuoc_tro_chuyen_ho_tro
            SET trang_thai = 'waiting_customer',
                ma_nhan_vien_phu_trach = COALESCE(ma_nhan_vien_phu_trach, ?),
                ten_nhan_vien_phu_trach = COALESCE(ten_nhan_vien_phu_trach, ?),
                chua_doc_khach_hang = chua_doc_khach_hang + 1,
                chua_doc_nhan_vien = 0,
                tin_nhan_cuoi_luc = NOW()
            WHERE ma_cuoc_tro_chuyen = ?
        ")->execute([$userId, $staffName, $convId]);

        jsonOut(['ok' => true]);
    }

    if ($action === 'staff_status') {
        requireSupportPostCsrf();
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        if (!in_array($status, ['new', 'in_progress', 'waiting_customer', 'resolved'], true)) {
            jsonOut(['ok' => false, 'error' => 'Trạng thái không hợp lệ.'], 400);
        }
        $staffName = ($_SESSION['full_name'] ?? 'Nhân viên') . ' (' . strtoupper($role) . ')';
        $conn->prepare("
            UPDATE cuoc_tro_chuyen_ho_tro
            SET trang_thai = ?,
                ma_nhan_vien_phu_trach = COALESCE(ma_nhan_vien_phu_trach, ?),
                ten_nhan_vien_phu_trach = COALESCE(ten_nhan_vien_phu_trach, ?)
            WHERE ma_cuoc_tro_chuyen = ?
        ")->execute([$status, $userId, $staffName, $convId]);
        jsonOut(['ok' => true]);
    }

    jsonOut(['ok' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
} catch (Throwable $e) {
    jsonOut(['ok' => false, 'error' => 'Lỗi hệ thống hỗ trợ.'], 500);
}
