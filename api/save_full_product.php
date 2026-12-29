<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';
require_once __DIR__ . '/../src/config/approval_challan_helper.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

requireRoles(['admin', 'manager'], true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$categoryId    = (int)($_POST['category_id'] ?? 0);
$subcategoryId = (int)($_POST['subcategory_id'] ?? 0);
$productName   = trim($conn->real_escape_string($_POST['product_name'] ?? ''));
$brand         = trim($conn->real_escape_string($_POST['brand'] ?? ''));
$qualityGrade  = trim($conn->real_escape_string($_POST['quality_grade'] ?? ''));
$measurementMethod = trim($conn->real_escape_string($_POST['measurement_method'] ?? ''));
$size          = trim($conn->real_escape_string($_POST['size'] ?? ''));
$standardSize  = trim($conn->real_escape_string($_POST['standard_size'] ?? ''));
$weightPerPiece = trim($conn->real_escape_string($_POST['weight_per_piece'] ?? ''));
$specifications = trim($conn->real_escape_string($_POST['specifications'] ?? ''));
$colour        = trim($conn->real_escape_string($_POST['colour'] ?? ''));
$basePrice     = (float)($_POST['base_price'] ?? 0);
$sellingPrice  = (float)($_POST['selling_price'] ?? 0);
$bundleRate    = (float)($_POST['bundle_rate'] ?? 0);
$standardLen   = (float)($_POST['standard_length'] ?? 0);
$productCode   = trim($conn->real_escape_string($_POST['product_code'] ?? ''));
$stockThresh   = (int)($_POST['stock_threshold'] ?? 50);
if ($stockThresh < 0) $stockThresh = 50;
$priceUnit     = trim($conn->real_escape_string($_POST['price_unit'] ?? ''));
$description   = trim($conn->real_escape_string($_POST['description'] ?? ''));
$orderingInstructions = trim($conn->real_escape_string($_POST['ordering_instructions'] ?? ''));
$deliveryInstructions = trim($conn->real_escape_string($_POST['delivery_instructions'] ?? ''));

// Price handling: Base price / Rate is the primary figure; Selling price defaults to Base price if left blank
if ($basePrice <= 0 && $sellingPrice > 0) {
    $basePrice = $sellingPrice;
}
if ($sellingPrice <= 0 && $basePrice > 0) {
    $sellingPrice = $basePrice;
}

// Default price unit based on measurement method if not set
if ($priceUnit === '') {
    if ($measurementMethod === 'weight_x_cost') {
        $priceUnit = 'per_kg';
    } elseif ($measurementMethod === 'per_bundle') {
        $priceUnit = 'per_bundle';
    } elseif ($measurementMethod === 'per_meter') {
        $priceUnit = 'per_meter';
    } elseif ($measurementMethod === 'per_foot') {
        $priceUnit = 'per_foot';
    } else {
        $priceUnit = 'per_piece';
    }
}

// Warehouse locations: parallel arrays of location code / quantity / zone, one entry per row added in the form
$rawLocations = $_POST['locations'] ?? [];
$rawQtys      = $_POST['location_qty'] ?? [];
$rawZones     = $_POST['location_zone'] ?? [];

$locationEntries = [];
foreach ($rawLocations as $i => $locCode) {
    $locCode = strtoupper(trim($conn->real_escape_string($locCode)));
    if ($locCode === '') {
        continue;
    }
    $qty = (int)($rawQtys[$i] ?? 0);
    if ($qty < 0) {
        $qty = 0;
    }
    $zoneVal = trim($conn->real_escape_string($rawZones[$i] ?? ''));
    $locationEntries[] = ['code' => $locCode, 'qty' => $qty, 'zone' => $zoneVal];
}

if ($categoryId <= 0 || $productName === '' || $measurementMethod === '' || $size === '' || $sellingPrice <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Category, Product Name, Measurement Method, Size, and Price/Rate are required.']);
    exit;
}

foreach ($locationEntries as $entry) {
    $locCheck = $conn->query("SELECT location_code FROM warehouse_locations WHERE location_code = '{$entry['code']}'");
    if (!$locCheck || $locCheck->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => "Storage location '{$entry['code']}' not found."]);
        exit;
    }
}

$storageLocation = !empty($locationEntries) ? $locationEntries[0]['code'] : 'UNASSIGNED';
$zone = !empty($locationEntries) ? $locationEntries[0]['zone'] : '';
$totalQuantity = !empty($locationEntries) ? array_sum(array_column($locationEntries, 'qty')) : 0;

$catCheck = $conn->query("SELECT category_id FROM categories WHERE category_id = $categoryId");
if (!$catCheck || $catCheck->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Selected category not found.']);
    exit;
}

if ($subcategoryId > 0) {
    $subCheck = $conn->query("SELECT subcategory_id FROM subcategories WHERE subcategory_id = $subcategoryId AND category_id = $categoryId");
    if (!$subCheck || $subCheck->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Selected sub-category does not belong to the chosen category.']);
        exit;
    }
}

// Image Upload (optional)
$imgFile = '';
if (isset($_FILES['product_image']) && !empty($_FILES['product_image']['name']) && $_FILES['product_image']['error'] === UPLOAD_ERR_OK) {
    $imgName = basename($_FILES['product_image']['name']);
    $targetDir = __DIR__ . '/../public/uploads/product_images/';

    if (!is_dir($targetDir)) {
        mkdir($targetDir, 0777, true);
    }

    $targetFile = $targetDir . $imgName;

    if (move_uploaded_file($_FILES['product_image']['tmp_name'], $targetFile)) {
        $imgFile = $imgName;
    }
}

// If non-Admin (Manager or Inventory), route product creation to Centralized Admin Approval
if (!isAdminRole()) {
    $proposed = [
        'category_id' => $categoryId,
        'subcategory_id' => $subcategoryId > 0 ? $subcategoryId : null,
        'product_name' => $_POST['product_name'] ?? '',
        'brand_name' => $_POST['brand'] ?? '',
        'product_code' => $_POST['product_code'] ?? '',
        'calculation_mode' => $measurementMethod,
        'size' => $_POST['size'] ?? '',
        'standard_size' => $_POST['standard_size'] ?? '',
        'standard_length' => $standardLen,
        'weight' => $_POST['weight_per_piece'] ?? '',
        'specifications' => $_POST['specifications'] ?? '',
        'colour' => $_POST['colour'] ?? '',
        'rate' => $sellingPrice,
        'base_price' => $basePrice,
        'bundle_rate' => $bundleRate,
        'price_unit' => $priceUnit,
        'stock_threshold' => $stockThresh,
        'description' => $_POST['description'] ?? '',
        'ordering_instructions' => $_POST['ordering_instructions'] ?? '',
        'delivery_instructions' => $_POST['delivery_instructions'] ?? '',
        'locations' => $locationEntries,
    ];
    $apr = createApprovalRequest(
        $conn,
        'New Product Creation',
        'products',
        0,
        [],
        $proposed,
        'New product request: ' . ($_POST['product_name'] ?? '')
    );
    if ($apr['success']) {
        echo json_encode([
            'status' => 'pending_approval',
            'message' => 'Product submitted for Admin approval (' . $apr['request_number'] . ').',
            'request_number' => $apr['request_number']
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $apr['message']]);
    }
    exit;
}

$subcategoryValue = $subcategoryId > 0 ? $subcategoryId : 'NULL';
$bundleRateSql = $bundleRate > 0 ? $bundleRate : 'NULL';

$sql = "INSERT INTO products
        (category_id, subcategory_id, product_name, calculation_mode, brand_name, quality_grade,
         quantity, weight, size, standard_size, specifications, colour,
         rate, base_price, bundle_rate, price_unit, stock_threshold, description, ordering_instructions, delivery_instructions,
         location_code, zone, image, is_active)
        VALUES
        ($categoryId, $subcategoryValue, '$productName', '$measurementMethod', '$brand', '$qualityGrade',
         $totalQuantity, '$weightPerPiece', '$size', '$standardSize', '$specifications', '$colour',
         $sellingPrice, $basePrice, $bundleRateSql, '$priceUnit', $stockThresh, '$description', '$orderingInstructions', '$deliveryInstructions',
         '$storageLocation', '$zone', '$imgFile', 1)";

if ($conn->query($sql)) {
    $newProductId = $conn->insert_id();

    foreach ($locationEntries as $entry) {
        $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($newProductId, '{$entry['code']}', {$entry['qty']})");
        if ($entry['qty'] > 0) {
            $conn->query("UPDATE warehouse_locations SET status = 'occupied', used_units = used_units + {$entry['qty']} WHERE location_code = '{$entry['code']}'");
        }
    }

    logActivity($conn, 'Products', "Added product #$newProductId: $productName", '', "Rate: ₹" . number_format((float)$sellingPrice, 2) . ", Qty: $totalQuantity");

    echo json_encode([
        'status' => 'success',
        'message' => 'Product added successfully.',
        'product_id' => $newProductId,
        'product_name' => $productName
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
