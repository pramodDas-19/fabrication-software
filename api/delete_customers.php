<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only administrators and sales users can delete customers.']);
    exit;
}

$customerIds = $_POST['customer_ids'] ?? [];
if (!is_array($customerIds)) {
    $customerIds = [$customerIds];
}

$customerIds = array_values(array_unique(array_filter(array_map('intval', $customerIds), function ($id) {
    return $id > 0;
})));

if (empty($customerIds)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please select at least one customer.']);
    exit;
}

$deleted = 0;
$skipped = [];

try {
    $conn->begin_transaction();

    foreach ($customerIds as $customerId) {
        $customerResult = $conn->query("SELECT name FROM customers WHERE id = $customerId");
        $customer = $customerResult ? $customerResult->fetch_assoc() : null;
        if (!$customer) {
            continue;
        }

        $quotationLinks = $conn->query("SELECT id FROM quotations WHERE customer_id = $customerId LIMIT 1");
        if ($quotationLinks && $quotationLinks->num_rows > 0) {
            $skipped[] = $customer['name'];
            continue;
        }

        if ($conn->query("DELETE FROM customers WHERE id = $customerId")) {
            $deleted++;
        }
    }

    $conn->commit();

    $message = "$deleted customer(s) deleted.";
    if (!empty($skipped)) {
        $message .= ' Skipped because they are linked to quotations: ' . implode(', ', $skipped) . '.';
    }

    echo json_encode(['status' => 'success', 'message' => $message, 'deleted' => $deleted, 'skipped' => $skipped]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Bulk delete failed.']);
}
