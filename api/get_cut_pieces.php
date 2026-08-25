<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$productId = isset($_GET['product_id']) ? intval($_GET['product_id']) : 0;
$location = isset($_GET['location_code']) ? trim($_GET['location_code']) : '';

$where = ["1=1"];

if ($search !== '') {
    $searchEsc = $conn->real_escape_string($search);
    $where[] = "(p.product_name LIKE '%$searchEsc%' OR c.category_name LIKE '%$searchEsc%' OR cp.notes LIKE '%$searchEsc%' OR cp.location_code LIKE '%$searchEsc%')";
}

if ($productId > 0) {
    $where[] = "cp.product_id = $productId";
}

if ($location !== '') {
    $locEsc = $conn->real_escape_string($location);
    $where[] = "cp.location_code = '$locEsc'";
}

$whereClause = implode(' AND ', $where);

$query = "
    SELECT cp.*, 
           p.product_name, 
           p.calculation_mode, 
           p.brand_name,
           p.rate AS product_rate,
           c.category_name,
           s.subcategory_name
    FROM cut_pieces cp
    LEFT JOIN products p ON cp.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
    WHERE $whereClause
    ORDER BY cp.created_at DESC, cp.id DESC
";

$res = $conn->query($query);
$pieces = [];

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $pieces[] = $row;
    }
}

echo json_encode(['status' => 'success', 'data' => $pieces]);
?>
