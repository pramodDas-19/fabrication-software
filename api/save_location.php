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

$action = trim($_POST['action'] ?? 'create_location');

// Add a single grid to an existing location
if ($action === 'add_grid') {
    $locCode     = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $gridCode    = strtoupper(trim($conn->real_escape_string($_POST['grid_code'] ?? '')));
    $capacity    = max(1, (int)($_POST['capacity'] ?? 500));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($locCode === '' || $gridCode === '') {
        echo json_encode(['status' => 'error', 'message' => 'Location Code and Grid Code are required.']);
        exit;
    }

    $chk = $conn->query("SELECT id FROM warehouse_grids WHERE location_code = '$locCode' AND grid_code = '$gridCode'");
    if ($chk && $chk->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => "Grid $gridCode already exists in $locCode."]);
        exit;
    }

    $sql = "INSERT INTO warehouse_grids (location_code, grid_code, capacity, used_units, status, description)
            VALUES ('$locCode', '$gridCode', $capacity, 0, 'empty', '$description')";
    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'message' => "Grid $gridCode added to $locCode successfully."]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

// Create new main Location + auto-generate grids (default 9 grids: e.g. AG1..AG9)
$code        = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
$row_name    = trim($conn->real_escape_string($_POST['row_name'] ?? ''));
$capacity    = max(1, (int)($_POST['capacity'] ?? 500));
$gridCount   = max(1, min(36, (int)($_POST['grid_count'] ?? 9)));
$description = trim($conn->real_escape_string($_POST['description'] ?? ''));
$status      = trim($conn->real_escape_string($_POST['status'] ?? 'empty'));

if ($code === '' || $row_name === '') {
    echo json_encode(['status' => 'error', 'message' => 'Location Code and Row Name are required.']);
    exit;
}

$chk = $conn->query("SELECT id FROM warehouse_locations WHERE location_code = '$code'");
if ($chk && $chk->num_rows > 0) {
    echo json_encode(['status' => 'error', 'message' => 'Location code already exists.']);
    exit;
}

$totalCap = $capacity * $gridCount;
$sql = "INSERT INTO warehouse_locations (location_code, row_name, capacity, description, status) 
        VALUES ('$code', '$row_name', $totalCap, '$description', '$status')";

if ($conn->query($sql)) {
    $prefix = $code . '-G';
    for ($i = 1; $i <= $gridCount; $i++) {
        $gCode = $conn->real_escape_string($prefix . $i);
        $conn->query("INSERT INTO warehouse_grids (location_code, grid_code, capacity, used_units, status) 
                      VALUES ('$code', '$gCode', $capacity, 0, 'empty')");
    }
    echo json_encode(['status' => 'success', 'message' => "Location $code added with $gridCount grids ({$prefix}1-{$prefix}{$gridCount})."]);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
