<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo "<script>alert('Unauthorized: Only administrators can delete products.'); window.history.back();</script>";
    exit;
}

$redirectTo = $_SERVER['HTTP_REFERER'] ?? '/src/views/products/productlist.php';
$redirectToJs = json_encode($redirectTo);

if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];

    // Step 1: Check if the product is linked to any purchase or quotation items
    $check = $conn->query("SELECT * FROM purchase_items WHERE product_id = $product_id");

    if (!$check) {
        die("Error checking product usage: " . $conn->error());
    }

    if ($check->num_rows > 0) {
        // Product is in use - do not delete
        echo "<script>alert('Cannot delete: This product is linked to existing purchase invoices.');
              window.location.href=$redirectToJs;</script>";
        exit;
    }

    $quotationCheck = $conn->query("SELECT * FROM quotation_items WHERE product_id = $product_id");
    if ($quotationCheck && $quotationCheck->num_rows > 0) {
        echo "<script>alert('Cannot delete: This product is linked to existing quotations.');
              window.location.href=$redirectToJs;</script>";
        exit;
    }

    // Step 2: Release the warehouse capacity this product's locations were holding
    $locRes = $conn->query("SELECT location_code, quantity FROM product_locations WHERE product_id = $product_id");
    if ($locRes) {
        while ($locRow = $locRes->fetch_assoc()) {
            $qty = (int)$locRow['quantity'];
            if ($qty > 0) {
                $code = $locRow['location_code'];
                $conn->query("UPDATE warehouse_locations
                    SET used_units = MAX(0, used_units - $qty),
                        status = CASE WHEN used_units - $qty <= 0 THEN 'empty' ELSE status END
                    WHERE location_code = '$code'");
            }
        }
    }

    // Step 3: Remove dependent rows (per-location stock, stock logs, variations, cut pieces) before deleting the product
    $conn->query("DELETE FROM stock_logs WHERE product_id = $product_id");
    $conn->query("DELETE FROM product_locations WHERE product_id = $product_id");
    $conn->query("DELETE FROM product_variations WHERE product_id = $product_id");
    $conn->query("DELETE FROM cut_pieces WHERE product_id = $product_id");

    // Step 4: Delete product if not in use
    $delete = $conn->query("DELETE FROM products WHERE product_id = $product_id");

    if ($delete) {
        echo "<script>alert('Product deleted successfully.');
              window.location.href=$redirectToJs;</script>";
    } else {
        echo "<script>alert('Error deleting product: " . addslashes($conn->error()) . "'); window.location.href=$redirectToJs;</script>";
    }

} else {
    echo "<script>alert('Invalid product ID.'); window.location.href=$redirectToJs;</script>";
}
?>
