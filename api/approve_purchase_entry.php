<?php
include __DIR__ . '/../src/config/db.php';

header('Content-Type: application/json');

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role !== 'admin') {
    echo json_encode(['status' => 'error', 'message' => 'Only Admin can access approvals.']);
    exit;
}

const APPROVAL_PIN = '9090';

$action = trim($_POST['action'] ?? '');

// Unlock / Verify PIN
if ($action === 'verify_pin') {
    $pin = trim($_POST['pin'] ?? '');
    if ($pin === APPROVAL_PIN) {
        $_SESSION['purchase_approval_unlocked'] = true;
        echo json_encode(['status' => 'success', 'message' => 'PIN verified successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Incorrect PIN. Access denied.']);
    }
    exit;
}

// Lock session
if ($action === 'lock') {
    unset($_SESSION['purchase_approval_unlocked']);
    echo json_encode(['status' => 'success', 'message' => 'Locked successfully.']);
    exit;
}

// Must be PIN unlocked for approve / reject
if (empty($_SESSION['purchase_approval_unlocked'])) {
    // Check if PIN was sent in the request
    $pin = trim($_POST['pin'] ?? '');
    if ($pin === APPROVAL_PIN) {
        $_SESSION['purchase_approval_unlocked'] = true;
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Please enter the 4-digit PIN to proceed.']);
        exit;
    }
}

$invoiceId = (int)($_POST['invoice_id'] ?? 0);
if ($invoiceId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid invoice ID.']);
    exit;
}

// Fetch invoice
$invRes = $conn->query("SELECT * FROM purchase_invoices WHERE id = $invoiceId LIMIT 1");
if (!$invRes || $invRes->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Purchase invoice not found.']);
    exit;
}
$invoice = $invRes->fetch_assoc();

if ($action === 'reject') {
    $conn->query("UPDATE purchase_invoices SET approval_status = 'rejected' WHERE id = $invoiceId");
    echo json_encode([
        'status' => 'success',
        'message' => 'Purchase invoice #' . ($invoice['invoice_number'] ?? $invoice['invoice_no']) . ' has been rejected.'
    ]);
    exit;
}

if ($action === 'approve') {
    if (($invoice['approval_status'] ?? '') === 'approved') {
        echo json_encode(['status' => 'error', 'message' => 'This purchase invoice has already been approved.']);
        exit;
    }

    // Fetch items
    $itemsRes = $conn->query("SELECT pi.*, p.product_name, p.rate AS old_rate, p.quantity AS old_stock 
        FROM purchase_items pi 
        LEFT JOIN products p ON p.product_id = pi.product_id 
        WHERE pi.purchase_invoice_id = $invoiceId OR pi.invoice_id = $invoiceId");

    $items = [];
    if ($itemsRes) {
        while ($row = $itemsRes->fetch_assoc()) {
            $items[] = $row;
        }
    }

    if (empty($items)) {
        echo json_encode(['status' => 'error', 'message' => 'No line items found for this invoice.']);
        exit;
    }

    $conn->begin_transaction();

    try {
        $invoiceNumber = $invoice['invoice_number'] ?? $invoice['invoice_no'] ?? ('INV-' . $invoiceId);

        foreach ($items as $item) {
            $productId = (int)$item['product_id'];
            $quantity  = (float)$item['quantity'];
            $rate      = (float)$item['rate'];

            // Parse additional_info
            $storageLocation = 'UNASSIGNED';
            $itemNotes       = '';
            if (!empty($item['additional_info'])) {
                $decoded = json_decode($item['additional_info'], true);
                if (is_array($decoded)) {
                    $storageLocation = $decoded['storage_location'] ?? 'UNASSIGNED';
                    $itemNotes       = $decoded['notes'] ?? '';
                } else {
                    $itemNotes = $item['additional_info'];
                }
            }

            if (empty($storageLocation) || $storageLocation === 'UNASSIGNED') {
                $prodLocRes = $conn->query("SELECT location_code FROM products WHERE product_id = $productId LIMIT 1");
                if ($prodLocRes && $pRow = $prodLocRes->fetch_assoc()) {
                    if (!empty($pRow['location_code'])) {
                        $storageLocation = $pRow['location_code'];
                    }
                }
            }

            // 1. Stock log
            $remarks = "Purchase Invoice #$invoiceNumber - Admin Approved" . ($itemNotes ? " ($itemNotes)" : "");
            $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                          VALUES ($productId, 'IN', $quantity, '" . $conn->real_escape_string($remarks) . "')");

            // 2. Unified Pricing Rule & Update Product stock
            $locEscape = $conn->real_escape_string($storageLocation);
            $conn->query("UPDATE products 
                          SET quantity = quantity + $quantity, rate = $rate, location_code = '$locEscape' 
                          WHERE product_id = $productId");

            // 3. Product Location tracking
            if ($storageLocation && $storageLocation !== 'UNASSIGNED') {
                $chkLoc = $conn->query("SELECT id FROM product_locations WHERE product_id = $productId AND location_code = '$locEscape' LIMIT 1");
                if ($chkLoc && $chkLoc->num_rows > 0) {
                    $now = date('Y-m-d H:i:s');
                    $conn->query("UPDATE product_locations 
                                  SET quantity = quantity + $quantity, updated_at = '$now' 
                                  WHERE product_id = $productId AND location_code = '$locEscape'");
                } else {
                    $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) 
                                  VALUES ($productId, '$locEscape', $quantity)");
                }

                // 4. Warehouse location status
                $locRes = $conn->query("SELECT capacity, used_units FROM warehouse_locations WHERE location_code = '$locEscape'");
                $locInfo = ($locRes) ? $locRes->fetch_assoc() : null;
                $cap = (int)($locInfo['capacity'] ?? 500);
                $newUsed = ((float)($locInfo['used_units'] ?? 0)) + $quantity;
                $newStatus = ($newUsed <= 0) ? 'empty' : (($newUsed < $cap) ? 'partial' : 'occupied');
                $conn->query("UPDATE warehouse_locations 
                              SET status = '$newStatus', used_units = $newUsed 
                              WHERE location_code = '$locEscape'");
            }
        }

        // 5. Update invoice status
        $conn->query("UPDATE purchase_invoices SET approval_status = 'approved' WHERE id = $invoiceId");

        $conn->commit();

        echo json_encode([
            'status' => 'success',
            'message' => 'Purchase invoice #' . $invoiceNumber . ' approved successfully. Stock has been updated!',
            'invoice_id' => $invoiceId,
            'items_updated' => count($items)
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Failed to approve invoice: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action specified.']);

