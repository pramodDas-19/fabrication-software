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
    $id          = (int)($_POST['subcategory_id'] ?? 0);
    $name        = trim($conn->real_escape_string($_POST['subcategory_name'] ?? ''));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($id <= 0 || $name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Sub-Category and Sub-Category Name are required.']);
        exit;
    }

    $catLookup = $conn->query("SELECT category_id FROM subcategories WHERE subcategory_id = $id");
    if (!$catLookup || $catLookup->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Sub-category not found.']);
        exit;
    }
    $categoryId = (int)$catLookup->fetch_assoc()['category_id'];

    $chk = $conn->query("SELECT subcategory_id FROM subcategories WHERE category_id = $categoryId AND subcategory_name = '$name' AND subcategory_id != $id");
    if ($chk && $chk->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'A sub-category with this name already exists under this category.']);
        exit;
    }

    if ($conn->query("UPDATE subcategories SET subcategory_name = '$name', description = '$description' WHERE subcategory_id = $id")) {
        echo json_encode(['status' => 'success', 'message' => 'Sub-Category updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
