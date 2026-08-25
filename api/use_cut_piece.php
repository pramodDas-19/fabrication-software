<?php
header('Content-Type: application/json');
include __DIR__ . '/../src/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$qtyUsed = isset($_POST['quantity_used']) ? intval($_POST['quantity_used']) : 1;
$reason = isset($_POST['reason']) ? trim($_POST['reason']) : 'Allocated for fabrication/order';

if ($id <= 0 || $qtyUsed <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters.']);
    exit;
}

$res = $conn->query("SELECT * FROM cut_pieces WHERE id = $id");
if (!$res || $res->num_rows === 0) {
    echo json_encode(['status' => 'error', 'message' => 'Cut piece record not found.']);
    exit;
}

$piece = $res->fetch_assoc();
$currentQty = (int)$piece['quantity'];
$productId = (int)$piece['product_id'];

if ($qtyUsed > $currentQty) {
    echo json_encode(['status' => 'error', 'message' => "Requested quantity ($qtyUsed) exceeds available quantity ($currentQty)."]);
    exit;
}

$newQty = $currentQty - $qtyUsed;

if ($newQty <= 0) {
    $conn->query("DELETE FROM cut_pieces WHERE id = $id");
} else {
    $conn->query("UPDATE cut_pieces SET quantity = $newQty WHERE id = $id");
}

// Log audit trail in stock_logs
$remarks = "Cut Piece Allocated: {$piece['remaining_length']}m (Qty: $qtyUsed). Reason: $reason";
$conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
              VALUES ($productId, 'CUT_PIECE_OUT', $qtyUsed, '" . $conn->real_escape_string($remarks) . "')");

echo json_encode([
    'status' => 'success', 
    'message' => "Successfully allocated $qtyUsed cut piece(s).",
    'remaining_quantity' => $newQty
]);
?>
