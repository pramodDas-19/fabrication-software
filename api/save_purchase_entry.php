<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

// --- Invoice fields ---
$supplierName    = trim($conn->real_escape_string($_POST['supplier_name'] ?? ''));
$invoiceNumber   = trim($conn->real_escape_string($_POST['invoice_number'] ?? ''));
$invoiceDate     = trim($conn->real_escape_string($_POST['invoice_date'] ?? ''));
$invoiceTotal    = (float)($_POST['invoice_total'] ?? 0);
$netAmount       = (float)($_POST['net_amount'] ?? 0);
$deliveryDetails = trim($conn->real_escape_string($_POST['delivery_details'] ?? ''));
$driverName      = trim($conn->real_escape_string($_POST['driver_name'] ?? ''));
$vehicleNumber   = trim($conn->real_escape_string($_POST['vehicle_number'] ?? ''));
$driverContact   = trim($conn->real_escape_string($_POST['driver_contact'] ?? ''));

// --- Product/line fields ---
$productId       = (int)($_POST['product_id'] ?? 0);
$measurementMethod = trim($conn->real_escape_string($_POST['measurement_method'] ?? ''));
$quantity        = (int)($_POST['quantity'] ?? 0);
$totalWeight     = (float)($_POST['total_weight'] ?? 0);
$totalCost       = (float)($_POST['total_cost'] ?? 0);
$costNotes       = trim($conn->real_escape_string($_POST['cost_notes'] ?? ''));
$storageLocation = strtoupper(trim($conn->real_escape_string($_POST['storage_location'] ?? '')));

if ($supplierName === '' || $invoiceNumber === '' || $invoiceDate === '' || $deliveryDetails === '' || $driverName === '' || $vehicleNumber === '') {
    echo json_encode(['status' => 'error', 'message' => 'Supplier, Invoice Number, Invoice Date, Delivery Details, Driver Name and Vehicle Number are required.']);
    exit;
}

if ($productId <= 0 || $quantity <= 0 || $totalCost <= 0 || $storageLocation === '') {
    echo json_encode(['status' => 'error', 'message' => 'Product, Quantity, Total Cost and Storage Location are required.']);
    exit;
}

$prodCheck = $conn->query("SELECT product_id FROM products WHERE product_id = $productId");
if (!$prodCheck || $prodCheck->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Selected product not found.']);
    exit;
}

$locCheck = $conn->query("SELECT location_code FROM warehouse_locations WHERE location_code = '$storageLocation'");
if (!$locCheck || $locCheck->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Selected storage location not found.']);
    exit;
}

// Simple model: cost per unit = total cost spread across the quantity received
$rate = $totalCost / $quantity;
$grandTotal = $netAmount > 0 ? $netAmount : $invoiceTotal;

$conn->begin_transaction();

try {
    $sql_invoice = "INSERT INTO purchase_invoices
        (invoice_number, invoice_no, invoice_date, supplier_name, party_name, delivery_details, driver_name, vehicle_no, driver_contact, total_amount, grand_total)
        VALUES
        ('$invoiceNumber', '$invoiceNumber', '$invoiceDate', '$supplierName', '$supplierName', '$deliveryDetails', '$driverName', '$vehicleNumber', '$driverContact', $invoiceTotal, $grandTotal)";

    if (!$conn->query($sql_invoice)) {
        throw new Exception($conn->error());
    }

    $invoiceId = $conn->insert_id();

    $mode = $conn->real_escape_string($measurementMethod);
    $sql_item = "INSERT INTO purchase_items
        (invoice_id, purchase_invoice_id, product_id, mode, quantity, weight, rate, amount, total, additional_info)
        VALUES
        ($invoiceId, $invoiceId, $productId, '$mode', $quantity, $totalWeight, $rate, $totalCost, $totalCost, '$costNotes')";

    if (!$conn->query($sql_item)) {
        throw new Exception($conn->error());
    }

    $remarks = "Purchase Invoice #$invoiceNumber" . ($costNotes ? " - $costNotes" : "");
    $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($productId, 'IN', $quantity, '" . $conn->real_escape_string($remarks) . "')");

    // Unified Pricing Rule: this shipment's rate becomes the new rate for all stock of this product
    $conn->query("UPDATE products SET quantity = quantity + $quantity, rate = $rate, location_code = '$storageLocation' WHERE product_id = $productId");

    $chkLoc = $conn->query("SELECT id FROM product_locations WHERE product_id = $productId AND location_code = '$storageLocation'");
    if ($chkLoc && $chkLoc->num_rows > 0) {
        $conn->query("UPDATE product_locations SET quantity = quantity + $quantity, updated_at = DATETIME('now') WHERE product_id = $productId AND location_code = '$storageLocation'");
    } else {
        $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($productId, '$storageLocation', $quantity)");
    }
    $conn->query("UPDATE warehouse_locations SET status = 'occupied', used_units = used_units + $quantity WHERE location_code = '$storageLocation'");

    $conn->commit();

    echo json_encode([
        'status' => 'success',
        'message' => 'Purchase entry saved successfully.',
        'invoice_id' => $invoiceId,
        'rate' => $rate
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
