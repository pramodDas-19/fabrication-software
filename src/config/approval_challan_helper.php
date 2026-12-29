<?php
/**
 * Shared Schema & Business Helpers for:
 *  - Delivery Challans (partial deliveries linked to sales_invoices)
 *  - Centralized Admin Approval Requests (approval_requests)
 *  - Product safe-archiving (is_active)
 */

require_once __DIR__ . '/erp_enhancements_helper.php';

if (!function_exists('ensureApprovalAndChallanSchema')) {
    function ensureApprovalAndChallanSchema($conn): void {
        static $done = false;
        if ($done) return;
        $done = true;

        ensureErpEnhancementTables($conn);

        $isSqlite = isSqliteConn($conn);
        $pk = $isSqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT AUTO_INCREMENT PRIMARY KEY';
        $dt = 'DATETIME DEFAULT CURRENT_TIMESTAMP';

        // 1. Products soft-archive flag
        $chkActive = @$conn->query("SELECT is_active FROM products LIMIT 1");
        if (!$chkActive) {
            @$conn->query("ALTER TABLE products ADD COLUMN is_active INTEGER DEFAULT 1");
            @$conn->query("UPDATE products SET is_active = 1 WHERE is_active IS NULL");
        }

        // 2. Delivery Challans
        @$conn->query("CREATE TABLE IF NOT EXISTS delivery_challans (
            id $pk,
            challan_number VARCHAR(64) UNIQUE,
            invoice_id INT NOT NULL,
            customer_id INT DEFAULT 0,
            challan_date DATE NOT NULL,
            delivery_status VARCHAR(32) DEFAULT 'Sent',
            remarks TEXT,
            created_by INT DEFAULT 0,
            created_by_name VARCHAR(150),
            created_at $dt,
            updated_at DATETIME NULL
        )");

        @$conn->query("CREATE TABLE IF NOT EXISTS delivery_challan_items (
            id $pk,
            challan_id INT NOT NULL,
            invoice_item_id INT NOT NULL,
            product_id INT DEFAULT 0,
            product_name VARCHAR(255),
            description TEXT,
            dimensions VARCHAR(120),
            unit_label VARCHAR(50),
            quantity DOUBLE NOT NULL DEFAULT 0,
            created_at $dt
        )");

        @$conn->query("CREATE TABLE IF NOT EXISTS delivery_challan_status_logs (
            id $pk,
            challan_id INT NOT NULL,
            previous_status VARCHAR(32),
            new_status VARCHAR(32) NOT NULL,
            changed_by INT DEFAULT 0,
            changed_by_name VARCHAR(150),
            remarks TEXT,
            created_at $dt
        )");

        // Indexes
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_dc_invoice ON delivery_challans(invoice_id)");
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_dci_challan ON delivery_challan_items(challan_id)");
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_dci_inv_item ON delivery_challan_items(invoice_item_id)");

        // 3. Centralized Approval Requests
        @$conn->query("CREATE TABLE IF NOT EXISTS approval_requests (
            id $pk,
            request_number VARCHAR(64) UNIQUE,
            request_type VARCHAR(80) NOT NULL,
            module VARCHAR(60) NOT NULL,
            reference_id INT DEFAULT 0,
            requested_by INT DEFAULT 0,
            requested_by_name VARCHAR(150),
            previous_data TEXT,
            proposed_data TEXT,
            remarks TEXT,
            status VARCHAR(32) DEFAULT 'Pending',
            reviewed_by INT DEFAULT 0,
            reviewed_by_name VARCHAR(150),
            reviewed_at DATETIME NULL,
            admin_comments TEXT,
            created_at $dt,
            updated_at DATETIME NULL
        )");

        @$conn->query("CREATE INDEX IF NOT EXISTS idx_apr_status ON approval_requests(status)");
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_apr_module ON approval_requests(module)");
        @$conn->query("CREATE INDEX IF NOT EXISTS idx_apr_req_by ON approval_requests(requested_by)");
    }
}

if (!function_exists('generateNextChallanNumber')) {
    function generateNextChallanNumber($conn): string {
        ensureApprovalAndChallanSchema($conn);
        $res = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_num FROM delivery_challans");
        $next = $res ? (int)($res->fetch_assoc()['next_num'] ?? 1) : 1;
        do {
            $num = sprintf('CH-%04d', $next);
            $chk = $conn->query("SELECT id FROM delivery_challans WHERE challan_number = '" . $conn->real_escape_string($num) . "' LIMIT 1");
            if (!$chk || $chk->num_rows === 0) {
                return $num;
            }
            $next++;
        } while (true);
    }
}

if (!function_exists('generateNextApprovalRequestNumber')) {
    function generateNextApprovalRequestNumber($conn): string {
        ensureApprovalAndChallanSchema($conn);
        $res = $conn->query("SELECT COALESCE(MAX(id), 0) + 1 AS next_num FROM approval_requests");
        $next = $res ? (int)($res->fetch_assoc()['next_num'] ?? 1) : 1;
        do {
            $num = sprintf('APR-%04d', $next);
            $chk = $conn->query("SELECT id FROM approval_requests WHERE request_number = '" . $conn->real_escape_string($num) . "' LIMIT 1");
            if (!$chk || $chk->num_rows === 0) {
                return $num;
            }
            $next++;
        } while (true);
    }
}

if (!function_exists('createApprovalRequest')) {
    /**
     * Create a Pending approval request in approval_requests.
     */
    function createApprovalRequest($conn, string $requestType, string $module, int $referenceId, array $previousData, array $proposedData, string $remarks = ''): array {
        ensureApprovalAndChallanSchema($conn);
        if (session_status() === PHP_SESSION_NONE) @session_start();

        $reqBy = (int)($_SESSION['user']['id'] ?? 0);
        $reqByName = (string)($_SESSION['user']['name'] ?? $_SESSION['user']['user_code'] ?? $_SESSION['user']['email'] ?? 'User');
        $reqNum = generateNextApprovalRequestNumber($conn);
        $prevJson = json_encode($previousData, JSON_UNESCAPED_UNICODE);
        $propJson = json_encode($proposedData, JSON_UNESCAPED_UNICODE);
        $now = date('Y-m-d H:i:s');

        $stmt = $conn->prepare("INSERT INTO approval_requests (request_number, request_type, module, reference_id, requested_by, requested_by_name, previous_data, proposed_data, remarks, status, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'Pending', ?, ?)");
        if (!$stmt) {
            return ['success' => false, 'message' => 'Failed to prepare approval request.'];
        }
        $stmt->bind_param("sssiissssss", $reqNum, $requestType, $module, $referenceId, $reqBy, $reqByName, $prevJson, $propJson, $remarks, $now, $now);
        if (!$stmt->execute()) {
            return ['success' => false, 'message' => 'Failed to save approval request: ' . $stmt->error];
        }
        $reqId = (int)$conn->insert_id();
        logActivity($conn, 'Approvals', "Submitted approval request $reqNum ($requestType)", '', $remarks ?: $reqNum);
        return ['success' => true, 'request_id' => $reqId, 'request_number' => $reqNum];
    }
}

if (!function_exists('getInvoiceChallanSummary')) {
    /**
     * Returns per-item invoice qty, previously challaned qty, remaining qty, and totals.
     */
    function getInvoiceChallanSummary($conn, int $invoiceId): array {
        ensureApprovalAndChallanSchema($conn);

        $itemsRes = $conn->query("
            SELECT sii.id AS invoice_item_id, sii.product_id, sii.quantity AS invoice_qty,
                   sii.mode AS unit_type, sii.length_label, sii.size AS item_size,
                   sii.item_description, sii.sell_by,
                   COALESCE(p.product_name, 'Item #' || sii.product_id) AS product_name,
                   COALESCE(p.brand_name, '') AS brand_name,
                   COALESCE(p.standard_size, '') AS standard_size,
                   COALESCE((
                       SELECT SUM(dci.quantity)
                       FROM delivery_challan_items dci
                       INNER JOIN delivery_challans dc ON dc.id = dci.challan_id
                       WHERE dci.invoice_item_id = sii.id
                         AND LOWER(COALESCE(dc.delivery_status, 'sent')) IN ('sent', 'delivered')
                   ), 0) AS delivered_qty
            FROM sales_invoice_items sii
            LEFT JOIN products p ON p.product_id = sii.product_id
            WHERE sii.invoice_id = $invoiceId
            ORDER BY sii.id ASC
        ");

        $items = [];
        $totalInvoiceQty = 0.0;
        $totalDeliveredQty = 0.0;
        if ($itemsRes) {
            while ($row = $itemsRes->fetch_assoc()) {
                $invQty = (float)($row['invoice_qty'] ?? 0);
                $delQty = (float)($row['delivered_qty'] ?? 0);
                $remQty = max(0.0, round($invQty - $delQty, 4));
                $row['invoice_qty'] = $invQty;
                $row['delivered_qty'] = $delQty;
                $row['remaining_qty'] = $remQty;
                $items[] = $row;
                $totalInvoiceQty += $invQty;
                $totalDeliveredQty += min($invQty, $delQty);
            }
        }

        $challansRes = $conn->query("
            SELECT dc.*,
                   (SELECT COALESCE(SUM(dci.quantity), 0) FROM delivery_challan_items dci WHERE dci.challan_id = dc.id) AS total_qty,
                   (SELECT COUNT(*) FROM delivery_challan_items dci WHERE dci.challan_id = dc.id) AS line_count
            FROM delivery_challans dc
            WHERE dc.invoice_id = $invoiceId
            ORDER BY dc.id DESC
        ");
        $challans = [];
        if ($challansRes) {
            while ($c = $challansRes->fetch_assoc()) {
                $cid = (int)$c['id'];
                $cItemsRes = $conn->query("SELECT invoice_item_id, product_name, quantity, unit_label, dimensions FROM delivery_challan_items WHERE challan_id = $cid ORDER BY id ASC");
                $c['items'] = [];
                if ($cItemsRes) {
                    while ($ci = $cItemsRes->fetch_assoc()) {
                        $c['items'][] = $ci;
                    }
                }
                $challans[] = $c;
            }
        }

        $totalRemainingQty = max(0.0, round($totalInvoiceQty - $totalDeliveredQty, 4));
        $isFullyDelivered = ($totalInvoiceQty > 0 && $totalRemainingQty <= 0.0001);

        return [
            'items' => $items,
            'challans' => $challans,
            'challan_count' => count($challans),
            'total_invoice_qty' => round($totalInvoiceQty, 4),
            'total_delivered_qty' => round($totalDeliveredQty, 4),
            'total_remaining_qty' => $totalRemainingQty,
            'is_fully_delivered' => $isFullyDelivered,
        ];
    }
}

if (!function_exists('syncInvoiceDeliveryStatus')) {
    /**
     * Updates sales_invoices.delivery_status to 'delivered' ONLY when 100% of items are challaned;
     * otherwise keeps it 'pending'.
     */
    function syncInvoiceDeliveryStatus($conn, int $invoiceId): string {
        $summary = getInvoiceChallanSummary($conn, $invoiceId);
        $newStatus = $summary['is_fully_delivered'] ? 'delivered' : 'pending';
        $conn->query("UPDATE sales_invoices SET delivery_status = '" . $conn->real_escape_string($newStatus) . "' WHERE id = $invoiceId");
        return $newStatus;
    }
}

if (!function_exists('syncPendingRemainingChallan')) {
    /**
     * Automatically creates or updates a 'Pending' Delivery Challan for any remaining
     * undelivered items after a partial dispatch. Deletes it if nothing remains.
     */
    function syncPendingRemainingChallan($conn, int $invoiceId): ?string {
        ensureApprovalAndChallanSchema($conn);
        $summary = getInvoiceChallanSummary($conn, $invoiceId);

        $existingPending = $conn->query("SELECT id, challan_number FROM delivery_challans WHERE invoice_id = $invoiceId AND LOWER(COALESCE(delivery_status, '')) = 'pending' ORDER BY id ASC LIMIT 1");
        $pendingRow = ($existingPending && $existingPending->num_rows > 0) ? $existingPending->fetch_assoc() : null;

        $remainingLines = array_values(array_filter($summary['items'], static fn($it) => (float)$it['remaining_qty'] > 0.0001));

        if (empty($remainingLines)) {
            if ($pendingRow) {
                $pid = (int)$pendingRow['id'];
                $conn->query("DELETE FROM delivery_challan_items WHERE challan_id = $pid");
                $conn->query("DELETE FROM delivery_challans WHERE id = $pid");
            }
            return null;
        }

        $invRes = $conn->query("SELECT customer_id FROM sales_invoices WHERE id = $invoiceId LIMIT 1");
        $custId = ($invRes && $invRes->num_rows > 0) ? (int)$invRes->fetch_assoc()['customer_id'] : 0;
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $uid = (int)($_SESSION['user']['id'] ?? 0);
        $uname = (string)($_SESSION['user']['name'] ?? $_SESSION['user']['user_code'] ?? 'System');

        if ($pendingRow) {
            $challanId = (int)$pendingRow['id'];
            $challanNum = (string)$pendingRow['challan_number'];
            $conn->query("DELETE FROM delivery_challan_items WHERE challan_id = $challanId");
            $conn->query("UPDATE delivery_challans SET updated_at = '$now' WHERE id = $challanId");
        } else {
            $challanNum = generateNextChallanNumber($conn);
            $remarks = 'Auto-created for remaining balance material';
            $stmt = $conn->prepare("INSERT INTO delivery_challans (challan_number, invoice_id, customer_id, challan_date, delivery_status, remarks, created_by, created_by_name, created_at, updated_at) VALUES (?, ?, ?, ?, 'Pending', ?, ?, ?, ?, ?)");
            $stmt->bind_param("siississs", $challanNum, $invoiceId, $custId, $today, $remarks, $uid, $uname, $now, $now);
            $stmt->execute();
            $challanId = (int)$conn->insert_id();
        }

        $itemStmt = $conn->prepare("INSERT INTO delivery_challan_items (challan_id, invoice_item_id, product_id, product_name, description, dimensions, unit_label, quantity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($remainingLines as $sItem) {
            $dimParts = array_filter([
                $sItem['item_size'] ?? '',
                $sItem['standard_size'] ?? '',
                $sItem['length_label'] ?? '',
            ]);
            $invItemId = (int)$sItem['invoice_item_id'];
            $prodId = (int)$sItem['product_id'];
            $prodName = (string)$sItem['product_name'];
            $desc = trim((string)($sItem['item_description'] ?? ''));
            $dims = implode(' | ', $dimParts);
            $unit = (string)($sItem['sell_by'] ?: ($sItem['unit_type'] ?: 'pcs'));
            $remQty = (float)$sItem['remaining_qty'];

            $itemStmt->bind_param("iiissssds", $challanId, $invItemId, $prodId, $prodName, $desc, $dims, $unit, $remQty, $now);
            $itemStmt->execute();
        }

        return $challanNum;
    }
}

if (!function_exists('calculateProductSellingRate')) {
    /**
     * Authoritative selling unit rate calculator across all 5 modes:
     *   per_piece, weight_x_cost, per_foot, per_bundle, per_meter
     */
    function calculateProductSellingRate(array $product, float $lengthFt = 0.0): array {
        $mode = strtolower(trim((string)($product['calculation_mode'] ?? 'per_piece')));
        if ($mode === 'per_weight' || $mode === 'weight') $mode = 'weight_x_cost';
        if ($mode === 'per_length' || $mode === 'per_feet') $mode = 'per_foot';

        $rate = (float)($product['rate'] ?? 0);
        $bundleRate = (float)($product['bundle_rate'] ?? 0);
        $weight = (float)($product['weight'] ?? 0);
        $stdLen = (float)($product['standard_length'] ?? 0);
        $effLen = $lengthFt > 0 ? $lengthFt : $stdLen;

        switch ($mode) {
            case 'weight_x_cost':
                $unitRate = $weight > 0 ? round($weight * $rate, 2) : round($rate, 2);
                return [
                    'mode' => 'weight_x_cost',
                    'unit_rate' => $unitRate,
                    'unit_label' => 'Per Piece (Wt × ₹' . number_format($rate, 2) . '/kg)',
                    'bundle_rate' => null,
                ];
            case 'per_foot':
                $unitRate = $effLen > 0 ? round($effLen * $rate, 2) : round($rate, 2);
                return [
                    'mode' => 'per_foot',
                    'unit_rate' => $unitRate,
                    'unit_label' => $effLen > 0 ? ('Per Piece (' . rtrim(rtrim(number_format($effLen, 2), '0'), '.') . 'ft × ₹' . number_format($rate, 2) . '/ft)') : 'Per Foot',
                    'bundle_rate' => null,
                ];
            case 'per_bundle':
                $effBundle = $bundleRate > 0 ? $bundleRate : $rate;
                return [
                    'mode' => 'per_bundle',
                    'unit_rate' => round($effBundle, 2),
                    'unit_label' => 'Per Bundle / Roll',
                    'bundle_rate' => round($effBundle, 2),
                ];
            case 'per_meter':
                return [
                    'mode' => 'per_meter',
                    'unit_rate' => round($rate, 2),
                    'unit_label' => 'Per Meter',
                    'bundle_rate' => $bundleRate > 0 ? round($bundleRate, 2) : null,
                ];
            case 'per_piece':
            default:
                return [
                    'mode' => 'per_piece',
                    'unit_rate' => round($rate, 2),
                    'unit_label' => 'Per Piece',
                    'bundle_rate' => null,
                ];
        }
    }
}

if (!function_exists('getProductLengthPriceVariants')) {
    /**
     * Computes final selling price for each length variant (18ft, 20ft, 21ft, etc.)
     * across weight_x_cost, per_foot, and per_piece products.
     */
    function getProductLengthPriceVariants(array $product, array $lengthRows): array {
        if (empty($lengthRows)) {
            return [];
        }
        $mode = strtolower(trim((string)($product['calculation_mode'] ?? 'per_piece')));
        if ($mode === 'per_weight' || $mode === 'weight') $mode = 'weight_x_cost';
        if ($mode === 'per_length' || $mode === 'per_feet') $mode = 'per_foot';

        // Bundle and meter products are priced per bundle / per meter, not per-ft length variants
        if (in_array($mode, ['per_bundle', 'per_meter'], true)) {
            return [];
        }

        $baseRate = (float)($product['rate'] ?? 0);
        $baseWt = (float)($product['weight'] ?? 0);
        $out = [];

        foreach ($lengthRows as $lr) {
            $lenFt = (float)($lr['length_ft'] ?? 0);
            if ($lenFt <= 0) continue;
            $label = trim((string)($lr['length_label'] ?? ''));
            if ($label === '') {
                $label = rtrim(rtrim(number_format($lenFt, 2), '0'), '.') . ' ft';
            }
            $varRate = (float)($lr['rate'] ?? 0) > 0 ? (float)$lr['rate'] : $baseRate;
            $varWt = (float)($lr['weight_per_piece'] ?? 0) > 0 ? (float)$lr['weight_per_piece'] : $baseWt;

            if ($mode === 'weight_x_cost') {
                $final = $varWt > 0 ? round($varWt * $varRate, 2) : round($varRate, 2);
                $formula = $varWt > 0 ? (rtrim(rtrim(number_format($varWt, 3), '0'), '.') . 'kg × ₹' . number_format($varRate, 2) . '/kg') : '';
            } elseif ($mode === 'per_foot') {
                $final = round($lenFt * $varRate, 2);
                $formula = rtrim(rtrim(number_format($lenFt, 2), '0'), '.') . 'ft × ₹' . number_format($varRate, 2) . '/ft';
            } else {
                $final = round($varRate, 2);
                $formula = 'Per Piece';
            }

            $out[] = [
                'label' => $label,
                'length_ft' => $lenFt,
                'weight' => $varWt,
                'rate' => $varRate,
                'final_price' => $final,
                'formula' => $formula,
            ];
        }
        return $out;
    }
}
