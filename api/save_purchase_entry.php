<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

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
$paymentTerms    = trim($conn->real_escape_string($_POST['payment_terms'] ?? ''));
$dueDate         = trim($conn->real_escape_string($_POST['due_date'] ?? ''));
$taxRate         = (float)($_POST['tax_rate'] ?? 0);
$discount        = (float)($_POST['discount'] ?? 0);

if ($supplierName === '' || $invoiceNumber === '' || $invoiceDate === '') {
    echo json_encode(['status' => 'error', 'message' => 'Supplier, Invoice Number, and Invoice Date are required.']);
    exit;
}

$approvalMode   = trim($_POST['approval_mode'] ?? 'direct');
$approvalStatus = 'pending_approval';

// --- Line items (one purchase invoice can contain multiple products) ---
$productIds       = $_POST['product_id'] ?? [];
$quantities       = $_POST['quantity'] ?? [];
$weightsPerPiece  = $_POST['weight_per_piece'] ?? $_POST['weight'] ?? [];
$rates            = $_POST['rate'] ?? [];
$costs            = $_POST['cost'] ?? [];
$locationsIn      = $_POST['location'] ?? [];
$gridsIn          = $_POST['grid'] ?? [];
$lengthLabelsIn   = $_POST['length_label'] ?? [];
$bundleMetersIn   = $_POST['bundle_meters'] ?? [];
$notesArr         = $_POST['notes'] ?? [];

if (!is_array($productIds) || empty($productIds)) {
    echo json_encode(['status' => 'error', 'message' => 'Please add at least one product to the invoice.']);
    exit;
}

$items = [];
foreach ($productIds as $i => $rawProductId) {
    $productId = (int)$rawProductId;
    if ($productId <= 0) {
        continue;
    }

    $quantity        = (int)($quantities[$i] ?? 0);
    $weightPerPiece  = (float)($weightsPerPiece[$i] ?? 0);
    $rate            = (float)($rates[$i] ?? 0);
    $totalCost       = (float)($costs[$i] ?? 0);
    $storageLocation = strtoupper(trim($conn->real_escape_string($locationsIn[$i] ?? '')));
    $storageGrid     = strtoupper(trim($conn->real_escape_string($gridsIn[$i] ?? '')));
    if ($storageLocation !== '' && $storageGrid === '') {
        $storageGrid = $storageLocation . '-G1';
    }

    if ($quantity <= 0 || $storageLocation === '') {
        continue;
    }

    $prodRes = $conn->query("SELECT product_id, product_name, calculation_mode FROM products WHERE product_id = $productId");
    if (!$prodRes || $prodRes->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => "Product ID $productId not found."]);
        exit;
    }
    $prod = $prodRes->fetch_assoc();

    $rawLen = trim((string)($lengthLabelsIn[$i] ?? ''));
    if ($rawLen !== '' && preg_match('/^(\d+(?:\.\d+)?)\s*(?:ft|feet)?$/i', $rawLen, $lm)) {
        $rawLen = $lm[1] . ' ft';
    }
    $bundleMeters = (float)($bundleMetersIn[$i] ?? 0);
    $bundleRate   = (float)($_POST['bundle_rate'][$i] ?? 0);

    $calcMode = $prod['calculation_mode'] ?? 'per_piece';
    if ($calcMode === 'per_bundle' && $bundleRate <= 0 && $rate > 0) {
        $bundleRate = $rate;
    }
    $isWeightBased = in_array($calcMode, ['per_kg', 'weight_x_cost', 'Weight x Cost'], true);

    // Calculate total cost or rate if one was omitted
    if ($totalCost <= 0 && $rate > 0) {
        if ($isWeightBased && $weightPerPiece > 0) {
            $totalCost = round($quantity * $weightPerPiece * $rate, 2);
        } elseif ($calcMode === 'per_foot' && preg_match('/(\d+(?:\.\d+)?)\s*ft/i', $rawLen, $fm)) {
            $totalCost = round($quantity * (float)$fm[1] * $rate, 2);
        } elseif ($calcMode === 'per_bundle') {
            $totalCost = round($quantity * ($bundleRate > 0 ? $bundleRate : $rate), 2);
        } elseif ($calcMode === 'per_meter') {
            $totalCost = $bundleRate > 0
                ? round($quantity * $bundleRate, 2)
                : ($bundleMeters > 0 ? round($quantity * $bundleMeters * $rate, 2) : round($quantity * $rate, 2));
        } else {
            $totalCost = round($quantity * $rate, 2);
        }
    } elseif ($rate <= 0 && $totalCost > 0) {
        $rate = round($totalCost / $quantity, 2);
    }

    if ($totalCost < 0) {
        $totalCost = 0;
    }

    $locCheck = $conn->query("SELECT location_code FROM warehouse_locations WHERE location_code = '$storageLocation'");
    if (!$locCheck || $locCheck->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => "Storage location '$storageLocation' not found for product '{$prod['product_name']}'."]);
        exit;
    }

    $totalWeight = $weightPerPiece > 0 ? round($quantity * $weightPerPiece, 2) : 0;
    $notes = trim($conn->real_escape_string($notesArr[$i] ?? ''));

    $items[] = [
        'product_id'       => $productId,
        'product_name'     => $prod['product_name'],
        'mode'             => $calcMode,
        'quantity'         => $quantity,
        'weight_per_piece' => $weightPerPiece,
        'weight'           => $totalWeight,
        'rate'             => $rate,
        'cost'             => $totalCost,
        'location'         => $storageLocation,
        'grid'             => $storageGrid,
        'length_label'     => $rawLen,
        'bundle_meters'    => $bundleMeters,
        'bundle_rate'      => $bundleRate,
        'notes'            => $notes,
    ];
}

if (empty($items)) {
    echo json_encode(['status' => 'error', 'message' => 'Please add at least one valid product with quantity, rate/cost and storage location.']);
    exit;
}

$itemsTotal = round(array_sum(array_column($items, 'cost')), 2);
$invoiceTotal = $itemsTotal;
$grandTotal = $netAmount > 0 ? $netAmount : $invoiceTotal;

$conn->begin_transaction();

try {
    $dueDateSql = $dueDate !== '' ? "'$dueDate'" : 'NULL';
    $sql_invoice = "INSERT INTO purchase_invoices
        (invoice_number, invoice_no, invoice_date, supplier_name, party_name, delivery_details, driver_name, vehicle_no, driver_contact, total_amount, grand_total, payment_terms, due_date, tax_rate, discount, net_amount, approval_status)
        VALUES
        ('$invoiceNumber', '$invoiceNumber', '$invoiceDate', '$supplierName', '$supplierName', '$deliveryDetails', '$driverName', '$vehicleNumber', '$driverContact', $invoiceTotal, $grandTotal, '$paymentTerms', $dueDateSql, $taxRate, $discount, $netAmount, '$approvalStatus')";

    if (!$conn->query($sql_invoice)) {
        throw new Exception($conn->error());
    }

    $invoiceId = $conn->insert_id();
    $totalQuantity = 0;

    foreach ($items as $item) {
        $productId       = $item['product_id'];
        $mode            = $conn->real_escape_string($item['mode']);
        $quantity        = $item['quantity'];
        $weight          = $item['weight'];
        $cost            = $item['cost'];
        $rate            = $item['rate'];
        $storageLocation = $item['location'];
        $storageGrid     = $item['grid'] ?? '';
        $lengthLabel     = trim((string)($item['length_label'] ?? ''));
        $bundleMeters    = (float)($item['bundle_meters'] ?? 0);
        $bundleRate      = (float)($item['bundle_rate'] ?? 0);
        $notes           = $item['notes'];
        $infoPayload     = json_encode(['storage_location' => $storageLocation, 'storage_grid' => $storageGrid, 'length_label' => $lengthLabel, 'bundle_meters' => $bundleMeters, 'bundle_rate' => $bundleRate, 'notes' => $notes]);

        $sql_item = "INSERT INTO purchase_items
            (invoice_id, purchase_invoice_id, product_id, mode, quantity, weight, rate, amount, total, additional_info)
            VALUES
            ($invoiceId, $invoiceId, $productId, '$mode', $quantity, $weight, $rate, $cost, $cost, '" . $conn->real_escape_string($infoPayload) . "')";

        if (!$conn->query($sql_item)) {
            throw new Exception($conn->error());
        }

        // Only commit stock directly if approval status is 'approved'
        if ($approvalStatus === 'approved') {
            require_once __DIR__ . '/../src/config/length_stock_helper.php';
            $lenSuffix = $lengthLabel !== '' ? " [$lengthLabel]" : '';
            $remarks = "Purchase Invoice #$invoiceNumber" . $lenSuffix . ($notes ? " - $notes" : "");
            $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($productId, 'IN', $quantity, '" . $conn->real_escape_string($remarks) . "')");

            // Unified Pricing Rule: this shipment's rate becomes the new rate for all stock of this product
            $conn->query("UPDATE products SET quantity = quantity + $quantity, rate = $rate, bundle_rate = $bundleRate, location_code = '$storageLocation' WHERE product_id = $productId");

            if ($lengthLabel !== '') {
                $perPcWt = ($weight > 0 && $quantity > 0) ? round($weight / $quantity, 3) : 0;
                upsertProductLengthStock($conn, $productId, $lengthLabel, $quantity, $perPcWt, $rate);
            }

            $chkLoc = $conn->query("SELECT id FROM product_locations WHERE product_id = $productId AND location_code = '$storageLocation'");
            if ($chkLoc && $chkLoc->num_rows > 0) {
                $now = date('Y-m-d H:i:s');
                $conn->query("UPDATE product_locations SET quantity = quantity + $quantity, updated_at = '$now' WHERE product_id = $productId AND location_code = '$storageLocation'");
            } else {
                $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($productId, '$storageLocation', $quantity)");
            }
            $conn->query("UPDATE warehouse_locations SET status = 'occupied', used_units = used_units + $quantity WHERE location_code = '$storageLocation'");
        }

        $totalQuantity += $quantity;
    }

    $conn->commit();
    logActivity($conn, 'Purchase Entry', "Submitted purchase #$invoiceNumber ($supplierName)", "Status: $approvalStatus", count($items) . " item(s), Qty: $totalQuantity, Total: ₹" . number_format((float)$grandTotal, 2));

    echo json_encode([
        'status' => 'success',
        'message' => ($approvalStatus === 'pending_approval')
            ? 'Purchase entry submitted for Admin approval successfully.'
            : 'Purchase entry saved successfully and stock updated.',
        'approval_status' => $approvalStatus,
        'invoice_id' => $invoiceId,
        'items_count' => count($items),
        'total_quantity' => $totalQuantity,
        'items' => array_map(function ($it) {
            return ['product_name' => $it['product_name'], 'rate' => $it['rate']];
        }, $items)
    ]);
} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
