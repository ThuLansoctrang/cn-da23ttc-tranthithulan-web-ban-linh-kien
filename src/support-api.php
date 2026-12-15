<?php
session_start();
header('Content-Type: application/json; charset=UTF-8');
require_once __DIR__ . '/config/database.php';

$action = $_REQUEST['action'] ?? '';
$userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
$role   = (string)($_SESSION['role'] ?? 'guest');
$isStaff = in_array($role, ['admin', 'manager'], true);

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
    // ── CUSTOMER / GUEST ACTIONS ──────────────────────────────────────────
    if ($action === 'init' || $action === 'poll') {
        $conv = null;
        if ($userId) {
            $s = $conn->prepare("SELECT * FROM support_conversations WHERE user_id = ? ORDER BY conversation_id DESC LIMIT 1");
            $s->execute([$userId]);
            $conv = $s->fetch(PDO::FETCH_ASSOC);
        } else {
            $s = $conn->prepare("SELECT * FROM support_conversations WHERE guest_token = ? ORDER BY conversation_id DESC LIMIT 1");
            $s->execute([$guestToken]);
            $conv = $s->fetch(PDO::FETCH_ASSOC);
        }

        $messages = [];
        if ($conv) {
            $ms = $conn->prepare("SELECT message_id, sender_type, sender_name, message_text, created_at FROM support_messages WHERE conversation_id = ? ORDER BY message_id ASC");
            $ms->execute([$conv['conversation_id']]);
            $messages = $ms->fetchAll(PDO::FETCH_ASSOC);
            if (!empty($_REQUEST['mark_read']) && (int)$conv['unread_customer'] > 0) {
                $conn->prepare("UPDATE support_conversations SET unread_customer = 0 WHERE conversation_id = ?")
                     ->execute([$conv['conversation_id']]);
                $conv['unread_customer'] = 0;
            }
        }

        $orders = [];
        if ($action === 'init' && $userId) {
            $os = $conn->prepare("SELECT order_id, order_date, total_amount, status FROM orders WHERE user_id = ? ORDER BY order_id DESC LIMIT 15");
            $os->execute([$userId]);
            $orders = $os->fetchAll(PDO::FETCH_ASSOC);
            $itemStmt = $conn->prepare("
                SELECT od.quantity, od.price, p.product_name,
                       (SELECT pi.image_url FROM product_images pi WHERE pi.product_id = p.product_id ORDER BY pi.is_primary DESC, pi.image_id ASC LIMIT 1) AS image_url
                FROM order_details od
                INNER JOIN products p ON od.product_id = p.product_id
                WHERE od.order_id = ?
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
            'messages' => $messages,
            'orders' => $orders,
        ]);
    }

    if ($action === 'start') {
        $topic   = trim($_POST['topic'] ?? 'Tư vấn sản phẩm');
        $orderId = !empty($_POST['order_id']) ? (int)$_POST['order_id'] : null;
        $text    = trim($_POST['message'] ?? '');
        if ($text === '') {
            jsonOut(['ok' => false, 'error' => 'Vui lòng nhập nội dung cần hỗ trợ.'], 400);
        }

        if ($userId) {
            $uStmt = $conn->prepare("SELECT full_name, email, phone FROM users WHERE user_id = ? LIMIT 1");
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
            INSERT INTO support_conversations (user_id, guest_token, customer_name, customer_contact, topic, order_id, status, unread_staff, last_message_at)
            VALUES (?, ?, ?, ?, ?, ?, 'new', 1, NOW())
        ");
        $ins->execute([$userId, $userId ? null : $guestToken, $custName, $custContact, $topic, $orderId]);
        $convId = (int)$conn->lastInsertId();

        $conn->prepare("INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, message_text) VALUES (?, 'customer', ?, ?, ?)")
             ->execute([$convId, $userId, $custName, $text]);

        jsonOut(['ok' => true, 'conversation_id' => $convId]);
    }

    if ($action === 'send') {
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $text   = trim($_POST['message'] ?? '');
        if ($convId <= 0 || $text === '') {
            jsonOut(['ok' => false, 'error' => 'Nội dung tin nhắn không được để trống.'], 400);
        }

        $s = $conn->prepare("SELECT * FROM support_conversations WHERE conversation_id = ? LIMIT 1");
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

        $conn->prepare("INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, message_text) VALUES (?, 'customer', ?, ?, ?)")
             ->execute([$convId, $userId, $conv['customer_name'], $text]);

        $newStatus = $conv['status'] === 'resolved' ? 'new' : ($conv['status'] === 'waiting_customer' ? 'in_progress' : $conv['status']);
        $conn->prepare("UPDATE support_conversations SET status = ?, unread_staff = unread_staff + 1, last_message_at = NOW() WHERE conversation_id = ?")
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
            $where[] = 'c.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where[] = '(c.customer_name LIKE ? OR c.conversation_id = ?)';
            $params[] = '%' . $q . '%';
            $params[] = (int)ltrim($q, '#');
        }
        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $sql = "
            SELECT c.*,
                   (SELECT m.message_text FROM support_messages m WHERE m.conversation_id = c.conversation_id ORDER BY m.message_id DESC LIMIT 1) AS last_message
            FROM support_conversations c
            $whereSql
            ORDER BY c.unread_staff DESC, c.last_message_at DESC
            LIMIT 50
        ";
        $st = $conn->prepare($sql);
        $st->execute($params);
        $list = $st->fetchAll(PDO::FETCH_ASSOC);
        $totalUnread = (int)$conn->query("SELECT COALESCE(SUM(unread_staff), 0) FROM support_conversations")->fetchColumn();
        jsonOut(['ok' => true, 'conversations' => $list, 'total_unread' => $totalUnread]);
    }

    if ($action === 'staff_detail') {
        $convId = (int)($_GET['conversation_id'] ?? 0);
        $s = $conn->prepare("
            SELECT c.*, o.status AS order_status, o.total_amount AS order_total
            FROM support_conversations c
            LEFT JOIN orders o ON c.order_id = o.order_id
            WHERE c.conversation_id = ? LIMIT 1
        ");
        $s->execute([$convId]);
        $conv = $s->fetch(PDO::FETCH_ASSOC);
        if (!$conv) jsonOut(['ok' => false, 'error' => 'Không tìm thấy hội thoại.'], 404);

        $conn->prepare("UPDATE support_conversations SET unread_staff = 0 WHERE conversation_id = ?")->execute([$convId]);

        $ms = $conn->prepare("SELECT message_id, sender_type, sender_name, message_text, created_at FROM support_messages WHERE conversation_id = ? ORDER BY message_id ASC");
        $ms->execute([$convId]);
        jsonOut(['ok' => true, 'conversation' => $conv, 'messages' => $ms->fetchAll(PDO::FETCH_ASSOC)]);
    }

    if ($action === 'staff_reply') {
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $text   = trim($_POST['message'] ?? '');
        if ($convId <= 0 || $text === '') jsonOut(['ok' => false, 'error' => 'Vui lòng nhập nội dung trả lời.'], 400);

        $staffName = ($_SESSION['full_name'] ?? 'Nhân viên') . ' (' . strtoupper($role) . ')';
        $conn->prepare("INSERT INTO support_messages (conversation_id, sender_type, sender_id, sender_name, message_text) VALUES (?, 'staff', ?, ?, ?)")
             ->execute([$convId, $userId, $staffName, $text]);

        $conn->prepare("
            UPDATE support_conversations
            SET status = 'waiting_customer',
                assigned_to = COALESCE(assigned_to, ?),
                assigned_name = COALESCE(assigned_name, ?),
                unread_customer = unread_customer + 1,
                unread_staff = 0,
                last_message_at = NOW()
            WHERE conversation_id = ?
        ")->execute([$userId, $staffName, $convId]);

        jsonOut(['ok' => true]);
    }

    if ($action === 'staff_status') {
        $convId = (int)($_POST['conversation_id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        if (!in_array($status, ['new', 'in_progress', 'waiting_customer', 'resolved'], true)) {
            jsonOut(['ok' => false, 'error' => 'Trạng thái không hợp lệ.'], 400);
        }
        $staffName = ($_SESSION['full_name'] ?? 'Nhân viên') . ' (' . strtoupper($role) . ')';
        $conn->prepare("
            UPDATE support_conversations
            SET status = ?,
                assigned_to = COALESCE(assigned_to, ?),
                assigned_name = COALESCE(assigned_name, ?)
            WHERE conversation_id = ?
        ")->execute([$status, $userId, $staffName, $convId]);
        jsonOut(['ok' => true]);
    }

    jsonOut(['ok' => false, 'error' => 'Yêu cầu không hợp lệ.'], 400);
} catch (Throwable $e) {
    jsonOut(['ok' => false, 'error' => 'Lỗi hệ thống hỗ trợ.'], 500);
}
