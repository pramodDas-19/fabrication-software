<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized: Please login first.']);
    exit;
}

$userRole = strtolower($_SESSION['user']['role']);
if (!in_array($userRole, ['admin', 'sales', 'manager', 'staff', 'user'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized to add customers.']);
    exit;
}

// Sanitize inputs
$name           = trim($conn->real_escape_string($_POST['name'] ?? ''));
$phone          = trim($conn->real_escape_string($_POST['phone'] ?? ''));
$company        = trim($conn->real_escape_string($_POST['company'] ?? ''));
$contact_person = trim($conn->real_escape_string($_POST['contact_person'] ?? ''));
$address        = trim($conn->real_escape_string($_POST['address'] ?? ''));
$info           = trim($conn->real_escape_string($_POST['additional_info'] ?? ''));

if ($name === '' || $phone === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Customer name and phone number are required.']);
    exit;
}

// Insert query
$sql = "INSERT INTO customers (name, phone, company, contact_person, address, additional_info)
        VALUES ('$name', '$phone', '$company', '$contact_person', '$address', '$info')";

if ($conn->query($sql)) {
    $id = $conn->insert_id();
    echo json_encode([
        'status' => 'success',
        'id' => $id,
        'name' => $name,
        'phone' => $phone,
        'company' => $company,
        'contact_person' => $contact_person,
        'address' => $address,
        'additional_info' => $info
    ]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to save customer: ' . $conn->error()]);
}
?>
