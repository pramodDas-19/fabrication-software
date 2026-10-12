<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$productIds = $_POST['product_ids'] ?? [];
if (!is_array($productIds)) {
    $productIds = [$productIds];
}

$productIds = array_values(array_unique(array_filter(array_map('intval', $productIds), function ($id) {
    return $id > 0;
})));

$rate = isset($_POST['rate']) && is_numeric($_POST['rate']) ? (float)$_POST['rate'] : null;

if (empty($productIds)) {
    echo json_encode(['status' => 'error', 'message' => 'Please select at least one product.']);
    exit;
}

if ($rate === null || $rate < 0) {
    echo json_encode(['status' => 'error', 'message' => 'Enter a valid price.']);
    exit;
}

$idList = implode(',', $productIds);

if ($conn->query("UPDATE products SET rate = $rate WHERE product_id IN ($idList)")) {
    echo json_encode([
        'status' => 'success',
        'message' => count($productIds) . ' product(s) updated to ₹' . number_format($rate, 2) . '.',
        'product_ids' => $productIds,
        'rate' => $rate,
        'rate_formatted' => number_format($rate, 2)
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
