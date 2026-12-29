<?php
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/length_stock_helper.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
ensureLengthStockSchema($conn);

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];

// Fetch all quotations with customer info and item count
$sql = "SELECT
          q.id AS quotation_id,
          q.quotation_number,
          c.name AS client_name,
          c.company,
          c.contact_person,
          c.phone,
          c.address,
          q.status,
          q.created_at,
          (SELECT qf.followup_date FROM quotation_followups qf WHERE qf.quotation_id = q.id ORDER BY qf.followup_date DESC LIMIT 1) AS followup_date,
          COALESCE(q.grand_total, 0) AS grand_total,
          COALESCE(u.email, 'Admin') AS created_by_name,
          (SELECT COUNT(*) FROM quotation_items qi WHERE qi.quotation_id = q.id) AS item_count
        FROM quotations q
        LEFT JOIN customers c ON c.id = q.customer_id
        LEFT JOIN users u ON u.id = q.created_by
        ORDER BY q.id DESC";

$res = $conn->query($sql);
$quotations = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $row['price_changed_count'] = (strtolower($row['status'] ?? 'draft') !== 'converted')
            ? count(getQuotationPriceChangedItems($conn, (int)$row['quotation_id']))
            : 0;
        $quotations[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<link rel="stylesheet" href="../../../public/assets/css/premium-tables.css">
<style>
  :root {
    --card-border: #e2e8f0;
    --primary-blue: #1e5aa8;
    --primary-orange: #f97316;
  }

  /* View Switcher */
  .view-switcher-btn {
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #64748b;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .view-switcher-btn.active {
    background: var(--primary-blue);
    color: #fff;
    border-color: var(--primary-blue);
    box-shadow: 0 2px 8px rgba(30, 90, 168, 0.25);
  }

  /* Quotation Card Grid */
  .qtn-card-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(340px, 1fr));
    gap: 20px;
    margin-top: 15px;
  }

  .qtn-card {
    background: #ffffff;
    border: 1px solid var(--card-border);
    border-radius: 14px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.25s ease;
    box-shadow: 0 3px 10px rgba(0,0,0,0.03);
    position: relative;
    overflow: hidden;
  }
  .qtn-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 12px 24px rgba(0,0,0,0.08);
    border-color: #cbd5e1;
  }
  .qtn-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #1e5aa8, #f97316);
  }

  .qtn-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 14px;
  }
  .qtn-number-badge {
    background: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    font-weight: 800;
    font-size: 13px;
    padding: 4px 10px;
    border-radius: 6px;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }
  .qtn-number-badge:hover {
    background: #dbeafe;
    color: #1d4ed8;
  }

  .qtn-status-pill {
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .status-final {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .status-draft {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
  }

  .qtn-customer-section {
    margin-bottom: 16px;
  }
  .qtn-customer-name {
    font-size: 17px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 4px;
    display: block;
    text-decoration: none;
  }
  .qtn-customer-name:hover {
    color: var(--primary-blue);
  }
  .qtn-customer-meta {
    font-size: 13px;
    color: #64748b;
    display: flex;
    flex-direction: column;
    gap: 3px;
  }
  .qtn-customer-meta span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .qtn-value-box {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 16px;
  }
  .qtn-value-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #64748b;
    margin-bottom: 6px;
  }
  .qtn-value-row:last-child {
    margin-bottom: 0;
  }
  .qtn-grand-total {
    font-size: 20px;
    font-weight: 800;
    color: #0f766e;
  }

  .qtn-card-actions {
    display: flex;
    gap: 8px;
    align-items: center;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
  }
  .btn-view-full {
    flex: 1;
    background: #1e5aa8;
    color: #fff;
    font-weight: 600;
    font-size: 13px;
    padding: 8px 12px;
    border-radius: 8px;
    text-align: center;
    text-decoration: none;
    transition: background 0.2s;
  }
  .btn-view-full:hover {
    background: #174582;
    color: #fff;
  }
  .icon-action-btn {
    width: 36px;
    height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #cbd5e1;
    background: #fff;
    border-radius: 8px;
    color: #475569;
    text-decoration: none;
    transition: all 0.2s;
  }
  .icon-action-btn:hover {
    background: #f8fafc;
    border-color: #94a3b8;
    color: #1e293b;
    transform: translateY(-1px);
  }
  .icon-action-btn.btn-del:hover {
    background: #fee2e2;
    border-color: #fca5a5;
    color: #dc2626;
  }
  .btn-convert-full {
    width: 100%;
    margin-top: 8px;
    padding: 9px 14px;
    border-radius: 8px;
    background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    color: #fff !important;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    text-decoration: none;
    box-shadow: 0 2px 8px rgba(16, 185, 129, 0.22);
    transition: all 0.2s;
  }
  .btn-convert-full:hover {
    filter: brightness(1.06);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
  }

  /* Table styling fallback */
  .quotation-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; }
  .quotation-table td { vertical-align: middle; font-size: 14px; color: #334155; }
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

<div class="page-header d-flex justify-content-between align-items-center mb-4">
  <div class="page-title">
    <h4 style="font-weight: 800; color: #1e293b;">📋 All Quotations</h4>
    <h6 style="color: #64748b;">Manage, view, print and track your client quotations (<?= count($quotations) ?> total)</h6>
  </div>
  <div class="page-btn d-flex gap-2">
    <a href="create_quotation.php" class="btn btn-primary" style="font-weight: 700;">
      <i class="fas fa-plus me-1"></i> Add Quotation
    </a>
  </div>
</div>

<!-- Toolbar: Search, Filters & View Toggle -->
<div class="card mb-4 border-0 shadow-sm" style="border-radius: 12px;">
  <div class="card-body p-3">
    <div class="row align-items-center g-3">
      <div class="col-md-6 col-lg-5">
        <div class="input-group">
          <span class="input-group-text bg-white border-end-0" style="border-radius: 8px 0 0 8px;">
            <i class="fas fa-search text-muted"></i>
          </span>
          <input type="text" id="liveQuotationSearch" class="form-control border-start-0" placeholder="Search by customer, company, phone or quotation #..." style="border-radius: 0 8px 8px 0; font-size: 14px;">
        </div>
      </div>

      <div class="col-md-3 col-lg-3">
        <select id="statusFilter" class="form-select" style="border-radius: 8px; font-size: 13px;">
          <option value="all">All Statuses (<?= count($quotations) ?>)</option>
          <option value="final">Finalized Quotations</option>
          <option value="draft">Drafts</option>
        </select>
      </div>

      <div class="col-md-3 col-lg-4 d-flex justify-content-md-end gap-2">
        <div class="btn-group" role="group">
          <button type="button" class="view-switcher-btn active" id="btnGridView" onclick="switchView('grid')" title="Visual Card Grid">
            <i class="fas fa-th-large me-1"></i> Cards
          </button>
          <button type="button" class="view-switcher-btn" id="btnTableView" onclick="switchView('table')" title="Compact Table">
            <i class="fas fa-list me-1"></i> Table
          </button>
        </div>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()" title="Print Overview" style="border-radius: 8px; padding: 7px 12px;">
          <i class="fas fa-print"></i>
        </button>
      </div>
    </div>
  </div>
</div>

<!-- 1. CARD GRID VIEW (Default) -->
<div id="quotationGridView">
  <?php if (empty($quotations)): ?>
    <div class="card p-5 text-center shadow-sm" style="border-radius: 12px;">
      <i class="fas fa-file-invoice text-muted fa-3x mb-3"></i>
      <h5>No quotations found.</h5>
      <p class="text-muted">Click "+ Add Quotation" to create your first quotation.</p>
      <div class="mt-2">
        <a href="create_quotation.php" class="btn btn-primary">+ Add Quotation</a>
      </div>
    </div>
  <?php else: ?>
    <div class="qtn-card-grid" id="qtnCardsContainer">
      <?php foreach ($quotations as $q):
        $qtnId = (int)$q['quotation_id'];
        $qtnCode = !empty($q['quotation_number']) ? htmlspecialchars($q['quotation_number']) : ('QTN-' . str_pad($qtnId, 4, '0', STR_PAD_LEFT));
        $clientName = htmlspecialchars($q['client_name'] ?? 'Walk-in Customer');
        $company = htmlspecialchars($q['company'] ?? '');
        $phone = htmlspecialchars($q['phone'] ?? '');
        $contactPerson = htmlspecialchars($q['contact_person'] ?? '');
        $status = strtolower($q['status'] ?? 'draft');
        $isFinal = ($status === 'final' || $status === 'converted');
        $grandTotal = (float)$q['grand_total'];
        $itemCount = (int)($q['item_count'] ?? 0);
        $createdDate = date('d M Y', strtotime($q['created_at']));
        $followupDate = !empty($q['followup_date']) ? date('d M Y', strtotime($q['followup_date'])) : null;
        $createdByName = htmlspecialchars($q['created_by_name'] ?? '');

        $searchData = strtolower($qtnCode . ' ' . $clientName . ' ' . $company . ' ' . $phone . ' ' . $contactPerson . ' ' . $status . ' ' . $createdByName);
      ?>
      <div class="qtn-card" data-search="<?= htmlspecialchars($searchData) ?>" data-status="<?= $status ?>">
        <div>
          <!-- Header -->
          <div class="qtn-card-header">
            <a href="quotation_view.php?id=<?= $qtnId ?>" class="qtn-number-badge">
              <i class="fas fa-file-invoice"></i> <?= $qtnCode ?>
            </a>
            <span class="qtn-status-pill <?= $isFinal ? 'status-final' : 'status-draft' ?>">
              <i class="fas <?= $isFinal ? 'fa-check-circle' : 'fa-clock' ?> me-1"></i> <?= $status === 'converted' ? 'Converted to Invoice' : ($isFinal ? 'Final' : 'Draft') ?>
            </span>
          </div>

          <!-- Customer Info -->
          <div class="qtn-customer-section">
            <a href="quotation_view.php?id=<?= $qtnId ?>" class="qtn-customer-name">
              <?= $clientName ?>
            </a>
            <div class="qtn-customer-meta">
              <?php if ($company): ?>
                <span><i class="fas fa-building text-muted"></i> <?= $company ?></span>
              <?php endif; ?>
              <?php if ($contactPerson && $contactPerson !== $clientName): ?>
                <span><i class="fas fa-user text-muted"></i> Attn: <?= $contactPerson ?></span>
              <?php endif; ?>
              <?php if ($phone): ?>
                <span><i class="fas fa-phone text-muted"></i> <a href="tel:<?= $phone ?>" class="text-muted text-decoration-none"><?= $phone ?></a></span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Value & Specs -->
          <div class="qtn-value-box">
            <div class="qtn-value-row">
              <span><i class="fas fa-box-open me-1 text-primary"></i> <strong><?= $itemCount ?></strong> <?= $itemCount === 1 ? 'line item' : 'line items' ?></span>
              <span><i class="far fa-calendar-alt me-1"></i> <?= $createdDate ?></span>
            </div>
            <?php if ($createdByName): ?>
            <div class="qtn-value-row">
              <span><i class="fas fa-user-tie me-1"></i> Created By:</span>
              <span class="text-dark font-weight-bold"><?= $createdByName ?></span>
            </div>
            <?php endif; ?>
            <?php if ($followupDate): ?>
            <div class="qtn-value-row">
              <span class="text-warning"><i class="fas fa-bell me-1"></i> Follow-up:</span>
              <span class="text-dark font-weight-bold"><?= $followupDate ?></span>
            </div>
            <?php endif; ?>
            <div class="qtn-value-row mt-2 pt-2 border-top">
              <span style="font-weight: 600; color: #475569;">Quotation Value:</span>
              <span class="qtn-grand-total">₹ <?= number_format($grandTotal, 2) ?></span>
            </div>
            <?php if ((int)($q['price_changed_count'] ?? 0) > 0 && $status !== 'converted'): ?>
              <div class="mt-2 p-2 rounded d-flex align-items-center justify-content-between" style="background: #fef3c7; border: 1px solid #f59e0b; font-size: 11.5px;">
                <span class="fw-bold text-warning-emphasis" style="color: #92400e;"><i class="fas fa-exclamation-triangle me-1"></i> Price Updated (<?= (int)$q['price_changed_count'] ?> item<?= (int)$q['price_changed_count'] > 1 ? 's' : '' ?>)</span>
                <button type="button" class="btn btn-warning btn-sm py-0 px-2 fw-bold" style="font-size: 11px;" onclick="updateQuotationPrices(<?= $qtnId ?>, this)">
                  <i class="fas fa-sync-alt me-1"></i> Update Prices
                </button>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Actions -->
        <div class="qtn-card-actions">
          <a href="quotation_view.php?id=<?= $qtnId ?>" class="btn-view-full">
            <i class="fas fa-eye me-1"></i> View Details
          </a>
          <?php $waUrl = buildWhatsAppUrl($q['phone'] ?? ''); ?>
          <?php if ($waUrl !== ''): ?>
            <a href="<?= htmlspecialchars($waUrl) ?>" target="_blank" class="icon-action-btn" title="Send WhatsApp Message" style="background: #dcfce7; border-color: #86efac;">
              <i class="fab fa-whatsapp" style="font-size: 15px; color: #16a34a;"></i>
            </a>
          <?php else: ?>
            <button type="button" onclick="alert('Customer phone number is missing!');" class="icon-action-btn" title="Send WhatsApp Message (Phone missing)" style="background: #f1f5f9;">
              <i class="fab fa-whatsapp text-muted" style="font-size: 15px;"></i>
            </button>
          <?php endif; ?>
          <?php if (in_array($role, ['admin', 'sales'], true)): ?>
            <a href="quotation_edit.php?id=<?= $qtnId ?>" class="icon-action-btn" title="Edit Quotation">
              <i class="fas fa-pen text-warning" style="font-size: 13px;"></i>
            </a>
            <a href="quotation_print.php?id=<?= $qtnId ?>" target="_blank" class="icon-action-btn" title="Print Quotation PDF">
              <i class="fas fa-print text-primary" style="font-size: 13px;"></i>
            </a>
            <a href="quotation_delete.php?id=<?= $qtnId ?>" onclick="return confirm('Delete quotation <?= $qtnCode ?>?')" class="icon-action-btn btn-del" title="Delete Draft">
              <i class="fas fa-trash-alt text-danger" style="font-size: 13px;"></i>
            </a>
          <?php endif; ?>
        </div>
        <?php if (in_array($role, ['admin', 'sales'], true) && !$isFinal): ?>
          <a href="quotation_convert_to_invoice.php?id=<?= $qtnId ?>"
             onclick="return confirm('Convert <?= $qtnCode ?> to an invoice? This will deduct stock and cannot be undone.')"
             class="btn-convert-full">
            <i class="fas fa-file-invoice-dollar"></i> Convert to Invoice
          </a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<!-- 2. TABLE VIEW (Alternative) -->
<div id="quotationTableView" style="display: none;">
  <div class="card border-0 shadow-sm" style="border-radius: 12px;">
    <div class="card-body p-0">
      <div class="table-responsive" style="overflow-x: auto;">
        <table class="table quotation-table mb-0" style="font-size: 13px;">
          <thead>
            <tr>
              <th style="padding-left: 16px;">Quotation #</th>
              <th>Customer</th>
              <th>Created</th>
              <th>Items</th>
              <th>Status</th>
              <th>Grand Total</th>
              <th style="text-align: right; padding-right: 16px;">Action</th>
            </tr>
          </thead>
          <tbody id="qtnTableBody">
            <?php foreach ($quotations as $q):
              $qtnId = (int)$q['quotation_id'];
              $qtnCode = !empty($q['quotation_number']) ? htmlspecialchars($q['quotation_number']) : ('QTN-' . str_pad($qtnId, 4, '0', STR_PAD_LEFT));
              $status = strtolower($q['status'] ?? 'draft');
              $isFinal = ($status === 'final' || $status === 'converted');
              $searchData = strtolower($qtnCode . ' ' . ($q['client_name'] ?? '') . ' ' . ($q['company'] ?? '') . ' ' . ($q['phone'] ?? '') . ' ' . $status);
            ?>
            <tr data-search="<?= htmlspecialchars($searchData) ?>" data-status="<?= $status ?>">
              <td style="padding-left: 16px; white-space: nowrap;">
                <a href="quotation_view.php?id=<?= $qtnId ?>" class="qtn-number-badge">
                  <i class="fas fa-file-invoice"></i> <?= $qtnCode ?>
                </a>
              </td>
              <td>
                <a href="quotation_view.php?id=<?= $qtnId ?>" class="fw-bold text-dark text-decoration-none">
                  <?= htmlspecialchars($q['client_name'] ?? 'Walk-in Customer') ?>
                </a>
                <?php if (!empty($q['company']) || !empty($q['phone'])): ?>
                  <div class="text-muted" style="font-size: 11.5px;">
                    <?= htmlspecialchars(trim(($q['company'] ?? '') . (!empty($q['company']) && !empty($q['phone']) ? ' · ' : '') . ($q['phone'] ?? ''))) ?>
                  </div>
                <?php endif; ?>
              </td>
              <td style="white-space: nowrap;">
                <div><?= date('d-m-Y', strtotime($q['created_at'])) ?></div>
                <div class="text-muted" style="font-size: 11px;"><?= htmlspecialchars($q['created_by_name'] ?? '-') ?></div>
              </td>
              <td><span class="badge bg-light text-dark border"><?= (int)($q['item_count'] ?? 0) ?> items</span></td>
              <td>
                <span class="qtn-status-pill <?= $isFinal ? 'status-final' : 'status-draft' ?>">
                  <?= $status === 'converted' ? 'Converted' : ($isFinal ? 'Final' : 'Draft') ?>
                </span>
                <?php if ((int)($q['price_changed_count'] ?? 0) > 0 && $status !== 'converted'): ?>
                  <div class="mt-1">
                    <span class="badge bg-warning text-dark" style="font-size: 10px;"><i class="fas fa-exclamation-triangle me-1"></i>Price Updated</span>
                  </div>
                <?php endif; ?>
              </td>
              <td><strong class="text-success" style="font-size: 15px;">₹ <?= number_format((float)$q['grand_total'], 2) ?></strong></td>
              <td style="text-align: right; padding-right: 16px; white-space: nowrap;">
                <div class="d-inline-flex flex-column align-items-end gap-1">
                  <div class="d-inline-flex gap-1">
                    <a href="quotation_view.php?id=<?= $qtnId ?>" class="icon-action-btn" title="View Details">
                      <i class="fas fa-eye text-primary"></i>
                    </a>
                    <?php if (in_array($role, ['admin', 'sales'], true)): ?>
                      <a href="quotation_edit.php?id=<?= $qtnId ?>" class="icon-action-btn" title="Edit">
                        <i class="fas fa-pen text-warning"></i>
                      </a>
                      <a href="quotation_print.php?id=<?= $qtnId ?>" target="_blank" class="icon-action-btn" title="Print PDF">
                        <i class="fas fa-print text-primary"></i>
                      </a>
                      <a href="quotation_delete.php?id=<?= $qtnId ?>" onclick="return confirm('Delete quotation <?= $qtnCode ?>?')" class="icon-action-btn btn-del" title="Delete">
                        <i class="fas fa-trash-alt text-danger"></i>
                      </a>
                    <?php endif; ?>
                  </div>
                  <?php if (in_array($role, ['admin', 'sales'], true) && (int)($q['price_changed_count'] ?? 0) > 0 && $status !== 'converted'): ?>
                    <button type="button" onclick="updateQuotationPrices(<?= $qtnId ?>, this)" class="btn btn-sm btn-warning fw-semibold d-inline-flex align-items-center justify-content-center gap-1" style="font-size: 11.5px; padding: 4px 10px; border-radius: 6px; width: 100%;" title="Update to latest product prices">
                      <i class="fas fa-sync-alt"></i> Update Prices
                    </button>
                  <?php endif; ?>
                  <?php if (in_array($role, ['admin', 'sales'], true) && !$isFinal): ?>
                    <a href="quotation_convert_to_invoice.php?id=<?= $qtnId ?>" onclick="return confirm('Convert <?= $qtnCode ?> to an invoice? This will deduct stock and cannot be undone.')" class="btn btn-sm btn-success fw-semibold d-inline-flex align-items-center justify-content-center gap-1" style="font-size: 11.5px; padding: 4px 10px; border-radius: 6px; width: 100%;" title="Convert to Invoice">
                      <i class="fas fa-file-invoice-dollar"></i> Convert to Invoice
                    </a>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

</div>
</div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/jquery.slimscroll.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>

<script>
function switchView(mode) {
  const gridView = document.getElementById('quotationGridView');
  const tableView = document.getElementById('quotationTableView');
  const btnGrid = document.getElementById('btnGridView');
  const btnTable = document.getElementById('btnTableView');

  if (mode === 'grid') {
    gridView.style.display = 'block';
    tableView.style.display = 'none';
    btnGrid.classList.add('active');
    btnTable.classList.remove('active');
    localStorage.setItem('quotation_view_pref', 'grid');
  } else {
    gridView.style.display = 'none';
    tableView.style.display = 'block';
    btnTable.classList.add('active');
    btnGrid.classList.remove('active');
    localStorage.setItem('quotation_view_pref', 'table');
  }
}

// Restore user view preference
document.addEventListener('DOMContentLoaded', function() {
  const savedPref = localStorage.getItem('quotation_view_pref');
  if (savedPref === 'table') {
    switchView('table');
  } else {
    switchView('grid');
  }

  // Real-time Live Filter
  const searchInput = document.getElementById('liveQuotationSearch');
  const statusFilter = document.getElementById('statusFilter');

  function applyFilters() {
    const query = searchInput.value.toLowerCase().trim();
    const statusVal = statusFilter.value.toLowerCase();

    // Filter Cards
    document.querySelectorAll('.qtn-card').forEach(card => {
      const searchData = card.getAttribute('data-search') || '';
      const cardStatus = card.getAttribute('data-status') || '';

      const matchSearch = query === '' || searchData.includes(query);
      const matchStatus = statusVal === 'all' || cardStatus === statusVal;

      card.style.display = (matchSearch && matchStatus) ? 'flex' : 'none';
    });

    // Filter Table Rows
    document.querySelectorAll('#qtnTableBody tr').forEach(row => {
      const searchData = row.getAttribute('data-search') || '';
      const rowStatus = row.getAttribute('data-status') || '';

      const matchSearch = query === '' || searchData.includes(query);
      const matchStatus = statusVal === 'all' || rowStatus === statusVal;

      row.style.display = (matchSearch && matchStatus) ? '' : 'none';
    });
  }

  searchInput.addEventListener('input', applyFilters);
  statusFilter.addEventListener('change', applyFilters);
});

function updateQuotationPrices(qtnId, btn) {
  if (!confirm('Update this quotation to the latest product prices?')) return;
  const origHtml = btn.innerHTML;
  btn.disabled = true;
  btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Updating...';

  fetch('/api/update_quotation_prices.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
    body: 'quotation_id=' + encodeURIComponent(qtnId)
  })
  .then(r => r.json())
  .then(res => {
    if (res.status === 'success') {
      location.reload();
    } else {
      alert(res.message || 'Failed to update quotation prices.');
      btn.disabled = false;
      btn.innerHTML = origHtml;
    }
  })
  .catch(() => {
    alert('Network error while updating prices.');
    btn.disabled = false;
    btn.innerHTML = origHtml;
  });
}
</script>

</body>
</html>
