<?php
include '../src/config/db.php';

// Initialize data
$months = [];
$purchase_counts = [];

// Loop through 12 months
for ($i = 1; $i <= 12; $i++) {
    $monthLabel = date('M', mktime(0, 0, 0, $i, 1));
    $months[] = $monthLabel;
    $monthStr = sprintf('%02d', $i);
    $yearStr = date('Y');

    $isSqlite = (stripos(get_class($conn), 'sqlite') !== false);
    $whereClause = $isSqlite
        ? "strftime('%m', invoice_date) = '$monthStr' AND strftime('%Y', invoice_date) = '$yearStr'"
        : "MONTH(invoice_date) = " . (int)$i . " AND YEAR(invoice_date) = " . (int)$yearStr;

    // Count invoices for the month
    $query = $conn->query("
        SELECT COUNT(*) AS count 
        FROM purchase_invoices 
        WHERE $whereClause
    ");
    $row = $query ? $query->fetch_assoc() : ['count' => 0];
    $purchase_counts[] = (int)($row['count'] ?? 0);
}

// Return JSON
echo json_encode([
    'months' => $months,
    'purchases' => $purchase_counts
]);
?>