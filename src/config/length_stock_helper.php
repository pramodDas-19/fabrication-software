<?php

/**
 * Shared helpers for length-wise stock & pricing classification
 * specifically for the "Angle I beam flat & s/r bars" category.
 */

function isLengthClassifiedCategory(?string $categoryName): bool {
    $norm = strtolower(trim((string)$categoryName));
    if ($norm === '') {
        return false;
    }
    if ($norm === 'angle i beam flat & s/r bars' || $norm === 'a.i.f.b') {
        return true;
    }
    return (strpos($norm, 'angle') !== false && strpos($norm, 'beam') !== false && strpos($norm, 'flat') !== false);
}

function parseLengthFt(?string $lengthLabel): float {
    if ($lengthLabel === null) {
        return 0.0;
    }
    if (preg_match('/(\d+(?:\.\d+)?)/', $lengthLabel, $m)) {
        return (float)$m[1];
    }
    return 0.0;
}

function normalizeLengthLabel(?string $lengthLabel): string {
    $raw = trim((string)$lengthLabel);
    if ($raw === '') {
        return '';
    }
    if (preg_match('/^(\d+(?:\.\d+)?)\s*(?:ft|feet)?$/i', $raw, $m)) {
        $num = (float)$m[1];
        $formatted = (fmod($num, 1.0) == 0.0) ? (string)(int)$num : rtrim(rtrim(number_format($num, 2, '.', ''), '0'), '.');
        return $formatted . ' ft';
    }
    return $raw;
}

function ensureLengthStockSchema($conn): void {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    $conn->query("
        CREATE TABLE IF NOT EXISTS product_length_stock (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            product_id INTEGER NOT NULL,
            length_label TEXT NOT NULL,
            length_ft REAL DEFAULT 0,
            weight_per_piece REAL DEFAULT 0,
            rate REAL DEFAULT 0,
            quantity REAL DEFAULT 0,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            UNIQUE(product_id, length_label)
        )
    ");

    foreach (['quotation_items', 'sales_invoice_items'] as $tbl) {
        $colsRes = @$conn->query("PRAGMA table_info($tbl)");
        $existingCols = [];
        if ($colsRes) {
            while ($c = $colsRes->fetch_assoc()) {
                $existingCols[] = $c['name'] ?? '';
            }
        }
        foreach (['length_label', 'item_description'] as $colName) {
            if (!in_array($colName, $existingCols, true)) {
                @$conn->query("ALTER TABLE $tbl ADD COLUMN $colName TEXT DEFAULT NULL");
            }
        }
    }

    // Ensure stock_threshold exists on products (default 50)
    $pColsRes = @$conn->query("PRAGMA table_info(products)");
    $pCols = [];
    if ($pColsRes) {
        while ($c = $pColsRes->fetch_assoc()) {
            $pCols[] = $c['name'] ?? '';
        }
    }
    if (!in_array('stock_threshold', $pCols, true)) {
        @$conn->query("ALTER TABLE products ADD COLUMN stock_threshold INTEGER DEFAULT 50");
        @$conn->query("UPDATE products SET stock_threshold = 50 WHERE stock_threshold IS NULL");
    }
}

/**
 * Returns length rows for one product or all products, ordered most-recently-added/updated first.
 */
function getProductLengthStockMap($conn, ?int $productId = null): array {
    ensureLengthStockSchema($conn);
    $where = $productId !== null ? "WHERE product_id = " . (int)$productId : "";
    $res = $conn->query("
        SELECT id, product_id, length_label, length_ft, weight_per_piece, rate, quantity, updated_at, created_at
        FROM product_length_stock
        $where
        ORDER BY updated_at DESC, id DESC
    ");
    $map = [];
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $pid = (int)$row['product_id'];
            $map[$pid][] = [
                'id' => (int)$row['id'],
                'length_label' => $row['length_label'],
                'length_ft' => (float)$row['length_ft'],
                'weight_per_piece' => (float)$row['weight_per_piece'],
                'rate' => (float)$row['rate'],
                'quantity' => (float)$row['quantity'],
                'updated_at' => $row['updated_at'],
            ];
        }
    }
    return $productId !== null ? ($map[$productId] ?? []) : $map;
}

/**
 * Credits (or upserts) stock for a specific (product_id, length_label) and updates updated_at
 * so the most recently added/updated length sorts first.
 */
function upsertProductLengthStock($conn, int $productId, string $lengthLabel, float $qtyDelta, float $weightPerPiece = 0, float $rate = 0): void {
    ensureLengthStockSchema($conn);
    $label = normalizeLengthLabel($lengthLabel);
    if ($productId <= 0 || $label === '') {
        return;
    }
    $lenFt = parseLengthFt($label);
    $escLabel = $conn->real_escape_string($label);

    $existing = $conn->query("SELECT id, weight_per_piece, rate, quantity FROM product_length_stock WHERE product_id = $productId AND length_label = '$escLabel' LIMIT 1");
    if ($existing && $existing->num_rows > 0) {
        $row = $existing->fetch_assoc();
        $newQty = max(0, (float)$row['quantity'] + $qtyDelta);
        $newWeight = $weightPerPiece > 0 ? $weightPerPiece : (float)$row['weight_per_piece'];
        $newRate = $rate > 0 ? $rate : (float)$row['rate'];
        $conn->query("
            UPDATE product_length_stock
            SET quantity = $newQty,
                weight_per_piece = $newWeight,
                rate = $newRate,
                length_ft = $lenFt,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = " . (int)$row['id']
        );
    } else {
        $initQty = max(0, $qtyDelta);
        $conn->query("
            INSERT INTO product_length_stock (product_id, length_label, length_ft, weight_per_piece, rate, quantity, updated_at, created_at)
            VALUES ($productId, '$escLabel', $lenFt, $weightPerPiece, $rate, $initQty, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
    }
}

/**
 * Deducts stock from a specific (product_id, length_label) bucket.
 */
function deductProductLengthStock($conn, int $productId, string $lengthLabel, float $qty): void {
    ensureLengthStockSchema($conn);
    $label = normalizeLengthLabel($lengthLabel);
    if ($productId <= 0 || $label === '' || $qty <= 0) {
        return;
    }
    $escLabel = $conn->real_escape_string($label);
    $conn->query("
        UPDATE product_length_stock
        SET quantity = CASE WHEN (quantity - $qty) < 0 THEN 0 ELSE (quantity - $qty) END
        WHERE product_id = $productId AND length_label = '$escLabel'
    ");
}
