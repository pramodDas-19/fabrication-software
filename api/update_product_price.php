<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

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

$existing = $conn->query("SELECT product_id FROM products WHERE product_id = $productId");
if (!$existing || $existing->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    exit;
}

if ($conn->query("UPDATE products SET rate = $rate WHERE product_id = $productId")) {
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
