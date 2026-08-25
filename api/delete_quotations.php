<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only administrators and sales users can delete quotations.']);
    exit;
}

$quotationIds = $_POST['quotation_ids'] ?? [];
if (!is_array($quotationIds)) {
    $quotationIds = [$quotationIds];
}

$quotationIds = array_values(array_unique(array_filter(array_map('intval', $quotationIds), function ($id) {
    return $id > 0;
})));

if (empty($quotationIds)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please select at least one quotation.']);
    exit;
}

$deleted = 0;
$skipped = [];

try {
    $conn->begin_transaction();

    foreach ($quotationIds as $quotationId) {
        $quotationResult = $conn->query("SELECT id, status FROM quotations WHERE id = $quotationId");
        $quotation = $quotationResult ? $quotationResult->fetch_assoc() : null;
        if (!$quotation) {
            continue;
        }

        if (($quotation['status'] ?? '') === 'final') {
            $skipped[] = 'QTN-' . str_pad($quotationId, 4, '0', STR_PAD_LEFT);
            continue;
        }

        $conn->query("DELETE FROM quotation_followups WHERE quotation_id = $quotationId");
        $conn->query("DELETE FROM quotation_items WHERE quotation_id = $quotationId");
        if ($conn->query("DELETE FROM quotations WHERE id = $quotationId")) {
            $deleted++;
        }
    }

    $conn->commit();

    $message = "$deleted quotation(s) deleted.";
    if (!empty($skipped)) {
        $message .= ' Skipped finalized quotations: ' . implode(', ', $skipped) . '.';
    }

    echo json_encode(['status' => 'success', 'message' => $message, 'deleted' => $deleted, 'skipped' => $skipped]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Bulk delete failed.']);
}
