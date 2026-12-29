<?php
/**
 * Real-time Google Sheets -> ERP Product Sync Endpoint (Token-Protected)
 * Accepts JSON POST: { "token": "...", "products": [ { ... }, ... ] } or single product fields.
 */
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
include_once __DIR__ . '/../src/config/length_stock_helper.php';
include_once __DIR__ . '/../src/config/erp_enhancements_helper.php';

define('GSHEET_SYNC_TOKEN', 'omsai_gsheet_2026_secret_9842');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'POST required']);
    exit;
}

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$token = trim((string)($payload['token'] ?? $_SERVER['HTTP_X_SYNC_TOKEN'] ?? ''));
if (!hash_equals(GSHEET_SYNC_TOKEN, $token)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Invalid sync token']);
    exit;
}

ensureLengthStockSchema($conn);
ensureErpEnhancementTables($conn);

// Ensure product_locations has capacity column
$capChk = @$conn->query("SELECT capacity FROM product_locations LIMIT 1");
if (!$capChk) {
    @$conn->query("ALTER TABLE product_locations ADD COLUMN capacity DOUBLE DEFAULT 0");
}

$rows = [];
if (isset($payload['products']) && is_array($payload['products'])) {
    $rows = $payload['products'];
} elseif (!empty($payload['product_name']) || !empty($payload['name'])) {
    $rows = [$payload];
}

if (empty($rows)) {
    echo json_encode(['status' => 'error', 'message' => 'No product rows provided']);
    exit;
}

function gsPick(array $row, array $keys, $default = '') {
    $lower = [];
    foreach ($row as $k => $v) {
        $norm = preg_replace('/[^a-z0-9]/', '', strtolower((string)$k));
        $lower[$norm] = $v;
    }
    foreach ($keys as $k) {
        $norm = preg_replace('/[^a-z0-9]/', '', strtolower($k));
        if (array_key_exists($norm, $lower) && $lower[$norm] !== '' && $lower[$norm] !== null) {
            return $lower[$norm];
        }
    }
    return $default;
}

function gsNormalizeMode($rawMode) {
    $m = strtolower(trim((string)$rawMode));
    if (strpos($m, 'weight') !== false || $m === 'per_kg' || $m === 'kg') return 'weight_x_cost';
    if (strpos($m, 'bundle') !== false) return 'per_bundle';
    if (strpos($m, 'meter') !== false || $m === 'm') return 'per_meter';
    if (strpos($m, 'foot') !== false || $m === 'ft') return 'per_foot';
    return 'per_piece';
}

$created = 0;
$updated = 0;
$errors = [];

foreach ($rows as $idx => $r) {
    if (!is_array($r)) continue;
    $pName = trim((string)gsPick($r, ['product_name', 'name', 'material', 'item_name']));
    if ($pName === '') continue;
    // Normalize trailing .00/.000 zeroes and extra spaces (e.g. 1.400 -> 1.4)
    $pName = trim(preg_replace('/\s+/', ' ', preg_replace_callback('/\d+\.\d+/', fn($m) => (string)(float)$m[0], $pName)));

    $catName   = trim((string)gsPick($r, ['category', 'category_name'], 'General'));
    $subName   = trim((string)gsPick($r, ['subcategory', 'sub_category', 'subcategory_name'], ''));
    $modeRaw   = gsPick($r, ['calculation_mode', 'mode', 'unit_mode', 'unit'], 'per_piece');
    $mode      = gsNormalizeMode($modeRaw);
    $rate      = (float)gsPick($r, ['rate', 'price', 'base_rate'], 0);
    $weight    = (float)gsPick($r, ['weight', 'wt', 'weight_kg'], 0);
    $qty       = (float)gsPick($r, ['quantity', 'qty', 'qunt', 'stock'], 0);
    $threshold = (int)gsPick($r, ['stock_threshold', 'threshold', 'min_stock'], 50);
    $size      = trim((string)gsPick($r, ['standard_size', 'size'], ''));
    $brand     = trim((string)gsPick($r, ['brand_name', 'brand'], ''));
    $desc      = trim((string)gsPick($r, ['description', 'notes'], ''));
    $locCode   = strtoupper(trim((string)gsPick($r, ['location_code', 'location', 'rack', 'bay'], '')));
    $locCap    = (float)gsPick($r, ['capacity', 'loc_capacity'], 0);
    $lenLabel  = trim((string)gsPick($r, ['length_label', 'length'], ''));

    // 1. Ensure Category
    $catId = 0;
    if ($catName !== '') {
        $catEsc = $conn->real_escape_string($catName);
        $cRes = $conn->query("SELECT id FROM categories WHERE LOWER(category_name) = LOWER('$catEsc') LIMIT 1");
        if ($cRes && $cRow = $cRes->fetch_assoc()) {
            $catId = (int)$cRow['id'];
        } else {
            $conn->query("INSERT INTO categories (category_name, description) VALUES ('$catEsc', 'Synced from Google Sheet')");
            $catId = (int)$conn->insert_id();
        }
    }

    // 2. Ensure Subcategory
    $subId = 0;
    if ($subName !== '' && $catId > 0) {
        $subEsc = $conn->real_escape_string($subName);
        $sRes = $conn->query("SELECT id FROM subcategories WHERE category_id = $catId AND LOWER(subcategory_name) = LOWER('$subEsc') LIMIT 1");
        if ($sRes && $sRow = $sRes->fetch_assoc()) {
            $subId = (int)$sRow['id'];
        } else {
            $conn->query("INSERT INTO subcategories (category_id, subcategory_name) VALUES ($catId, '$subEsc')");
            $subId = (int)$conn->insert_id();
        }
    }

    // 3. Ensure Warehouse Location
    $locId = 0;
    if ($locCode !== '') {
        $locEsc = $conn->real_escape_string($locCode);
        $lRes = $conn->query("SELECT id FROM warehouse_locations WHERE UPPER(location_code) = UPPER('$locEsc') LIMIT 1");
        if ($lRes && $lRow = $lRes->fetch_assoc()) {
            $locId = (int)$lRow['id'];
        } else {
            $rowZone = preg_replace('/[^A-Z]/', '', substr($locCode, 0, 1)) ?: 'General';
            $conn->query("INSERT INTO warehouse_locations (location_code, row_name, capacity, used_units, status)
                          VALUES ('$locEsc', 'Row $rowZone', 500, 0, 'empty')");
            $locId = (int)$conn->insert_id();
        }
    }

    // 4. Upsert Product
    $pNameEsc = $conn->real_escape_string($pName);
    $modeEsc  = $conn->real_escape_string($mode);
    $sizeEsc  = $conn->real_escape_string($size);
    $brandEsc = $conn->real_escape_string($brand);
    $descEsc  = $conn->real_escape_string($desc);
    $locEsc   = $conn->real_escape_string($locCode);

    $pChk = $conn->query("SELECT product_id FROM products WHERE LOWER(TRIM(product_name)) = LOWER('$pNameEsc') LIMIT 1");
    $pid = 0;
    if ($pChk && $pRow = $pChk->fetch_assoc()) {
        $pid = (int)$pRow['product_id'];
        $updSql = "UPDATE products SET
                    category_id = $catId,
                    subcategory_id = $subId,
                    calculation_mode = '$modeEsc',
                    rate = $rate,
                    weight = $weight,
                    quantity = $qty,
                    stock_threshold = $threshold,
                    standard_size = '$sizeEsc',
                    brand_name = '$brandEsc',
                    description = '$descEsc',
                    location_code = '$locEsc'
                   WHERE product_id = $pid";
        if ($conn->query($updSql)) {
            $updated++;
        } else {
            $errors[] = "Row " . ($idx + 1) . " ($pName): " . $conn->error();
            continue;
        }
    } else {
        $insSql = "INSERT INTO products (
                    product_name, category_id, subcategory_id, calculation_mode,
                    rate, weight, quantity, stock_threshold, standard_size, brand_name, description, location_code
                   ) VALUES (
                    '$pNameEsc', $catId, $subId, '$modeEsc',
                    $rate, $weight, $qty, $threshold, '$sizeEsc', '$brandEsc', '$descEsc', '$locEsc'
                   )";
        if ($conn->query($insSql)) {
            $pid = (int)$conn->insert_id();
            $created++;
        } else {
            $errors[] = "Row " . ($idx + 1) . " ($pName): " . $conn->error();
            continue;
        }
    }

    // 5. Upsert product_locations & recalculate warehouse_locations totals
    if ($pid > 0 && $locCode !== '') {
        $plChk = $conn->query("SELECT id FROM product_locations WHERE product_id = $pid AND UPPER(location_code) = UPPER('$locEsc') LIMIT 1");
        if ($plChk && $plRow = $plChk->fetch_assoc()) {
            $capSql = ($locCap > 0) ? ", capacity = $locCap" : "";
            $conn->query("UPDATE product_locations SET quantity = $qty $capSql, updated_at = CURRENT_TIMESTAMP WHERE id = " . (int)$plRow['id']);
        } else {
            $conn->query("INSERT INTO product_locations (product_id, location_id, location_code, quantity, capacity)
                          VALUES ($pid, $locId, '$locEsc', $qty, $locCap)");
        }

        $sumRes = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS used_qty, COALESCE(SUM(capacity), 0) AS total_cap FROM product_locations WHERE UPPER(location_code) = UPPER('$locEsc')");
        if ($sumRes && $sr = $sumRes->fetch_assoc()) {
            $u = (float)$sr['used_qty'];
            $c = (float)$sr['total_cap'];
            $st = ($u <= 0) ? 'empty' : (($c > 0 && $u >= $c) ? 'occupied' : 'partial');
            $conn->query("UPDATE warehouse_locations SET used_units = $u, status = '$st' WHERE UPPER(location_code) = UPPER('$locEsc')");
        }
    }

    // 6. Optional Length Stock upsert
    if ($pid > 0 && $lenLabel !== '') {
        $lenEsc = $conn->real_escape_string($lenLabel);
        $lsChk = $conn->query("SELECT id FROM product_length_stock WHERE product_id = $pid AND LOWER(length_label) = LOWER('$lenEsc') LIMIT 1");
        if ($lsChk && $lsRow = $lsChk->fetch_assoc()) {
            $conn->query("UPDATE product_length_stock SET quantity = $qty, weight_per_piece = $weight, rate = $rate WHERE id = " . (int)$lsRow['id']);
        } else {
            $conn->query("INSERT INTO product_length_stock (product_id, length_label, quantity, weight_per_piece, rate)
                          VALUES ($pid, '$lenEsc', $qty, $weight, $rate)");
        }
    }
}

if ($created > 0 || $updated > 0) {
    logActivity($conn, 'Google Sheet Sync', "Synced products from Google Sheet", '', "Created: $created, Updated: $updated");
}

echo json_encode([
    'status' => 'success',
    'created' => $created,
    'updated' => $updated,
    'errors' => $errors
]);
