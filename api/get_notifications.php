<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'count' => 0, 'notifications' => []]);
    exit;
}

ensureLengthStockSchema($conn);

$role = strtolower(trim((string)($_SESSION['user']['role'] ?? '')));
$userId = (int)($_SESSION['user']['id'] ?? 0);
$isAdmin = ($role === 'admin');
$isSales = ($role === 'sales');
$isInventory = in_array($role, ['inventory', 'inventory_manager'], true);

$conn->query("
    CREATE TABLE IF NOT EXISTS notification_states (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        user_id INTEGER NOT NULL,
        notif_key TEXT NOT NULL,
        is_read INTEGER DEFAULT 0,
        is_dismissed INTEGER DEFAULT 0,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        UNIQUE(user_id, notif_key)
    )
");

$stateMap = [];
$stRes = $conn->query("SELECT notif_key, is_read, is_dismissed FROM notification_states WHERE user_id = $userId");
if ($stRes) {
    while ($st = $stRes->fetch_assoc()) {
        $stateMap[$st['notif_key']] = [
            'is_read' => ((int)$st['is_read'] === 1),
            'is_dismissed' => ((int)$st['is_dismissed'] === 1),
        ];
    }
}

$notifications = [];
$today = date('Y-m-d');

// 1. Pending Purchase Approvals (Admin + Inventory)
if ($isAdmin || $isInventory) {
    $purRes = $conn->query("
        SELECT id, COALESCE(NULLIF(invoice_number, ''), invoice_no, 'PINV-' || id) AS inv_no,
               COALESCE(NULLIF(supplier_name, ''), party_name, 'Supplier') AS supplier,
               created_at
        FROM purchase_invoices
        WHERE LOWER(COALESCE(approval_status, '')) IN ('pending', 'pending_approval')
        ORDER BY id DESC
        LIMIT 8
    ");
    if ($purRes) {
        while ($row = $purRes->fetch_assoc()) {
            $notifications[] = [
                'key'     => 'purchase_approval_' . (int)$row['id'],
                'type'    => 'purchase_approval',
                'icon'    => 'fa-clipboard-check',
                'color'   => '#d97706',
                'bg'      => '#fef3c7',
                'title'   => $isAdmin ? 'Purchase Waiting Approval' : 'Purchase Pending Admin Approval',
                'message' => "{$row['inv_no']} ({$row['supplier']}) is waiting for approval.",
                'url'     => $isAdmin ? 'purchases/purchase_approvals.php' : 'purchases/purchase_entry.php',
                'time'    => $row['created_at'] ? date('d M', strtotime($row['created_at'])) : 'Pending',
            ];
        }
    }
}

// 2. Recent Approved / Rejected Purchases (Inventory)
if ($isInventory) {
    $histRes = $conn->query("
        SELECT id, COALESCE(NULLIF(invoice_number, ''), invoice_no, 'PINV-' || id) AS inv_no,
               COALESCE(NULLIF(supplier_name, ''), party_name, 'Supplier') AS supplier,
               LOWER(approval_status) AS ap_status, created_at
        FROM purchase_invoices
        WHERE LOWER(COALESCE(approval_status, '')) IN ('approved', 'rejected')
        ORDER BY id DESC
        LIMIT 3
    ");
    if ($histRes) {
        while ($row = $histRes->fetch_assoc()) {
            $isApp = ($row['ap_status'] === 'approved');
            $notifications[] = [
                'key'     => 'purchase_status_' . (int)$row['id'] . '_' . $row['ap_status'],
                'type'    => 'purchase_status',
                'icon'    => $isApp ? 'fa-check-circle' : 'fa-times-circle',
                'color'   => $isApp ? '#059669' : '#dc2626',
                'bg'      => $isApp ? '#dcfce7' : '#fee2e2',
                'title'   => $isApp ? 'Purchase Approved' : 'Purchase Rejected',
                'message' => "{$row['inv_no']} ({$row['supplier']}) was {$row['ap_status']}.",
                'url'     => 'purchases/purchase_entry.php',
                'time'    => $row['created_at'] ? date('d M', strtotime($row['created_at'])) : '',
            ];
        }
    }
}

// 3. Low Stock / Below Threshold Alert (Admin + Inventory)
if ($isAdmin || $isInventory) {
    $lowRes = $conn->query("SELECT COUNT(*) AS cnt FROM products WHERE COALESCE(quantity, 0) <= COALESCE(stock_threshold, 50)");
    $lowCnt = $lowRes ? (int)($lowRes->fetch_assoc()['cnt'] ?? 0) : 0;
    if ($lowCnt > 0) {
        $notifications[] = [
            'key'     => 'low_stock_alert',
            'type'    => 'low_stock',
            'icon'    => 'fa-exclamation-triangle',
            'color'   => '#dc2626',
            'bg'      => '#fee2e2',
            'title'   => 'Low Stock Alert',
            'message' => "$lowCnt product(s) are at or below their minimum stock threshold.",
            'url'     => 'inventory/stock_list.php',
            'time'    => 'Live',
        ];
    }
}

// 4. Quotation Price Updated Alerts (Admin + Sales)
if ($isAdmin || $isSales) {
    $qpRes = $conn->query("
        SELECT q.id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name,
               COUNT(*) AS changed_cnt
        FROM quotations q
        INNER JOIN quotation_items qi ON qi.quotation_id = q.id
        INNER JOIN products p ON p.product_id = qi.product_id
        LEFT JOIN product_length_stock pls ON pls.product_id = qi.product_id AND pls.length_label = qi.length_label AND qi.length_label != ''
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(q.status, 'draft')) != 'converted'
          AND ABS(COALESCE(NULLIF(pls.rate, 0), p.rate, 0) - COALESCE(qi.base_price, qi.rate, 0)) > 0.01
        GROUP BY q.id, q.quotation_number, c.name
        ORDER BY q.id DESC
        LIMIT 8
    ");
    if ($qpRes) {
        while ($row = $qpRes->fetch_assoc()) {
            $cust = $row['customer_name'] ?: 'Customer';
            $cnt = (int)$row['changed_cnt'];
            $notifications[] = [
                'key'     => 'price_updated_' . (int)$row['id'] . '_' . $cnt,
                'type'    => 'price_updated',
                'icon'    => 'fa-tag',
                'color'   => '#b45309',
                'bg'      => '#fef3c7',
                'title'   => 'Quotation Price Updated',
                'message' => "{$row['q_num']} ({$cust}) has $cnt item(s) with updated product prices.",
                'url'     => 'quotations/quotation_view.php?id=' . (int)$row['id'],
                'time'    => 'Action Needed',
            ];
        }
    }

    // 5. Quotation Follow-Ups Due Today or Overdue (Admin + Sales)
    $fuRes = $conn->query("
        SELECT q.id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, qf.followup_date
        FROM quotation_followups qf
        INNER JOIN quotations q ON q.id = qf.quotation_id
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(qf.status, 'pending')) = 'pending'
          AND LOWER(COALESCE(q.status, 'draft')) != 'converted'
          AND qf.followup_date <= '$today'
        ORDER BY qf.followup_date ASC
        LIMIT 5
    ");
    if ($fuRes) {
        while ($row = $fuRes->fetch_assoc()) {
            $cust = $row['customer_name'] ?: 'Customer';
            $notifications[] = [
                'key'     => 'followup_due_' . (int)$row['id'] . '_' . $row['followup_date'],
                'type'    => 'followup_due',
                'icon'    => 'fa-bell',
                'color'   => '#1e5aa8',
                'bg'      => '#dbeafe',
                'title'   => 'Follow-Up Due',
                'message' => "Follow-up due for {$row['q_num']} ({$cust}).",
                'url'     => 'quotations/quotation_view.php?id=' . (int)$row['id'],
                'time'    => $row['followup_date'],
            ];
        }
    }

    // 6. Unpaid Invoices (Admin + Sales)
    $invRes = $conn->query("
        SELECT i.id, COALESCE(NULLIF(i.invoice_number, ''), 'INV-' || i.id) AS inv_num,
               c.name AS customer_name, COALESCE(i.grand_total, i.total_amount, 0) AS amt, i.due_date
        FROM sales_invoices i
        LEFT JOIN customers c ON c.id = i.customer_id
        WHERE LOWER(COALESCE(i.payment_status, 'unpaid')) != 'paid'
        ORDER BY i.id DESC
        LIMIT 5
    ");
    if ($invRes) {
        while ($row = $invRes->fetch_assoc()) {
            $cust = $row['customer_name'] ?: 'Customer';
            $amtFmt = number_format((float)$row['amt'], 2);
            $notifications[] = [
                'key'     => 'unpaid_invoice_' . (int)$row['id'],
                'type'    => 'unpaid_invoice',
                'icon'    => 'fa-file-invoice-dollar',
                'color'   => '#7c3aed',
                'bg'      => '#ede9fe',
                'title'   => 'Pending Invoice Payment',
                'message' => "{$row['inv_num']} ({$cust}) — ₹{$amtFmt} unpaid.",
                'url'     => 'invoices/invoice_view.php?id=' . (int)$row['id'],
                'time'    => $row['due_date'] ?: 'Unpaid',
            ];
        }
    }
}

$visibleNotifications = [];
$unreadCount = 0;
foreach ($notifications as $n) {
    $k = $n['key'] ?? '';
    if (!empty($stateMap[$k]['is_dismissed'])) {
        continue;
    }
    $isRead = !empty($stateMap[$k]['is_read']);
    if (!$isRead) {
        $unreadCount++;
    }
    $n['is_read'] = $isRead;
    $visibleNotifications[] = $n;
}

echo json_encode([
    'status' => 'success',
    'count' => count($visibleNotifications),
    'unread_count' => $unreadCount,
    'notifications' => $visibleNotifications,
]);
