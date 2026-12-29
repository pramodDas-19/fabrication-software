<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';
require_once __DIR__ . '/../src/config/length_stock_helper.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized access.']);
    exit;
}

$isInventoryRole = in_array(strtolower($_SESSION['user']['role'] ?? ''), ['inventory', 'inventory_manager'], true);

$productId = (int)($_GET['product_id'] ?? 0);
if ($productId <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid product ID.']);
    exit;
}

// 1. Product summary
$pRes = $conn->query("
    SELECT p.product_id, p.product_name, p.description, p.rate, p.weight, p.quantity, p.location_code, p.calculation_mode, c.category_name
    FROM products p
    LEFT JOIN categories c ON c.category_id = p.category_id
    WHERE p.product_id = $productId
    LIMIT 1
");
if (!$pRes || $pRes->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Product not found.']);
    exit;
}
$product = $pRes->fetch_assoc();
if ($isInventoryRole) {
    unset($product['rate']);
}

// 2. Purchase history (price, weight, location, qty added, date, description)
$purchases = [];
$purRes = $conn->query("
    SELECT pi.id, pi.quantity, pi.weight, pi.rate, pi.total, pi.amount, pi.additional_info,
           inv.invoice_number, inv.invoice_no, inv.invoice_date, inv.supplier_name, inv.party_name, inv.approval_status, inv.created_at
    FROM purchase_items pi
    LEFT JOIN purchase_invoices inv ON (inv.id = pi.purchase_invoice_id OR inv.id = pi.invoice_id)
    WHERE pi.product_id = $productId
    ORDER BY pi.id DESC
    LIMIT 50
");
if ($purRes) {
    while ($row = $purRes->fetch_assoc()) {
        $loc = '';
        $lenLbl = '';
        $desc = '';
        if (!empty($row['additional_info'])) {
            $decoded = json_decode($row['additional_info'], true);
            if (is_array($decoded)) {
                $loc = $decoded['storage_location'] ?? '';
                $lenLbl = trim((string)($decoded['length_label'] ?? ''));
                $desc = $decoded['notes'] ?? '';
            } else {
                $desc = $row['additional_info'];
            }
        }
        $locDisplay = $loc ?: 'UNASSIGNED';
        $purchases[] = [
            'invoice_number' => $row['invoice_number'] ?: $row['invoice_no'] ?: 'N/A',
            'date' => $row['invoice_date'] ?: ($row['created_at'] ? date('Y-m-d', strtotime($row['created_at'])) : 'N/A'),
            'supplier' => $row['supplier_name'] ?: $row['party_name'] ?: 'Unknown Supplier',
            'quantity' => (float)$row['quantity'],
            'weight' => (float)($row['weight'] ?? 0),
            'rate' => $isInventoryRole ? null : (float)$row['rate'],
            'total' => $isInventoryRole ? null : (float)($row['total'] ?: $row['amount'] ?: 0),
            'location' => $locDisplay,
            'length_label' => $lenLbl,
            'description' => $desc,
            'approval_status' => $row['approval_status'] ?? 'approved'
        ];
    }
}

// 3. Stock movement audit logs
$movements = [];
$movRes = $conn->query("
    SELECT stock_type, quantity, remarks, created_at
    FROM stock_logs
    WHERE product_id = $productId
    ORDER BY created_at DESC, id DESC
    LIMIT 100
");
if ($movRes) {
    while ($m = $movRes->fetch_assoc()) {
        $movements[] = [
            'stock_type' => $m['stock_type'],
            'quantity' => (float)$m['quantity'],
            'remarks' => $m['remarks'] ?? '',
            'created_at' => $m['created_at'] ? date('d-m-Y H:i', strtotime($m['created_at'])) : ''
        ];
    }
}

$lengthRows = getProductLengthStockMap($conn, $productId);

echo json_encode([
    'status' => 'success',
    'product' => $product,
    'lengths' => $lengthRows,
    'purchases' => $purchases,
    'movements' => $movements
]);
