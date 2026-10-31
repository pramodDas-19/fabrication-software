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

    // Helper: fetch items for any invoice
    function getInvoiceItems($conn, $invId) {
        $invId = (int)$invId;
        $items = [];
        $res = $conn->query("SELECT it.*, p.product_name, c.category_name AS category, s.subcategory_name AS subcategory 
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
                        <div class="metric-icon-wrap" style="background: #e0f2fe; color: #0284c7;">
                            <i class="fas fa-rupee-sign"></i>
                        </div>
                        <div>
                            <div class="metric-val">₹<?= number_format($totalPendingAmount, 2) ?></div>
                            <div class="metric-lbl">Total Pending Value</div>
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
                                    <button type="button" class="btn-approve" onclick="approveInvoice(<?= $invId ?>, '<?= $invNum ?>')">
                                        <i class="fas fa-check"></i> Approve & Commit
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
                                            $cost = (float)($it['total'] ?: $it['amount'] ?: 0);
                                        ?>
                                        <tr>
                                            <td><?= $n++ ?></td>
                                            <td><strong><?= htmlspecialchars($it['product_name'] ?: ('Product #' . $it['product_id'])) ?></strong></td>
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

function approveInvoice(invId, invNum) {
    if (!confirm(`Are you sure you want to approve Invoice #${invNum}?\n\nThis will permanently commit the items into inventory and update warehouse stock locations.`)) {
        return;
    }

    const card = document.getElementById('invoiceCard-' + invId);
    const fd = new FormData();
    fd.append('action', 'approve');
    fd.append('invoice_id', invId);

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
        }
    })
    .catch(() => {
        alert('Failed to connect to the server.');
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

