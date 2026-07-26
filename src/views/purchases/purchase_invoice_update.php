<?php
include __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    // Sanitize and collect input
    $purchase_id     = (int) ($_POST['purchase_id'] ?? $_POST['invoice_id'] ?? 0);
    $party_name      = $conn->real_escape_string($_POST['party_name']);
    $invoice_date    = $_POST['invoice_date'];
    $invoice_no      = $conn->real_escape_string($_POST['invoice_no']);
    $delivery_details = $conn->real_escape_string($_POST['delivery_details']);
    $driver_name     = $conn->real_escape_string($_POST['driver_name']);
    $vehicle_no      = $conn->real_escape_string($_POST['vehicle_no']);
    $driver_contact  = $conn->real_escape_string($_POST['driver_contact']);

    $product_id      = (int) $_POST['product_id'];
    $mode            = $conn->real_escape_string($_POST['mode']);
    $quantity        = (int) $_POST['quantity'];
    $size            = $conn->real_escape_string($_POST['size']);
    $weight          = $conn->real_escape_string($_POST['weight']);
    $price           = $conn->real_escape_string($_POST['price']);
    $additional_info = $conn->real_escape_string($_POST['additional_info']);

    // Update purchase_invoices table
    $sql_invoice = "UPDATE purchase_invoices SET
        party_name = '$party_name',
        invoice_date = '$invoice_date',
        invoice_no = '$invoice_no',
        delivery_details = '$delivery_details',
        driver_name = '$driver_name',
        vehicle_no = '$vehicle_no',
        driver_contact = '$driver_contact'
        WHERE id = $purchase_id OR purchase_id = $purchase_id";

    if (!$conn->query($sql_invoice)) {
        die("Invoice Update Error: " . $conn->error());
    }

    // Update purchase_items table
    $sql_item = "UPDATE purchase_items SET
        product_id = $product_id,
        mode = '$mode',
        quantity = $quantity,
        size = '$size',
        weight = '$weight',
        rate = '$price',
        additional_info = '$additional_info'
        WHERE purchase_invoice_id = $purchase_id OR invoice_id = $purchase_id";

    if (!$conn->query($sql_item)) {
        die("Item Update Error: " . $conn->error());
    }

    echo "<script>alert('Purchase invoice updated successfully.'); window.location.href='inventory.php';</script>";
} else {
    echo "Invalid request.";
}
?>
