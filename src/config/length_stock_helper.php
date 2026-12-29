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
        foreach (['length_label', 'item_description', 'sell_by'] as $colName) {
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
    if (!in_array('bundle_rate', $pCols, true)) {
        @$conn->query("ALTER TABLE products ADD COLUMN bundle_rate REAL DEFAULT 0");
        @$conn->query("UPDATE products SET bundle_rate = 0 WHERE bundle_rate IS NULL");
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
 * Syncs products.quantity to the exact sum of its product_length_stock buckets (allowing negative balances).
 */
function syncProductTotalFromLengths($conn, int $productId): void {
    if ($productId <= 0) {
        return;
    }
    $res = $conn->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(quantity), 0) AS total_qty FROM product_length_stock WHERE product_id = $productId");
    if ($res && ($row = $res->fetch_assoc()) && (int)$row['cnt'] > 0) {
        $totalQty = (float)$row['total_qty'];
        $conn->query("UPDATE products SET quantity = $totalQty WHERE product_id = $productId");
    }
}

/**
 * Credits (or upserts) stock for a specific (product_id, length_label) and updates updated_at
 * so the most recently added/updated length sorts first. Supports negative-to-positive offset math.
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
        $newQty = (float)$row['quantity'] + $qtyDelta;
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
        $initQty = $qtyDelta;
        $conn->query("
            INSERT INTO product_length_stock (product_id, length_label, length_ft, weight_per_piece, rate, quantity, updated_at, created_at)
            VALUES ($productId, '$escLabel', $lenFt, $weightPerPiece, $rate, $initQty, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
    }
    syncProductTotalFromLengths($conn, $productId);
}

/**
 * Deducts stock from a specific (product_id, length_label) bucket (allows negative/backorder)
 * and syncs products.quantity to the sum of length buckets.
 */
function deductProductLengthStock($conn, int $productId, string $lengthLabel, float $qty): void {
    ensureLengthStockSchema($conn);
    $label = normalizeLengthLabel($lengthLabel);
    if ($productId <= 0 || $label === '' || $qty <= 0) {
        return;
    }
    $lenFt = parseLengthFt($label);
    $escLabel = $conn->real_escape_string($label);
    $existing = $conn->query("SELECT id FROM product_length_stock WHERE product_id = $productId AND length_label = '$escLabel' LIMIT 1");
    if ($existing && $existing->num_rows > 0) {
        $row = $existing->fetch_assoc();
        $conn->query("
            UPDATE product_length_stock
            SET quantity = quantity - $qty,
                updated_at = CURRENT_TIMESTAMP
            WHERE id = " . (int)$row['id']
        );
    } else {
        $negQty = -$qty;
        $conn->query("
            INSERT INTO product_length_stock (product_id, length_label, length_ft, weight_per_piece, rate, quantity, updated_at, created_at)
            VALUES ($productId, '$escLabel', $lenFt, 0, 0, $negQty, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP)
        ");
    }
    syncProductTotalFromLengths($conn, $productId);
}

/**
 * Computes the effective per-unit quotation price from a product's base rate,
 * calculation mode, weight, and size text (matching create_quotation.php).
 */
function calculateQuotationUnitRate(float $rawRate, string $mode, float $weight = 0, string $sizeText = ''): float {
    $m = strtolower(trim($mode));
    if ((in_array($m, ['weight_x_cost', 'weight x cost', 'weight × rate', 'weight x rate'], true) || strpos($m, 'weight') !== false) && $weight > 0) {
        return round($rawRate * $weight, 2);
    }
    if (in_array($m, ['per_foot', 'per foot', 'by running foot'], true) && preg_match('/(\d+(?:\.\d+)?)\s*ft/i', $sizeText, $fm)) {
        $ft = (float)$fm[1];
        if ($ft > 0) {
            return round($rawRate * $ft, 2);
        }
    }
    return round($rawRate, 2);
}

/**
 * Returns quotation items whose live effective unit price differs from their quoted base_price.
 */
function getQuotationPriceChangedItems($conn, int $quotationId): array {
    if ($quotationId <= 0) {
        return [];
    }
    $res = $conn->query("
        SELECT qi.product_id, qi.base_price, qi.rate, qi.mode, qi.length_label, qi.sell_by,
               p.product_name, p.rate AS current_prod_rate, COALESCE(p.bundle_rate, 0) AS current_bundle_rate,
               p.weight AS prod_weight, p.calculation_mode,
               COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size,
               pls.rate AS current_len_rate, pls.weight_per_piece AS current_len_weight
        FROM quotation_items qi
        INNER JOIN products p ON p.product_id = qi.product_id
        LEFT JOIN product_length_stock pls
          ON pls.product_id = qi.product_id AND pls.length_label = qi.length_label AND qi.length_label != ''
        WHERE qi.quotation_id = $quotationId
    ");
    $changed = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $quotedRate = (float)($r['base_price'] ?? $r['rate'] ?? 0);
            $mode = (string)($r['calculation_mode'] ?: $r['mode'] ?: 'per_piece');
            $isBundleSale = (strtolower(trim((string)($r['sell_by'] ?? ''))) === 'bundle');
            $liveRawRate = ($isBundleSale && (float)($r['current_bundle_rate'] ?? 0) > 0)
                ? (float)$r['current_bundle_rate']
                : (((float)($r['current_len_rate'] ?? 0) > 0) ? (float)$r['current_len_rate'] : (float)($r['current_prod_rate'] ?? 0));
            $unitWeight = ((float)($r['current_len_weight'] ?? 0) > 0)
                ? (float)$r['current_len_weight']
                : (float)preg_replace('/[^0-9.]/', '', (string)($r['prod_weight'] ?? ''));
            $sizeText = trim((string)($r['length_label'] ?? '') . ' ' . (string)($r['standard_size'] ?? '') . ' ' . (string)($r['product_name'] ?? ''));
            $liveUnitRate = calculateQuotationUnitRate($liveRawRate, $mode, $unitWeight, $sizeText);

            // If length_label wasn't recorded on an older weight_x_cost row, check if quotedRate matches any saved length's live price
            if (empty($r['length_label']) && abs($liveUnitRate - $quotedRate) > 0.01) {
                $pidInt = (int)$r['product_id'];
                $lsChk = $conn->query("SELECT weight_per_piece, rate FROM product_length_stock WHERE product_id = $pidInt");
                $matchedSavedLen = false;
                if ($lsChk) {
                    while ($lsRow = $lsChk->fetch_assoc()) {
                        $lsRaw = ((float)$lsRow['rate'] > 0) ? (float)$lsRow['rate'] : $liveRawRate;
                        $lsUnit = calculateQuotationUnitRate($lsRaw, $mode, (float)$lsRow['weight_per_piece'], $sizeText);
                        if (abs($lsUnit - $quotedRate) <= 0.01) {
                            $matchedSavedLen = true;
                            break;
                        }
                    }
                }
                if ($matchedSavedLen) {
                    continue;
                }
            }

            if (abs($liveUnitRate - $quotedRate) > 0.01) {
                $changed[] = [
                    'name' => $r['product_name'] . (!empty($r['length_label']) ? ' (' . $r['length_label'] . ')' : ''),
                    'old' => $quotedRate,
                    'new' => $liveUnitRate,
                ];
            }
        }
    }
    return $changed;
}

/**
 * Builds a wa.me URL for a customer phone number with a pre-filled message.
 */
function buildWhatsAppUrl(?string $phone, string $message = 'hi the is om sai steel and hardware'): string {
    $digits = preg_replace('/[^0-9]/', '', (string)$phone);
    if ($digits === '') {
        return '';
    }
    if (strlen($digits) === 10) {
        $digits = '91' . $digits;
    }
    return 'https://wa.me/' . $digits . '?text=' . rawurlencode($message);
}

/**
 * Returns top most-sold / recently quoted / recently purchased products.
 */
function getSuggestedProducts($conn, int $limit = 8): array {
    $limit = max(1, $limit);
    $sql = "
        SELECT p.product_id, p.product_name, p.rate, COALESCE(p.quantity, 0) AS stock,
               COALESCE(p.location_code, '') AS location_code,
               COALESCE(s.sold_cnt, 0) + COALESCE(q.qtn_cnt, 0) + COALESCE(pi.pur_cnt, 0) AS pop_score,
               COALESCE(s.last_sold, q.last_qtn, pi.last_pur, p.created_at) AS last_used
        FROM products p
        LEFT JOIN (
            SELECT product_id, COUNT(*) AS sold_cnt, MAX(id) AS last_sold
            FROM sales_invoice_items
            GROUP BY product_id
        ) s ON s.product_id = p.product_id
        LEFT JOIN (
            SELECT product_id, COUNT(*) AS qtn_cnt, MAX(id) AS last_qtn
            FROM quotation_items
            GROUP BY product_id
        ) q ON q.product_id = p.product_id
        LEFT JOIN (
            SELECT product_id, COUNT(*) AS pur_cnt, MAX(id) AS last_pur
            FROM purchase_items
            GROUP BY product_id
        ) pi ON pi.product_id = p.product_id
        ORDER BY pop_score DESC, p.quantity DESC, last_used DESC, p.product_id ASC
        LIMIT $limit
    ";
    $res = $conn->query($sql);
    $list = [];
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $list[] = $r;
        }
    }
    return $list;
}
