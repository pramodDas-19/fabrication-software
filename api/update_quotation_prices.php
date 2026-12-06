<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !in_array(strtolower($_SESSION['user']['role'] ?? ''), ['admin', 'sales'], true)) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

ensureLengthStockSchema($conn);

$quotationId = (int)($_POST['quotation_id'] ?? 0);
if ($quotationId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid quotation ID.']);
    exit;
}

$qRes = $conn->query("SELECT * FROM quotations WHERE id = $quotationId LIMIT 1");
if (!$qRes || $qRes->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Quotation not found.']);
    exit;
}
$q = $qRes->fetch_assoc();
if (strtolower($q['status'] ?? '') === 'converted') {
    echo json_encode(['status' => 'error', 'message' => 'Converted quotations cannot be updated.']);
    exit;
}

$conn->begin_transaction();
try {
    $itemsRes = $conn->query("
        SELECT qi.*, p.product_name, p.rate AS prod_rate, p.weight AS prod_weight,
               p.calculation_mode, COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size
        FROM quotation_items qi
        INNER JOIN products p ON p.product_id = qi.product_id
        WHERE qi.quotation_id = $quotationId
    ");

    $itemsSubtotal = 0.0;
    $updatedCount = 0;

    if ($itemsRes) {
        while ($it = $itemsRes->fetch_assoc()) {
            $itemId = (int)$it['id'];
            $pid = (int)$it['product_id'];
            $qty = (float)($it['quantity'] ?? 0);
            $adj = (float)($it['adjustment'] ?? 0);
            $mode = strtolower(trim((string)($it['mode'] ?: $it['calculation_mode'] ?: 'per_piece')));
            $lenLabel = trim((string)($it['length_label'] ?? ''));

            $latestRate = (float)$it['prod_rate'];
            $unitWeight = (float)preg_replace('/[^0-9.]/', '', (string)($it['prod_weight'] ?? ''));

            if ($lenLabel !== '') {
                $escLen = $conn->real_escape_string($lenLabel);
                $lRes = $conn->query("SELECT rate, weight_per_piece FROM product_length_stock WHERE product_id = $pid AND length_label = '$escLen' LIMIT 1");
                if ($lRes && $lRes->num_rows > 0) {
                    $lr = $lRes->fetch_assoc();
                    if ((float)$lr['rate'] > 0) $latestRate = (float)$lr['rate'];
                    if ((float)$lr['weight_per_piece'] > 0) $unitWeight = (float)$lr['weight_per_piece'];
                }
            }

            $oldBase = (float)($it['base_price'] ?? $it['rate'] ?? 0);
            if (abs($latestRate - $oldBase) > 0.009) {
                $updatedCount++;
            }

            $newFinal = $latestRate + $adj;
            $amount = $qty * $newFinal;
            if (($mode === 'weight_x_cost' || $mode === 'weight x cost') && $unitWeight > 0) {
                $amount = $qty * $newFinal * $unitWeight;
            } elseif ($mode === 'per_foot' && preg_match('/(\d+(?:\.\d+)?)\s*ft/i', ($it['standard_size'] ?? '') . ' ' . ($it['product_name'] ?? ''), $fm)) {
                $amount = $qty * $newFinal * (float)$fm[1];
            }
            $amount = round($amount, 2);
            $itemsSubtotal += $amount;

            $conn->query("
                UPDATE quotation_items
                SET base_price = $latestRate,
                    final_price = $newFinal,
                    rate = $newFinal,
                    amount = $amount,
                    total = $amount
                WHERE id = $itemId
            ");
        }
    }

    $marginPct = (float)($q['margin_percent'] ?? 0);
    $discountAmt = max(0, (float)($q['discount_percent'] ?? 0));
    $transport = (float)($q['transport_charges'] ?? 0);
    $transportGst = round($transport * 0.18, 2);
    $marginAmt = $itemsSubtotal * ($marginPct / 100);
    $grandTotal = round($itemsSubtotal + $transport + $transportGst + $marginAmt - $discountAmt, 2);

    $conn->query("UPDATE quotations SET total_amount = $itemsSubtotal, grand_total = $grandTotal WHERE id = $quotationId");
    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'updated_count' => $updatedCount,
        'grand_total' => $grandTotal,
        'message' => 'Quotation prices updated to latest rates.'
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
