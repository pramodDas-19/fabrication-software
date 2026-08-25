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
$productId = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$originalLength = isset($_POST['original_length']) ? (float)$_POST['original_length'] : 6.0;
$remainingLength = isset($_POST['remaining_length']) ? (float)$_POST['remaining_length'] : 0.0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
$locationCode = isset($_POST['location_code']) ? trim($_POST['location_code']) : '';
$notes = isset($_POST['notes']) ? trim($_POST['notes']) : '';

if ($quantity <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Quantity must be at least 1.']);
    exit;
}

if ($remainingLength <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Remaining length must be greater than 0.']);
    exit;
}

$locationCodeEsc = $conn->real_escape_string($locationCode);
$notesEsc = $conn->real_escape_string($notes);

if ($id > 0) {
    // Update existing cut piece
    $sql = "UPDATE cut_pieces 
            SET remaining_length = $remainingLength,
                quantity = $quantity,
                location_code = '$locationCodeEsc',
                notes = '$notesEsc'
            WHERE id = $id";
    
    if ($conn->query($sql)) {
        echo json_encode(['status' => 'success', 'message' => 'Cut piece updated successfully.']);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error()]);
    }
} else {
    // Insert new cut piece
    if ($productId <= 0) {
        echo json_encode(['status' => 'error', 'message' => 'Please select a valid product.']);
        exit;
    }

    if ($originalLength <= 0) {
        $originalLength = $remainingLength;
    }

    $sql = "INSERT INTO cut_pieces (product_id, original_length, remaining_length, quantity, location_code, notes)
            VALUES ($productId, $originalLength, $remainingLength, $quantity, '$locationCodeEsc', '$notesEsc')";

    if ($conn->query($sql)) {
        $newId = $conn->insert_id();
        
        // Log into stock_logs
        $logRemarks = "Manual Cut Piece Logged (ID: #$newId, Length: {$remainingLength}m, Qty: $quantity)";
        $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) 
                      VALUES ($productId, 'CUT_PIECE_IN', $quantity, '" . $conn->real_escape_string($logRemarks) . "')");

        echo json_encode(['status' => 'success', 'message' => 'Cut piece logged into yard stock successfully.', 'id' => $newId]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Database error: ' . $conn->error()]);
    }
}
?>
