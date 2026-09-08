<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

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

    $itemsResult = $conn->query("
        SELECT qi.product_id, qi.mode, qi.quantity, p.product_name, COALESCE(p.quantity, 0) AS current_stock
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

    foreach ($items as $item) {
        $qty = (float)$item['quantity'];
        if ($qty > (float)$item['current_stock']) {
            throw new Exception(
                "Insufficient stock for \"{$item['product_name']}\". Available: {$item['current_stock']}, Required: $qty."
            );
        }
    }

    foreach ($items as $item) {
        $productId = (int)$item['product_id'];
        $qty = (float)$item['quantity'];
        $mode = strtolower($item['mode'] ?? '');

        $conn->query("UPDATE products SET quantity = MAX(0, quantity - $qty) WHERE product_id = $productId");

        $remarks = "Quotation QTN-" . str_pad($quotationId, 4, '0', STR_PAD_LEFT) . " converted to invoice";
        $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($productId, 'OUT', $qty, '$remarks')");

        // Cut-Piece tracking (Method 2: Per Running Meter cut-piece rule)
        if ($mode === 'per running meter' || strpos($mode, 'meter') !== false) {
            $stdLength = 6.0;
            if ($qty < $stdLength && $qty > 0) {
                $remLength = $stdLength - $qty;
                $conn->query("INSERT INTO cut_pieces (product_id, original_length, remaining_length, quantity, notes)
                              VALUES ($productId, $stdLength, $remLength, 1, 'Logged from Quotation to Invoice Conversion')");
            }
        }
    }

    $conn->query("UPDATE quotations SET status = 'final' WHERE id = $quotationId");

    $conn->commit();
    echo "<script>alert('Quotation converted to invoice successfully. Stock has been deducted.'); window.location.href='$redirect';</script>";
} catch (Exception $e) {
    $conn->rollback();
    $message = addslashes($e->getMessage());
    echo "<script>alert('Unable to convert to invoice: $message'); window.location.href='$redirect';</script>";
}
