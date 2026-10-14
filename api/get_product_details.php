<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

include __DIR__ . '/../src/config/db.php';

if (isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];

    $query = $conn->query("SELECT product_name, calculation_mode, weight, rate, standard_size, location_code, brand_name, COALESCE(quantity, 0) AS stock FROM products WHERE product_id = $product_id");
    if ($query && $query->num_rows > 0) {
        $data = $query->fetch_assoc();
        echo json_encode([
            'product_name'     => $data['product_name'] ?? '',
            'calculation_mode' => $data['calculation_mode'] ?? 'per_piece',
            'weight'           => $data['weight'] ?? '',
            'rate'             => (float)($data['rate'] ?? 0),
            'standard_size'    => $data['standard_size'] ?? '',
            'location_code'    => $data['location_code'] ?? '',
            'brand_name'       => $data['brand_name'] ?? '',
            'stock'            => (float)($data['stock'] ?? 0)
        ]);
    } else {
        echo json_encode(['error' => 'Product not found']);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}
?>
