<?php
if (file_exists('../src/config/db.php')) {
    include '../src/config/db.php';
} else {
    include '../../config/db.php';
}

if (isset($_GET['product_id'])) {
    $product_id = (int)$_GET['product_id'];

    $query = $conn->query("SELECT calculation_mode, weight, rate, size FROM products WHERE product_id = $product_id");
    if ($query && $query->num_rows > 0) {
        $data = $query->fetch_assoc();
        echo json_encode([
            'mode'     => $data['calculation_mode'] ?? '',
            'weight'   => $data['weight'] ?? '',
            'price'    => $data['rate'] ?? 0,
            'size'     => $data['size'] ?? ''
        ]);
    } else {
        echo json_encode([]);
    }
} else {
    echo json_encode([]);
}
?>
