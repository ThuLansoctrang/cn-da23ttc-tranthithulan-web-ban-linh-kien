<?php
/**
 * Statistics & Reports Service for Computer Store (Admin & Manager)
 */

date_default_timezone_set('Asia/Ho_Chi_Minh');

function cs_stats_allowed_groups(string $role): array
{
    if (in_array($role, ['admin', 'manager'], true)) {
        return ['overview', 'revenue', 'products', 'users', 'orders', 'payments'];
    }
    return [];
}

function cs_stats_resolve_range(string $preset, string $from = '', string $to = ''): array
{
    $today = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
    switch ($preset) {
        case 'today':
            $start = $today;
            $end   = $today;
            break;
        case '7days':
            $start = $today->modify('-6 days');
            $end   = $today;
            break;
        case 'last_month':
            $start = $today->modify('first day of last month');
            $end   = $today->modify('last day of last month');
            break;
        case 'this_year':
            $start = new DateTimeImmutable($today->format('Y-01-01'), new DateTimeZone('Asia/Ho_Chi_Minh'));
            $end   = $today;
            break;
        case 'custom':
            $s = DateTimeImmutable::createFromFormat('!Y-m-d', $from, new DateTimeZone('Asia/Ho_Chi_Minh'));
            $e = DateTimeImmutable::createFromFormat('!Y-m-d', $to, new DateTimeZone('Asia/Ho_Chi_Minh'));
            $start = $s ?: $today->modify('first day of this month');
            $end   = $e ?: $today;
            if ($start > $end) {
                throw new InvalidArgumentException('Ngày bắt đầu không được lớn hơn ngày kết thúc.');
            }
            break;
        case 'this_month':
        default:
            $start = $today->modify('first day of this month');
            $end   = $today;
            break;
    }
    return [
        'from' => $start->format('Y-m-d'),
        'to'   => $end->format('Y-m-d'),
        'from_dt' => $start->format('Y-m-d 00:00:00'),
        'to_dt'   => $end->format('Y-m-d 23:59:59'),
    ];
}

function cs_stats_fmt_vnd($v): string
{
    return number_format((float)$v, 0, ',', '.') . ' đ';
}

function cs_stats_query(PDO $conn, string $group, string $sub, array $opts): array
{
    $range = cs_stats_resolve_range($opts['preset'] ?? 'this_month', $opts['from'] ?? '', $opts['to'] ?? '');
    $fromDt = $range['from_dt'];
    $toDt   = $range['to_dt'];
    $page   = max(1, (int)($opts['page'] ?? 1));
    $perPage = 10;

    if ($group === 'overview') {
        $prodCount = (int)$conn->query("SELECT COUNT(*) FROM products WHERE status = 'active'")->fetchColumn();
        $lowStockCount = (int)$conn->query("SELECT COUNT(*) FROM products WHERE status = 'active' AND quantity > 0 AND quantity <= 5")->fetchColumn();

        $stmt = $conn->prepare("
            SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_orders
            FROM orders
            WHERE order_date BETWEEN :f AND :t
        ");
        $stmt->execute([':f' => $fromDt, ':t' => $toDt]);
        $kpi = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($sub === 'low_stock') {
            $q = $conn->query("
                SELECT p.product_name, COALESCE(c.category_name, 'Khác') AS cat, p.quantity
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE p.status = 'active' AND p.quantity <= 5
                ORDER BY p.quantity ASC LIMIT 10
            ");
            $headers = ['Sản phẩm', 'Danh mục', 'Tồn kho', 'Cảnh báo'];
            $rows = array_map(fn($r) => [
                $r['product_name'],
                $r['cat'],
                (int)$r['quantity'],
                (int)$r['quantity'] === 0 ? 'Hết hàng' : 'Sắp hết hàng',
            ], $q->fetchAll(PDO::FETCH_ASSOC));
        } elseif ($sub === 'best_selling') {
            $q = $conn->prepare("
                SELECT p.product_name, COALESCE(c.category_name, 'Khác') AS cat, SUM(od.quantity) AS sold, p.quantity AS stock
                FROM order_details od
                INNER JOIN orders o ON od.order_id = o.order_id
                INNER JOIN products p ON od.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE o.status = 'completed' AND o.order_date BETWEEN :f AND :t
                GROUP BY p.product_id, p.product_name, c.category_name, p.quantity
                ORDER BY sold DESC LIMIT 10
            ");
            $q->execute([':f' => $fromDt, ':t' => $toDt]);
            $headers = ['Sản phẩm', 'Danh mục', 'Đã bán', 'Tồn kho'];
            $rows = array_map(fn($r) => [$r['product_name'], $r['cat'], (int)$r['sold'], (int)$r['stock']], $q->fetchAll(PDO::FETCH_ASSOC));
        } else {
            $q = $conn->prepare("
                SELECT o.order_id, o.order_date, COALESCE(u.full_name, o.shipping_name) AS customer, o.total_amount, o.status
                FROM orders o
                LEFT JOIN users u ON o.user_id = u.user_id
                WHERE o.order_date BETWEEN :f AND :t
                ORDER BY o.order_date DESC LIMIT 10
            ");
            $q->execute([':f' => $fromDt, ':t' => $toDt]);
            $headers = ['Mã đơn', 'Ngày đặt', 'Khách hàng', 'Tổng tiền', 'Trạng thái'];
            $rows = array_map(fn($r) => [
                '#' . $r['order_id'],
                date('d/m/Y H:i', strtotime($r['order_date'])),
                $r['customer'],
                cs_stats_fmt_vnd($r['total_amount']),
                $r['status'],
            ], $q->fetchAll(PDO::FETCH_ASSOC));
        }

        return [
            'title' => 'Tổng quan vận hành',
            'range' => $range,
            'kpis'  => [
                ['label' => 'Tổng số sản phẩm', 'value' => $prodCount, 'tone' => 'blue', 'icon' => 'package'],
                ['label' => 'Tổng đơn hàng', 'value' => (int)$kpi['total_orders'], 'tone' => 'slate', 'icon' => 'shopping-bag'],
                ['label' => 'Đơn chờ xử lý', 'value' => (int)$kpi['pending_orders'], 'tone' => 'amber', 'icon' => 'clock'],
                ['label' => 'SP sắp hết hàng', 'value' => $lowStockCount, 'tone' => 'red', 'icon' => 'alert-triangle'],
            ],
            'chart' => null,
            'table' => ['headers' => $headers, 'rows' => $rows],
        ];
    }

    if ($group === 'revenue') {
        $stmt = $conn->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN status = 'completed' THEN total_amount ELSE 0 END), 0) AS revenue,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed_orders
            FROM orders
            WHERE order_date BETWEEN :f AND :t
        ");
        $stmt->execute([':f' => $fromDt, ':t' => $toDt]);
        $kpi = $stmt->fetch(PDO::FETCH_ASSOC);
        $aov = ((int)$kpi['completed_orders'] > 0) ? ($kpi['revenue'] / $kpi['completed_orders']) : 0;

        $kpis = [
            ['label' => 'Tổng doanh thu', 'value' => cs_stats_fmt_vnd($kpi['revenue']), 'tone' => 'blue', 'icon' => 'wallet'],
            ['label' => 'Đơn hoàn thành', 'value' => (int)$kpi['completed_orders'], 'tone' => 'green', 'icon' => 'check-circle-2'],
            ['label' => 'Giá trị đơn TB', 'value' => cs_stats_fmt_vnd($aov), 'tone' => 'slate', 'icon' => 'trending-up'],
        ];

        $headers = [];
        $rows = [];
        $chartLabels = [];
        $chartData = [];

        if ($sub === 'monthly') {
            $yr = (int)date('Y', strtotime($range['from']));
            $q = $conn->prepare("
                SELECT MONTH(order_date) AS m, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS revenue
                FROM orders
                WHERE status = 'completed' AND YEAR(order_date) = :y
                GROUP BY MONTH(order_date) ORDER BY m ASC
            ");
            $q->execute([':y' => $yr]);
            $map = [];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) $map[(int)$r['m']] = $r;
            $headers = ['Tháng', 'Đơn hoàn thành', 'Doanh thu'];
            for ($m = 1; $m <= 12; $m++) {
                $ord = (int)($map[$m]['orders'] ?? 0);
                $rev = (float)($map[$m]['revenue'] ?? 0);
                $chartLabels[] = "T$m";
                $chartData[] = $rev;
                $rows[] = ["Tháng $m/$yr", $ord, cs_stats_fmt_vnd($rev)];
            }
        } elseif ($sub === 'yearly') {
            $q = $conn->query("
                SELECT YEAR(order_date) AS y, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS revenue
                FROM orders WHERE status = 'completed'
                GROUP BY YEAR(order_date) ORDER BY y ASC
            ");
            $headers = ['Năm', 'Đơn hoàn thành', 'Doanh thu'];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $chartLabels[] = (string)$r['y'];
                $chartData[] = (float)$r['revenue'];
                $rows[] = [(string)$r['y'], (int)$r['orders'], cs_stats_fmt_vnd($r['revenue'])];
            }
        } elseif ($sub === 'by_category') {
            $q = $conn->prepare("
                SELECT COALESCE(c.category_name, 'Khác') AS cat, SUM(od.quantity) AS qty, COALESCE(SUM(od.quantity * od.price),0) AS revenue
                FROM order_details od
                INNER JOIN orders o ON od.order_id = o.order_id
                INNER JOIN products p ON od.product_id = p.product_id
                LEFT JOIN categories c ON p.category_id = c.category_id
                WHERE o.status = 'completed' AND o.order_date BETWEEN :f AND :t
                GROUP BY c.category_id, c.category_name
                ORDER BY revenue DESC
            ");
            $q->execute([':f' => $fromDt, ':t' => $toDt]);
            $headers = ['Danh mục', 'SL bán', 'Doanh thu'];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $chartLabels[] = $r['cat'];
                $chartData[] = (float)$r['revenue'];
                $rows[] = [$r['cat'], (int)$r['qty'], cs_stats_fmt_vnd($r['revenue'])];
            }
        } elseif ($sub === 'by_product') {
            $q = $conn->prepare("
                SELECT p.product_name, SUM(od.quantity) AS qty, COALESCE(SUM(od.quantity * od.price),0) AS revenue
                FROM order_details od
                INNER JOIN orders o ON od.order_id = o.order_id
                INNER JOIN products p ON od.product_id = p.product_id
                WHERE o.status = 'completed' AND o.order_date BETWEEN :f AND :t
                GROUP BY p.product_id, p.product_name
                ORDER BY revenue DESC LIMIT 20
            ");
            $q->execute([':f' => $fromDt, ':t' => $toDt]);
            $headers = ['Sản phẩm', 'SL bán', 'Doanh thu'];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $chartLabels[] = mb_strimwidth($r['product_name'], 0, 18, '…', 'UTF-8');
                $chartData[] = (float)$r['revenue'];
                $rows[] = [$r['product_name'], (int)$r['qty'], cs_stats_fmt_vnd($r['revenue'])];
            }
        } else {
            $q = $conn->prepare("
                SELECT DATE(order_date) AS d, COUNT(*) AS orders, COALESCE(SUM(total_amount),0) AS revenue
                FROM orders
                WHERE status = 'completed' AND order_date BETWEEN :f AND :t
                GROUP BY DATE(order_date) ORDER BY d ASC
            ");
            $q->execute([':f' => $fromDt, ':t' => $toDt]);
            $headers = ['Ngày', 'Đơn hoàn thành', 'Doanh thu'];
            foreach ($q->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $chartLabels[] = date('d/m', strtotime($r['d']));
                $chartData[] = (float)$r['revenue'];
                $rows[] = [date('d/m/Y', strtotime($r['d'])), (int)$r['orders'], cs_stats_fmt_vnd($r['revenue'])];
            }
        }

        return [
            'title' => 'Báo cáo doanh thu',
            'range' => $range,
            'kpis'  => $kpis,
            'chart' => ['type' => 'bar', 'title' => 'Biểu đồ doanh thu', 'labels' => $chartLabels, 'datasets' => [['label' => 'Doanh thu (đ)', 'data' => $chartData]]],
            'table' => ['headers' => $headers, 'rows' => $rows],
        ];
    }

    if ($group === 'products') {
        $catFilter = (int)($opts['category_id'] ?? 0);
        $catWhere = $catFilter > 0 ? " AND p.category_id = :cid " : "";
        $params = [':f' => $fromDt, ':t' => $toDt];
        if ($catFilter > 0) $params[':cid'] = $catFilter;

        $sql = "
            SELECT p.product_id, p.product_name, p.quantity AS stock,
                   COALESCE(c.category_name, 'Khác') AS category_name,
                   COALESCE(SUM(CASE WHEN o.status = 'completed' AND o.order_date BETWEEN :f AND :t THEN od.quantity ELSE 0 END), 0) AS sold_qty,
                   COALESCE(SUM(CASE WHEN o.status = 'completed' AND o.order_date BETWEEN :f AND :t THEN od.quantity * od.price ELSE 0 END), 0) AS revenue
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.category_id
            LEFT JOIN order_details od ON p.product_id = od.product_id
            LEFT JOIN orders o ON od.order_id = o.order_id
            WHERE p.status = 'active' $catWhere
            GROUP BY p.product_id, p.product_name, p.quantity, c.category_name
        ";
        $stmt = $conn->prepare($sql);
        $stmt->execute($params);
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($sub === 'slow_selling') {
            $all = array_values(array_filter($all, fn($r) => (int)$r['sold_qty'] > 0 && (int)$r['sold_qty'] <= 2));
            usort($all, fn($a, $b) => $a['sold_qty'] <=> $b['sold_qty']);
        } elseif ($sub === 'unsold') {
            $all = array_values(array_filter($all, fn($r) => (int)$r['sold_qty'] === 0));
        } elseif ($sub === 'low_stock') {
            $all = array_values(array_filter($all, fn($r) => (int)$r['stock'] > 0 && (int)$r['stock'] <= 5));
            usort($all, fn($a, $b) => $a['stock'] <=> $b['stock']);
        } elseif ($sub === 'out_of_stock') {
            $all = array_values(array_filter($all, fn($r) => (int)$r['stock'] === 0));
        } else {
            usort($all, fn($a, $b) => $b['sold_qty'] <=> $a['sold_qty']);
        }

        $total = count($all);
        $slice = array_slice($all, ($page - 1) * $perPage, $perPage);
        $rows = array_map(function ($r) {
            $st = (int)$r['stock'];
            $stLabel = $st === 0 ? 'Hết hàng' : ($st <= 5 ? "Sắp hết ($st)" : "Còn hàng ($st)");
            return [$r['product_name'], $r['category_name'], (int)$r['sold_qty'], cs_stats_fmt_vnd($r['revenue']), $st, $stLabel];
        }, $slice);

        return [
            'title' => 'Thống kê sản phẩm & Tồn kho',
            'range' => $range,
            'kpis'  => [
                ['label' => 'Tổng sản phẩm khớp', 'value' => $total, 'tone' => 'blue', 'icon' => 'package'],
                ['label' => 'Tổng SL đã bán', 'value' => array_sum(array_column($all, 'sold_qty')), 'tone' => 'green', 'icon' => 'shopping-cart'],
                ['label' => 'Tổng doanh thu SP', 'value' => cs_stats_fmt_vnd(array_sum(array_column($all, 'revenue'))), 'tone' => 'slate', 'icon' => 'wallet'],
            ],
            'chart' => null,
            'table' => ['headers' => ['Sản phẩm', 'Danh mục', 'Đã bán', 'Doanh thu', 'Tồn kho', 'Trạng thái'], 'rows' => $rows],
            'pagination' => ['page' => $page, 'total_pages' => max(1, (int)ceil($total / $perPage)), 'total' => $total],
        ];
    }

    if ($group === 'users') {
        $limit = (int)($opts['limit'] ?? 10);
        $sql = "
            SELECT u.user_id, u.full_name, u.email,
                   COUNT(DISTINCT o.order_id) AS total_orders,
                   COALESCE(SUM(CASE WHEN o.status = 'completed' THEN o.total_amount ELSE 0 END), 0) AS total_spent,
                   SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
                   MAX(o.order_date) AS last_order_date
            FROM users u
            LEFT JOIN orders o ON u.user_id = o.user_id AND o.order_date BETWEEN :f AND :t
            WHERE u.role = 'customer'
            GROUP BY u.user_id, u.full_name, u.email
        ";
        $stmt = $conn->prepare($sql);
        $stmt->execute([':f' => $fromDt, ':t' => $toDt]);
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if ($sub === 'top_spenders') {
            usort($all, fn($a, $b) => $b['total_spent'] <=> $a['total_spent']);
        } elseif ($sub === 'most_cancelled') {
            usort($all, fn($a, $b) => $b['cancelled_orders'] <=> $a['cancelled_orders']);
        } else {
            usort($all, fn($a, $b) => $b['total_orders'] <=> $a['total_orders']);
        }
        if ($limit > 0) $all = array_slice($all, 0, $limit);

        $rows = [];
        foreach ($all as $idx => $r) {
            $tot = (int)$r['total_orders'];
            $can = (int)$r['cancelled_orders'];
            $rate = $tot > 0 ? round(($can / $tot) * 100, 1) . '%' : '0%';
            $rows[] = [
                $idx + 1,
                $r['full_name'],
                $r['email'],
                $tot,
                cs_stats_fmt_vnd($r['total_spent']),
                $can,
                $rate,
                $r['last_order_date'] ? date('d/m/Y', strtotime($r['last_order_date'])) : 'Chưa mua',
            ];
        }
        return [
            'title' => 'Thống kê thành viên',
            'range' => $range,
            'kpis'  => [
                ['label' => 'Số thành viên', 'value' => count($rows), 'tone' => 'blue', 'icon' => 'users'],
                ['label' => 'Tổng chi tiêu', 'value' => cs_stats_fmt_vnd(array_sum(array_column($all, 'total_spent'))), 'tone' => 'green', 'icon' => 'wallet'],
            ],
            'chart' => null,
            'table' => ['headers' => ['#', 'Họ tên', 'Email', 'Số đơn', 'Tổng chi tiêu', 'Đơn hủy', 'Tỷ lệ hủy', 'Mua gần nhất'], 'rows' => $rows],
        ];
    }

    if ($group === 'orders') {
        $statusFilter = $opts['status'] ?? '';
        $where = ["o.order_date BETWEEN :f AND :t"];
        $params = [':f' => $fromDt, ':t' => $toDt];
        if ($sub === 'pending') $statusFilter = 'pending';
        elseif ($sub === 'completed') $statusFilter = 'completed';
        elseif ($sub === 'cancelled') $statusFilter = 'cancelled';
        if ($statusFilter !== '') {
            $where[] = "o.status = :st";
            $params[':st'] = $statusFilter;
        }

        $q = $conn->prepare("
            SELECT o.order_id, o.order_date, o.total_amount, o.status,
                   COALESCE(u.full_name, o.shipping_name) AS customer_name,
                   COALESCE(p.payment_method, 'cod') AS payment_method
            FROM orders o
            LEFT JOIN users u ON o.user_id = u.user_id
            LEFT JOIN payments p ON o.order_id = p.order_id
            WHERE " . implode(' AND ', $where) . "
            ORDER BY o.order_date DESC
        ");
        $q->execute($params);
        $all = $q->fetchAll(PDO::FETCH_ASSOC);
        $total = count($all);
        $slice = array_slice($all, ($page - 1) * $perPage, $perPage);

        $rows = array_map(fn($r) => [
            '#' . $r['order_id'],
            date('d/m/Y H:i', strtotime($r['order_date'])),
            $r['customer_name'],
            cs_stats_fmt_vnd($r['total_amount']),
            strtoupper($r['payment_method']),
            $r['status'],
        ], $slice);

        return [
            'title' => 'Thống kê đơn hàng',
            'range' => $range,
            'kpis'  => [
                ['label' => 'Tổng đơn hàng', 'value' => $total, 'tone' => 'blue', 'icon' => 'shopping-bag'],
                ['label' => 'Tổng giá trị', 'value' => cs_stats_fmt_vnd(array_sum(array_column($all, 'total_amount'))), 'tone' => 'green', 'icon' => 'wallet'],
            ],
            'chart' => null,
            'table' => ['headers' => ['Mã đơn', 'Ngày đặt', 'Khách hàng', 'Tổng tiền', 'Thanh toán', 'Trạng thái'], 'rows' => $rows],
            'pagination' => ['page' => $page, 'total_pages' => max(1, (int)ceil($total / $perPage)), 'total' => $total],
        ];
    }

    if ($group === 'payments') {
        $extraWhere = '';
        if ($sub === 'cod') {
            $extraWhere = " AND payment_method = 'cod' ";
        } elseif ($sub === 'bank_qr') {
            $extraWhere = " AND payment_method = 'bank_qr' ";
        } elseif ($sub === 'paid') {
            $extraWhere = " AND payment_status = 'paid' ";
        } elseif ($sub === 'pending') {
            $extraWhere = " AND payment_status = 'pending' ";
        } elseif ($sub === 'expired_qr') {
            $extraWhere = " AND payment_status = 'pending' AND expires_at IS NOT NULL AND expires_at < NOW() ";
        }
        $q = $conn->prepare("
            SELECT payment_method,
                   COUNT(*) AS total_tx,
                   COALESCE(SUM(CASE WHEN payment_status = 'paid' THEN amount ELSE 0 END), 0) AS paid_amount,
                   SUM(CASE WHEN payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_cnt,
                   SUM(CASE WHEN payment_status = 'pending' THEN 1 ELSE 0 END) AS pending_cnt,
                   SUM(CASE WHEN payment_status = 'failed' THEN 1 ELSE 0 END) AS failed_cnt,
                   SUM(CASE WHEN payment_status = 'pending' AND expires_at IS NOT NULL AND expires_at < NOW() THEN 1 ELSE 0 END) AS expired_cnt
            FROM payments
            WHERE created_at BETWEEN :f AND :t $extraWhere
            GROUP BY payment_method
        ");
        $q->execute([':f' => $fromDt, ':t' => $toDt]);
        $all = $q->fetchAll(PDO::FETCH_ASSOC);

        $isCodOnly = ($sub === 'cod');
        $rows = array_map(function ($r) use ($isCodOnly) {
            $base = [
                $r['payment_method'] === 'bank_qr' ? 'Chuyển khoản QR' : 'COD',
                (int)$r['total_tx'],
                cs_stats_fmt_vnd($r['paid_amount']),
                (int)$r['paid_cnt'],
                (int)$r['pending_cnt'],
                (int)$r['failed_cnt'],
            ];
            if (!$isCodOnly) {
                $base[] = (int)$r['expired_cnt'];
            }
            return $base;
        }, $all);

        $kpis = [
            ['label' => 'Tổng giao dịch', 'value' => array_sum(array_column($all, 'total_tx')), 'tone' => 'blue', 'icon' => 'credit-card'],
            ['label' => 'Đã thanh toán', 'value' => cs_stats_fmt_vnd(array_sum(array_column($all, 'paid_amount'))), 'tone' => 'green', 'icon' => 'check-circle-2'],
        ];
        if (!$isCodOnly) {
            $kpis[] = ['label' => 'QR hết hạn', 'value' => array_sum(array_column($all, 'expired_cnt')), 'tone' => 'red', 'icon' => 'alert-circle'];
        }
        $headers = ['Phương thức', 'Số GD', 'Tiền đã thu', 'Thành công', 'Đang chờ', 'Thất bại'];
        if (!$isCodOnly) {
            $headers[] = 'QR hết hạn';
        }

        return [
            'title' => 'Thống kê thanh toán',
            'range' => $range,
            'kpis'  => $kpis,
            'chart' => [
                'type' => 'bar',
                'title' => 'Tiền đã thu theo phương thức',
                'labels' => array_map(fn($r) => $r['payment_method'] === 'bank_qr' ? 'Chuyển khoản QR' : 'COD', $all),
                'datasets' => [['label' => 'Tiền đã thu (đ)', 'data' => array_map(fn($r) => (float)$r['paid_amount'], $all)]],
            ],
            'table' => ['headers' => $headers, 'rows' => $rows],
        ];
    }

    return ['title' => 'Thống kê', 'range' => $range, 'kpis' => [], 'chart' => null, 'table' => null];
}
