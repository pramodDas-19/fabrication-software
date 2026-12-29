<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../config/cut_piece_helper.php';
include_once __DIR__ . '/../../config/erp_enhancements_helper.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    echo "Unauthorized access.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: create_invoice.php");
    exit;
}

$created_by = (int)$_SESSION['user']['id'];

$conn->begin_transaction();

try {
    $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;
    if ($client_id <= 0) {
        throw new Exception("Please select a customer.");
    }

    $customerRes = $conn->query("SELECT * FROM customers WHERE id = $client_id");
    if (!$customerRes || $customerRes->num_rows == 0) {
        throw new Exception("Selected customer could not be found.");
    }
    $customer = $customerRes->fetch_assoc();

    $transport_charges = isset($_POST['transport_charges']) ? max(0, floatval($_POST['transport_charges'])) : 0;
    $discount       = isset($_POST['discount']) ? floatval($_POST['discount']) : 0;
    $invoice_date   = !empty($_POST['invoice_date']) ? $conn->real_escape_string($_POST['invoice_date']) : date('Y-m-d');
    $due_date       = !empty($_POST['due_date']) ? $conn->real_escape_string($_POST['due_date']) : date('Y-m-d', strtotime('+15 days'));
    $payment_status = !empty($_POST['payment_status']) ? $conn->real_escape_string($_POST['payment_status']) : 'unpaid';
    $delivery_status = !empty($_POST['delivery_status']) ? $conn->real_escape_string($_POST['delivery_status']) : 'pending';
    if ($delivery_status === 'delivered_unpaid') {
        $payment_status = 'unpaid';
        $delivery_status = 'delivered';
    }
    $payment_method = !empty($_POST['payment_method']) ? $conn->real_escape_string($_POST['payment_method']) : 'cash';
    $notes          = !empty($_POST['notes']) ? $conn->real_escape_string($_POST['notes']) : '';

    if (!isset($_POST['product_id']) || !is_array($_POST['product_id'])) {
        throw new Exception("Please select at least one material.");
    }

    $items = [];
    $total_products = count($_POST['product_id']);

    for ($i = 0; $i < $total_products; $i++) {
        $product_id = intval($_POST['product_id'][$i]);
        $qty        = isset($_POST['quantity'][$i]) ? floatval($_POST['quantity'][$i]) : 0;

        if ($product_id <= 0 || $qty <= 0) {
            continue;
        }

        $prodRes = $conn->query("
            SELECT product_id, product_name, calculation_mode, rate, weight, quantity as current_stock, standard_size
            FROM products
            WHERE product_id = $product_id
        ");

        if (!$prodRes || $prodRes->num_rows == 0) {
            throw new Exception("One of the selected materials could not be found.");
        }

        $prod = $prodRes->fetch_assoc();

        $mode = $conn->real_escape_string(trim($_POST['mode'][$i] ?? $prod['calculation_mode'] ?? 'per_piece'));
        $weight = (float)($prod['weight'] ?? 0);
        $size = $conn->real_escape_string($prod['standard_size'] ?? '');

        $base_price = isset($_POST['base_price'][$i]) && $_POST['base_price'][$i] !== ''
            ? floatval($_POST['base_price'][$i])
            : (float)$prod['rate'];

        $adjustment = isset($_POST['adjustment'][$i]) && $_POST['adjustment'][$i] !== ''
            ? floatval($_POST['adjustment'][$i])
            : 0;

        $final_price = isset($_POST['final_price'][$i]) && $_POST['final_price'][$i] !== ''
            ? floatval($_POST['final_price'][$i])
            : ($base_price + $adjustment);

        $length_label = trim((string)($_POST['length_label'][$i] ?? ''));
        $item_description = trim((string)($_POST['item_description'][$i] ?? ''));
        $fallbackAmount = $qty * $final_price;
        $amount = (isset($_POST['subtotal'][$i]) && $_POST['subtotal'][$i] !== '' && floatval($_POST['subtotal'][$i]) > 0)
            ? floatval($_POST['subtotal'][$i])
            : $fallbackAmount;

        $items[] = [
            'product_id'       => $product_id,
            'mode'             => $mode,
            'length_label'     => $length_label,
            'sell_by'          => trim((string)($_POST['sell_by'][$i] ?? '')),
            'item_description' => $item_description,
            'qty'              => $qty,
            'weight'           => $weight,
            'size'             => $size,
            'base_price'       => $base_price,
            'adjustment'       => $adjustment,
            'final_price'      => $final_price,
            'rate'             => $final_price,
            'amount'           => $amount,
            'allocation'       => !empty($_POST['bundle_allocation'][$i]) ? $_POST['bundle_allocation'][$i] : null,
        ];
    }

    if (empty($items)) {
        throw new Exception("Please add at least one material with a quantity greater than zero.");
    }

    $items_subtotal = 0;
    foreach ($items as $item) {
        $items_subtotal += $item['amount'];
    }

    $discount_amount = max(0, (float)$discount);
    $transport_gst   = round($transport_charges * 0.18, 2);
    $grand_total     = $items_subtotal + $transport_charges + $transport_gst - $discount_amount;

    // Match quotation numbering by including the creating employee's code.
    $empId = (int)($_SESSION['user']['id'] ?? 1);
    $empCode = !empty($_SESSION['user']['user_code'])
        ? strtoupper(trim($_SESSION['user']['user_code']))
        : ('EMP' . $empId);
    $maxRes = $conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM sales_invoices");
    $nextSeq = ($maxRes ? (int)$maxRes->fetch_assoc()['max_id'] : 0) + 1;
    $invoice_number = '';

    for ($attempt = 0; $attempt < 20; $attempt++) {
        $candidate = 'INV-' . $empCode . '-' . str_pad((string)($nextSeq + $attempt), 3, '0', STR_PAD_LEFT);
        $dupCheck = $conn->query("SELECT id FROM sales_invoices WHERE invoice_number = '$candidate'");
        if (!$dupCheck) {
            throw new Exception("Failed to verify invoice number: " . $conn->error());
        }
        if ($dupCheck->num_rows == 0) {
            $invoice_number = $candidate;
            break;
        }
    }

    if ($invoice_number === '') {
        throw new Exception("Unable to generate a unique invoice number. Please try again.");
    }

    $insertInvoice = "
        INSERT INTO sales_invoices (
            invoice_number, quotation_id, customer_id, invoice_date, due_date,
            total_amount, margin_percent, discount_percent, transport_charges, grand_total,
            payment_status, delivery_status, payment_method, notes, status, created_by
        ) VALUES (
            '$invoice_number', NULL, $client_id, '$invoice_date', '$due_date',
            $items_subtotal, 0, $discount, $transport_charges, $grand_total,
            '$payment_status', '$delivery_status', '$payment_method', '$notes', 'active', $created_by
        )
    ";

    if (!$conn->query($insertInvoice)) {
        throw new Exception("Failed to insert invoice record: " . $conn->error());
    }

    $invoice_id = $conn->insert_id();

    // Insert Items & Deduct stock
    foreach ($items as $it) {
        $pid  = $it['product_id'];
        $qty  = $it['qty'];
        $mode = $it['mode'];
        $w    = $it['weight'];
        $s    = $it['size'];
        $bp   = $it['base_price'];
        $adj  = $it['adjustment'];
        $fp   = $it['final_price'];
        $rate = $it['rate'];
        $amt  = $it['amount'];

        require_once __DIR__ . '/../../config/length_stock_helper.php';
        ensureLengthStockSchema($conn);
        $lenEsc = $conn->real_escape_string($it['length_label'] ?? '');
        $descEsc = $conn->real_escape_string($it['item_description'] ?? '');
        $insertItem = "
            INSERT INTO sales_invoice_items (
                invoice_id, product_id, mode, length_label, item_description, quantity, weight, size,
                base_price, adjustment, final_price, rate, amount, total
            ) VALUES (
                $invoice_id, $pid, '$mode', '$lenEsc', '$descEsc', $qty, $w, '$s',
                $bp, $adj, $fp, $rate, $amt, $amt
            )
        ";

        if (!$conn->query($insertItem)) {
            throw new Exception("Failed to insert line item: " . $conn->error());
        }

        // Process Smart Bundle Allocation or Standard Stock Deduction
        $allocData = !empty($it['allocation']) ? json_decode($it['allocation'], true) : null;
        $isWholeBundleSale = (($it['sell_by'] ?? '') === 'bundle');
        if (!$isWholeBundleSale && $allocData && !empty($allocData['applied'])) {
            // 1. Consume selected open cut pieces (handle multi-qty rows without overwriting sibling units)
            if (!empty($allocData['used_pieces'])) {
                foreach ($allocData['used_pieces'] as $up) {
                    $cpId = (int)$up['id'];
                    $mUsed = (float)$up['meters_used'];
                    $origRem = (float)$up['remaining_length'];
                    $newRem = $origRem - $mUsed;
                    $cpRow = $conn->query("SELECT product_id, original_length, quantity, location_code, notes FROM cut_pieces WHERE id = $cpId LIMIT 1")->fetch_assoc();
                    if ($cpRow && (int)$cpRow['quantity'] > 1) {
                        $conn->query("UPDATE cut_pieces SET quantity = quantity - 1 WHERE id = $cpId");
                        if ($newRem > 0.001) {
                            $cpLoc = $conn->real_escape_string($cpRow['location_code'] ?? 'CUT-PIECE');
                            $cpOrig = (float)$cpRow['original_length'];
                            $cpNote = $conn->real_escape_string("Cut from Open Bundle #$cpId for $invoice_number");
                            $conn->query("INSERT INTO cut_pieces (product_id, original_length, remaining_length, quantity, location_code, notes) VALUES ($pid, $cpOrig, $newRem, 1, '$cpLoc', '$cpNote')");
                        }
                    } else {
                        if ($newRem <= 0.001) {
                            $conn->query("DELETE FROM cut_pieces WHERE id = $cpId");
                        } else {
                            $conn->query("UPDATE cut_pieces SET remaining_length = $newRem WHERE id = $cpId");
                        }
                    }
                    $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                                  VALUES ($pid, 'CUT_PIECE_OUT', 1, 'Used $mUsed m from Open Bundle #$cpId for $invoice_number')");
                }
            }

            // 2. Deduct fresh bundles opened (and from original product_locations)
            $freshBundles = (int)($allocData['fresh_bundles_opened'] ?? 0);
            $bundlePid = (int)($allocData['bundle_product_id'] ?? $pid);
            if ($freshBundles > 0) {
                $conn->query("UPDATE products SET quantity = quantity - $freshBundles WHERE product_id = $bundlePid");
                $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                              VALUES ($bundlePid, 'OUT', $freshBundles, 'Opened $freshBundles fresh bundle(s) for meter cut in $invoice_number')");
                $bLocRow = $conn->query("SELECT location_code FROM products WHERE product_id = $bundlePid LIMIT 1")->fetch_assoc();
                if ($bLocRow && !empty($bLocRow['location_code'])) {
                    $bLocEsc = $conn->real_escape_string($bLocRow['location_code']);
                    $conn->query("UPDATE product_locations SET quantity = MAX(0, quantity - $freshBundles), updated_at = CURRENT_TIMESTAMP WHERE product_id = $bundlePid AND UPPER(location_code) = UPPER('$bLocEsc')");
                }
            }

            // 3. Automatically transfer leftover cut-piece to designated CUT-PIECE location
            $remInYard = (float)($allocData['new_remainder_meters'] ?? 0);
            if ($remInYard > 0.001) {
                $stdL = (float)($allocData['std_length'] ?? 15.0);
                transferCutPieceToLocation($conn, $pid, $stdL, $remInYard, 1, "Remaining ($remInYard m) from fresh bundle opened for $invoice_number", 'CUT-PIECE');
                $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                              VALUES ($pid, 'CUT_PIECE_IN', 1, 'Auto-transferred open bundle ($remInYard m) to CUT-PIECE location from $invoice_number')");
            }
        } else {
            // Standard Deduction (per-length bucket or total product stock, allowing negative/backorder)
            if (!empty($it['length_label'])) {
                deductProductLengthStock($conn, $pid, $it['length_label'], $qty);
            } else {
                $conn->query("UPDATE products SET quantity = quantity - $qty WHERE product_id = $pid");
            }
            $lenNote = !empty($it['length_label']) ? " [{$it['length_label']}]" : '';
            $remarks = "Direct Invoice $invoice_number Generated" . $lenNote;
            $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($pid, 'OUT', $qty, '" . $conn->real_escape_string($remarks) . "')");

            // Deduct from product_locations, warehouse_grids & warehouse_locations
            $pLocRow = $conn->query("SELECT location_code, grid_code FROM products WHERE product_id = $pid LIMIT 1")->fetch_assoc();
            if ($pLocRow && !empty($pLocRow['location_code'])) {
                $dLoc  = $conn->real_escape_string($pLocRow['location_code']);
                $dGrid = $conn->real_escape_string($pLocRow['grid_code'] ?: (strtoupper($pLocRow['location_code']) . '-G1'));
                $conn->query("UPDATE product_locations SET quantity = MAX(0, quantity - $qty), updated_at = CURRENT_TIMESTAMP WHERE product_id = $pid AND UPPER(location_code) = UPPER('$dLoc') AND UPPER(COALESCE(grid_code, '')) = UPPER('$dGrid')");
                $gRow = $conn->query("SELECT id, capacity, used_units FROM warehouse_grids WHERE UPPER(location_code) = UPPER('$dLoc') AND UPPER(grid_code) = UPPER('$dGrid') LIMIT 1")->fetch_assoc();
                if ($gRow) {
                    $gNewUsed = max(0, (float)$gRow['used_units'] - $qty);
                    $gCap = max(1, (int)$gRow['capacity']);
                    $gSt = ($gNewUsed <= 0) ? 'empty' : (($gNewUsed < $gCap) ? 'partial' : 'occupied');
                    $conn->query("UPDATE warehouse_grids SET used_units = $gNewUsed, status = '$gSt' WHERE id = " . (int)$gRow['id']);
                }
                $wRow = $conn->query("SELECT id, capacity, used_units FROM warehouse_locations WHERE UPPER(location_code) = UPPER('$dLoc') LIMIT 1")->fetch_assoc();
                if ($wRow) {
                    $wNewUsed = max(0, (float)$wRow['used_units'] - $qty);
                    $wCap = max(1, (int)$wRow['capacity']);
                    $wSt = ($wNewUsed <= 0) ? 'empty' : (($wNewUsed < $wCap) ? 'partial' : 'occupied');
                    $conn->query("UPDATE warehouse_locations SET used_units = $wNewUsed, status = '$wSt' WHERE id = " . (int)$wRow['id']);
                }
            }

            // Cut-Piece tracking (auto-transfer remainder to CUT-PIECE location)
            $modeLower = strtolower($mode);
            if ($modeLower === 'per running meter' || strpos($modeLower, 'meter') !== false) {
                $stdLength = 6.0;
                if ($qty < $stdLength && $qty > 0) {
                    $remLength = $stdLength - $qty;
                    transferCutPieceToLocation($conn, $pid, $stdLength, $remLength, 1, "Logged from Direct Invoice $invoice_number", 'CUT-PIECE');
                }
            }
        }
    }

    $conn->commit();
    logActivity($conn, 'Invoices', "Created Direct Invoice $invoice_number", '', "Grand Total: ₹" . number_format((float)$grand_total, 2));
    header("Location: invoice_view.php?id=" . $invoice_id);
    exit;

} catch (Exception $e) {
    $conn->rollback();
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Invoice Creation Error</title>
        <?php include __DIR__ . '/../partials/head.php'; ?>
    </head>
    <body style="background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; font-family:'Inter',sans-serif;">
        <div style="background:#fff; max-width:540px; width:100%; border-radius:14px; padding:32px; box-shadow:0 10px 30px rgba(0,0,0,0.08); text-align:center; border:1px solid #e2e8f0;">
            <div style="width:64px; height:64px; border-radius:50%; background:#fee2e2; color:#ef4444; display:flex; align-items:center; justify-content:center; font-size:28px; margin:0 auto 18px;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h4 style="color:#0f172a; font-weight:700; margin-bottom:12px; font-size:20px;">Unable to Generate Invoice</h4>
            <p style="color:#475569; font-size:14px; line-height:1.6; margin-bottom:24px; background:#f8fafc; padding:12px; border-radius:8px; border:1px solid #e2e8f0;">
                <?= htmlspecialchars($e->getMessage()) ?>
            </p>
            <button onclick="window.history.back()" class="btn btn-primary" style="padding:10px 24px; border-radius:8px; font-weight:600; background:linear-gradient(135deg, #0f766e, #1E5AA8); border:none;">
                <i class="fas fa-arrow-left me-1"></i> Go Back & Fix
            </button>
        </div>
    </body>
    </html>
    <?php
    exit;
}
