<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/approval_challan_helper.php';

requireRoles(['admin']);
ensureApprovalAndChallanSchema($conn);

// Pending purchases from existing purchase_invoices workflow
$pendingPurchases = [];
$purRes = $conn->query("
    SELECT id, COALESCE(NULLIF(invoice_number, ''), invoice_no, 'N/A') AS inv_num,
           COALESCE(NULLIF(supplier_name, ''), party_name, 'Unknown') AS supplier,
           invoice_date, grand_total, created_at
    FROM purchase_invoices
    WHERE LOWER(COALESCE(approval_status, 'pending')) = 'pending'
    ORDER BY id DESC
");
if ($purRes) {
    while ($r = $purRes->fetch_assoc()) {
        $pendingPurchases[] = $r;
    }
}

// Centralized approval requests
$requests = [];
$moduleCounts = [
    'all' => 0,
    'products' => 0,
    'quotations' => 0,
    'invoices' => 0,
    'payments' => 0,
    'challans' => 0,
    'inventory' => 0,
    'other' => 0,
];
$pendingCount = count($pendingPurchases);

$aprRes = $conn->query("SELECT * FROM approval_requests ORDER BY CASE WHEN status = 'Pending' THEN 0 ELSE 1 END, id DESC LIMIT 200");
if ($aprRes) {
    while ($row = $aprRes->fetch_assoc()) {
        $requests[] = $row;
        if (strtolower((string)$row['status']) === 'pending') {
            $pendingCount++;
            $m = strtolower((string)$row['module']);
            if (isset($moduleCounts[$m])) $moduleCounts[$m]++;
            else $moduleCounts['other']++;
            $moduleCounts['all']++;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
  .apr-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; }
  .apr-kpi .num { font-size: 24px; font-weight: 800; color: #1e293b; }
  .apr-kpi .lbl { font-size: 11.5px; color: #64748b; font-weight: 600; text-transform: uppercase; }
  .apr-tab { border-radius: 999px; font-size: 12.5px; font-weight: 600; padding: 6px 14px; border: 1px solid #cbd5e1; background: #fff; color: #475569; cursor: pointer; }
  .apr-tab.active { background: #1E5AA8; color: #fff; border-color: #1E5AA8; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
  <div class="content">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
      <div>
        <h4 class="fw-bold mb-1" style="color:#1e293b;">&#9989; Centralized Admin Approval Center</h4>
        <p class="text-muted mb-0" style="font-size:13px;">Review, verify, approve, or reject pending ERP requests across all modules.</p>
      </div>
      <div>
        <a href="../purchases/purchase_approvals.php" class="btn btn-warning btn-sm fw-bold">
          <i class="fas fa-file-invoice me-1"></i> Purchase Approvals (<?= count($pendingPurchases) ?> Pending)
        </a>
      </div>
    </div>

    <!-- Summary KPIs -->
    <div class="row g-3 mb-4">
      <div class="col-6 col-md-3 col-lg-2"><div class="apr-kpi"><div class="lbl">Total Pending</div><div class="num text-danger"><?= $pendingCount ?></div></div></div>
      <div class="col-6 col-md-3 col-lg-2"><div class="apr-kpi"><div class="lbl">Purchases</div><div class="num text-warning"><?= count($pendingPurchases) ?></div></div></div>
      <div class="col-6 col-md-3 col-lg-2"><div class="apr-kpi"><div class="lbl">Products</div><div class="num text-primary"><?= $moduleCounts['products'] ?></div></div></div>
      <div class="col-6 col-md-3 col-lg-2"><div class="apr-kpi"><div class="lbl">Payments</div><div class="num text-success"><?= $moduleCounts['payments'] ?></div></div></div>
      <div class="col-6 col-md-3 col-lg-2"><div class="apr-kpi"><div class="lbl">Quotes &amp; Invoices</div><div class="num text-info"><?= $moduleCounts['quotations'] + $moduleCounts['invoices'] ?></div></div></div>
      <div class="col-6 col-md-3 col-lg-2"><div class="apr-kpi"><div class="lbl">Inventory / Other</div><div class="num text-secondary"><?= $moduleCounts['inventory'] + $moduleCounts['challans'] + $moduleCounts['other'] ?></div></div></div>
    </div>

    <!-- Pending Purchases Banner -->
    <?php if (!empty($pendingPurchases)): ?>
    <div class="card mb-4 border-warning" style="border-radius:12px;">
      <div class="card-header bg-warning bg-opacity-10 d-flex justify-content-between align-items-center">
        <strong class="text-dark"><i class="fas fa-truck-loading me-1"></i> Pending Purchase Entries (<?= count($pendingPurchases) ?>)</strong>
        <a href="../purchases/purchase_approvals.php" class="btn btn-sm btn-dark">Open PIN Purchase Approval &rarr;</a>
      </div>
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-sm align-middle mb-0">
            <thead class="table-light"><tr><th>Purchase #</th><th>Supplier</th><th>Date</th><th class="text-end">Grand Total</th><th class="text-end">Action</th></tr></thead>
            <tbody>
              <?php foreach (array_slice($pendingPurchases, 0, 5) as $pp): ?>
              <tr>
                <td><strong><?= htmlspecialchars($pp['inv_num']) ?></strong></td>
                <td><?= htmlspecialchars($pp['supplier']) ?></td>
                <td><?= htmlspecialchars($pp['invoice_date']) ?></td>
                <td class="text-end fw-bold">&#8377;<?= number_format((float)$pp['grand_total'], 2) ?></td>
                <td class="text-end"><a href="../purchases/purchase_approvals.php" class="btn btn-outline-primary btn-sm">Review</a></td>
              </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
    <?php endif; ?>

    <!-- Module Filter Tabs -->
    <div class="d-flex flex-wrap gap-2 mb-3">
      <button type="button" class="apr-tab active" data-mod="all">All Requests</button>
      <button type="button" class="apr-tab" data-mod="products">Products</button>
      <button type="button" class="apr-tab" data-mod="payments">Payments</button>
      <button type="button" class="apr-tab" data-mod="quotations">Quotations</button>
      <button type="button" class="apr-tab" data-mod="invoices">Invoices</button>
      <button type="button" class="apr-tab" data-mod="challans">Challans</button>
      <button type="button" class="apr-tab" data-mod="inventory">Inventory</button>
      <button type="button" class="apr-tab" data-mod="other">Other</button>
    </div>

    <!-- Approval Requests Table -->
    <div class="card" style="border-radius:12px;border:1px solid #e2e8f0;">
      <div class="card-body p-0">
        <div class="table-responsive">
          <table class="table table-hover align-middle mb-0" id="aprTable">
            <thead class="table-light">
              <tr>
                <th>Request #</th>
                <th>Module / Type</th>
                <th>Requested By</th>
                <th>Date &amp; Time (IST)</th>
                <th>Remarks</th>
                <th>Status</th>
                <th class="text-end">Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php if (empty($requests)): ?>
              <tr><td colspan="7" class="text-center text-muted py-4">No approval requests recorded yet.</td></tr>
              <?php else: ?>
              <?php foreach ($requests as $r):
                $st = strtolower((string)$r['status']);
                $stBadge = $st === 'approved' ? 'bg-success' : ($st === 'rejected' ? 'bg-danger' : ($st === 'cancelled' ? 'bg-secondary' : 'bg-warning text-dark'));
              ?>
              <tr class="apr-row" data-mod="<?= htmlspecialchars(strtolower((string)$r['module'])) ?>">
                <td><strong><?= htmlspecialchars($r['request_number']) ?></strong></td>
                <td>
                  <span class="badge bg-light text-dark border text-uppercase"><?= htmlspecialchars($r['module']) ?></span>
                  <div class="fw-semibold small mt-1"><?= htmlspecialchars($r['request_type']) ?></div>
                </td>
                <td><?= htmlspecialchars($r['requested_by_name'] ?: 'User') ?></td>
                <td class="small"><?= date('d-m-Y h:i A', strtotime($r['created_at'])) ?></td>
                <td class="small text-muted"><?= htmlspecialchars($r['remarks'] ?: '-') ?></td>
                <td><span class="badge <?= $stBadge ?>"><?= htmlspecialchars($r['status']) ?></span></td>
                <td class="text-end text-nowrap">
                  <button type="button" class="btn btn-outline-info btn-sm btn-view-apr"
                          data-req='<?= htmlspecialchars(json_encode($r), ENT_QUOTES) ?>'>
                    <i class="fas fa-eye"></i> Details
                  </button>
                  <?php if ($st === 'pending'): ?>
                  <button type="button" class="btn btn-success btn-sm btn-apr-approve" data-id="<?= (int)$r['id'] ?>" data-num="<?= htmlspecialchars($r['request_number']) ?>">
                    <i class="fas fa-check"></i> Approve
                  </button>
                  <button type="button" class="btn btn-danger btn-sm btn-apr-reject" data-id="<?= (int)$r['id'] ?>" data-num="<?= htmlspecialchars($r['request_number']) ?>">
                    <i class="fas fa-times"></i> Reject
                  </button>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endforeach; ?>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>
</div>

<!-- Details Modal -->
<div class="modal fade" id="aprDetailsModal" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
    <div class="modal-content">
      <div class="modal-header" style="background:#1E5AA8;color:#fff;">
        <h5 class="modal-title text-white" id="aprModalTitle">Request Details</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body" id="aprModalBody"></div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script>
$(document).ready(function() {
  $('.apr-tab').on('click', function() {
    $('.apr-tab').removeClass('active');
    $(this).addClass('active');
    const mod = $(this).data('mod');
    $('.apr-row').each(function() {
      $(this).toggle(mod === 'all' || $(this).data('mod') === mod);
    });
  });

  $('.btn-view-apr').on('click', function() {
    const r = $(this).data('req');
    let prev = {}, prop = {};
    try { prev = JSON.parse(r.previous_data || '{}'); } catch(e) {}
    try { prop = JSON.parse(r.proposed_data || '{}'); } catch(e) {}

    const renderObj = (o) => {
      const keys = Object.keys(o || {});
      if (!keys.length) return '<span class="text-muted">None</span>';
      return '<table class="table table-sm table-bordered mb-0 small">' +
        keys.map(k => `<tr><th class="bg-light">${k}</th><td>${typeof o[k] === 'object' ? JSON.stringify(o[k]) : String(o[k])}</td></tr>`).join('') +
        '</table>';
    };

    $('#aprModalTitle').text(r.request_number + ' — ' + r.request_type);
    $('#aprModalBody').html(`
      <div class="row g-3">
        <div class="col-md-6"><h6 class="fw-bold text-secondary">Previous Values</h6>${renderObj(prev)}</div>
        <div class="col-md-6"><h6 class="fw-bold text-primary">Proposed Values</h6>${renderObj(prop)}</div>
      </div>
      ${r.admin_comments ? `<div class="alert alert-secondary mt-3 mb-0 small"><strong>Admin Comments:</strong> ${r.admin_comments}</div>` : ''}
    `);
    new bootstrap.Modal(document.getElementById('aprDetailsModal')).show();
  });

  $('.btn-apr-approve').on('click', function() {
    const id = $(this).data('id');
    const num = $(this).data('num');
    Swal.fire({
      title: 'Approve ' + num + '?',
      input: 'text',
      inputLabel: 'Optional Admin Comment',
      icon: 'question',
      showCancelButton: true,
      confirmButtonColor: '#198754',
      confirmButtonText: 'Approve & Execute'
    }).then((res) => {
      if (!res.isConfirmed) return;
      $.post('/api/approval_action.php', { action: 'approve', request_id: id, admin_comments: res.value || '' }, function(resp) {
        if (resp.success) Swal.fire('Approved', resp.message, 'success').then(() => location.reload());
        else Swal.fire('Error', resp.message, 'error');
      }, 'json');
    });
  });

  $('.btn-apr-reject').on('click', function() {
    const id = $(this).data('id');
    const num = $(this).data('num');
    Swal.fire({
      title: 'Reject ' + num + '?',
      input: 'text',
      inputLabel: 'Reason for rejection',
      inputPlaceholder: 'Enter rejection reason...',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#dc3545',
      confirmButtonText: 'Reject Request'
    }).then((res) => {
      if (!res.isConfirmed) return;
      $.post('/api/approval_action.php', { action: 'reject', request_id: id, admin_comments: res.value || '' }, function(resp) {
        if (resp.success) Swal.fire('Rejected', resp.message, 'info').then(() => location.reload());
        else Swal.fire('Error', resp.message, 'error');
      }, 'json');
    });
  });
});
</script>
</body>
</html>
