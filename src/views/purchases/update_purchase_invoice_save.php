<?php
include __DIR__ . '/../../config/db.php';

if (isset($_GET['id'])) {
    $invoice_id = (int)$_GET['id'];

    // Fetch existing invoice and item data
    $invoice_sql = $conn->query("SELECT * FROM purchase_invoices WHERE id = $invoice_id OR purchase_id = $invoice_id");
    $item_sql = $conn->query("SELECT * FROM purchase_items WHERE purchase_invoice_id = $invoice_id OR invoice_id = $invoice_id");

    if (!$invoice_sql || $invoice_sql->num_rows == 0 || !$item_sql || $item_sql->num_rows == 0) {
        echo "Invalid Invoice ID.";
        exit;
    }

    $invoice = $invoice_sql->fetch_assoc();
    $item = $item_sql->fetch_assoc();

} elseif ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $invoice_id = (int)($_POST['purchase_id'] ?? $_POST['invoice_id'] ?? 0);

    $product_id = (int)$_POST['product_id'];
    $item_id = (int)($_POST['item_id'] ?? 0);
    
    $party_name      = $conn->real_escape_string($_POST['party_name'] ?? '');
    $invoice_date    = $_POST['invoice_date'] ?? '';
    $invoice_no      = $conn->real_escape_string($_POST['invoice_no'] ?? '');
    $delivery        = $conn->real_escape_string($_POST['delivery_details'] ?? '');
    $mode            = $conn->real_escape_string($_POST['mode'] ?? '');
    $quantity        = (int)($_POST['quantity'] ?? 0);
    $size            = $conn->real_escape_string($_POST['size'] ?? '');
    $weight          = $conn->real_escape_string($_POST['weight'] ?? '');
    $price           = (float)($_POST['price'] ?? 0);
    $additional_info = $conn->real_escape_string($_POST['additional_info'] ?? '');

    $driver_name     = $conn->real_escape_string($_POST['driver_name'] ?? '');
    $vehicle_no      = $conn->real_escape_string($_POST['vehicle_no'] ?? '');
    $driver_contact  = $conn->real_escape_string($_POST['driver_contact'] ?? '');

    // Get previous quantity to update stock
    $prev_qty = 0;
    $prev_q = $conn->query("SELECT quantity FROM purchase_items WHERE purchase_invoice_id = $invoice_id OR invoice_id = $invoice_id");
    if ($prev_q && $prev_q->num_rows) {
        $row = $prev_q->fetch_assoc();
        $prev_qty = (int)$row['quantity'];
    }

    // Update invoice
    $update_invoice = "UPDATE purchase_invoices SET 
        party_name = '$party_name', invoice_no = '$invoice_no', invoice_date = '$invoice_date', 
        delivery_details = '$delivery', driver_name = '$driver_name', vehicle_no = '$vehicle_no', 
        driver_contact = '$driver_contact' 
        WHERE id = $invoice_id OR purchase_id = $invoice_id";

    if (!$conn->query($update_invoice)) {
        die("Invoice Update Error: " . $conn->error());
    }

    // Update item
    $item_where = ($item_id > 0) ? "id = $item_id" : "(purchase_invoice_id = $invoice_id OR invoice_id = $invoice_id)";
    $update_item = "UPDATE purchase_items SET 
        product_id = $product_id, mode = '$mode', quantity = $quantity, 
        additional_info = '$additional_info', size = '$size', weight = '$weight', rate = $price 
        WHERE $item_where";

    if (!$conn->query($update_item)) {
        die("Item Update Error: " . $conn->error());
    }

    // Update stock: remove old quantity, add new
    $adjust_stock = "UPDATE products SET quantity = quantity - $prev_qty + $quantity WHERE product_id = $product_id";
    $conn->query($adjust_stock);

    echo "<script>alert('Invoice updated successfully.'); window.location.href='inventory.php';</script>";
    exit;
} else {
    echo "Invalid access.";
    exit;
}
?>
