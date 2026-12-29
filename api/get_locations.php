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

$code = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';
$grid = isset($_GET['grid']) ? strtoupper(trim($_GET['grid'])) : '';

// Ensure product_locations has capacity column
$capCheck = @$conn->query("SELECT capacity FROM product_locations LIMIT 1");
if (!$capCheck) {
    @$conn->query("ALTER TABLE product_locations ADD COLUMN capacity DOUBLE DEFAULT 0");
}

function fetchLocationProducts($conn, $locEsc) {
    $products = [];
    $res = $conn->query("
        SELECT p.product_id, p.product_name, p.calculation_mode,
               COALESCE(p.standard_size, '') AS size,
               COALESCE(SUM(pl.quantity), 0) AS qty,
               COALESCE(MAX(pl.capacity), 0) AS capacity
        FROM product_locations pl
        INNER JOIN products p ON p.product_id = pl.product_id
        WHERE UPPER(pl.location_code) = '$locEsc'
        GROUP BY p.product_id, p.product_name, p.calculation_mode, p.standard_size
        ORDER BY p.product_name ASC
    ");
    if ($res) {
        while ($item = $res->fetch_assoc()) {
            $products[] = [
                'product_id' => (int)$item['product_id'],
                'product_name' => $item['product_name'],
                'calculation_mode' => $item['calculation_mode'],
                'size' => $item['size'],
                'qty' => (float)$item['qty'],
                'capacity' => (float)$item['capacity']
            ];
        }
    }
    return $products;
}

function fetchGridProducts($conn, $locEsc, $gridEsc) {
    $products = [];
    $res = $conn->query("
        SELECT p.product_id, p.product_name, p.calculation_mode,
               COALESCE(p.standard_size, '') AS size,
               COALESCE(pl.quantity, 0) AS qty,
               COALESCE(pl.capacity, 0) AS capacity
        FROM product_locations pl
        INNER JOIN products p ON p.product_id = pl.product_id
        WHERE UPPER(pl.location_code) = '$locEsc' AND UPPER(pl.grid_code) = '$gridEsc' AND pl.quantity > 0
        ORDER BY p.product_name ASC
    ");
    if ($res) {
        while ($item = $res->fetch_assoc()) {
            $products[] = [
                'product_id' => (int)$item['product_id'],
                'product_name' => $item['product_name'],
                'calculation_mode' => $item['calculation_mode'],
                'size' => $item['size'],
                'qty' => (float)$item['qty'],
                'capacity' => (float)$item['capacity']
            ];
        }
    }
    return $products;
}

if ($code !== '') {
    $codeEsc = $conn->real_escape_string($code);
    $res = $conn->query("SELECT * FROM warehouse_locations WHERE UPPER(location_code) = '$codeEsc' LIMIT 1");
    if (!$res || $res->num_rows === 0) {
        echo json_encode(['status' => 'error', 'message' => 'Location not found']);
        exit;
    }
    $row = $res->fetch_assoc();

    // If specific grid requested
    if ($grid !== '') {
        $gridEsc = $conn->real_escape_string($grid);
        $gRes = $conn->query("SELECT * FROM warehouse_grids WHERE UPPER(location_code) = '$codeEsc' AND UPPER(grid_code) = '$gridEsc' LIMIT 1");
        if (!$gRes || $gRes->num_rows === 0) {
            echo json_encode(['status' => 'error', 'message' => 'Grid not found']);
            exit;
        }
        $gRow = $gRes->fetch_assoc();
        $products = fetchGridProducts($conn, $codeEsc, $gridEsc);
        $used = array_sum(array_column($products, 'qty'));
        $cap = max(1, (int)($gRow['capacity'] ?? 500));
        $gRow['used_units'] = $used;
        $gRow['status'] = ($used <= 0) ? 'empty' : (($used < $cap) ? 'partial' : 'occupied');
        $gRow['products'] = $products;
        echo json_encode(['status' => 'success', 'data' => $gRow]);
        exit;
    }

    // Product-wise location summary (no grid dependency)
    $allProducts = fetchLocationProducts($conn, $codeEsc);
    $totalUsed = array_sum(array_column($allProducts, 'qty'));
    $sumProdCap = array_sum(array_column($allProducts, 'capacity'));
    $locCap = $sumProdCap > 0 ? $sumProdCap : (float)($row['capacity'] ?? 500);

    $row['grids'] = [];
    $row['capacity'] = $locCap;
    $row['used_units'] = $totalUsed;
    $row['status'] = ($totalUsed <= 0) ? 'empty' : (($locCap > 0 && $totalUsed >= $locCap) ? 'occupied' : 'partial');
    $row['products'] = $allProducts;
    echo json_encode(['status' => 'success', 'data' => $row]);
    exit;
}

// Fetch all locations + their grids
$gridsByLoc = [];
$gAll = $conn->query("SELECT * FROM warehouse_grids ORDER BY location_code ASC, id ASC");
if ($gAll) {
    while ($g = $gAll->fetch_assoc()) {
        $lc = strtoupper($g['location_code']);
        $gridsByLoc[$lc][] = $g;
    }
}

$res = $conn->query("SELECT * FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
$locations = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $lc = strtoupper($row['location_code']);
        $row['grids'] = $gridsByLoc[$lc] ?? [];
        $locations[] = $row;
    }
}

echo json_encode(['status' => 'success', 'data' => $locations]);
