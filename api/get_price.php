<?php
include '../src/config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (!isset($_SESSION['user'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$product_id = (int)($_GET['product_id'] ?? 0);

if ($product_id <= 0) {
    echo json_encode(['error' => 'Invalid product']);
    exit;
}

$sql = "
    SELECT p.rate,
           p.calculation_mode,
           COALESCE(p.quantity, 0) AS stock
    FROM products p
    WHERE p.product_id = $product_id
";

$result = $conn->query($sql);

if ($result && ($row = $result->fetch_assoc())) {
    echo json_encode([
        'rate' => $row['rate'],
        'calculation_mode' => $row['calculation_mode'],
        'stock' => $row['stock']
    ]);
} else {
    echo json_encode(['error' => 'Product not found']);
}