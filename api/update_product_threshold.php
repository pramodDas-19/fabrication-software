<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

ensureLengthStockSchema($conn);

$productId = (int)($_POST['product_id'] ?? 0);
$threshold = max(0, (int)($_POST['threshold'] ?? 50));

if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product ID.']);
    exit;
}

if ($conn->query("UPDATE products SET stock_threshold = $threshold WHERE product_id = $productId")) {
    echo json_encode(['status' => 'success', 'product_id' => $productId, 'threshold' => $threshold]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
