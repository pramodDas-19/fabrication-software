<?php
header('Content-Type: application/json');

include __DIR__ . '/../../config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode([
        "status" => "error",
        "message" => "Unauthorized access."
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $category = $conn->real_escape_string($_POST['category'] ?? '');
    $product_name = $conn->real_escape_string($_POST['product_name'] ?? '');
    $calculation_mode = $conn->real_escape_string($_POST['calculation_mode'] ?? 'Per Piece');
    $weight = $conn->real_escape_string($_POST['weight'] ?? '');
    $rate = (float)($_POST['rate'] ?? 0);
    $size = $conn->real_escape_string($_POST['size'] ?? '');
    $brand_name = $conn->real_escape_string($_POST['brand_name'] ?? '');
    $quantity = (int)($_POST['quantity'] ?? 0);
    $location_code = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));

    // Image Upload (optional)
    $imgFile = '';
    if (isset($_FILES["product_image"]) && !empty($_FILES["product_image"]["name"])) {
        $imgName = $_FILES["product_image"]["name"];
        $target_dir = "../../public/uploads/product_images/";

        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $target_file = $target_dir . basename($imgName);

        if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
            $imgFile = $imgName;
        }
    }

    // Check Category
    $cat_check = $conn->query("SELECT category_id FROM categories WHERE category_name='$category'");

    if ($cat_check && $cat_check->num_rows() > 0) {
        $cat = $cat_check->fetch_assoc();
        $category_id = $cat['category_id'];
    } else {
        $conn->query("INSERT INTO categories(category_name) VALUES('$category')");
        $category_id = $conn->insert_id();
    }

    // Insert Product
    $sql = "INSERT INTO products
            (category_id, product_name, calculation_mode, brand_name, quantity, weight, size, rate, image, location_code)
            VALUES
            ('$category_id','$product_name','$calculation_mode','$brand_name',$quantity,'$weight','$size','$rate','$imgFile','$location_code')";

    if ($conn->query($sql)) {

        $newProductId = $conn->insert_id();

        // Register initial product location if specified
        if ($location_code !== '' && $quantity > 0) {
            $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($newProductId, '$location_code', $quantity)");
            $conn->query("UPDATE warehouse_locations SET status = 'occupied', used_units = used_units + $quantity WHERE location_code = '$location_code'");
        }

        echo json_encode([
            "status" => "success",
            "message" => "Product Added Successfully",
            "product_id" => $newProductId,
            "product_name" => $product_name
        ]);

    } else {

        echo json_encode([
            "status" => "error",
            "message" => $conn->error()
        ]);
    }

} else {

    echo json_encode([
        "status" => "error",
        "message" => "Invalid Request"
    ]);
}
?>
