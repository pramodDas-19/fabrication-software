<?php
include '../src/config/db.php';

if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];

    // Step 1: Check if the product is linked to any purchase_items
    $check = $conn->query("SELECT * FROM purchase_items WHERE product_id = $product_id");

    if (!$check) {
        die("Error checking product usage: " . $conn->error());
    }

    if ($check->num_rows > 0) {
        // Product is in use - do not delete
        echo "<script>alert('❌ Cannot delete: This product is linked to existing purchase invoices.'); 
              window.location.href='categorylist.php';</script>";
        exit;
    }

    // Step 2: Delete product if not in use
    $delete = $conn->query("DELETE FROM products WHERE product_id = $product_id");

    if ($delete) {
        echo "<script>alert('✅ Product deleted successfully.'); 
              window.location.href='categorylist.php';</script>";
    } else {
        echo "<script>alert('❌ Error deleting product: " . $conn->error() . "');</script>";
    }

} else {
    echo "<script>alert('Invalid product ID.'); window.location.href='categorylist.php';</script>";
}
?>
