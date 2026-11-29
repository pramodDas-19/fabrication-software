<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($invoice_id <= 0) {
    die("Invalid Invoice ID.");
}

// Handle payment & delivery status toggle
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['update_payment'])) {
    $newStatus = $conn->real_escape_string($_POST['payment_status'] ?? 'unpaid');
    $newMethod = $conn->real_escape_string($_POST['payment_method'] ?? 'cash');
    $newDelivery = $conn->real_escape_string($_POST['delivery_status'] ?? 'pending');
    if ($newDelivery === 'delivered_unpaid') {
        $newStatus = 'unpaid';
        $newDelivery = 'delivered';
    }
    $conn->query("UPDATE sales_invoices SET payment_status = '$newStatus', payment_method = '$newMethod', delivery_status = '$newDelivery' WHERE id = $invoice_id");
    header("Location: invoice_view.php?id=$invoice_id&updated=1");
    exit;
}

$sql = $conn->query("
    SELECT i.*, 
           c.name AS client_name, c.phone AS client_phone,
           c.company AS client_company, c.contact_person, c.address AS client_address,
           COALESCE(u.email, 'Admin') AS created_by_name
    FROM sales_invoices i
    LEFT JOIN customers c ON c.id = i.customer_id
    LEFT JOIN users u ON u.id = i.created_by
    WHERE i.id = $invoice_id
");

if (!$sql || $sql->num_rows == 0) {
    die("Invoice not found.");
}

$inv = $sql->fetch_assoc();

$items_res = $conn->query("
    SELECT sii.*, p.product_name, p.brand_name, COALESCE(p.standard_size, '') AS standard_size
    FROM sales_invoice_items sii
    LEFT JOIN products p ON sii.product_id = p.product_id
    WHERE sii.invoice_id = $invoice_id
");

$items = [];
if ($items_res) {
    while ($row = $items_res->fetch_assoc()) {
        $items[] = $row;
    }
}

$isConverted = !empty($inv['quotation_id']);
$isDeliveredUnpaid = strtolower($inv['payment_status'] ?? 'unpaid') === 'unpaid'
    && strtolower($inv['delivery_status'] ?? 'pending') === 'delivered';
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
  .inv-detail-card {
    background: #fff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.04);
    overflow: hidden;
    margin-bottom: 24px;
  }
  .inv-detail-header {
    background: linear-gradient(135deg, #0f766e 0%, #1E5AA8 100%);
    color: #fff;
    padding: 24px 30px;
  }
  .inv-meta-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: rgba(255,255,255,0.18);
    backdrop-filter: blur(4px);
    color: #fff;
    padding: 4px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
  }
  .inv-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    padding: 12px 16px;
    border-bottom: 2px solid #e2e8f0;
  }
  .inv-table td {
    padding: 14px 16px;
    vertical-align: middle;
    font-size: 13px;
    color: #1e293b;
    border-bottom: 1px solid #f1f5f9;
  }
  .inv-summary-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 20px;
    max-width: 400px;
    margin-left: auto;
  }
  .summary-row {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    font-size: 13px;
    color: #64748b;
  }
  .summary-row.total {
    border-top: 2px dashed #cbd5e1;
    margin-top: 12px;
    padding-top: 12px;
    font-size: 18px;
    font-weight: 800;
    color: #0f766e;
  }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
  <div class="content">

    <?php if (isset($_GET['converted']) && $_GET['converted'] == '1'): ?>
      <div class="alert alert-success alert-dismissible fade show mb-4" role="alert" style="border-radius: 10px; font-weight: 500;">
        <i class="fas fa-check-circle me-2"></i> <strong>Success!</strong> Quotation was successfully converted to this official invoice. Inventory has been updated.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <?php if (isset($_GET['updated']) && $_GET['updated'] == '1'): ?>
      <div class="alert alert-info alert-dismissible fade show mb-4" role="alert" style="border-radius: 10px; font-weight: 500;">
        <i class="fas fa-info-circle me-2"></i> Payment status updated successfully.
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
      </div>
    <?php endif; ?>

    <!-- Header Actions -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
      <div>
        <a href="invoice_list.php" class="btn btn-outline-secondary btn-sm mb-2" style="border-radius: 6px;">
          <i class="fas fa-arrow-left me-1"></i> Back to Invoices
        </a>
        <h4 style="font-weight: 800; color: #1e293b; margin: 0;">
          Invoice: <?= htmlspecialchars($inv['invoice_number']) ?>
        </h4>
      </div>
      <div class="d-flex gap-2">
        <a href="invoice_edit.php?id=<?= $invoice_id ?>" class="btn btn-warning text-dark" style="border-radius: 8px; font-weight: 700;">
          <i class="fas fa-edit me-1"></i> Edit Invoice
        </a>
        <a href="invoice_print.php?id=<?= $invoice_id ?>" target="_blank" class="btn btn-primary" style="border-radius: 8px; font-weight: 600; background: #0f766e; border: none;">
          <i class="fas fa-print me-1"></i> Print / Download Tax Invoice
        </a>
      </div>
    </div>

    <!-- Main Detail Card -->
    <div class="inv-detail-card">
      <div class="inv-detail-header">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
          <div>
            <div style="font-size: 12px; text-transform: uppercase; letter-spacing: 1px; opacity: 0.85;">Official Sales Invoice</div>
            <h3 style="margin: 4px 0 0; color: #fff; font-weight: 800;"><?= htmlspecialchars($inv['invoice_number']) ?></h3>
            <div class="mt-2 d-flex flex-wrap gap-2">
              <span class="inv-meta-chip"><i class="far fa-calendar-alt"></i> Date: <?= date('d M Y', strtotime($inv['invoice_date'] ?? $inv['created_at'])) ?></span>
              <?php if (!empty($inv['due_date'])): ?>
                <span class="inv-meta-chip"><i class="far fa-clock"></i> Due: <?= date('d M Y', strtotime($inv['due_date'])) ?></span>
              <?php endif; ?>
              <?php if ($isConverted): ?>
                <span class="inv-meta-chip" style="background: rgba(255, 255, 255, 0.3);"><i class="fas fa-link"></i> Linked to QTN-<?= str_pad($inv['quotation_id'], 4, '0', STR_PAD_LEFT) ?></span>
              <?php endif; ?>
            </div>
          </div>
          <div class="text-end d-flex flex-wrap gap-2 justify-content-end">
            <span class="badge" style="font-size: 14px; padding: 8px 16px; border-radius: 20px; background: <?= $inv['payment_status'] === 'paid' ? '#10b981' : ($inv['payment_status'] === 'partial' ? '#6366f1' : '#f59e0b') ?>; color:#fff;">
              <i class="fas <?= $inv['payment_status'] === 'paid' ? 'fa-check-circle' : ($inv['payment_status'] === 'partial' ? 'fa-adjust' : 'fa-hourglass-half') ?> me-1"></i>
              Payment: <?= strtoupper(htmlspecialchars($inv['payment_status'])) ?>
            </span>
            <span class="badge" style="font-size: 14px; padding: 8px 16px; border-radius: 20px; background: <?= ($inv['delivery_status'] ?? 'pending') === 'delivered' ? '#0f766e' : (($inv['delivery_status'] ?? '') === 'dispatched' ? '#0284c7' : '#64748b') ?>; color:#fff;">
              <i class="fas <?= ($inv['delivery_status'] ?? 'pending') === 'delivered' ? 'fa-truck-check' : (($inv['delivery_status'] ?? '') === 'dispatched' ? 'fa-truck' : 'fa-box') ?> me-1"></i>
              Delivery: <?= $isDeliveredUnpaid ? 'DELIVERED BUT UNPAID' : strtoupper(htmlspecialchars($inv['delivery_status'] ?? 'pending')) ?>
            </span>
          </div>
        </div>
      </div>

      <div class="p-4">
        <!-- Client & Payment Meta Row -->
        <div class="row g-4 mb-4">
          <div class="col-md-6 col-12">
            <div class="p-3" style="background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; height: 100%;">
              <h6 style="color: #0f766e; font-weight: 700; margin-bottom: 12px;">
                <i class="fas fa-user-circle me-1"></i> Billed To:
              </h6>
              <div style="font-size: 16px; font-weight: 700; color: #1e293b;"><?= htmlspecialchars($inv['client_name'] ?? 'Walk-in Customer') ?></div>
              <?php if (!empty($inv['client_company'])): ?>
                <div style="color: #475569; font-size: 13px; font-weight: 600;"><?= htmlspecialchars($inv['client_company']) ?></div>
              <?php endif; ?>
              <?php if (!empty($inv['client_phone'])): ?>
                <div style="color: #64748b; font-size: 13px; margin-top: 4px;"><i class="fas fa-phone me-1"></i> <?= htmlspecialchars($inv['client_phone']) ?></div>
              <?php endif; ?>
              <?php if (!empty($inv['client_address'])): ?>
                <div style="color: #64748b; font-size: 13px; margin-top: 4px;"><i class="fas fa-map-marker-alt me-1"></i> <?= nl2br(htmlspecialchars($inv['client_address'])) ?></div>
              <?php endif; ?>
            </div>
          </div>

          <div class="col-md-6 col-12">
            <div class="p-3" style="background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; height: 100%;">
              <h6 style="color: #1e5aa8; font-weight: 700; margin-bottom: 12px;">
                <i class="fas fa-credit-card me-1"></i> Payment & Delivery Status
              </h6>
              <form method="post" class="row g-2 align-items-center">
                <input type="hidden" name="update_payment" value="1">
                <div class="col-sm-4 col-12">
                  <label class="form-label" style="font-size: 11px; text-transform: uppercase; font-weight: 600; color: #64748b;">Payment</label>
                  <select name="payment_status" class="form-select form-select-sm" style="font-weight: 600;">
                    <option value="unpaid" <?= $inv['payment_status'] === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
                    <option value="paid" <?= $inv['payment_status'] === 'paid' ? 'selected' : '' ?>>Paid</option>
                    <option value="partial" <?= $inv['payment_status'] === 'partial' ? 'selected' : '' ?>>Partially Paid</option>
                  </select>
                </div>
                <div class="col-sm-4 col-12">
                  <label class="form-label" style="font-size: 11px; text-transform: uppercase; font-weight: 600; color: #64748b;">Delivery</label>
                  <select name="delivery_status" class="form-select form-select-sm" style="font-weight: 600;">
                    <option value="pending" <?= ($inv['delivery_status'] ?? 'pending') === 'pending' ? 'selected' : '' ?>>Pending</option>
                    <option value="dispatched" <?= ($inv['delivery_status'] ?? '') === 'dispatched' ? 'selected' : '' ?>>Dispatched</option>
                    <option value="delivered" <?= ($inv['delivery_status'] ?? '') === 'delivered' && !$isDeliveredUnpaid ? 'selected' : '' ?>>Delivered</option>
                    <option value="delivered_unpaid" <?= $isDeliveredUnpaid ? 'selected' : '' ?>>Delivered but unpaid</option>
                  </select>
                </div>
                <div class="col-sm-4 col-12">
                  <label class="form-label" style="font-size: 11px; text-transform: uppercase; font-weight: 600; color: #64748b;">Method</label>
                  <select name="payment_method" class="form-select form-select-sm">
                    <option value="cash" <?= $inv['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                    <option value="upi" <?= $inv['payment_method'] === 'upi' ? 'selected' : '' ?>>UPI / QR</option>
                    <option value="bank_transfer" <?= $inv['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>>Bank Transfer</option>
                    <option value="cheque" <?= $inv['payment_method'] === 'cheque' ? 'selected' : '' ?>>Cheque</option>
                    <option value="credit" <?= $inv['payment_method'] === 'credit' ? 'selected' : '' ?>>Credit</option>
                  </select>
                </div>
                <div class="col-12 mt-2 text-end">
                  <button type="submit" class="btn btn-sm btn-outline-primary" style="font-weight: 600; padding: 5px 16px;">
                    Update Status
                  </button>
                </div>
              </form>
              <div class="mt-3 pt-2 border-top" style="font-size: 12px; color: #64748b;">
                <span><strong>Billed By:</strong> <?= htmlspecialchars($inv['created_by_name']) ?></span>
                <?php if (!empty($inv['notes'])): ?>
                  <div class="mt-1"><strong>Notes:</strong> <?= htmlspecialchars($inv['notes']) ?></div>
                <?php endif; ?>
              </div>
            </div>
          </div>
        </div>

        <!-- Line Items Table -->
        <h6 style="color: #1e293b; font-weight: 700; margin-bottom: 12px;">Line Items & Materials</h6>
        <div class="table-responsive mb-4" style="border: 1px solid #e2e8f0; border-radius: 8px;">
          <table class="table inv-table mb-0">
            <thead>
              <tr>
                <th>#</th>
                <th>Material / Product</th>
                <th>Pricing Mode</th>
                <th class="text-center">Quantity</th>
                <th class="text-end">Base Price</th>
                <th class="text-end">Markup / Adj</th>
                <th class="text-end">Final Rate</th>
                <th class="text-end">Amount</th>
              </tr>
            </thead>
            <tbody>
              <?php $i = 1; foreach ($items as $item): ?>
                <tr>
                  <td><?= $i++ ?></td>
                  <td>
                    <strong style="color: #0f172a;"><?= htmlspecialchars($item['product_name']) ?></strong>
                    <?php if (!empty($item['length_label'])): ?>
                      <span class="badge bg-info text-dark" style="font-size: 10.5px;"><?= htmlspecialchars($item['length_label']) ?></span>
                    <?php endif; ?>
                    <?php if (!empty($item['brand_name'])): ?>
                      <div class="text-muted" style="font-size: 11px;">Brand: <?= htmlspecialchars($item['brand_name']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($item['item_description'])): ?>
                      <div class="text-muted fst-italic" style="font-size: 11px;"><?= htmlspecialchars($item['item_description']) ?></div>
                    <?php endif; ?>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= htmlspecialchars($item['mode'] ?? 'Standard') ?></span></td>
                  <td class="text-center"><strong><?= (float)$item['quantity'] ?></strong></td>
                  <td class="text-end">₹ <?= number_format((float)$item['base_price'], 2) ?></td>
                  <td class="text-end" style="color: <?= (float)$item['adjustment'] >= 0 ? '#16845b' : '#dc2626' ?>;">
                    <?= ((float)$item['adjustment'] > 0 ? '+' : '') . number_format((float)$item['adjustment'], 2) ?>
                  </td>
                  <td class="text-end">₹ <?= number_format((float)$item['final_price'], 2) ?></td>
                  <td class="text-end"><strong style="color: #0f766e;">₹ <?= number_format((float)$item['amount'], 2) ?></strong></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <!-- Summary Calculation Box -->
        <div class="inv-summary-box">
          <?php
            $transportGst18 = round((float)$inv['transport_charges'] * 0.18, 2);
            $taxInclusive18 = (float)$inv['grand_total'] * 0.18;
          ?>
          <div class="summary-row">
            <span>Materials Subtotal:</span>
            <strong>₹ <?= number_format((float)$inv['total_amount'], 2) ?></strong>
          </div>
          <div class="summary-row" style="color: #16845b;">
            <span>Transport / Logistics:</span>
            <strong>+ ₹ <?= number_format((float)$inv['transport_charges'], 2) ?></strong>
          </div>
          <?php if ((float)$inv['transport_charges'] > 0): ?>
          <div class="summary-row" style="color: #16845b;">
            <span>Transport GST (18%):</span>
            <strong>+ ₹ <?= number_format($transportGst18, 2) ?></strong>
          </div>
          <?php endif; ?>
          <?php if ((float)$inv['margin_percent'] > 0): ?>
          <div class="summary-row" style="color: #16845b;">
            <span>Margin (+<?= (float)$inv['margin_percent'] ?>%):</span>
            <strong>+ ₹ <?= number_format((float)$inv['total_amount'] * ((float)$inv['margin_percent'] / 100), 2) ?></strong>
          </div>
          <?php endif; ?>
          <?php if ((float)$inv['discount_percent'] > 0): ?>
          <div class="summary-row" style="color: #dc2626;">
            <span>Discount (-<?= (float)$inv['discount_percent'] ?>%):</span>
            <strong>- ₹ <?= number_format((float)$inv['total_amount'] * ((float)$inv['discount_percent'] / 100), 2) ?></strong>
          </div>
          <?php endif; ?>
          <div class="summary-row" style="color: #64748b; font-style: italic; border-top: 1px dashed #cbd5e1; padding-top: 8px; margin-top: 6px;">
            <span>18% Tax Inclusive</span>
            <span></span>
          </div>
          <div class="summary-row total">
            <span>Grand Total:</span>
            <span>₹ <?= number_format((float)$inv['grand_total'], 2) ?></span>
          </div>
        </div>

      </div>
    </div>

  </div>
</div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const paymentStatus = document.querySelector('[name="payment_status"]');
    const deliveryStatus = document.querySelector('[name="delivery_status"]');
    if (!paymentStatus || !deliveryStatus) return;

    deliveryStatus.addEventListener('change', function () {
        if (deliveryStatus.value === 'delivered_unpaid') paymentStatus.value = 'unpaid';
    });
    paymentStatus.addEventListener('change', function () {
        if (paymentStatus.value !== 'unpaid' && deliveryStatus.value === 'delivered_unpaid') {
            deliveryStatus.value = 'delivered';
        }
    });
});
</script>
</body>
</html>
