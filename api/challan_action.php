<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';
require_once __DIR__ . '/../src/config/approval_challan_helper.php';

requireRoles(['admin', 'manager', 'sales', 'inventory'], true);
ensureApprovalAndChallanSchema($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = trim((string)($_POST['action'] ?? ''));
$userId = (int)($_SESSION['user']['id'] ?? 0);
$userName = (string)($_SESSION['user']['name'] ?? $_SESSION['user']['user_code'] ?? $_SESSION['user']['email'] ?? 'User');

if ($action === 'create') {
    $invoiceId = (int)($_POST['invoice_id'] ?? 0);
    $challanDate = trim((string)($_POST['challan_date'] ?? date('Y-m-d')));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $rawItems = $_POST['items'] ?? [];
    if (is_string($rawItems)) {
        $rawItems = json_decode($rawItems, true) ?: [];
    }

    if ($invoiceId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid invoice ID.']);
        exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $challanDate)) {
        $challanDate = date('Y-m-d');
    }

    $invRes = $conn->query("SELECT id, invoice_number, customer_id, status FROM sales_invoices WHERE id = $invoiceId LIMIT 1");
    if (!$invRes || $invRes->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Invoice not found.']);
        exit;
    }
    $invRow = $invRes->fetch_assoc();

    // Filter non-zero requested quantities
    $requestedMap = [];
    foreach ($rawItems as $it) {
        $invItemId = (int)($it['invoice_item_id'] ?? 0);
        $qty = (float)($it['quantity'] ?? 0);
        if ($invItemId > 0 && $qty != 0) {
            if ($qty < 0) {
                echo json_encode(['success' => false, 'message' => 'Negative quantities are not allowed.']);
                exit;
            }
            if (isset($requestedMap[$invItemId])) {
                echo json_encode(['success' => false, 'message' => 'Duplicate line item in challan request.']);
                exit;
            }
            $requestedMap[$invItemId] = round($qty, 4);
        }
    }

    if (empty($requestedMap)) {
        echo json_encode(['success' => false, 'message' => 'Select at least one product with a quantity greater than 0.']);
        exit;
    }

    try {
        $conn->begin_transaction();

        // Authoritative remaining quantity check inside transaction
        $summary = getInvoiceChallanSummary($conn, $invoiceId);
        $byItemId = [];
        foreach ($summary['items'] as $sItem) {
            $byItemId[(int)$sItem['invoice_item_id']] = $sItem;
        }

        $validatedLines = [];
        foreach ($requestedMap as $invItemId => $reqQty) {
            if (!isset($byItemId[$invItemId])) {
                throw new Exception("Invoice line item #$invItemId not found.");
            }
            $sItem = $byItemId[$invItemId];
            $remaining = (float)$sItem['remaining_qty'];
            if ($reqQty <= 0) {
                throw new Exception("Quantity for {$sItem['product_name']} must be greater than 0.");
            }
            if ($reqQty > $remaining + 0.0001) {
                throw new Exception("Cannot dispatch $reqQty for {$sItem['product_name']}: only $remaining remaining.");
            }

            $dimParts = array_filter([
                $sItem['item_size'] ?? '',
                $sItem['standard_size'] ?? '',
                $sItem['length_label'] ?? '',
            ]);
            $validatedLines[] = [
                'invoice_item_id' => $invItemId,
                'product_id' => (int)$sItem['product_id'],
                'product_name' => (string)$sItem['product_name'],
                'description' => trim((string)($sItem['item_description'] ?? '')),
                'dimensions' => implode(' | ', $dimParts),
                'unit_label' => (string)($sItem['sell_by'] ?: ($sItem['unit_type'] ?: 'pcs')),
                'quantity' => $reqQty,
            ];
        }

        $challanNum = generateNextChallanNumber($conn);
        $now = date('Y-m-d H:i:s');
        $custId = (int)($invRow['customer_id'] ?? 0);

        $stmt = $conn->prepare("INSERT INTO delivery_challans (challan_number, invoice_id, customer_id, challan_date, delivery_status, remarks, created_by, created_by_name, created_at, updated_at) VALUES (?, ?, ?, ?, 'Sent', ?, ?, ?, ?, ?)");
        $stmt->bind_param("siississs", $challanNum, $invoiceId, $custId, $challanDate, $remarks, $userId, $userName, $now, $now);
        if (!$stmt->execute()) {
            throw new Exception('Failed to save delivery challan.');
        }
        $challanId = (int)$conn->insert_id();

        $itemStmt = $conn->prepare("INSERT INTO delivery_challan_items (challan_id, invoice_item_id, product_id, product_name, description, dimensions, unit_label, quantity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($validatedLines as $line) {
            $itemStmt->bind_param(
                "iiissssds",
                $challanId,
                $line['invoice_item_id'],
                $line['product_id'],
                $line['product_name'],
                $line['description'],
                $line['dimensions'],
                $line['unit_label'],
                $line['quantity'],
                $now
            );
            if (!$itemStmt->execute()) {
                throw new Exception('Failed to save challan item.');
            }
        }

        $logStmt = $conn->prepare("INSERT INTO delivery_challan_status_logs (challan_id, previous_status, new_status, changed_by, changed_by_name, remarks, created_at) VALUES (?, '', 'Sent', ?, ?, ?, ?)");
        $logStmt->bind_param("iisss", $challanId, $userId, $userName, $remarks, $now);
        $logStmt->execute();

        // Sync parent invoice delivery_status (only 'delivered' when 100% items challaned)
        $invDeliveryStatus = syncInvoiceDeliveryStatus($conn, $invoiceId);
        $pendingChallanNum = syncPendingRemainingChallan($conn, $invoiceId);

        logActivity(
            $conn,
            'Delivery Challans',
            "Created Challan $challanNum for Invoice {$invRow['invoice_number']} (" . count($validatedLines) . " item(s))",
            '',
            "Status: Sent | Invoice Delivery: $invDeliveryStatus" . ($pendingChallanNum ? " | Remaining Challan: $pendingChallanNum" : '')
        );

        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => "Delivery Challan $challanNum created." . ($pendingChallanNum ? " Remaining items saved in $pendingChallanNum." : " All items dispatched!"),
            'challan_id' => $challanId,
            'challan_number' => $challanNum,
            'pending_challan_number' => $pendingChallanNum,
            'invoice_delivery_status' => $invDeliveryStatus
        ]);
    } catch (Throwable $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'dispatch_pending') {
    $challanId = (int)($_POST['challan_id'] ?? 0);
    $challanDate = trim((string)($_POST['challan_date'] ?? date('Y-m-d')));
    $remarks = trim((string)($_POST['remarks'] ?? ''));
    $rawItems = $_POST['items'] ?? [];
    if (is_string($rawItems)) {
        $rawItems = json_decode($rawItems, true) ?: [];
    }

    if ($challanId <= 0) {
        echo json_encode(['success' => false, 'message' => 'Invalid challan ID.']);
        exit;
    }
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $challanDate)) {
        $challanDate = date('Y-m-d');
    }

    $requestedMap = [];
    foreach ($rawItems as $it) {
        $invItemId = (int)($it['invoice_item_id'] ?? 0);
        $qty = (float)($it['quantity'] ?? 0);
        if ($invItemId > 0 && $qty != 0) {
            if ($qty < 0) {
                echo json_encode(['success' => false, 'message' => 'Negative quantities are not allowed.']);
                exit;
            }
            $requestedMap[$invItemId] = round($qty, 4);
        }
    }
    if (empty($requestedMap)) {
        echo json_encode(['success' => false, 'message' => 'Enter a quantity greater than 0 for at least one item.']);
        exit;
    }

    try {
        $conn->begin_transaction();

        $cRes = $conn->query("SELECT id, challan_number, invoice_id, delivery_status FROM delivery_challans WHERE id = $challanId LIMIT 1");
        if (!$cRes || $cRes->num_rows === 0) {
            throw new Exception('Pending challan not found.');
        }
        $cRow = $cRes->fetch_assoc();
        if (strtolower((string)$cRow['delivery_status']) !== 'pending') {
            throw new Exception("Challan {$cRow['challan_number']} is already {$cRow['delivery_status']}.");
        }
        $invoiceId = (int)$cRow['invoice_id'];
        $challanNum = (string)$cRow['challan_number'];

        $summary = getInvoiceChallanSummary($conn, $invoiceId);
        $byItemId = [];
        foreach ($summary['items'] as $sItem) {
            $byItemId[(int)$sItem['invoice_item_id']] = $sItem;
        }

        $validatedLines = [];
        foreach ($requestedMap as $invItemId => $reqQty) {
            if (!isset($byItemId[$invItemId])) {
                throw new Exception("Invoice item #$invItemId not found.");
            }
            $sItem = $byItemId[$invItemId];
            $remaining = (float)$sItem['remaining_qty'];
            if ($reqQty > $remaining + 0.0001) {
                throw new Exception("Cannot dispatch $reqQty for {$sItem['product_name']}: only $remaining remaining.");
            }
            $dimParts = array_filter([
                $sItem['item_size'] ?? '',
                $sItem['standard_size'] ?? '',
                $sItem['length_label'] ?? '',
            ]);
            $validatedLines[] = [
                'invoice_item_id' => $invItemId,
                'product_id' => (int)$sItem['product_id'],
                'product_name' => (string)$sItem['product_name'],
                'description' => trim((string)($sItem['item_description'] ?? '')),
                'dimensions' => implode(' | ', $dimParts),
                'unit_label' => (string)($sItem['sell_by'] ?: ($sItem['unit_type'] ?: 'pcs')),
                'quantity' => $reqQty,
            ];
        }

        $now = date('Y-m-d H:i:s');
        $upd = $conn->prepare("UPDATE delivery_challans SET challan_date = ?, delivery_status = 'Sent', remarks = ?, updated_at = ? WHERE id = ?");
        $upd->bind_param("sssi", $challanDate, $remarks, $now, $challanId);
        $upd->execute();

        $conn->query("DELETE FROM delivery_challan_items WHERE challan_id = $challanId");
        $itemStmt = $conn->prepare("INSERT INTO delivery_challan_items (challan_id, invoice_item_id, product_id, product_name, description, dimensions, unit_label, quantity, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($validatedLines as $line) {
            $itemStmt->bind_param("iiissssds", $challanId, $line['invoice_item_id'], $line['product_id'], $line['product_name'], $line['description'], $line['dimensions'], $line['unit_label'], $line['quantity'], $now);
            $itemStmt->execute();
        }

        $logStmt = $conn->prepare("INSERT INTO delivery_challan_status_logs (challan_id, previous_status, new_status, changed_by, changed_by_name, remarks, created_at) VALUES (?, 'Pending', 'Sent', ?, ?, ?, ?)");
        $logStmt->bind_param("iisss", $challanId, $userId, $userName, $remarks, $now);
        $logStmt->execute();

        $invDeliveryStatus = syncInvoiceDeliveryStatus($conn, $invoiceId);
        $nextPendingNum = syncPendingRemainingChallan($conn, $invoiceId);

        logActivity(
            $conn,
            'Delivery Challans',
            "Dispatched Challan $challanNum (" . count($validatedLines) . " item(s))",
            'Pending',
            "Sent" . ($nextPendingNum ? " | Remaining Challan: $nextPendingNum" : '')
        );

        $conn->commit();
        echo json_encode([
            'success' => true,
            'message' => "Challan $challanNum dispatched." . ($nextPendingNum ? " Remaining material auto-moved to $nextPendingNum." : " All items dispatched!"),
            'pending_challan_number' => $nextPendingNum,
            'invoice_delivery_status' => $invDeliveryStatus
        ]);
    } catch (Throwable $e) {
        $conn->rollback();
        echo json_encode(['success' => false, 'message' => $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_status') {
    $challanId = (int)($_POST['challan_id'] ?? 0);
    $newStatus = trim((string)($_POST['delivery_status'] ?? ''));
    if (!in_array($newStatus, ['Sent', 'Delivered'], true)) {
        echo json_encode(['success' => false, 'message' => 'Invalid challan status.']);
        exit;
    }

    $cRes = $conn->query("SELECT id, challan_number, invoice_id, delivery_status FROM delivery_challans WHERE id = $challanId LIMIT 1");
    if (!$cRes || $cRes->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Challan not found.']);
        exit;
    }
    $cRow = $cRes->fetch_assoc();
    $prevStatus = (string)($cRow['delivery_status'] ?? 'Sent');
    if ($prevStatus === $newStatus) {
        echo json_encode(['success' => true, 'message' => 'Status unchanged.']);
        exit;
    }

    $now = date('Y-m-d H:i:s');
    $stmt = $conn->prepare("UPDATE delivery_challans SET delivery_status = ?, updated_at = ? WHERE id = ?");
    $stmt->bind_param("ssi", $newStatus, $now, $challanId);
    $stmt->execute();

    $logNote = "Status updated from $prevStatus to $newStatus";
    $logStmt = $conn->prepare("INSERT INTO delivery_challan_status_logs (challan_id, previous_status, new_status, changed_by, changed_by_name, remarks, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $logStmt->bind_param("ississs", $challanId, $prevStatus, $newStatus, $userId, $userName, $logNote, $now);
    $logStmt->execute();

    logActivity($conn, 'Delivery Challans', "Updated Challan {$cRow['challan_number']} status", $prevStatus, $newStatus);

    echo json_encode(['success' => true, 'message' => "Challan {$cRow['challan_number']} marked as $newStatus."]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Unknown action.']);
