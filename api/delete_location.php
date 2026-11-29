<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$action = trim($_POST['action'] ?? 'delete_location');

if ($action === 'delete_grid') {
    $locCode  = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $gridCode = strtoupper(trim($conn->real_escape_string($_POST['grid_code'] ?? '')));

    if ($locCode === '' || $gridCode === '') {
        echo json_encode(['status' => 'error', 'message' => 'Location Code and Grid Code are required.']);
        exit;
    }

    $depCheck = $conn->query("SELECT COUNT(*) AS cnt FROM product_locations WHERE UPPER(location_code) = '$locCode' AND UPPER(grid_code) = '$gridCode' AND quantity > 0");
    $cnt = $depCheck ? (int)$depCheck->fetch_assoc()['cnt'] : 0;
    if ($cnt > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete: this grid still has products stored in it.']);
        exit;
    }

    if ($conn->query("DELETE FROM warehouse_grids WHERE UPPER(location_code) = '$locCode' AND UPPER(grid_code) = '$gridCode'")) {
        echo json_encode(['status' => 'success', 'message' => "Grid $gridCode deleted successfully."]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

$code = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'Location Code is required.']);
    exit;
}

$depCheck = $conn->query("
    SELECT
        (SELECT COUNT(*) FROM products WHERE UPPER(location_code) = '$code') AS product_count,
        (SELECT COUNT(*) FROM product_locations WHERE UPPER(location_code) = '$code' AND quantity > 0) AS stocked_count
");
$dep = $depCheck ? $depCheck->fetch_assoc() : ['product_count' => 0, 'stocked_count' => 0];

if ((int)$dep['product_count'] > 0 || (int)$dep['stocked_count'] > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Cannot delete: this location still has products stored in it.']);
    exit;
}

$conn->query("DELETE FROM warehouse_grids WHERE UPPER(location_code) = '$code'");
if ($conn->query("DELETE FROM warehouse_locations WHERE UPPER(location_code) = '$code'")) {
    echo json_encode(['status' => 'success', 'message' => 'Location and its grids deleted successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
