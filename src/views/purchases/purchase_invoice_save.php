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

    $locations        = $_POST['location_code'] ?? [];

    for ($i = 0; $i < count($product_ids); $i++) {
        $product_id = (int)$product_ids[$i];
        $mode = $conn->real_escape_string($modes[$i] ?? '');
        $quantity = (int)$quantities[$i];
        $size = $conn->real_escape_string($sizes[$i] ?? '');
        $weight = (float)($weights[$i] ?? 0);
        $price = (float)($prices[$i] ?? 0);
        $additional_info = $conn->real_escape_string($additional_infos[$i] ?? '');
        $location_code   = isset($locations[$i]) ? strtoupper(trim($conn->real_escape_string($locations[$i]))) : '';
        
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
        $remarks = "Purchase Invoice #$invoice_no" . ($additional_info ? " - $additional_info" : "");
        $sql_log = "INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                    VALUES ($product_id, 'IN', $quantity, '" . $conn->real_escape_string($remarks) . "')";
        $conn->query($sql_log);

        // Step 3c: Unified Pricing Rule & Product Stock Update (BRD Section 7)
        // Whenever a new shipment arrives, the selling rate updates across ALL existing stock for that product
        $rate_update = ($price > 0) ? ", rate = $price" : "";
        $loc_update  = ($location_code !== '') ? ", location_code = '$location_code'" : "";
        $sql_update  = "UPDATE products SET quantity = quantity + $quantity $rate_update $loc_update WHERE product_id = $product_id";
        $conn->query($sql_update);

        // Step 3d: Update warehouse location storage
        if ($location_code !== '') {
            // Update or insert into product_locations
            $chkLoc = $conn->query("SELECT id FROM product_locations WHERE product_id = $product_id AND location_code = '$location_code'");
            if ($chkLoc && $chkLoc->num_rows > 0) {
                $now = date('Y-m-d H:i:s');
                $conn->query("UPDATE product_locations SET quantity = quantity + $quantity, updated_at = '$now' WHERE product_id = $product_id AND location_code = '$location_code'");
            } else {
                $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($product_id, '$location_code', $quantity)");
            }
            // Update warehouse location status to occupied/partial
            $locRes = $conn->query("SELECT capacity, used_units FROM warehouse_locations WHERE location_code = '$location_code'");
            $locInfo = ($locRes) ? $locRes->fetch_assoc() : null;
            $cap = (int)($locInfo['capacity'] ?? 500);
            $newUsed = ((float)($locInfo['used_units'] ?? 0)) + $quantity;
            $newStatus = ($newUsed <= 0) ? 'empty' : (($newUsed < $cap) ? 'partial' : 'occupied');
            $conn->query("UPDATE warehouse_locations SET status = '$newStatus', used_units = $newUsed WHERE location_code = '$location_code'");
        }
    }

    echo "<script>alert('Purchase invoice saved successfully. Unified pricing rule applied and stock/locations updated.'); window.location.href='inventory.php';</script>";
} else {
    echo "Invalid request.";
}
?>
