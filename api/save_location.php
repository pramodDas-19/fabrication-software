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
    $code        = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $row_name    = trim($conn->real_escape_string($_POST['row_name'] ?? ''));
    $capacity    = (int)($_POST['capacity'] ?? 500);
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

    $sql = "INSERT INTO warehouse_locations (location_code, row_name, capacity, description, status) 
            VALUES ('$code', '$row_name', $capacity, '$description', '$status')";

    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Location added successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
?>
