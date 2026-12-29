<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/erp_enhancements_helper.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    echo "Unauthorized access.";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: quotation_create.php");
    exit;
}

$created_by = (int)$_SESSION['user']['id'];

$conn->begin_transaction();

try {

    /* ===============================
       Customer Details
    ================================ */

    $client_id = isset($_POST['client_id']) ? intval($_POST['client_id']) : 0;

    if ($client_id <= 0) {
        throw new Exception("Please select a customer.");
    }

    $margin   = isset($_POST['margin']) ? floatval($_POST['margin']) : 0;
    $transport_charges = isset($_POST['transport_charges']) ? floatval($_POST['transport_charges']) : 0;
    $discount = isset($_POST['discount']) ? floatval($_POST['discount']) : 0;

    $status = isset($_POST['save_final']) ? 'final' : 'draft';

    /* ===============================
       Fetch Customer Details
    ================================ */

    $customer = $conn->query("
        SELECT *
        FROM customers
        WHERE id = '$client_id'
    ");

    if (!$customer || $customer->num_rows == 0) {
        throw new Exception("Customer not found.");
    }

    $cust = $customer->fetch_assoc();

    $client_name    = $conn->real_escape_string($cust['name']);
    $client_phone   = $conn->real_escape_string($cust['phone']);
    $client_company = $conn->real_escape_string($cust['company'] ?? '');
    $client_address = $conn->real_escape_string($cust['address']);

    /* ===============================
       Validate Products & Stock (server-side, before saving anything)
    ================================ */

    if (empty($_POST['product_id'])) {
        throw new Exception("Please add at least one product to the quotation.");
    }

    $items = []; // validated rows we'll actually insert

    foreach ($_POST['product_id'] as $i => $product_id) {

        $product_id = intval($product_id);
        if ($product_id == 0) {
            continue;
        }

        $qty = isset($_POST['quantity'][$i]) ? floatval($_POST['quantity'][$i]) : 0;
        if ($qty <= 0) {
            continue;
        }

        $prodRes = $conn->query("
            SELECT product_name, calculation_mode, rate, quantity as current_stock
            FROM products
            WHERE product_id = $product_id
        ");

        if (!$prodRes || $prodRes->num_rows == 0) {
            throw new Exception("One of the selected products could not be found.");
        }

        $prod = $prodRes->fetch_assoc();

        // Enforce strict stock check only when directly finalizing (which deducts inventory).
        // Draft quotations can be saved with any requested quantity regardless of current stock.
        if ($status === 'final' && isset($prod['current_stock']) && $qty > (float)$prod['current_stock']) {
            throw new Exception(
                "Insufficient stock for \"{$prod['product_name']}\". Available: {$prod['current_stock']}, Requested: $qty. Please save as a Draft quotation instead."
            );
        }

        $mode = $conn->real_escape_string(trim($_POST['mode'][$i] ?? $prod['calculation_mode']));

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
        $sell_by = trim((string)($_POST['sell_by'][$i] ?? ''));
        $item_description = trim((string)($_POST['item_description'][$i] ?? ''));
        $amount = (isset($_POST['subtotal'][$i]) && $_POST['subtotal'][$i] !== '' && floatval($_POST['subtotal'][$i]) > 0)
            ? floatval($_POST['subtotal'][$i])
            : ($qty * $final_price);

        $items[] = [
            'product_id'       => $product_id,
            'mode'             => $mode,
            'length_label'     => $length_label,
            'sell_by'          => $sell_by,
            'item_description' => $item_description,
            'qty'              => $qty,
            'base_price'       => $base_price,
            'adjustment'       => $adjustment,
            'final_price'      => $final_price,
            'amount'           => $amount,
        ];
    }

    if (empty($items)) {
        throw new Exception("Please add at least one valid product with a quantity greater than zero.");
    }

    $items_subtotal = 0;
    foreach ($items as $item) {
        $items_subtotal += $item['amount'];
    }

    $margin_amount   = $items_subtotal * ($margin / 100);
    $discount_amount = max(0, (float)$discount);
    $transport_gst   = round($transport_charges * 0.18, 2);
    $grand_total     = $items_subtotal + $transport_charges + $transport_gst + $margin_amount - $discount_amount;

    /* ===============================
       Save Quotation (with Employee ID)
    ================================ */

    $created_at = date('Y-m-d H:i:s');
    $empId = (int)($_SESSION['user']['id'] ?? 1);
    $empCode = !empty($_SESSION['user']['user_code']) ? strtoupper(trim($_SESSION['user']['user_code'])) : ('EMP' . $empId);
    $maxRes = $conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM quotations");
    $nextSeq = ($maxRes ? (int)$maxRes->fetch_assoc()['max_id'] : 0) + 1;
    $quotation_number = '';
    for ($attempt = 0; $attempt < 20; $attempt++) {
        $candidate = 'QTN-' . $empCode . '-' . str_pad((string)($nextSeq + $attempt), 3, '0', STR_PAD_LEFT);
        $dup = $conn->query("SELECT id FROM quotations WHERE quotation_number = '$candidate'");
        if (!$dup || $dup->num_rows === 0) {
            $quotation_number = $candidate;
            break;
        }
    }
    if ($quotation_number === '') {
        $quotation_number = 'QTN-' . $empCode . '-' . rand(100, 999);
    }

    $sql = "
    INSERT INTO quotations
    (
        customer_id,
        quotation_number,
        status,
        total_amount,
        margin_percent,
        discount_percent,
        transport_charges,
        grand_total,
        created_by,
        created_at
    )
    VALUES
    (
        '$client_id',
        '$quotation_number',
        '$status',
        '$items_subtotal',
        '$margin',
        '$discount',
        '$transport_charges',
        '$grand_total',
        '$created_by',
        '$created_at'
    )";

    if (!$conn->query($sql)) {
        throw new Exception($conn->error());
    }

    $quotation_id = $conn->insert_id();

    /* ===============================
       Save Products
    ================================ */

    require_once __DIR__ . '/../../config/length_stock_helper.php';
    ensureLengthStockSchema($conn);

    foreach ($items as $item) {
        $lenEsc = $conn->real_escape_string($item['length_label'] ?? '');
        $sellByEsc = $conn->real_escape_string($item['sell_by'] ?? '');
        $descEsc = $conn->real_escape_string($item['item_description'] ?? '');
        $conn->query("
            INSERT INTO quotation_items
            (
                quotation_id,
                product_id,
                mode,
                length_label,
                sell_by,
                item_description,
                quantity,
                base_price,
                adjustment,
                final_price,
                rate,
                total,
                amount
            )
            VALUES
            (
                '$quotation_id',
                '{$item['product_id']}',
                '{$item['mode']}',
                '$lenEsc',
                '$sellByEsc',
                '$descEsc',
                '{$item['qty']}',
                '{$item['base_price']}',
                '{$item['adjustment']}',
                '{$item['final_price']}',
                '{$item['final_price']}',
                '{$item['amount']}',
                '{$item['amount']}'
            )
        ");

        // Deduct inventory & record audit log if status is final
        if ($status === 'final') {
            $conn->query("UPDATE products SET quantity = CASE WHEN quantity >= {$item['qty']} THEN quantity - {$item['qty']} ELSE 0 END WHERE product_id = {$item['product_id']}");
            $remarks = "Quotation " . $quotation_number . " Finalized";
            $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ({$item['product_id']}, 'OUT', {$item['qty']}, '$remarks')");
            
            // Check for Cut-Piece tracking (Method 2: Per Running Meter cut-piece rule)
            if (strtolower($item['mode']) === 'per running meter' || strpos(strtolower($item['mode']), 'meter') !== false) {
                // If fractional cutting occurred (e.g. standard piece 6m, sold 2m -> 4m cut piece remaining)
                $stdLength = 6.0;
                $soldLength = (float)$item['qty'];
                if ($soldLength < $stdLength && $soldLength > 0) {
                    $remLength = $stdLength - $soldLength;
                    $conn->query("INSERT INTO cut_pieces (product_id, original_length, remaining_length, quantity, notes) 
                                  VALUES ({$item['product_id']}, $stdLength, $remLength, 1, 'Logged from Quotation Finalization')");
                }
            }
        }
    }

    /* ===============================
       Save Follow-up
    ================================ */

    if (!empty($_POST['followup_date'])) {

        $followup_date = $conn->real_escape_string(
            $_POST['followup_date']
        );

        $method = $conn->real_escape_string(
            $_POST['method']
        );

        $notes = $conn->real_escape_string(
            $_POST['notes']
        );

        $conn->query("
            INSERT INTO quotation_followups
            (
                quotation_id,
                followup_date,
                method,
                notes
            )
            VALUES
            (
                '$quotation_id',
                '$followup_date',
                '$method',
                '$notes'
            )
        ");
    }

    $conn->commit();
    logActivity($conn, 'Quotations', "Created quotation $quotation_number", '', "₹" . number_format((float)$grand_total, 2) . " (" . count($items) . " items)");

    header("Location: quotation_list.php?id=".$quotation_id);
    exit;

} catch (Exception $e) {

    $conn->rollback();

    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <title>Quotation Error</title>
        <?php include __DIR__ . '/../partials/head.php'; ?>
    </head>
    <body style="background:#f1f5f9; display:flex; align-items:center; justify-content:center; min-height:100vh; padding:20px; font-family:'Inter',sans-serif;">
        <div style="background:#fff; max-width:540px; width:100%; border-radius:14px; padding:32px; box-shadow:0 10px 30px rgba(0,0,0,0.08); text-align:center; border:1px solid #e2e8f0;">
            <div style="width:64px; height:64px; border-radius:50%; background:#fee2e2; color:#ef4444; display:flex; align-items:center; justify-content:center; font-size:28px; margin:0 auto 18px;">
                <i class="fas fa-exclamation-triangle"></i>
            </div>
            <h4 style="color:#0f172a; font-weight:700; margin-bottom:12px; font-size:20px;">Unable to Save Quotation</h4>
            <p style="color:#475569; font-size:14px; line-height:1.6; margin-bottom:24px; background:#f8fafc; padding:12px; border-radius:8px; border:1px solid #e2e8f0;">
                <?= htmlspecialchars($e->getMessage()) ?>
            </p>
            <button onclick="window.history.back()" class="btn btn-primary" style="padding:10px 24px; border-radius:8px; font-weight:600; background:linear-gradient(135deg, #185A9E, #ED812F); border:none;">
                <i class="fas fa-arrow-left me-1"></i> Go Back & Fix
            </button>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
