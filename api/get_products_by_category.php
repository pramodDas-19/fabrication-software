<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$categoryId    = (int)($_GET['category_id'] ?? 0);
$subcategoryId = isset($_GET['subcategory_id']) && $_GET['subcategory_id'] !== '' ? (int)$_GET['subcategory_id'] : 0;

if ($categoryId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Category is required.']);
    exit;
}

if ($subcategoryId > 0) {
    $sql = "SELECT product_id, product_name, calculation_mode, weight, COALESCE(NULLIF(size, ''), standard_size, '') AS size, rate, quantity, location_code, brand_name
            FROM products
            WHERE category_id = $categoryId AND subcategory_id = $subcategoryId
            ORDER BY product_name ASC";
} else {
    $sql = "SELECT product_id, product_name, calculation_mode, weight, COALESCE(NULLIF(size, ''), standard_size, '') AS size, rate, quantity, location_code, brand_name
            FROM products
            WHERE category_id = $categoryId
            ORDER BY product_name ASC";
}

$result = $conn->query($sql);
$products = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $products[] = [
            'id' => (int)$row['product_id'],
            'name' => $row['product_name'],
            'mode' => $row['calculation_mode'],
            'weight' => $row['weight'],
            'size' => $row['size'],
            'rate' => (float)$row['rate'],
            'stock' => (int)$row['quantity'],
            'location' => $row['location_code'] ?? '',
            'brand' => $row['brand_name'] ?? ''
        ];
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error()]);
    exit;
}

echo json_encode(['status' => 'success', 'data' => $products]);
?>
