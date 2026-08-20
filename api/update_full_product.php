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

$productId = (int)($_POST['product_id'] ?? 0);
if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product is required.']);
    exit;
}

$existing = $conn->query("SELECT image FROM products WHERE product_id = $productId");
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
$storageLocation = strtoupper(trim($conn->real_escape_string($_POST['storage_location'] ?? '')));
$zone          = trim($conn->real_escape_string($_POST['zone'] ?? ''));

if ($categoryId <= 0 || $productName === '' || $measurementMethod === '' || $size === '' || $sellingPrice <= 0 || $storageLocation === '') {
    echo json_encode(['status' => 'error', 'message' => 'Category, Product Name, Measurement Method, Size, Selling Price and Storage Location are required.']);
    exit;
}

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

$locCheck = $conn->query("SELECT location_code FROM warehouse_locations WHERE location_code = '$storageLocation'");
if (!$locCheck || $locCheck->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Selected storage location not found.']);
    exit;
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
    echo json_encode([
        'status' => 'success',
        'message' => 'Product updated successfully.',
        'product_id' => $productId
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
