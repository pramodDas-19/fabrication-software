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
    $id = (int)($_POST['subcategory_id'] ?? 0);

    if ($id <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Sub-Category is required.']);
        exit;
    }

    if ($conn->query("DELETE FROM subcategories WHERE subcategory_id = $id")) {
        echo json_encode(['status' => 'success', 'message' => 'Sub-Category deleted successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
}
