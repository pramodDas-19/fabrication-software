<?php
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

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

if (in_array($action, ['approve', 'edit_approved'], true)) {
    $isEditApproved = ($action === 'edit_approved');
    if (!$isEditApproved && ($invoice['approval_status'] ?? '') === 'approved') {
        echo json_encode(['status' => 'error', 'message' => 'This purchase invoice has already been approved.']);
        exit;
    }
    if ($isEditApproved && ($invoice['approval_status'] ?? '') !== 'approved') {
        echo json_encode(['status' => 'error', 'message' => 'Only approved purchase invoices can be edited here.']);
        exit;
    }

    // Fetch existing items from DB
    $itemsRes = $conn->query("SELECT pi.*, p.product_name, p.calculation_mode, COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size, p.rate AS old_rate, p.quantity AS old_stock 
        FROM purchase_items pi 
        LEFT JOIN products p ON p.product_id = pi.product_id 
        WHERE pi.purchase_invoice_id = $invoiceId OR pi.invoice_id = $invoiceId");

    $dbItems = [];
    if ($itemsRes) {
        while ($row = $itemsRes->fetch_assoc()) {
            $dbItems[(int)$row['id']] = $row;
        }
    }

    if (empty($dbItems)) {
        echo json_encode(['status' => 'error', 'message' => 'No line items found for this invoice.']);
        exit;
    }

    // Check if Admin submitted edited items from the Approval Review Modal
    $editedItemsMap = [];
    if (!empty($_POST['items_json'])) {
        $decodedItems = json_decode($_POST['items_json'], true);
        if (is_array($decodedItems)) {
            foreach ($decodedItems as $ei) {
                $itemId = (int)($ei['item_id'] ?? 0);
                if ($itemId > 0) {
                    $editedItemsMap[$itemId] = $ei;
                }
            }
        }
    }

    // Optional edited invoice header fields
    $editedSupplier = isset($_POST['supplier_name']) ? trim($_POST['supplier_name']) : null;
    $editedInvNum   = isset($_POST['invoice_number']) ? trim($_POST['invoice_number']) : null;
    $editedInvDate  = isset($_POST['invoice_date']) ? trim($_POST['invoice_date']) : null;
    $editedDelivery = isset($_POST['delivery_details']) ? trim($_POST['delivery_details']) : null;

    $conn->begin_transaction();

    try {
        $invoiceNumber = ($editedInvNum !== null && $editedInvNum !== '')
            ? $editedInvNum
            : ($invoice['invoice_number'] ?? $invoice['invoice_no'] ?? ('INV-' . $invoiceId));

        // If editing an already-approved purchase, first reverse its previously committed stock
        if ($isEditApproved) {
            foreach ($dbItems as $oldItem) {
                $oldPid = (int)$oldItem['product_id'];
                $oldQty = (float)$oldItem['quantity'];
                if ($oldQty <= 0) continue;

                $oldInfo = !empty($oldItem['additional_info']) ? json_decode($oldItem['additional_info'], true) : [];
                $oldLoc = is_array($oldInfo) ? strtoupper(trim((string)($oldInfo['storage_location'] ?? ''))) : '';
                $oldGrid = is_array($oldInfo) ? strtoupper(trim((string)($oldInfo['storage_grid'] ?? ''))) : '';
                $oldLen = is_array($oldInfo) ? trim((string)($oldInfo['length_label'] ?? '')) : '';
                if ($oldLoc !== '' && $oldLoc !== 'UNASSIGNED' && $oldGrid === '') {
                    $oldGrid = $oldLoc . '-G1';
                }

                $conn->query("UPDATE products SET quantity = MAX(0, quantity - $oldQty) WHERE product_id = $oldPid");
                if ($oldLen !== '') {
                    upsertProductLengthStock($conn, $oldPid, $oldLen, -$oldQty);
                }
                if ($oldLoc !== '' && $oldLoc !== 'UNASSIGNED') {
                    $oldLocEsc = $conn->real_escape_string($oldLoc);
                    $oldGridEsc = $conn->real_escape_string($oldGrid);
                    $conn->query("UPDATE product_locations SET quantity = MAX(0, quantity - $oldQty), updated_at = CURRENT_TIMESTAMP WHERE product_id = $oldPid AND UPPER(location_code) = UPPER('$oldLocEsc') AND UPPER(COALESCE(grid_code, '')) = UPPER('$oldGridEsc')");
                    if ($oldGrid !== '') {
                        $conn->query("UPDATE warehouse_grids SET used_units = MAX(0, used_units - $oldQty), status = CASE WHEN used_units - $oldQty <= 0 THEN 'empty' ELSE 'partial' END WHERE UPPER(location_code) = UPPER('$oldLocEsc') AND UPPER(grid_code) = UPPER('$oldGridEsc')");
                    }
                    $conn->query("UPDATE warehouse_locations SET used_units = MAX(0, used_units - $oldQty), status = CASE WHEN used_units - $oldQty <= 0 THEN 'empty' ELSE 'partial' END WHERE UPPER(location_code) = UPPER('$oldLocEsc')");
                }
                $revNote = $conn->real_escape_string("Purchase Invoice #$invoiceNumber Edit - Stock Reversal" . ($oldLen !== '' ? " [$oldLen]" : ''));
                $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($oldPid, 'STOCK_ADJUST_OUT', $oldQty, '$revNote')");
            }
        }

        $recalculatedInvoiceTotal = 0.0;

        foreach ($dbItems as $itemId => $item) {
            $productId = (int)$item['product_id'];
            $calcMode  = $item['calculation_mode'] ?? $item['mode'] ?? 'per_piece';
            $isWeightBased = in_array($calcMode, ['per_kg', 'weight_x_cost', 'Weight x Cost'], true);
            $sizeFt = 0.0;
            if (preg_match('/(\d+(?:\.\d+)?)\s*ft/i', ($item['standard_size'] ?? '') . ' ' . ($item['product_name'] ?? ''), $fm)) {
                $sizeFt = (float)$fm[1];
            }

            // Parse existing additional_info
            $storageLocation = 'UNASSIGNED';
            $storageGrid     = '';
            $lengthLabel     = '';
            $bundleMeters    = 0.0;
            $bundleRate      = 0.0;
            $itemNotes       = '';
            if (!empty($item['additional_info'])) {
                $decoded = json_decode($item['additional_info'], true);
                if (is_array($decoded)) {
                    $storageLocation = $decoded['storage_location'] ?? 'UNASSIGNED';
                    $storageGrid     = $decoded['storage_grid'] ?? '';
                    $lengthLabel     = trim((string)($decoded['length_label'] ?? ''));
                    $bundleMeters    = (float)($decoded['bundle_meters'] ?? 0);
                    $bundleRate      = (float)($decoded['bundle_rate'] ?? 0);
                    $itemNotes       = $decoded['notes'] ?? '';
                } else {
                    $itemNotes = $item['additional_info'];
                }
            }

            $quantity    = (float)$item['quantity'];
            $rate        = (float)$item['rate'];
            $totalWeight = (float)($item['weight'] ?? 0);
            $lineTotal   = (float)($item['total'] ?: $item['amount'] ?: 0);

            // Apply Admin edits if present
            if (isset($editedItemsMap[$itemId])) {
                $ed = $editedItemsMap[$itemId];
                $quantity    = max(0.01, (float)($ed['quantity'] ?? $quantity));
                $rate        = max(0, (float)($ed['rate'] ?? $rate));
                $totalWeight = max(0, (float)($ed['weight'] ?? $totalWeight));
                if (!empty($ed['location'])) {
                    $storageLocation = strtoupper(trim((string)$ed['location']));
                }
                if (isset($ed['grid']) && trim((string)$ed['grid']) !== '') {
                    $storageGrid = strtoupper(trim((string)$ed['grid']));
                }
                if (isset($ed['length_label']) && trim((string)$ed['length_label']) !== '') {
                    $lengthLabel = normalizeLengthLabel((string)$ed['length_label']);
                }
                if (isset($ed['bundle_meters'])) {
                    $bundleMeters = max(0, (float)$ed['bundle_meters']);
                }
                if (isset($ed['bundle_rate'])) {
                    $bundleRate = max(0, (float)$ed['bundle_rate']);
                }
                if ($lengthLabel !== '' && preg_match('/(\d+(?:\.\d+)?)\s*ft/i', $lengthLabel, $lfm)) {
                    $sizeFt = (float)$lfm[1];
                }

                // Recalculate line total from edited rate, weight, and quantity
                if ($isWeightBased && $totalWeight > 0) {
                    $lineTotal = round($totalWeight * $rate, 2);
                } elseif ($calcMode === 'per_foot' && $sizeFt > 0) {
                    $lineTotal = round($quantity * $sizeFt * $rate, 2);
                } elseif (in_array($calcMode, ['per_meter', 'per_bundle'], true)) {
                    $lineTotal = $bundleRate > 0 ? round($quantity * $bundleRate, 2) : ($bundleMeters > 0 ? round($quantity * $bundleMeters * $rate, 2) : round($quantity * $rate, 2));
                } else {
                    $lineTotal = round($quantity * $rate, 2);
                }

                $newInfo = json_encode([
                    'storage_location' => $storageLocation,
                    'storage_grid' => $storageGrid,
                    'length_label' => $lengthLabel,
                    'bundle_meters' => $bundleMeters,
                    'bundle_rate' => $bundleRate,
                    'notes' => $itemNotes
                ]);
                $newInfoEsc = $conn->real_escape_string($newInfo);

                // Persist edited values to purchase_items
                $conn->query("UPDATE purchase_items 
                              SET quantity = $quantity, weight = $totalWeight, rate = $rate, amount = $lineTotal, total = $lineTotal, additional_info = '$newInfoEsc' 
                              WHERE id = $itemId");
            } else {
                if ($lineTotal <= 0) {
                    if ($isWeightBased && $totalWeight > 0) {
                        $lineTotal = round($totalWeight * $rate, 2);
                    } elseif ($calcMode === 'per_foot' && $sizeFt > 0) {
                        $lineTotal = round($quantity * $sizeFt * $rate, 2);
                    } else {
                        $lineTotal = round($quantity * $rate, 2);
                    }
                }
            }

            $recalculatedInvoiceTotal += $lineTotal;

            if (empty($storageLocation) || $storageLocation === 'UNASSIGNED') {
                $prodLocRes = $conn->query("SELECT location_code, grid_code FROM products WHERE product_id = $productId LIMIT 1");
                if ($prodLocRes && $pRow = $prodLocRes->fetch_assoc()) {
                    if (!empty($pRow['location_code'])) {
                        $storageLocation = $pRow['location_code'];
                        if (empty($storageGrid)) {
                            $storageGrid = $pRow['grid_code'] ?? '';
                        }
                    }
                }
            }
            if ($storageLocation !== 'UNASSIGNED' && $storageLocation !== '' && $storageGrid === '') {
                $storageGrid = strtoupper($storageLocation) . '-G1';
            }

            // 1. Stock log
            $lenSuffix = $lengthLabel !== '' ? " [$lengthLabel]" : '';
            $remarks = "Purchase Invoice #$invoiceNumber - Admin Approved" . $lenSuffix . ($itemNotes ? " ($itemNotes)" : "");
            $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                          VALUES ($productId, 'IN', $quantity, '" . $conn->real_escape_string($remarks) . "')");

            // 2. Unified Pricing Rule & Update Product stock + weight (if edited)
            $locEscape  = $conn->real_escape_string($storageLocation);
            $gridEscape = $conn->real_escape_string($storageGrid);
            $weightUpdateSql = '';
            $perPcWeight = ($totalWeight > 0 && $quantity > 0) ? round($totalWeight / $quantity, 3) : 0;
            if ($lengthLabel === '' && isset($editedItemsMap[$itemId]) && $perPcWeight > 0) {
                $weightUpdateSql = ", weight = '$perPcWeight'";
            }
            $conn->query("UPDATE products 
                          SET quantity = quantity + $quantity, rate = $rate, location_code = '$locEscape', grid_code = '$gridEscape' $weightUpdateSql
                          WHERE product_id = $productId");

            if ($lengthLabel !== '') {
                upsertProductLengthStock($conn, $productId, $lengthLabel, $quantity, $perPcWeight, $rate);
            }

            // 2b. Dual bundle/meter pricing (sealed bundles stay in products.quantity; cut_pieces only gets opened/cut remainders)
            if ($calcMode === 'per_meter') {
                if ($bundleRate > 0) {
                    $conn->query("UPDATE products SET bundle_rate = $bundleRate WHERE product_id = $productId");
                }
            } elseif ($calcMode === 'per_bundle') {
                $effBundleRate = $bundleRate > 0 ? $bundleRate : $rate;
                if ($effBundleRate > 0) {
                    $conn->query("UPDATE products SET rate = $effBundleRate, base_price = $effBundleRate, bundle_rate = $effBundleRate WHERE product_id = $productId");
                }
            }

            // 3. Product Location & Grid tracking
            if ($storageLocation && $storageLocation !== 'UNASSIGNED') {
                $chkLoc = $conn->query("SELECT id FROM product_locations WHERE product_id = $productId AND UPPER(location_code) = UPPER('$locEscape') AND UPPER(COALESCE(grid_code, '')) = UPPER('$gridEscape') LIMIT 1");
                if ($chkLoc && $chkLoc->num_rows > 0) {
                    $now = date('Y-m-d H:i:s');
                    $conn->query("UPDATE product_locations 
                                  SET quantity = quantity + $quantity, updated_at = '$now' 
                                  WHERE product_id = $productId AND UPPER(location_code) = UPPER('$locEscape') AND UPPER(COALESCE(grid_code, '')) = UPPER('$gridEscape')");
                } else {
                    $conn->query("INSERT INTO product_locations (product_id, location_code, grid_code, quantity) 
                                  VALUES ($productId, '$locEscape', '$gridEscape', $quantity)");
                }

                // 4a. Update warehouse_grids capacity/used/status
                if ($storageGrid !== '') {
                    $gRes = $conn->query("SELECT id, capacity, used_units FROM warehouse_grids WHERE UPPER(location_code) = UPPER('$locEscape') AND UPPER(grid_code) = UPPER('$gridEscape') LIMIT 1");
                    if ($gRes && $gInfo = $gRes->fetch_assoc()) {
                        $gCap = max(1, (int)($gInfo['capacity'] ?? 500));
                        $gNewUsed = ((float)($gInfo['used_units'] ?? 0)) + $quantity;
                        $gNewStatus = ($gNewUsed <= 0) ? 'empty' : (($gNewUsed < $gCap) ? 'partial' : 'occupied');
                        $conn->query("UPDATE warehouse_grids SET used_units = $gNewUsed, status = '$gNewStatus' WHERE id = " . (int)$gInfo['id']);
                    }
                }

                // 4b. Warehouse location status
                $locRes = $conn->query("SELECT capacity, used_units FROM warehouse_locations WHERE UPPER(location_code) = UPPER('$locEscape')");
                $locInfo = ($locRes) ? $locRes->fetch_assoc() : null;
                $cap = (int)($locInfo['capacity'] ?? 500);
                $newUsed = ((float)($locInfo['used_units'] ?? 0)) + $quantity;
                $newStatus = ($newUsed <= 0) ? 'empty' : (($newUsed < $cap) ? 'partial' : 'occupied');
                $conn->query("UPDATE warehouse_locations 
                              SET status = '$newStatus', used_units = $newUsed 
                              WHERE UPPER(location_code) = UPPER('$locEscape')");
            }
        }

        // 5. Update invoice totals, optional header fields, and approval status
        $recalculatedInvoiceTotal = round($recalculatedInvoiceTotal, 2);
        $headerUpdates = [
            "total_amount = $recalculatedInvoiceTotal",
            "grand_total = $recalculatedInvoiceTotal",
            "approval_status = 'approved'"
        ];
        if ($editedSupplier !== null && $editedSupplier !== '') {
            $supEsc = $conn->real_escape_string($editedSupplier);
            $headerUpdates[] = "supplier_name = '$supEsc'";
            $headerUpdates[] = "party_name = '$supEsc'";
        }
        if ($editedInvNum !== null && $editedInvNum !== '') {
            $invEsc = $conn->real_escape_string($editedInvNum);
            $headerUpdates[] = "invoice_number = '$invEsc'";
            $headerUpdates[] = "invoice_no = '$invEsc'";
        }
        if ($editedInvDate !== null && $editedInvDate !== '') {
            $dateEsc = $conn->real_escape_string($editedInvDate);
            $headerUpdates[] = "invoice_date = '$dateEsc'";
        }
        if ($editedDelivery !== null) {
            $delEsc = $conn->real_escape_string($editedDelivery);
            $headerUpdates[] = "delivery_details = '$delEsc'";
        }

        $conn->query("UPDATE purchase_invoices SET " . implode(', ', $headerUpdates) . " WHERE id = $invoiceId");

        $conn->commit();
        $actVerb = $isEditApproved ? 'Edited approved purchase' : 'Approved purchase';
        $prevAct = $isEditApproved ? 'Approved' : 'Pending Approval';
        logActivity($conn, 'Purchase Approvals', "$actVerb #$invoiceNumber", $prevAct, "Committed " . count($dbItems) . " item(s), Total: ₹" . number_format((float)$recalculatedInvoiceTotal, 2));

        echo json_encode([
            'status' => 'success',
            'message' => ($isEditApproved ? 'Approved purchase invoice #' : 'Purchase invoice #') . $invoiceNumber . ' updated & stock recalculated!',
            'invoice_id' => $invoiceId,
            'grand_total' => $recalculatedInvoiceTotal,
            'items_updated' => count($dbItems)
        ]);
    } catch (Exception $e) {
        $conn->rollback();
        echo json_encode(['status' => 'error', 'message' => 'Failed to approve invoice: ' . $e->getMessage()]);
    }
    exit;
}

echo json_encode(['status' => 'error', 'message' => 'Invalid action specified.']);
