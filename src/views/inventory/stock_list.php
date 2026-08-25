<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];
$stock_sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.calculation_mode,
        p.quantity AS remaining_stock,
        p.rate,
        COALESCE(SUM(CASE WHEN sl.stock_type = 'IN' THEN sl.quantity ELSE 0 END), 0) AS received_stock,
        COALESCE(SUM(CASE WHEN sl.stock_type = 'OUT' THEN sl.quantity ELSE 0 END), 0) AS deducted_stock,
        MAX(sl.created_at) AS last_activity
    FROM products p
    LEFT JOIN stock_logs sl ON sl.product_id = p.product_id
    GROUP BY p.product_id, p.product_name, p.calculation_mode, p.quantity, p.rate
    ORDER BY p.product_name ASC
";
$stock_result = $conn->query($stock_sql);

$movement_sql = "
    SELECT sl.stock_type, sl.quantity, sl.remarks, sl.created_at, p.product_name
    FROM stock_logs sl
    LEFT JOIN products p ON p.product_id = sl.product_id
    ORDER BY sl.created_at DESC, sl.id DESC
    LIMIT 100
";
$movement_result = $conn->query($movement_sql);
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .stock-page .page-header { margin-bottom: 22px; }
    .stock-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 22px; }
    .stock-summary-card { padding: 20px 22px; background: #fff; border: 1px solid #e9ecef; border-radius: 10px; box-shadow: 0 3px 14px rgba(30,90,168,.05); }
    .stock-summary-card span { display: block; color: #6c757d; font-size: 12px; font-weight: 600; letter-spacing: .5px; text-transform: uppercase; }
    .stock-summary-card strong { display: block; margin-top: 8px; color: #1d2939; font-size: 25px; }
    .stock-summary-card.received { border-left: 4px solid #16845b; }
    .stock-summary-card.deducted { border-left: 4px solid #d9534f; }
    .stock-summary-card.remaining { border-left: 4px solid #1E5AA8; }
    .stock-summary-card.received strong { color: #16845b; }
    .stock-summary-card.deducted strong { color: #c0392b; }
    .stock-summary-card.remaining strong { color: #1E5AA8; }
    .stock-panel { background: #fff; border: 1px solid #e9ecef; border-radius: 10px; box-shadow: 0 3px 14px rgba(30,90,168,.05); overflow: hidden; margin-bottom: 22px; }
    .stock-panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 20px 22px; border-bottom: 1px solid #e9ecef; }
    .stock-panel-heading h5 { margin: 0; color: #1E5AA8; font-size: 17px; font-weight: 700; }
    .stock-panel-heading span { color: #98a2b3; font-size: 12px; }
    .stock-table { margin: 0; min-width: 780px; }
    .stock-table thead th { padding: 13px 16px; background: #ebf5fb; border-bottom: 2px solid #5dade2; color: #1a5276; font-size: 11px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; white-space: nowrap; }
    .stock-table tbody td { padding: 14px 16px; color: #475467; vertical-align: middle; }
    .stock-table tbody tr:last-child td { border-bottom: 0; }
    .stock-table .product-name { color: #1d2939; font-weight: 600; }
    .stock-number { font-weight: 700; }
    .stock-number.remaining { color: #1E5AA8; }
    .stock-number.in { color: #16845b; }
    .stock-number.out { color: #c0392b; }
    .stock-badge { display: inline-block; padding: 4px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .stock-badge.in { background: #e8f7ef; color: #16845b; }
    .stock-badge.out { background: #fdeceb; color: #c0392b; }
    .empty-stock { padding: 28px; color: #98a2b3; text-align: center; }
    @media (max-width: 767px) { .stock-summary { grid-template-columns: 1fr; } .stock-panel-heading { align-items: flex-start; flex-direction: column; } }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<div class="page-wrapper">
<div class="content stock-page">
    <div class="page-header">
        <div class="page-title">
            <h4>Stock Management</h4>
            <h6>Track received, deducted, and remaining stock</h6>
        </div>
    </div>

    <?php
    $summary_result = $conn->query("SELECT
        COALESCE(SUM(CASE WHEN stock_type = 'IN' THEN quantity ELSE 0 END), 0) AS received,
        COALESCE(SUM(CASE WHEN stock_type = 'OUT' THEN quantity ELSE 0 END), 0) AS deducted
        FROM stock_logs");
    $summary = $summary_result ? $summary_result->fetch_assoc() : ['received' => 0, 'deducted' => 0];
    $remaining_total = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS remaining FROM products");
    $remaining = $remaining_total ? $remaining_total->fetch_assoc()['remaining'] : 0;
    ?>
    <div class="stock-summary">
        <div class="stock-summary-card received"><span>Total Received</span><strong><?= number_format((float)$summary['received'], 2) ?></strong></div>
        <div class="stock-summary-card deducted"><span>Total Deducted</span><strong><?= number_format((float)$summary['deducted'], 2) ?></strong></div>
        <div class="stock-summary-card remaining"><span>Total Remaining</span><strong><?= number_format((float)$remaining, 2) ?></strong></div>
    </div>

    <div class="stock-panel">
        <div class="stock-panel-heading"><h5>Current Stock By Product</h5><span>Purchase entries minus finalized quotations</span></div>
        <div class="table-responsive">
            <table class="table stock-table">
                <thead><tr><th>Product</th><th>Mode</th><th>Received</th><th>Deducted</th><th>Remaining</th><th>Rate</th><th>Last Activity</th></tr></thead>
                <tbody>
                <?php if (!$stock_result || $stock_result->num_rows === 0): ?>
                    <tr><td colspan="7" class="empty-stock">No stock records found.</td></tr>
                <?php else: while ($row = $stock_result->fetch_assoc()): ?>
                    <tr>
                        <td class="product-name"><?= htmlspecialchars($row['product_name'] ?? '') ?></td>
                        <td><?= htmlspecialchars($row['calculation_mode'] ?? '') ?></td>
                        <td class="stock-number in">+<?= number_format((float)$row['received_stock'], 2) ?></td>
                        <td class="stock-number out">-<?= number_format((float)$row['deducted_stock'], 2) ?></td>
                        <td class="stock-number remaining"><?= number_format((float)$row['remaining_stock'], 2) ?></td>
                        <td>₹<?= number_format((float)$row['rate'], 2) ?></td>
                        <td><?= $row['last_activity'] ? date('d-m-Y H:i', strtotime($row['last_activity'])) : 'No movement yet' ?></td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="stock-panel">
        <div class="stock-panel-heading"><h5>Stock Movement History</h5><span>Latest 100 movements</span></div>
        <div class="table-responsive">
            <table class="table stock-table">
                <thead><tr><th>Date</th><th>Product</th><th>Type</th><th>Quantity</th><th>Remarks</th></tr></thead>
                <tbody>
                <?php if (!$movement_result || $movement_result->num_rows === 0): ?>
                    <tr><td colspan="5" class="empty-stock">No stock movements found.</td></tr>
                <?php else: while ($movement = $movement_result->fetch_assoc()): ?>
                    <tr>
                        <td><?= date('d-m-Y H:i', strtotime($movement['created_at'])) ?></td>
                        <td class="product-name"><?= htmlspecialchars($movement['product_name'] ?? 'Unknown product') ?></td>
                        <td><span class="stock-badge <?= $movement['stock_type'] === 'IN' ? 'in' : 'out' ?>"><?= htmlspecialchars($movement['stock_type']) ?></span></td>
                        <td class="stock-number <?= $movement['stock_type'] === 'IN' ? 'in' : 'out' ?>"><?= $movement['stock_type'] === 'IN' ? '+' : '-' ?><?= number_format((float)$movement['quantity'], 2) ?></td>
                        <td><?= htmlspecialchars($movement['remarks'] ?? '') ?></td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</div>
</div>
</div>
<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>
</body>
</html>
