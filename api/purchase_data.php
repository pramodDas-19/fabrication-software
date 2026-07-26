<?php
include '../src/config/db.php';
header('Content-Type: application/json');

// Initialize months
$monthlyData = array_fill(1, 12, 0);

// Fetch counts
$query = "SELECT CAST(strftime('%m', invoice_date) AS INTEGER) AS month_num, COUNT(*) AS total 
          FROM purchase_invoices 
          WHERE invoice_date IS NOT NULL AND invoice_date != ''
          GROUP BY strftime('%m', invoice_date)";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        if (!empty($row['month_num'])) {
            $monthlyData[(int)$row['month_num']] = (int)$row['total'];
        }
    }
}

$monthLabels = ["Jan", "Feb", "Mar", "Apr", "May", "Jun", 
                "Jul", "Aug", "Sep", "Oct", "Nov", "Dec"];

echo json_encode([
    "months" => $monthLabels,
    "purchases" => array_values($monthlyData)
]);
?>
