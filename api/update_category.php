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
    $id          = (int)($_POST['category_id'] ?? 0);
    $name        = trim($conn->real_escape_string($_POST['category_name'] ?? ''));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($id <= 0 || $name === '') {
        echo json_encode(['status' => 'error', 'message' => 'Category and Category Name are required.']);
        exit;
    }

    $chk = $conn->query("SELECT category_id FROM categories WHERE category_name = '$name' AND category_id != $id");
    if ($chk && $chk->num_rows > 0) {
        echo json_encode(['status' => 'error', 'message' => 'A category with this name already exists.']);
        exit;
    }

    if ($conn->query("UPDATE categories SET category_name = '$name', description = '$description' WHERE category_id = $id")) {
        echo json_encode(['status' => 'success', 'message' => 'Category updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
