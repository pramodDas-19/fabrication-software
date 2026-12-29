<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/rbac_helper.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

requireRoles(['admin'], true);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$productId = (int)($_POST['product_id'] ?? 0);
if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product is required.']);
    exit;
}

$existing = $conn->query("SELECT image, quantity FROM products WHERE product_id = $productId");
if (!$existing || $existing->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    exit;
}
$existingProduct = $existing->fetch_assoc();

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

// Warehouse locations: parallel arrays of location code / quantity / zone, one entry per row in the form
$rawLocations = $_POST['locations'] ?? [];
$rawQtys      = $_POST['location_qty'] ?? [];
$rawZones     = $_POST['location_zone'] ?? [];

$newLocationMap = [];
$primaryLocation = null;
$primaryZone = '';
foreach ($rawLocations as $i => $locCode) {
    $locCode = strtoupper(trim($conn->real_escape_string($locCode)));
    if ($locCode === '') {
        continue;
    }
    $qty = (int)($rawQtys[$i] ?? 0);
    $zoneVal = trim($conn->real_escape_string($rawZones[$i] ?? ''));
    if ($primaryLocation === null) {
        $primaryLocation = $locCode;
        $primaryZone = $zoneVal;
    }
    $newLocationMap[$locCode] = ($newLocationMap[$locCode] ?? 0) + $qty;
}

if ($categoryId <= 0 || $productName === '' || $measurementMethod === '' || $sellingPrice < 0) {
    echo json_encode(['status' => 'error', 'message' => 'Category, Product Name, Measurement Method, and valid Price/Rate are required.']);
    exit;
}

foreach (array_keys($newLocationMap) as $locCode) {
    $locCheck = $conn->query("SELECT location_code FROM warehouse_locations WHERE location_code = '$locCode'");
    if (!$locCheck || $locCheck->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => "Storage location '$locCode' not found."]);
        exit;
    }
}

$storageLocation = $primaryLocation !== null ? $primaryLocation : 'UNASSIGNED';
$zone = $primaryZone;
$totalQuantity = !empty($newLocationMap) ? array_sum($newLocationMap) : (float)($existingProduct['quantity'] ?? 0);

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

// Image Upload (optional - keep existing image if no new file provided)
$imgFile = $existingProduct['image'];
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

$subcategoryValue = $subcategoryId > 0 ? $subcategoryId : 'NULL';

$sql = "UPDATE products SET
            category_id = $categoryId,
            subcategory_id = $subcategoryValue,
            product_name = '$productName',
            calculation_mode = '$measurementMethod',
            brand_name = '$brand',
            quality_grade = '$qualityGrade',
            weight = '$weightPerPiece',
            size = '$size',
            standard_size = '$standardSize',
            specifications = '$specifications',
            colour = '$colour',
            quantity = $totalQuantity,
            rate = $sellingPrice,
            base_price = $basePrice,
            price_unit = '$priceUnit',
            description = '$description',
            ordering_instructions = '$orderingInstructions',
            delivery_instructions = '$deliveryInstructions',
            location_code = '$storageLocation',
            zone = '$zone',
            image = '$imgFile'
        WHERE product_id = $productId";

if ($conn->query($sql)) {
    // Reconcile per-location stock: diff old vs new assignments so shared warehouse
    // capacity counters only move by the amount this product's placement actually changed.
    $oldLocationMap = [];
    $oldRes = $conn->query("SELECT location_code, quantity FROM product_locations WHERE product_id = $productId");
    if ($oldRes) {
        while ($oldRow = $oldRes->fetch_assoc()) {
            $code = $oldRow['location_code'];
            $oldLocationMap[$code] = ($oldLocationMap[$code] ?? 0) + (int)$oldRow['quantity'];
        }
    }

    $affectedCodes = array_unique(array_merge(array_keys($oldLocationMap), array_keys($newLocationMap)));
    foreach ($affectedCodes as $code) {
        $delta = ($newLocationMap[$code] ?? 0) - ($oldLocationMap[$code] ?? 0);
        if ($delta !== 0) {
            $conn->query("UPDATE warehouse_locations
                SET used_units = MAX(0, used_units + ($delta)),
                    status = CASE WHEN used_units + ($delta) <= 0 THEN 'empty' ELSE 'occupied' END
                WHERE location_code = '$code'");
        }
    }

    $conn->query("DELETE FROM product_locations WHERE product_id = $productId");
    foreach ($newLocationMap as $code => $qty) {
        $conn->query("INSERT INTO product_locations (product_id, location_code, quantity) VALUES ($productId, '$code', $qty)");
    }

    syncProductTotalFromLengths($conn, $productId);
    logActivity($conn, 'Products', "Updated product #$productId: $productName", '', "Rate: ₹" . number_format((float)$sellingPrice, 2));

    echo json_encode([
        'status' => 'success',
        'message' => 'Product updated successfully.',
        'product_id' => $productId
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
