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
    $categoryId  = (int)($_POST['category_id'] ?? 0);
    $name        = trim($conn->real_escape_string($_POST['subcategory_name'] ?? ''));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($categoryId <= 0 || $name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Parent Category and Sub-Category Name are required.']);
        exit;
    }

    $catChk = $conn->query("SELECT category_id FROM categories WHERE category_id = $categoryId");
    if (!$catChk || $catChk->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Parent category not found.']);
        exit;
    }

    $chk = $conn->query("SELECT subcategory_id FROM subcategories WHERE category_id = $categoryId AND subcategory_name = '$name'");
    if ($chk && $chk->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'A sub-category with this name already exists under this category.']);
        exit;
    }

    if ($conn->query("INSERT INTO subcategories (category_id, subcategory_name, description) VALUES ($categoryId, '$name', '$description')")) {
        echo json_encode(['status' => 'success', 'message' => 'Sub-Category added successfully.', 'subcategory_id' => $conn->insert_id()]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
