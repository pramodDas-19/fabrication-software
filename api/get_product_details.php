<?php
include __DIR__ . '/../src/config/db.php';

if (isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];

    $query = $conn->query("SELECT calculation_mode, weight, rate, size, COALESCE(quantity, 0) AS stock FROM products WHERE product_id = $product_id");
    if ($query && $query->num_rows > 0) {
        $data = $query->fetch_assoc();
        echo json_encode([
            'calculation_mode' => $data['calculation_mode'] ?? '',
            'weight'   => $data['weight'] ?? '',
            'rate'     => $data['rate'] ?? 0,
            'size'     => $data['size'] ?? '',
            'stock'    => $data['stock'] ?? 0
        ]);
    } else {
        echo json_encode([]);
    }
} else {
    echo json_encode([]);
}
?>
