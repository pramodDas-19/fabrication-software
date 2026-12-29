<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<link rel="stylesheet" href="<?= $assets_path ?>css/custom.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
    :root {
        --primary: #1E5AA8;
        --primary-light: #5dade2;
        --secondary: #F08A2E;
        --success: #27ae60;
        --danger: #e74c3c;
        --surface: #ffffff;
        --background: #f8f9fa;
        --border: #e9ecef;
        --text: #2c3e50;
        --text-muted: #6c757d;
    }

    .purchase-container {
        max-width: 1120px;
        margin: 0 auto;
        padding: 24px 20px 48px;
    }
    .line-item-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 22px;
        margin-bottom: 24px;
    }
    .line-item-info {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        color: #1e40af;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 13px;
        margin-bottom: 16px;
    }
    .items-table-wrap {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        overflow-x: auto;
        background: #ffffff;
    }
    .items-table-wrap table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13.5px;
    }
    .items-table-wrap th {
        background: #f1f5f9;
        color: #475569;
        font-weight: 600;
        font-size: 12px;
        text-transform: uppercase;
        letter-spacing: 0.03em;
        padding: 12px 14px;
        text-align: left;
        border-bottom: 1px solid #e2e8f0;
    }
    .items-table-wrap td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
    }
    .btn-remove-line {
        background: #fee2e2;
        color: #dc2626;
        border: none;
        width: 28px;
        height: 28px;
        border-radius: 6px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
    }
    .btn-remove-line:hover {
        background: #dc2626;
        color: #ffffff;
    }
    .btn-group {
        display: flex;
        justify-content: flex-end;
        gap: 12px;
        padding: 18px 24px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
    }

    .purchase-header {
        text-align: center;
        margin-bottom: 30px;
    }

    .purchase-header h1 {
        font-size: 28px;
        font-weight: 700;
        color: var(--primary);
        margin-bottom: 8px;
    }

    .purchase-header p {
        color: var(--text-muted);
        font-size: 14px;
    }

    /* Step Progress */
    .step-progress {
        display: flex;
        justify-content: space-between;
        margin-bottom: 30px;
        position: relative;
    }

    .step-progress::before {
        content: '';
        position: absolute;
        top: 20px;
        left: 0;
        right: 0;
        height: 2px;
        background: var(--border);
        z-index: 1;
    }

    .step-item {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        z-index: 2;
        flex: 1;
    }

    .step-circle {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        background: var(--surface);
        border: 2px solid var(--border);
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        color: var(--text-muted);
        transition: all 0.3s ease;
    }

    .step-item.active .step-circle {
        background: var(--primary);
        border-color: var(--primary);
        color: white;
    }

    .step-item.completed .step-circle {
        background: var(--success);
        border-color: var(--success);
        color: white;
    }

    .step-label {
        margin-top: 8px;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        text-align: center;
    }

    .step-item.active .step-label {
        color: var(--primary);
    }

    .step-item.completed .step-label {
        color: var(--success);
    }

    /* Form Cards */
    .form-card {
        background: var(--surface);
        border-radius: 12px;
        border: 1px solid var(--border);
        box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        margin-bottom: 20px;
        overflow: hidden;
    }

    .form-card-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        color: white;
        padding: 16px 24px;
    }

    .form-card-header h3 {
        font-size: 18px;
        font-weight: 700;
        margin: 0;
    }

    .form-card-header p {
        font-size: 13px;
        opacity: 0.9;
        margin: 4px 0 0 0;
    }

    .form-card-body {
        padding: 24px;
    }

    .form-row {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 20px;
        margin-bottom: 20px;
    }

    .form-row.span-2 {
        grid-template-columns: repeat(2, 1fr);
    }

    .form-row.span-3 {
        grid-template-columns: 1fr;
    }

    .form-group {
        margin-bottom: 16px;
    }

    .form-group label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: var(--text);
        margin-bottom: 6px;
    }

    .form-group label .required {
        color: var(--danger);
    }

    .form-control {
        width: 100%;
        padding: 10px 14px;
        border: 1px solid var(--border);
        border-radius: 8px;
        font-size: 14px;
        transition: all 0.2s ease;
    }

    .form-control:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(30, 90, 168, 0.1);
    }

    .form-control[readonly], .form-control:disabled {
        background: var(--background);
        cursor: default;
    }

    textarea.form-control {
        resize: vertical;
        min-height: 80px;
    }

    /* Select2 custom styling */
    .select2-container {
        width: 100% !important;
    }
    .select2-container .select2-selection--single {
        height: 44px !important;
        border: 1px solid var(--border) !important;
        border-radius: 8px !important;
        display: flex;
        align-items: center;
        background: white;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px !important;
        padding-left: 14px !important;
        font-size: 14px;
        color: var(--text);
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px !important;
        right: 10px !important;
    }
    .select2-container--focus .select2-selection--single,
    .select2-container--open .select2-selection--single {
        border-color: var(--primary) !important;
        box-shadow: 0 0 0 3px rgba(30, 90, 168, 0.1) !important;
    }
    .select2-dropdown {
        border: 1px solid var(--border) !important;
        border-radius: 8px !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12) !important;
        z-index: 9999 !important;
    }
    .select2-search--dropdown {
        padding: 8px !important;
    }
    .select2-search--dropdown .select2-search__field {
        border: 1px solid var(--border) !important;
        border-radius: 6px !important;
        padding: 8px 12px !important;
        outline: none !important;
        width: 100% !important;
    }
    .select2-container--default .select2-results__option--highlighted[aria-selected] {
        background: var(--primary) !important;
        color: white !important;
    }

    /* Buttons */
    .btn-group {
        display: flex;
        gap: 12px;
        justify-content: flex-end;
        padding: 20px 24px;
        border-top: 1px solid var(--border);
        background: var(--background);
    }

    .btn {
        padding: 12px 24px;
        border-radius: 8px;
        font-size: 14px;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        border: none;
    }

    .btn-primary {
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        color: white;
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 90, 168, 0.3);
    }

    .btn-secondary {
        background: white;
        color: var(--text);
        border: 1px solid var(--border);
    }

    .btn-secondary:hover {
        background: var(--background);
        border-color: #adb5bd;
    }

    .btn-success {
        background: var(--success);
        color: white;
    }

    .btn-success:hover {
        filter: brightness(0.9);
    }

    /* Line item builder */
    .line-item-card {
        border: 1px dashed var(--border);
        border-radius: 10px;
        padding: 20px;
        background: var(--background);
        margin-bottom: 24px;
    }

    .line-item-info {
        background: #ebf5fb;
        border: 1px solid rgba(30, 90, 168, 0.2);
        border-radius: 8px;
        padding: 10px 14px;
        margin-bottom: 16px;
        font-size: 13px;
        color: var(--text);
    }

    .items-table-wrap {
        overflow-x: auto;
    }

    #itemsTable, #summaryItemsTable {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    #itemsTable th, #itemsTable td,
    #summaryItemsTable th, #summaryItemsTable td {
        padding: 10px 12px;
        border-bottom: 1px solid var(--border);
        text-align: left;
        white-space: nowrap;
    }

    #itemsTable thead th, #summaryItemsTable thead th {
        background: var(--background);
        color: var(--text-muted);
        font-weight: 700;
        font-size: 12px;
        text-transform: uppercase;
    }

    #itemsTable tfoot td {
        border-top: 2px solid var(--border);
        border-bottom: none;
    }

    .btn-remove-line {
        padding: 4px 10px;
        font-size: 12px;
        border-radius: 6px;
        background: #fdecea;
        color: var(--danger);
        border: 1px solid rgba(231, 76, 60, 0.3);
        cursor: pointer;
    }

    .btn-remove-line:hover {
        background: var(--danger);
        color: white;
    }

    /* Summary Card */
    .summary-card {
        background: linear-gradient(135deg, #d4efdf 0%, #a9dfbf 100%);
        border-radius: 12px;
        padding: 24px;
        margin-top: 20px;
    }

    .summary-card h3 {
        font-size: 18px;
        font-weight: 700;
        color: var(--success);
        margin: 0 0 16px 0;
    }

    .summary-item {
        display: flex;
        justify-content: space-between;
        padding: 8px 0;
        border-bottom: 1px solid rgba(0,0,0,0.1);
    }

    .summary-item:last-child {
        border-bottom: none;
    }

    .summary-label {
        font-weight: 600;
        color: var(--text);
    }

    .summary-value {
        font-weight: 700;
        color: var(--primary);
    }

    /* Step visibility */
    .step-content {
        display: none;
    }

    .step-content.active {
        display: block;
    }

    @media (max-width: 768px) {
        .form-row {
            grid-template-columns: 1fr;
        }
        .form-row.span-2 {
            grid-template-columns: 1fr;
        }
        .step-progress {
            flex-wrap: wrap;
        }
        .step-item {
            min-width: 80px;
            margin-bottom: 8px;
        }
    }
    .select2-container--default .select2-results__group {
        background: linear-gradient(90deg, #eff6ff 0%, #dbeafe 100%);
        color: #1E5AA8;
        font-weight: 800;
        font-size: 12.5px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 8px 12px;
        border-left: 4px solid #F08A2E;
        border-top: 1px solid #bfdbfe;
        border-bottom: 1px solid #bfdbfe;
        margin-top: 2px;
    }
</style>

<body>
<div id="global-loader"><div class="whirly-loader"></div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content">
<div class="purchase-container">

    <div class="purchase-header">
        <h1>📦 Purchase Entry</h1>
        <p>Stock Replenishment Workflow - Add one or more products received in this shipment</p>
    </div>

    <!-- Step Progress -->
    <div class="step-progress">
        <div class="step-item active" id="step1-indicator">
            <div class="step-circle">1</div>
            <div class="step-label">Invoice Details</div>
        </div>
        <div class="step-item" id="step2-indicator">
            <div class="step-circle">2</div>
            <div class="step-label">Add Products</div>
        </div>
        <div class="step-item" id="step3-indicator">
            <div class="step-circle">3</div>
            <div class="step-label">Review</div>
        </div>
        <div class="step-item" id="step4-indicator">
            <div class="step-circle">4</div>
            <div class="step-label">Complete</div>
        </div>
    </div>

    <form id="purchaseForm">
        <!-- Step 1: Invoice Details -->
        <div class="step-content active" id="step1">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 1: Invoice & Supplier Details</h3>
                    <p>Enter the invoice information from your supplier</p>
                </div>
                <div class="form-card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Supplier Name <span class="required">*</span></label>
                            <input type="text" name="supplier_name" list="supplierSuggestions" class="form-control" required placeholder="e.g., Tata Bluescope / JSW Steel Ltd">
                            <datalist id="supplierSuggestions">
                                <option value="JSW Steel Ltd">
                                <option value="Tata Bluescope Steel Ltd">
                                <option value="EcoPro Industries">
                                <option value="Laxmi Tube Mills">
                                <option value="SAIL Structural Steel">
                                <option value="National Fasteners">
                            </datalist>
                        </div>
                        <div class="form-group">
                            <label>Invoice Number <span class="required">*</span></label>
                            <div class="input-group">
                                <input type="text" name="invoice_number" id="invoiceNumberInput" class="form-control" required value="<?= 'PINV-' . date('ymd') . '-' . rand(100, 999) ?>">
                                <button type="button" class="btn btn-outline-secondary" onclick="generateNewInvoiceNo()" title="Generate New Invoice Number">
                                    <i class="fas fa-sync-alt"></i>
                                </button>
                            </div>
                        </div>
                        
                    </div>
                    <div class="form-row span-3">
                        <div class="form-group">
                            <label>Invoice Date <span class="required">*</span></label>
                            <input type="date" name="invoice_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-row span-2">
                        <div class="form-group">
                            <label>Delivery Details</label>
                            <textarea name="delivery_details" class="form-control" placeholder="e.g., Material unloaded safely in yard"></textarea>
                        </div>
                        <div class="form-group">
                            <label>Driver Name</label>
                            <input type="text" name="driver_name" class="form-control" placeholder="e.g., Logistics Driver Name">
                        </div>
                    </div>
                    <div class="form-row">
                        
                        <div class="form-group">
                            <label>Vehicle Number</label>
                            <input type="text" name="vehicle_number" class="form-control" placeholder="e.g., MH-12-AB-1234">
                        </div>
                        <div class="form-group">
                            <label>Driver Contact</label>
                            <input type="text" name="driver_contact" class="form-control" placeholder="e.g., 9876543210">
                        </div>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-primary" onclick="goToStep(2)">Next: Add Products →</button>
                </div>
            </div>
        </div>

        <!-- Step 2: Add Products (multiple) -->
        <div class="step-content" id="step2">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 2: Add Products to Invoice</h3>
                    <p>Select product first. Its category and sub-category will display automatically. All inputs are manual.</p>
                </div>
                <div class="form-card-body">
                    <div class="line-item-card">
                        <div class="form-row span-3">
                            <div class="form-group">
                                <label>Product <span class="required">*</span></label>
                                <select id="lineProduct" class="form-control select2">
                                    <option value="">Loading products…</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row span-2">
                            <div class="form-group">
                                <label>Category</label>
                                <input type="text" id="lineCategory" class="form-control" readonly placeholder="Auto-filled from product">
                            </div>
                            <div class="form-group">
                                <label>Sub-Category</label>
                                <input type="text" id="lineSubcategory" class="form-control" readonly placeholder="Auto-filled from product">
                            </div>
                        </div>
                        <div class="line-item-info" id="lineProductInfo" style="display:none;"></div>
                        <input type="hidden" id="lineRate" value="0">
                        <div class="form-row">
                            <div class="form-group">
                                <label id="lineQuantityLabel">Quantity Received <span class="required">*</span></label>
                                <input type="number" id="lineQuantity" class="form-control" min="1" placeholder="e.g. 50">
                            </div>
                            <div class="form-group" id="lengthFieldWrapper" style="display:none;">
                                <label>Length (ft) <span class="required">*</span></label>
                                <select id="lineLength" class="form-control" onchange="onLineLengthChange()">
                                    <option value="">Select length…</option>
                                    <option value="18 ft">18 ft</option>
                                    <option value="19 ft">19 ft</option>
                                    <option value="20 ft">20 ft</option>
                                    <option value="21 ft">21 ft</option>
                                    <option value="22 ft">22 ft</option>
                                    <option value="custom">Custom / Other (ft)</option>
                                </select>
                                <input type="text" id="lineLengthCustom" class="form-control mt-1" style="display:none;" placeholder="e.g. 12 ft or 24 ft" oninput="syncWeightForSelectedLength()">
                            </div>
                            <div class="form-group" id="weightFieldWrapper">
                                <label>Weight per Piece (kg) <span style="font-weight:400; color:#64748b;">(Optional)</span></label>
                                <input type="number" step="0.001" id="lineWeightPerPiece" class="form-control" placeholder="Optional — e.g. 12.50">
                            </div>
                            <div class="form-group" id="bundleMeterWrapper" style="display:none;">
                                <label>Meters per Bundle <span class="required">*</span></label>
                                <input type="number" step="0.01" min="0.1" id="lineBundleMeters" class="form-control" placeholder="e.g. 10 or 15">
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Storage Location <span class="required">*</span></label>
                                <select id="lineLocation" class="form-control">
                                    <option value="">Loading locations…</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label>Description <span style="font-weight:400; color:#64748b;">(Optional)</span></label>
                                <input type="text" id="lineNotes" class="form-control" placeholder="Optional description for this item">
                            </div>
                        </div>
                        <div style="text-align: right;">
                            <button type="button" class="btn btn-success" onclick="addLineItem()">Add Product to Purchase Invoice</button>
                        </div>
                    </div>

                    <div id="lineAddedMsg" style="display:none; background: #d4efdf; border: 1px solid #27ae60; color: #1e7e42; border-radius: 8px; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; font-weight: 600;"></div>

                    <h4 style="font-size: 15px; color: var(--primary); margin-bottom: 12px;">🧾 Products in this Invoice (<span id="itemsCount">0</span>)</h4>
                    <div class="items-table-wrap">
                        <table id="itemsTable">
                            <thead>
                                <tr>
                                    <th>#</th><th>Product</th><th>Category</th><th>Qty</th><th>Weight/Pc</th><th>Total Wt (kg)</th><th>Location</th><th>Description</th><th></th>
                                </tr>
                            </thead>
                            <tbody id="itemsTableBody">
                                <tr id="noItemsRow"><td colspan="9" style="text-align:center; color:#999;">No products added yet.</td></tr>
                            </tbody>
                            <tfoot>
                                <tr style="font-weight:700; background:#f8fafc;">
                                    <td colspan="3">Totals</td>
                                    <td id="totalsQty">0</td>
                                    <td>-</td>
                                    <td id="totalsWeight">0.00 kg</td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(1)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(3)">Next: Review →</button>
                </div>
            </div>
        </div>

        <!-- Step 3: Review -->
        <div class="step-content" id="step3">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 3: Review & Confirm</h3>
                    <p>Review all details and choose submission option</p>
                </div>
                <div class="form-card-body">
                    <div class="summary-card">
                        <h3>📋 Purchase Entry Summary</h3>

                        <!-- Invoice Details -->
                        <div style="margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid rgba(0,0,0,0.1);">
                            <h4 style="font-size: 14px; color: #1E5AA8; margin: 0 0 12px 0;">📄 Invoice Information</h4>
                            <div class="summary-item">
                                <span class="summary-label">Supplier:</span>
                                <span class="summary-value" id="summarySupplier"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Invoice Number:</span>
                                <span class="summary-value" id="summaryInvoice"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Invoice Date:</span>
                                <span class="summary-value" id="summaryInvoiceDate"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Pricing Status:</span>
                                <span class="summary-value" style="color:#d97706;">To be entered by Admin during Approval</span>
                            </div>
                        </div>

                        <!-- Product Details -->
                        <div>
                            <h4 style="font-size: 14px; color: #1E5AA8; margin: 0 0 12px 0;">📦 Products (<span id="summaryItemsCount"></span>)</h4>
                            <div class="items-table-wrap">
                                <table id="summaryItemsTable">
                                    <thead>
                                        <tr><th>Product</th><th>Category</th><th>Qty</th><th>Weight/Pc</th><th>Total Wt</th><th>Location</th><th>Description</th></tr>
                                    </thead>
                                    <tbody id="summaryItemsBody"></tbody>
                                </table>
                            </div>
                            <div class="summary-item" style="margin-top: 12px;">
                                <span class="summary-label">Total Quantity:</span>
                                <span class="summary-value" id="summaryTotalQty"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Weight:</span>
                                <span class="summary-value" id="summaryTotalWeight"></span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 20px;">
                        <label>⚠️ Unified Pricing Rule:</label>
                        <div style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 12px; font-size: 13px; color: #856404;">
                            Submitting this purchase entry will forward it to the Admin Approval queue. Stock and warehouse locations will be updated once approved by the Admin.
                        </div>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(2)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="savePurchaseEntry('request_approval')">⏳ Submit for Admin Approval</button>

                </div>
            </div>
        </div>

        <!-- Step 4: Complete -->
        <div class="step-content" id="step4">
            <div class="form-card">
                <div class="form-card-body" style="text-align: center; padding: 60px 24px;">
                    <div id="finalStatusIcon" style="font-size: 64px; margin-bottom: 20px;">✅</div>
                    <h2 id="finalStatusTitle" style="color: var(--success); margin-bottom: 16px;">Stock Successfully Updated!</h2>
                    <p id="finalStatusDesc" style="color: var(--text-muted); margin-bottom: 24px;">
                        The inventory has been updated and pricing has been unified for every product in this invoice.
                    </p>
                    <div class="summary-card" style="text-align: left; max-width: 500px; margin: 0 auto;">
                        <h3>Summary:</h3>
                        <div class="summary-item">
                            <span class="summary-label">Status:</span>
                            <span class="summary-value" id="finalApprovalStatusBadge">Approved</span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Products Added:</span>
                            <span class="summary-value" id="finalItemsCount"></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Total Stock Added:</span>
                            <span class="summary-value" id="finalQuantity"></span>
                        </div>
                        <div style="margin-top: 12px;">
                            <span class="summary-label">New Rates Applied:</span>
                            <ul id="finalPricesList" style="margin: 8px 0 0 0; padding-left: 20px; font-weight: 700; color: var(--primary);"></ul>
                        </div>
                    </div>
                    <div style="margin-top: 32px; display: flex; justify-content: center; gap: 12px;">
                        <button type="button" class="btn btn-primary" onclick="resetForm()">Add Another Entry</button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='/index.php'">Exit</button>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div>
</div>
</div>
</div>

<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script>
<script src="<?= $assets_path ?>plugins/select2/js/select2.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.slimscroll.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>

<script>
let currentStep = 1;
const totalSteps = 4;
let locationsData = [];
let lineProductsMap = {};
let lineProducts = [];
let purchaseItems = [];

function generateNewInvoiceNo() {
    const d = new Date();
    const yy = String(d.getFullYear()).slice(-2);
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const rand = Math.floor(100 + Math.random() * 900);
    document.getElementById('invoiceNumberInput').value = 'PINV-' + yy + mm + dd + '-' + rand;
}

// Auto-calculate net amount when invoice fields change
function calculateNetAmount() {
    const invoiceTotal = parseFloat(document.querySelector('input[name="invoice_total"]').value) || 0;
    const taxRate = parseFloat(document.querySelector('input[name="tax_rate"]').value) || 0;
    const discount = parseFloat(document.querySelector('input[name="discount"]').value) || 0;

    const taxAmount = invoiceTotal * (taxRate / 100);
    const netAmount = invoiceTotal + taxAmount - discount;

    document.querySelector('input[name="net_amount"]').value = netAmount.toFixed(2);
}

function escapeAttr(str) {
    return String(str ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function isLengthClassifiedCategory(catName) {
    const norm = String(catName || '').trim().toLowerCase();
    if (!norm) return false;
    if (norm === 'angle i beam flat & s/r bars' || norm === 'a.i.f.b') return true;
    return norm.includes('angle') && norm.includes('beam') && norm.includes('flat');
}

function normalizeLengthStr(raw) {
    const s = String(raw || '').trim().toLowerCase().replace(/\s+/g, ' ');
    if (!s) return '';
    const m = s.match(/^(\d+(?:\.\d+)?)\s*(?:ft|feet)?$/i);
    if (m) return m[1] + ' ft';
    return s;
}

function populateLineLengthOptions(prod) {
    const sel = document.getElementById('lineLength');
    if (!sel) return;
    const saved = (prod && Array.isArray(prod.lengths)) ? prod.lengths : [];
    const seen = new Set();
    let html = '<option value="">Select length…</option>';
    saved.forEach(l => {
        const lbl = String(l.length_label || '').trim();
        if (!lbl) return;
        const norm = normalizeLengthStr(lbl);
        if (seen.has(norm)) return;
        seen.add(norm);
        const wt = parseFloat(l.weight_per_piece) || 0;
        const wtTxt = wt > 0 ? ` (${wt} kg)` : '';
        html += `<option value="${escapeAttr(lbl)}">${escapeHtml(lbl)}${wtTxt}</option>`;
    });
    ['18 ft', '19 ft', '20 ft', '21 ft', '22 ft'].forEach(std => {
        const norm = normalizeLengthStr(std);
        if (!seen.has(norm)) {
            seen.add(norm);
            html += `<option value="${std}">${std}</option>`;
        }
    });
    html += '<option value="custom">Custom / Other (ft)</option>';
    sel.innerHTML = html;

    const isPolishBar = prod && (
        String(prod.subcategory || '').toLowerCase().includes('polish') ||
        String(prod.name || '').toLowerCase().includes('polish')
    );
    if (isPolishBar && saved.length > 0 && saved[0].length_label) {
        sel.value = String(saved[0].length_label).trim();
        onLineLengthChange();
    }
}

function syncWeightForSelectedLength() {
    const pid = document.getElementById('lineProduct')?.value;
    const prod = pid ? lineProductsMap[pid] : null;
    const sel = document.getElementById('lineLength');
    const custom = document.getElementById('lineLengthCustom');
    const weightPcInput = document.getElementById('lineWeightPerPiece');
    const rateInput = document.getElementById('lineRate');
    if (!prod || !sel || !weightPcInput) return;

    const rawLen = (sel.value === 'custom') ? (custom?.value || '') : sel.value;
    const norm = normalizeLengthStr(rawLen);
    if (!norm) return;

    const saved = Array.isArray(prod.lengths) ? prod.lengths : [];
    const match = saved.find(l => normalizeLengthStr(l.length_label) === norm);
    if (match) {
        const wt = parseFloat(match.weight_per_piece) || 0;
        weightPcInput.value = wt > 0 ? wt : '';
        const rt = parseFloat(match.rate) || 0;
        if (rateInput && rt > 0) rateInput.value = rt.toFixed(2);
    } else {
        // Custom or unrecorded length: clear so user enters weight for this specific length
        weightPcInput.value = '';
    }
}

function onLineLengthChange() {
    const sel = document.getElementById('lineLength');
    const custom = document.getElementById('lineLengthCustom');
    if (sel && custom) {
        custom.style.display = (sel.value === 'custom') ? '' : 'none';
        if (sel.value !== 'custom') custom.value = '';
    }
    syncWeightForSelectedLength();
}

document.addEventListener('DOMContentLoaded', function() {


    loadLineProducts();
    loadLocations();
    renderItemsTable();

    $('#lineProduct').on('change', function() {
        const prod = lineProductsMap[this.value];
        const categoryInput = document.getElementById('lineCategory');
        const subcategoryInput = document.getElementById('lineSubcategory');
        const qtyInput = document.getElementById('lineQuantity');
        const weightPcInput = document.getElementById('lineWeightPerPiece');
        const rateInput = document.getElementById('lineRate');
        const locSelect = document.getElementById('lineLocation');
        const infoBox = document.getElementById('lineProductInfo');
        const lenWrap = document.getElementById('lengthFieldWrapper');
        const lenSel = document.getElementById('lineLength');
        const lenCustom = document.getElementById('lineLengthCustom');

        qtyInput.value = '';
        weightPcInput.value = '';
        rateInput.value = '';
        if (lenSel) lenSel.value = '';
        if (lenCustom) { lenCustom.value = ''; lenCustom.style.display = 'none'; }

        if (!prod) {
            categoryInput.value = '';
            subcategoryInput.value = '';
            infoBox.style.display = 'none';
            if (lenWrap) lenWrap.style.display = 'none';
            return;
        }

        const hasLengths = Array.isArray(prod.lengths) && prod.lengths.length > 0;
        const isBundleOrMeter = (prod.mode === 'per_meter' || prod.mode === 'per_bundle');
        const isPerFoot = (prod.mode === 'per_foot');
        const wtWrap = document.getElementById('weightFieldWrapper');
        const bmWrap = document.getElementById('bundleMeterWrapper');
        const bmInput = document.getElementById('lineBundleMeters');
        const qtyLbl = document.getElementById('lineQuantityLabel');

        if (wtWrap) wtWrap.style.display = (isBundleOrMeter || isPerFoot) ? 'none' : '';
        if (bmWrap) bmWrap.style.display = isBundleOrMeter ? '' : 'none';
        if (qtyLbl) qtyLbl.innerHTML = isBundleOrMeter ? 'Quantity of Bundles <span class="required">*</span>' : 'Quantity Received <span class="required">*</span>';
        if (bmInput) {
            bmInput.value = '';
            if (isBundleOrMeter) {
                const mMatch = String((prod.size || '') + ' ' + (prod.name || '')).match(/(\d+(?:\.\d+)?)\s*(?:m|mtr|mtrs|meter)/i);
                if (mMatch) bmInput.value = mMatch[1];
            }
        }

        if (lenWrap) {
            lenWrap.style.display = (isLengthClassifiedCategory(prod.category) || hasLengths || isPerFoot) ? '' : 'none';
        }
        populateLineLengthOptions(prod);

        categoryInput.value = prod.category || '';
        subcategoryInput.value = prod.subcategory || '';
        infoBox.style.display = '';
        const modePretty = {
            'weight_x_cost': 'Weight × Rate (per kg)',
            'per_kg': 'Weight × Rate (per kg)',
            'per_piece': 'Per Piece',
            'per_foot': 'Per Foot (Length × Rate)',
            'per_meter': 'Per Meter (Bundle/Roll)',
            'per_bundle': 'Per Bundle'
        }[prod.mode] || prod.mode || 'Standard';
        infoBox.innerHTML = `<strong>${escapeHtml(modePretty)}</strong> &middot; Current Stock: ${prod.stock} pcs` +
            (prod.mode === 'per_meter'
                ? (prod.rate > 0 ? ` &middot; Meter: <strong>₹${parseFloat(prod.rate).toFixed(2)}</strong>` : '') +
                  (prod.bundle_rate > 0 ? ` &middot; Bundle/Roll: <strong>₹${parseFloat(prod.bundle_rate).toFixed(2)}</strong>` : '')
                : (prod.rate > 0 ? ` &middot; Current Rate: <strong>₹${parseFloat(prod.rate).toFixed(2)}</strong>` : '')) +
            (prod.location ? ` &middot; Home Location: <strong>${escapeHtml(prod.location)}</strong>` : '');

        // Pre-fill suggested standard unit weight or rate if present, but keep completely editable
        const perUnitWeight = parseFloat(String(prod.weight).replace(/[^0-9.]/g, '')) || 0;
        if (perUnitWeight > 0) {
            weightPcInput.value = perUnitWeight;
        }
        const perUnitRate = parseFloat(prod.rate) || 0;
        if (perUnitRate > 0) {
            rateInput.value = perUnitRate.toFixed(2);
        }

        qtyInput.focus();

        if (prod.location && locSelect.querySelector(`option[value="${CSS.escape(prod.location)}"]`)) {
            locSelect.value = prod.location;
            populateGridSelect(prod.location, prod.grid || '');
        } else {
            populateGridSelect('');
        }
    });
});

function initProductSelect2() {
    if ($('#lineProduct').hasClass('select2-hidden-accessible')) {
        $('#lineProduct').select2('destroy');
    }
    $('#lineProduct').select2({
        placeholder: 'Search and select product...',
        allowClear: true,
        width: '100%',
        matcher: window.smartProductMatcher,
        sorter: window.smartProductSorter
    });
    $('#lineProduct').off('select2:select').on('select2:select', function(e) {
        if (typeof window.recordRecentProductPick === 'function') window.recordRecentProductPick(e.params?.data?.id);
    });
    $('#lineProduct').off('select2:open').on('select2:open', function() {
        const searchField = document.querySelector('.select2-container--open .select2-search__field');
        if (searchField) searchField.focus();
    });
}

function loadLineProducts() {
    const sel = document.getElementById('lineProduct');
    sel.innerHTML = '<option value="">Loading products…</option>';

    fetch('/api/get_products_by_category.php').then(r => r.json()).then(res => {
        const prods = (res.status === 'success') ? (res.data || []) : [];
        lineProducts = prods;
        lineProductsMap = {};
        prods.forEach(p => { lineProductsMap[p.id] = p; });

        if (prods.length === 0) {
            sel.innerHTML = '<option value="">No products available.</option>';
            initProductSelect2();
            return;
        }
        const recentIds = (typeof window.getRecentProductPicks === 'function') ? window.getRecentProductPicks() : [];
        const serverSuggested = Array.isArray(res.suggested_ids) ? res.suggested_ids : [];
        const mergedSugIds = [...new Set([...recentIds, ...serverSuggested])].slice(0, 8);
        let sugHtml = '';
        const sugOpts = mergedSugIds
            .map(id => lineProductsMap[id])
            .filter(Boolean)
            .map(p => `<option value="${p.id}" data-category="${escapeAttr(p.category || '')}" data-brand="${escapeAttr(p.brand || '')}" data-size="${escapeAttr(p.size || '')}" data-loc="${escapeAttr(p.location || '')}">${escapeHtml(p.name)} (Stock: ${p.stock})</option>`)
            .join('');
        if (sugOpts) {
            sugHtml = `<optgroup label="⚡ Recent &amp; Most Used">${sugOpts}</optgroup>`;
        }

        const grouped = {};
        prods.forEach(p => {
            const cat = p.category || 'Uncategorized';
            if (!grouped[cat]) grouped[cat] = [];
            grouped[cat].push(p);
        });
        const sortedCats = Object.keys(grouped).sort((a, b) => a.localeCompare(b));
        sel.innerHTML = '<option value="">Search or select product...</option>' + sugHtml +
            sortedCats.map(cat => {
                const opts = grouped[cat]
                    .sort((a, b) => (a.name || '').localeCompare(b.name || ''))
                    .map(p => `<option value="${p.id}" data-category="${escapeAttr(p.category || '')}" data-brand="${escapeAttr(p.brand || '')}" data-size="${escapeAttr(p.size || '')}" data-loc="${escapeAttr(p.location || '')}">${escapeHtml(p.name)} (Stock: ${p.stock})</option>`)
                    .join('');
                return `<optgroup label="${escapeHtml(cat)}">${opts}</optgroup>`;
            }).join('');
        initProductSelect2();
    });
}

function populateGridSelect(locCode, preselectGrid = '') {
    const gridSel = document.getElementById('lineGrid');
    if (!gridSel) return;
    const locObj = locationsData.find(l => l.location_code === locCode);
    const grids = locObj ? (locObj.grids || []) : [];
    if (!locCode) {
        gridSel.innerHTML = '<option value="">Select location first</option>';
        return;
    }
    if (grids.length === 0) {
        const defG = locCode.toUpperCase() + '-G1';
        gridSel.innerHTML = `<option value="${defG}">${defG} (Default)</option>`;
        return;
    }
    gridSel.innerHTML = grids.map(g => {
        const free = Math.max(0, (parseInt(g.capacity, 10) || 500) - (parseFloat(g.used_units) || 0));
        const sel = (preselectGrid && g.grid_code === preselectGrid) ? 'selected' : '';
        return `<option value="${escapeAttr(g.grid_code)}" ${sel}>${escapeHtml(g.grid_code)} (Free: ${free} / ${g.capacity})</option>`;
    }).join('');
}

function loadLocations() {
    fetch('/api/get_locations.php')
        .then(r => r.json())
        .then(res => {
            locationsData = (res.status === 'success') ? (res.data || []) : [];
            const sel = document.getElementById('lineLocation');
            if (locationsData.length === 0) {
                sel.innerHTML = '<option value="">No warehouse locations configured yet.</option>';
                return;
            }
            sel.innerHTML = '<option value="">Select storage location</option>' +
                locationsData.map(l => `<option value="${escapeAttr(l.location_code)}">${escapeHtml(l.location_code)}</option>`).join('');
        });
}

function resetProductSelection() {
    const prodSel = document.getElementById('lineProduct');
    prodSel.value = '';
    $('#lineProduct').val('').trigger('change.select2');
    document.getElementById('lineCategory').value = '';
    document.getElementById('lineSubcategory').value = '';
    document.getElementById('lineProductInfo').style.display = 'none';
    document.getElementById('lineQuantity').value = '';
    document.getElementById('lineWeightPerPiece').value = '';
    document.getElementById('lineRate').value = '';
    document.getElementById('lineLocation').value = '';
    const lenWrap = document.getElementById('lengthFieldWrapper');
    const lenSel = document.getElementById('lineLength');
    const lenCustom = document.getElementById('lineLengthCustom');
    const wtWrap = document.getElementById('weightFieldWrapper');
    const bmWrap = document.getElementById('bundleMeterWrapper');
    const bmInp = document.getElementById('lineBundleMeters');
    const qtyLbl = document.getElementById('lineQuantityLabel');
    if (lenWrap) lenWrap.style.display = 'none';
    if (lenSel) lenSel.value = '';
    if (lenCustom) { lenCustom.value = ''; lenCustom.style.display = 'none'; }
    if (wtWrap) wtWrap.style.display = '';
    if (bmWrap) bmWrap.style.display = 'none';
    if (bmInp) bmInp.value = '';
    if (qtyLbl) qtyLbl.innerHTML = 'Quantity Received <span class="required">*</span>';
    populateGridSelect('');
}

function addLineItem() {
    const catSel = document.getElementById('lineCategory');
    const subSel = document.getElementById('lineSubcategory');
    const prodSel = document.getElementById('lineProduct');
    const prod = lineProductsMap[prodSel.value];
    const qty = parseFloat(document.getElementById('lineQuantity').value) || 0;
    const weightPerPiece = parseFloat(document.getElementById('lineWeightPerPiece').value) || 0;
    const rate = parseFloat(document.getElementById('lineRate').value) || 0;
    const locSel = document.getElementById('lineLocation');
    const notes = document.getElementById('lineNotes').value.trim();

    if (!prod) { alert('Please select a product.'); return; }
    if (qty <= 0) { alert('Please enter a valid quantity.'); return; }
    if (!locSel.value) { alert('Please select a storage location.'); return; }

    const catName = catSel.value || 'General';
    const subName = subSel.value || '';
    const locCode = locSel.value;
    const gridCode = '';

    const isBundleOrMeter = (prod.mode === 'per_meter' || prod.mode === 'per_bundle');
    const isPerFoot = (prod.mode === 'per_foot');
    let bundleMeters = 0;
    if (isBundleOrMeter) {
        bundleMeters = parseFloat(document.getElementById('lineBundleMeters')?.value || '0') || 0;
        if (bundleMeters <= 0) {
            alert('Please enter valid Meters per Bundle (e.g. 10 or 15).');
            document.getElementById('lineBundleMeters')?.focus();
            return;
        }
    }

    const totalWeight = (!isBundleOrMeter && !isPerFoot && weightPerPiece > 0) ? (qty * weightPerPiece) : 0;
    const isWeightBased = (prod.mode === 'per_kg' || prod.mode === 'weight_x_cost' || prod.mode === 'Weight x Cost');

    let lengthLabel = '';
    const lenWrapEl = document.getElementById('lengthFieldWrapper');
    if (isLengthClassifiedCategory(catName) || isPerFoot || (lenWrapEl && lenWrapEl.style.display !== 'none')) {
        const lenSelVal = (document.getElementById('lineLength')?.value || '').trim();
        if (lenSelVal === 'custom') {
            lengthLabel = (document.getElementById('lineLengthCustom')?.value || '').trim();
        } else {
            lengthLabel = lenSelVal;
        }
        if ((isLengthClassifiedCategory(catName) || isPerFoot) && !lengthLabel) {
            alert('Please select or enter the Length (ft).');
            document.getElementById('lineLength')?.focus();
            return;
        }
    }

    const sizeFtMatch = String((lengthLabel || '') + ' ' + (prod.size || '') + ' ' + (prod.name || '')).match(/(\d+(?:\.\d+)?)\s*ft/i);
    const sizeFt = sizeFtMatch ? parseFloat(sizeFtMatch[1]) : 0;
    const bundleRate = (prod.mode === 'per_bundle')
        ? (parseFloat(prod.bundle_rate || prod.rate || 0) || 0)
        : (parseFloat(prod.bundle_rate || 0) || 0);
    const totalCost = (isWeightBased && totalWeight > 0)
        ? (totalWeight * rate)
        : (isPerFoot && sizeFt > 0)
            ? (qty * sizeFt * rate)
            : (prod.mode === 'per_bundle')
                ? (qty * bundleRate)
                : (isBundleOrMeter && prod.mode === 'per_meter' && bundleMeters > 0)
                    ? (bundleRate > 0 ? qty * bundleRate : qty * bundleMeters * rate)
                    : (qty * rate);

    purchaseItems.push({
        product_id: prod.id,
        product_name: prod.name,
        category_name: catName,
        subcategory_name: subName,
        mode: prod.mode || '',
        length_label: lengthLabel,
        bundle_meters: bundleMeters,
        bundle_rate: bundleRate,
        quantity: qty,
        weight_per_piece: (!isBundleOrMeter && !isPerFoot) ? weightPerPiece : 0,
        weight: totalWeight,
        rate: rate,
        cost: totalCost,
        location: locCode,
        grid: gridCode,
        notes: notes
    });

    renderItemsTable();
    updateAutoInvoiceTotal();
    showLineAddedMessage(prod.name);

    resetProductSelection();
    document.getElementById('lineNotes').value = '';
    prodSel.focus();
}

let lineAddedMsgTimer = null;
function showLineAddedMessage(productName) {
    const msg = document.getElementById('lineAddedMsg');
    msg.textContent = `✓ "${productName}" added to the invoice. Select another product below to continue.`;
    msg.style.display = '';
    clearTimeout(lineAddedMsgTimer);
    lineAddedMsgTimer = setTimeout(() => { msg.style.display = 'none'; }, 4000);
}

function removeLineItem(idx) {
    purchaseItems.splice(idx, 1);
    renderItemsTable();
    updateAutoInvoiceTotal();
}

function moveLineItem(idx, dir) {
    const target = idx + dir;
    if (target < 0 || target >= purchaseItems.length) return;
    const tmp = purchaseItems[idx];
    purchaseItems[idx] = purchaseItems[target];
    purchaseItems[target] = tmp;
    renderItemsTable();
}

function renderItemsTable() {
    const tbody = document.getElementById('itemsTableBody');
    document.getElementById('itemsCount').textContent = purchaseItems.length;

    if (purchaseItems.length === 0) {
        tbody.innerHTML = '<tr id="noItemsRow"><td colspan="9" style="text-align:center; color:#999;">No products added yet.</td></tr>';
    } else {
        tbody.innerHTML = purchaseItems.map((item, idx) => `
            <tr>
                <td>
                    <div class="d-flex align-items-center gap-1">
                        <span>${idx + 1}</span>
                        <div class="btn-group-vertical btn-group-sm">
                            <button type="button" class="btn btn-outline-secondary py-0 px-1" style="font-size:10px; line-height:1.1;" onclick="moveLineItem(${idx}, -1)" title="Move Up" ${idx === 0 ? 'disabled' : ''}>&#9650;</button>
                            <button type="button" class="btn btn-outline-secondary py-0 px-1" style="font-size:10px; line-height:1.1;" onclick="moveLineItem(${idx}, 1)" title="Move Down" ${idx === purchaseItems.length - 1 ? 'disabled' : ''}>&#9660;</button>
                        </div>
                    </div>
                </td>
                <td><strong>${escapeHtml(item.product_name)}</strong>${item.length_label ? ` <span class="badge bg-info text-dark" style="font-size:11px;">${escapeHtml(item.length_label)}</span>` : ''}</td>
                <td>${escapeHtml(item.category_name)}${item.subcategory_name ? ' / ' + escapeHtml(item.subcategory_name) : ''}</td>
                <td><strong>${item.quantity}</strong></td>
                <td>${item.bundle_meters > 0 ? `${item.bundle_meters} m/bdl` : (item.weight_per_piece ? item.weight_per_piece.toFixed(2) + ' kg' : '-')}</td>
                <td>${item.bundle_meters > 0 ? `${(item.quantity * item.bundle_meters).toFixed(1)} m total` : (item.weight ? item.weight.toFixed(2) + ' kg' : '-')}</td>
                <td><span class="badge bg-light text-dark">${escapeHtml(item.location)}</span></td>
                <td>${item.notes ? escapeHtml(item.notes) : '<span class="text-muted">-</span>'}</td>
                <td><button type="button" class="btn-remove-line" onclick="removeLineItem(${idx})">✕</button></td>
            </tr>
        `).join('');
    }

    const totalQty = purchaseItems.reduce((s, i) => s + i.quantity, 0);
    const totalWeight = purchaseItems.reduce((s, i) => s + i.weight, 0);
    document.getElementById('totalsQty').textContent = totalQty;
    document.getElementById('totalsWeight').textContent = totalWeight.toFixed(2) + ' kg';
    renderSummaryItems();
}

function updateAutoInvoiceTotal() {
    // Invoice total is automatically calculated from line items on save and in Step 3 summary.
}

function goToStep(step) {
    if (step > currentStep) {
        if (!validateCurrentStep()) {
            return false;
        }
    }

    document.getElementById(`step${currentStep}`).classList.remove('active');
    document.getElementById(`step${currentStep}-indicator`).classList.remove('active');

    if (step > currentStep) {
        document.getElementById(`step${currentStep}-indicator`).classList.add('completed');
    } else {
        document.getElementById(`step${currentStep}-indicator`).classList.remove('completed');
    }

    currentStep = step;
    document.getElementById(`step${currentStep}`).classList.add('active');
    document.getElementById(`step${currentStep}-indicator`).classList.add('active');

    updateStepDisplays();
    if (step === 2) {
        initProductSelect2();
    }
}

function validateCurrentStep() {
    switch (currentStep) {
        case 1:
            const supplier = document.querySelector('input[name="supplier_name"]').value.trim();
            const invoice = document.querySelector('input[name="invoice_number"]').value.trim();
            const date = document.querySelector('input[name="invoice_date"]').value.trim();
            if (!supplier || !invoice || !date) {
                alert('Please fill in Supplier Name, Invoice Number and Date.');
                return false;
            }
            break;
        case 2:
            if (purchaseItems.length === 0) {
                alert('Please add at least one product to the invoice.');
                return false;
            }
            break;
    }
    return true;
}

function updateStepDisplays() {
    if (currentStep === 3) {
        updateSummary();
    }
}

function renderSummaryItems() {
    const countEl = document.getElementById('summaryItemsCount');
    if (countEl) countEl.textContent = purchaseItems.length;

    const bodyEl = document.getElementById('summaryItemsBody');
    if (bodyEl) {
        bodyEl.innerHTML = purchaseItems.length
            ? purchaseItems.map(item => `
                <tr>
                    <td><strong>${escapeHtml(item.product_name)}</strong>${item.length_label ? ` <span class="badge bg-info text-dark" style="font-size:11px;">${escapeHtml(item.length_label)}</span>` : ''}</td>
                    <td>${escapeHtml(item.category_name)}${item.subcategory_name ? ' / ' + escapeHtml(item.subcategory_name) : ''}</td>
                    <td>${item.quantity}</td>
                    <td>${item.bundle_meters > 0 ? `${item.bundle_meters} m/bdl` : (item.weight_per_piece ? item.weight_per_piece.toFixed(2) + ' kg' : '-')}</td>
                    <td>${item.bundle_meters > 0 ? `${(item.quantity * item.bundle_meters).toFixed(1)} m total` : (item.weight ? item.weight.toFixed(2) + ' kg' : '-')}</td>
                    <td>${escapeHtml(item.location)}</td>
                    <td>${item.notes ? escapeHtml(item.notes) : '-'}</td>
                </tr>
            `).join('')
            : '<tr><td colspan="7" style="text-align:center; color:#6c757d;">No products added yet.</td></tr>';
    }

    const totalQty = purchaseItems.reduce((sum, item) => sum + item.quantity, 0);
    const totalWeight = purchaseItems.reduce((sum, item) => sum + item.weight, 0);
    const totalCost = purchaseItems.reduce((sum, item) => sum + item.cost, 0);
    const qtyEl = document.getElementById('summaryTotalQty');
    if (qtyEl) qtyEl.textContent = totalQty;
    const wtEl = document.getElementById('summaryTotalWeight');
    if (wtEl) wtEl.textContent = totalWeight.toFixed(2) + ' kg';
    const costEl = document.getElementById('summaryTotalCost');
    if (costEl) costEl.textContent = '₹' + totalCost.toFixed(2);
}

function updateSummary() {
    const sSupplier = document.getElementById('summarySupplier');
    if (sSupplier) sSupplier.textContent = document.querySelector('input[name="supplier_name"]').value;
    const sInvoice = document.getElementById('summaryInvoice');
    if (sInvoice) sInvoice.textContent = document.querySelector('input[name="invoice_number"]').value;
    const sDate = document.getElementById('summaryInvoiceDate');
    if (sDate) sDate.textContent = document.querySelector('input[name="invoice_date"]').value;
    const calcTotal = purchaseItems.reduce((sum, item) => sum + item.cost, 0);
    const sTotal = document.getElementById('summaryInvoiceTotal');
    if (sTotal) sTotal.textContent = '₹' + calcTotal.toFixed(2);

    renderSummaryItems();
}

function savePurchaseEntry(approvalMode = 'direct') {
    if (purchaseItems.length === 0) {
        alert('Please add at least one product to the invoice.');
        return;
    }

    const formData = new FormData(document.getElementById('purchaseForm'));
    formData.append('approval_mode', approvalMode);

    purchaseItems.forEach(item => {
        formData.append('product_id[]', item.product_id);
        formData.append('quantity[]', item.quantity);
        formData.append('weight_per_piece[]', item.weight_per_piece);
        formData.append('weight[]', item.weight);
        formData.append('rate[]', item.rate);
        formData.append('cost[]', item.cost);
        formData.append('location[]', item.location);
        formData.append('grid[]', item.grid || '');
        formData.append('length_label[]', item.length_label || '');
        formData.append('bundle_meters[]', item.bundle_meters || 0);
        formData.append('bundle_rate[]', item.bundle_rate || 0);
        formData.append('notes[]', item.notes || '');
    });

    const btns = document.querySelectorAll('#step3 button');
    btns.forEach(b => b.disabled = true);

    fetch('/api/save_purchase_entry.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            if (typeof window.clearDraftGuard === 'function') window.clearDraftGuard();
            const isPending = (res.approval_status === 'pending_approval');
            const iconEl = document.getElementById('finalStatusIcon');
            const titleEl = document.getElementById('finalStatusTitle');
            const descEl = document.getElementById('finalStatusDesc');
            const badgeEl = document.getElementById('finalApprovalStatusBadge');

            if (isPending) {
                if (iconEl) iconEl.textContent = '⏳';
                if (titleEl) {
                    titleEl.textContent = 'Submitted for Admin Approval!';
                    titleEl.style.color = '#d97706';
                }
                if (descEl) descEl.textContent = 'This purchase entry has been logged with Pending Approval status. Inventory stock and unified rates will be updated once an administrator approves it.';
                if (badgeEl) {
                    badgeEl.innerHTML = '<span class="badge" style="background:#fef3c7; color:#92400e; font-size:13px; font-weight:700;">Pending Admin Approval</span>';
                }
            } else {
                if (iconEl) iconEl.textContent = '✅';
                if (titleEl) {
                    titleEl.textContent = 'Stock Successfully Updated!';
                    titleEl.style.color = 'var(--success)';
                }
                if (descEl) descEl.textContent = 'The inventory has been updated and unified rates have been applied for all products in this invoice.';
                if (badgeEl) {
                    badgeEl.innerHTML = '<span class="badge bg-success" style="font-size:13px; font-weight:700;">Directly Approved & Committed</span>';
                }
            }

            document.getElementById('finalItemsCount').textContent = res.items_count + ' product(s)';
            document.getElementById('finalQuantity').textContent = res.total_quantity + ' units';
            document.getElementById('finalPricesList').innerHTML = (res.items || [])
                .map(it => `<li>${escapeHtml(it.product_name)}: ₹${(parseFloat(it.rate) || 0).toFixed(2)} / unit</li>`)
                .join('');
            goToStep(4);
        } else {
            alert('Error: ' + res.message);
            btns.forEach(b => b.disabled = false);
        }
    })
    .catch(() => {
        alert('Failed to save purchase entry.');
        btns.forEach(b => b.disabled = false);
    });
}

function resetForm() {
    document.getElementById('purchaseForm').reset();
    currentStep = 1;
    purchaseItems = [];
    renderItemsTable();

    document.querySelectorAll('.step-content').forEach(step => step.classList.remove('active'));
    document.querySelectorAll('.step-item').forEach(item => {
        item.classList.remove('active', 'completed');
    });
    document.getElementById('step1').classList.add('active');
    document.getElementById('step1-indicator').classList.add('active');

    resetProductSelection();
    document.getElementById('lineNotes').value = '';



    const btns = document.querySelectorAll('#step3 button');
    btns.forEach(b => b.disabled = false);
    generateNewInvoiceNo();
}
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script src="<?= $assets_path ?? '../../../public/assets/' ?>js/draft_guard.js"></script>
<script>
$(function() {
    localStorage.removeItem('omsai_draft_purchase');
    initDraftGuard({
        formSelector: '#purchaseForm',
        draftKey: 'omsai_draft_purchase',
        allowDraft: false,
        getExtraData: function() { return typeof purchaseItems !== 'undefined' ? purchaseItems : []; },
        setExtraData: function(items) {
            if (Array.isArray(items) && typeof purchaseItems !== 'undefined') {
                purchaseItems = items;
                if (typeof renderItemsTable === 'function') renderItemsTable();
                if (typeof updateAutoInvoiceTotal === 'function') updateAutoInvoiceTotal();
            }
        }
    });
});
</script>
</body>
</html>
