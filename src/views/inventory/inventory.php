<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];

/* Fallback asset path determination */
if (!isset($assets_path)) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (basename($docRoot) === 'public' || (file_exists($docRoot . '/assets/css/style.css'))) {
        $assets_path = '/assets/';
    } elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
        $assets_path = '/public/assets/';
    } else {
        $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $is_public = (basename($current_dir) === 'public');
        $assets_path = $is_public ? 'assets/' : '../../../public/assets/';
    }
}

// Fetch all invoices
$invoices_sql = "SELECT 
                    pi.id,
                    COALESCE(pi.invoice_no, pi.invoice_number, 'PINV-' || pi.id) AS invoice_no,
                    COALESCE(pi.party_name, pi.supplier_name, 'Supplier') AS party_name,
                    pi.invoice_date,
                    COALESCE(pi.delivery_details, '-') AS delivery_details,
                    COALESCE(pi.vehicle_no, '-') AS vehicle_no,
                    COALESCE(pi.driver_name, '-') AS driver_name,
                    COALESCE(pi.driver_contact, '-') AS driver_contact,
                    COALESCE(pi.payment_terms, '-') AS payment_terms,
                    pi.due_date,
                    COALESCE(pi.tax_rate, 0) AS tax_rate,
                    COALESCE(pi.discount, 0) AS discount,
                    COALESCE(pi.net_amount, 0) AS net_amount,
                    COALESCE(pi.grand_total, pi.total_amount, 0) AS grand_total,
                    pi.created_at
                FROM purchase_invoices pi
                ORDER BY pi.id DESC";

$inv_res = $conn->query($invoices_sql);
$invoices = [];
if ($inv_res) {
    while ($r = $inv_res->fetch_assoc()) {
        $invoices[$r['id']] = $r;
        $invoices[$r['id']]['items'] = [];
    }
}

// Fetch all invoice items
$items_sql = "SELECT 
                it.id,
                COALESCE(it.purchase_invoice_id, it.invoice_id) AS invoice_id,
                it.product_id,
                COALESCE(p.product_name, 'General Material') AS product_name,
                COALESCE(it.quantity, 0) AS quantity,
                COALESCE(it.weight, 0) AS weight,
                COALESCE(it.mode, 'per_piece') AS mode,
                COALESCE(it.rate, 0) AS rate,
                COALESCE(it.amount, it.total, 0) AS amount,
                COALESCE(it.additional_info, '') AS additional_info
              FROM purchase_items it
              LEFT JOIN products p ON it.product_id = p.product_id
              ORDER BY it.id ASC";

$items_res = $conn->query($items_sql);
if ($items_res) {
    while ($it = $items_res->fetch_assoc()) {
        $invId = $it['invoice_id'];
        if (isset($invoices[$invId])) {
            $invoices[$invId]['items'][] = $it;
        }
    }
}

// Compute aggregate metrics
$totalInvoices = count($invoices);
$totalValue = 0;
$totalQty = 0;
$totalWeight = 0;

foreach ($invoices as &$inv) {
    $invItemsTotal = 0;
    $invQty = 0;
    $invWeight = 0;
    foreach ($inv['items'] as $item) {
        $invItemsTotal += (float)$item['amount'];
        $invQty += (float)$item['quantity'];
        $invWeight += (float)$item['weight'];
    }
    $inv['calc_total'] = ((float)$inv['grand_total'] > 0) ? (float)$inv['grand_total'] : $invItemsTotal;
    $inv['total_qty'] = $invQty;
    $inv['total_weight'] = $invWeight;
    
    $totalValue += $inv['calc_total'];
    $totalQty += $invQty;
    $totalWeight += $invWeight;
}
unset($inv);
?>

<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<link rel="stylesheet" href="<?= $assets_path ?>css/premium-tables.css">
<style>
  :root {
    --inv-primary: #0E1A30;
    --inv-accent: #F97316;
    --inv-accent-hover: #ea580c;
    --inv-bg-card: #FFFFFF;
    --inv-border: #E5E7EB;
    --inv-success: #10B981;
    --inv-info: #3B82F6;
    --inv-text-dark: #1F2937;
    --inv-text-muted: #6B7280;
  }

  /* Metric KPI Cards */
  .kpi-card {
    background: #ffffff;
    border-radius: 12px;
    border: 1px solid rgba(0,0,0,0.06);
    padding: 16px 20px;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.03);
    display: flex;
    align-items: center;
    gap: 16px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.06);
  }
  .kpi-icon {
    width: 48px;
    height: 48px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
    flex-shrink: 0;
  }
  .kpi-icon.orange { background: rgba(249, 115, 22, 0.12); color: #F97316; }
  .kpi-icon.green { background: rgba(16, 185, 129, 0.12); color: #10B981; }
  .kpi-icon.blue { background: rgba(59, 130, 246, 0.12); color: #3B82F6; }
  .kpi-icon.purple { background: rgba(139, 92, 246, 0.12); color: #8B5CF6; }
  .kpi-title {
    font-size: 12px;
    font-weight: 600;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    color: var(--inv-text-muted);
    margin-bottom: 2px;
  }
  .kpi-value {
    font-size: 20px;
    font-weight: 700;
    color: var(--inv-text-dark);
    line-height: 1.2;
  }

  /* Search & Filter Bar */
  .filter-bar {
    background: #ffffff;
    border-radius: 12px;
    padding: 14px 18px;
    border: 1px solid var(--inv-border);
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.02);
  }
  .search-box-custom {
    position: relative;
    max-width: 420px;
    width: 100%;
  }
  .search-box-custom input {
    width: 100%;
    padding: 10px 16px 10px 42px;
    border-radius: 8px;
    border: 1px solid #D1D5DB;
    font-size: 14px;
    outline: none;
    transition: all 0.2s;
  }
  .search-box-custom input:focus {
    border-color: var(--inv-accent);
    box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.15);
  }
  .search-box-custom .search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #9CA3AF;
    font-size: 16px;
    pointer-events: none;
  }
  .view-toggle-btn {
    border: 1px solid #D1D5DB;
    background: #F9FAFB;
    color: #4B5563;
    padding: 8px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 500;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .view-toggle-btn.active, .view-toggle-btn:hover {
    background: #0E1A30;
    color: #ffffff;
    border-color: #0E1A30;
  }

  /* Invoice Card Grid Layout */
  .invoice-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 20px;
  }
  @media (max-width: 768px) {
    .invoice-grid {
      grid-template-columns: 1fr;
    }
  }

  .invoice-card {
    background: #ffffff;
    border-radius: 14px;
    border: 1px solid #E5E7EB;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.04);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    position: relative;
  }
  .invoice-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 24px rgba(14, 26, 48, 0.08);
    border-color: #CBD5E1;
  }

  /* Card Header */
  .inv-card-head {
    padding: 16px 18px;
    background: #F8FAFC;
    border-bottom: 1px solid #E2E8F0;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }
  .inv-number-badge {
    font-family: 'Roboto Mono', monospace, sans-serif;
    font-weight: 700;
    font-size: 13px;
    background: #0E1A30;
    color: #ffffff;
    padding: 4px 10px;
    border-radius: 6px;
    letter-spacing: 0.5px;
  }
  .inv-amount-badge {
    font-size: 15px;
    font-weight: 800;
    color: #059669;
    background: #ECFDF5;
    border: 1px solid #A7F3D0;
    padding: 4px 10px;
    border-radius: 6px;
  }

  /* Card Body */
  .inv-card-body {
    padding: 18px;
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 12px;
  }
  .inv-party-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
  }
  .party-avatar {
    width: 40px;
    height: 40px;
    border-radius: 10px;
    background: linear-gradient(135deg, #F97316 0%, #EA580C 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(249, 115, 22, 0.25);
  }
  .party-details {
    flex: 1;
    min-width: 0;
  }
  .party-name {
    font-size: 15px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 2px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  .party-date {
    font-size: 12px;
    color: #64748B;
    display: flex;
    align-items: center;
    gap: 4px;
  }

  /* Metrics Summary Bar inside Card */
  .inv-stats-strip {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 8px;
    background: #F1F5F9;
    padding: 10px 14px;
    border-radius: 8px;
  }
  .stat-item {
    display: flex;
    flex-direction: column;
  }
  .stat-label {
    font-size: 11px;
    color: #64748B;
    text-transform: uppercase;
    font-weight: 600;
  }
  .stat-value {
    font-size: 13px;
    font-weight: 700;
    color: #0F172A;
  }

  /* Logistics tag */
  .logistics-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 12px;
  }
  .logistics-pill {
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    padding: 3px 8px;
    border-radius: 6px;
    color: #475569;
    display: inline-flex;
    align-items: center;
    gap: 5px;
  }

  /* Products Preview Box */
  .products-preview-box {
    border-top: 1px dashed #E2E8F0;
    padding-top: 10px;
    margin-top: 2px;
  }
  .products-preview-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: #94A3B8;
    margin-bottom: 6px;
  }
  .product-tag-list {
    display: flex;
    flex-direction: column;
    gap: 4px;
  }
  .product-tag-row {
    font-size: 12px;
    color: #334155;
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #F8FAFC;
    padding: 4px 8px;
    border-radius: 6px;
  }
  .product-tag-name {
    font-weight: 500;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 65%;
  }
  .product-tag-qty {
    font-weight: 700;
    color: #0E1A30;
    font-size: 11px;
    background: #E2E8F0;
    padding: 2px 6px;
    border-radius: 4px;
  }

  /* Card Action Footer */
  .inv-card-footer {
    padding: 12px 18px;
    background: #FFFFFF;
    border-top: 1px solid #F1F5F9;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .action-btn-group {
    display: flex;
    align-items: center;
    gap: 6px;
    width: 100%;
  }
  .btn-action-custom {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    padding: 7px 10px;
    border-radius: 7px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.15s ease;
  }
  .btn-view-card {
    background: #EFF6FF;
    color: #2563EB;
    border: 1px solid #BFDBFE;
  }
  .btn-view-card:hover {
    background: #2563EB;
    color: #FFFFFF;
  }
  .btn-edit-card {
    background: #FFF7ED;
    color: #EA580C;
    border: 1px solid #FED7AA;
  }
  .btn-edit-card:hover {
    background: #EA580C;
    color: #FFFFFF;
  }
  .btn-delete-card {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
  }
  .btn-delete-card:hover {
    background: #DC2626;
    color: #FFFFFF;
  }
  .btn-print-card {
    background: #F8FAFC;
    color: #475569;
    border: 1px solid #CBD5E1;
    padding: 7px 10px;
  }
  .btn-print-card:hover {
    background: #0E1A30;
    color: #FFFFFF;
  }

  /* Empty state */
  .empty-invoices-state {
    text-align: center;
    padding: 60px 20px;
    background: #ffffff;
    border-radius: 12px;
    border: 1px dashed #CBD5E1;
    grid-column: 1 / -1;
  }

  /* Invoice Modal Styles */
  .modal-invoice-header {
    background: #0E1A30;
    color: #ffffff;
    border-top-left-radius: calc(0.3rem - 1px);
    border-top-right-radius: calc(0.3rem - 1px);
  }
  .modal-invoice-header .btn-close {
    filter: invert(1) grayscale(100%) brightness(200%);
  }
  .inv-detail-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 12px;
    background: #F8FAFC;
    border: 1px solid #E2E8F0;
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 18px;
  }
  .inv-detail-cell .label {
    font-size: 11px;
    text-transform: uppercase;
    font-weight: 700;
    color: #64748B;
    margin-bottom: 2px;
  }
  .inv-detail-cell .val {
    font-size: 13px;
    font-weight: 600;
    color: #0F172A;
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

  <!-- Header & Action -->
  <div class="page-header d-flex align-items-center justify-content-between flex-wrap gap-2 mb-4">
    <div class="page-title">
      <h4 class="fw-bold mb-1" style="color: #0E1A30;">Purchase Invoices</h4>
      <h6 class="text-muted">Manage supplier bills, incoming materials, and stock entries</h6>
    </div>
    <div class="page-btn d-flex gap-2">
      <a href="../purchases/purchase_entry.php" class="btn btn-added" style="background: linear-gradient(135deg, #F97316 0%, #EA580C 100%); color: #fff; border:none; padding: 10px 18px; border-radius: 8px; font-weight: 600;">
        <img src="<?= $assets_path ?>img/icons/plus.svg" alt="img" class="me-2"> New Purchase Entry
      </a>
    </div>
  </div>

  <!-- KPI Summary Banner -->
  <div class="row g-3 mb-4">
    <div class="col-xl-3 col-sm-6 col-12">
      <div class="kpi-card">
        <div class="kpi-icon orange">
          <i class="fas fa-file-invoice"></i>
        </div>
        <div>
          <div class="kpi-title">Total Invoices</div>
          <div class="kpi-value" id="kpi-total-invoices"><?= number_format($totalInvoices) ?></div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
      <div class="kpi-card">
        <div class="kpi-icon green">
          <i class="fas fa-rupee-sign"></i>
        </div>
        <div>
          <div class="kpi-title">Total Purchases</div>
          <div class="kpi-value text-success" id="kpi-total-value">₹<?= number_format($totalValue, 2) ?></div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
      <div class="kpi-card">
        <div class="kpi-icon blue">
          <i class="fas fa-boxes"></i>
        </div>
        <div>
          <div class="kpi-title">Total Units In</div>
          <div class="kpi-value" id="kpi-total-qty"><?= number_format($totalQty) ?> pcs</div>
        </div>
      </div>
    </div>
    <div class="col-xl-3 col-sm-6 col-12">
      <div class="kpi-card">
        <div class="kpi-icon purple">
          <i class="fas fa-weight-hanging"></i>
        </div>
        <div>
          <div class="kpi-title">Total Weight</div>
          <div class="kpi-value" id="kpi-total-weight"><?= number_format($totalWeight, 2) ?> kg</div>
        </div>
      </div>
    </div>
  </div>

  <!-- Search & View Switcher Bar -->
  <div class="filter-bar d-flex align-items-center justify-content-between flex-wrap gap-3">
    <div class="search-box-custom">
      <i class="fas fa-search search-icon"></i>
      <input type="text" id="invoiceSearchInput" placeholder="Search by Invoice No, Supplier, Product, Vehicle...">
    </div>
    <div class="d-flex align-items-center gap-2">
      <button type="button" class="view-toggle-btn active" id="btnViewCards" onclick="switchView('cards')">
        <i class="fas fa-th-large me-1"></i> Card View
      </button>
      <button type="button" class="view-toggle-btn" id="btnViewTable" onclick="switchView('table')">
        <i class="fas fa-table me-1"></i> Table View
      </button>
      <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()" title="Print List" style="padding: 8px 12px; border-radius: 8px;">
        <i class="fas fa-print"></i>
      </button>
    </div>
  </div>

  <!-- VIEW 1: CARD GRID VIEW (Default) -->
  <div id="cardsViewContainer" class="invoice-grid">
    <?php if (empty($invoices)): ?>
      <div class="empty-invoices-state">
        <img src="<?= $assets_path ?>img/icons/empty.svg" alt="Empty" style="width: 64px; opacity: 0.5;" class="mb-3">
        <h5 class="text-dark fw-bold">No Purchase Invoices Found</h5>
        <p class="text-muted mb-3">Get started by creating your first purchase invoice entry.</p>
        <a href="../purchases/purchase_entry.php" class="btn btn-primary btn-sm">
          + Add Purchase Invoice
        </a>
      </div>
    <?php else: ?>
      <?php foreach ($invoices as $inv): 
        $invJson = htmlspecialchars(json_encode($inv), ENT_QUOTES, 'UTF-8');
        $initials = strtoupper(substr(trim($inv['party_name']), 0, 2));
        $formattedDate = !empty($inv['invoice_date']) ? date('d M Y', strtotime($inv['invoice_date'])) : 'N/A';
        $formattedTotal = number_format((float)$inv['calc_total'], 2);
        $itemCount = count($inv['items']);
      ?>
      <div class="invoice-card" id="invoice-card-<?= $inv['id'] ?>" 
           data-search="<?= htmlspecialchars(strtolower($inv['invoice_no'] . ' ' . $inv['party_name'] . ' ' . $inv['vehicle_no'] . ' ' . $inv['driver_name'] . ' ' . implode(' ', array_column($inv['items'], 'product_name')))) ?>"
           data-amount="<?= (float)$inv['calc_total'] ?>"
           data-qty="<?= (float)$inv['total_qty'] ?>"
           data-weight="<?= (float)$inv['total_weight'] ?>">
        
        <!-- Header -->
        <div class="inv-card-head">
          <span class="inv-number-badge"><?= htmlspecialchars($inv['invoice_no']) ?></span>
          <span class="inv-amount-badge">₹<?= $formattedTotal ?></span>
        </div>

        <!-- Body -->
        <div class="inv-card-body">
          <div class="inv-party-row">
            <div class="party-avatar"><?= $initials ?: 'SP' ?></div>
            <div class="party-details">
              <div class="party-name" title="<?= htmlspecialchars($inv['party_name']) ?>">
                <?= htmlspecialchars($inv['party_name']) ?>
              </div>
              <div class="party-date">
                <i class="far fa-calendar-alt" style="font-size: 11px;"></i> <?= $formattedDate ?>
              </div>
            </div>
          </div>

          <!-- Summary Strip -->
          <div class="inv-stats-strip">
            <div class="stat-item">
              <span class="stat-label">Total Qty</span>
              <span class="stat-value"><?= number_format($inv['total_qty']) ?> pcs</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Total Weight</span>
              <span class="stat-value"><?= number_format($inv['total_weight'], 2) ?> kg</span>
            </div>
          </div>

          <!-- Logistics details -->
          <div class="logistics-pills">
            <span class="logistics-pill" title="Vehicle No">
              <i class="fas fa-truck" style="font-size: 11px; color:#F97316;"></i>
              <?= htmlspecialchars($inv['vehicle_no'] !== '-' ? $inv['vehicle_no'] : 'No Vehicle') ?>
            </span>
            <span class="logistics-pill" title="Driver Name">
              <i class="fas fa-user" style="font-size: 11px; color:#3B82F6;"></i>
              <?= htmlspecialchars($inv['driver_name'] !== '-' ? $inv['driver_name'] : 'No Driver') ?>
            </span>
          </div>

          <!-- Product Preview -->
          <div class="products-preview-box">
            <div class="products-preview-title">Material Items (<?= $itemCount ?>)</div>
            <div class="product-tag-list">
              <?php 
              $previewItems = array_slice($inv['items'], 0, 2);
              foreach ($previewItems as $item): ?>
                <div class="product-tag-row">
                  <span class="product-tag-name" title="<?= htmlspecialchars($item['product_name']) ?>">
                    <?= htmlspecialchars($item['product_name']) ?>
                  </span>
                  <span class="product-tag-qty"><?= (float)$item['quantity'] ?> <?= htmlspecialchars($item['mode'] === 'per_meter' ? 'm' : ($item['mode'] === 'per_kg' ? 'kg' : 'pcs')) ?></span>
                </div>
              <?php endforeach; ?>
              <?php if ($itemCount > 2): ?>
                <div class="text-muted" style="font-size: 11px; font-style: italic; padding-left: 4px;">
                  + <?= ($itemCount - 2) ?> more item(s)...
                </div>
              <?php endif; ?>
              <?php if ($itemCount === 0): ?>
                <div class="text-muted" style="font-size: 11px; font-style: italic; padding-left: 4px;">
                  General Materials
                </div>
              <?php endif; ?>
            </div>
          </div>
        </div>

        <!-- Actions Footer -->
        <div class="inv-card-footer">
          <div class="action-btn-group">
            <!-- View Button -->
            <button type="button" class="btn-action-custom btn-view-card" onclick="openInvoiceModal(<?= $inv['id'] ?>)" title="View Invoice Breakdown">
              <i class="fas fa-eye"></i> View
            </button>

            <?php if ($role === 'admin'): ?>
            <!-- Edit Button -->
            <a href="../purchases/updatepurchase.php?id=<?= $inv['id'] ?>" class="btn-action-custom btn-edit-card" title="Edit Invoice">
              <i class="fas fa-edit"></i> Edit
            </a>

            <!-- Delete Button -->
            <button type="button" class="btn-action-custom btn-delete-card" onclick="confirmDeleteInvoice(<?= $inv['id'] ?>, '<?= htmlspecialchars($inv['invoice_no'], ENT_QUOTES) ?>')" title="Delete Invoice">
              <i class="fas fa-trash-alt"></i> Delete
            </button>
            <?php endif; ?>

            <!-- Print PDF Button -->
            <a href="../purchases/print_invoice.php?id=<?= $inv['id'] ?>" target="_blank" class="btn-action-custom btn-print-card" title="Print Invoice PDF">
              <i class="fas fa-print"></i> Print
            </a>
          </div>
        </div>

      </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>

  <!-- VIEW 2: TABLE VIEW (Optional Toggle) -->
  <div id="tableViewContainer" class="card" style="display: none;">
    <div class="card-body">
      <div class="table-responsive">
        <table class="table table-hover align-middle datanew" id="invoicesDataTable">
          <thead class="table-light">
            <tr>
              <th>Invoice No</th>
              <th>Supplier / Party</th>
              <th>Invoice Date</th>
              <th>Items</th>
              <th>Total Qty</th>
              <th>Total Weight</th>
              <th>Grand Total</th>
              <th>Vehicle No</th>
              <th>Driver Name</th>
              <th class="text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($invoices as $inv): 
              $formattedDate = !empty($inv['invoice_date']) ? date('d M Y', strtotime($inv['invoice_date'])) : '-';
              $formattedTotal = number_format((float)$inv['calc_total'], 2);
              $itemNames = array_map(function($it) { return $it['product_name']; }, $inv['items']);
              $itemSummary = !empty($itemNames) ? implode(', ', array_slice($itemNames, 0, 2)) : 'General Materials';
              if (count($itemNames) > 2) $itemSummary .= ' +' . (count($itemNames) - 2) . ' more';
            ?>
            <tr id="table-row-<?= $inv['id'] ?>">
              <td><span class="badge bg-dark text-white font-monospace"><?= htmlspecialchars($inv['invoice_no']) ?></span></td>
              <td><strong><?= htmlspecialchars($inv['party_name']) ?></strong></td>
              <td><?= $formattedDate ?></td>
              <td><small class="text-muted" title="<?= htmlspecialchars(implode(', ', $itemNames)) ?>"><?= htmlspecialchars($itemSummary) ?></small></td>
              <td><span class="badge bg-info text-dark"><?= number_format($inv['total_qty']) ?></span></td>
              <td><?= number_format($inv['total_weight'], 2) ?> kg</td>
              <td><strong class="text-success">₹<?= $formattedTotal ?></strong></td>
              <td><?= htmlspecialchars($inv['vehicle_no']) ?></td>
              <td><?= htmlspecialchars($inv['driver_name']) ?></td>
              <td class="text-center">
                <div class="d-inline-flex gap-1">
                  <button type="button" class="btn btn-sm btn-outline-primary" onclick="openInvoiceModal(<?= $inv['id'] ?>)" title="View Details">
                    <i class="fas fa-eye"></i>
                  </button>
                  <?php if ($role === 'admin'): ?>
                  <a href="../purchases/updatepurchase.php?id=<?= $inv['id'] ?>" class="btn btn-sm btn-outline-warning" title="Edit">
                    <i class="fas fa-edit"></i>
                  </a>
                  <button type="button" class="btn btn-sm btn-outline-danger" onclick="confirmDeleteInvoice(<?= $inv['id'] ?>, '<?= htmlspecialchars($inv['invoice_no'], ENT_QUOTES) ?>')" title="Delete">
                    <i class="fas fa-trash-alt"></i>
                  </button>
                  <?php endif; ?>
                  <a href="../purchases/print_invoice.php?id=<?= $inv['id'] ?>" target="_blank" class="btn btn-sm btn-outline-secondary" title="Print PDF">
                    <i class="fas fa-print"></i>
                  </a>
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

<!-- ================= INVOICE VIEW DETAIL MODAL ================= -->
<div class="modal fade" id="invoiceDetailModal" tabindex="-1" aria-labelledby="invoiceDetailModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content border-0 shadow-lg">
      <div class="modal-header modal-invoice-header py-3 px-4">
        <div class="d-flex align-items-center gap-2">
          <i class="fas fa-file-invoice fs-4 text-warning"></i>
          <div>
            <h5 class="modal-title text-white fw-bold mb-0" id="modalInvoiceNo">Invoice Details</h5>
            <small class="text-light opacity-75" id="modalPartyName">-</small>
          </div>
        </div>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>

      <div class="modal-body p-4">
        <!-- Invoice Metadata Grid -->
        <div class="inv-detail-grid">
          <div class="inv-detail-cell">
            <div class="label">Invoice Date</div>
            <div class="val" id="modalDate">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Supplier / Party</div>
            <div class="val" id="modalParty">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Vehicle No</div>
            <div class="val" id="modalVehicle">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Driver Name</div>
            <div class="val" id="modalDriver">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Driver Contact</div>
            <div class="val" id="modalContact">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Delivery Notes</div>
            <div class="val" id="modalDelivery">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Payment Terms</div>
            <div class="val" id="modalPaymentTerms">-</div>
          </div>
          <div class="inv-detail-cell">
            <div class="label">Due Date</div>
            <div class="val" id="modalDueDate">-</div>
          </div>
        </div>

        <!-- Items Table -->
        <h6 class="fw-bold mb-2 text-dark">Purchased Items Breakdown</h6>
        <div class="table-responsive mb-3">
          <table class="table table-bordered table-sm align-middle" id="modalItemsTable">
            <thead class="table-light">
              <tr>
                <th>#</th>
                <th>Product Description</th>
                <th class="text-center">Mode</th>
                <th class="text-center">Qty</th>
                <th class="text-center">Weight</th>
                <th class="text-end">Unit Rate (₹)</th>
                <th class="text-end">Total (₹)</th>
              </tr>
            </thead>
            <tbody id="modalItemsTbody">
              <!-- Rendered dynamically -->
            </tbody>
          </table>
        </div>

        <!-- Grand Total Summary Box -->
        <div class="d-flex justify-content-end">
          <div style="min-width: 260px;" class="p-3 bg-light rounded border">
            <div class="d-flex justify-content-between mb-1" style="font-size: 13px;">
              <span class="text-muted">Total Quantity:</span>
              <strong id="modalSummaryQty">0 pcs</strong>
            </div>
            <div class="d-flex justify-content-between mb-1" style="font-size: 13px;">
              <span class="text-muted">Total Weight:</span>
              <strong id="modalSummaryWeight">0.00 kg</strong>
            </div>
            <div class="d-flex justify-content-between mb-1" style="font-size: 13px;">
              <span class="text-muted">Tax Rate:</span>
              <strong id="modalTaxRate">-</strong>
            </div>
            <div class="d-flex justify-content-between mb-1" style="font-size: 13px;">
              <span class="text-muted">Discount:</span>
              <strong id="modalDiscount">₹0.00</strong>
            </div>
            <hr class="my-2">
            <div class="d-flex justify-content-between align-items-center">
              <span class="fw-bold text-dark fs-6">Grand Total:</span>
              <span class="fw-bold text-success fs-5" id="modalSummaryGrandTotal">₹0.00</span>
            </div>
          </div>
        </div>

      </div>

      <div class="modal-footer bg-light px-4 py-3">
        <a href="#" id="modalPrintBtn" target="_blank" class="btn btn-outline-secondary">
          <i class="fas fa-print me-1"></i> Print Invoice PDF
        </a>
        <a href="#" id="modalEditBtn" class="btn btn-primary" style="background:#F97316; border-color:#F97316;">
          <i class="fas fa-edit me-1"></i> Edit Invoice
        </a>
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
      </div>

    </div>
  </div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>

<script>
// Store invoice dataset in JavaScript for instant modal & live search
const invoicesData = <?= json_encode($invoices) ?>;

// View Switcher (Cards vs Table)
function switchView(mode) {
  const cardsContainer = document.getElementById('cardsViewContainer');
  const tableContainer = document.getElementById('tableViewContainer');
  const btnCards = document.getElementById('btnViewCards');
  const btnTable = document.getElementById('btnViewTable');

  if (mode === 'cards') {
    cardsContainer.style.display = 'grid';
    tableContainer.style.display = 'none';
    btnCards.classList.add('active');
    btnTable.classList.remove('active');
  } else {
    cardsContainer.style.display = 'none';
    tableContainer.style.display = 'block';
    btnCards.classList.remove('active');
    btnTable.classList.add('active');
  }
}

// Live Search Filter for Cards
document.getElementById('invoiceSearchInput').addEventListener('input', function() {
  const query = this.value.toLowerCase().trim();
  const cards = document.querySelectorAll('.invoice-card');
  let visibleCount = 0;

  cards.forEach(card => {
    const searchData = card.getAttribute('data-search') || '';
    if (searchData.includes(query)) {
      card.style.display = 'flex';
      visibleCount++;
    } else {
      card.style.display = 'none';
    }
  });

  // Also filter DataTable if active
  if ($.fn.DataTable && $.fn.DataTable.isDataTable('#invoicesDataTable')) {
    $('#invoicesDataTable').DataTable().search(query).draw();
  }
});

// Open Invoice View Modal
function openInvoiceModal(invoiceId) {
  const inv = invoicesData[invoiceId];
  if (!inv) return;

  document.getElementById('modalInvoiceNo').textContent = 'Invoice #' + (inv.invoice_no || 'PINV-' + inv.id);
  document.getElementById('modalPartyName').textContent = inv.party_name || 'Supplier';
  document.getElementById('modalParty').textContent = inv.party_name || '-';
  document.getElementById('modalDate').textContent = inv.invoice_date || '-';
  document.getElementById('modalVehicle').textContent = inv.vehicle_no || '-';
  document.getElementById('modalDriver').textContent = inv.driver_name || '-';
  document.getElementById('modalContact').textContent = inv.driver_contact || '-';
  document.getElementById('modalDelivery').textContent = inv.delivery_details || '-';
  document.getElementById('modalPaymentTerms').textContent = (inv.payment_terms && inv.payment_terms !== '-') ? inv.payment_terms : '-';
  document.getElementById('modalDueDate').textContent = inv.due_date || '-';

  // Items table
  const tbody = document.getElementById('modalItemsTbody');
  tbody.innerHTML = '';

  let totalQty = 0;
  let totalWeight = 0;
  let totalAmount = 0;

  if (inv.items && inv.items.length > 0) {
    inv.items.forEach((item, index) => {
      const q = parseFloat(item.quantity) || 0;
      const w = parseFloat(item.weight) || 0;
      const r = parseFloat(item.rate) || 0;
      const a = parseFloat(item.amount) || (q * r);

      totalQty += q;
      totalWeight += w;
      totalAmount += a;

      const tr = document.createElement('tr');
      tr.innerHTML = `
        <td>${index + 1}</td>
        <td><strong>${escapeHtml(item.product_name || 'Material Item')}</strong> ${item.additional_info ? '<br><small class="text-muted">' + escapeHtml(item.additional_info) + '</small>' : ''}</td>
        <td class="text-center"><span class="badge bg-light text-dark">${escapeHtml(item.mode || 'per_piece')}</span></td>
        <td class="text-center font-weight-bold">${q}</td>
        <td class="text-center">${w.toFixed(2)} kg</td>
        <td class="text-end">₹${r.toFixed(2)}</td>
        <td class="text-end fw-bold text-success">₹${a.toFixed(2)}</td>
      `;
      tbody.appendChild(tr);
    });
  } else {
    tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted py-3">No individual items recorded for this invoice.</td></tr>';
    totalAmount = parseFloat(inv.grand_total || inv.total_amount || 0);
  }

  const grandFinal = parseFloat(inv.grand_total || inv.calc_total || totalAmount);
  document.getElementById('modalSummaryQty').textContent = totalQty + ' pcs';
  document.getElementById('modalSummaryWeight').textContent = totalWeight.toFixed(2) + ' kg';

  const taxRate = parseFloat(inv.tax_rate) || 0;
  const discountAmt = parseFloat(inv.discount) || 0;
  document.getElementById('modalTaxRate').textContent = taxRate > 0 ? taxRate + '%' : '-';
  document.getElementById('modalDiscount').textContent = '₹' + discountAmt.toFixed(2);

  document.getElementById('modalSummaryGrandTotal').textContent = '₹' + grandFinal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  document.getElementById('modalEditBtn').href = '../purchases/updatepurchase.php?id=' + inv.id;
  document.getElementById('modalPrintBtn').href = '../purchases/print_invoice.php?id=' + inv.id;

  const modal = new bootstrap.Modal(document.getElementById('invoiceDetailModal'));
  modal.show();
}

// Delete Invoice with Confirmation
function confirmDeleteInvoice(invoiceId, invoiceNo) {
  const confirmFn = () => {
    fetch('../../api/delete_purchase.php?id=' + invoiceId + '&ajax=1', {
      method: 'GET',
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(response => response.json())
    .then(data => {
      if (data.status === 'success') {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Deleted!',
            text: data.message || 'Invoice deleted successfully.',
            timer: 1500,
            showConfirmButton: false
          });
        } else {
          alert('Invoice deleted successfully.');
        }

        // Animate card removal
        const card = document.getElementById('invoice-card-' + invoiceId);
        if (card) {
          card.style.transition = 'all 0.4s ease';
          card.style.opacity = '0';
          card.style.transform = 'scale(0.9)';
          setTimeout(() => card.remove(), 400);
        }

        // Remove table row
        const row = document.getElementById('table-row-' + invoiceId);
        if (row) row.remove();

        // Update KPI metrics
        if (invoicesData[invoiceId]) {
          delete invoicesData[invoiceId];
          recalculateKPIs();
        }
      } else {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: data.message || 'Could not delete invoice.'
          });
        } else {
          alert(data.message || 'Could not delete invoice.');
        }
      }
    })
    .catch(err => {
      console.error(err);
      alert('An error occurred while deleting the invoice.');
    });
  };

  if (typeof Swal !== 'undefined') {
    Swal.fire({
      title: 'Delete Invoice?',
      html: `Are you sure you want to delete invoice <strong>${escapeHtml(invoiceNo)}</strong>?<br><small class="text-danger">This will permanently remove the invoice and linked purchase items.</small>`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#DC2626',
      cancelButtonColor: '#6B7280',
      confirmButtonText: 'Yes, Delete',
      cancelButtonText: 'Cancel'
    }).then((result) => {
      if (result.isConfirmed) {
        confirmFn();
      }
    });
  } else {
    if (confirm(`Are you sure you want to delete invoice "${invoiceNo}"?`)) {
      confirmFn();
    }
  }
}

// Recalculate KPIs after removal
function recalculateKPIs() {
  let count = 0;
  let val = 0;
  let qty = 0;
  let weight = 0;

  Object.values(invoicesData).forEach(inv => {
    count++;
    val += parseFloat(inv.calc_total || 0);
    qty += parseFloat(inv.total_qty || 0);
    weight += parseFloat(inv.total_weight || 0);
  });

  document.getElementById('kpi-total-invoices').textContent = count.toLocaleString();
  document.getElementById('kpi-total-value').textContent = '₹' + val.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  document.getElementById('kpi-total-qty').textContent = qty.toLocaleString() + ' pcs';
  document.getElementById('kpi-total-weight').textContent = weight.toFixed(2) + ' kg';
}

function escapeHtml(text) {
  if (!text) return '';
  return text.toString()
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}
</script>
</body>
</html>