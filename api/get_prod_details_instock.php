<?php
include '../src/config/db.php';

if (isset($_POST['product_id'])) {

    $product_id = (int)$_POST['product_id'];

    $query = $conn->query("
        SELECT
            product_name,
            calculation_mode,
            weight,
            size,
            COALESCE(quantity, 0) as current_stock
        FROM products
        WHERE product_id = $product_id
    ");

    if ($query && $query->num_rows > 0) {

        $row = $query->fetch_assoc();

        echo json_encode($row);

    } else {

        echo json_encode([
            "product_name" => "",
            "calculation_mode" => "",
            "weight" => "",
            "size" => "",
            "current_stock" => ""
        ]);

    }

}
?>