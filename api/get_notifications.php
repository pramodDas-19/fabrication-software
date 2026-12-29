<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'count' => 0, 'notifications' => []]);
    exit;
}

ensureLengthStockSchema($conn);
ensureErpEnhancementTables($conn);

$role = strtolower(trim((string)($_SESSION['user']['role'] ?? '')));
$userId = (int)($_SESSION['user']['id'] ?? 0);
$isAdmin = ($role === 'admin');
$isManager = ($role === 'manager');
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

function parseUtcTs(?string $dt): int {
    if (empty($dt)) return 0;
    try {
        $d = new DateTime(trim($dt), new DateTimeZone('UTC'));
        $ts = $d->getTimestamp();
        // Guard against legacy rows where local IST was stored without timezone
        if ($ts > time() + 60) {
            $ts -= 19800;
        }
        return $ts;
    } catch (Throwable $e) {
        return (int)strtotime($dt);
    }
}

function fmtNotifTime(?string $dt, int $fallbackTs = 0): string {
    $ts = $dt ? parseUtcTs($dt) : $fallbackTs;
    if ($ts <= 0) return '—';
    $diff = time() - $ts;
    $d = new DateTime('@' . $ts);
    $d->setTimezone(new DateTimeZone('Asia/Kolkata'));
    $clock = $d->format('h:i A');
    if ($diff >= 0 && $diff < 60) {
        return "Just now · $clock";
    }
    if ($diff >= 60 && $diff < 3600) {
        $mins = (int)floor($diff / 60);
        return "{$mins}m ago · $clock";
    }
    return $d->format('d M, h:i A');
}

function fmtLocalIstTime(?string $dt): string {
    if (empty($dt)) return '—';
    $ts = strtotime(trim($dt));
    if (!$ts || $ts <= 0) return '—';
    return fmtNotifTime(null, $ts);
}

// 0. Centralized Approval Center Requests (Admin: Pending | Submitter: Approved/Rejected)
require_once __DIR__ . '/../src/config/approval_challan_helper.php';
ensureApprovalAndChallanSchema($conn);
if ($isAdmin) {
    $aprRes = @$conn->query("SELECT id, request_number, request_type, module, requested_by_name, created_at FROM approval_requests WHERE status = 'Pending' ORDER BY id DESC LIMIT 15");
    if ($aprRes) {
        while ($ar = $aprRes->fetch_assoc()) {
            $ts = strtotime((string)$ar['created_at']) ?: time();
            $notifications[] = [
                'key'     => 'apr_pending_' . (int)$ar['id'],
                'type'    => 'approvals',
                'icon'    => 'fa-check-double',
                'color'   => '#dc2626',
                'bg'      => '#fee2e2',
                'title'   => "Approval Needed: {$ar['request_number']}",
                'message' => "{$ar['request_type']} ({$ar['module']}) by {$ar['requested_by_name']}",
                'url'     => 'approvals/approval_center.php',
                'time'    => fmtLocalIstTime((string)$ar['created_at']),
                'sort_ts' => $ts,
            ];
        }
    }
} elseif ($userId > 0) {
    $myAprRes = @$conn->query("SELECT id, request_number, request_type, module, status, admin_comments, reviewed_at, created_at FROM approval_requests WHERE requested_by = $userId AND status IN ('Approved', 'Rejected') ORDER BY id DESC LIMIT 10");
    if ($myAprRes) {
        while ($ar = $myAprRes->fetch_assoc()) {
            $st = (string)$ar['status'];
            $dtStr = !empty($ar['reviewed_at']) ? (string)$ar['reviewed_at'] : (string)$ar['created_at'];
            $ts = strtotime($dtStr) ?: time();
            $commentPart = !empty($ar['admin_comments']) ? " · {$ar['admin_comments']}" : '';
            $notifications[] = [
                'key'     => 'apr_decided_' . (int)$ar['id'] . '_' . strtolower($st),
                'type'    => 'approvals',
                'icon'    => $st === 'Approved' ? 'fa-check-circle' : 'fa-times-circle',
                'color'   => $st === 'Approved' ? '#16a34a' : '#dc2626',
                'bg'      => $st === 'Approved' ? '#dcfce7' : '#fee2e2',
                'title'   => "Request {$ar['request_number']} $st",
                'message' => "{$ar['request_type']} ({$ar['module']})$commentPart",
                'url'     => 'notifications/notifications.php',
                'time'    => fmtLocalIstTime($dtStr),
                'sort_ts' => $ts,
            ];
        }
    }
}

// 0b. Pending Remaining Delivery Challans (Admin, Manager, Sales, Inventory)
$dcRes = @$conn->query("
    SELECT dc.id, dc.challan_number, dc.invoice_id, dc.created_at, i.invoice_number,
           COALESCE(c.name, 'Customer') AS customer_name
    FROM delivery_challans dc
    INNER JOIN sales_invoices i ON i.id = dc.invoice_id
    LEFT JOIN customers c ON c.id = dc.customer_id
    WHERE LOWER(COALESCE(dc.delivery_status, '')) = 'pending'
    ORDER BY dc.id DESC LIMIT 10
");
if ($dcRes) {
    while ($dc = $dcRes->fetch_assoc()) {
        $ts = strtotime((string)$dc['created_at']) ?: time();
        $notifications[] = [
            'key'     => 'challan_pending_' . (int)$dc['id'],
            'type'    => 'challans',
            'icon'    => 'fa-truck',
            'color'   => '#d97706',
            'bg'      => '#fef3c7',
            'title'   => "Pending Challan: {$dc['challan_number']}",
            'message' => "Remaining material for {$dc['invoice_number']} ({$dc['customer_name']})",
            'url'     => 'invoices/invoice_view.php?id=' . (int)$dc['invoice_id'],
            'time'    => fmtLocalIstTime((string)$dc['created_at']),
            'sort_ts' => $ts,
        ];
    }
}

// 1. Pending Purchase Approvals (Admin + Inventory + Manager)
if ($isAdmin || $isInventory || $isManager) {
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
                'time'    => fmtNotifTime($row['created_at'] ?? null),
                'sort_ts' => parseUtcTs($row['created_at'] ?? null),
            ];
        }
    }
}

// 2. Recent Approved / Rejected Purchases (Inventory + Manager)
if ($isInventory || $isManager) {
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
                'time'    => fmtNotifTime($row['created_at'] ?? null),
                'sort_ts' => parseUtcTs($row['created_at'] ?? null),
            ];
        }
    }
}

// 3. Low Stock / Below Threshold Alert + Location-Wise Restocking Alerts (Admin + Inventory + Manager)
if ($isAdmin || $isInventory || $isManager) {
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
            'time'    => 'Summary',
            'sort_ts' => 1,
        ];
    }

    // Location-wise restocking notifications
    $locLowRes = $conn->query("
        SELECT pl.location_code, p.product_id, p.product_name,
               COALESCE(SUM(pl.quantity), 0) AS loc_qty,
               COALESCE(p.stock_threshold, 50) AS min_thresh,
               MAX(pl.updated_at) AS last_upd
        FROM product_locations pl
        INNER JOIN products p ON p.product_id = pl.product_id
        WHERE pl.location_code IS NOT NULL AND pl.location_code != ''
        GROUP BY UPPER(pl.location_code), p.product_id, p.product_name, p.stock_threshold
        HAVING loc_qty <= min_thresh
        ORDER BY last_upd DESC, loc_qty ASC
        LIMIT 6
    ");
    if ($locLowRes) {
        while ($lr = $locLowRes->fetch_assoc()) {
            $lCode = strtoupper($lr['location_code']);
            $notifications[] = [
                'key'     => 'loc_restock_' . $lr['product_id'] . '_' . $lCode,
                'type'    => 'low_stock',
                'icon'    => 'fa-map-marker-alt',
                'color'   => '#b91c1c',
                'bg'      => '#fee2e2',
                'title'   => "Restock: {$lr['product_name']}",
                'message' => "Location {$lCode} — Available: {$lr['loc_qty']} (Min Threshold: {$lr['min_thresh']}). Restocking Required.",
                'url'     => 'inventory/warehouse_locations.php',
                'time'    => fmtNotifTime($lr['last_upd'] ?? null) . ' · ' . $lCode,
                'sort_ts' => parseUtcTs($lr['last_upd'] ?? null),
            ];
        }
    }

    // 3b. Out-of-Stock Critical Alert (only products that previously had stock movements)
    $oosRes = $conn->query("
        SELECT p.product_id, p.product_name, MAX(sl.created_at) AS last_mov
        FROM products p
        INNER JOIN stock_logs sl ON sl.product_id = p.product_id
        WHERE COALESCE(p.quantity, 0) <= 0
        GROUP BY p.product_id, p.product_name
        ORDER BY last_mov DESC
        LIMIT 6
    ");
    if ($oosRes) {
        while ($or = $oosRes->fetch_assoc()) {
            $notifications[] = [
                'key'     => 'out_of_stock_' . (int)$or['product_id'],
                'type'    => 'out_of_stock',
                'icon'    => 'fa-ban',
                'color'   => '#991b1b',
                'bg'      => '#fecaca',
                'title'   => 'Out of Stock (0 Qty)',
                'message' => "{$or['product_name']} is completely out of stock.",
                'url'     => 'inventory/stock_list.php',
                'time'    => fmtNotifTime($or['last_mov'] ?? null) . ' · Urgent',
                'sort_ts' => parseUtcTs($or['last_mov'] ?? null),
            ];
        }
    }

    // 3c. Location Over-Capacity Alert (Qty > Capacity)
    $overCapRes = $conn->query("
        SELECT pl.location_code, p.product_id, p.product_name,
               COALESCE(SUM(pl.quantity), 0) AS loc_qty,
               COALESCE(MAX(pl.capacity), 0) AS loc_cap,
               MAX(pl.updated_at) AS last_upd
        FROM product_locations pl
        INNER JOIN products p ON p.product_id = pl.product_id
        WHERE pl.location_code IS NOT NULL AND pl.location_code != ''
        GROUP BY UPPER(pl.location_code), p.product_id, p.product_name
        HAVING loc_cap > 0 AND loc_qty > loc_cap
        ORDER BY (loc_qty - loc_cap) DESC
        LIMIT 5
    ");
    if ($overCapRes) {
        while ($oc = $overCapRes->fetch_assoc()) {
            $lc = strtoupper($oc['location_code']);
            $notifications[] = [
                'key'     => 'loc_overcap_' . (int)$oc['product_id'] . '_' . $lc,
                'type'    => 'over_capacity',
                'icon'    => 'fa-boxes',
                'color'   => '#b45309',
                'bg'      => '#fef3c7',
                'title'   => "Over Capacity: {$lc}",
                'message' => "{$oc['product_name']} has {$oc['loc_qty']} units (Capacity: {$oc['loc_cap']}).",
                'url'     => 'inventory/warehouse_locations.php',
                'time'    => fmtNotifTime($oc['last_upd'] ?? null) . ' · ' . $lc,
                'sort_ts' => parseUtcTs($oc['last_upd'] ?? null),
            ];
        }
    }

    // 3d. New Cut-Piece Added to Yard (last 48 hrs UTC)
    $since48 = gmdate('Y-m-d H:i:s', strtotime('-48 hours'));
    $cpRes = $conn->query("
        SELECT cp.id, p.product_name, cp.remaining_length, COALESCE(NULLIF(cp.location_code, ''), 'CUT-PIECE') AS loc, cp.created_at
        FROM cut_pieces cp
        INNER JOIN products p ON p.product_id = cp.product_id
        WHERE cp.created_at >= '$since48'
        ORDER BY cp.id DESC
        LIMIT 5
    ");
    if ($cpRes) {
        while ($cp = $cpRes->fetch_assoc()) {
            $notifications[] = [
                'key'     => 'new_cutpiece_' . (int)$cp['id'],
                'type'    => 'cut_piece',
                'icon'    => 'fa-cut',
                'color'   => '#0369a1',
                'bg'      => '#e0f2fe',
                'title'   => 'New Cut-Piece in Yard',
                'message' => "{$cp['product_name']} ({$cp['remaining_length']}m) transferred to {$cp['loc']}.",
                'url'     => 'inventory/cut_pieces.php',
                'time'    => fmtNotifTime($cp['created_at'] ?? null),
                'sort_ts' => parseUtcTs($cp['created_at'] ?? null),
            ];
        }
    }

    // 3e. Sales Return Processed (last 48 hrs UTC)
    $retNotifRes = $conn->query("
        SELECT r.id, r.return_number, r.created_at, i.invoice_number, COUNT(ri.id) AS item_cnt
        FROM invoice_returns r
        LEFT JOIN sales_invoices i ON i.id = r.invoice_id
        LEFT JOIN invoice_return_items ri ON ri.return_id = r.id
        WHERE r.created_at >= '$since48'
        GROUP BY r.id, r.return_number, r.created_at, i.invoice_number
        ORDER BY r.id DESC
        LIMIT 5
    ");
    if ($retNotifRes) {
        while ($rn = $retNotifRes->fetch_assoc()) {
            $notifications[] = [
                'key'     => 'sales_return_' . (int)$rn['id'],
                'type'    => 'sales_return',
                'icon'    => 'fa-undo',
                'color'   => '#047857',
                'bg'      => '#d1fae5',
                'title'   => 'Sales Return Processed',
                'message' => "{$rn['return_number']} ({$rn['invoice_number']}) — {$rn['item_cnt']} item(s) returned to warehouse.",
                'url'     => 'invoices/invoice_return.php',
                'time'    => fmtNotifTime($rn['created_at'] ?? null),
                'sort_ts' => parseUtcTs($rn['created_at'] ?? null),
            ];
        }
    }
}

// 4. Quotation Price Updated Alerts (Admin + Sales)
if ($isAdmin || $isSales) {
    require_once __DIR__ . '/../src/config/length_stock_helper.php';
    $qpRes = $conn->query("
        SELECT q.id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, q.created_at
        FROM quotations q
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(q.status, 'draft')) != 'converted'
        ORDER BY q.id DESC
    ");
    if ($qpRes) {
        $alertShown = 0;
        while ($row = $qpRes->fetch_assoc()) {
            $changedItems = getQuotationPriceChangedItems($conn, (int)$row['id']);
            $cnt = count($changedItems);
            if ($cnt <= 0) {
                continue;
            }
            $cust = $row['customer_name'] ?: 'Customer';
            $notifications[] = [
                'key'     => 'price_updated_' . (int)$row['id'] . '_' . $cnt,
                'type'    => 'price_updated',
                'icon'    => 'fa-tag',
                'color'   => '#b45309',
                'bg'      => '#fef3c7',
                'title'   => 'Quotation Price Updated',
                'message' => "{$row['q_num']} ({$cust}) has $cnt item(s) with updated product prices.",
                'url'     => 'quotations/quotation_view.php?id=' . (int)$row['id'],
                'time'    => fmtNotifTime($row['created_at'] ?? null) . ' · Action Needed',
                'sort_ts' => parseUtcTs($row['created_at'] ?? null),
            ];
            $alertShown++;
            if ($alertShown >= 8) {
                break;
            }
        }
    }

    // 5. Quotation Follow-Ups (Today, Overdue & Upcoming within 2 days) (Admin + Sales)
    $upcomingLimit = date('Y-m-d', strtotime('+2 days'));
    $fuRes = $conn->query("
        SELECT qf.id AS fu_id, q.id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, qf.followup_date, COALESCE(qf.status, 'Pending') AS fu_status
        FROM quotation_followups qf
        INNER JOIN quotations q ON q.id = qf.quotation_id
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(qf.status, 'pending')) NOT IN ('converted', 'not interested')
          AND LOWER(COALESCE(q.status, 'draft')) != 'converted'
          AND qf.followup_date <= '$upcomingLimit'
        ORDER BY qf.followup_date ASC
        LIMIT 8
    ");
    if ($fuRes) {
        while ($row = $fuRes->fetch_assoc()) {
            $cust = $row['customer_name'] ?: 'Customer';
            $fd = substr((string)$row['followup_date'], 0, 10);
            $isOverdue = ($fd < $today);
            $isToday   = ($fd === $today);
            $title = $isOverdue ? 'Overdue Follow-Up' : ($isToday ? "Today's Follow-Up" : 'Upcoming Follow-Up');
            $notifications[] = [
                'key'     => 'followup_due_' . (int)$row['fu_id'] . '_' . $fd,
                'type'    => 'followup_due',
                'icon'    => 'fa-bell',
                'color'   => $isOverdue ? '#dc2626' : ($isToday ? '#d97706' : '#1e5aa8'),
                'bg'      => $isOverdue ? '#fee2e2' : ($isToday ? '#fef3c7' : '#dbeafe'),
                'title'   => $title,
                'message' => "{$row['q_num']} ({$cust}) — Scheduled: {$fd}",
                'url'     => 'followups/followup_list.php?filter=' . ($isOverdue ? 'overdue' : ($isToday ? 'today' : 'upcoming')),
                'time'    => date('d M', strtotime($fd)) . ($isOverdue ? ' · Overdue' : ($isToday ? ' · Today' : ' · Upcoming')),
                'sort_ts' => min(time(), (int)strtotime($fd . ' 09:00:00')),
            ];
        }
    }

    // 5b. Follow-Up Date / Status Updated (last 48 hrs UTC)
    $since48F = gmdate('Y-m-d H:i:s', strtotime('-48 hours'));
    $fuhRes = $conn->query("
        SELECT fh.id, fh.quotation_id, fh.user_name, fh.new_status, fh.new_date, fh.created_at,
               COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num
        FROM followup_history fh
        INNER JOIN quotations q ON q.id = fh.quotation_id
        WHERE fh.created_at >= '$since48F'
        ORDER BY fh.id DESC
        LIMIT 5
    ");
    if ($fuhRes) {
        while ($fh = $fuhRes->fetch_assoc()) {
            $notifications[] = [
                'key'     => 'fu_updated_' . (int)$fh['id'],
                'type'    => 'followup_updated',
                'icon'    => 'fa-calendar-check',
                'color'   => '#0369a1',
                'bg'      => '#e0f2fe',
                'title'   => 'Follow-Up Updated',
                'message' => "{$fh['q_num']} updated to {$fh['new_status']} (Next: {$fh['new_date']}) by {$fh['user_name']}.",
                'url'     => 'followups/followup_list.php',
                'time'    => fmtNotifTime($fh['created_at'] ?? null),
                'sort_ts' => parseUtcTs($fh['created_at'] ?? null),
            ];
        }
    }

    // 5c. Hot Leads (Interested / Negotiation)
    $hotRes = $conn->query("
        SELECT qf.id AS fu_id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, qf.status, q.grand_total, q.created_at
        FROM quotation_followups qf
        INNER JOIN quotations q ON q.id = qf.quotation_id
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(qf.status, '')) IN ('interested', 'negotiation')
          AND LOWER(COALESCE(q.status, 'draft')) != 'converted'
        ORDER BY qf.id DESC
        LIMIT 5
    ");
    if ($hotRes) {
        while ($hr = $hotRes->fetch_assoc()) {
            $cust = $hr['customer_name'] ?: 'Customer';
            $amt = number_format((float)$hr['grand_total'], 2);
            $notifications[] = [
                'key'     => 'hot_lead_' . (int)$hr['fu_id'] . '_' . strtolower($hr['status']),
                'type'    => 'hot_lead',
                'icon'    => 'fa-fire',
                'color'   => '#ea580c',
                'bg'      => '#ffedd5',
                'title'   => "Hot Lead ({$hr['status']})",
                'message' => "{$hr['q_num']} ({$cust}) — ₹{$amt} ready to close.",
                'url'     => 'followups/followup_list.php',
                'time'    => fmtNotifTime($hr['created_at'] ?? null),
                'sort_ts' => parseUtcTs($hr['created_at'] ?? null),
            ];
        }
    }

    // 5d. Quotation Validity Expired (> 2 Days old, unconverted)
    $twoDaysAgo = date('Y-m-d', strtotime('-2 days'));
    $expRes = $conn->query("
        SELECT q.id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, q.created_at
        FROM quotations q
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(q.status, 'draft')) != 'converted'
          AND DATE(q.created_at) <= '$twoDaysAgo'
        ORDER BY q.id DESC
        LIMIT 5
    ");
    if ($expRes) {
        while ($ex = $expRes->fetch_assoc()) {
            $cust = $ex['customer_name'] ?: 'Customer';
            $notifications[] = [
                'key'     => 'quote_expired_' . (int)$ex['id'],
                'type'    => 'quote_expired',
                'icon'    => 'fa-hourglass-end',
                'color'   => '#9a3412',
                'bg'      => '#ffedd5',
                'title'   => 'Quotation Validity Expired',
                'message' => "{$ex['q_num']} ({$cust}) is over 2 days old — re-verify steel rates.",
                'url'     => 'quotations/quotation_view.php?id=' . (int)$ex['id'],
                'time'    => fmtNotifTime($ex['created_at'] ?? null),
                'sort_ts' => parseUtcTs($ex['created_at'] ?? null),
            ];
        }
    }

    // 5e. Stale / Uncontacted Quotations (> 2 days old with Pending status & no history)
    $staleRes = $conn->query("
        SELECT qf.id AS fu_id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, q.created_at
        FROM quotation_followups qf
        INNER JOIN quotations q ON q.id = qf.quotation_id
        LEFT JOIN customers c ON c.id = q.customer_id
        LEFT JOIN followup_history fh ON fh.followup_id = qf.id
        WHERE LOWER(COALESCE(qf.status, 'pending')) = 'pending'
          AND LOWER(COALESCE(q.status, 'draft')) != 'converted'
          AND DATE(q.created_at) <= '$twoDaysAgo'
          AND fh.id IS NULL
        ORDER BY q.id DESC
        LIMIT 5
    ");
    if ($staleRes) {
        while ($sr = $staleRes->fetch_assoc()) {
            $cust = $sr['customer_name'] ?: 'Customer';
            $notifications[] = [
                'key'     => 'stale_quote_' . (int)$sr['fu_id'],
                'type'    => 'stale_quote',
                'icon'    => 'fa-user-clock',
                'color'   => '#6d28d9',
                'bg'      => '#ede9fe',
                'title'   => 'Uncontacted Quotation',
                'message' => "{$sr['q_num']} ({$cust}) has no follow-up action yet.",
                'url'     => 'followups/followup_list.php',
                'time'    => fmtNotifTime($sr['created_at'] ?? null),
                'sort_ts' => parseUtcTs($sr['created_at'] ?? null),
            ];
        }
    }

    // 6. Overdue & Unpaid Invoices + Pending Dispatch (Admin + Sales)
    $invRes = $conn->query("
        SELECT i.id, COALESCE(NULLIF(i.invoice_number, ''), 'INV-' || i.id) AS inv_num,
               c.name AS customer_name, COALESCE(i.grand_total, i.total_amount, 0) AS amt,
               i.due_date, i.created_at, LOWER(COALESCE(i.delivery_status, 'pending')) AS deliv_st
        FROM sales_invoices i
        LEFT JOIN customers c ON c.id = i.customer_id
        WHERE LOWER(COALESCE(i.payment_status, 'unpaid')) != 'paid'
        ORDER BY i.id DESC
        LIMIT 6
    ");
    if ($invRes) {
        while ($row = $invRes->fetch_assoc()) {
            $cust = $row['customer_name'] ?: 'Customer';
            $amtFmt = number_format((float)$row['amt'], 2);
            $isOverdueInv = (!empty($row['due_date']) && substr((string)$row['due_date'], 0, 10) < $today);
            $timeStr = fmtNotifTime($row['created_at'] ?? null);
            if (!empty($row['due_date'])) {
                $timeStr .= ' · Due ' . $row['due_date'];
            }
            $notifications[] = [
                'key'     => ($isOverdueInv ? 'overdue_inv_' : 'unpaid_invoice_') . (int)$row['id'],
                'type'    => $isOverdueInv ? 'overdue_invoice' : 'unpaid_invoice',
                'icon'    => 'fa-file-invoice-dollar',
                'color'   => $isOverdueInv ? '#dc2626' : '#7c3aed',
                'bg'      => $isOverdueInv ? '#fee2e2' : '#ede9fe',
                'title'   => $isOverdueInv ? 'Overdue Invoice Payment' : 'Pending Invoice Payment',
                'message' => "{$row['inv_num']} ({$cust}) — ₹{$amtFmt} unpaid.",
                'url'     => 'invoices/invoice_view.php?id=' . (int)$row['id'],
                'time'    => $timeStr,
                'sort_ts' => parseUtcTs($row['created_at'] ?? null),
            ];
        }
    }

    // 6b. Pending Delivery / Dispatch
    $delivRes = $conn->query("
        SELECT i.id, COALESCE(NULLIF(i.invoice_number, ''), 'INV-' || i.id) AS inv_num,
               c.name AS customer_name, i.created_at
        FROM sales_invoices i
        LEFT JOIN customers c ON c.id = i.customer_id
        WHERE LOWER(COALESCE(i.delivery_status, 'pending')) = 'pending'
        ORDER BY i.id DESC
        LIMIT 5
    ");
    if ($delivRes) {
        while ($dr = $delivRes->fetch_assoc()) {
            $cust = $dr['customer_name'] ?: 'Customer';
            $notifications[] = [
                'key'     => 'pending_deliv_' . (int)$dr['id'],
                'type'    => 'pending_delivery',
                'icon'    => 'fa-truck',
                'color'   => '#0284c7',
                'bg'      => '#e0f2fe',
                'title'   => 'Pending Dispatch / Delivery',
                'message' => "{$dr['inv_num']} ({$cust}) is awaiting delivery.",
                'url'     => 'invoices/invoice_view.php?id=' . (int)$dr['id'],
                'time'    => fmtNotifTime($dr['created_at'] ?? null),
                'sort_ts' => parseUtcTs($dr['created_at'] ?? null),
            ];
        }
    }
}

// 7. Admin-Only: Quotation Conversions & Critical Activity Logs (last 24 hrs UTC)
if ($isAdmin) {
    $since24 = gmdate('Y-m-d H:i:s', strtotime('-24 hours'));
    $convRes = $conn->query("
        SELECT q.id, COALESCE(NULLIF(q.quotation_number, ''), 'QTN-' || q.id) AS q_num,
               c.name AS customer_name, q.grand_total, q.created_at
        FROM quotations q
        LEFT JOIN customers c ON c.id = q.customer_id
        WHERE LOWER(COALESCE(q.status, '')) = 'converted'
          AND q.created_at >= '$since24'
        ORDER BY q.id DESC
        LIMIT 4
    ");
    if ($convRes) {
        while ($cv = $convRes->fetch_assoc()) {
            $cust = $cv['customer_name'] ?: 'Customer';
            $amt = number_format((float)$cv['grand_total'], 2);
            $notifications[] = [
                'key'     => 'quote_converted_' . (int)$cv['id'],
                'type'    => 'quote_converted',
                'icon'    => 'fa-check-double',
                'color'   => '#059669',
                'bg'      => '#d1fae5',
                'title'   => 'Quotation Converted',
                'message' => "{$cv['q_num']} ({$cust}) converted to invoice (₹{$amt}).",
                'url'     => 'quotations/quotation_view.php?id=' . (int)$cv['id'],
                'time'    => fmtNotifTime($cv['created_at'] ?? null),
                'sort_ts' => parseUtcTs($cv['created_at'] ?? null),
            ];
        }
    }

    $actRes = $conn->query("
        SELECT id, user_name, module, activity, created_at
        FROM activity_logs
        WHERE created_at >= '$since24'
        ORDER BY id DESC
        LIMIT 12
    ");
    if ($actRes) {
        while ($ac = $actRes->fetch_assoc()) {
            $notifications[] = [
                'key'     => 'crit_act_' . (int)$ac['id'],
                'type'    => 'activity_log',
                'icon'    => 'fa-shield-alt',
                'color'   => '#334155',
                'bg'      => '#f1f5f9',
                'title'   => "{$ac['module']} Activity",
                'message' => "{$ac['user_name']}: {$ac['activity']}",
                'url'     => 'users/activity_logs.php',
                'time'    => fmtNotifTime($ac['created_at'] ?? null),
                'sort_ts' => parseUtcTs($ac['created_at'] ?? null),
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

// Always show newest real-time notifications at the top
usort($visibleNotifications, function ($a, $b) {
    return ($b['sort_ts'] ?? 0) <=> ($a['sort_ts'] ?? 0);
});

echo json_encode([
    'status' => 'success',
    'count' => count($visibleNotifications),
    'unread_count' => $unreadCount,
    'notifications' => $visibleNotifications,
]);
