<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';
require_once __DIR__ . '/../src/config/approval_challan_helper.php';

requireRoles(['admin']);
ensureApprovalAndChallanSchema($conn);

$redirectTo = $_SERVER['HTTP_REFERER'] ?? '/src/views/products/productlist.php';
$redirectToJs = json_encode($redirectTo);

if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    $pRes = $conn->query("SELECT product_name FROM products WHERE product_id = $product_id LIMIT 1");
    $pName = ($pRes && $pRes->num_rows > 0) ? $pRes->fetch_assoc()['product_name'] : "Product #$product_id";

    // Check historical links across purchases, quotations, and sales invoices
    $check = $conn->query("SELECT id FROM purchase_items WHERE product_id = $product_id LIMIT 1");
    $quotationCheck = $conn->query("SELECT id FROM quotation_items WHERE product_id = $product_id LIMIT 1");
    $invoiceCheck = $conn->query("SELECT id FROM sales_invoice_items WHERE product_id = $product_id LIMIT 1");

    $hasHistory = ($check && $check->num_rows > 0)
        || ($quotationCheck && $quotationCheck->num_rows > 0)
        || ($invoiceCheck && $invoiceCheck->num_rows > 0);

    if ($hasHistory) {
        // Safe deactivation/archiving to preserve historical transactions
        $conn->query("UPDATE products SET is_active = 0 WHERE product_id = $product_id");
        logActivity($conn, 'Products', "Archived product #$product_id ($pName) — linked to historical transactions", 'Active', 'Archived');
        echo "<script>alert('Product archived safely (deactivated) because it is linked to historical purchases, quotations, or invoices.');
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
