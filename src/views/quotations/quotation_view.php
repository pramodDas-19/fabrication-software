<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';

if (!isset($_GET['id'])) {
    die("Quotation not found.");
}

$quotation_id = intval($_GET['id']);

$sql = $conn->query("
SELECT q.*, c.name AS client_name, c.phone AS client_phone,
       c.company AS client_company, c.contact_person, c.address AS client_address,
       COALESCE(u.email, 'Admin') AS created_by_name
FROM quotations q
LEFT JOIN customers c ON c.id = q.customer_id
LEFT JOIN users u ON u.id = q.created_by
WHERE q.id='$quotation_id'
");

if (!$sql || $sql->num_rows == 0){
    die("Quotation not found.");
}

$q = $sql->fetch_assoc();

$item_sql = $conn->query("
SELECT
qi.*,
p.product_name
FROM quotation_items qi
LEFT JOIN products p
ON qi.product_id=p.product_id
WHERE qi.quotation_id='$quotation_id'
");
?>

<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<style>
    .quotation-card-container { max-width: 1100px; margin: 0 auto; padding: 20px; }
    .quotation-card { overflow: hidden; background: #fff; border: 2px solid #e9ecef; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,.08); }
    .quotation-card-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 24px; padding: 24px 32px; background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; }
    .quotation-card-header h1 { margin: 0 0 8px; color: #fff; font-size: 28px; font-weight: 700; }
    .quotation-card-header p { margin: 0; color: rgba(255,255,255,.9); font-size: 14px; }
    .quotation-card-header .quotation-number { margin-top: 14px; font-size: 13px; letter-spacing: .5px; }
    .quotation-actions { display: flex; gap: 8px; flex-wrap: wrap; }
    .quotation-actions .btn { min-width: 82px; }
    .quotation-card-body { padding: 32px; }
    .quotation-meta { display: grid; grid-template-columns: repeat(5, 1fr); gap: 24px; margin-bottom: 28px; }
    .quotation-meta-item, .customer-panel, .products-panel, .totals-panel { background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; }
    .quotation-meta-item { padding: 16px 18px; }
    .quotation-meta-item .meta-label, .customer-item .meta-label { display: block; color: #6c757d; font-size: 12px; font-weight: 600; letter-spacing: .5px; text-transform: uppercase; }
    .quotation-meta-item .meta-value { display: block; margin-top: 6px; color: #1d2939; font-size: 17px; font-weight: 600; }
    .quotation-meta-item.total .meta-value { color: #16845b; }
    .customer-panel, .products-panel { padding: 20px; margin-bottom: 24px; }
    .section-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
    .section-heading h5 { margin: 0; color: #1E5AA8; font-size: 16px; font-weight: 700; }
    .section-heading span { color: #98a2b3; font-size: 12px; }
    .customer-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px 24px; }
    .customer-item.address { grid-column: span 2; }
    .customer-item p { margin: 5px 0 0; color: #344054; font-size: 14px; line-height: 1.5; word-break: break-word; }
    .quotation-table { margin: 0; min-width: 760px; }
    .quotation-table thead th { padding: 12px 14px; background: #ebf5fb; border-bottom: 1px solid #d6eaf5; color: #1a5276; font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; white-space: nowrap; }
    .quotation-table tbody td { padding: 14px; color: #344054; vertical-align: middle; }
    .quotation-table tbody tr:last-child td { border-bottom: 0; }
    .quotation-table .product-name { color: #1d2939; font-weight: 600; }
    .quotation-table .adjustment { color: #16704d; font-weight: 600; }
    .quotation-table .adjustment.negative { color: #c0392b; }
    .quotation-bottom { display: flex; justify-content: flex-end; }
    .totals-panel { width: min(100%, 390px); padding: 20px 22px; }
    .total-line { display: flex; justify-content: space-between; gap: 20px; padding: 10px 0; color: #667085; font-size: 14px; border-bottom: 1px solid #eef1f4; }
    .total-line strong { color: #344054; font-weight: 600; }
    .total-line.grand { margin-top: 6px; padding-top: 15px; border-bottom: 0; color: #1d2939; font-size: 16px; }
    .total-line.grand strong { color: #16845b; font-size: 19px; }
    @media (max-width: 767px) {
        .quotation-card-header { padding: 20px 24px; flex-direction: column; }
        .quotation-card-body { padding: 24px; }
        .quotation-meta, .customer-grid { grid-template-columns: 1fr 1fr; }
        .customer-item.address { grid-column: span 2; }
        .customer-panel, .products-panel { padding: 16px; }
    }
    @media (max-width: 480px) {
        .quotation-meta, .customer-grid { grid-template-columns: 1fr; }
        .customer-item.address { grid-column: auto; }
    }
</style>
<body>
<div id="global-loader">
<div class="whirly-loader"> </div>
</div>

<div class="main-wrapper">

<?php include __DIR__ . '/../partials/header.php';?>

<?php include __DIR__ . '/../partials/sidebar.php';?>
<div class="page-wrapper">

<div class="content">

<div class="quotation-card-container">
<div class="quotation-card">
<div class="quotation-card-header">
<div>
<h1>Quotation Details</h1>
<p>Customer quotation summary and product breakdown</p>
<p class="quotation-number"><?php echo htmlspecialchars(!empty($q['quotation_number']) ? $q['quotation_number'] : ('QTN-' . str_pad($quotation_id,4,'0',STR_PAD_LEFT))); ?></p>
</div>
<div class="quotation-actions">
<a href="quotation_edit.php?id=<?= $quotation_id ?>" class="btn btn-warning text-dark" style="font-weight: 700;"><i class="fas fa-edit me-1"></i> Edit</a>
<a href="quotation_print.php?id=<?php echo $quotation_id; ?>"
class="btn btn-light" target="_blank">
Print
</a>

<a href="quotation_list.php"
class="btn btn-outline-light">
Back
</a>
</div>
</div>

<div class="quotation-card-body">
<div class="quotation-meta">
<div class="quotation-meta-item"><span class="meta-label">Quotation No</span><span class="meta-value"><?php echo htmlspecialchars(!empty($q['quotation_number']) ? $q['quotation_number'] : ('QTN-' . str_pad($quotation_id,4,'0',STR_PAD_LEFT))); ?></span></div>
<div class="quotation-meta-item"><span class="meta-label">Date</span><span class="meta-value"><?php echo date('d-m-Y',strtotime($q['created_at'])); ?></span></div>
<div class="quotation-meta-item"><span class="meta-label">Status</span><span class="meta-value"><?php echo $q['status']==='final' ? '<span class="badge bg-success">Final</span>' : '<span class="badge bg-warning text-dark">Draft</span>'; ?></span></div>
<div class="quotation-meta-item total"><span class="meta-label">Grand Total</span><span class="meta-value">₹ <?php echo number_format($q['grand_total'],2); ?></span></div>
<div class="quotation-meta-item"><span class="meta-label">Created By</span><span class="meta-value"><?php echo htmlspecialchars($q['created_by_name'] ?? 'Unknown'); ?></span></div>
</div>

<div class="customer-panel">
<div class="section-heading"><h5>Customer Information</h5><span>Billing contact</span></div>
<div class="customer-grid">
<div class="customer-item"><span class="meta-label">Customer Name</span><p><?php echo htmlspecialchars($q['client_name'] ?? ''); ?></p></div>
<div class="customer-item"><span class="meta-label">Company</span><p><?php echo htmlspecialchars($q['client_company'] ?? ''); ?></p></div>
<div class="customer-item"><span class="meta-label">Contact Person</span><p><?php echo htmlspecialchars($q['contact_person'] ?? ''); ?></p></div>
<div class="customer-item"><span class="meta-label">Phone</span><p><?php echo htmlspecialchars($q['client_phone'] ?? ''); ?></p></div>
<div class="customer-item address"><span class="meta-label">Address</span><p><?php echo htmlspecialchars($q['client_address'] ?? ''); ?></p></div>
</div>
</div>

<div class="products-panel">
<div class="section-heading"><h5>Products & Pricing</h5><span><?php echo $item_sql ? $item_sql->num_rows : 0; ?> line items</span></div>
<div class="table-responsive">

<table class="table quotation-table">

<thead>

<tr>

<th>#</th>

<th>Product</th>

<th>Mode</th>

<th>Qty</th>

<th>Base Price</th>

<th>+/-</th>

<th>Final Price</th>

<th>Amount</th>

</tr>

</thead>

<tbody>

<?php

$i=1;

while($row = $item_sql ? $item_sql->fetch_assoc() : null)
{

echo "<tr>

<td>".$i++."</td>

<td class='product-name'>".htmlspecialchars($row['product_name'] ?? '').(!empty($row['length_label']) ? " <span class='badge bg-info text-dark' style='font-size:11px;'>".htmlspecialchars($row['length_label'])."</span>" : "").(!empty($row['item_description']) ? "<br><small class='text-muted fst-italic'>".htmlspecialchars($row['item_description'])."</small>" : "")."</td>

<td>".$row['mode']."</td>

<td>".$row['quantity']."</td>

<td>".number_format($row['base_price'] ?? $row['rate'] ?? 0,2)."</td>

<td class='adjustment ".(($row['adjustment'] ?? 0) < 0 ? 'negative' : '')."'>".(($row['adjustment'] ?? 0) > 0 ? '+' : '').number_format($row['adjustment'] ?? 0,2)."</td>

<td>".number_format($row['final_price'] ?? $row['rate'] ?? 0,2)."</td>

<td>".number_format($row['amount'],2)."</td>

</tr>";

}

?>

</tbody>

</table>

</div>
</div>

<div class="quotation-bottom">
<div class="totals-panel">
<?php
$sub = (float)($q['total_amount'] ?? 0);
$transport = (float)($q['transport_charges'] ?? 0);
$transportGst = round($transport * 0.18, 2);
$discountPct = (float)($q['discount_percent'] ?? 0);
$discountAmt = $sub * ($discountPct / 100);
$grand = (float)($q['grand_total'] ?? ($sub + $transport + $transportGst - $discountAmt));
$taxInclusive18 = $grand * 0.18;
?>
<div class="total-line"><span>Items Subtotal</span><strong>₹ <?php echo number_format($sub, 2); ?></strong></div>
<?php if ($transport > 0): ?>
<div class="total-line"><span>Transport / Logistics</span><strong>+ ₹ <?php echo number_format($transport, 2); ?></strong></div>
<div class="total-line"><span>Transport GST (18%)</span><strong>+ ₹ <?php echo number_format($transportGst, 2); ?></strong></div>
<?php endif; ?>
<?php if ($discountAmt > 0): ?>
<div class="total-line"><span>Discount (<?php echo number_format($discountPct, 1); ?>%)</span><strong>- ₹ <?php echo number_format($discountAmt, 2); ?></strong></div>
<?php endif; ?>
<div class="total-line" style="color: #64748b; font-size: 13px; border-top: 1px dashed #e2e8f0; padding-top: 6px;">
<span>18% Tax Inclusive</span>
<span></span>
</div>
<div class="total-line grand"><span>Grand Total</span><strong>₹ <?php echo number_format($grand, 2); ?></strong></div>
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
