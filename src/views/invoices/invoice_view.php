<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/length_stock_helper.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/approval_challan_helper.php';

requireRoles(['admin', 'manager', 'sales', 'inventory']);
ensureApprovalAndChallanSchema($conn);

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($invoice_id <= 0) {
    die("Invalid Invoice ID.");
}

// Handle payment & delivery status toggle (Non-Admin payment changes go to Admin Approval)
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['update_payment'])) {
    $newStatus = $conn->real_escape_string($_POST['payment_status'] ?? 'unpaid');
    $newMethod = $conn->real_escape_string($_POST['payment_method'] ?? 'cash');
    $newDelivery = $conn->real_escape_string($_POST['delivery_status'] ?? 'pending');
    if ($newDelivery === 'delivered_unpaid') {
        $newStatus = 'unpaid';
        $newDelivery = 'delivered';
    }

    $curRes = $conn->query("SELECT invoice_number, payment_status, payment_method, delivery_status, grand_total FROM sales_invoices WHERE id = $invoice_id LIMIT 1");
    $curInv = $curRes ? $curRes->fetch_assoc() : [];
    $paymentChanged = strtolower((string)($curInv['payment_status'] ?? '')) !== strtolower($newStatus)
        || strtolower((string)($curInv['payment_method'] ?? '')) !== strtolower($newMethod);

    if (!isAdminRole() && $paymentChanged) {
        createApprovalRequest(
            $conn,
            'Payment Status Update',
            'payments',
            $invoice_id,
            [
                'invoice_number' => $curInv['invoice_number'] ?? '',
                'payment_status' => $curInv['payment_status'] ?? 'unpaid',
                'payment_method' => $curInv['payment_method'] ?? '',
                'grand_total' => $curInv['grand_total'] ?? 0,
            ],
            [
                'invoice_number' => $curInv['invoice_number'] ?? '',
                'payment_status' => $newStatus,
                'payment_method' => $newMethod,
                'delivery_status' => $newDelivery,
            ],
            "Payment update requested for Invoice " . ($curInv['invoice_number'] ?? "#$invoice_id")
        );
        header("Location: invoice_view.php?id=$invoice_id&approval_pending=1");
        exit;
    }

    $conn->query("UPDATE sales_invoices SET payment_status = '$newStatus', payment_method = '$newMethod', delivery_status = '$newDelivery' WHERE id = $invoice_id");
    logActivity($conn, 'Invoices', "Updated status for Invoice " . ($curInv['invoice_number'] ?? "#$invoice_id"), "Payment: " . ($curInv['payment_status'] ?? '') . " / Delivery: " . ($curInv['delivery_status'] ?? ''), "Payment: $newStatus / Delivery: $newDelivery");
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
$challanSummary = getInvoiceChallanSummary($conn, $invoice_id);
if ($challanSummary['challan_count'] > 0 && $challanSummary['total_remaining_qty'] > 0.0001) {
    syncPendingRemainingChallan($conn, $invoice_id);
    $challanSummary = getInvoiceChallanSummary($conn, $invoice_id);
}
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
      <div class="d-flex flex-wrap gap-2">
        <?php $waUrl = buildWhatsAppUrl($inv['client_phone'] ?? ''); ?>
        <?php if ($waUrl !== ''): ?>
          <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank" class="btn btn-success" style="border-radius: 8px; font-weight: 700; background: #25D366; border: none;">
            <i class="fab fa-whatsapp me-1"></i> WhatsApp
          </a>
        <?php else: ?>
          <button type="button" onclick="alert('Customer phone number is missing!');" class="btn btn-success" style="border-radius: 8px; font-weight: 700; background: #25D366; border: none; opacity: 0.7;">
            <i class="fab fa-whatsapp me-1"></i> WhatsApp
          </button>
        <?php endif; ?>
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
            <span>Discount:</span>
            <strong>- ₹ <?= number_format((float)$inv['discount_percent'], 2) ?></strong>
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

        <!-- Delivery Challans Section -->
        <?php if (isset($_GET['approval_pending'])): ?>
        <div class="alert alert-info mt-3 mb-0">
          <i class="fas fa-clock me-1"></i> Your payment update request has been submitted to the <strong>Admin Approval Center</strong>.
        </div>
        <?php endif; ?>

        <div class="mt-4 pt-4 border-top" id="deliveryChallansSection">
          <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
            <div>
              <h5 class="fw-bold mb-1" style="color:#1e293b;">&#128666; Delivery Challans (Partial Dispatches)</h5>
              <div class="small text-muted">
                <strong><?= rtrim(rtrim(number_format($challanSummary['total_delivered_qty'], 2), '0'), '.') ?></strong> of
                <strong><?= rtrim(rtrim(number_format($challanSummary['total_invoice_qty'], 2), '0'), '.') ?></strong> items delivered
                &bull; Remaining: <strong><?= rtrim(rtrim(number_format($challanSummary['total_remaining_qty'], 2), '0'), '.') ?></strong>
                &bull; Challans Generated: <strong><?= (int)$challanSummary['challan_count'] ?></strong>
                <?php if ($challanSummary['is_fully_delivered']): ?>
                  <span class="badge bg-success ms-1">Fully Delivered</span>
                <?php elseif ($challanSummary['total_delivered_qty'] > 0): ?>
                  <span class="badge bg-warning text-dark ms-1">Partially Delivered</span>
                <?php else: ?>
                  <span class="badge bg-secondary ms-1">Pending Dispatch</span>
                <?php endif; ?>
              </div>
            </div>
            <div>
              <button type="button" class="btn btn-primary btn-sm fw-semibold" id="btnOpenCreateChallanModal"
                      <?= $challanSummary['total_remaining_qty'] <= 0 ? 'disabled' : '' ?>
                      style="background: linear-gradient(135deg, #1E5AA8, #0f766e); border:none;">
                <i class="fas fa-plus me-1"></i> Create Challan
              </button>
            </div>
          </div>

          <?php if (!empty($challanSummary['challans'])): ?>
          <div class="table-responsive" style="border:1px solid #e2e8f0; border-radius:8px;">
            <table class="table table-sm table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Challan #</th>
                  <th>Date</th>
                  <th>Products Dispatched</th>
                  <th>Total Qty</th>
                  <th>Status</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($challanSummary['challans'] as $ch): ?>
                <tr>
                  <td><strong><?= htmlspecialchars($ch['challan_number']) ?></strong></td>
                  <td><?= date('d-m-Y', strtotime($ch['challan_date'])) ?></td>
                  <td class="small">
                    <?php foreach ($ch['items'] as $ci): ?>
                      <div>&bull; <?= htmlspecialchars($ci['product_name']) ?>: <strong><?= rtrim(rtrim(number_format((float)$ci['quantity'], 2), '0'), '.') ?></strong> <?= htmlspecialchars($ci['unit_label']) ?></div>
                    <?php endforeach; ?>
                  </td>
                  <td><strong><?= rtrim(rtrim(number_format((float)$ch['total_qty'], 2), '0'), '.') ?></strong></td>
                  <td>
                    <?php $cSt = strtolower($ch['delivery_status']); ?>
                    <span class="badge <?= $cSt === 'delivered' ? 'bg-success' : ($cSt === 'pending' ? 'bg-warning text-dark' : 'bg-info text-dark') ?>">
                      <?= $cSt === 'pending' ? 'Pending (Remaining)' : htmlspecialchars($ch['delivery_status']) ?>
                    </span>
                  </td>
                  <td class="text-end text-nowrap">
                    <?php if ($cSt === 'pending'): ?>
                    <button type="button" class="btn btn-primary btn-sm me-1 btn-edit-pending-challan"
                            data-challan-id="<?= (int)$ch['id'] ?>"
                            data-challan-num="<?= htmlspecialchars($ch['challan_number']) ?>"
                            data-items='<?= htmlspecialchars(json_encode($ch['items']), ENT_QUOTES) ?>'>
                      <i class="fas fa-edit"></i> Dispatch / Edit
                    </button>
                    <?php elseif ($cSt !== 'delivered'): ?>
                    <button type="button" class="btn btn-outline-success btn-sm me-1 btn-mark-challan-delivered" data-challan-id="<?= (int)$ch['id'] ?>">
                      <i class="fas fa-check"></i> Mark Delivered
                    </button>
                    <?php endif; ?>
                    <a href="challan_print.php?id=<?= (int)$ch['id'] ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                      <i class="fas fa-print"></i> Print
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
          <?php else: ?>
          <div class="alert alert-light border text-muted small mb-0">
            No delivery challans generated yet. Click <strong>+ Create Challan</strong> to dispatch full or partial quantities.
          </div>
          <?php endif; ?>
        </div>

      </div>
    </div>

  </div>
</div>
</div>

<!-- Create Delivery Challan Modal -->
<div class="modal fade" id="createChallanModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header" style="background:linear-gradient(135deg,#1E5AA8,#0f766e);color:#fff;">
        <h5 class="modal-title text-white" id="createChallanModalTitle"><i class="fas fa-truck me-2"></i>Create Delivery Challan &mdash; <?= htmlspecialchars($inv['invoice_number']) ?></h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="challanModalMode" value="create">
        <input type="hidden" id="pendingChallanIdInput" value="0">
        <div class="row g-2 mb-3 p-2 bg-light rounded border small">
          <div class="col-md-4"><strong>Customer:</strong> <?= htmlspecialchars($inv['client_name'] ?: 'Walk-in') ?></div>
          <div class="col-md-4"><strong>Phone:</strong> <?= htmlspecialchars($inv['client_phone'] ?: '-') ?></div>
          <div class="col-md-4"><strong>Invoice Date:</strong> <?= !empty($inv['invoice_date']) ? date('d-m-Y', strtotime($inv['invoice_date'])) : '-' ?></div>
        </div>
        <div class="row g-2 mb-3">
          <div class="col-md-4">
            <label class="form-label fw-bold small">Challan Date</label>
            <input type="date" id="challanDateInput" class="form-control form-control-sm" value="<?= date('Y-m-d') ?>">
          </div>
          <div class="col-md-8">
            <label class="form-label fw-bold small">Delivery Remarks (Vehicle / Driver / Notes)</label>
            <input type="text" id="challanRemarksInput" class="form-control form-control-sm" placeholder="Optional dispatch remarks">
          </div>
        </div>
        <div class="table-responsive border rounded">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Product</th>
                <th class="text-center">Invoice Qty</th>
                <th class="text-center">Delivered</th>
                <th class="text-center">Remaining</th>
                <th style="width:140px;">Deliver Now</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($challanSummary['items'] as $cItem): ?>
              <tr>
                <td>
                  <div class="fw-semibold small"><?= htmlspecialchars($cItem['product_name']) ?></div>
                  <?php if (!empty($cItem['length_label'])): ?>
                    <span class="badge bg-info text-dark" style="font-size:10px;"><?= htmlspecialchars($cItem['length_label']) ?></span>
                  <?php endif; ?>
                </td>
                <td class="text-center"><?= rtrim(rtrim(number_format((float)$cItem['invoice_qty'], 2), '0'), '.') ?></td>
                <td class="text-center text-muted"><?= rtrim(rtrim(number_format((float)$cItem['delivered_qty'], 2), '0'), '.') ?></td>
                <td class="text-center fw-bold text-primary"><?= rtrim(rtrim(number_format((float)$cItem['remaining_qty'], 2), '0'), '.') ?></td>
                <td>
                  <input type="number" step="0.01" min="0" max="<?= (float)$cItem['remaining_qty'] ?>"
                         class="form-control form-control-sm challan-qty-input"
                         data-item-id="<?= (int)$cItem['invoice_item_id'] ?>"
                         data-max="<?= (float)$cItem['remaining_qty'] ?>"
                         placeholder="0"
                         <?= $cItem['remaining_qty'] <= 0 ? 'disabled' : '' ?>>
                </td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="submitCreateChallanBtn">
          <i class="fas fa-check me-1"></i> Generate Challan
        </button>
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

$(document).ready(function() {
    $('#btnOpenCreateChallanModal').on('click', function() {
        $('#challanModalMode').val('create');
        $('#pendingChallanIdInput').val('0');
        $('#createChallanModalTitle').html('<i class="fas fa-truck me-2"></i>Create Delivery Challan &mdash; <?= htmlspecialchars($inv['invoice_number']) ?>');
        $('#challanRemarksInput').val('');
        $('.challan-qty-input').each(function() { $(this).val(''); });
        new bootstrap.Modal(document.getElementById('createChallanModal')).show();
    });

    $(document).on('click', '.btn-edit-pending-challan', function() {
        const cid = $(this).data('challan-id');
        const cnum = $(this).data('challan-num');
        const items = $(this).data('items') || [];
        const qtyMap = {};
        items.forEach(it => { qtyMap[String(it.invoice_item_id)] = it.quantity; });

        $('#challanModalMode').val('dispatch_pending');
        $('#pendingChallanIdInput').val(cid);
        $('#createChallanModalTitle').html(`<i class="fas fa-edit me-2"></i>Edit &amp; Dispatch ${cnum} (Remaining Material)`);
        $('#challanRemarksInput').val('');
        $('.challan-qty-input').each(function() {
            const iid = String($(this).data('item-id'));
            $(this).val(qtyMap[iid] !== undefined ? qtyMap[iid] : '');
        });
        new bootstrap.Modal(document.getElementById('createChallanModal')).show();
    });

    $('#submitCreateChallanBtn').on('click', function() {
        const items = [];
        let invalid = false;
        $('.challan-qty-input').each(function() {
            const val = parseFloat($(this).val()) || 0;
            const max = parseFloat($(this).data('max')) || 0;
            if (val < 0 || val > max + 0.0001) {
                invalid = true;
                $(this).addClass('is-invalid');
            } else {
                $(this).removeClass('is-invalid');
                if (val > 0) {
                    items.push({ invoice_item_id: $(this).data('item-id'), quantity: val });
                }
            }
        });

        if (invalid) {
            Swal.fire('Invalid Quantity', 'Deliver Now quantity cannot exceed Remaining quantity or be negative.', 'error');
            return;
        }
        if (!items.length) {
            Swal.fire('No Items Selected', 'Enter a quantity greater than 0 for at least one product.', 'warning');
            return;
        }

        const mode = $('#challanModalMode').val() || 'create';
        const btn = $(this).prop('disabled', true);
        $.post('/api/challan_action.php', {
            action: mode,
            invoice_id: <?= (int)$invoice_id ?>,
            challan_id: $('#pendingChallanIdInput').val(),
            challan_date: $('#challanDateInput').val(),
            remarks: $('#challanRemarksInput').val(),
            items: JSON.stringify(items)
        }, function(res) {
            btn.prop('disabled', false);
            if (res.success) {
                Swal.fire('Challan Saved', res.message, 'success').then(() => location.reload());
            } else {
                Swal.fire('Error', res.message || 'Unable to process challan.', 'error');
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            Swal.fire('Error', 'Server error processing challan.', 'error');
        });
    });

    $('.btn-mark-challan-delivered').on('click', function() {
        const cid = $(this).data('challan-id');
        Swal.fire({
            title: 'Mark Challan Delivered?',
            text: 'Confirm that this delivery batch has been received by the customer.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Yes, Mark Delivered'
        }).then((r) => {
            if (!r.isConfirmed) return;
            $.post('/api/challan_action.php', {
                action: 'update_status',
                challan_id: cid,
                delivery_status: 'Delivered'
            }, function(res) {
                if (res.success) location.reload();
                else Swal.fire('Error', res.message, 'error');
            }, 'json');
        });
    });
});
</script>
</body>
</html>
