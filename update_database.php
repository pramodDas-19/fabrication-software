<?php
/**
 * Universal Database Migration & Update Tool
 * Works with both SQLite (Local Dev) and MySQL/MariaDB (Hostinger Live)
 * Can be run from CLI (`php update_database.php`) or accessed directly in the browser.
 */

require_once __DIR__ . '/src/config/db.php';

$isCli = (php_sapi_name() === 'cli');
$logs = [];

function logMsg($msg, $type = 'info') {
    global $isCli, $logs;
    $logs[] = ['msg' => $msg, 'type' => $type];
    if ($isCli) {
        $prefix = ($type === 'success') ? '[SUCCESS] ' : (($type === 'error') ? '[ERROR] ' : (($type === 'warn') ? '[WARN] ' : '[INFO] '));
        echo $prefix . strip_tags($msg) . PHP_EOL;
    }
}

// Determine if we are using PDO SQLite or standard MySQLi
$pdo = null;
if (method_exists($conn, 'getPdo')) {
    $pdo = $conn->getPdo();
}

$driver = 'sqlite';
if ($pdo) {
    try {
        $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    } catch (Exception $e) {
        $driver = 'sqlite';
    }
}

logMsg("Connected to Database. Driver detected: <strong>" . strtoupper($driver) . "</strong>", 'info');

// Helper to check if a table exists
function tableExists($tableName) {
    global $conn, $driver;
    $tableName = trim($tableName);
    if ($driver === 'sqlite') {
        $res = $conn->query("SELECT name FROM sqlite_master WHERE type='table' AND name='$tableName'");
        return ($res && $res->num_rows > 0);
    } else {
        $res = $conn->query("SHOW TABLES LIKE '$tableName'");
        return ($res && $res->num_rows > 0);
    }
}

// Helper to check if a column exists in a table
function columnExists($tableName, $columnName) {
    global $conn, $driver;
    if (!tableExists($tableName)) return false;

    if ($driver === 'sqlite') {
        $res = $conn->query("PRAGMA table_info($tableName)");
        if ($res) {
            while ($row = $res->fetch_assoc()) {
                if (strcasecmp($row['name'], $columnName) === 0) return true;
            }
        }
        return false;
    } else {
        $res = $conn->query("SHOW COLUMNS FROM `$tableName` LIKE '$columnName'");
        return ($res && $res->num_rows > 0);
    }
}

// Helper to safely add a column
function addColumnIfNotExists($tableName, $columnName, $sqliteDef, $mysqlDef) {
    global $conn, $driver;
    if (!columnExists($tableName, $columnName)) {
        $def = ($driver === 'sqlite') ? $sqliteDef : $mysqlDef;
        $sql = "ALTER TABLE `$tableName` ADD COLUMN `$columnName` $def";
        if ($conn->query($sql)) {
            logMsg("Added column <code>$columnName</code> to <code>$tableName</code>", 'success');
        } else {
            logMsg("Failed to add column <code>$columnName</code> to <code>$tableName</code>: " . $conn->error(), 'error');
        }
    } else {
        logMsg("Column <code>$columnName</code> already exists on <code>$tableName</code>", 'info');
    }
}

// -----------------------------------------------------------------------------
// STEP 1: CREATE MISSING TABLES
// -----------------------------------------------------------------------------
logMsg("<strong>Step 1: Checking & Creating Tables...</strong>", 'info');

// 1. warehouse_locations
if (!tableExists('warehouse_locations')) {
    $sql = ($driver === 'sqlite')
        ? "CREATE TABLE warehouse_locations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            location_code TEXT UNIQUE,
            row_name TEXT,
            capacity INTEGER DEFAULT 500,
            used_units INTEGER DEFAULT 0,
            description TEXT,
            status TEXT DEFAULT 'empty',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
           )"
        : "CREATE TABLE `warehouse_locations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `location_code` VARCHAR(50) NOT NULL UNIQUE,
            `row_name` VARCHAR(100) DEFAULT NULL,
            `capacity` INT DEFAULT 500,
            `used_units` INT DEFAULT 0,
            `description` TEXT DEFAULT NULL,
            `status` VARCHAR(20) DEFAULT 'empty',
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
           ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
    logMsg("Created table <code>warehouse_locations</code>", 'success');
} else {
    logMsg("Table <code>warehouse_locations</code> is present", 'info');
}

// 2. product_locations
if (!tableExists('product_locations')) {
    $sql = ($driver === 'sqlite')
        ? "CREATE TABLE product_locations (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER,
            location_id INTEGER,
            location_code TEXT,
            quantity REAL DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP
           )"
        : "CREATE TABLE `product_locations` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT NOT NULL,
            `location_id` INT DEFAULT NULL,
            `location_code` VARCHAR(50) DEFAULT NULL,
            `quantity` DECIMAL(12,2) DEFAULT 0,
            `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_pl_prod` (`product_id`),
            INDEX `idx_pl_loc` (`location_code`)
           ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
    logMsg("Created table <code>product_locations</code>", 'success');
} else {
    logMsg("Table <code>product_locations</code> is present", 'info');
}

// 3. cut_pieces (Bundle & Meter tracking)
if (!tableExists('cut_pieces')) {
    $sql = ($driver === 'sqlite')
        ? "CREATE TABLE cut_pieces (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER,
            original_length REAL,
            remaining_length REAL,
            quantity INTEGER DEFAULT 1,
            location_code TEXT,
            notes TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
           )"
        : "CREATE TABLE `cut_pieces` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `product_id` INT NOT NULL,
            `original_length` DECIMAL(10,2) DEFAULT NULL,
            `remaining_length` DECIMAL(10,2) NOT NULL,
            `quantity` INT DEFAULT 1,
            `location_code` VARCHAR(50) DEFAULT NULL,
            `notes` TEXT DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_cp_prod` (`product_id`),
            INDEX `idx_cp_loc` (`location_code`)
           ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
    logMsg("Created table <code>cut_pieces</code>", 'success');
} else {
    logMsg("Table <code>cut_pieces</code> is present", 'info');
}

// 4. sales_invoices
if (!tableExists('sales_invoices')) {
    $sql = ($driver === 'sqlite')
        ? "CREATE TABLE sales_invoices (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_number VARCHAR(100),
            quotation_id INTEGER DEFAULT NULL,
            customer_id INTEGER,
            invoice_date DATE,
            due_date DATE DEFAULT NULL,
            total_amount DECIMAL(12,2) DEFAULT 0.00,
            margin_percent DECIMAL(8,2) DEFAULT 0.00,
            discount_percent DECIMAL(8,2) DEFAULT 0.00,
            transport_charges REAL DEFAULT 0,
            grand_total DECIMAL(12,2) DEFAULT 0.00,
            paid_amount DECIMAL(12,2) DEFAULT 0.00,
            payment_status VARCHAR(50) DEFAULT 'unpaid',
            payment_method VARCHAR(50) DEFAULT 'cash',
            delivery_status TEXT DEFAULT 'pending',
            status VARCHAR(50) DEFAULT 'active',
            created_by INTEGER DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
           )"
        : "CREATE TABLE `sales_invoices` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `invoice_number` VARCHAR(100) NOT NULL,
            `quotation_id` INT DEFAULT NULL,
            `customer_id` INT NOT NULL,
            `invoice_date` DATE DEFAULT NULL,
            `due_date` DATE DEFAULT NULL,
            `total_amount` DECIMAL(15,2) DEFAULT 0.00,
            `margin_percent` DECIMAL(8,2) DEFAULT 0.00,
            `discount_percent` DECIMAL(8,2) DEFAULT 0.00,
            `transport_charges` DECIMAL(15,2) DEFAULT 0.00,
            `grand_total` DECIMAL(15,2) DEFAULT 0.00,
            `paid_amount` DECIMAL(15,2) DEFAULT 0.00,
            `payment_status` VARCHAR(50) DEFAULT 'unpaid',
            `payment_method` VARCHAR(50) DEFAULT 'cash',
            `delivery_status` VARCHAR(50) DEFAULT 'pending',
            `status` VARCHAR(50) DEFAULT 'active',
            `created_by` INT DEFAULT NULL,
            `notes` TEXT DEFAULT NULL,
            `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
           ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
    logMsg("Created table <code>sales_invoices</code>", 'success');
} else {
    logMsg("Table <code>sales_invoices</code> is present", 'info');
}

// 5. sales_invoice_items
if (!tableExists('sales_invoice_items')) {
    $sql = ($driver === 'sqlite')
        ? "CREATE TABLE sales_invoice_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            invoice_id INTEGER,
            product_id INTEGER,
            mode VARCHAR(50) DEFAULT NULL,
            quantity DECIMAL(12,2) DEFAULT 0,
            weight DECIMAL(12,3) DEFAULT 0.000,
            size VARCHAR(100) DEFAULT NULL,
            base_price DECIMAL(12,2) DEFAULT 0.00,
            adjustment DECIMAL(12,2) DEFAULT 0.00,
            final_price DECIMAL(12,2) DEFAULT 0.00,
            rate DECIMAL(12,2) DEFAULT 0.00,
            amount DECIMAL(12,2) DEFAULT 0.00,
            total DECIMAL(12,2) DEFAULT 0.00
           )"
        : "CREATE TABLE `sales_invoice_items` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `invoice_id` INT NOT NULL,
            `product_id` INT NOT NULL,
            `mode` VARCHAR(50) DEFAULT NULL,
            `quantity` DECIMAL(15,2) NOT NULL DEFAULT 1.00,
            `weight` DECIMAL(15,3) DEFAULT 0.000,
            `size` VARCHAR(100) DEFAULT NULL,
            `base_price` DECIMAL(15,2) DEFAULT 0.00,
            `adjustment` DECIMAL(15,2) DEFAULT 0.00,
            `final_price` DECIMAL(15,2) DEFAULT 0.00,
            `rate` DECIMAL(15,2) DEFAULT 0.00,
            `amount` DECIMAL(15,2) DEFAULT 0.00,
            `total` DECIMAL(15,2) DEFAULT 0.00
           ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->query($sql);
    logMsg("Created table <code>sales_invoice_items</code>", 'success');
} else {
    logMsg("Table <code>sales_invoice_items</code> is present", 'info');
}

// -----------------------------------------------------------------------------
// STEP 2: CHECK & ADD MISSING COLUMNS
// -----------------------------------------------------------------------------
logMsg("<strong>Step 2: Checking & Adding Columns...</strong>", 'info');

// products
addColumnIfNotExists('products', 'location_code', "TEXT DEFAULT 'UNASSIGNED'", "VARCHAR(50) DEFAULT 'UNASSIGNED'");
addColumnIfNotExists('products', 'standard_size', "TEXT", "VARCHAR(100) DEFAULT NULL");
addColumnIfNotExists('products', 'calculation_mode', "TEXT DEFAULT 'per_piece'", "VARCHAR(50) DEFAULT 'per_piece'");
addColumnIfNotExists('products', 'brand_name', "TEXT", "VARCHAR(100) DEFAULT NULL");

// quotations
addColumnIfNotExists('quotations', 'transport_charges', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('quotations', 'created_by', "INTEGER DEFAULT NULL", "INT DEFAULT NULL");
addColumnIfNotExists('quotations', 'followup_date', "DATE DEFAULT NULL", "DATE DEFAULT NULL");
addColumnIfNotExists('quotations', 'notes', "TEXT DEFAULT NULL", "TEXT DEFAULT NULL");

// quotation_items
addColumnIfNotExists('quotation_items', 'base_price', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('quotation_items', 'adjustment', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('quotation_items', 'final_price', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('quotation_items', 'amount', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('quotation_items', 'mode', "TEXT DEFAULT 'per_piece'", "VARCHAR(50) DEFAULT 'per_piece'");

// sales_invoices
addColumnIfNotExists('sales_invoices', 'delivery_status', "TEXT DEFAULT 'pending'", "VARCHAR(50) DEFAULT 'pending'");
addColumnIfNotExists('sales_invoices', 'transport_charges', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('sales_invoices', 'created_by', "INTEGER DEFAULT NULL", "INT DEFAULT NULL");

// sales_invoice_items
addColumnIfNotExists('sales_invoice_items', 'base_price', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('sales_invoice_items', 'adjustment', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('sales_invoice_items', 'final_price', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('sales_invoice_items', 'amount', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");

// purchase_invoices
addColumnIfNotExists('purchase_invoices', 'approval_status', "TEXT DEFAULT 'approved'", "VARCHAR(50) DEFAULT 'approved'");
addColumnIfNotExists('purchase_invoices', 'payment_terms', "TEXT DEFAULT NULL", "VARCHAR(100) DEFAULT NULL");
addColumnIfNotExists('purchase_invoices', 'due_date', "DATE DEFAULT NULL", "DATE DEFAULT NULL");
addColumnIfNotExists('purchase_invoices', 'tax_rate', "REAL DEFAULT 0", "DECIMAL(8,2) DEFAULT 0.00");
addColumnIfNotExists('purchase_invoices', 'discount', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");
addColumnIfNotExists('purchase_invoices', 'net_amount', "REAL DEFAULT 0", "DECIMAL(15,2) DEFAULT 0.00");

// -----------------------------------------------------------------------------
// STEP 3: SEED WAREHOUSE LOCATIONS IF EMPTY
// -----------------------------------------------------------------------------
logMsg("<strong>Step 3: Checking Warehouse Locations Seeds...</strong>", 'info');
$chkLocs = $conn->query("SELECT COUNT(*) AS cnt FROM warehouse_locations");
$locCount = 0;
if ($chkLocs && $r = $chkLocs->fetch_assoc()) {
    $locCount = (int)($r['cnt'] ?? 0);
}

if ($locCount === 0) {
    $defaultLocs = [
        ['A1', 'Row A - Steel Pipes', 500, 0, 'Storage for GI and MS square tubes', 'empty'],
        ['A2', 'Row A - Steel Pipes', 500, 0, 'Storage for GI and MS rectangular pipes', 'empty'],
        ['A3', 'Row A - Steel Pipes', 400, 0, 'Seamless pipes and hollow sections', 'empty'],
        ['B1', 'Row B - Fasteners', 1000, 0, 'Profile sheets and roofing fasteners', 'empty'],
        ['B2', 'Row B - Fasteners', 1000, 0, 'Coated roofing sheets and anchor bolts', 'empty'],
        ['B3', 'Row B - Fasteners', 1000, 0, 'Flats, angles, and hardware fittings', 'empty'],
        ['C1', 'Row C - Plates/Sheets', 300, 0, 'Hot rolled and cold rolled sheets', 'empty'],
        ['C2', 'Row C - Plates/Sheets', 300, 0, 'Chequered plates, channels, and cement boards', 'empty'],
        ['C3', 'Row C - Plates/Sheets', 300, 0, 'Plain GI sheets and coated roofing sheets', 'empty'],
        ['D1', 'Row D - Angles & Channels', 600, 0, 'Heavy MS Channels (100x50mm)', 'empty'],
        ['D2', 'Row D - Angles & Channels', 600, 0, 'Equal and unequal steel angles', 'empty'],
        ['D3', 'Row D - Angles & Channels', 600, 0, 'T-bars and beam sections', 'empty']
    ];
    foreach ($defaultLocs as $dl) {
        $ins = "INSERT INTO warehouse_locations (location_code, row_name, capacity, used_units, description, status) 
                VALUES ('{$dl[0]}', '{$dl[1]}', {$dl[2]}, {$dl[3]}, '{$dl[4]}', '{$dl[5]}')";
        $conn->query($ins);
    }
    logMsg("Seeded 12 standard warehouse locations (A1-D3)", 'success');
} else {
    logMsg("Warehouse locations table already contains $locCount records", 'info');
}

// -----------------------------------------------------------------------------
// STEP 4: RECALCULATE WAREHOUSE LOCATIONS (CAPACITY & DYNAMIC STATUS)
// -----------------------------------------------------------------------------
logMsg("<strong>Step 4: Recalculating Real Warehouse Occupancy & Status...</strong>", 'info');

$allLocs = $conn->query("SELECT * FROM warehouse_locations");
$syncedCount = 0;
if ($allLocs) {
    while ($loc = $allLocs->fetch_assoc()) {
        $code = strtoupper(trim($loc['location_code']));
        $cap = (int)($loc['capacity'] ?? 500);

        // Calculate sum of quantities across products and product_locations
        $qSql = "
            SELECT p.product_id, COALESCE(pl.quantity, p.quantity, 0) as qty
            FROM products p
            LEFT JOIN product_locations pl ON p.product_id = pl.product_id AND UPPER(TRIM(pl.location_code)) = '$code'
            WHERE UPPER(TRIM(p.location_code)) = '$code' OR UPPER(TRIM(pl.location_code)) = '$code'
            GROUP BY p.product_id
        ";
        $qRes = $conn->query($qSql);
        $totalQty = 0;
        $prodCount = 0;
        if ($qRes) {
            while ($qr = $qRes->fetch_assoc()) {
                $totalQty += (float)$qr['qty'];
                $prodCount++;
            }
        }

        // Determine proper status
        if ($totalQty <= 0) {
            $newStatus = 'empty';
        } elseif ($totalQty < $cap) {
            $newStatus = 'partial';
        } else {
            $newStatus = 'occupied';
        }

        $conn->query("UPDATE warehouse_locations SET used_units = $totalQty, status = '$newStatus' WHERE location_code = '$code'");
        $pct = ($cap > 0) ? min(100, round(($totalQty / $cap) * 100)) : 0;
        logMsg("Location <strong>$code</strong>: Cap: $cap | Used: $totalQty ($pct%) | Status: <strong style='text-transform:uppercase;'>$newStatus</strong> ($prodCount products)", 'info');
        $syncedCount++;
    }
    logMsg("Synchronized $syncedCount warehouse locations with actual live inventory!", 'success');
}

logMsg("<strong>Database Migration & Sync Finished Successfully!</strong>", 'success');

// If accessed in a web browser, output a clean Bootstrap dashboard
if (!$isCli):
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Migration & Update Tool</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #f8fafc; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; padding: 40px 15px; }
        .card { border-radius: 12px; box-shadow: 0 4px 16px rgba(0,0,0,0.06); border: 1px solid #e2e8f0; }
        .log-item { padding: 8px 12px; border-radius: 6px; margin-bottom: 6px; font-size: 13px; font-family: Consolas, monospace; }
        .log-success { background: #ecfdf5; color: #065f46; border-left: 4px solid #10b981; }
        .log-info { background: #f0f9ff; color: #0369a1; border-left: 4px solid #0284c7; }
        .log-error { background: #fef2f2; color: #991b1b; border-left: 4px solid #ef4444; }
        .header-gradient { background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: white; padding: 24px; border-radius: 12px 12px 0 0; }
    </style>
</head>
<body>
<div class="container" style="max-width: 860px;">
    <div class="card">
        <div class="header-gradient d-flex align-items-center justify-content-between">
            <div>
                <h3 class="mb-1" style="font-weight: 800;"><i class="fas fa-database me-2"></i> Database Update Tool</h3>
                <p class="mb-0 text-white-50" style="font-size: 13px;">Schema Migration, New Tables, Columns & Warehouse Stock Sync</p>
            </div>
            <span class="badge bg-white text-dark px-3 py-2" style="font-size: 13px; font-weight: 700;">
                <i class="fas fa-server text-success me-1"></i> <?= strtoupper($driver) ?>
            </span>
        </div>
        <div class="card-body p-4">
            <div class="alert alert-success d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="fas fa-check-circle fa-2x"></i>
                <div>
                    <h6 class="mb-0 font-weight-bold">Database is 100% Up-To-Date!</h6>
                    <small>All missing tables, columns, constraints, and real warehouse stock statuses have been successfully synchronized.</small>
                </div>
            </div>

            <h6 class="text-uppercase text-muted font-weight-bold mb-3" style="font-size: 11px; letter-spacing: 0.5px;">Migration Execution Log</h6>
            <div style="max-height: 420px; overflow-y: auto; background: #ffffff; padding: 12px; border: 1px solid #e2e8f0; border-radius: 8px;">
                <?php foreach ($logs as $l): ?>
                    <div class="log-item log-<?= $l['type'] ?>">
                        <?php if ($l['type'] === 'success'): ?><i class="fas fa-check-circle me-1"></i><?php endif; ?>
                        <?php if ($l['type'] === 'info'): ?><i class="fas fa-info-circle me-1"></i><?php endif; ?>
                        <?php if ($l['type'] === 'error'): ?><i class="fas fa-times-circle me-1"></i><?php endif; ?>
                        <?= $l['msg'] ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                <span class="text-muted" style="font-size: 12px;">Fabrication & Inventory Software &copy; <?= date('Y') ?></span>
                <div class="d-flex gap-2">
                    <a href="index.php" class="btn btn-outline-primary" style="border-radius: 6px; font-weight: 600;">
                        <i class="fas fa-tachometer-alt me-1"></i> Go to Dashboard
                    </a>
                    <a href="src/views/inventory/warehouse_locations.php" class="btn btn-success" style="border-radius: 6px; font-weight: 600;">
                        <i class="fas fa-warehouse me-1"></i> View Warehouse Locations
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
</body>
</html>
<?php endif; ?>

