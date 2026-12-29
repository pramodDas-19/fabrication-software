<?php
header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Only administrators can delete products.']);
    exit;
}

$productIds = $_POST['product_ids'] ?? [];
if (!is_array($productIds)) {
    $productIds = [$productIds];
}

$productIds = array_values(array_unique(array_filter(array_map('intval', $productIds), function ($id) {
    return $id > 0;
})));

if (empty($productIds)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Please select at least one product.']);
    exit;
}

$deleted = 0;
$skipped = [];

try {
    $conn->begin_transaction();

    foreach ($productIds as $productId) {
        $productResult = $conn->query("SELECT product_name FROM products WHERE product_id = $productId");
        $product = $productResult ? $productResult->fetch_assoc() : null;
        if (!$product) {
            continue;
        }

        $purchaseLinks = $conn->query("SELECT id FROM purchase_items WHERE product_id = $productId LIMIT 1");
        $quotationLinks = $conn->query("SELECT id FROM quotation_items WHERE product_id = $productId LIMIT 1");

        if (($purchaseLinks && $purchaseLinks->num_rows > 0) || ($quotationLinks && $quotationLinks->num_rows > 0)) {
            $skipped[] = $product['product_name'];
            continue;
        }

        $locRes = $conn->query("SELECT location_code, quantity FROM product_locations WHERE product_id = $productId");
        if ($locRes) {
            while ($locRow = $locRes->fetch_assoc()) {
                $qty = (int)$locRow['quantity'];
                if ($qty > 0) {
                    $code = $locRow['location_code'];
                    $conn->query("UPDATE warehouse_locations
                        SET used_units = MAX(0, used_units - $qty),
                            status = CASE WHEN used_units - $qty <= 0 THEN 'empty' ELSE status END
                        WHERE location_code = '$code'");
                }
            }
        }

        $conn->query("DELETE FROM stock_logs WHERE product_id = $productId");
        $conn->query("DELETE FROM product_locations WHERE product_id = $productId");
        $conn->query("DELETE FROM product_variations WHERE product_id = $productId");
        $conn->query("DELETE FROM cut_pieces WHERE product_id = $productId");

        if ($conn->query("DELETE FROM products WHERE product_id = $productId")) {
            $deleted++;
        }
    }

    $conn->commit();
    if ($deleted > 0) {
        logActivity($conn, 'Products', "Deleted $deleted product(s)", '', "IDs: " . implode(',', array_slice($ids ?? [], 0, 10)));
    }

    $message = "$deleted product(s) deleted.";
    if (!empty($skipped)) {
        $message .= ' Skipped because they are used in purchases or quotations: ' . implode(', ', $skipped) . '.';
    }

    echo json_encode([
        'status' => 'success',
        'message' => $message,
        'deleted' => $deleted,
        'skipped' => $skipped
    ]);
} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => 'Bulk delete failed.']);
}
