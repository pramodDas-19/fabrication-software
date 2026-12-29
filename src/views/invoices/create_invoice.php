<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/length_stock_helper.php';
$selected_customer = $_GET['new_customer'] ?? '';
$lengthStockMap = getProductLengthStockMap($conn);
$suggestedProducts = getSuggestedProducts($conn, 8);

// Pre-fetch all products for dropdown (grouped by category)
$products_res = $conn->query("
    SELECT p.product_id, p.product_name, p.brand_name, p.weight, COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size, p.calculation_mode, p.rate, COALESCE(p.bundle_rate, 0) AS bundle_rate, p.location_code, COALESCE(p.quantity, 0) AS stock, COALESCE(NULLIF(c.category_name, ''), 'Uncategorized') AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY category_name ASC, p.product_name ASC
");
$grouped_products = [];
if ($products_res) {
    while ($p = $products_res->fetch_assoc()) {
        $grouped_products[$p['category_name']][] = $p;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<style>
    .inv-page {
        margin-bottom: 40px;
    }
    .inv-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 3px 14px rgba(15, 118, 110, 0.05);
        padding: 22px;
        margin-bottom: 20px;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered { padding-right: 52px !important; line-height: 36px !important; color: #0f172a !important; font-weight: 600 !important; }
    .select2-container--default .select2-selection--single .select2-selection__placeholder { color: #64748b !important; font-weight: 400 !important; }
    .select2-container--default .select2-selection--single .select2-selection__clear { position: absolute !important; right: 28px !important; top: 50% !important; transform: translateY(-50%) !important; margin: 0 !important; float: none !important; font-size: 17px !important; line-height: 1 !important; color: #94a3b8 !important; z-index: 2; }
    .select2-container--default .select2-selection--single .select2-selection__clear:hover { color: #ef4444 !important; }
    .product_row .select2-container .select2-selection--single { height: 38px !important; border: 1px solid #cbd5e1 !important; border-radius: 6px !important; position: relative !important; }
    .product_row .select2-container--default .select2-selection--single .select2-selection__arrow { height: 36px !important; right: 6px !important; }
    .item-num-badge { width: 28px; height: 28px; border-radius: 50%; background: #f0fdfa; color: #0f766e; border: 1px solid #99f6e4; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .quick-suggest-chip { border: 1px solid #cbd5e1; background: #f8fafc; color: #1e293b; border-radius: 999px; padding: 4px 11px; font-size: 11.5px; font-weight: 600; cursor: pointer; transition: all 0.15s ease; }
    .quick-suggest-chip:hover { background: #0f766e; color: #fff; border-color: #0f766e; }
    .inv-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid #eef2f6;
    }
    .inv-card-header h5 {
        margin: 0;
        color: #0f766e;
        font-size: 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .items-table th {
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 11px;
        text-transform: uppercase;
        border-bottom: 2px solid #e2e8f0;
        padding: 10px;
        white-space: nowrap;
    }
    .items-table td {
        vertical-align: top;
        padding: 8px 6px;
        border-bottom: 1px solid #f1f5f9;
    }
    .stock-chip {
        font-size: 11px;
        padding: 2px 7px;
        border-radius: 4px;
        background: #e6f4ea;
        color: #137333;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .stock-chip.low {
        background: #fce8e6;
        color: #c5221f;
    }
    .sticky-summary {
        position: sticky;
        top: 20px;
    }
    .summary-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 22px;
        box-shadow: 0 4px 20px rgba(15, 118, 110, 0.08);
    }
    .summary-card-title {
        font-size: 15px;
        font-weight: 700;
        color: #0f766e;
        padding-bottom: 12px;
        border-bottom: 1px solid #eef2f6;
        margin-bottom: 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .summary-line {
        display: flex;
        justify-content: space-between;
        margin-bottom: 12px;
        font-size: 13px;
        color: #475569;
    }
    .summary-line strong {
        color: #1e293b;
    }
    .summary-line.grand-total {
        border-top: 2px dashed #cbd5e1;
        padding-top: 14px;
        margin-top: 14px;
        font-size: 18px;
        font-weight: 800;
        color: #0f766e;
    }
    .btn-gradient-submit {
        background: linear-gradient(135deg, #0f766e 0%, #1E5AA8 100%);
        border: none;
        color: #fff;
        font-weight: 700;
        padding: 12px;
        border-radius: 8px;
        width: 100%;
        margin-top: 10px;
        transition: opacity 0.2s;
    }
    /* Select2 in invoice items table */
    .items-table .select2-container {
        width: 100% !important;
    }
    .items-table .select2-container .select2-selection--single {
        height: 38px !important;
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        display: flex;
        align-items: center;
        background: #ffffff;
    }
    .items-table .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        padding-left: 10px !important;
        font-size: 13px !important;
        color: #0f172a !important;
        font-weight: 600 !important;
    }
    .items-table .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 8px !important;
    }
    .items-table .select2-container--focus .select2-selection--single,
    .items-table .select2-container--open .select2-selection--single {
        border-color: #1E5AA8 !important;
        box-shadow: 0 0 0 3px rgba(30, 90, 168, 0.15) !important;
    }
    .select2-dropdown {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12) !important;
        z-index: 9999 !important;
    }
    .select2-search--dropdown {
        padding: 8px !important;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid #cbd5e1 !important;
        border-radius: 6px !important;
        padding: 6px 10px !important;
        outline: none !important;
        font-size: 13px !important;
        width: 100% !important;
    }
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: #1E5AA8 !important;
        color: #ffffff !important;
    }

    .btn-gradient-submit:hover {
        color: #fff;
        opacity: 0.95;
    }
    .select2-container--default .select2-results__group {
        background: linear-gradient(90deg, #f0fdfa 0%, #ccfbf1 100%);
        color: #0f766e;
        font-weight: 800;
        font-size: 12.5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 8px 12px;
        border-left: 4px solid #F08A2E;
        border-top: 1px solid #99f6e4;
        border-bottom: 1px solid #99f6e4;
        margin-top: 2px;
    }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content inv-page">

    <!-- Header & Breadcrumbs -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-4 gap-2">
        <div>
            <h4 style="font-weight: 800; color: #1e293b; margin: 0; font-size: 22px;">
                🧾 Create Direct Invoice
            </h4>
            <p class="text-muted" style="margin: 4px 0 0; font-size: 13px;">
                Generate an immediate sales invoice with live inventory deduction
            </p>
        </div>
        <div>
            <a href="invoice_list.php" class="btn btn-outline-secondary" style="border-radius: 8px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Back to Invoices
            </a>
        </div>
    </div>

    <form action="invoice_save.php" method="post" id="invoiceForm">
        <div class="row">

            <!-- LEFT COLUMN (Main Data) -->
            <div class="col-lg-8 col-12">

                <!-- 1. Customer Selection Card -->
                <div class="inv-card">
                    <div class="inv-card-header">
                        <h5><i class="fas fa-user-check"></i> Customer Information</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newCustomerModal" style="border-radius: 6px; font-size: 12px;">
                            <i class="fas fa-user-plus me-1"></i> New Customer
                        </button>
                    </div>

                    <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Select Existing Customer <span class="text-danger">*</span></label>
                            <select name="client_id" id="customer_select" class="form-select select2" required style="font-size: 14px;">
                                <option value="">-- Choose Customer --</option>
                                <?php
                                $cust_res = $conn->query("SELECT id, name, company, phone FROM customers ORDER BY name ASC");
                                if ($cust_res) {
                                    while ($c = $cust_res->fetch_assoc()) {
                                        $isSelected = ($selected_customer && $c['name'] === $selected_customer) ? 'selected' : '';
                                        $label = htmlspecialchars($c['name']) . ($c['company'] ? ' (' . htmlspecialchars($c['company']) . ')' : '') . ' - ' . htmlspecialchars($c['phone']);
                                        echo "<option value=\"{$c['id']}\" $isSelected>{$label}</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <!-- Customer Detail Readonly Preview -->
                    <div id="customerPreview" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px; margin-top: 10px;">
                        <div class="row g-2">
                            <div class="col-md-3 col-6"><small class="text-muted d-block">Phone</small><strong id="lblPhone">-</strong></div>
                            <div class="col-md-3 col-6"><small class="text-muted d-block">Company</small><strong id="lblCompany">-</strong></div>
                            <div class="col-md-3 col-6"><small class="text-muted d-block">Contact Person</small><strong id="lblContact">-</strong></div>
                            <div class="col-md-3 col-6"><small class="text-muted d-block">Address</small><strong id="lblAddress" style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block;">-</strong></div>
                        </div>
                    </div>

                    <input type="hidden" name="client_phone" id="client_phone">
                    <input type="hidden" name="client_company" id="client_company">
                    <input type="hidden" name="client_address" id="client_address">
                    <input type="hidden" name="contact_person" id="contact_person">
                </div>

                <!-- 2. Invoice Line Items Card -->
                <div class="inv-card">
                    <div class="inv-card-header">
                        <h5>
                            <i class="fas fa-layer-group"></i> Materials & Line Items
                            <span id="itemsCountBadge" class="badge bg-success ms-2" style="font-size: 11.5px;">1 item</span>
                        </h5>
                        <span class="text-muted" style="font-size: 12px;">Add materials, specify quantity & adjustments</span>
                    </div>

                    <?php if (!empty($suggestedProducts)): ?>
                    <div class="mb-3 p-2 px-3" style="background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 10px;">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span style="font-size: 11.5px; font-weight: 700; color: #475569;"><i class="fas fa-bolt text-warning me-1"></i> Most Selling / Recent:</span>
                            <?php foreach ($suggestedProducts as $sp): ?>
                                <button type="button" class="quick-suggest-chip" onclick="quickAddSuggestedProduct(<?= (int)$sp['product_id'] ?>)">
                                    + <?= htmlspecialchars($sp['product_name']) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>

                    <div id="product_rows">
                        <div class="product_row item-card mb-3 p-3 bg-white" style="border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                            <!-- Row 1: Numbering, Material / Product & Delete Action -->
                            <div class="d-flex align-items-center gap-2 mb-2">
                                <span class="item-num-badge">1</span>
                                <div class="flex-grow-1" style="min-width: 0;">
                                    <select name="product_id[]" class="form-select product_select" required style="font-size: 13px;">
                                        <option value="">-- Select Material --</option>
                                        <?php if (!empty($suggestedProducts)): ?>
                                            <optgroup label="⚡ Recent &amp; Most Used">
                                                <?php foreach ($suggestedProducts as $sp):
                                                    $spPid = (int)$sp['product_id'];
                                                    $spFull = null;
                                                    foreach ($grouped_products as $catProds) {
                                                        foreach ($catProds as $cp) {
                                                            if ((int)$cp['product_id'] === $spPid) { $spFull = $cp; break 2; }
                                                        }
                                                    }
                                                    if (!$spFull) continue;
                                                ?>
                                                    <option value="<?= $spFull['product_id'] ?>"
                                                            data-rate="<?= (float)$spFull['rate'] ?>"
                                                            data-bundle-rate="<?= (float)($spFull['bundle_rate'] ?? 0) ?>"
                                                            data-mode="<?= htmlspecialchars($spFull['calculation_mode'] ?? 'per_piece') ?>"
                                                            data-weight="<?= htmlspecialchars($spFull['weight'] ?? '') ?>"
                                                            data-stock="<?= (float)$spFull['stock'] ?>"
                                                            data-size="<?= htmlspecialchars($spFull['standard_size'] ?? '') ?>"
                                                            data-loc="<?= htmlspecialchars($spFull['location_code'] ?? '') ?>"
                                                            data-category="<?= htmlspecialchars($spFull['category_name'] ?? '') ?>"
                                                            data-brand="<?= htmlspecialchars($spFull['brand_name'] ?? '') ?>">
                                                        <?= htmlspecialchars($spFull['product_name']) ?> (₹<?= number_format((float)$spFull['rate'], 2) ?>) | Qty: <?= number_format((float)$spFull['stock'], 2) ?> | Location: <?= htmlspecialchars($spFull['location_code'] ?: 'Unassigned') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endif; ?>
                                        <?php foreach ($grouped_products as $catLabel => $catProds): ?>
                                            <optgroup label="<?= htmlspecialchars($catLabel) ?>">
                                                <?php foreach ($catProds as $p): ?>
                                                    <option value="<?= $p['product_id'] ?>"
                                                            data-rate="<?= (float)$p['rate'] ?>"
                                                            data-bundle-rate="<?= (float)($p['bundle_rate'] ?? 0) ?>"
                                                            data-mode="<?= htmlspecialchars($p['calculation_mode'] ?? 'per_piece') ?>"
                                                            data-weight="<?= htmlspecialchars($p['weight'] ?? '') ?>"
                                                            data-stock="<?= (float)$p['stock'] ?>"
                                                            data-size="<?= htmlspecialchars($p['standard_size'] ?? '') ?>"
                                                            data-loc="<?= htmlspecialchars($p['location_code'] ?? '') ?>"
                                                            data-category="<?= htmlspecialchars($p['category_name'] ?? '') ?>"
                                                            data-brand="<?= htmlspecialchars($p['brand_name'] ?? '') ?>">
                                                        <?= htmlspecialchars($p['product_name']) ?> (₹<?= number_format((float)$p['rate'], 2) ?>) | Qty: <?= number_format((float)$p['stock'], 2) ?> | Location: <?= htmlspecialchars($p['location_code'] ?: 'Unassigned') ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </optgroup>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <button type="button" class="btn btn-outline-secondary move_row_up" title="Move Up" style="border-radius: 6px; padding: 6px 8px; height: 38px;"><i class="fas fa-arrow-up"></i></button>
                                    <button type="button" class="btn btn-outline-secondary move_row_down" title="Move Down" style="border-radius: 6px; padding: 6px 8px; height: 38px;"><i class="fas fa-arrow-down"></i></button>
                                    <button type="button" class="btn btn-outline-danger remove_row" title="Remove Item" style="border-radius: 6px; padding: 6px 12px; height: 38px;">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Row 1 Meta: Chips, Badges & Allocator Button -->
                            <div class="meta-row d-flex flex-wrap align-items-center gap-2 mb-3">
                                <select name="length_label[]" class="form-select form-select-sm length_select" style="display:none; max-width: 240px; font-size: 12px; font-weight: 600; border-color: #93c5fd; background-color: #eff6ff; color: #1e40af;"><option value="" selected></option></select>
                                <select name="sell_by[]" class="form-select form-select-sm sell_by_select" style="display:none; max-width: 230px; font-size: 12px; font-weight: 600; border-color: #6ee7b7; background-color: #ecfdf5; color: #065f46;"><option value="" selected></option></select>
                                <span class="stock-chip stock-chip-display"><i class="fas fa-boxes"></i> Stock: -</span>
                                <span class="location-chip" style="font-size: 11px; color:#475569;"><i class="fas fa-map-marker-alt"></i> Yard: -</span>
                                <input type="hidden" class="stock_display">
                            </div>

                            <!-- Row 2: 4 Clean Columns (No side scrolling!) -->
                            <div class="row g-2 align-items-start">
                                <div class="col-md-3 col-6">
                                    <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Unit Mode</label>
                                    <input type="text" name="mode[]" class="form-control calc_mode" readonly placeholder="Auto" style="font-size: 12px; background: #f8fafc; height: 38px;">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Unit Rate (₹)</label>
                                    <input type="number" step="any" name="final_price[]" class="form-control final_price" required style="font-size: 13px; font-weight: 700; color: #0f766e; height: 38px;">
                                    <input type="hidden" name="base_price[]" class="base_price">
                                    <input type="hidden" name="adjustment[]" class="adjustment" value="0">
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Quantity</label>
                                    <input type="number" name="quantity[]" class="form-control qty" min="1" step="any" required style="font-size: 14px; font-weight: 700; height: 38px;">
                                    <span class="stock-warning text-warning" style="display:none; font-size: 10px; font-weight: 700;">Exceeds stock</span>
                                </div>
                                <div class="col-md-3 col-6">
                                    <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Subtotal (₹)</label>
                                    <input type="text" name="subtotal[]" class="form-control subtotal" readonly style="font-size: 14px; font-weight: 800; color: #0f766e; background: #f8fafc; height: 38px;">
                                </div>
                            </div>
                            <div class="mt-2">
                                <input type="text" name="item_description[]" class="form-control form-control-sm item_description" placeholder="Optional product description / cutting / finish notes..." style="font-size: 12px; background: #f8fafc;">
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-primary" id="add_product" style="border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-plus me-1"></i> Add Another Material
                        </button>
                    </div>
                </div>

                <!-- 3. Payment & Billing Details Card -->
                <div class="inv-card">
                    <div class="inv-card-header">
                        <h5><i class="fas fa-credit-card"></i> Payment & Terms</h5>
                    </div>
                    <div class="row">
                        <div class="col-md-3 col-6 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Invoice Date</label>
                            <input type="date" name="invoice_date" class="form-control" value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Due Date</label>
                            <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+15 days')) ?>">
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Payment Status</label>
                            <select name="payment_status" class="form-select">
                                <option value="unpaid">⏳ Unpaid</option>
                                <option value="paid">✅ Paid</option>
                                <option value="partial">💳 Partially Paid</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Delivery Status</label>
                            <select name="delivery_status" class="form-select">
                                <option value="pending">Pending</option>
                                <option value="dispatched">Dispatched</option>
                                <option value="delivered">Delivered</option>
                                <option value="delivered_unpaid">Delivered but unpaid</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-6 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Payment Method</label>
                            <select name="payment_method" class="form-select">
                                <option value="cash">💵 Cash</option>
                                <option value="upi">📱 UPI / QR</option>
                                <option value="bank_transfer">🏦 Bank Transfer (NEFT/RTGS)</option>
                                <option value="cheque">📝 Cheque</option>
                                <option value="credit">🤝 Credit / Ledger</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Notes / Remarks</label>
                            <input type="text" name="notes" class="form-control" placeholder="e.g. Delivered by truck MH-12. Goods verified.">
                        </div>
                    </div>
                </div>

            </div>

            <!-- RIGHT COLUMN (Sticky Summary) -->
            <div class="col-lg-4 col-12">
                <div class="sticky-summary">
                    <div class="summary-card">
                        <div class="summary-card-title">
                            <span><i class="fas fa-calculator me-1"></i> Order Summary</span>
                            <span class="badge bg-light text-dark" style="font-size: 11px;">INR (₹)</span>
                        </div>

                        <div class="summary-line">
                            <span>Materials Subtotal</span>
                            <strong>₹ <span id="itemsSubtotal">0.00</span></strong>
                        </div>

                        <!-- Transport / Logistics Adjustment Row -->
                        <div class="summary-line align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span>Transport / Logistics</span>
                                <div class="input-group input-group-sm" style="width: 105px;">
                                    <span class="input-group-text" style="padding: 2px 6px;">₹</span>
                                    <input type="number" name="transport_charges" id="transport_charges" class="form-control form-control-sm" step="1" min="0" value="0" style="padding: 2px 6px;" placeholder="0">
                                </div>
                            </div>
                            <strong style="color: #16845b;">+ ₹ <span id="transportAmt">0.00</span></strong>
                        </div>

                        <div class="summary-line" style="font-size: 12.5px; color: #475569;">
                            <span>Transport GST (18%)</span>
                            <strong style="color: #16845b;">+ ₹ <span id="transportGstAmt">0.00</span></strong>
                        </div>

                        <!-- Discount Adjustment Row -->
                        <div class="summary-line align-items-center">
                            <div class="d-flex align-items-center gap-2">
                                <span>Discount</span>
                                <div class="input-group input-group-sm" style="width: 110px;">
                                    <span class="input-group-text" style="padding: 2px 6px;">₹</span>
                                    <input type="number" name="discount" id="discount" class="form-control form-control-sm" min="0" step="any" value="0" style="padding: 2px 6px;">
                                </div>
                            </div>
                            <strong style="color: #c0392b;">- ₹ <span id="discountAmt">0.00</span></strong>
                        </div>

                        <!-- Grand Total -->
                        <div class="summary-line grand-total">
                            <span>Grand Total</span>
                            <strong>₹ <span id="grandTotalAmt">0.00</span></strong>
                        </div>

                        <input type="hidden" name="grand_total" id="grand_total_input" value="0.00">

                        <!-- Submission Button -->
                        <button type="submit" name="save_invoice" class="btn btn-gradient-submit" id="saveInvoiceBtn">
                            <i class="fas fa-check-circle me-1"></i> Create & Finalize Invoice
                        </button>

                        <div class="mt-3 p-2 text-center" style="background:#f8fafc; border-radius:6px; font-size:11px; color:#64748b;">
                            <i class="fas fa-boxes text-primary"></i> Stock will be deducted immediately upon invoice generation.
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>

</div>
</div>
</div>

<!-- Modal: Add New Customer Quick Popup -->
<div class="modal fade" id="newCustomerModal" tabindex="-1" aria-labelledby="newCustomerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background: linear-gradient(135deg, #1E5AA8 0%, #3b82f6 100%); color: #fff;">
                <h5 class="modal-title" id="newCustomerModalLabel" style="font-size: 16px; font-weight: 700; color: #fff;">
                    <i class="fas fa-user-plus me-1"></i> Add New Customer
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="quickCustomerForm">
                <div class="modal-body" style="padding: 20px;">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold" style="font-size: 13px; color: #334155;">Customer Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required placeholder="e.g., Rajesh Sharma / Apex Infra">
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; color: #334155;">Phone Number</label>
                            <input type="text" name="phone" class="form-control" placeholder="e.g., 9876543210">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; color: #334155;">Company / Firm Name</label>
                            <input type="text" name="company" class="form-control" placeholder="e.g., Apex Constructions">
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; color: #334155;">Contact Person</label>
                            <input type="text" name="contact_person" class="form-control" placeholder="e.g., Procurement Manager">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" style="font-size: 13px; color: #334155;">GST / Notes</label>
                            <input type="text" name="additional_info" class="form-control" placeholder="e.g., GSTIN / Site notes">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size: 13px; color: #334155;">Billing Address</label>
                        <textarea name="address" class="form-control" rows="2" placeholder="e.g., Plot 12, Industrial Area, Pune"></textarea>
                    </div>
                    <div id="quickCustomerError" class="alert alert-danger py-2 mt-2" style="display:none; font-size:13px;"></div>
                </div>
                <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="saveQuickCustomerBtn" style="font-weight: 600;">
                        <i class="fas fa-check me-1"></i> Save & Select Customer
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<?php include __DIR__ . '/../partials/bundle_meter_modal.php'; ?>

<script>
function renumberProductRows() {
    const rows = $('.product_row');
    rows.each(function(i) {
        $(this).find('.item-num-badge').text(i + 1);
    });
    const cnt = rows.length;
    $('#itemsCountBadge').text(cnt + (cnt === 1 ? ' item' : ' items'));
}

function quickAddSuggestedProduct(productId) {
    let targetRow = null;
    $('.product_row').each(function() {
        if (!$(this).find('.product_select').val()) {
            targetRow = $(this);
            return false;
        }
    });
    if (!targetRow) {
        $('#add_product').trigger('click');
        targetRow = $('.product_row:last');
    }
    targetRow.find('.product_select').val(String(productId)).trigger('change');
}

function initProductSelect2(context) {
    const target = context ? $(context).find('.product_select') : $('.product_select');
    target.each(function() {
        if ($(this).hasClass('select2-hidden-accessible')) {
            $(this).select2('destroy');
        }
        $(this).select2({
            placeholder: '-- Search & Select Material --',
            allowClear: true,
            width: '100%',
            matcher: window.smartProductMatcher,
            sorter: window.smartProductSorter
        });
        $(this).off('select2:select').on('select2:select', function(e) {
            if (typeof window.recordRecentProductPick === 'function') window.recordRecentProductPick(e.params?.data?.id);
        });
        $(this).off('select2:open').on('select2:open', function() {
            const sf = document.querySelector('.select2-container--open .select2-search__field');
            if (sf) sf.focus();
        });
    });
}

$(document).ready(function() {
    // Customer Selection handler
    $('#customer_select').on('change', function() {
        const customerId = $(this).val();
        if (customerId) {
            $.getJSON('/api/get_customer.php', { id: customerId }, function(data) {
                if (data.error) {
                    alert('Error: ' + data.error);
                    return;
                }
                $('#client_phone').val(data.phone || '');
                $('#client_company').val(data.company || '');
                $('#client_address').val(data.address || '');
                $('#contact_person').val(data.contact_person || '');

                $('#lblPhone').text(data.phone || 'N/A');
                $('#lblCompany').text(data.company || 'N/A');
                $('#lblContact').text(data.contact_person || 'N/A');
                $('#lblAddress').text(data.address || 'N/A');

                $('#customerPreview').slideDown(200);
            }).fail(function() {
                // Fallback direct AJAX if api route differs
                $.getJSON('../../api/get_customer.php', { id: customerId }, function(data) {
                    $('#client_phone').val(data.phone || '');
                    $('#client_company').val(data.company || '');
                    $('#client_address').val(data.address || '');
                    $('#contact_person').val(data.contact_person || '');

                    $('#lblPhone').text(data.phone || 'N/A');
                    $('#lblCompany').text(data.company || 'N/A');
                    $('#lblContact').text(data.contact_person || 'N/A');
                    $('#lblAddress').text(data.address || 'N/A');

                    $('#customerPreview').slideDown(200);
                });
            });
        } else {
            $('#client_phone, #client_company, #client_address, #contact_person').val('');
            $('#customerPreview').slideUp(200);
        }
    });

    initProductSelect2();
    setTimeout(function() { initProductSelect2(); renumberProductRows(); }, 50);

    // Handle Quick Customer Form Submit via AJAX
    $('#quickCustomerForm').on('submit', function(e) {
        e.preventDefault();
        const $form = $(this);
        const $btn = $('#saveQuickCustomerBtn');
        const $err = $('#quickCustomerError');
        $err.hide();

        $btn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i> Saving…');

        $.ajax({
            url: '/api/add_customer_ajax.php',
            type: 'POST',
            data: $form.serialize(),
            dataType: 'json',
            success: function(res) {
                $btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Save & Select Customer');
                if (res.error) {
                    $err.text(res.error).show();
                    return;
                }

                // Format label
                let label = res.name;
                if (res.company) label += ' (' + res.company + ')';
                if (res.phone) label += ' - ' + res.phone;

                // Add to customer select and select it
                const newOpt = new Option(label, res.id, true, true);
                $('#customer_select').append(newOpt).val(res.id).trigger('change');

                // Close modal
                const modalEl = document.getElementById('newCustomerModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();

                // Reset form
                $form[0].reset();
            },
            error: function(xhr) {
                $btn.prop('disabled', false).html('<i class="fas fa-check me-1"></i> Save & Select Customer');
                let msg = 'Failed to save customer.';
                try {
                    const parsed = JSON.parse(xhr.responseText);
                    if (parsed.error) msg = parsed.error;
                } catch(err) {}
                $err.text(msg).show();
            }
        });
    });

    if ($('#customer_select').val()) {
        $('#customer_select').trigger('change');
    }
});

const productLengthStockMap = <?= json_encode($lengthStockMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function isLengthClassifiedCat(cat) {
    const n = String(cat || '').trim().toLowerCase();
    return n === 'angle i beam flat & s/r bars' || n === 'a.i.f.b' || (n.includes('angle') && n.includes('beam') && n.includes('flat'));
}

function applySelectedLengthToRow(row, lengthObj, fallbackRate, fallbackWeight, fallbackStock, loc) {
    const rate = (lengthObj && parseFloat(lengthObj.rate) > 0) ? parseFloat(lengthObj.rate) : fallbackRate;
    const weight = (lengthObj && parseFloat(lengthObj.weight_per_piece) > 0) ? parseFloat(lengthObj.weight_per_piece) : fallbackWeight;
    const stock = lengthObj ? (parseFloat(lengthObj.quantity) || 0) : fallbackStock;

    row.find('.base_price').val(rate.toFixed(2));
    row.find('.stock_display').val(stock);
    row.data('stock', stock);
    row.data('weight', weight);

    const stockChip = row.find('.stock-chip-display');
    const lenPrefix = lengthObj ? (lengthObj.length_label + ' Stock: ') : 'In Stock: ';
    if (stock <= 0) {
        stockChip.addClass('low').html('<i class="fas fa-exclamation-triangle"></i> ' + (lengthObj ? lengthObj.length_label + ': ' : '') + 'Out of Stock');
    } else {
        stockChip.removeClass('low').html('<i class="fas fa-boxes"></i> ' + lenPrefix + stock);
    }

    let yardText = '<i class="fas fa-map-marker-alt"></i> Yard: ' + loc;
    if (weight > 0) {
        yardText += ' &middot; ' + weight + ' kg/pc';
    }
    row.find('.location-chip').html(yardText);

    const adj = parseFloat(row.find('.adjustment').val()) || 0;
    const mode = row.data('mode') || 'per_piece';
    let unitRate = rate;
    let formulaText = '';
    if ((mode === 'weight_x_cost' || mode === 'Weight x Cost') && weight > 0) {
        unitRate = rate * weight;
        formulaText = `Base: ₹${rate.toFixed(2)} × ${weight}kg`;
    } else if (mode === 'per_foot') {
        const selOpt = row.find('.product_select option:selected');
        const lenTxt = (lengthObj && lengthObj.length_label) ? lengthObj.length_label : (row.find('.length_select').val() || '');
        const szTxt = String(lenTxt + ' ' + (selOpt.data('size') || '') + ' ' + (selOpt.text() || ''));
        const ftMatch = szTxt.match(/(\d+(?:\.\d+)?)\s*ft/i);
        const sizeFt = ftMatch ? parseFloat(ftMatch[1]) : 0;
        if (sizeFt > 0) {
            unitRate = rate * sizeFt;
            formulaText = `Base: ₹${rate.toFixed(2)} × ${sizeFt}ft`;
        }
    }
    row.data('formulaText', formulaText);
    row.find('.base_price').val(unitRate.toFixed(2));
    row.find('.final_price').val((unitRate + adj).toFixed(2));
    recalcRow(row);
}

// Product selection logic
$(document).on('change', '.product_select', function () {
    const row = $(this).closest('.product_row');
    const selectedOption = $(this).find('option:selected');
    const productId = $(this).val();
    const lenSelect = row.find('.length_select');
    const sellBySel = row.find('.sell_by_select');

    if (!productId) {
        row.find('.base_price, .calc_mode, .stock_display, .final_price, .subtotal').val('');
        row.find('.stock-chip-display').html('<i class="fas fa-boxes"></i> Stock: -').removeClass('low');
        row.find('.location-chip').html('<i class="fas fa-map-marker-alt"></i> Yard: -');
        lenSelect.hide().html('<option value="" selected></option>');
        sellBySel.hide().html('<option value="" selected></option>');
        row.data('stock', 0);
        return;
    }

    const rate = parseFloat(selectedOption.data('rate')) || 0;
    const bundleRate = parseFloat(selectedOption.data('bundle-rate')) || 0;
    const mode = selectedOption.data('mode') || 'per_piece';
    const weight = parseFloat(String(selectedOption.data('weight') || '').replace(/[^0-9.]/g, '')) || 0;
    const stock = parseFloat(selectedOption.data('stock')) || 0;
    const loc = selectedOption.data('loc') || 'Unassigned';
    const cat = selectedOption.data('category') || '';

    const modeLabels = {
        'weight_x_cost': 'Weight × Rate',
        'per_piece': 'Per Piece',
        'per_bundle': 'Per Bundle',
        'per_meter': 'Per Meter',
        'per_foot': 'Per Foot'
    };
    const modeText = modeLabels[mode] || mode;

    row.find('.calc_mode').val(modeText);
    row.data('mode', mode);
    row.data('fallbackRate', rate);
    row.data('bundleRate', bundleRate);
    row.data('fallbackWeight', weight);
    row.data('fallbackStock', stock);
    row.data('loc', loc);

    if (mode === 'per_meter') {
        sellBySel.empty();
        sellBySel.append(`<option value="meter">Sell By: Meter (₹${rate.toFixed(2)}/m)</option>`);
        sellBySel.append(`<option value="bundle">Sell By: Full Bundle/Roll${bundleRate > 0 ? ' (₹' + bundleRate.toFixed(2) + ')' : ''}</option>`);
        sellBySel.val('meter').show();
    } else {
        sellBySel.hide().html('<option value="" selected></option>');
    }

    const curQty = parseFloat(row.find('.qty').val());
    if (!curQty || curQty <= 0) {
        row.find('.qty').val(1);
    }

    const lengths = productLengthStockMap[productId] || [];
    if (lengths.length > 0) {
        lenSelect.empty();
        lengths.forEach((l, idx) => {
            const wtTxt = l.weight_per_piece > 0 ? ` | ${l.weight_per_piece} kg` : '';
            const opt = $('<option></option>')
                .val(l.length_label)
                .text(`${l.length_label} (Stock: ${l.quantity}${wtTxt})`)
                .data('lengthObj', l);
            if (idx === 0) opt.prop('selected', true);
            lenSelect.append(opt);
        });
        lenSelect.show();
        applySelectedLengthToRow(row, lengths[0], rate, weight, stock, loc);
    } else {
        lenSelect.hide().html('<option value="" selected></option>');
        applySelectedLengthToRow(row, null, rate, weight, stock, loc);
    }
});

$(document).on('change', '.sell_by_select', function () {
    const row = $(this).closest('.product_row');
    const sb = $(this).val();
    const meterRate = parseFloat(row.data('fallbackRate')) || 0;
    const bundleRate = parseFloat(row.data('bundleRate')) || 0;
    const adj = parseFloat(row.find('.adjustment').val()) || 0;
    const chosenRate = (sb === 'bundle') ? (bundleRate > 0 ? bundleRate : meterRate) : meterRate;
    row.find('.calc_mode').val(sb === 'bundle' ? 'Per Bundle' : 'Per Meter');
    row.find('.base_price').val(chosenRate.toFixed(2));
    row.find('.final_price').val((chosenRate + adj).toFixed(2));
    recalcRow(row);
});

$(document).on('change', '.length_select', function () {
    const row = $(this).closest('.product_row');
    const opt = $(this).find('option:selected');
    const lengthObj = opt.data('lengthObj') || null;
    applySelectedLengthToRow(
        row,
        lengthObj,
        parseFloat(row.data('fallbackRate')) || 0,
        parseFloat(row.data('fallbackWeight')) || 0,
        parseFloat(row.data('fallbackStock')) || 0,
        row.data('loc') || 'Unassigned'
    );
});

// Adjustment input handler
$(document).on('input', '.adjustment', function () {
    const row = $(this).closest('.product_row');
    const base = parseFloat(row.find('.base_price').val()) || 0;
    const adj = parseFloat($(this).val()) || 0;
    row.find('.final_price').val((base + adj).toFixed(2));
    recalcRow(row);
});

// Final price or quantity changes
$(document).on('input', '.final_price, .qty', function () {
    const row = $(this).closest('.product_row');
    recalcRow(row);
});

function recalcRow(row) {
    const unitRate = parseFloat(row.find('.final_price').val()) || 0;
    const qty = parseFloat(row.find('.qty').val()) || 0;
    const stock = parseFloat(row.data('stock')) || 0;

    const subtotal = unitRate * qty;
    row.find('.subtotal').val(subtotal.toFixed(2));

    let urBadge = row.find('.unit-rate-pill');
    if (urBadge.length === 0) {
        row.find('.final_price').closest('div').append('<div class="unit-rate-pill text-muted mt-1" style="font-size:11px;"></div>');
        urBadge = row.find('.unit-rate-pill');
    }
    const formulaText = row.data('formulaText') || '';
    if (row.find('.product_select').val() && formulaText) {
        urBadge.text(formulaText).show();
    } else {
        urBadge.hide();
    }

    if (qty > stock && row.find('.product_select').val()) {
        row.find('.stock-warning').show();
    } else {
        row.find('.stock-warning').hide();
    }

    recalcAll();
}

function recalcAll() {
    let subtotalSum = 0;
    $('.product_row').each(function () {
        subtotalSum += parseFloat($(this).find('.subtotal').val()) || 0;
    });

    const discountAmt = Math.max(0, parseFloat($('#discount').val()) || 0);
    const transportAmt = parseFloat($('#transport_charges').val()) || 0;
    const transportGst = Math.round(transportAmt * 0.18 * 100) / 100;
    const grandTotal = subtotalSum + transportAmt + transportGst - discountAmt;

    $('#itemsSubtotal').text(subtotalSum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#transportAmt').text(transportAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#transportGstAmt').text(transportGst.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#discountAmt').text(discountAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#grandTotalAmt').text(grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#grand_total_input').val(grandTotal.toFixed(2));
}

$('#transport_charges, #discount').on('input', recalcAll);

// Add Row
$('#add_product').click(function () {
    let row = $('.product_row:first').clone();
    row.find('input').val('');
    row.find('.adjustment').val('0');
    row.find('.bundle-alloc-btn').remove();
    row.find('.bundle-alloc-badge').remove();
    row.find('input[name="bundle_allocation[]"]').remove();
    row.find('.select2-container').remove();
    row.find('select.product_select').removeClass('select2-hidden-accessible').val('').show();
    row.find('.length_select').hide().html('<option value="" selected></option>');
    row.find('.sell_by_select').hide().html('<option value="" selected></option>');
    row.find('.stock-chip-display').html('<i class="fas fa-boxes"></i> Stock: -').removeClass('low');
    row.find('.location-chip').html('<i class="fas fa-map-marker-alt"></i> Yard: -');
    row.find('.stock-warning').hide();
    row.removeData('stock').removeData('mode').removeData('weight');
    $('#product_rows').append(row);
    initProductSelect2(row);
    renumberProductRows();
});

// Remove Row
$(document).on('click', '.remove_row', function () {
    if ($('.product_row').length > 1) {
        $(this).closest('.product_row').remove();
        recalcAll();
        renumberProductRows();
    } else {
        alert('Invoice must contain at least one line item.');
    }
});

// Move Row Up / Down
$(document).on('click', '.move_row_up, .move_row_down', function () {
    const row = $(this).closest('.product_row');
    const isUp = $(this).hasClass('move_row_up');
    const sibling = isUp ? row.prev('.product_row') : row.next('.product_row');
    if (!sibling.length) return;

    const sel = row.find('select.product_select');
    const val = sel.val();
    if (sel.hasClass('select2-hidden-accessible')) {
        sel.select2('destroy');
    }
    if (isUp) {
        sibling.before(row);
    } else {
        sibling.after(row);
    }
    sel.val(val);
    initProductSelect2(row);
    renumberProductRows();
});

// Form Submit Validation
$('#invoiceForm').on('submit', function (e) {
    let hasZeroQty = false;

    $('.product_row').each(function () {
        const prod = $(this).find('.product_select').val();
        if (prod) {
            const qty = parseFloat($(this).find('.qty').val()) || 0;
            if (qty <= 0) {
                hasZeroQty = true;
            }
        }
    });

    if (hasZeroQty) {
        e.preventDefault();
        alert('Please enter a valid quantity greater than 0 for all selected products.');
    }
});
</script>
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
<script src="<?= $assets_path ?? '../../../public/assets/' ?>js/draft_guard.js"></script>
<script>
$(function() {
    initDraftGuard({
        formSelector: '#invoiceForm',
        draftKey: 'omsai_draft_invoice',
        addRowSelector: '#add_product',
        rowSelector: '.product_row'
    });
});
</script>
</body>
</html>
