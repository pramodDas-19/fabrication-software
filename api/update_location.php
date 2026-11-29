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

$action = trim($_POST['action'] ?? 'update_location');

// Update a specific Grid's capacity & description
if ($action === 'update_grid') {
    $locCode     = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $gridCode    = strtoupper(trim($conn->real_escape_string($_POST['grid_code'] ?? '')));
    $capacity    = max(1, (int)($_POST['capacity'] ?? 500));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($locCode === '' || $gridCode === '') {
        echo json_encode(['status' => 'error', 'message' => 'Location Code and Grid Code are required.']);
        exit;
    }

    $gRes = $conn->query("SELECT used_units FROM warehouse_grids WHERE location_code = '$locCode' AND grid_code = '$gridCode' LIMIT 1");
    $used = ($gRes && $gRow = $gRes->fetch_assoc()) ? (float)$gRow['used_units'] : 0;
    $status = ($used <= 0) ? 'empty' : (($used < $capacity) ? 'partial' : 'occupied');

    $sql = "UPDATE warehouse_grids SET capacity = $capacity, description = '$description', status = '$status' WHERE location_code = '$locCode' AND grid_code = '$gridCode'";
    if ($conn->query($sql)) {
        // Also update parent location total capacity
        $sumCapRes = $conn->query("SELECT COALESCE(SUM(capacity), 0) AS total_cap FROM warehouse_grids WHERE location_code = '$locCode'");
        $totalCap = $sumCapRes ? (int)$sumCapRes->fetch_assoc()['total_cap'] : $capacity;
        $conn->query("UPDATE warehouse_locations SET capacity = $totalCap WHERE location_code = '$locCode'");

        echo json_encode(['status' => 'success', 'message' => "Grid $gridCode updated successfully."]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

// Update main Location details
$code        = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
$row_name    = isset($_POST['row_name']) ? trim($conn->real_escape_string($_POST['row_name'])) : null;
$capacity    = (int)($_POST['capacity'] ?? 500);
$description = trim($conn->real_escape_string($_POST['description'] ?? ''));
$status      = trim($conn->real_escape_string($_POST['status'] ?? 'empty'));

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'Location Code is required.']);
    exit;
}

$rowSql = ($row_name !== null && $row_name !== '') ? "row_name = '$row_name', " : '';
$sql = "UPDATE warehouse_locations 
        SET {$rowSql}capacity = $capacity, description = '$description', status = '$status' 
        WHERE location_code = '$code'";

if ($conn->query($sql)) {
    echo json_encode(['status' => 'success', 'message' => 'Location updated successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
