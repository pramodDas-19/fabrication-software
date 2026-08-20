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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));

    if ($code === '') {
        echo json_encode(['status' => 'error', 'message' => 'Location Code is required.']);
        exit;
    }

    $depCheck = $conn->query("
        SELECT
            (SELECT COUNT(*) FROM products WHERE location_code = '$code') AS product_count,
            (SELECT COUNT(*) FROM product_locations WHERE location_code = '$code' AND quantity > 0) AS stocked_count
    ");
    $dep = $depCheck ? $depCheck->fetch_assoc() : ['product_count' => 0, 'stocked_count' => 0];

    if ((int)$dep['product_count'] > 0 || (int)$dep['stocked_count'] > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete: this location still has products stored in it.']);
        exit;
    }

    if ($conn->query("DELETE FROM warehouse_locations WHERE location_code = '$code'")) {
        echo json_encode(['status' => 'success', 'message' => 'Location deleted successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
