<?php
/**
 * One-click script for team members to populate their local SQLite database
 * (fabrication_admin.db) with the exact schema and data from local_sqlite_dump.sql.
 *
 * Usage: php database/import_to_local_sqlite.php
 */

$rootDir = dirname(__DIR__);
$dbPath = $rootDir . DIRECTORY_SEPARATOR . 'fabrication_admin.db';
$sqlPath = __DIR__ . DIRECTORY_SEPARATOR . 'local_sqlite_dump.sql';

if (!file_exists($sqlPath)) {
    fwrite(STDERR, "Error: local_sqlite_dump.sql not found at $sqlPath\n");
    exit(1);
}

$sql = file_get_contents($sqlPath);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "Error: local_sqlite_dump.sql is empty.\n");
    exit(1);
}

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = OFF;');
    $pdo->beginTransaction();
    $pdo->exec($sql);
    $pdo->commit();
    echo "Success! Local SQLite database updated at: $dbPath\n";

    foreach (['categories', 'subcategories', 'products', 'product_length_stock', 'cut_pieces', 'warehouse_locations', 'warehouse_grids', 'customers', 'users', 'quotations', 'sales_invoices', 'purchase_invoices'] as $t) {
        $cnt = $pdo->query("SELECT COUNT(*) FROM \"$t\"")->fetchColumn();
        echo "  $t: $cnt\n";
    }
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fwrite(STDERR, "Import failed: " . $e->getMessage() . "\n");
    exit(1);
}
