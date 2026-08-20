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

$categories = [];
$categoriesById = [];
$result = $conn->query("
    SELECT c.category_id, c.category_name, c.description,
           (SELECT COUNT(*) FROM products p WHERE p.category_id = c.category_id) AS product_count
    FROM categories c
    ORDER BY c.category_name ASC
");

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $category = [
            'id' => (int)$row['category_id'],
            'name' => $row['category_name'],
            'description' => $row['description'] ?? '',
            'product_count' => (int)$row['product_count'],
            'subcategories' => []
        ];
        $categories[] = $category;
        $categoriesById[(int)$row['category_id']] = count($categories) - 1;
    }
}

$subResult = $conn->query("
    SELECT subcategory_id, category_id, subcategory_name, description
    FROM subcategories
    ORDER BY subcategory_name ASC
");

if ($subResult) {
    while ($sub = $subResult->fetch_assoc()) {
        $catId = (int)$sub['category_id'];
        if (isset($categoriesById[$catId])) {
            $categories[$categoriesById[$catId]]['subcategories'][] = [
                'id' => (int)$sub['subcategory_id'],
                'name' => $sub['subcategory_name'],
                'description' => $sub['description'] ?? ''
            ];
        }
    }
}

echo json_encode(['status' => 'success', 'data' => $categories]);
