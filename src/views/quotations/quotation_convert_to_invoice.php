<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/erp_enhancements_helper.php';

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    http_response_code(403);
    exit('Only administrators and sales users can convert quotations to invoices.');
}

$redirect = 'quotation_list.php';
$quotationId = (int)($_GET['id'] ?? 0);
if ($quotationId <= 0) {
    echo "<script>alert('Invalid quotation ID.'); window.location.href='$redirect';</script>";
    exit;
}

$quotationResult = $conn->query("SELECT * FROM quotations WHERE id = $quotationId");
$quotation = $quotationResult ? $quotationResult->fetch_assoc() : null;
if (!$quotation) {
    echo "<script>alert('Quotation not found.'); window.location.href='$redirect';</script>";
    exit;
}
if (($quotation['status'] ?? '') === 'final') {
    echo "<script>alert('This quotation is already converted to an invoice.'); window.location.href='$redirect';</script>";
    exit;
}

try {
    $conn->begin_transaction();

    // Fetch full quotation details
    $quotationResult = $conn->query("SELECT * FROM quotations WHERE id = $quotationId");
    $quotation = $quotationResult ? $quotationResult->fetch_assoc() : null;
    if (!$quotation) {
        throw new Exception("Quotation not found.");
    }
    if (in_array(strtolower($quotation['status'] ?? ''), ['final', 'converted'], true)) {
        throw new Exception("This quotation has already been converted to an invoice.");
    }

    $customerId      = (int)$quotation['customer_id'];
    $totalAmount     = (float)$quotation['total_amount'];
    $marginPercent   = (float)($quotation['margin_percent'] ?? 0);
    $transportCharges = (float)($quotation['transport_charges'] ?? 0);
    $discountPercent = (float)$quotation['discount_percent'];
    $grandTotal      = (float)$quotation['grand_total'];
    $notes           = $conn->real_escape_string($quotation['notes'] ?? '');
    $createdBy       = !empty($quotation['created_by']) ? (int)$quotation['created_by'] : (int)($_SESSION['user']['id'] ?? 1);
    $invoiceDate     = date('Y-m-d');
    $dueDate         = date('Y-m-d', strtotime('+15 days'));

    // Generate unique invoice number: INV-YYMMDD-XXXX
    $empCodeRes = $conn->query("SELECT user_code FROM users WHERE id = $createdBy LIMIT 1");
    $empCodeRow = $empCodeRes ? $empCodeRes->fetch_assoc() : null;
    $empCode = !empty($empCodeRow['user_code']) ? strtoupper(trim($empCodeRow['user_code'])) : ('EMP' . $createdBy);
    $maxInvRes = $conn->query("SELECT COALESCE(MAX(id), 0) AS max_id FROM sales_invoices");
    $nextInvSeq = ($maxInvRes ? (int)$maxInvRes->fetch_assoc()['max_id'] : 0) + 1;
    $candidate = 'INV-' . $empCode . '-' . str_pad((string)$nextInvSeq, 3, '0', STR_PAD_LEFT);
    $baseInvNum = $candidate;
    $checkInv = $conn->query("SELECT id FROM sales_invoices WHERE invoice_number = '$baseInvNum'");
    $invoiceNumber = ($checkInv && $checkInv->num_rows > 0) ? $baseInvNum . '-' . rand(10, 99) : $baseInvNum;

    // 1. Create Sales Invoice
    $insertInvoiceSql = "
        INSERT INTO sales_invoices (
            invoice_number, quotation_id, customer_id, invoice_date, due_date,
            total_amount, margin_percent, discount_percent, transport_charges, grand_total,
            payment_status, delivery_status, payment_method, notes, status, created_by
        ) VALUES (
            '$invoiceNumber', $quotationId, $customerId, '$invoiceDate', '$dueDate',
            $totalAmount, $marginPercent, $discountPercent, $transportCharges, $grandTotal,
            'unpaid', 'pending', 'cash', '$notes', 'active', $createdBy
        )
    ";

    if (!$conn->query($insertInvoiceSql)) {
        throw new Exception("Failed to create sales invoice: " . $conn->error());
    }

    $invoiceId = $conn->insert_id();

    // 2. Fetch quotation items
    $itemsResult = $conn->query("
        SELECT qi.*, p.product_name, COALESCE(p.quantity, 0) AS current_stock
        FROM quotation_items qi
        LEFT JOIN products p ON p.product_id = qi.product_id
        WHERE qi.quotation_id = $quotationId
    ");

    $items = [];
    if ($itemsResult) {
        while ($row = $itemsResult->fetch_assoc()) {
            $items[] = $row;
        }
    }

    if (empty($items)) {
        throw new Exception("This quotation has no line items to convert.");
    }

    // 3. Insert into sales_invoice_items & deduct inventory (Option B: allows conversion even if stock is 0 / backordered)
    foreach ($items as $item) {
        $productId  = (int)$item['product_id'];
        $qty        = (float)$item['quantity'];
        $mode       = $conn->real_escape_string($item['mode'] ?? '');
        $weight     = (float)($item['weight'] ?? 0);
        $size       = $conn->real_escape_string($item['size'] ?? '');
        $basePrice  = (float)($item['base_price'] ?? $item['rate'] ?? 0);
        $adjustment = (float)($item['adjustment'] ?? 0);
        $finalPrice = (float)($item['final_price'] ?? $item['rate'] ?? 0);
        $rate       = (float)($item['rate'] ?? 0);
        $amount     = (float)($item['amount'] ?? $item['total'] ?? 0);
        $total      = (float)($item['total'] ?? $item['amount'] ?? 0);

        require_once __DIR__ . '/../../config/length_stock_helper.php';
        ensureLengthStockSchema($conn);
        $lengthLabel = trim((string)($item['length_label'] ?? ''));
        $lenEsc      = $conn->real_escape_string($lengthLabel);
        $descEsc     = $conn->real_escape_string(trim((string)($item['item_description'] ?? '')));

        $insertItemSql = "
            INSERT INTO sales_invoice_items (
                invoice_id, product_id, mode, length_label, item_description, quantity, weight, size,
                base_price, adjustment, final_price, rate, amount, total
            ) VALUES (
                $invoiceId, $productId, '$mode', '$lenEsc', '$descEsc', $qty, $weight, '$size',
                $basePrice, $adjustment, $finalPrice, $rate, $amount, $total
            )
        ";

        if (!$conn->query($insertItemSql)) {
            throw new Exception("Failed to record invoice item for product #$productId: " . $conn->error());
        }

        // Deduct inventory (per-length bucket or total product stock, allowing negative/backorder)
        if ($lengthLabel !== '') {
            deductProductLengthStock($conn, $productId, $lengthLabel, $qty);
        } else {
            $conn->query("UPDATE products SET quantity = quantity - $qty WHERE product_id = $productId");
        }

        $lenNote = $lengthLabel !== '' ? " [$lengthLabel]" : '';
        $remarks = "Quotation QTN-" . str_pad($quotationId, 4, '0', STR_PAD_LEFT) . " converted to Invoice " . $invoiceNumber . $lenNote;
        $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($productId, 'OUT', $qty, '" . $conn->real_escape_string($remarks) . "')");

        // Cut-Piece tracking (Method 2: Per Running Meter cut-piece rule)
        $modeLower = strtolower($mode);
        if ($modeLower === 'per running meter' || strpos($modeLower, 'meter') !== false) {
            $stdLength = 6.0;
            if (preg_match('/(\d+(\.\d+)?)\s*(m|mtr|meter)/i', $size, $matches)) {
                $stdLength = (float)$matches[1];
            }
            if ($qty < $stdLength && $qty > 0) {
                $remLength = $stdLength - $qty;
                $conn->query("INSERT INTO cut_pieces (product_id, original_length, remaining_length, quantity, notes)
                              VALUES ($productId, $stdLength, $remLength, 1, 'Logged from Quotation to Invoice Conversion ($invoiceNumber)')");
            }
        }
    }

    // 4. Mark quotation as converted
    $conn->query("UPDATE quotations SET status = 'converted' WHERE id = $quotationId");

    $conn->commit();
    $qNumLog = "QTN-" . str_pad($quotationId, 4, '0', STR_PAD_LEFT);
    logActivity($conn, 'Quotations', "Converted $qNumLog to Invoice $invoiceNumber", 'Status: Quotation', "Invoice $invoiceNumber (₹" . number_format((float)$grandTotal, 2) . ")");

    // Redirect to Invoice View with success toast
    header("Location: ../invoices/invoice_view.php?id=" . $invoiceId . "&converted=1");
    exit;

} catch (Exception $e) {
    $conn->rollback();
    $message = addslashes($e->getMessage());
    echo "<script>alert('Unable to convert to invoice: $message'); window.location.href='$redirect';</script>";
    exit;
}
