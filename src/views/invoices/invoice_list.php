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

// Fetch all invoices with customer info and line item count
$sql = "SELECT
          i.id AS invoice_id,
          i.invoice_number,
          i.quotation_id,
          c.name AS client_name,
          c.company,
          c.contact_person,
          c.phone,
          c.address,
          i.payment_status,
          i.payment_method,
          i.invoice_date,
          i.due_date,
          i.created_at,
          COALESCE(i.grand_total, 0) AS grand_total,
          COALESCE(u.email, 'Admin') AS created_by_name,
          (SELECT COUNT(*) FROM sales_invoice_items sii WHERE sii.invoice_id = i.id) AS item_count
        FROM sales_invoices i
        LEFT JOIN customers c ON c.id = i.customer_id
        LEFT JOIN users u ON u.id = i.created_by
        WHERE i.status = 'active'
        ORDER BY i.id DESC";

$res = $conn->query($sql);
$invoices = [];
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $invoices[] = $row;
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
    --primary-green: #0f766e;
    --primary-orange: #f97316;
  }

  .view-switcher-btn {
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #64748b;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    cursor: pointer;
    transition: all 0.2s ease;
  }
  .view-switcher-btn.active {
    background: var(--primary-blue);
    color: #fff;
    border-color: var(--primary-blue);
    box-shadow: 0 2px 6px rgba(30, 90, 168, 0.25);
  }

  /* Grid Layout for Invoice Cards */
  .inv-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(360px, 1fr));
    gap: 20px;
    margin-top: 15px;
  }

  .inv-card {
    background: #fff;
    border: 1px solid var(--card-border);
    border-radius: 12px;
    padding: 20px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    position: relative;
    overflow: hidden;
  }
  .inv-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.08);
  }
  .inv-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 4px;
    height: 100%;
    background: #0ea5e9;
  }
  .inv-card.paid::before { background: #10b981; }
  .inv-card.unpaid::before { background: #f59e0b; }

  .inv-card-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 14px;
    padding-bottom: 12px;
    border-bottom: 1px solid #f1f5f9;
  }
  .inv-number-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    background: #f0fdf4;
    color: #166534;
    font-size: 13px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 6px;
    border: 1px solid #bbf7d0;
    text-decoration: none;
  }
  .inv-number-badge:hover {
    color: #14532d;
    background: #dcfce7;
  }

  .inv-status-pill {
    font-size: 11px;
    font-weight: 700;
    padding: 4px 10px;
    border-radius: 20px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
  }
  .status-paid {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
  }
  .status-unpaid {
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
  }
  .status-partial {
    background: #e0e7ff;
    color: #4338ca;
    border: 1px solid #c7d2fe;
  }

  .inv-customer-section {
    margin-bottom: 16px;
  }
  .inv-customer-name {
    font-size: 17px;
    font-weight: 700;
    color: #1e293b;
    margin-bottom: 4px;
    display: block;
    text-decoration: none;
  }
  .inv-customer-name:hover {
    color: var(--primary-blue);
  }
  .inv-customer-meta {
    font-size: 13px;
    color: #64748b;
    display: flex;
    flex-direction: column;
    gap: 3px;
  }
  .inv-customer-meta span {
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .inv-value-box {
    background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 14px;
    margin-bottom: 16px;
  }
  .inv-value-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 12px;
    color: #64748b;
    margin-bottom: 6px;
  }
  .inv-value-row:last-child {
    margin-bottom: 0;
  }
  .inv-grand-total {
    font-size: 20px;
    font-weight: 800;
    color: #0f766e;
  }

  .inv-card-actions {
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

  .invoice-table th { background: #f8fafc; color: #475569; font-weight: 700; font-size: 12px; text-transform: uppercase; border-bottom: 2px solid #e2e8f0; }
  .invoice-table td { vertical-align: middle; padding: 12px 14px; font-size: 13px; }
  .invoice-table tbody tr:hover { background-color: #f8fafc; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
  <div class="content">

    <!-- Top Breadcrumb & Actions -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-3">
      <div>
        <h4 style="font-weight: 800; color: #1e293b; margin: 0; font-size: 22px;">
          🧾 Sales Invoices
        </h4>
        <p class="text-muted" style="margin: 4px 0 0; font-size: 13px;">
          Manage, view, print and track your client invoices (<?= count($invoices) ?> total)
        </p>
      </div>
      <div>
        <a href="create_invoice.php" class="btn btn-primary" style="background: linear-gradient(135deg, #1E5AA8, #ED812F); border: none; border-radius: 8px; font-weight: 600; padding: 10px 18px; box-shadow: 0 4px 12px rgba(30, 90, 168, 0.25);">
          <i class="fas fa-plus me-1"></i> + Create Direct Invoice
        </a>
      </div>
    </div>

    <!-- Search & Filter Controls -->
    <div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
      <div class="card-body p-3">
        <div class="row g-2 align-items-center">
          <div class="col-md-6 col-12">
            <div class="input-group">
              <span class="input-group-text bg-white border-end-0" style="border-color: #cbd5e1;">
                <i class="fas fa-search text-muted"></i>
              </span>
              <input type="text" id="invSearchInput" class="form-control border-start-0" placeholder="Search by customer, company, phone or invoice #..." style="border-color: #cbd5e1; font-size: 13px;">
            </div>
          </div>
          <div class="col-md-3 col-6">
            <select id="statusFilter" class="form-select" style="border-color: #cbd5e1; font-size: 13px;">
              <option value="all">All Invoices (<?= count($invoices) ?>)</option>
              <option value="paid">Paid</option>
              <option value="unpaid">Unpaid</option>
              <option value="converted">Converted from Quotation</option>
            </select>
          </div>
          <div class="col-md-3 col-6 text-end">
            <div class="btn-group" role="group">
              <button type="button" class="view-switcher-btn active" id="btnCardsView" title="Card Grid View">
                <i class="fas fa-th-large"></i> Cards
              </button>
              <button type="button" class="view-switcher-btn" id="btnTableView" title="Dense Table View">
                <i class="fas fa-table"></i> Table
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <?php if (empty($invoices)): ?>
    <div class="text-center py-5" style="background: #fff; border-radius: 12px; border: 1px dashed #cbd5e1;">
      <i class="fas fa-file-invoice-dollar text-muted fa-3x mb-3"></i>
      <h5 style="color: #475569; font-weight: 700;">No invoices found</h5>
      <p class="text-muted" style="font-size: 13px;">Convert a quotation or create your first direct invoice.</p>
      <a href="create_invoice.php" class="btn btn-primary btn-sm mt-2" style="background: #1E5AA8; border: none; border-radius: 6px; padding: 8px 16px;">
        <i class="fas fa-plus me-1"></i> Create Direct Invoice
      </a>
    </div>
    <?php else: ?>

    <!-- 1. CARDS GRID VIEW -->
    <div class="inv-grid" id="cardsContainer">
      <?php foreach ($invoices as $inv):
        $invId = (int)$inv['invoice_id'];
        $invCode = htmlspecialchars($inv['invoice_number']);
        $clientName = htmlspecialchars($inv['client_name'] ?? 'Walk-in Customer');
        $company = htmlspecialchars($inv['company'] ?? '');
        $phone = htmlspecialchars($inv['phone'] ?? '');
        $contactPerson = htmlspecialchars($inv['contact_person'] ?? '');
        $paymentStatus = strtolower($inv['payment_status'] ?? 'unpaid');
        $grandTotal = (float)$inv['grand_total'];
        $itemCount = (int)($inv['item_count'] ?? 0);
        $invoiceDate = date('d M Y', strtotime($inv['invoice_date'] ?? $inv['created_at']));
        $dueDate = !empty($inv['due_date']) ? date('d M Y', strtotime($inv['due_date'])) : null;
        $createdByName = htmlspecialchars($inv['created_by_name'] ?? '');
        $isConverted = !empty($inv['quotation_id']);

        $searchData = strtolower($invCode . ' ' . $clientName . ' ' . $company . ' ' . $phone . ' ' . $contactPerson . ' ' . $paymentStatus . ' ' . $createdByName . ($isConverted ? ' converted' : ' direct'));
      ?>
      <div class="inv-card <?= $paymentStatus ?>" data-search="<?= htmlspecialchars($searchData) ?>" data-status="<?= $paymentStatus ?>" data-converted="<?= $isConverted ? '1' : '0' ?>">
        <div>
          <!-- Header -->
          <div class="inv-card-header">
            <div>
              <a href="invoice_view.php?id=<?= $invId ?>" class="inv-number-badge">
                <i class="fas fa-file-invoice-dollar"></i> <?= $invCode ?>
              </a>
              <?php if ($isConverted): ?>
                <span class="badge bg-light text-muted border ms-1" style="font-size: 10px;" title="Converted from Quotation QTN-<?= str_pad($inv['quotation_id'], 4, '0', STR_PAD_LEFT) ?>">
                  <i class="fas fa-link"></i> QTN-<?= str_pad($inv['quotation_id'], 4, '0', STR_PAD_LEFT) ?>
                </span>
              <?php endif; ?>
            </div>
            <span class="inv-status-pill status-<?= $paymentStatus ?>">
              <i class="fas <?= $paymentStatus === 'paid' ? 'fa-check-circle' : 'fa-hourglass-half' ?> me-1"></i>
              <?= ucfirst($paymentStatus) ?>
            </span>
          </div>

          <!-- Customer Info -->
          <div class="inv-customer-section">
            <a href="invoice_view.php?id=<?= $invId ?>" class="inv-customer-name">
              <?= $clientName ?>
            </a>
            <div class="inv-customer-meta">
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

          <!-- Value & Meta -->
          <div class="inv-value-box">
            <div class="inv-value-row">
              <span><i class="fas fa-box-open me-1 text-primary"></i> <strong><?= $itemCount ?></strong> <?= $itemCount === 1 ? 'line item' : 'line items' ?></span>
              <span><i class="far fa-calendar-alt me-1"></i> <?= $invoiceDate ?></span>
            </div>
            <?php if ($dueDate): ?>
            <div class="inv-value-row">
              <span><i class="far fa-clock me-1 text-warning"></i> Due Date:</span>
              <span class="text-dark font-weight-bold"><?= $dueDate ?></span>
            </div>
            <?php endif; ?>
            <div class="inv-value-row">
              <span><i class="fas fa-user-tie me-1"></i> Billed By:</span>
              <span class="text-dark font-weight-bold"><?= $createdByName ?></span>
            </div>
            <div class="inv-value-row mt-2 pt-2 border-top">
              <span style="font-weight: 600; color: #475569;">Invoice Total:</span>
              <span class="inv-grand-total">₹ <?= number_format($grandTotal, 2) ?></span>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="inv-card-actions">
          <a href="invoice_view.php?id=<?= $invId ?>" class="btn-view-full">
            <i class="fas fa-eye me-1"></i> View Invoice
          </a>
          <a href="invoice_print.php?id=<?= $invId ?>" target="_blank" class="icon-action-btn" title="Print Invoice / Tax Invoice">
            <i class="fas fa-print text-primary" style="font-size: 13px;"></i>
          </a>
          <?php if ($role === 'admin'): ?>
          <a href="invoice_delete.php?id=<?= $invId ?>" onclick="return confirm('Are you sure you want to delete invoice <?= $invCode ?>?')" class="icon-action-btn btn-del" title="Delete Invoice">
            <i class="fas fa-trash-alt text-danger" style="font-size: 13px;"></i>
          </a>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
    </div>

    <!-- 2. TABLE VIEW -->
    <div class="card mt-3 d-none" id="tableContainer" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden;">
      <div class="table-responsive">
        <table class="table invoice-table mb-0">
          <thead>
            <tr>
              <th style="padding-left: 20px;">Invoice #</th>
              <th>Customer</th>
              <th>Company</th>
              <th>Phone</th>
              <th>Date</th>
              <th>Items</th>
              <th>Payment Status</th>
              <th>Grand Total</th>
              <th style="text-align: right; padding-right: 20px;">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($invoices as $inv):
              $invId = (int)$inv['invoice_id'];
              $invCode = htmlspecialchars($inv['invoice_number']);
              $paymentStatus = strtolower($inv['payment_status'] ?? 'unpaid');
              $isConverted = !empty($inv['quotation_id']);
              $searchData = strtolower($invCode . ' ' . ($inv['client_name'] ?? '') . ' ' . ($inv['company'] ?? '') . ' ' . ($inv['phone'] ?? '') . ' ' . $paymentStatus . ($isConverted ? ' converted' : ' direct'));
            ?>
            <tr data-search="<?= htmlspecialchars($searchData) ?>" data-status="<?= $paymentStatus ?>" data-converted="<?= $isConverted ? '1' : '0' ?>">
              <td style="padding-left: 20px;">
                <a href="invoice_view.php?id=<?= $invId ?>" class="inv-number-badge">
                  <i class="fas fa-file-invoice-dollar"></i> <?= $invCode ?>
                </a>
              </td>
              <td>
                <a href="invoice_view.php?id=<?= $invId ?>" class="fw-bold text-dark text-decoration-none">
                  <?= htmlspecialchars($inv['client_name'] ?? 'Walk-in Customer') ?>
                </a>
              </td>
              <td><?= htmlspecialchars($inv['company'] ?? '-') ?></td>
              <td><?= htmlspecialchars($inv['phone'] ?? '-') ?></td>
              <td><?= date('d-m-Y', strtotime($inv['invoice_date'] ?? $inv['created_at'])) ?></td>
              <td><span class="badge bg-light text-dark border"><?= (int)($inv['item_count'] ?? 0) ?> items</span></td>
              <td>
                <span class="inv-status-pill status-<?= $paymentStatus ?>">
                  <?= ucfirst($paymentStatus) ?>
                </span>
              </td>
              <td><strong class="text-success" style="font-size: 15px;">₹ <?= number_format((float)$inv['grand_total'], 2) ?></strong></td>
              <td style="text-align: right; padding-right: 20px;">
                <div class="d-inline-flex gap-1">
                  <a href="invoice_view.php?id=<?= $invId ?>" class="icon-action-btn" title="View">
                    <i class="fas fa-eye text-primary"></i>
                  </a>
                  <a href="invoice_print.php?id=<?= $invId ?>" target="_blank" class="icon-action-btn" title="Print PDF">
                    <i class="fas fa-print text-primary"></i>
                  </a>
                  <?php if ($role === 'admin'): ?>
                  <a href="invoice_delete.php?id=<?= $invId ?>" onclick="return confirm('Are you sure you want to delete invoice <?= $invCode ?>?')" class="icon-action-btn btn-del" title="Delete">
                    <i class="fas fa-trash-alt text-danger"></i>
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

    <?php endif; ?>

  </div>
</div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>

<script>
$(document).ready(function() {
    // View Switcher (Cards vs Table)
    $('#btnCardsView').on('click', function() {
        $(this).addClass('active');
        $('#btnTableView').removeClass('active');
        $('#cardsContainer').removeClass('d-none');
        $('#tableContainer').addClass('d-none');
    });

    $('#btnTableView').on('click', function() {
        $(this).addClass('active');
        $('#btnCardsView').removeClass('active');
        $('#cardsContainer').addClass('d-none');
        $('#tableContainer').removeClass('d-none');
    });

    // Client-side instant live search & status filter
    function filterInvoices() {
        const query = $('#invSearchInput').val().toLowerCase().trim();
        const statusFilter = $('#statusFilter').val();

        $('.inv-card, #tableContainer tbody tr').each(function() {
            const searchData = $(this).data('search') || '';
            const status = $(this).data('status') || '';
            const isConverted = $(this).data('converted') == '1';

            let matchesSearch = (query === '' || searchData.indexOf(query) !== -1);
            let matchesStatus = true;

            if (statusFilter === 'converted') {
                matchesStatus = isConverted;
            } else if (statusFilter !== 'all') {
                matchesStatus = (status === statusFilter);
            }

            if (matchesSearch && matchesStatus) {
                $(this).show();
            } else {
                $(this).hide();
            }
        });
    }

    $('#invSearchInput').on('input', filterInvoices);
    $('#statusFilter').on('change', filterInvoices);
});
</script>
</body>
</html>
