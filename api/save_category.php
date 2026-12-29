<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name        = trim($conn->real_escape_string($_POST['category_name'] ?? ''));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Category Name is required.']);
        exit;
    }

    $chk = $conn->query("SELECT category_id FROM categories WHERE LOWER(TRIM(category_name)) = LOWER('$name')");
    if ($chk && $chk->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'A category with this name already exists.']);
        exit;
    }

    if ($conn->query("INSERT INTO categories (category_name, description) VALUES ('$name', '$description')")) {
        $newCatId = $conn->insert_id();
        logActivity($conn, 'Products', "Created category: $name", '', $name);
        echo json_encode(['status' => 'success', 'message' => 'Category added successfully.', 'category_id' => $newCatId, 'category_name' => $_POST['category_name']]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
