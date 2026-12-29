<?php
if (!headers_sent()) {
    header('Content-Type: application/json');
}
include __DIR__ . '/../src/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$productId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;
if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product ID']);
    exit;
}

$pRes = $conn->query("
    SELECT p.*, c.category_name, s.subcategory_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.category_id 
    LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id 
    WHERE p.product_id = $productId
");

if (!$pRes || $pRes->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found']);
    exit;
}

$p = $pRes->fetch_assoc();
$name = $p['product_name'];

// Determine if this is a bundle, roll, or meter product
$cleanName = preg_replace('/\s*\((15m Bundle|Per Meter|Bundle|Meter|Roll)\)/i', '', $name);
$cleanName = trim($cleanName);

// Look for paired products (bundle & meter)
$pairRes = $conn->query("
    SELECT product_id, product_name, calculation_mode, standard_size, quantity, rate, location_code 
    FROM products 
    WHERE product_name LIKE '" . $conn->real_escape_string($cleanName) . "%'
    ORDER BY product_id ASC
");

$bundleProd = null;
$meterProd = null;

if ($pairRes) {
    while ($r = $pairRes->fetch_assoc()) {
        $modeLower = strtolower($r['calculation_mode'] ?? '');
        $nameLower = strtolower($r['product_name'] ?? '');

        if ($modeLower === 'per_bundle' || strpos($nameLower, 'bundle') !== false || strpos($nameLower, 'roll') !== false) {
            if (!$bundleProd || strpos($nameLower, '(15m bundle)') !== false) {
                $bundleProd = $r;
            }
        }
        if ($modeLower === 'per_meter' || strpos($nameLower, 'meter') !== false) {
            if (!$meterProd || strpos($nameLower, '(per meter)') !== false) {
                $meterProd = $r;
            }
        }
    }
}

// Fallbacks
if (!$bundleProd && ($p['calculation_mode'] === 'per_bundle' || stripos($name, 'bundle') !== false)) {
    $bundleProd = $p;
}
if (!$meterProd && ($p['calculation_mode'] === 'per_meter' || stripos($name, 'meter') !== false)) {
    $meterProd = $p;
}

$isBundleOrMeter = ($bundleProd !== null || $meterProd !== null || in_array($p['calculation_mode'], ['per_bundle', 'per_meter'], true));

// Determine standard bundle length
$stdLength = 15.0; // Default for wire/mesh bundles
$sizeStr = ($bundleProd['standard_size'] ?? $p['standard_size'] ?? '');
$nameStr = ($bundleProd['product_name'] ?? $p['product_name'] ?? '');

if (preg_match('/(\d+(\.\d+)?)\s*(m|mtr|meter)/i', $sizeStr, $matches)) {
    $stdLength = (float)$matches[1];
} elseif (preg_match('/(\d+(\.\d+)?)\s*(m|mtr|meter)/i', $nameStr, $matches)) {
    $stdLength = (float)$matches[1];
} else {
    // Fallback to latest approved purchase's bundle_meters if available
    $bmPiRes = $conn->query("SELECT pi.additional_info FROM purchase_items pi INNER JOIN purchase_invoices inv ON (inv.id = pi.purchase_invoice_id OR inv.id = pi.invoice_id) WHERE pi.product_id = $productId AND inv.approval_status = 'approved' ORDER BY pi.id DESC LIMIT 1");
    if ($bmPiRes && $bmPiRow = $bmPiRes->fetch_assoc()) {
        $bmDecoded = json_decode($bmPiRow['additional_info'] ?? '', true);
        if (is_array($bmDecoded) && !empty($bmDecoded['bundle_meters']) && (float)$bmDecoded['bundle_meters'] > 0) {
            $stdLength = (float)$bmDecoded['bundle_meters'];
        }
    }
}

$allPids = array_unique(array_filter([
    $p['product_id'],
    $bundleProd['product_id'] ?? null,
    $meterProd['product_id'] ?? null
]));
$pidList = implode(',', $allPids);

$openPieces = [];
$totalOpenMeters = 0;
if (!empty($pidList)) {
    $cpRes = $conn->query("
        SELECT id, product_id, original_length, remaining_length, quantity, location_code, notes, created_at 
        FROM cut_pieces 
        WHERE product_id IN ($pidList) AND remaining_length > 0 AND quantity > 0 
        ORDER BY remaining_length DESC, id ASC
    ");
    if ($cpRes) {
        while ($cp = $cpRes->fetch_assoc()) {
            $remLen = (float)$cp['remaining_length'];
            $qtyCnt = max(1, (int)$cp['quantity']);
            for ($qIdx = 1; $qIdx <= $qtyCnt; $qIdx++) {
                $openPieces[] = [
                    'id' => (int)$cp['id'],
                    'unit_key' => $cp['id'] . '-' . $qIdx,
                    'label' => $qtyCnt > 1 ? ('#' . $cp['id'] . ' (' . $qIdx . '/' . $qtyCnt . ')') : ('#' . $cp['id']),
                    'product_id' => (int)$cp['product_id'],
                    'original_length' => (float)$cp['original_length'],
                    'remaining_length' => $remLen,
                    'quantity' => 1,
                    'location_code' => $cp['location_code'],
                    'notes' => $cp['notes'],
                    'created_at' => $cp['created_at']
                ];
                $totalOpenMeters += $remLen;
            }
        }
    }
}

$sealedBundles = (float)($bundleProd['quantity'] ?? ($p['quantity'] ?? 0));
$sealedMeters = $sealedBundles * $stdLength;

$descBundleRate = 0.0;
if (!empty($p['description']) && preg_match('/Bundle Price:\s*₹?\s*([0-9,]+(?:\.\d+)?)/i', $p['description'], $bm)) {
    $descBundleRate = (float)str_replace(',', '', $bm[1]);
}
$prodBundleRate = (float)($p['bundle_rate'] ?? 0);
$meterRate = (float)($meterProd['rate'] ?? ($p['calculation_mode'] === 'per_meter' ? $p['rate'] : 0));
if ($prodBundleRate > 0) {
    $bundleRate = $prodBundleRate;
} elseif ($p['calculation_mode'] === 'per_bundle') {
    $bundleRate = (float)$p['rate'];
} elseif ($bundleProd && (int)$bundleProd['product_id'] !== (int)$p['product_id'] && (float)$bundleProd['rate'] > 0) {
    $bundleRate = (float)$bundleProd['rate'];
} elseif ($descBundleRate > 0) {
    $bundleRate = $descBundleRate;
} elseif ($meterRate > 0) {
    $bundleRate = $meterRate * $stdLength;
} else {
    $bundleRate = 0.0;
}
if ($meterRate <= 0 && $bundleRate > 0 && $stdLength > 0) {
    $meterRate = round($bundleRate / $stdLength, 2);
}

echo json_encode([
    'status'             => 'success',
    'is_bundle_product'  => $isBundleOrMeter,
    'current_product'    => [
        'id'               => (int)$p['product_id'],
        'name'             => $p['product_name'],
        'clean_name'       => $cleanName,
        'calculation_mode' => $p['calculation_mode'],
        'rate'             => (float)$p['rate'],
        'quantity'         => (float)$p['quantity'],
        'location_code'    => $p['location_code'] ?? 'Unassigned'
    ],
    'bundle_product'     => $bundleProd ? [
        'id'            => (int)$bundleProd['product_id'],
        'name'          => $bundleProd['product_name'],
        'rate'          => (float)$bundleProd['rate'],
        'quantity'      => (float)$bundleProd['quantity'],
        'location_code' => $bundleProd['location_code'] ?? 'Unassigned'
    ] : null,
    'meter_product'      => $meterProd ? [
        'id'            => (int)$meterProd['product_id'],
        'name'          => $meterProd['product_name'],
        'rate'          => (float)$meterProd['rate'],
        'quantity'      => (float)$meterProd['quantity'],
        'location_code' => $meterProd['location_code'] ?? 'Unassigned'
    ] : null,
    'std_length'         => $stdLength,
    'sealed_bundles'     => $sealedBundles,
    'sealed_meters'      => $sealedMeters,
    'bundle_rate'        => $bundleRate,
    'meter_rate'         => $meterRate,
    'open_pieces'        => $openPieces,
    'total_open_meters'  => $totalOpenMeters,
    'total_open_pieces'  => count($openPieces)
]);

