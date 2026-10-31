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

$code = isset($_GET['code']) ? trim($_GET['code']) : '';

if ($code !== '') {
    // Get single location details with stored products
    $codeEsc = $conn->real_escape_string($code);
    $res = $conn->query("SELECT * FROM warehouse_locations WHERE location_code = '$codeEsc'");
    if ($res && $row = $res->fetch_assoc()) {
        // Fetch products stored in this location
        $itemsRes = $conn->query("
            SELECT p.product_id, p.product_name, p.calculation_mode, 
                   COALESCE(p.standard_size, '') as size, 
                   COALESCE(pl.quantity, p.quantity, 0) as qty 
            FROM products p
            LEFT JOIN product_locations pl ON p.product_id = pl.product_id AND pl.location_code = '$codeEsc'
            WHERE p.location_code = '$codeEsc' OR pl.location_code = '$codeEsc'
            GROUP BY p.product_id
        ");
        $items = [];
        $products = [];
        $totalQty = 0;
        if ($itemsRes) {
            while ($item = $itemsRes->fetch_assoc()) {
                $q = (float)$item['qty'];
                $totalQty += $q;
                $unit = str_replace('_', ' ', $item['calculation_mode'] ?? 'pcs');
                $items[] = htmlspecialchars($item['product_name']) . " - {$q} {$unit}";
                $products[] = [
                    'product_id' => $item['product_id'],
                    'product_name' => $item['product_name'],
                    'calculation_mode' => $item['calculation_mode'],
                    'size' => $item['size'],
                    'qty' => $q
                ];
            }
        }
        $cap = (int)($row['capacity'] ?? 500);
        $computedStatus = ($totalQty <= 0) ? 'empty' : (($totalQty < $cap) ? 'partial' : 'occupied');

        $row['used_units'] = $totalQty;
        $row['status'] = $computedStatus;
        $row['items'] = $items;
        $row['products'] = $products;
        echo json_encode(['status' => 'success', 'data' => $row]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Location not found']);
    }
    exit;
}

// Fetch all warehouse locations grouped by row
$res = $conn->query("SELECT * FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
$locations = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $locations[] = $row;
    }
}

echo json_encode(['status' => 'success', 'data' => $locations]);
?>