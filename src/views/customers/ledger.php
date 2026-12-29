<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';

requireRoles(['admin', 'sales']);

$selectedCustomerId = isset($_GET['customer_id']) ? (int)$_GET['customer_id'] : 0;

// Fetch all customers with aggregated invoice transaction totals
$custSummarySql = "
    SELECT c.id, c.name, c.company, c.phone, c.address,
           COUNT(i.id) AS total_invoices,
           COALESCE(SUM(CASE WHEN i.status = 'active' THEN COALESCE(i.grand_total, i.total_amount, 0) ELSE 0 END), 0) AS total_billed,
           COALESCE(SUM(CASE WHEN i.status = 'active' AND LOWER(COALESCE(i.payment_status, 'unpaid')) = 'paid' THEN COALESCE(i.grand_total, i.total_amount, 0) ELSE 0 END), 0) AS total_paid,
           COALESCE(SUM(CASE WHEN i.status = 'active' AND LOWER(COALESCE(i.payment_status, 'unpaid')) != 'paid' THEN COALESCE(i.grand_total, i.total_amount, 0) ELSE 0 END), 0) AS total_pending,
           SUM(CASE WHEN i.status = 'active' AND LOWER(COALESCE(i.payment_status, 'unpaid')) = 'paid' THEN 1 ELSE 0 END) AS paid_count,
           SUM(CASE WHEN i.status = 'active' AND LOWER(COALESCE(i.payment_status, 'unpaid')) != 'paid' THEN 1 ELSE 0 END) AS pending_count
    FROM customers c
    LEFT JOIN sales_invoices i ON i.customer_id = c.id
    GROUP BY c.id
    ORDER BY total_pending DESC, c.name ASC
";

$customers = [];
$overallBilled = 0.0;
$overallPaid = 0.0;
$overallPending = 0.0;
$pendingCustomersCount = 0;

$res = $conn->query($custSummarySql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $customers[] = $row;
        $overallBilled += (float)$row['total_billed'];
        $overallPaid += (float)$row['total_paid'];
        $overallPending += (float)$row['total_pending'];
        if ((float)$row['total_pending'] > 0) {
            $pendingCustomersCount++;
        }
    }
}

// If a specific customer is selected, load their transactions
$selectedCustomer = null;
$transactions = [];
if ($selectedCustomerId > 0) {
    foreach ($customers as $c) {
        if ((int)$c['id'] === $selectedCustomerId) {
            $selectedCustomer = $c;
            break;
        }
    }
    $txRes = $conn->query("
        SELECT i.id, i.invoice_number, i.invoice_date, i.due_date, i.created_at,
               COALESCE(i.grand_total, i.total_amount, 0) AS grand_total,
               COALESCE(i.payment_status, 'unpaid') AS payment_status,
               COALESCE(i.payment_method, '-') AS payment_method,
               COALESCE(i.delivery_status, 'pending') AS delivery_status
        FROM sales_invoices i
        WHERE i.customer_id = $selectedCustomerId AND i.status = 'active'
        ORDER BY i.id DESC
    ");
    if ($txRes) {
        while ($t = $txRes->fetch_assoc()) {
            $transactions[] = $t;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<link rel="stylesheet" href="../../../public/assets/css/premium-tables.css">
<style>
  .ledger-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 16px 18px; }
  .ledger-kpi .lbl { font-size: 11px; text-transform: uppercase; font-weight: 700; color: #64748b; }
  .ledger-kpi .val { font-size: 22px; font-weight: 800; margin-top: 4px; }
  .ledger-pill { border-radius: 999px; font-size: 12.5px; font-weight: 600; padding: 6px 14px; border: 1px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; }
  .ledger-pill.active { background: #1E5AA8; color: #fff; border-color: #1E5AA8; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
  <div class="content">

    <?php if ($selectedCustomer): ?>
      <!-- Customer Transaction Ledger Detail -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
          <h4 class="fw-bold mb-1" style="color:#1e293b;">&#128214; Customer Ledger &mdash; <?= htmlspecialchars($selectedCustomer['name']) ?></h4>
          <p class="text-muted mb-0" style="font-size:13px;">
            <?= !empty($selectedCustomer['company']) ? htmlspecialchars($selectedCustomer['company']) . ' &bull; ' : '' ?>
            Phone: <?= htmlspecialchars($selectedCustomer['phone'] ?: '-') ?>
          </p>
        </div>
        <div>
          <a href="customer_list.php" class="btn btn-outline-secondary btn-sm fw-semibold">
            <i class="fas fa-arrow-left me-1"></i> Back to Customer List
          </a>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Total Invoices</div><div class="val text-dark"><?= (int)$selectedCustomer['total_invoices'] ?></div></div></div>
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Total Billed</div><div class="val text-primary">&#8377;<?= number_format((float)$selectedCustomer['total_billed'], 2) ?></div></div></div>
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Total Paid</div><div class="val text-success">&#8377;<?= number_format((float)$selectedCustomer['total_paid'], 2) ?></div></div></div>
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Pending Payments</div><div class="val text-danger">&#8377;<?= number_format((float)$selectedCustomer['total_pending'], 2) ?></div></div></div>
      </div>

      <div class="d-flex flex-wrap gap-2 mb-3">
        <button type="button" class="ledger-pill active tx-filter-btn" data-txf="all">All Transactions (<?= count($transactions) ?>)</button>
        <button type="button" class="ledger-pill tx-filter-btn" data-txf="pending">Pending / Unpaid</button>
        <button type="button" class="ledger-pill tx-filter-btn" data-txf="partial">Partial Payment</button>
        <button type="button" class="ledger-pill tx-filter-btn" data-txf="paid">Paid</button>
      </div>

      <div class="card" style="border-radius:12px;border:1px solid #e2e8f0;">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="ledgerTxTable">
              <thead class="table-light">
                <tr>
                  <th>Invoice #</th>
                  <th>Date</th>
                  <th>Due Date</th>
                  <th>Payment Status</th>
                  <th>Method</th>
                  <th>Delivery</th>
                  <th class="text-end">Amount</th>
                  <th class="text-end">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($transactions)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No transactions found for this customer.</td></tr>
                <?php else: ?>
                <?php foreach ($transactions as $tx):
                  $pst = strtolower(trim((string)$tx['payment_status']));
                  $dst = strtolower(trim((string)$tx['delivery_status']));
                  $pBadge = $pst === 'paid' ? 'bg-success' : ($pst === 'partial' ? 'bg-primary' : 'bg-danger');
                ?>
                <tr class="tx-row" data-pstatus="<?= htmlspecialchars($pst) ?>">
                  <td><strong><?= htmlspecialchars($tx['invoice_number']) ?></strong></td>
                  <td class="small"><?= !empty($tx['invoice_date']) ? date('d-m-Y', strtotime($tx['invoice_date'])) : date('d-m-Y', strtotime($tx['created_at'])) ?></td>
                  <td class="small"><?= !empty($tx['due_date']) ? date('d-m-Y', strtotime($tx['due_date'])) : '-' ?></td>
                  <td><span class="badge <?= $pBadge ?>"><?= strtoupper(htmlspecialchars($pst)) ?></span></td>
                  <td class="small text-uppercase"><?= htmlspecialchars($tx['payment_method']) ?></td>
                  <td><span class="badge <?= $dst === 'delivered' ? 'bg-success' : 'bg-secondary' ?>"><?= ucfirst(htmlspecialchars($dst)) ?></span></td>
                  <td class="text-end fw-bold">&#8377;<?= number_format((float)$tx['grand_total'], 2) ?></td>
                  <td class="text-end text-nowrap">
                    <a href="../invoices/invoice_view.php?id=<?= (int)$tx['id'] ?>" class="btn btn-outline-primary btn-sm"><i class="fas fa-eye"></i> View</a>
                    <a href="../invoices/invoice_print.php?id=<?= (int)$tx['id'] ?>" target="_blank" class="btn btn-outline-secondary btn-sm"><i class="fas fa-print"></i></a>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    <?php else: ?>
      <!-- Master Customer Ledger Directory -->
      <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
          <h4 class="fw-bold mb-1" style="color:#1e293b;">&#128214; Customer Ledger</h4>
          <p class="text-muted mb-0" style="font-size:13px;">Monitor customer balances, paid invoices, and pending payments across all accounts.</p>
        </div>
      </div>

      <div class="row g-3 mb-4">
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Customers with Pending</div><div class="val text-danger"><?= $pendingCustomersCount ?></div></div></div>
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Total Billed</div><div class="val text-primary">&#8377;<?= number_format($overallBilled, 2) ?></div></div></div>
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Total Collected (Paid)</div><div class="val text-success">&#8377;<?= number_format($overallPaid, 2) ?></div></div></div>
        <div class="col-md-3 col-6"><div class="ledger-kpi"><div class="lbl">Total Pending Payments</div><div class="val text-danger">&#8377;<?= number_format($overallPending, 2) ?></div></div></div>
      </div>

      <div class="card mb-3" style="border-radius:12px;border:1px solid #e2e8f0;">
        <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
          <div class="d-flex flex-wrap gap-2">
            <button type="button" class="ledger-pill active cust-filter-btn" data-cf="all">All Customers (<?= count($customers) ?>)</button>
            <button type="button" class="ledger-pill cust-filter-btn" data-cf="pending">Pending Payments (<?= $pendingCustomersCount ?>)</button>
            <button type="button" class="ledger-pill cust-filter-btn" data-cf="settled">Settled / Zero Pending</button>
          </div>
          <div style="min-width:260px;">
            <input type="text" id="ledgerSearch" class="form-control form-control-sm" placeholder="Search customer name, company, phone...">
          </div>
        </div>
      </div>

      <div class="card" style="border-radius:12px;border:1px solid #e2e8f0;">
        <div class="card-body p-0">
          <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th>Customer</th>
                  <th>Phone</th>
                  <th class="text-center">Invoices</th>
                  <th class="text-end">Total Billed</th>
                  <th class="text-end">Paid</th>
                  <th class="text-end">Pending Payment</th>
                  <th>Status</th>
                  <th class="text-end">Action</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($customers)): ?>
                <tr><td colspan="8" class="text-center text-muted py-4">No customers found.</td></tr>
                <?php else: ?>
                <?php foreach ($customers as $c):
                  $hasPending = ((float)$c['total_pending'] > 0);
                  $searchBlob = strtolower(trim(($c['name'] ?? '') . ' ' . ($c['company'] ?? '') . ' ' . ($c['phone'] ?? '')));
                ?>
                <tr class="cust-ledger-row"
                    data-search="<?= htmlspecialchars($searchBlob) ?>"
                    data-status="<?= $hasPending ? 'pending' : 'settled' ?>">
                  <td>
                    <div class="fw-bold text-dark"><?= htmlspecialchars($c['name']) ?></div>
                    <?php if (!empty($c['company'])): ?><div class="small text-muted"><?= htmlspecialchars($c['company']) ?></div><?php endif; ?>
                  </td>
                  <td class="small"><?= htmlspecialchars($c['phone'] ?: '-') ?></td>
                  <td class="text-center">
                    <span class="badge bg-light text-dark border"><?= (int)$c['total_invoices'] ?></span>
                  </td>
                  <td class="text-end fw-semibold">&#8377;<?= number_format((float)$c['total_billed'], 2) ?></td>
                  <td class="text-end text-success fw-semibold">&#8377;<?= number_format((float)$c['total_paid'], 2) ?></td>
                  <td class="text-end fw-bold <?= $hasPending ? 'text-danger' : 'text-muted' ?>">&#8377;<?= number_format((float)$c['total_pending'], 2) ?></td>
                  <td>
                    <?php if ($hasPending): ?>
                      <span class="badge bg-danger bg-opacity-10 text-danger border border-danger-subtle"><?= (int)$c['pending_count'] ?> Pending</span>
                    <?php elseif ((int)$c['total_invoices'] > 0): ?>
                      <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle">All Paid</span>
                    <?php else: ?>
                      <span class="badge bg-light text-muted border">No Invoices</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-end">
                    <a href="ledger.php?customer_id=<?= (int)$c['id'] ?>" class="btn btn-primary btn-sm">
                      <i class="fas fa-book-open me-1"></i> View Ledger
                    </a>
                  </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    <?php endif; ?>

  </div>
</div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script>
$(document).ready(function() {
  // Master directory filter
  function filterCustLedger() {
    const q = ($('#ledgerSearch').val() || '').toLowerCase().trim();
    const cf = $('.cust-filter-btn.active').data('cf') || 'all';
    $('.cust-ledger-row').each(function() {
      const hay = $(this).data('search') || '';
      const st = $(this).data('status') || '';
      const mQ = !q || hay.indexOf(q) !== -1;
      const mC = cf === 'all' || st === cf;
      $(this).toggle(mQ && mC);
    });
  }
  $('#ledgerSearch').on('input', filterCustLedger);
  $('.cust-filter-btn').on('click', function() {
    $('.cust-filter-btn').removeClass('active');
    $(this).addClass('active');
    filterCustLedger();
  });

  // Detail transaction filter
  $('.tx-filter-btn').on('click', function() {
    $('.tx-filter-btn').removeClass('active');
    $(this).addClass('active');
    const txf = $(this).data('txf');
    $('.tx-row').each(function() {
      const pst = $(this).data('pstatus');
      const show = txf === 'all' || (txf === 'pending' && pst !== 'paid') || pst === txf;
      $(this).toggle(show);
    });
  });
});
</script>
</body>
</html>
