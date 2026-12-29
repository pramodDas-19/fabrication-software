<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

requireRoles(['admin'], true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
$rate = isset($_POST['rate']) && is_numeric($_POST['rate']) ? (float)$_POST['rate'] : null;

if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product is required.']);
    exit;
}

if ($rate === null || $rate < 0) {
    echo json_encode(['status' => 'error', 'message' => 'Enter a valid price.']);
    exit;
}

$existing = $conn->query("SELECT product_id, product_name, rate FROM products WHERE product_id = $productId");
if (!$existing || $existing->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    exit;
}
$row = $existing->fetch_assoc();
$oldRate = (float)($row['rate'] ?? 0);

if ($conn->query("UPDATE products SET rate = $rate WHERE product_id = $productId")) {
    @$conn->query("UPDATE product_length_stock SET rate = $rate WHERE product_id = $productId");
    logActivity(
        $conn,
        'Products',
        "Updated price for {$row['product_name']}",
        '₹' . number_format($oldRate, 2),
        '₹' . number_format($rate, 2)
    );
    echo json_encode([
        'status' => 'success',
        'message' => 'Price updated.',
        'product_id' => $productId,
        'rate' => $rate,
        'rate_formatted' => number_format($rate, 2)
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
