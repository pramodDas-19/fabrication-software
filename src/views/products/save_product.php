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

    $category = $conn->real_escape_string($_POST['category']);
    $product_name = $conn->real_escape_string($_POST['product_name']);
    $calculation_mode = $conn->real_escape_string($_POST['calculation_mode']);
    $weight = $conn->real_escape_string($_POST['weight']);
    $rate = (float)$_POST['rate'];
    $size = $conn->real_escape_string($_POST['size']);

    // Image Upload
    $imgFile = $_FILES["product_image"]["name"];
    $target_dir = "../../public/uploads/product_images/";

    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $target_file = $target_dir . basename($imgFile);

    if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {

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
                (category_id, product_name, calculation_mode, weight, size, rate, image)
                VALUES
                ('$category_id','$product_name','$calculation_mode','$weight','$size','$rate','$imgFile')";

        if ($conn->query($sql)) {

            $newProductId = $conn->insert_id();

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
            "message" => "Image upload failed."
        ]);
    }

} else {

    echo json_encode([
        "status" => "error",
        "message" => "Invalid Request"
    ]);
}
?>
