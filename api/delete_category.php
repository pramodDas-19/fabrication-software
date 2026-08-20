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
    $id = (int)($_POST['category_id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Category is required.']);
        exit;
    }

    $depCheck = $conn->query("SELECT COUNT(*) AS product_count FROM products WHERE category_id = $id");
    $dep = $depCheck ? $depCheck->fetch_assoc() : ['product_count' => 0];

    if ((int)$dep['product_count'] > 0) {
        echo json_encode(['status' => 'error', 'message' => 'Cannot delete: this category still has products assigned to it.']);
        exit;
    }

    $conn->query("DELETE FROM subcategories WHERE category_id = $id");

    if ($conn->query("DELETE FROM categories WHERE category_id = $id")) {
        echo json_encode(['status' => 'success', 'message' => 'Category deleted successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
