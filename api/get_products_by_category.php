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

$sql = "SELECT p.product_id, p.product_name, p.calculation_mode, p.weight,
               COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS size,
               p.rate, p.quantity, p.location_code, p.grid_code, p.brand_name,
               p.category_id, c.category_name,
               p.subcategory_id, s.subcategory_name
        FROM products p
        LEFT JOIN categories c ON c.category_id = p.category_id
        LEFT JOIN subcategories s ON s.subcategory_id = p.subcategory_id";

if ($categoryId > 0) {
    $sql .= " WHERE p.category_id = $categoryId";
    if ($subcategoryId > 0) {
        $sql .= " AND p.subcategory_id = $subcategoryId";
    }
}
$sql .= " ORDER BY p.product_name ASC";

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
            'grid' => $row['grid_code'] ?? '',
            'brand' => $row['brand_name'] ?? '',
            'category_id' => (int)($row['category_id'] ?? 0),
            'category' => $row['category_name'] ?? '',
            'subcategory_id' => (int)($row['subcategory_id'] ?? 0),
            'subcategory' => $row['subcategory_name'] ?? ''
        ];
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error()]);
    exit;
}

echo json_encode(['status' => 'success', 'data' => $products]);
?>
