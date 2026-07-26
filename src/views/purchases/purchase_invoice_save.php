<?php
include __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {

    // Step 1: Sanitize invoice & driver details
    $party_name     = $conn->real_escape_string($_POST['party_name']);
    $invoice_date   = $_POST['invoice_date'];
    $invoice_no     = $conn->real_escape_string($_POST['invoice_no']);
    $delivery       = $conn->real_escape_string($_POST['delivery_details']);
    $driver_name    = $conn->real_escape_string($_POST['driver_name']);
    $vehicle_no     = $conn->real_escape_string($_POST['vehicle_no']);
    $driver_contact = $conn->real_escape_string($_POST['driver_contact']);

    // Step 2: Insert into purchase_invoices
    $sql_invoice = "INSERT INTO purchase_invoices (party_name, invoice_no, invoice_date, delivery_details, driver_name, vehicle_no, driver_contact) 
                    VALUES ('$party_name', '$invoice_no', '$invoice_date', '$delivery', '$driver_name', '$vehicle_no', '$driver_contact')";
    if (!$conn->query($sql_invoice)) {
        die("Invoice Error: " . $conn->error());
    }

    $purchase_id = $conn->insert_id();

    // Step 3: Loop through product details
    $product_ids      = $_POST['product_id'];
    $modes            = $_POST['mode'];
    $quantities       = $_POST['quantity'];
    $sizes            = $_POST['size'];
    $weights          = $_POST['weight'];
    $prices           = $_POST['price'];
    $additional_infos = $_POST['additional_info'];

    for ($i = 0; $i < count($product_ids); $i++) {
        $product_id = (int)$product_ids[$i];
        $mode = $conn->real_escape_string($modes[$i]);
        $quantity = (int)$quantities[$i];
        $size = $conn->real_escape_string($sizes[$i]);
        $weight = (float)$weights[$i];
        $price = (float)$prices[$i];
        $additional_info = $conn->real_escape_string($additional_infos[$i]);
        
        if ($product_id <= 0 || $quantity <= 0) {
            continue;
        }

        // Step 3a: Insert into purchase_items
        $sql_item = "INSERT INTO purchase_items (purchase_invoice_id, product_id, mode, quantity, additional_info, size, weight, rate) 
                     VALUES ($purchase_id, $product_id, '$mode', $quantity, '$additional_info', '$size', '$weight', $price)";
        if (!$conn->query($sql_item)) {
            die("Item Insert Error (Row $i): " . $conn->error());
        }

        // Step 3b: Insert into stock_logs
        $sql_log = "INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                    VALUES ($product_id, 'IN', $quantity, '$additional_info')";
        $conn->query($sql_log);

        // Step 3c: Update product stock
        $sql_update = "UPDATE products SET quantity = quantity + $quantity WHERE product_id = $product_id";
        $conn->query($sql_update);
    }

    echo "<script>alert('Purchase invoice saved and stock updated successfully.'); window.location.href='inventory.php';</script>";
} else {
    echo "Invalid request.";
}
?>
