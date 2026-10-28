<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    echo 'Unauthorized access.';
    exit;
}

$quotationId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($quotationId <= 0) {
    die('Quotation not found.');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $customerId = (int)($_POST['customer_id'] ?? 0);
    $transport = (float)($_POST['transport_charges'] ?? 0);
    $discount = (float)($_POST['discount_percent'] ?? 0);
    if ($customerId <= 0 || $transport < 0 || $discount < 0) {
        $error = 'Please provide valid customer, transport charges, and discount values.';
    } else {
        $updated = $conn->query("UPDATE quotations SET customer_id = $customerId, transport_charges = $transport, discount_percent = $discount WHERE id = $quotationId AND status != 'final'");
        if ($updated) {
            $quotation = $conn->query("SELECT total_amount FROM quotations WHERE id = $quotationId")->fetch_assoc();
            $sub = (float)$quotation['total_amount'];
            $grandTotal = $sub + $transport - ($sub * $discount / 100);
            $conn->query("UPDATE quotations SET grand_total = $grandTotal WHERE id = $quotationId");
            header('Location: quotation_list.php');
            exit;
        }
        $error = 'Only draft quotations can be edited.';
    }
}

$quotationResult = $conn->query("SELECT * FROM quotations WHERE id = $quotationId");
$quotation = $quotationResult ? $quotationResult->fetch_assoc() : null;
if (!$quotation) {
    die('Quotation not found.');
}
$customerResult = $conn->query("SELECT name, phone, company, contact_person, address, additional_info FROM customers WHERE id = " . (int)$quotation['customer_id']);
$selectedCustomer = $customerResult ? $customerResult->fetch_assoc() : [];
$items = $conn->query("SELECT qi.*, p.product_name FROM quotation_items qi LEFT JOIN products p ON p.product_id = qi.product_id WHERE qi.quotation_id = $quotationId");
$customers = $conn->query("SELECT id, name, company FROM customers ORDER BY name ASC");
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .quotation-edit-card { max-width: 1100px; margin: 0 auto; border: 1px solid #e9ecef; border-radius: 14px; box-shadow: 0 4px 20px rgba(16,24,40,.08); overflow: hidden; }
  .quotation-edit-header { padding: 24px 30px; background: linear-gradient(135deg,#1E5AA8 0%,#F08A2E 100%); color: #fff; }
  .quotation-edit-header h5 { margin: 0 0 5px; color: #fff; font-size: 22px; }
  .quotation-edit-header p { margin: 0; color: rgba(255,255,255,.85); }
  .quotation-edit-body { padding: 30px; }
  .quotation-edit-body label { display:block; margin-bottom:7px; color:#344054; font-size:12px; font-weight:600; text-transform:uppercase; }
  .quotation-edit-body .form-control { min-height:42px; border-radius:6px; }
  .quotation-edit-actions { text-align:right; margin-top:24px; }
  .quotation-edit-actions .btn { min-width:125px; margin-left:8px; }
    .quotation-edit-section { margin-bottom: 20px; padding: 20px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; }
    .quotation-edit-section h6 { margin: 0 0 16px; padding-bottom: 8px; border-bottom: 2px solid #5dade2; color: #1a5276; font-size: 16px; font-weight: 700; }
    .quotation-edit-section label { margin-top: 4px; }
    .quotation-edit-section .form-control[readonly] { background: #fff; color: #475467; }
    .quotation-edit-table { margin: 0; min-width: 760px; }
    .quotation-edit-table th { background: #ebf5fb; color: #1a5276; font-size: 11px; text-transform: uppercase; white-space: nowrap; }
    .quotation-edit-table td, .quotation-edit-table th { padding: 12px; vertical-align: middle; }
    .quotation-edit-total { max-width: 470px; margin: 0 0 24px auto; padding: 20px 24px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; }
    .quotation-edit-total ul { padding: 0; margin: 0; list-style: none; }
    .quotation-edit-total li { display: flex; justify-content: space-between; gap: 20px; padding: 8px 0; }
    .quotation-edit-total h4, .quotation-edit-total h5 { margin: 0; font-size: 14px; font-weight: 600; }
    .quotation-edit-total h4 { color: #666; }
    .quotation-edit-total h5 { color: #2c3e50; }
    .quotation-edit-total li.total { margin-top: 8px; padding-top: 14px; border-top: 2px solid #5dade2; }
    .quotation-edit-total li.total h4, .quotation-edit-total li.total h5 { color: #1a5276; font-size: 18px; font-weight: 700; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<div class="page-wrapper"><div class="content">
<div class="page-header"><div class="page-title"><h4>Edit Quotation</h4><h6>Update quotation details</h6></div></div>
<div class="quotation-edit-card"><div class="quotation-edit-header"><h5>Quotation QTN-<?= str_pad($quotationId, 4, '0', STR_PAD_LEFT) ?></h5><p>Update customer and pricing adjustments</p></div><div class="quotation-edit-body">
<?php if (!empty($error)): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>
<?php if (($quotation['status'] ?? '') === 'final'): ?><div class="alert alert-warning">Finalized quotations cannot be edited because they have affected stock.</div><a href="quotation_list.php" class="btn btn-cancel">Back to List</a><?php else: ?>
<form method="post"><input type="hidden" name="id" value="<?= $quotationId ?>">
<div class="quotation-edit-section"><h6>Customer Information</h6><div class="row">
<div class="col-lg-6 col-md-6 col-12"><div class="form-group"><label>Customer</label><select name="customer_id" class="form-control" required><?php while ($customer = $customers->fetch_assoc()): ?><option value="<?= (int)$customer['id'] ?>" <?= (int)$customer['id'] === (int)$quotation['customer_id'] ? 'selected' : '' ?>><?= htmlspecialchars($customer['name'] . (!empty($customer['company']) ? ' - ' . $customer['company'] : '')) ?></option><?php endwhile; ?></select></div></div>
<div class="col-lg-6 col-md-6 col-12"><div class="form-group"><label>Phone</label><input class="form-control" value="<?= htmlspecialchars($selectedCustomer['phone'] ?? '') ?>" readonly></div></div>
<div class="col-lg-6 col-md-6 col-12"><div class="form-group"><label>Company</label><input class="form-control" value="<?= htmlspecialchars($selectedCustomer['company'] ?? '') ?>" readonly></div></div>
<div class="col-lg-6 col-md-6 col-12"><div class="form-group"><label>Contact Person</label><input class="form-control" value="<?= htmlspecialchars($selectedCustomer['contact_person'] ?? '') ?>" readonly></div></div>
<div class="col-lg-12 col-12"><div class="form-group"><label>Address</label><textarea class="form-control" rows="2" readonly><?= htmlspecialchars($selectedCustomer['address'] ?? '') ?></textarea></div></div>
<div class="col-lg-12 col-12"><div class="form-group"><label>Additional Info</label><textarea class="form-control" rows="2" readonly><?= htmlspecialchars($selectedCustomer['additional_info'] ?? '') ?></textarea></div></div>
</div></div>
<div class="quotation-edit-section"><h6>Products & Pricing</h6><div class="table-responsive"><table class="table quotation-edit-table"><thead><tr><th>Product</th><th>Mode</th><th>Qty</th><th>Base Price</th><th>+/-</th><th>Final Price</th><th>Amount</th></tr></thead><tbody>
<?php if (!$items || $items->num_rows === 0): ?><tr><td colspan="7">No products found.</td></tr><?php else: while ($item = $items->fetch_assoc()): ?><tr><td><?= htmlspecialchars($item['product_name'] ?? '') ?></td><td><?= htmlspecialchars($item['mode'] ?? '') ?></td><td><?= htmlspecialchars($item['quantity'] ?? '') ?></td><td><?= number_format((float)($item['base_price'] ?? $item['rate'] ?? 0), 2) ?></td><td><?= (($item['adjustment'] ?? 0) > 0 ? '+' : '') . number_format((float)($item['adjustment'] ?? 0), 2) ?></td><td><?= number_format((float)($item['final_price'] ?? $item['rate'] ?? 0), 2) ?></td><td><?= number_format((float)($item['amount'] ?? $item['total'] ?? 0), 2) ?></td></tr><?php endwhile; endif; ?>
</tbody></table></div></div>
<div class="quotation-edit-section"><h6>Pricing Adjustments</h6><div class="row">
<div class="col-md-6"><div class="form-group"><label>Transport / Logistics (₹)</label><input type="number" step="0.01" min="0" name="transport_charges" class="form-control" value="<?= htmlspecialchars($quotation['transport_charges'] ?? 0) ?>"></div></div>
<div class="col-md-6"><div class="form-group"><label>Discount %</label><input type="number" step="0.01" min="0" name="discount_percent" class="form-control" value="<?= htmlspecialchars($quotation['discount_percent'] ?? 0) ?>"></div></div>
</div></div>
<div class="quotation-edit-total"><ul>
<li><h4>Items Subtotal</h4><h5>₹ <?= number_format((float)($quotation['total_amount'] ?? 0), 2) ?></h5></li>
<li><h4>Transport / Logistics</h4><h5>+ ₹ <?= number_format((float)($quotation['transport_charges'] ?? 0), 2) ?></h5></li>
<li><h4>Discount (<?= number_format((float)($quotation['discount_percent'] ?? 0), 1) ?>%)</h4><h5>- ₹ <?= number_format((float)($quotation['total_amount'] ?? 0) * ((float)($quotation['discount_percent'] ?? 0) / 100), 2) ?></h5></li>
<li class="total"><h4>Grand Total</h4><h5>₹ <?= number_format((float)($quotation['grand_total'] ?? 0), 2) ?></h5></li>
</ul></div>
<div class="quotation-edit-actions"><button type="submit" class="btn btn-submit">Update Quotation</button><a href="quotation_list.php" class="btn btn-cancel">Cancel</a></div></form>
<?php endif; ?></div></div>
</div></div></div>
<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script><script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script><script src="<?= $assets_path ?>js/feather.min.js"></script><script src="<?= $assets_path ?>js/script.js"></script>
</body></html>
