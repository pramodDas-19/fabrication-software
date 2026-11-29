<?php
require_once __DIR__ . '/db.php';

function ensureWarehouseGridsSchema($conn) {
    // 1. Create warehouse_grids table
    $conn->query("
        CREATE TABLE IF NOT EXISTS warehouse_grids (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            location_code TEXT NOT NULL,
            grid_code TEXT NOT NULL,
            capacity INTEGER DEFAULT 500,
            used_units REAL DEFAULT 0,
            status TEXT DEFAULT 'empty',
            description TEXT DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(location_code, grid_code)
        )
    ");

    // 2. Add grid_code column to products if missing
    $pCols = [];
    $resP = $conn->query("PRAGMA table_info(products)");
    if ($resP) {
        while ($c = $resP->fetch_assoc()) {
            $pCols[] = $c['name'];
        }
    }
    if (!in_array('grid_code', $pCols, true)) {
        $conn->query("ALTER TABLE products ADD COLUMN grid_code TEXT DEFAULT ''");
    }

    // 3. Add grid_code column to product_locations if missing
    $plCols = [];
    $resPL = $conn->query("PRAGMA table_info(product_locations)");
    if ($resPL) {
        while ($c = $resPL->fetch_assoc()) {
            $plCols[] = $c['name'];
        }
    }
    if (!in_array('grid_code', $plCols, true)) {
        $conn->query("ALTER TABLE product_locations ADD COLUMN grid_code TEXT DEFAULT ''");
    }

    // 4. Seed 9 default grids (e.g. AG1..AG9) for every warehouse_location that has no grids yet
    $wlRes = $conn->query("SELECT location_code, capacity FROM warehouse_locations ORDER BY id ASC");
    if ($wlRes) {
        while ($wl = $wlRes->fetch_assoc()) {
            $locCode = strtoupper(trim($wl['location_code']));
            $locEsc  = $conn->real_escape_string($locCode);
            $cap     = max(1, (int)($wl['capacity'] ?? 500));

            $chk = $conn->query("SELECT COUNT(*) AS cnt FROM warehouse_grids WHERE location_code = '$locEsc'");
            $cnt = $chk ? (int)$chk->fetch_assoc()['cnt'] : 0;
            if ($cnt === 0) {
                $prefix = $locCode . '-G';
                for ($i = 1; $i <= 9; $i++) {
                    $gCode = $prefix . $i;
                    $gEsc  = $conn->real_escape_string($gCode);
                    $conn->query("INSERT INTO warehouse_grids (location_code, grid_code, capacity, used_units, status) VALUES ('$locEsc', '$gEsc', $cap, 0, 'empty')");
                }
            }
        }
    }

    // 5. Backfill empty grid_code on products and product_locations to <FirstLetter>G1
    $prodRes = $conn->query("SELECT product_id, location_code, quantity FROM products WHERE location_code IS NOT NULL AND location_code != '' AND (grid_code IS NULL OR grid_code = '')");
    if ($prodRes) {
        while ($p = $prodRes->fetch_assoc()) {
            $pid = (int)$p['product_id'];
            $loc = strtoupper(trim($p['location_code']));
            $gCode = $loc . '-G1';
            $gEsc = $conn->real_escape_string($gCode);
            $locEsc = $conn->real_escape_string($loc);
            $conn->query("UPDATE products SET grid_code = '$gEsc' WHERE product_id = $pid");

            // Ensure product_locations row has grid_code too
            $chkPL = $conn->query("SELECT id FROM product_locations WHERE product_id = $pid AND location_code = '$locEsc' LIMIT 1");
            if ($chkPL && $chkPL->num_rows > 0) {
                $conn->query("UPDATE product_locations SET grid_code = '$gEsc' WHERE product_id = $pid AND location_code = '$locEsc' AND (grid_code IS NULL OR grid_code = '')");
            } else {
                $qty = (float)$p['quantity'];
                $conn->query("INSERT INTO product_locations (product_id, location_code, grid_code, quantity) VALUES ($pid, '$locEsc', '$gEsc', $qty)");
            }
        }
    }

    $conn->query("UPDATE product_locations SET grid_code = UPPER(location_code) || '-G1' WHERE (grid_code IS NULL OR grid_code = '') AND location_code IS NOT NULL AND location_code != ''");

    // 6. Recalculate warehouse_grids used_units & status from product_locations
    $gRes = $conn->query("SELECT id, location_code, grid_code, capacity FROM warehouse_grids");
    if ($gRes) {
        while ($g = $gRes->fetch_assoc()) {
            $gid = (int)$g['id'];
            $locEsc = $conn->real_escape_string($g['location_code']);
            $gEsc   = $conn->real_escape_string($g['grid_code']);
            $cap    = max(1, (int)$g['capacity']);

            $sumRes = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS used FROM product_locations WHERE location_code = '$locEsc' AND grid_code = '$gEsc'");
            $used   = $sumRes ? (float)$sumRes->fetch_assoc()['used'] : 0;
            $status = ($used <= 0) ? 'empty' : (($used < $cap) ? 'partial' : 'occupied');

            $conn->query("UPDATE warehouse_grids SET used_units = $used, status = '$status' WHERE id = $gid");
        }
    }
}

if (basename(__FILE__) === basename($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    ensureWarehouseGridsSchema($conn);
    echo "Warehouse grids schema & data migrated successfully.\n";
}
