<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../src/config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized: Only admin or sales can add customers.']);
    exit;
}

// Sanitize inputs
$name = $conn->real_escape_string($_POST['name'] ?? '');
$phone = $conn->real_escape_string($_POST['phone'] ?? '');
$company = $conn->real_escape_string($_POST['company'] ?? '');
$contact_person = $conn->real_escape_string($_POST['contact_person'] ?? '');
$address = $conn->real_escape_string($_POST['address'] ?? '');
$info = $conn->real_escape_string($_POST['additional_info'] ?? '');

// Insert query
$sql = "INSERT INTO customers (name, phone, company, contact_person, address, additional_info)
    VALUES ('$name', '$phone', '$company', '$contact_person', '$address', '$info')";

if ($conn->query($sql)) {
    $id = $conn->insert_id();
    echo json_encode(['id' => $id, 'name' => $name]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Insert failed: ' . $conn->error()]);
}
?>
