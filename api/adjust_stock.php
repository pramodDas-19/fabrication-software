<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$adjustType = isset($_POST['adjust_type']) ? trim($_POST['adjust_type']) : 'add'; // 'add', 'deduct', 'set'
$quantity = isset($_POST['quantity']) ? (float)$_POST['quantity'] : 0.0;
$locationCode = isset($_POST['location_code']) ? trim($_POST['location_code']) : '';
$remarks = isset($_POST['remarks']) ? trim($_POST['remarks']) : 'Manual Stock Adjustment';

if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product selected.']);
    exit;
}

if ($quantity < 0) {
    echo json_encode(['status' => 'error', 'message' => 'Quantity cannot be negative.']);
    exit;
}

$prodRes = $conn->query("SELECT * FROM products WHERE product_id = $productId");
if (!$prodRes || $prodRes->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    exit;
}

$product = $prodRes->fetch_assoc();
$currentQty = (float)$product['quantity'];
$newQty = $currentQty;
$stockLogType = 'STOCK_ADJUST_IN';
$logQty = $quantity;

if ($adjustType === 'add') {
    if ($quantity <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please specify a quantity greater than 0 to add.']);
        exit;
    }
    $newQty = $currentQty + $quantity;
    $stockLogType = 'STOCK_ADJUST_IN';
    $logQty = $quantity;
} elseif ($adjustType === 'deduct') {
    if ($quantity <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please specify a quantity greater than 0 to deduct.']);
        exit;
    }
    if ($quantity > $currentQty) {
        echo json_encode(['status' => 'error', 'message' => "Cannot deduct $quantity. Only $currentQty available in stock."]);
        exit;
    }
    $newQty = $currentQty - $quantity;
    $stockLogType = 'STOCK_ADJUST_OUT';
    $logQty = $quantity;
} elseif ($adjustType === 'set') {
    $diff = $quantity - $currentQty;
    $newQty = $quantity;
    if ($diff >= 0) {
        $stockLogType = 'STOCK_ADJUST_IN';
        $logQty = $diff;
    } else {
        $stockLogType = 'STOCK_ADJUST_OUT';
        $logQty = abs($diff);
    }
}

$locationSql = "";
if ($locationCode !== '') {
    $locEsc = $conn->real_escape_string($locationCode);
    $locationSql = ", location_code = '$locEsc'";
}

$updateSql = "UPDATE products SET quantity = $newQty $locationSql WHERE product_id = $productId";

if ($conn->query($updateSql)) {
    // Record audit log
    $logRemarks = $conn->real_escape_string("Stock Adjusted ($adjustType): " . $remarks . " (Old: $currentQty -> New: $newQty)");
    $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                  VALUES ($productId, '$stockLogType', $logQty, '$logRemarks')");

    echo json_encode([
        'status' => 'success',
        'message' => 'Stock adjusted successfully.',
        'old_quantity' => $currentQty,
        'new_quantity' => $newQty
    ]);
} else {
    echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error()]);
}
?>
