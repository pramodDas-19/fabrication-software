<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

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

        if (isset($prod['current_stock']) && $qty > (float)$prod['current_stock']) {
            throw new Exception(
                "Insufficient stock for \"{$prod['product_name']}\". Available: {$prod['current_stock']}, Requested: $qty."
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

        $amount = $qty * $final_price;

        $items[] = [
            'product_id'  => $product_id,
            'mode'        => $mode,
            'qty'         => $qty,
            'base_price'  => $base_price,
            'adjustment'  => $adjustment,
            'final_price' => $final_price,
            'amount'      => $amount,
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
    $discount_amount = $items_subtotal * ($discount / 100);
    $grand_total     = $items_subtotal + $margin_amount - $discount_amount;

    /* ===============================
       Save Quotation
    ================================ */

    $sql = "
    INSERT INTO quotations
    (
        customer_id,
        quotation_number,
        status,
        total_amount,
        margin_percent,
        discount_percent,
        grand_total,
        created_by,
        created_at
    )
    VALUES
    (
        '$client_id',
        'QUO-" . time() . "',
        '$status',
        '$items_subtotal',
        '$margin',
        '$discount',
        '$grand_total',
        '$created_by',
        DATETIME('now')
    )";

    if (!$conn->query($sql)) {
        throw new Exception($conn->error());
    }

    $quotation_id = $conn->insert_id();

    /* ===============================
       Save Products
    ================================ */

    foreach ($items as $item) {
        $conn->query("
            INSERT INTO quotation_items
            (
                quotation_id,
                product_id,
                mode,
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
            $conn->query("UPDATE products SET quantity = MAX(0, quantity - {$item['qty']}) WHERE product_id = {$item['product_id']}");
            $remarks = "Quotation QUO-" . time() . " Finalized";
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

    header("Location: quotation_list.php?id=".$quotation_id);
    exit;

} catch (Exception $e) {

    $conn->rollback();

    echo "<h3>Error Saving Quotation</h3>";
    echo htmlspecialchars($e->getMessage());
}
?>
