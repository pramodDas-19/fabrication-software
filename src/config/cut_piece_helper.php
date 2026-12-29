<?php
/**
 * Ensures the designated CUT-PIECE warehouse location exists and transfers
 * leftover cut pieces / opened bundle remainders into it automatically.
 */
function ensureCutPieceLocation($conn, $locCode = 'CUT-PIECE') {
    $locEsc = $conn->real_escape_string(strtoupper(trim($locCode)));
    $chk = $conn->query("SELECT id FROM warehouse_locations WHERE UPPER(location_code) = '$locEsc' LIMIT 1");
    if ($chk && $chk->num_rows > 0) {
        return (int)$chk->fetch_assoc()['id'];
    }
    $conn->query("INSERT INTO warehouse_locations (location_code, row_name, capacity, used_units, description, status)
                  VALUES ('$locEsc', 'Cut-Piece Yard', 1000, 0, 'Designated storage for opened bundles & leftover cut pieces', 'empty')");
    return (int)$conn->insert_id();
}

function transferCutPieceToLocation($conn, $productId, $origLen, $remLen, $qtyPieces, $notes, $cutLocCode = 'CUT-PIECE') {
    $productId = (int)$productId;
    $origLen   = (float)$origLen;
    $remLen    = (float)$remLen;
    $qtyPieces = max(1, (float)$qtyPieces);
    $cutLocCode = strtoupper(trim($cutLocCode ?: 'CUT-PIECE'));
    $locId     = ensureCutPieceLocation($conn, $cutLocCode);
    $locEsc    = $conn->real_escape_string($cutLocCode);
    $notesEsc  = $conn->real_escape_string($notes);

    // Ensure product_locations has capacity column
    $capCheck = @$conn->query("SELECT capacity FROM product_locations LIMIT 1");
    if (!$capCheck) {
        @$conn->query("ALTER TABLE product_locations ADD COLUMN capacity DOUBLE DEFAULT 0");
    }

    // Insert into cut_pieces table
    $conn->query("INSERT INTO cut_pieces (product_id, original_length, remaining_length, quantity, location_code, notes)
                  VALUES ($productId, $origLen, $remLen, $qtyPieces, '$locEsc', '$notesEsc')");

    // Transfer / reflect in product_locations under CUT-PIECE location
    $plChk = $conn->query("SELECT id, quantity FROM product_locations WHERE product_id = $productId AND UPPER(location_code) = '$locEsc' LIMIT 1");
    if ($plChk && $plRow = $plChk->fetch_assoc()) {
        $plId = (int)$plRow['id'];
        $conn->query("UPDATE product_locations SET quantity = quantity + $qtyPieces, updated_at = CURRENT_TIMESTAMP WHERE id = $plId");
    } else {
        $conn->query("INSERT INTO product_locations (product_id, location_id, location_code, quantity, capacity)
                      VALUES ($productId, $locId, '$locEsc', $qtyPieces, 100)");
    }

    // Update warehouse_locations totals
    $sumRes = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS used_qty FROM product_locations WHERE UPPER(location_code) = '$locEsc'");
    $used = $sumRes ? (float)$sumRes->fetch_assoc()['used_qty'] : $qtyPieces;
    $conn->query("UPDATE warehouse_locations SET used_units = $used, status = 'partial' WHERE id = $locId");
}
