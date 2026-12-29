<?php
include __DIR__ . '/../../config/db.php';

if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    header("Location: ../../login.php");
    exit;
}

$role = strtolower($_SESSION['user']['role'] ?? '');
if ($role !== 'admin') {
    echo "Unauthorized access. Only Admins can access this page.";
    exit;
}

$isUnlocked = !empty($_SESSION['purchase_approval_unlocked']);

// Fetch Pending Invoices
$pendingInvoices = [];
$historyInvoices = [];
$totalPendingAmount = 0;
$totalApprovedCount = 0;

if ($isUnlocked) {
    // 1. Pending Invoices
    $pQuery = "SELECT pi.*, 
               (SELECT COUNT(*) FROM purchase_items it WHERE it.purchase_invoice_id = pi.id OR it.invoice_id = pi.id) AS items_count,
               (SELECT SUM(it.quantity) FROM purchase_items it WHERE it.purchase_invoice_id = pi.id OR it.invoice_id = pi.id) AS total_qty
               FROM purchase_invoices pi 
               WHERE pi.approval_status = 'pending_approval' 
               ORDER BY pi.id DESC";
    $pRes = $conn->query($pQuery);
    if ($pRes) {
        while ($row = $pRes->fetch_assoc()) {
            $pendingInvoices[] = $row;
            $totalPendingAmount += (float)($row['grand_total'] ?? $row['total_amount'] ?? 0);
        }
    }

    // 2. History Invoices (approved or rejected)
    $hQuery = "SELECT pi.*, 
               (SELECT COUNT(*) FROM purchase_items it WHERE it.purchase_invoice_id = pi.id OR it.invoice_id = pi.id) AS items_count,
               (SELECT SUM(it.quantity) FROM purchase_items it WHERE it.purchase_invoice_id = pi.id OR it.invoice_id = pi.id) AS total_qty
               FROM purchase_invoices pi 
               WHERE pi.approval_status IN ('approved', 'rejected') 
               ORDER BY pi.id DESC LIMIT 50";
    $hRes = $conn->query($hQuery);
    if ($hRes) {
        while ($row = $hRes->fetch_assoc()) {
            $historyInvoices[] = $row;
            if ($row['approval_status'] === 'approved') {
                $totalApprovedCount++;
            }
        }
    }

    // Fetch warehouse locations & grids for editable review modal
    $warehouseLocations = [];
    $wlRes = $conn->query("SELECT location_code, row_name FROM warehouse_locations ORDER BY location_code ASC");
    if ($wlRes) {
        while ($wl = $wlRes->fetch_assoc()) {
            $warehouseLocations[] = $wl;
        }
    }

    $warehouseGridsMap = [];
    $wgRes = $conn->query("SELECT location_code, grid_code, capacity, used_units FROM warehouse_grids ORDER BY location_code ASC, id ASC");
    if ($wgRes) {
        while ($wg = $wgRes->fetch_assoc()) {
            $warehouseGridsMap[strtoupper($wg['location_code'])][] = $wg;
        }
    }

    // Helper: fetch items for any invoice
    function getInvoiceItems($conn, $invId) {
        $invId = (int)$invId;
        $items = [];
        $res = $conn->query("SELECT it.*, p.product_name, p.calculation_mode, COALESCE(p.bundle_rate, 0) AS product_bundle_rate, COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size, c.category_name AS category, s.subcategory_name AS subcategory 
                             FROM purchase_items it 
                             LEFT JOIN products p ON p.product_id = it.product_id 
                             LEFT JOIN categories c ON c.category_id = p.category_id
                             LEFT JOIN subcategories s ON s.subcategory_id = p.subcategory_id
                             WHERE it.purchase_invoice_id = $invId OR it.invoice_id = $invId");
        if ($res) {
            while ($r = $res->fetch_assoc()) {
                $items[] = $r;
            }
        }
        return $items;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<link rel="stylesheet" href="<?= $assets_path ?>css/custom.css">
<style>
    :root {
        --pa-primary: #1E5AA8;
        --pa-primary-light: #eff6ff;
        --pa-success: #10b981;
        --pa-warning: #f59e0b;
        --pa-danger: #ef4444;
        --pa-bg: #f8fafc;
        --pa-card: #ffffff;
        --pa-border: #e2e8f0;
        --pa-text: #0f172a;
        --pa-muted: #64748b;
    }

    .approval-wrapper {
        padding: 24px;
        max-width: 1380px;
        margin: 0 auto;
    }

    /* Lock Screen Styles */
    .pin-lock-container {
        min-height: 70vh;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .pin-card {
        background: #ffffff;
        border: 1px solid var(--pa-border);
        border-radius: 16px;
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.08), 0 8px 10px -6px rgba(0, 0, 0, 0.04);
        padding: 40px;
        width: 100%;
        max-width: 440px;
        text-align: center;
    }

    .pin-icon {
        width: 64px;
        height: 64px;
        background: linear-gradient(135deg, #1E5AA8 0%, #3b82f6 100%);
        color: #ffffff;
        border-radius: 50%;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        margin-bottom: 20px;
        box-shadow: 0 8px 16px rgba(30, 90, 168, 0.25);
    }

    .pin-inputs {
        display: flex;
        gap: 12px;
        justify-content: center;
        margin: 28px 0;
    }

    .pin-digit {
        width: 54px;
        height: 60px;
        border: 2px solid var(--pa-border);
        border-radius: 12px;
        text-align: center;
        font-size: 26px;
        font-weight: 700;
        color: var(--pa-primary);
        background: #f8fafc;
        transition: all 0.2s ease;
    }

    .pin-digit:focus {
        outline: none;
        border-color: var(--pa-primary);
        background: #ffffff;
        box-shadow: 0 0 0 4px rgba(30, 90, 168, 0.15);
    }

    .pin-btn {
        width: 100%;
        padding: 14px;
        background: var(--pa-primary);
        color: #ffffff;
        border: none;
        border-radius: 10px;
        font-size: 15px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s;
    }

    .pin-btn:hover {
        background: #174888;
        transform: translateY(-1px);
    }

    /* Dashboard Header */
    .approval-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 24px;
        flex-wrap: wrap;
        gap: 16px;
    }

    .approval-title h1 {
        font-size: 24px;
        font-weight: 700;
        color: var(--pa-text);
        margin: 0 0 4px 0;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .approval-title p {
        color: var(--pa-muted);
        margin: 0;
        font-size: 14px;
    }

    /* Metric Cards */
    .metrics-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
        gap: 20px;
        margin-bottom: 28px;
    }

    .metric-card {
        background: #ffffff;
        border: 1px solid var(--pa-border);
        border-radius: 12px;
        padding: 20px;
        display: flex;
        align-items: center;
        gap: 16px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }

    .metric-icon-wrap {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 22px;
    }

    .metric-val {
        font-size: 22px;
        font-weight: 700;
        color: var(--pa-text);
        line-height: 1.2;
    }

    .metric-lbl {
        font-size: 13px;
        color: var(--pa-muted);
        font-weight: 500;
    }

    /* Tabs */
    .approval-tabs {
        display: flex;
        gap: 8px;
        border-bottom: 2px solid var(--pa-border);
        margin-bottom: 24px;
    }

    .tab-btn {
        padding: 12px 20px;
        background: none;
        border: none;
        font-size: 14px;
        font-weight: 600;
        color: var(--pa-muted);
        cursor: pointer;
        position: relative;
        display: flex;
        align-items: center;
        gap: 8px;
        border-bottom: 2px solid transparent;
        margin-bottom: -2px;
        transition: all 0.2s;
    }

    .tab-btn.active {
        color: var(--pa-primary);
        border-bottom-color: var(--pa-primary);
    }

    .tab-badge {
        font-size: 11px;
        padding: 2px 8px;
        border-radius: 10px;
        background: #f1f5f9;
        color: #475569;
    }

    .tab-btn.active .tab-badge {
        background: var(--pa-primary);
        color: #ffffff;
    }

    /* Invoice List Cards */
    .invoice-card {
        background: #ffffff;
        border: 1px solid var(--pa-border);
        border-radius: 12px;
        margin-bottom: 16px;
        overflow: hidden;
        transition: all 0.2s;
        box-shadow: 0 2px 4px rgba(0,0,0,0.02);
    }

    .invoice-card:hover {
        border-color: #cbd5e1;
        box-shadow: 0 6px 12px rgba(0,0,0,0.04);
    }

    .invoice-card-header {
        padding: 18px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
        background: #ffffff;
    }

    .invoice-main-info {
        display: flex;
        align-items: center;
        gap: 16px;
    }

    .invoice-badge-icon {
        width: 44px;
        height: 44px;
        background: var(--pa-primary-light);
        color: var(--pa-primary);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 20px;
    }

    .invoice-title {
        font-size: 16px;
        font-weight: 700;
        color: var(--pa-text);
        margin: 0 0 4px 0;
    }

    .invoice-meta {
        font-size: 13px;
        color: var(--pa-muted);
        display: flex;
        gap: 14px;
        flex-wrap: wrap;
    }

    .invoice-meta span {
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }

    .invoice-amount-block {
        text-align: right;
    }

    .invoice-amount {
        font-size: 18px;
        font-weight: 700;
        color: var(--pa-text);
    }

    .invoice-actions {
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .btn-approve {
        background: #10b981;
        color: #ffffff;
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }

    .btn-approve:hover {
        background: #059669;
        transform: translateY(-1px);
    }

    .btn-reject {
        background: #fee2e2;
        color: #dc2626;
        border: 1px solid #fecaca;
        padding: 8px 14px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s;
    }

    .btn-reject:hover {
        background: #fecaca;
    }

    .btn-expand {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid var(--pa-border);
        padding: 8px 12px;
        border-radius: 8px;
        font-size: 13.5px;
        font-weight: 500;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }

    .btn-expand:hover {
        background: #e2e8f0;
    }

    .invoice-details-drawer {
        display: none;
        padding: 20px;
        background: #f8fafc;
        border-top: 1px solid var(--pa-border);
    }

    .invoice-details-drawer.open {
        display: block;
    }

    .items-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
        background: #ffffff;
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid var(--pa-border);
    }

    .items-table th {
        background: #f1f5f9;
        padding: 10px 14px;
        text-align: left;
        font-weight: 600;
        color: #475569;
        border-bottom: 1px solid var(--pa-border);
    }

    .items-table td {
        padding: 10px 14px;
        border-bottom: 1px solid #f1f5f9;
        color: var(--pa-text);
    }

    .items-table tr:last-child td {
        border-bottom: none;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 12px;
        font-weight: 600;
    }

    .status-pending { background: #fef3c7; color: #b45309; }
    .status-approved { background: #d1fae5; color: #047857; }
    .status-rejected { background: #fee2e2; color: #b91c1c; }

    .empty-state {
        text-align: center;
        padding: 60px 20px;
        background: #ffffff;
        border: 1px dashed var(--pa-border);
        border-radius: 12px;
        color: var(--pa-muted);
    }

    .empty-state-icon {
        font-size: 48px;
        margin-bottom: 12px;
    }
</style>

<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
    <!-- Top Header -->
    <?php include __DIR__ . '/../partials/header.php'; ?>

    <!-- Sidebar Navigation -->
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="page-wrapper">
        <div class="content">

            <?php if (!$isUnlocked): ?>
            <!-- ============================================== -->
            <!-- 4-DIGIT PIN LOCK SCREEN -->
            <!-- ============================================== -->
            <div class="pin-lock-container">
                <div class="pin-card">
                    <div class="pin-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <h2 style="font-size: 22px; font-weight: 700; color: var(--pa-text); margin: 0 0 8px 0;">
                        Admin Verification
                    </h2>
                    <p style="font-size: 14px; color: var(--pa-muted); margin: 0;">
                        Enter the 4-digit security PIN to access the <strong>Purchase Approvals</strong> console.
                    </p>

                    <form id="pinUnlockForm" onsubmit="handlePinSubmit(event)">
                        <div class="pin-inputs">
                            <input type="password" inputmode="numeric" maxlength="1" class="pin-digit" id="d1" autofocus autocomplete="off">
                            <input type="password" inputmode="numeric" maxlength="1" class="pin-digit" id="d2" autocomplete="off">
                            <input type="password" inputmode="numeric" maxlength="1" class="pin-digit" id="d3" autocomplete="off">
                            <input type="password" inputmode="numeric" maxlength="1" class="pin-digit" id="d4" autocomplete="off">
                        </div>

                        <div id="pinError" style="display:none; color: var(--pa-danger); font-size: 13px; font-weight: 600; margin-bottom: 16px;">
                            <i class="fas fa-exclamation-circle"></i> Incorrect PIN. Please try again.
                        </div>

                        <button type="submit" class="pin-btn" id="unlockBtn">
                            <i class="fas fa-lock-open me-2"></i> Unlock Approvals
                        </button>
                    </form>
                </div>
            </div>

            <?php else: ?>
            <!-- ============================================== -->
            <!-- UNLOCKED APPROVAL DASHBOARD -->
            <!-- ============================================== -->
            <div class="approval-wrapper">

                <!-- Header -->
                <div class="approval-header">
                    <div class="approval-title">
                        <h1>
                            <i class="fas fa-tasks text-primary"></i> Purchase Approvals
                        </h1>
                        <p>Verify supplier shipments, review line items, and commit approved stock to inventory.</p>
                    </div>
                    <div>
                        <button type="button" class="btn btn-outline-secondary" onclick="lockConsole()" title="Lock session">
                            <i class="fas fa-lock me-1"></i> Lock Console
                        </button>
                    </div>
                </div>

                <!-- Metrics -->
                <div class="metrics-row">
                    <div class="metric-card">
                        <div class="metric-icon-wrap" style="background: #fef3c7; color: #b45309;">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div>
                            <div class="metric-val"><?= count($pendingInvoices) ?></div>
                            <div class="metric-lbl">Awaiting Approval</div>
                        </div>
                    </div>
                    <div class="metric-card">
                        <div class="metric-icon-wrap" style="background: #d1fae5; color: #059669;">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div>
                            <div class="metric-val"><?= $totalApprovedCount ?></div>
                            <div class="metric-lbl">Recently Approved</div>
                        </div>
                    </div>
                </div>

                <!-- Tabs -->
                <div class="approval-tabs">
                    <button type="button" class="tab-btn active" id="tabBtnPending" onclick="switchTab('pending')">
                        <i class="fas fa-hourglass-half"></i> Pending Approvals
                        <span class="tab-badge"><?= count($pendingInvoices) ?></span>
                    </button>
                    <button type="button" class="tab-btn" id="tabBtnHistory" onclick="switchTab('history')">
                        <i class="fas fa-history"></i> Approval History
                        <span class="tab-badge"><?= count($historyInvoices) ?></span>
                    </button>
                </div>

                <!-- ================= TAB 1: PENDING ================= -->
                <div id="tabContentPending">
                    <?php if (empty($pendingInvoices)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">🎉</div>
                            <h3 style="font-size: 18px; font-weight: 700; color: var(--pa-text); margin-bottom: 6px;">All Caught Up!</h3>
                            <p style="margin: 0;">There are no purchase entries waiting for approval right now.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($pendingInvoices as $inv): 
                            $invId = (int)$inv['id'];
                            $items = getInvoiceItems($conn, $invId);
                            $invNum = htmlspecialchars($inv['invoice_number'] ?: $inv['invoice_no'] ?: ('INV-' . $invId));
                            $supplier = htmlspecialchars($inv['supplier_name'] ?: $inv['party_name'] ?: 'Unknown Supplier');
                            $date = htmlspecialchars($inv['invoice_date'] ?: $inv['created_at']);
                            $total = (float)($inv['grand_total'] ?: $inv['total_amount'] ?: 0);
                            $driver = htmlspecialchars($inv['driver_name'] ?: '—');
                            $vehicle = htmlspecialchars($inv['vehicle_no'] ?: '—');
                            $deliveryDetails = htmlspecialchars($inv['delivery_details'] ?: '');
                        ?>
                        <div class="invoice-card" id="invoiceCard-<?= $invId ?>">
                            <div class="invoice-card-header">
                                <div class="invoice-main-info">
                                    <div class="invoice-badge-icon">
                                        <i class="fas fa-file-invoice-dollar"></i>
                                    </div>
                                    <div>
                                        <div class="invoice-title">
                                            <?= $supplier ?> &middot; <span style="color:var(--pa-primary);"><?= $invNum ?></span>
                                            <span class="status-badge status-pending ms-2">Pending Approval</span>
                                        </div>
                                        <div class="invoice-meta">
                                            <span><i class="far fa-calendar-alt"></i> <?= $date ?></span>
                                            <span><i class="fas fa-boxes"></i> <?= count($items) ?> product(s)</span>
                                            <span><i class="fas fa-truck"></i> Vehicle: <?= $vehicle ?></span>
                                            <span><i class="fas fa-user"></i> Driver: <?= $driver ?></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="invoice-actions">
                                    <div class="invoice-amount-block me-3">
                                        <div class="invoice-amount">₹<?= number_format($total, 2) ?></div>
                                        <div style="font-size: 11px; color: var(--pa-muted);">Invoice Total</div>
                                    </div>
                                    <button type="button" class="btn-expand" onclick="toggleDetails(<?= $invId ?>)">
                                        <i class="fas fa-list-ul"></i> View Products
                                    </button>
                                    <button type="button" class="btn-approve" onclick="openApprovalReviewModal(<?= $invId ?>)">
                                        <i class="fas fa-edit"></i> Approve & Commit
                                    </button>
                                    <button type="button" class="btn-reject" onclick="rejectInvoice(<?= $invId ?>, '<?= $invNum ?>')">
                                        <i class="fas fa-times"></i> Reject
                                    </button>
                                </div>
                            </div>

                            <!-- Drawer -->
                            <div class="invoice-details-drawer" id="drawer-<?= $invId ?>">
                                <?php if ($deliveryDetails): ?>
                                    <div style="margin-bottom: 12px; font-size: 13px; color: var(--pa-muted);">
                                        <strong>Delivery Notes:</strong> <?= $deliveryDetails ?>
                                    </div>
                                <?php endif; ?>

                                <table class="items-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product Name</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Rate / Unit</th>
                                            <th>Total (₹)</th>
                                            <th>Target Warehouse Location</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $n = 1;
                                        foreach ($items as $it): 
                                            $info = !empty($it['additional_info']) ? json_decode($it['additional_info'], true) : [];
                                            $loc = is_array($info) ? ($info['storage_location'] ?? 'UNASSIGNED') : 'UNASSIGNED';
                                            $grid = is_array($info) ? ($info['storage_grid'] ?? '') : '';
                                            $lenLbl = is_array($info) ? trim((string)($info['length_label'] ?? '')) : '';
                                            $bdlM = is_array($info) ? (float)($info['bundle_meters'] ?? 0) : 0;
                                            $cost = (float)($it['total'] ?: $it['amount'] ?: 0);
                                        ?>
                                        <tr>
                                            <td><?= $n++ ?></td>
                                            <td>
                                                <strong><?= htmlspecialchars($it['product_name'] ?: ('Product #' . $it['product_id'])) ?></strong>
                                                <?php if ($lenLbl !== ''): ?> <span class="badge bg-info text-dark" style="font-size:11px;"><?= htmlspecialchars($lenLbl) ?></span><?php endif; ?>
                                                <?php if ($bdlM > 0): ?> <span class="badge bg-secondary" style="font-size:11px;"><?= $bdlM ?> m/bdl</span><?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($it['category'] ?: '—') ?></td>
                                            <td><span class="badge bg-light text-dark" style="font-size:12px;"><?= (float)$it['quantity'] ?></span></td>
                                            <td>₹<?= number_format((float)$it['rate'], 2) ?></td>
                                            <td><strong>₹<?= number_format($cost, 2) ?></strong></td>
                                            <td>
                                                <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:600; font-size:12px;">
                                                    <i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($loc) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- ================= TAB 2: HISTORY ================= -->
                <div id="tabContentHistory" style="display:none;">
                    <?php if (empty($historyInvoices)): ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">📋</div>
                            <h3 style="font-size: 18px; font-weight: 700; color: var(--pa-text); margin-bottom: 6px;">No Approval History Yet</h3>
                            <p style="margin: 0;">Invoices approved or rejected will show up here.</p>
                        </div>
                    <?php else: ?>
                        <?php foreach ($historyInvoices as $hInv): 
                            $hId = (int)$hInv['id'];
                            $hItems = getInvoiceItems($conn, $hId);
                            $hNum = htmlspecialchars($hInv['invoice_number'] ?: $hInv['invoice_no'] ?: ('INV-' . $hId));
                            $hSupplier = htmlspecialchars($hInv['supplier_name'] ?: $hInv['party_name'] ?: 'Unknown Supplier');
                            $hDate = htmlspecialchars($hInv['invoice_date'] ?: $hInv['created_at']);
                            $hTotal = (float)($hInv['grand_total'] ?: $hInv['total_amount'] ?: 0);
                            $isApproved = ($hInv['approval_status'] === 'approved');
                        ?>
                        <div class="invoice-card">
                            <div class="invoice-card-header">
                                <div class="invoice-main-info">
                                    <div class="invoice-badge-icon" style="<?= $isApproved ? 'background:#d1fae5; color:#059669;' : 'background:#fee2e2; color:#dc2626;' ?>">
                                        <i class="fas <?= $isApproved ? 'fa-check-double' : 'fa-times-circle' ?>"></i>
                                    </div>
                                    <div>
                                        <div class="invoice-title">
                                            <?= $hSupplier ?> &middot; <span style="color:var(--pa-primary);"><?= $hNum ?></span>
                                            <span class="status-badge <?= $isApproved ? 'status-approved' : 'status-rejected' ?> ms-2">
                                                <?= $isApproved ? '✓ Approved & Stock Committed' : '✕ Rejected' ?>
                                            </span>
                                        </div>
                                        <div class="invoice-meta">
                                            <span><i class="far fa-calendar-alt"></i> <?= $hDate ?></span>
                                            <span><i class="fas fa-boxes"></i> <?= count($hItems) ?> product(s)</span>
                                        </div>
                                    </div>
                                </div>
                                <div class="invoice-actions">
                                    <div class="invoice-amount-block me-3">
                                        <div class="invoice-amount">₹<?= number_format($hTotal, 2) ?></div>
                                    </div>
                                    <button type="button" class="btn-expand" onclick="toggleDetails(<?= $hId ?>)">
                                        <i class="fas fa-list-ul"></i> View Products
                                    </button>
                                    <?php if ($isApproved): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary ms-2" style="border-radius:8px; font-weight:600;" onclick="openApprovalReviewModal(<?= $hId ?>, true)">
                                        <i class="fas fa-edit me-1"></i> Edit
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="invoice-details-drawer" id="drawer-<?= $hId ?>">
                                <table class="items-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Product Name</th>
                                            <th>Category</th>
                                            <th>Quantity</th>
                                            <th>Rate / Unit</th>
                                            <th>Total (₹)</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php 
                                        $hn = 1;
                                        foreach ($hItems as $hit): 
                                            $hCost = (float)($hit['total'] ?: $hit['amount'] ?: 0);
                                        ?>
                                        <tr>
                                            <td><?= $hn++ ?></td>
                                            <td><strong><?= htmlspecialchars($hit['product_name'] ?: ('Product #' . $hit['product_id'])) ?></strong></td>
                                            <td><?= htmlspecialchars($hit['category'] ?: '—') ?></td>
                                            <td><?= (float)$hit['quantity'] ?></td>
                                            <td>₹<?= number_format((float)$hit['rate'], 2) ?></td>
                                            <td><strong>₹<?= number_format($hCost, 2) ?></strong></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<!-- ============================================== -->
<!-- EDITABLE PURCHASE APPROVAL REVIEW MODAL        -->
<!-- ============================================== -->
<div class="modal fade" id="approvalReviewModal" tabindex="-1" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" style="max-width: min(1140px, 95vw);">
        <div class="modal-content" style="border-radius: 14px; border: none; overflow: hidden; box-shadow: 0 20px 45px rgba(15,23,42,0.2);">
            <div class="modal-header" style="background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; padding: 18px 24px;">
                <div>
                    <h5 class="modal-title" style="font-weight: 700; font-size: 18px; margin: 0;">
                        <i class="fas fa-clipboard-check me-2"></i> Review & Edit Purchase Invoice Before Commit
                    </h5>
                    <small style="opacity: 0.9;">Verify or edit unit price, weight, quantity, and location. Saving commits stock & applies unified pricing.</small>
                </div>
                <button type="button" data-bs-dismiss="modal" aria-label="Close" style="background: rgba(255,255,255,0.22); border: 1px solid rgba(255,255,255,0.5); color: #fff; width: 34px; height: 34px; border-radius: 50%; font-size: 20px; line-height: 1; display: inline-flex; align-items: center; justify-content: center; cursor: pointer; flex-shrink: 0;">&times;</button>
            </div>
            <div class="modal-body" style="padding: 24px; background: #f8fafc;">
                <input type="hidden" id="reviewInvoiceId">

                <!-- Invoice Header Details -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px; margin-bottom: 18px;">
                    <h6 style="font-weight: 700; color: #1E5AA8; margin-bottom: 14px; font-size: 14px;">
                        <i class="fas fa-file-invoice me-1"></i> Invoice & Supplier Details
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size: 12px;">Supplier Name</label>
                            <input type="text" id="reviewSupplier" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size: 12px;">Invoice Number</label>
                            <input type="text" id="reviewInvNum" class="form-control form-control-sm">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold" style="font-size: 12px;">Invoice Date</label>
                            <input type="date" id="reviewInvDate" class="form-control form-control-sm">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold" style="font-size: 12px;">Delivery Notes</label>
                            <input type="text" id="reviewDelivery" class="form-control form-control-sm" placeholder="Optional delivery details">
                        </div>
                    </div>
                </div>

                <!-- Editable Line Items Table -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 18px;">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 style="font-weight: 700; color: #1E5AA8; margin: 0; font-size: 14px;">
                            <i class="fas fa-boxes me-1"></i> Invoice Line Items (Editable)
                        </h6>
                        <span class="badge" style="background: #fef3c7; color: #92400e; font-size: 12px; padding: 6px 10px;">
                            <i class="fas fa-info-circle me-1"></i> Unified Pricing: Edited Unit Price updates all stock of that product
                        </span>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" style="font-size: 13px;">
                            <thead style="background: #f1f5f9;">
                                <tr>
                                    <th style="width: 40px;">#</th>
                                    <th>Product & Category</th>
                                    <th style="width: 110px;">Qty</th>
                                    <th id="reviewWeightHeader" style="width: 130px;">Unit Weight (kg)</th>
                                    <th style="width: 140px;">Unit Rate (₹)</th>
                                    <th style="width: 130px;">Unit Price (₹)</th>
                                    <th style="width: 160px;">Location</th>
                                </tr>
                            </thead>
                            <tbody id="reviewItemsBody"></tbody>
                            <tfoot>
                                <tr style="background: #eff6ff; font-weight: 700;">
                                    <td colspan="2" class="text-end">Calculated Totals:</td>
                                    <td id="reviewTotalQty">0</td>
                                    <td id="reviewTotalWeight">0.00 kg</td>
                                    <td>—</td>
                                    <td id="reviewGrandTotal" style="font-size: 16px; color: #1E5AA8;">₹0.00</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #ffffff; border-top: 1px solid #e2e8f0; padding: 14px 24px;">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="font-weight: 600;">Cancel</button>
                <button type="button" class="btn btn-success" id="confirmCommitBtn" onclick="submitApprovedReview()" style="font-weight: 700; padding: 10px 22px;">
                    <i class="fas fa-check-double me-1"></i> Confirm & Commit to Stock
                </button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>

<script>
// Auto-focus and navigation for PIN digits
const pinInputs = [document.getElementById('d1'), document.getElementById('d2'), document.getElementById('d3'), document.getElementById('d4')];

if (pinInputs[0]) {
    pinInputs.forEach((input, idx) => {
        input.addEventListener('input', (e) => {
            const val = e.target.value.replace(/[^0-9]/g, '');
            e.target.value = val;
            if (val && idx < 3) {
                pinInputs[idx + 1].focus();
            }
        });

        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !input.value && idx > 0) {
                pinInputs[idx - 1].focus();
            }
        });
    });
}

function handlePinSubmit(e) {
    e.preventDefault();
    const pin = pinInputs.map(i => i.value).join('');
    if (pin.length !== 4) {
        document.getElementById('pinError').style.display = 'block';
        return;
    }

    const btn = document.getElementById('unlockBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying…';

    const fd = new FormData();
    fd.append('action', 'verify_pin');
    fd.append('pin', pin);

    fetch('/api/approve_purchase_entry.php', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            window.location.reload();
        } else {
            document.getElementById('pinError').style.display = 'block';
            pinInputs.forEach(i => i.value = '');
            pinInputs[0].focus();
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-lock-open me-2"></i> Unlock Approvals';
        }
    })
    .catch(() => {
        alert('Server connection error. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-lock-open me-2"></i> Unlock Approvals';
    });
}

function lockConsole() {
    const fd = new FormData();
    fd.append('action', 'lock');
    fetch('/api/approve_purchase_entry.php', { method: 'POST', body: fd })
        .then(() => window.location.reload());
}

function switchTab(tab) {
    const pBtn = document.getElementById('tabBtnPending');
    const hBtn = document.getElementById('tabBtnHistory');
    const pContent = document.getElementById('tabContentPending');
    const hContent = document.getElementById('tabContentHistory');

    if (tab === 'pending') {
        pBtn.classList.add('active');
        hBtn.classList.remove('active');
        pContent.style.display = '';
        hContent.style.display = 'none';
    } else {
        hBtn.classList.add('active');
        pBtn.classList.remove('active');
        hContent.style.display = '';
        pContent.style.display = 'none';
    }
}

function toggleDetails(invId) {
    const drawer = document.getElementById('drawer-' + invId);
    if (drawer) {
        drawer.classList.toggle('open');
    }
}

<?php
// Serialize pending invoices for editable review modal
require_once __DIR__ . '/../../config/length_stock_helper.php';
$lengthStockMap = getProductLengthStockMap($conn);
$jsPendingMap = [];
$jsApprovedMap = [];
if ($isUnlocked) {
    $allToSerialize = [];
    foreach ($pendingInvoices as $pInv) {
        $allToSerialize[] = ['inv' => $pInv, 'is_approved' => false];
    }
    foreach ($historyInvoices as $hInv) {
        if (($hInv['approval_status'] ?? '') === 'approved') {
            $allToSerialize[] = ['inv' => $hInv, 'is_approved' => true];
        }
    }
    foreach ($allToSerialize as $entry) {
        $pInv = $entry['inv'];
        $pId = (int)$pInv['id'];
        $pItems = getInvoiceItems($conn, $pId);
        $formattedItems = [];
        foreach ($pItems as $pit) {
            $pid = (int)$pit['product_id'];
            $pInfo = !empty($pit['additional_info']) ? json_decode($pit['additional_info'], true) : [];
            $pLoc = is_array($pInfo) ? ($pInfo['storage_location'] ?? 'UNASSIGNED') : 'UNASSIGNED';
            $pGrid = is_array($pInfo) ? ($pInfo['storage_grid'] ?? '') : '';
            $pLength = is_array($pInfo) ? trim((string)($pInfo['length_label'] ?? '')) : '';
            $pBundleMeters = is_array($pInfo) ? (float)($pInfo['bundle_meters'] ?? 0) : 0;
            $pBundleRate = is_array($pInfo) ? (float)($pInfo['bundle_rate'] ?? 0) : 0;
            if ($pBundleRate <= 0) {
                $pBundleRate = (float)($pit['product_bundle_rate'] ?? 0);
            }
            $qtyVal = (float)$pit['quantity'];
            $wtVal = (float)($pit['weight'] ?? 0);
            $unitWtVal = ($qtyVal > 0 && $wtVal > 0) ? round($wtVal / $qtyVal, 3) : 0;
            if ($pLength === '' && $unitWtVal > 0 && !empty($lengthStockMap[$pid])) {
                foreach ($lengthStockMap[$pid] as $ls) {
                    if ((float)$ls['weight_per_piece'] > 0 && abs((float)$ls['weight_per_piece'] - $unitWtVal) < 0.01) {
                        $pLength = $ls['length_label'];
                        break;
                    }
                }
            }
            $pSizeFt = 0.0;
            if (preg_match('/(\d+(?:\.\d+)?)\s*ft/i', ($pit['standard_size'] ?? '') . ' ' . ($pit['product_name'] ?? ''), $fm)) {
                $pSizeFt = (float)$fm[1];
            }
            $formattedItems[] = [
                'item_id' => (int)$pit['id'],
                'product_id' => (int)$pit['product_id'],
                'product_name' => $pit['product_name'] ?: ('Product #' . $pit['product_id']),
                'category' => $pit['category'] ?: 'General',
                'calculation_mode' => $pit['calculation_mode'] ?? $pit['mode'] ?? 'per_piece',
                'length_label' => $pLength,
                'bundle_meters' => $pBundleMeters,
                'bundle_rate' => $pBundleRate,
                'size_ft' => $pSizeFt,
                'quantity' => (float)$pit['quantity'],
                'weight' => (float)($pit['weight'] ?? 0),
                'rate' => (float)$pit['rate'],
                'total' => (float)($pit['total'] ?: $pit['amount'] ?: 0),
                'location' => $pLoc,
                'grid' => $pGrid
            ];
        }
        $payload = [
            'id' => $pId,
            'supplier_name' => $pInv['supplier_name'] ?: $pInv['party_name'] ?: '',
            'invoice_number' => $pInv['invoice_number'] ?: $pInv['invoice_no'] ?: ('INV-' . $pId),
            'invoice_date' => $pInv['invoice_date'] ?: date('Y-m-d'),
            'delivery_details' => $pInv['delivery_details'] ?: '',
            'items' => $formattedItems
        ];
        if ($entry['is_approved']) {
            $jsApprovedMap[$pId] = $payload;
        } else {
            $jsPendingMap[$pId] = $payload;
        }
    }
}
?>
const pendingInvoicesMap = <?= json_encode($jsPendingMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const approvedInvoicesMap = <?= json_encode($jsApprovedMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const warehouseLocationsList = <?= json_encode($warehouseLocations ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
const warehouseGridsMap = <?= json_encode($warehouseGridsMap ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function buildGridOptionsHtml(locCode, selectedGrid) {
    const lc = (locCode || '').toUpperCase();
    if (!lc || lc === 'UNASSIGNED') {
        return '<option value="">—</option>';
    }
    const grids = warehouseGridsMap[lc] || [];
    if (grids.length === 0) {
        const defG = lc + '-G1';
        return `<option value="${defG}" selected>${defG}</option>`;
    }
    return grids.map(g => {
        const sel = (selectedGrid && g.grid_code.toUpperCase() === selectedGrid.toUpperCase()) ? 'selected' : '';
        return `<option value="${escHtml(g.grid_code)}" ${sel}>${escHtml(g.grid_code)} (${g.used_units}/${g.capacity})</option>`;
    }).join('');
}

function onReviewLocationChange(selectEl) {
    const tr = selectEl.closest('tr');
    const gridSel = tr.querySelector('.rev-grid');
    if (gridSel) {
        gridSel.innerHTML = buildGridOptionsHtml(selectEl.value, '');
    }
}

function isLengthClassifiedCat(cat) {
    const n = String(cat || '').trim().toLowerCase();
    return n === 'angle i beam flat & s/r bars' || n === 'a.i.f.b' || (n.includes('angle') && n.includes('beam') && n.includes('flat'));
}

const productLengthMap = <?= json_encode($lengthStockMap, JSON_UNESCAPED_UNICODE) ?>;

function buildLengthSelectHtml(productId, cat, currentLen) {
    const cur = String(currentLen || '').trim();
    const saved = productLengthMap[productId] || [];
    if (!isLengthClassifiedCat(cat) && !cur && saved.length === 0) return '';
    const seen = new Set();
    let opts = '';
    saved.forEach(l => {
        const lbl = String(l.length_label || '').trim();
        if (!lbl || seen.has(lbl.toLowerCase())) return;
        seen.add(lbl.toLowerCase());
        const wtTxt = l.weight_per_piece > 0 ? ` (${l.weight_per_piece} kg)` : '';
        opts += `<option value="${escHtml(lbl)}" data-wt="${l.weight_per_piece || 0}" ${cur.toLowerCase() === lbl.toLowerCase() ? 'selected' : ''}>${escHtml(lbl)}${wtTxt}</option>`;
    });
    ['18 ft', '19 ft', '20 ft', '21 ft', '22 ft'].forEach(l => {
        if (seen.has(l.toLowerCase())) return;
        seen.add(l.toLowerCase());
        opts += `<option value="${l}" data-wt="0" ${cur.toLowerCase() === l.toLowerCase() ? 'selected' : ''}>${l}</option>`;
    });
    const extraOpt = (cur && !seen.has(cur.toLowerCase())) ? `<option value="${escHtml(cur)}" data-wt="0" selected>${escHtml(cur)}</option>` : '';
    return `<div class="mt-1"><select class="form-select form-select-sm rev-length" style="max-width:155px; font-size:11px;" onchange="onReviewLengthChange(this)"><option value="">Select length…</option>${opts}${extraOpt}<option value="custom">Custom / Other (ft)</option></select><input type="text" class="form-control form-control-sm rev-length-custom mt-1" style="display:none; max-width:155px; font-size:11px;" placeholder="e.g. 15 ft"></div>`;
}

function onReviewLengthChange(sel) {
    const tr = sel.closest('tr');
    const customInp = tr.querySelector('.rev-length-custom');
    if (customInp) {
        customInp.style.display = (sel.value === 'custom') ? '' : 'none';
        if (sel.value !== 'custom') customInp.value = '';
    }
    const opt = sel.options[sel.selectedIndex];
    const wt = opt ? parseFloat(opt.getAttribute('data-wt') || '0') : 0;
    if (wt > 0) {
        const wtInput = tr.querySelector('.rev-weight');
        if (wtInput) wtInput.value = wt;
    }
    recalculateReviewTotals();
}

function escHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function moveReviewRow(btn, dir) {
    const tr = btn.closest('tr');
    const tbody = tr.parentNode;
    if (dir < 0 && tr.previousElementSibling) {
        tbody.insertBefore(tr, tr.previousElementSibling);
    } else if (dir > 0 && tr.nextElementSibling) {
        tbody.insertBefore(tr.nextElementSibling, tr);
    }
    renumberReviewRows();
}

function renumberReviewRows() {
    const rows = document.querySelectorAll('#reviewItemsBody tr');
    rows.forEach((tr, i) => {
        const numEl = tr.querySelector('.rev-row-num');
        if (numEl) numEl.textContent = i + 1;
        const upBtn = tr.querySelector('.rev-move-up');
        const downBtn = tr.querySelector('.rev-move-down');
        if (upBtn) upBtn.disabled = (i === 0);
        if (downBtn) downBtn.disabled = (i === rows.length - 1);
    });
}

function openApprovalReviewModal(invId, isEditApproved = false) {
    const inv = isEditApproved ? approvedInvoicesMap[invId] : pendingInvoicesMap[invId];
    if (!inv) {
        alert('Invoice details not found.');
        return;
    }
    window._reviewActionMode = isEditApproved ? 'edit_approved' : 'approve';
    const commitBtn = document.getElementById('confirmCommitBtn');
    if (commitBtn) {
        commitBtn.innerHTML = isEditApproved
            ? '<i class="fas fa-save me-1"></i> Save Changes &amp; Update Stock'
            : '<i class="fas fa-check-double me-1"></i> Confirm &amp; Commit to Stock';
    }

    document.getElementById('reviewInvoiceId').value = inv.id;
    document.getElementById('reviewSupplier').value = inv.supplier_name || '';
    document.getElementById('reviewInvNum').value = inv.invoice_number || '';
    document.getElementById('reviewInvDate').value = inv.invoice_date || '';
    document.getElementById('reviewDelivery').value = inv.delivery_details || '';

    const tbody = document.getElementById('reviewItemsBody');
    tbody.innerHTML = inv.items.map((it, idx) => {
        const locOptions = warehouseLocationsList.map(wl => {
            const sel = (wl.location_code === it.location) ? 'selected' : '';
            return `<option value="${escHtml(wl.location_code)}" ${sel}>${escHtml(wl.location_code)}</option>`;
        }).join('');
        const unassignedOpt = `<option value="UNASSIGNED" ${(!it.location || it.location === 'UNASSIGNED') ? 'selected' : ''}>UNASSIGNED</option>`;

        return `
            <tr data-item-id="${it.item_id}" data-mode="${escHtml(it.calculation_mode)}" data-size-ft="${it.size_ft || 0}">
                <td>
                    <div class="d-flex align-items-center gap-1">
                        <span class="rev-row-num fw-bold">${idx + 1}</span>
                        <div class="btn-group-vertical btn-group-sm" role="group">
                            <button type="button" class="btn btn-outline-secondary py-0 px-1 rev-move-up" style="font-size:10px; line-height:1.1;" onclick="moveReviewRow(this, -1)" title="Move Up" ${idx === 0 ? 'disabled' : ''}>&#9650;</button>
                            <button type="button" class="btn btn-outline-secondary py-0 px-1 rev-move-down" style="font-size:10px; line-height:1.1;" onclick="moveReviewRow(this, 1)" title="Move Down" ${idx === inv.items.length - 1 ? 'disabled' : ''}>&#9660;</button>
                        </div>
                    </div>
                </td>
                <td>
                    <strong>${escHtml(it.product_name)}</strong>
                    <div class="text-muted" style="font-size:11px;">${escHtml(it.category)} &middot; Mode: ${escHtml(it.calculation_mode)}</div>
                    ${buildLengthSelectHtml(it.product_id, it.category, it.length_label)}
                </td>
                <td>
                    <input type="number" step="0.01" min="0.01" class="form-control form-control-sm rev-qty" value="${it.quantity}" oninput="recalculateReviewTotals()">
                </td>
                <td class="rev-weight-cell">
                    ${(it.calculation_mode === 'per_meter' || it.calculation_mode === 'per_bundle')
                        ? `<label class="text-muted" style="font-size:10px; display:block;">Meters/Bdl</label><input type="number" step="0.01" min="0" class="form-control form-control-sm rev-bundle-meters" value="${it.bundle_meters || 0}" oninput="recalculateReviewTotals()"><input type="hidden" class="rev-weight" value="0">`
                        : (it.calculation_mode === 'per_foot'
                            ? `<span class="text-muted small">—</span><input type="hidden" class="rev-weight" value="0">`
                            : `<input type="number" step="0.001" min="0" class="form-control form-control-sm rev-weight" value="${(it.quantity > 0 && it.weight > 0) ? parseFloat((it.weight / it.quantity).toFixed(3)) : 0}" oninput="recalculateReviewTotals()">`)
                    }
                </td>
                <td>
                    ${it.calculation_mode === 'per_meter'
                        ? `<label class="text-muted" style="font-size:10px; display:block;">Meter ₹</label><input type="number" step="0.01" min="0" class="form-control form-control-sm rev-rate mb-1" value="${it.rate}" oninput="recalculateReviewTotals()"><label class="text-muted" style="font-size:10px; display:block;">Bundle/Roll ₹</label><input type="number" step="0.01" min="0" class="form-control form-control-sm rev-bundle-rate" value="${it.bundle_rate || 0}" oninput="recalculateReviewTotals()">`
                        : (it.calculation_mode === 'per_bundle'
                            ? `<label class="text-muted" style="font-size:10px; display:block;">Bundle ₹</label><input type="number" step="0.01" min="0" class="form-control form-control-sm rev-bundle-rate" value="${it.bundle_rate || it.rate}" oninput="recalculateReviewTotals()"><input type="hidden" class="rev-rate" value="${it.bundle_rate || it.rate}">`
                            : `<input type="number" step="0.01" min="0" class="form-control form-control-sm rev-rate" value="${it.rate}" oninput="recalculateReviewTotals()">`)
                    }
                </td>
                <td>
                    <strong class="rev-line-total" style="color:#1E5AA8;">₹0.00</strong>
                </td>
                <td>
                    <select class="form-select form-select-sm rev-loc">
                        ${unassignedOpt}
                        ${locOptions}
                    </select>
                </td>
            </tr>
        `;
    }).join('');

    const hasWeightItems = inv.items.some(it => ['weight_x_cost', 'Weight x Cost', 'per_kg'].includes(it.calculation_mode));
    const hasBundleItems = inv.items.some(it => ['per_meter', 'per_bundle'].includes(it.calculation_mode));
    const wtHeader = document.getElementById('reviewWeightHeader');
    const wtFooter = document.getElementById('reviewTotalWeight');
    const showWtCol = hasWeightItems || hasBundleItems;
    if (wtHeader) {
        wtHeader.style.display = showWtCol ? '' : 'none';
        wtHeader.textContent = (hasWeightItems && hasBundleItems) ? 'Weight / Meters' : (hasBundleItems ? 'Meters / Bundle' : 'Unit Weight (kg)');
    }
    if (wtFooter) wtFooter.style.display = showWtCol ? '' : 'none';
    document.querySelectorAll('#reviewItemsBody .rev-weight-cell').forEach(td => {
        td.style.display = showWtCol ? '' : 'none';
    });

    recalculateReviewTotals();

    const modalEl = document.getElementById('approvalReviewModal');
    const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
    modal.show();
}

function recalculateReviewTotals() {
    let sumQty = 0;
    let sumWeight = 0;
    let sumMeters = 0;
    let sumGrand = 0;

    document.querySelectorAll('#reviewItemsBody tr').forEach(tr => {
        const mode = tr.getAttribute('data-mode') || 'per_piece';
        let sizeFt = parseFloat(tr.getAttribute('data-size-ft')) || 0;
        const revLenSel = tr.querySelector('.rev-length');
        if (revLenSel) {
            const lenStr = (revLenSel.value === 'custom') ? (tr.querySelector('.rev-length-custom')?.value || '') : revLenSel.value;
            const fm = String(lenStr || '').match(/(\d+(?:\.\d+)?)\s*ft/i);
            if (fm) sizeFt = parseFloat(fm[1]) || sizeFt;
        }
        const isWeightBased = (mode === 'per_kg' || mode === 'weight_x_cost' || mode === 'Weight x Cost');
        const qty = parseFloat(tr.querySelector('.rev-qty').value) || 0;
        const unitWt = parseFloat(tr.querySelector('.rev-weight')?.value || '0') || 0;
        const rate = parseFloat(tr.querySelector('.rev-rate').value) || 0;
        const bundleMeters = parseFloat(tr.querySelector('.rev-bundle-meters')?.value || '0') || 0;
        const bundleRate = parseFloat(tr.querySelector('.rev-bundle-rate')?.value || '0') || 0;

        let unitPrice = rate;
        if (isWeightBased && unitWt > 0) {
            unitPrice = unitWt * rate;
        } else if (mode === 'per_foot' && sizeFt > 0) {
            unitPrice = sizeFt * rate;
        } else if (mode === 'per_bundle') {
            unitPrice = bundleRate > 0 ? bundleRate : rate;
        } else if (mode === 'per_meter') {
            unitPrice = bundleRate > 0 ? bundleRate : (bundleMeters > 0 ? bundleMeters * rate : rate);
        }
        const lineTotal = qty * unitPrice;
        let formulaHint = '';
        if (mode === 'per_foot' && sizeFt > 0) {
            formulaHint = `<div class="text-muted" style="font-size:10.5px;">${sizeFt} ft × ₹${rate.toFixed(2)}</div>`;
        } else if (isWeightBased && unitWt > 0) {
            formulaHint = `<div class="text-muted" style="font-size:10.5px;">${unitWt} kg × ₹${rate.toFixed(2)}</div>`;
        } else if (mode === 'per_bundle' && bundleMeters > 0) {
            formulaHint = `<div class="text-muted" style="font-size:10.5px;">${bundleMeters} m/bdl</div>`;
        } else if (mode === 'per_meter') {
            if (bundleRate > 0) {
                formulaHint = `<div class="text-muted" style="font-size:10.5px;">Bundle ₹${bundleRate.toFixed(2)} × ${qty} (Meter ₹${rate.toFixed(2)} saved)</div>`;
            } else if (bundleMeters > 0) {
                formulaHint = `<div class="text-muted" style="font-size:10.5px;">${bundleMeters} m × Meter ₹${rate.toFixed(2)} (No Bundle ₹)</div>`;
            }
        }
        formulaHint += `<div class="fw-semibold text-dark" style="font-size:11px;">Total: ₹${lineTotal.toFixed(2)}</div>`;
        tr.querySelector('.rev-line-total').innerHTML = '₹' + unitPrice.toFixed(2) + formulaHint;

        sumQty += qty;
        sumWeight += (qty * unitWt);
        if (mode === 'per_meter' || mode === 'per_bundle') {
            sumMeters += (qty * bundleMeters);
        }
        sumGrand += lineTotal;
    });

    document.getElementById('reviewTotalQty').textContent = sumQty;
    const wtFooterEl = document.getElementById('reviewTotalWeight');
    if (wtFooterEl) {
        if (sumWeight > 0 && sumMeters > 0) {
            wtFooterEl.textContent = sumWeight.toFixed(2) + ' kg / ' + sumMeters.toFixed(1) + ' m';
        } else if (sumMeters > 0) {
            wtFooterEl.textContent = sumMeters.toFixed(1) + ' m';
        } else {
            wtFooterEl.textContent = sumWeight.toFixed(2) + ' kg';
        }
    }
    document.getElementById('reviewGrandTotal').textContent = '₹' + sumGrand.toFixed(2);
}

function submitApprovedReview() {
    const invId = document.getElementById('reviewInvoiceId').value;
    const invNum = document.getElementById('reviewInvNum').value.trim();
    const supplier = document.getElementById('reviewSupplier').value.trim();
    const invDate = document.getElementById('reviewInvDate').value.trim();
    const delivery = document.getElementById('reviewDelivery').value.trim();

    if (!supplier || !invNum || !invDate) {
        alert('Supplier Name, Invoice Number, and Invoice Date are required.');
        return;
    }

    const editedItems = [];
    let hasInvalid = false;
    document.querySelectorAll('#reviewItemsBody tr').forEach(tr => {
        const itemId = parseInt(tr.getAttribute('data-item-id'), 10);
        const qty = parseFloat(tr.querySelector('.rev-qty').value) || 0;
        const unitWt = parseFloat(tr.querySelector('.rev-weight').value) || 0;
        const wt = qty * unitWt;
        const rate = parseFloat(tr.querySelector('.rev-rate').value) || 0;
        const loc = tr.querySelector('.rev-loc').value;
        const grid = tr.querySelector('.rev-grid') ? tr.querySelector('.rev-grid').value : '';
        const lenSel = tr.querySelector('.rev-length');
        const lenCustom = tr.querySelector('.rev-length-custom');
        let lengthLabel = lenSel ? lenSel.value : '';
        if (lengthLabel === 'custom') {
            lengthLabel = lenCustom ? lenCustom.value.trim() : '';
        }

        const bundleMeters = tr.querySelector('.rev-bundle-meters') ? (parseFloat(tr.querySelector('.rev-bundle-meters').value) || 0) : 0;
        const bundleRate = tr.querySelector('.rev-bundle-rate') ? (parseFloat(tr.querySelector('.rev-bundle-rate').value) || 0) : 0;

        if (qty <= 0 || rate < 0) {
            hasInvalid = true;
        }
        editedItems.push({
            item_id: itemId,
            quantity: qty,
            weight: wt,
            rate: rate,
            bundle_meters: bundleMeters,
            bundle_rate: bundleRate,
            location: loc,
            grid: grid,
            length_label: lengthLabel
        });
    });

    if (hasInvalid || editedItems.length === 0) {
        alert('Please enter valid quantities and unit prices for all items.');
        return;
    }

    const btn = document.getElementById('confirmCommitBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Committing...';

    const fd = new FormData();
    fd.append('action', window._reviewActionMode || 'approve');
    fd.append('invoice_id', invId);
    fd.append('supplier_name', supplier);
    fd.append('invoice_number', invNum);
    fd.append('invoice_date', invDate);
    fd.append('delivery_details', delivery);
    fd.append('items_json', JSON.stringify(editedItems));

    fetch('/api/approve_purchase_entry.php', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            alert('✓ ' + res.message);
            window.location.reload();
        } else {
            alert('Error: ' + res.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-check-double me-1"></i> Confirm & Commit to Stock';
        }
    })
    .catch(() => {
        alert('Failed to connect to the server.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-check-double me-1"></i> Confirm & Commit to Stock';
    });
}

function rejectInvoice(invId, invNum) {
    if (!confirm(`Are you sure you want to reject Invoice #${invNum}?\n\nNo stock updates will occur.`)) {
        return;
    }

    const fd = new FormData();
    fd.append('action', 'reject');
    fd.append('invoice_id', invId);

    fetch('/api/approve_purchase_entry.php', {
        method: 'POST',
        body: fd
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            alert(res.message);
            window.location.reload();
        } else {
            alert('Error: ' + res.message);
        }
    })
    .catch(() => {
        alert('Failed to connect to the server.');
    });
}
</script>
</body>
</html>

