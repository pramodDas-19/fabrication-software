<?php
header('Content-Type: application/json');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';
require_once __DIR__ . '/../src/config/approval_challan_helper.php';

requireRoles(['admin'], true);
ensureApprovalAndChallanSchema($conn);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$action = trim((string)($_POST['action'] ?? ''));
$requestId = (int)($_POST['request_id'] ?? 0);
$adminComments = trim((string)($_POST['admin_comments'] ?? ''));
$adminId = (int)($_SESSION['user']['id'] ?? 0);
$adminName = (string)($_SESSION['user']['name'] ?? $_SESSION['user']['user_code'] ?? 'Admin');

if ($requestId <= 0 || !in_array($action, ['approve', 'reject'], true)) {
    echo json_encode(['success' => false, 'message' => 'Invalid request parameters.']);
    exit;
}

try {
    $conn->begin_transaction();

    $res = $conn->query("SELECT * FROM approval_requests WHERE id = $requestId LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        throw new Exception('Approval request not found.');
    }
    $req = $res->fetch_assoc();
    if (strtolower((string)$req['status']) !== 'pending') {
        throw new Exception("This request has already been {$req['status']}.");
    }

    $now = date('Y-m-d H:i:s');
    $module = strtolower(trim((string)$req['module']));
    $reqType = (string)$req['request_type'];
    $refId = (int)$req['reference_id'];
    $prev = json_decode((string)($req['previous_data'] ?? '{}'), true) ?: [];
    $prop = json_decode((string)($req['proposed_data'] ?? '{}'), true) ?: [];

    if ($action === 'reject') {
        $stmt = $conn->prepare("UPDATE approval_requests SET status = 'Rejected', reviewed_by = ?, reviewed_by_name = ?, reviewed_at = ?, admin_comments = ?, updated_at = ? WHERE id = ? AND status = 'Pending'");
        $stmt->bind_param("issssi", $adminId, $adminName, $now, $adminComments, $now, $requestId);
        $stmt->execute();

        logActivity($conn, 'Approvals', "Rejected {$req['request_number']} ($reqType)", 'Pending', 'Rejected' . ($adminComments ? ": $adminComments" : ''));
        $conn->commit();
        echo json_encode(['success' => true, 'message' => "Request {$req['request_number']} rejected."]);
        exit;
    }

    // Execute approved action inside transaction
    if ($module === 'products' && $reqType === 'New Product Creation') {
        $catId = (int)($prop['category_id'] ?? 0);
        $subId = !empty($prop['subcategory_id']) ? (int)$prop['subcategory_id'] : null;
        $pName = $conn->real_escape_string((string)($prop['product_name'] ?? ''));
        $pCode = $conn->real_escape_string((string)($prop['product_code'] ?? ''));
        $brand = $conn->real_escape_string((string)($prop['brand_name'] ?? ''));
        $mode = $conn->real_escape_string((string)($prop['calculation_mode'] ?? 'per_piece'));
        $size = $conn->real_escape_string((string)($prop['size'] ?? ''));
        $stdSize = $conn->real_escape_string((string)($prop['standard_size'] ?? ''));
        $stdLen = (float)($prop['standard_length'] ?? 0);
        $wt = $conn->real_escape_string((string)($prop['weight'] ?? ''));
        $specs = $conn->real_escape_string((string)($prop['specifications'] ?? ''));
        $colour = $conn->real_escape_string((string)($prop['colour'] ?? ''));
        $rate = (float)($prop['rate'] ?? 0);
        $basePrice = (float)($prop['base_price'] ?? $rate);
        $bundleRate = (float)($prop['bundle_rate'] ?? 0);
        $priceUnit = $conn->real_escape_string((string)($prop['price_unit'] ?? 'per_piece'));
        $thresh = (int)($prop['stock_threshold'] ?? 50);
        $desc = $conn->real_escape_string((string)($prop['description'] ?? ''));
        $ordInst = $conn->real_escape_string((string)($prop['ordering_instructions'] ?? ''));
        $delInst = $conn->real_escape_string((string)($prop['delivery_instructions'] ?? ''));
        $locs = is_array($prop['locations'] ?? null) ? $prop['locations'] : [];
        $totalQty = !empty($locs) ? array_sum(array_column($locs, 'qty')) : 0;
        $mainLoc = !empty($locs) ? $conn->real_escape_string((string)$locs[0]['code']) : 'UNASSIGNED';
        $mainZone = !empty($locs) ? $conn->real_escape_string((string)($locs[0]['zone'] ?? '')) : '';

        $subSql = $subId ? (string)$subId : 'NULL';
        $bundleSql = $bundleRate > 0 ? (string)$bundleRate : 'NULL';

        $ins = "INSERT INTO products (category_id, subcategory_id, product_name, calculation_mode, brand_name, quantity, weight, size, standard_size, specifications, colour, rate, base_price, bundle_rate, price_unit, stock_threshold, description, ordering_instructions, delivery_instructions, location_code, zone, is_active)
                VALUES ($catId, $subSql, '$pName', '$mode', '$brand', $totalQty, '$wt', '$size', '$stdSize', '$specs', '$colour', $rate, $basePrice, $bundleSql, '$priceUnit', $thresh, '$desc', '$ordInst', '$delInst', '$mainLoc', '$mainZone', 1)";
        if (!$conn->query($ins)) {
            throw new Exception('Failed to create approved product: ' . $conn->error());
        }
        $newPid = (int)$conn->insert_id();
        foreach ($locs as $entry) {
            $lc = $conn->real_escape_string((string)($entry['code'] ?? ''));
            $lq = (int)($entry['qty'] ?? 0);
            if ($lc !== '') {
                $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($newPid, '$lc', $lq)");
                if ($lq > 0) {
                    $conn->query("UPDATE warehouse_locations SET status = 'occupied', used_units = used_units + $lq WHERE location_code = '$lc'");
                }
            }
        }
        logActivity($conn, 'Products', "Approved & created product #$newPid ($pName)", '', "Rate: ₹" . number_format($rate, 2));
    } elseif ($module === 'payments' && $refId > 0) {
        $paySt = $conn->real_escape_string((string)($prop['payment_status'] ?? 'unpaid'));
        $payMet = $conn->real_escape_string((string)($prop['payment_method'] ?? 'cash'));
        $delSt = $conn->real_escape_string((string)($prop['delivery_status'] ?? 'pending'));
        $conn->query("UPDATE sales_invoices SET payment_status = '$paySt', payment_method = '$payMet', delivery_status = '$delSt' WHERE id = $refId");
        logActivity($conn, 'Payments', "Approved payment update for Invoice #$refId", (string)($prev['payment_status'] ?? ''), "$paySt ($payMet)");
    } elseif ($module === 'inventory' && $refId > 0 && isset($prop['new_quantity'])) {
        $newQty = (int)$prop['new_quantity'];
        $conn->query("UPDATE products SET quantity = $newQty WHERE product_id = $refId");
        logActivity($conn, 'Inventory', "Approved stock adjustment for Product #$refId", (string)($prev['quantity'] ?? ''), (string)$newQty);
    } elseif ($module === 'challans' && $refId > 0 && !empty($prop['cancel_challan'])) {
        $conn->query("UPDATE delivery_challans SET delivery_status = 'Cancelled', updated_at = '$now' WHERE id = $refId");
        if (!empty($prop['invoice_id'])) {
            syncInvoiceDeliveryStatus($conn, (int)$prop['invoice_id']);
        }
        logActivity($conn, 'Delivery Challans', "Approved cancellation of Challan #$refId", (string)($prev['delivery_status'] ?? ''), 'Cancelled');
    } elseif ($module === 'quotations' && $refId > 0 && !empty($prop['cancel_quotation'])) {
        $conn->query("UPDATE quotations SET status = 'cancelled' WHERE id = $refId");
        logActivity($conn, 'Quotations', "Approved cancellation of Quotation #$refId", (string)($prev['status'] ?? ''), 'cancelled');
    } elseif ($module === 'invoices' && $refId > 0 && !empty($prop['void_invoice'])) {
        $conn->query("UPDATE sales_invoices SET status = 'void' WHERE id = $refId");
        logActivity($conn, 'Invoices', "Approved void/cancellation of Invoice #$refId", (string)($prev['status'] ?? ''), 'void');
    }

    $stmt = $conn->prepare("UPDATE approval_requests SET status = 'Approved', reviewed_by = ?, reviewed_by_name = ?, reviewed_at = ?, admin_comments = ?, updated_at = ? WHERE id = ? AND status = 'Pending'");
    $stmt->bind_param("issssi", $adminId, $adminName, $now, $adminComments, $now, $requestId);
    $stmt->execute();

    logActivity($conn, 'Approvals', "Approved {$req['request_number']} ($reqType)", 'Pending', 'Approved');
    $conn->commit();

    echo json_encode(['success' => true, 'message' => "Request {$req['request_number']} approved and executed."]);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
