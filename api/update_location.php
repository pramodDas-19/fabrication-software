<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
include_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit;
}

$action = trim($_POST['action'] ?? 'update_location');

// Ensure product_locations has capacity column (works in both SQLite and MySQL)
$capCheck = @$conn->query("SELECT capacity FROM product_locations LIMIT 1");
if (!$capCheck) {
    @$conn->query("ALTER TABLE product_locations ADD COLUMN capacity DOUBLE DEFAULT 0");
}

function recalcLocationTotals($conn, $locCode) {
    $locEsc = $conn->real_escape_string($locCode);
    $sumRes = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS used_qty, COALESCE(SUM(capacity), 0) AS total_cap FROM product_locations WHERE UPPER(location_code) = UPPER('$locEsc')");
    if ($sumRes && $row = $sumRes->fetch_assoc()) {
        $used = (float)$row['used_qty'];
        $cap  = (float)$row['total_cap'];
        $st   = ($used <= 0) ? 'empty' : (($cap > 0 && $used >= $cap) ? 'occupied' : 'partial');
        if ($cap > 0) {
            $conn->query("UPDATE warehouse_locations SET used_units = $used, capacity = $cap, status = '$st' WHERE UPPER(location_code) = UPPER('$locEsc')");
        } else {
            $conn->query("UPDATE warehouse_locations SET used_units = $used, status = '$st' WHERE UPPER(location_code) = UPPER('$locEsc')");
        }
    }
}

// Update or assign a product's capacity (and optionally quantity) in a location
if ($action === 'update_product_capacity' || $action === 'assign_product') {
    $locCode   = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $productId = (int)($_POST['product_id'] ?? 0);
    $capacity  = max(0, (float)($_POST['capacity'] ?? 0));
    $hasQty    = isset($_POST['quantity']) && $_POST['quantity'] !== '';
    $quantity  = $hasQty ? max(0, (float)$_POST['quantity']) : null;

    if ($locCode === '' || $productId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Location Code and Product are required.']);
        exit;
    }

    // Look up location_id if available
    $locId = 0;
    $wlRes = $conn->query("SELECT id FROM warehouse_locations WHERE UPPER(location_code) = UPPER('$locCode') LIMIT 1");
    if ($wlRes && $wlRow = $wlRes->fetch_assoc()) {
        $locId = (int)$wlRow['id'];
    }

    $chk = $conn->query("SELECT id, quantity FROM product_locations WHERE product_id = $productId AND UPPER(location_code) = UPPER('$locCode') LIMIT 1");
    if ($chk && $existing = $chk->fetch_assoc()) {
        $plId = (int)$existing['id'];
        $qtySql = ($quantity !== null) ? ", quantity = $quantity" : "";
        $sql = "UPDATE product_locations SET capacity = $capacity $qtySql, updated_at = CURRENT_TIMESTAMP WHERE id = $plId";
        $ok = $conn->query($sql);
    } else {
        $insQty = ($quantity !== null) ? $quantity : 0;
        $sql = "INSERT INTO product_locations (product_id, location_id, location_code, quantity, capacity)
                VALUES ($productId, $locId, '$locCode', $insQty, $capacity)";
        $ok = $conn->query($sql);
    }

    if ($ok) {
        $movePrev = !empty($_POST['move_from_previous']);
        if ($action === 'assign_product' && $movePrev) {
            $oldLocsRes = $conn->query("SELECT DISTINCT UPPER(location_code) AS lc FROM product_locations WHERE product_id = $productId AND UPPER(location_code) != UPPER('$locCode')");
            $oldLocs = [];
            if ($oldLocsRes) {
                while ($ol = $oldLocsRes->fetch_assoc()) $oldLocs[] = $ol['lc'];
            }
            $conn->query("DELETE FROM product_locations WHERE product_id = $productId AND UPPER(location_code) != UPPER('$locCode')");
            foreach ($oldLocs as $olc) {
                recalcLocationTotals($conn, $olc);
            }
            $conn->query("UPDATE products SET location_code = '$locCode' WHERE product_id = $productId");
        }
        recalcLocationTotals($conn, $locCode);
        logActivity($conn, 'Warehouse', "Updated Product #$productId in $locCode", '', "Cap: $capacity" . ($quantity !== null ? ", Qty: $quantity" : ''));
        echo json_encode(['status' => 'success', 'message' => 'Product capacity updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

// Remove a product assignment from a location (only if qty is 0 or force=1)
if ($action === 'remove_product') {
    $locCode   = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $productId = (int)($_POST['product_id'] ?? 0);
    if ($locCode === '' || $productId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Location Code and Product are required.']);
        exit;
    }
    $ok = $conn->query("DELETE FROM product_locations WHERE product_id = $productId AND UPPER(location_code) = UPPER('$locCode')");
    if ($ok) {
        recalcLocationTotals($conn, $locCode);
        echo json_encode(['status' => 'success', 'message' => 'Product removed from location.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

// Update a specific Grid's capacity & description (legacy compatibility)
if ($action === 'update_grid') {
    $locCode     = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
    $gridCode    = strtoupper(trim($conn->real_escape_string($_POST['grid_code'] ?? '')));
    $capacity    = max(1, (int)($_POST['capacity'] ?? 500));
    $description = trim($conn->real_escape_string($_POST['description'] ?? ''));

    if ($locCode === '' || $gridCode === '') {
        echo json_encode(['status' => 'error', 'message' => 'Location Code and Grid Code are required.']);
        exit;
    }

    $gRes = $conn->query("SELECT used_units FROM warehouse_grids WHERE location_code = '$locCode' AND grid_code = '$gridCode' LIMIT 1");
    $used = ($gRes && $gRow = $gRes->fetch_assoc()) ? (float)$gRow['used_units'] : 0;
    $status = ($used <= 0) ? 'empty' : (($used < $capacity) ? 'partial' : 'occupied');

    $sql = "UPDATE warehouse_grids SET capacity = $capacity, description = '$description', status = '$status' WHERE location_code = '$locCode' AND grid_code = '$gridCode'";
    if ($conn->query($sql)) {
        // Also update parent location total capacity
        $sumCapRes = $conn->query("SELECT COALESCE(SUM(capacity), 0) AS total_cap FROM warehouse_grids WHERE location_code = '$locCode'");
        $totalCap = $sumCapRes ? (int)$sumCapRes->fetch_assoc()['total_cap'] : $capacity;
        $conn->query("UPDATE warehouse_locations SET capacity = $totalCap WHERE location_code = '$locCode'");

        echo json_encode(['status' => 'success', 'message' => "Grid $gridCode updated successfully."]);
    } else {
        echo json_encode(['status' => 'error', 'message' => $conn->error()]);
    }
    exit;
}

// Update main Location details
$code        = strtoupper(trim($conn->real_escape_string($_POST['location_code'] ?? '')));
$row_name    = isset($_POST['row_name']) ? trim($conn->real_escape_string($_POST['row_name'])) : null;
$capacity    = (int)($_POST['capacity'] ?? 500);
$description = trim($conn->real_escape_string($_POST['description'] ?? ''));
$status      = trim($conn->real_escape_string($_POST['status'] ?? 'empty'));

if ($code === '') {
    echo json_encode(['status' => 'error', 'message' => 'Location Code is required.']);
    exit;
}

$rowSql = ($row_name !== null && $row_name !== '') ? "row_name = '$row_name', " : '';
$sql = "UPDATE warehouse_locations 
        SET {$rowSql}capacity = $capacity, description = '$description', status = '$status' 
        WHERE location_code = '$code'";

if ($conn->query($sql)) {
    echo json_encode(['status' => 'success', 'message' => 'Location updated successfully.']);
} else {
    echo json_encode(['status' => 'error', 'message' => $conn->error()]);
}
