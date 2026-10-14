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
        max-width: 1200px;
        margin: 0 auto;
        padding: 20px;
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
        grid-template-columns: repeat(3, 1fr);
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
                        <div class="form-group">
                            <label>Invoice Date <span class="required">*</span></label>
                            <input type="date" name="invoice_date" class="form-control" required value="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Invoice Total Amount (₹) <span class="required">*</span></label>
                            <input type="number" step="0.01" name="invoice_total" id="invoiceTotalInput" class="form-control" required placeholder="Auto-calculated from products added or enter total">
                        </div>
                        <div class="form-group">
                            <label>Payment Terms</label>
                            <select name="payment_terms" class="form-control">
                                <option value="credit_30" selected>Credit 30 Days</option>
                                <option value="cash">Cash</option>
                                <option value="credit_45">Credit 45 Days</option>
                                <option value="credit_60">Credit 60 Days</option>
                                <option value="advance">Advance Payment</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Due Date</label>
                            <input type="date" name="due_date" class="form-control" value="<?= date('Y-m-d', strtotime('+30 days')) ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>GST/Tax (%)</label>
                            <input type="number" step="0.01" name="tax_rate" class="form-control" value="18" placeholder="18">
                        </div>
                        <div class="form-group">
                            <label>Discount (₹)</label>
                            <input type="number" step="0.01" name="discount" class="form-control" value="0.00" placeholder="0.00">
                        </div>
                        <div class="form-group">
                            <label>Net Amount (₹)</label>
                            <input type="number" step="0.01" name="net_amount" class="form-control" readonly placeholder="Auto-calculated">
                        </div>
                    </div>
                    <div class="form-row span-2">
                        <div class="form-group">
                            <label>Delivery Details <span class="required">*</span></label>
                            <textarea name="delivery_details" class="form-control" required placeholder="e.g., Material unloaded safely in yard">Material unloaded and inspected at primary warehouse.</textarea>
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Driver Name <span class="required">*</span></label>
                            <input type="text" name="driver_name" class="form-control" required value="Warehouse Logistics Driver">
                        </div>
                        <div class="form-group">
                            <label>Vehicle Number <span class="required">*</span></label>
                            <input type="text" name="vehicle_number" class="form-control" required placeholder="e.g., MH-12-AB-1234" value="MH-12-TRUCK-01">
                        </div>
                        <div class="form-group">
                            <label>Driver Contact</label>
                            <input type="text" name="driver_contact" class="form-control" placeholder="e.g., 9876543210" value="9876543210">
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
                    <p>Add products one at a time from any category / sub-category. Add as many as were received in this shipment.</p>
                </div>
                <div class="form-card-body">
                    <div class="line-item-card">
                        <div class="form-row span-3">
                            <div class="form-group">
                                <label>Category <span class="required">*</span></label>
                                <select id="lineCategory" class="form-control">
                                    <option value="">Loading categories…</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row span-3" id="lineSubcategoryRow" style="display:none;">
                            <div class="form-group">
                                <label>Sub-Category <span class="required">*</span></label>
                                <select id="lineSubcategory" class="form-control">
                                    <option value="">Select sub-category</option>
                                </select>
                            </div>
                        </div>
                        <div class="form-row span-3">
                            <div class="form-group">
                                <label>Product <span class="required">*</span></label>
                                <select id="lineProduct" class="form-control">
                                    <option value="">Select category first</option>
                                </select>
                            </div>
                        </div>
                        <div class="line-item-info" id="lineProductInfo" style="display:none;"></div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Quantity Received <span class="required">*</span></label>
                                <input type="number" id="lineQuantity" class="form-control" min="1" placeholder="e.g. 50" disabled>
                            </div>
                            <div class="form-group">
                                <label>Total Weight (kg)</label>
                                <input type="number" step="0.01" id="lineWeight" class="form-control" placeholder="Auto-calculated" disabled>
                            </div>
                            <div class="form-group">
                                <label>Total Cost (₹) <span class="required">*</span></label>
                                <input type="number" step="0.01" id="lineCost" class="form-control" placeholder="Auto-calculated" disabled>
                            </div>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Storage Location <span class="required">*</span></label>
                                <select id="lineLocation" class="form-control" disabled>
                                    <option value="">Loading locations…</option>
                                </select>
                            </div>
                            <div class="form-group" style="grid-column: span 2;">
                                <label>Notes</label>
                                <input type="text" id="lineNotes" class="form-control" placeholder="Optional notes for this item">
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
                                    <th>#</th><th>Product</th><th>Category</th><th>Qty</th><th>Weight (kg)</th><th>Cost (₹)</th><th>Rate/Unit</th><th>Location</th><th></th>
                                </tr>
                            </thead>
                            <tbody id="itemsTableBody">
                                <tr id="noItemsRow"><td colspan="9" style="text-align:center; color:#999;">No products added yet.</td></tr>
                            </tbody>
                            <tfoot>
                                <tr style="font-weight:700;">
                                    <td colspan="3">Totals</td>
                                    <td id="totalsQty">0</td>
                                    <td id="totalsWeight">0.00</td>
                                    <td id="totalsCost">₹0.00</td>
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
                    <p>Review all details before saving</p>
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
                                <span class="summary-label">Invoice Total:</span>
                                <span class="summary-value" id="summaryInvoiceTotal"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Payment Terms:</span>
                                <span class="summary-value" id="summaryPaymentTerms"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Net Amount:</span>
                                <span class="summary-value" id="summaryNetAmount"></span>
                            </div>
                        </div>

                        <!-- Product Details -->
                        <div>
                            <h4 style="font-size: 14px; color: #1E5AA8; margin: 0 0 12px 0;">📦 Products (<span id="summaryItemsCount"></span>)</h4>
                            <div class="items-table-wrap">
                                <table id="summaryItemsTable">
                                    <thead>
                                        <tr><th>Product</th><th>Category</th><th>Qty</th><th>Weight</th><th>Cost</th><th>Location</th></tr>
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
                            <div class="summary-item">
                                <span class="summary-label">Total Products Cost:</span>
                                <span class="summary-value" id="summaryTotalCost"></span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 20px;">
                        <label>⚠️ Important Note:</label>
                        <div style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 12px; font-size: 13px; color: #856404;">
                            <strong>Unified Pricing Rule:</strong> When you save this entry, the system will automatically update the selling price for ALL existing stock of each product added above to match its new purchase cost. This ensures consistent pricing across your entire inventory.
                        </div>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(2)">← Back</button>
                    <button type="button" class="btn btn-success" onclick="savePurchaseEntry()">✓ Save & Commit Stock</button>
                </div>
            </div>
        </div>

        <!-- Step 4: Complete -->
        <div class="step-content" id="step4">
            <div class="form-card">
                <div class="form-card-body" style="text-align: center; padding: 60px 24px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">✅</div>
                    <h2 style="color: var(--success); margin-bottom: 16px;">Stock Successfully Updated!</h2>
                    <p style="color: var(--text-muted); margin-bottom: 24px;">
                        The inventory has been updated and pricing has been unified for every product in this invoice.
                    </p>
                    <div class="summary-card" style="text-align: left; max-width: 500px; margin: 0 auto;">
                        <h3>What Happened:</h3>
                        <div class="summary-item">
                            <span class="summary-label">Products Added:</span>
                            <span class="summary-value" id="finalItemsCount"></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Total Stock Added:</span>
                            <span class="summary-value" id="finalQuantity"></span>
                        </div>
                        <div style="margin-top: 12px;">
                            <span class="summary-label">New Prices Applied:</span>
                            <ul id="finalPricesList" style="margin: 8px 0 0 0; padding-left: 20px; font-weight: 700; color: var(--primary);"></ul>
                        </div>
                    </div>
                    <div style="margin-top: 32px;">
                        <button type="button" class="btn btn-primary" onclick="resetForm()">Add Another Entry</button>
                        <button type="button" class="btn btn-success" onclick="generateInvoicePDF()">📄 Generate Invoice PDF</button>
                        <button type="button" class="btn btn-secondary" onclick="window.location.href='../../inventory/inventory.php'">View All Invoices</button>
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
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.slimscroll.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>

<script>
let currentStep = 1;
const totalSteps = 4;
let categoriesData = [];
let locationsData = [];
let lineProductsMap = {};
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

document.addEventListener('DOMContentLoaded', function() {
    const invoiceTotal = document.querySelector('input[name="invoice_total"]');
    const taxRate = document.querySelector('input[name="tax_rate"]');
    const discount = document.querySelector('input[name="discount"]');

    if (invoiceTotal) {
        invoiceTotal.addEventListener('input', function() {
            this.dataset.userEdited = '1';
            calculateNetAmount();
        });
    }
    if (taxRate) taxRate.addEventListener('input', calculateNetAmount);
    if (discount) discount.addEventListener('input', calculateNetAmount);

    loadCategories();
    loadLocations();
    renderItemsTable();

    document.getElementById('lineCategory').addEventListener('change', function() {
        const catId = this.value;
        const cat = categoriesData.find(c => String(c.id) === String(catId));
        const subs = cat ? (cat.subcategories || []) : [];
        const subRow = document.getElementById('lineSubcategoryRow');
        const subSel = document.getElementById('lineSubcategory');

        resetProductSelection();

        if (subs.length > 0) {
            subRow.style.display = '';
            subSel.innerHTML = '<option value="">Select sub-category</option>' +
                subs.map(s => `<option value="${s.id}">${escapeHtml(s.name)}</option>`).join('');
            document.getElementById('lineProduct').innerHTML = '<option value="">Select sub-category first</option>';
        } else {
            subRow.style.display = 'none';
            subSel.innerHTML = '';
            if (catId) {
                loadLineProducts(catId, '');
            } else {
                document.getElementById('lineProduct').innerHTML = '<option value="">Select category first</option>';
            }
        }
    });

    document.getElementById('lineSubcategory').addEventListener('change', function() {
        const catId = document.getElementById('lineCategory').value;
        resetProductSelection();
        if (this.value) {
            loadLineProducts(catId, this.value);
        } else {
            document.getElementById('lineProduct').innerHTML = '<option value="">Select sub-category first</option>';
        }
    });

    document.getElementById('lineProduct').addEventListener('change', function() {
        const prod = lineProductsMap[this.value];
        const qtyInput = document.getElementById('lineQuantity');
        const weightInput = document.getElementById('lineWeight');
        const costInput = document.getElementById('lineCost');
        const locSelect = document.getElementById('lineLocation');
        const infoBox = document.getElementById('lineProductInfo');

        delete weightInput.dataset.userEdited;
        delete costInput.dataset.userEdited;
        qtyInput.value = '';
        weightInput.value = '';
        costInput.value = '';

        if (!prod) {
            infoBox.style.display = 'none';
            qtyInput.disabled = true;
            weightInput.disabled = true;
            costInput.disabled = true;
            locSelect.disabled = true;
            return;
        }

        infoBox.style.display = '';
        infoBox.innerHTML = `<strong>${escapeHtml(prod.mode || 'Not specified')}</strong> &middot; Current Stock: ${prod.stock} pcs &middot; Current Rate: ₹${(parseFloat(prod.rate) || 0).toFixed(2)}/unit` +
            (prod.location ? ` &middot; Home Location: <strong>${escapeHtml(prod.location)}</strong>` : '');

        qtyInput.disabled = false;
        weightInput.disabled = false;
        costInput.disabled = false;
        locSelect.disabled = false;
        qtyInput.focus();

        if (prod.location && locSelect.querySelector(`option[value="${CSS.escape(prod.location)}"]`)) {
            locSelect.value = prod.location;
        }
    });

    document.getElementById('lineQuantity').addEventListener('input', function() {
        const prod = lineProductsMap[document.getElementById('lineProduct').value];
        if (!prod) return;
        const qty = parseFloat(this.value) || 0;
        const perUnitWeight = parseFloat(String(prod.weight).replace(/[^0-9.]/g, '')) || 0;
        const perUnitRate = parseFloat(prod.rate) || 0;

        const weightInput = document.getElementById('lineWeight');
        const costInput = document.getElementById('lineCost');
        if (!weightInput.dataset.userEdited) {
            weightInput.value = (qty * perUnitWeight).toFixed(2);
        }
        if (!costInput.dataset.userEdited) {
            const isWeightBased = (prod.mode === 'weight_x_cost' || prod.mode === 'Weight x Cost');
            if (isWeightBased && perUnitWeight > 0) {
                const totalWt = parseFloat(weightInput.value) || (qty * perUnitWeight);
                costInput.value = (totalWt * perUnitRate).toFixed(2);
            } else {
                costInput.value = (qty * perUnitRate).toFixed(2);
            }
        }
    });

    document.getElementById('lineWeight').addEventListener('input', function() {
        this.dataset.userEdited = '1';
        const prod = lineProductsMap[document.getElementById('lineProduct').value];
        if (!prod) return;
        const costInput = document.getElementById('lineCost');
        const isWeightBased = (prod.mode === 'weight_x_cost' || prod.mode === 'Weight x Cost');
        if (!costInput.dataset.userEdited && isWeightBased) {
            const totalWt = parseFloat(this.value) || 0;
            const perUnitRate = parseFloat(prod.rate) || 0;
            costInput.value = (totalWt * perUnitRate).toFixed(2);
        }
    });

    document.getElementById('lineCost').addEventListener('input', function() {
        this.dataset.userEdited = '1';
    });
});

function loadCategories() {
    fetch('/api/get_categories.php')
        .then(r => r.json())
        .then(res => {
            categoriesData = (res.status === 'success') ? (res.data || []) : [];
            const sel = document.getElementById('lineCategory');
            if (categoriesData.length === 0) {
                sel.innerHTML = '<option value="">No categories yet. Add one via the Categories page first.</option>';
                return;
            }
            sel.innerHTML = '<option value="">Select category</option>' +
                categoriesData.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
        });
}

function loadLineProducts(categoryId, subcategoryId) {
    const sel = document.getElementById('lineProduct');
    sel.innerHTML = '<option value="">Loading products…</option>';

    let url = '/api/get_products_by_category.php?category_id=' + encodeURIComponent(categoryId);
    if (subcategoryId) {
        url += '&subcategory_id=' + encodeURIComponent(subcategoryId);
    }

    fetch(url).then(r => r.json()).then(res => {
        const prods = (res.status === 'success') ? (res.data || []) : [];
        lineProductsMap = {};
        prods.forEach(p => { lineProductsMap[p.id] = p; });

        if (prods.length === 0) {
            sel.innerHTML = '<option value="">No products found here yet.</option>';
            return;
        }
        sel.innerHTML = '<option value="">Select product</option>' +
            prods.map(p => `<option value="${p.id}">${escapeHtml(p.name)}${p.size ? ' - ' + escapeHtml(p.size) : ''} (Stock: ${p.stock})</option>`).join('');
    });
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
                locationsData.map(l => `<option value="${escapeAttr(l.location_code)}">${escapeHtml(l.location_code)} - ${escapeHtml(l.row_name || '')}</option>`).join('');
        });
}

function resetProductSelection() {
    const prodSel = document.getElementById('lineProduct');
    prodSel.innerHTML = '<option value="">Select product</option>';
    document.getElementById('lineProductInfo').style.display = 'none';
    ['lineQuantity', 'lineWeight', 'lineCost'].forEach(id => {
        const el = document.getElementById(id);
        el.value = '';
        el.disabled = true;
        delete el.dataset.userEdited;
    });
    const locSel = document.getElementById('lineLocation');
    locSel.disabled = true;
    locSel.value = '';
}

function addLineItem() {
    const catSel = document.getElementById('lineCategory');
    const subSel = document.getElementById('lineSubcategory');
    const prodSel = document.getElementById('lineProduct');
    const prod = lineProductsMap[prodSel.value];
    const qty = parseFloat(document.getElementById('lineQuantity').value) || 0;
    const weight = parseFloat(document.getElementById('lineWeight').value) || 0;
    const cost = parseFloat(document.getElementById('lineCost').value) || 0;
    const locSel = document.getElementById('lineLocation');
    const notes = document.getElementById('lineNotes').value.trim();

    if (!catSel.value) { alert('Please select a category.'); return; }
    if (!prod) { alert('Please select a product.'); return; }
    if (qty <= 0) { alert('Please enter a valid quantity.'); return; }
    if (cost <= 0) { alert('Please enter a valid total cost.'); return; }
    if (!locSel.value) { alert('Please select a storage location.'); return; }

    const catName = catSel.options[catSel.selectedIndex].textContent;
    const subName = subSel.value ? subSel.options[subSel.selectedIndex].textContent : '';
    const locCode = locSel.value;

    purchaseItems.push({
        product_id: prod.id,
        product_name: prod.name,
        category_name: catName,
        subcategory_name: subName,
        mode: prod.mode || '',
        quantity: qty,
        weight: weight,
        cost: cost,
        rate: qty > 0 ? (cost / qty) : 0,
        location: locCode,
        notes: notes
    });

    renderItemsTable();
    updateAutoInvoiceTotal();
    showLineAddedMessage(prod.name);

    // Reset the line builder for the next product
    catSel.value = '';
    document.getElementById('lineSubcategoryRow').style.display = 'none';
    subSel.innerHTML = '';
    resetProductSelection();
    prodSel.innerHTML = '<option value="">Select category first</option>';
    document.getElementById('lineNotes').value = '';
    catSel.focus();
}

let lineAddedMsgTimer = null;
function showLineAddedMessage(productName) {
    const msg = document.getElementById('lineAddedMsg');
    msg.textContent = `✓ "${productName}" added to the invoice. Select the next product below to add another.`;
    msg.style.display = '';
    clearTimeout(lineAddedMsgTimer);
    lineAddedMsgTimer = setTimeout(() => { msg.style.display = 'none'; }, 4000);
}

function removeLineItem(idx) {
    purchaseItems.splice(idx, 1);
    renderItemsTable();
    updateAutoInvoiceTotal();
}

function renderItemsTable() {
    const tbody = document.getElementById('itemsTableBody');
    document.getElementById('itemsCount').textContent = purchaseItems.length;

    if (purchaseItems.length === 0) {
        tbody.innerHTML = '<tr id="noItemsRow"><td colspan="9" style="text-align:center; color:#999;">No products added yet.</td></tr>';
    } else {
        tbody.innerHTML = purchaseItems.map((item, idx) => `
            <tr>
                <td>${idx + 1}</td>
                <td>${escapeHtml(item.product_name)}</td>
                <td>${escapeHtml(item.category_name)}${item.subcategory_name ? ' / ' + escapeHtml(item.subcategory_name) : ''}</td>
                <td>${item.quantity}</td>
                <td>${item.weight.toFixed(2)}</td>
                <td>₹${item.cost.toFixed(2)}</td>
                <td>₹${item.rate.toFixed(2)}</td>
                <td>${escapeHtml(item.location)}</td>
                <td><button type="button" class="btn-remove-line" onclick="removeLineItem(${idx})">✕ Remove</button></td>
            </tr>
        `).join('');
    }

    const totalQty = purchaseItems.reduce((s, i) => s + i.quantity, 0);
    const totalWeight = purchaseItems.reduce((s, i) => s + i.weight, 0);
    const totalCost = purchaseItems.reduce((s, i) => s + i.cost, 0);
    document.getElementById('totalsQty').textContent = totalQty;
    document.getElementById('totalsWeight').textContent = totalWeight.toFixed(2);
    document.getElementById('totalsCost').textContent = '₹' + totalCost.toFixed(2);
}

function updateAutoInvoiceTotal() {
    const invTotal = document.getElementById('invoiceTotalInput');
    if (invTotal && !invTotal.dataset.userEdited) {
        const sum = purchaseItems.reduce((s, i) => s + i.cost, 0);
        invTotal.value = sum.toFixed(2);
        calculateNetAmount();
    }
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
}

function validateCurrentStep() {
    switch (currentStep) {
        case 1:
            const supplier = document.querySelector('input[name="supplier_name"]').value;
            const invoice = document.querySelector('input[name="invoice_number"]').value;
            const date = document.querySelector('input[name="invoice_date"]').value;
            if (!supplier || !invoice || !date) {
                alert('Please fill in all required fields');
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

function updateSummary() {
    document.getElementById('summarySupplier').textContent = document.querySelector('input[name="supplier_name"]').value;
    document.getElementById('summaryInvoice').textContent = document.querySelector('input[name="invoice_number"]').value;
    document.getElementById('summaryInvoiceDate').textContent = document.querySelector('input[name="invoice_date"]').value;
    document.getElementById('summaryInvoiceTotal').textContent = '₹' + document.querySelector('input[name="invoice_total"]').value;

    const paymentTerms = document.querySelector('select[name="payment_terms"]').value;
    const paymentTermsText = {
        'cash': 'Cash',
        'credit_30': 'Credit 30 Days',
        'credit_45': 'Credit 45 Days',
        'credit_60': 'Credit 60 Days',
        'advance': 'Advance Payment'
    };
    document.getElementById('summaryPaymentTerms').textContent = paymentTermsText[paymentTerms] || 'N/A';
    document.getElementById('summaryNetAmount').textContent = '₹' + document.querySelector('input[name="net_amount"]').value;

    document.getElementById('summaryItemsCount').textContent = purchaseItems.length;
    document.getElementById('summaryItemsBody').innerHTML = purchaseItems.map(item => `
        <tr>
            <td>${escapeHtml(item.product_name)}</td>
            <td>${escapeHtml(item.category_name)}${item.subcategory_name ? ' / ' + escapeHtml(item.subcategory_name) : ''}</td>
            <td>${item.quantity}</td>
            <td>${item.weight.toFixed(2)} kg</td>
            <td>₹${item.cost.toFixed(2)}</td>
            <td>${escapeHtml(item.location)}</td>
        </tr>
    `).join('');

    const totalQty = purchaseItems.reduce((s, i) => s + i.quantity, 0);
    const totalWeight = purchaseItems.reduce((s, i) => s + i.weight, 0);
    const totalCost = purchaseItems.reduce((s, i) => s + i.cost, 0);
    document.getElementById('summaryTotalQty').textContent = totalQty;
    document.getElementById('summaryTotalWeight').textContent = totalWeight.toFixed(2) + ' kg';
    document.getElementById('summaryTotalCost').textContent = '₹' + totalCost.toFixed(2);
}

function savePurchaseEntry() {
    if (purchaseItems.length === 0) {
        alert('Please add at least one product to the invoice.');
        return;
    }

    const formData = new FormData(document.getElementById('purchaseForm'));
    purchaseItems.forEach(item => {
        formData.append('product_id[]', item.product_id);
        formData.append('quantity[]', item.quantity);
        formData.append('weight[]', item.weight);
        formData.append('cost[]', item.cost);
        formData.append('location[]', item.location);
        formData.append('notes[]', item.notes || '');
    });

    const saveBtn = document.querySelector('#step3 .btn-success');
    if (saveBtn) saveBtn.disabled = true;

    fetch('/api/save_purchase_entry.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            document.getElementById('finalItemsCount').textContent = res.items_count + ' product(s)';
            document.getElementById('finalQuantity').textContent = res.total_quantity + ' units';
            document.getElementById('finalPricesList').innerHTML = (res.items || [])
                .map(it => `<li>${escapeHtml(it.product_name)}: ₹${(parseFloat(it.rate) || 0).toFixed(2)} / unit</li>`)
                .join('');
            goToStep(4);
        } else {
            alert('Error: ' + res.message);
            if (saveBtn) saveBtn.disabled = false;
        }
    })
    .catch(() => {
        alert('Failed to save purchase entry.');
        if (saveBtn) saveBtn.disabled = false;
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

    document.getElementById('lineCategory').value = '';
    document.getElementById('lineSubcategoryRow').style.display = 'none';
    document.getElementById('lineSubcategory').innerHTML = '';
    document.getElementById('lineProduct').innerHTML = '<option value="">Select category first</option>';
    resetProductSelection();
    document.getElementById('lineNotes').value = '';

    const invTotal = document.getElementById('invoiceTotalInput');
    if (invTotal) delete invTotal.dataset.userEdited;

    const saveBtn = document.querySelector('#step3 .btn-success');
    if (saveBtn) saveBtn.disabled = false;
    generateNewInvoiceNo();
}

function generateInvoicePDF() {
    const invoiceNumber = document.querySelector('input[name="invoice_number"]').value;
    const supplierName = document.querySelector('input[name="supplier_name"]').value;
    const invoiceDate = document.querySelector('input[name="invoice_date"]').value;
    const invoiceTotal = document.querySelector('input[name="invoice_total"]').value;
    const taxRate = document.querySelector('input[name="tax_rate"]').value;
    const discount = document.querySelector('input[name="discount"]').value;
    const netAmount = document.querySelector('input[name="net_amount"]').value;
    const paymentTerms = document.querySelector('select[name="payment_terms"]').value;

    const itemLines = purchaseItems.map((item, idx) =>
        `${idx + 1}. ${item.product_name} (${item.category_name}${item.subcategory_name ? ' / ' + item.subcategory_name : ''}) - Qty: ${item.quantity}, Weight: ${item.weight.toFixed(2)} kg, Cost: ₹${item.cost.toFixed(2)}, Location: ${item.location}`
    ).join('\n');

    const invoiceContent = `
INVOICE
========================================
Supplier: ${supplierName}
Invoice Number: ${invoiceNumber}
Invoice Date: ${invoiceDate}
========================================
Products:
${itemLines}
========================================
Invoice Total: ₹${invoiceTotal}
Tax: ${taxRate}%
Discount: ₹${discount}
Net Amount: ₹${netAmount}
Payment Terms: ${paymentTerms}
========================================
Generated by Fabrication Admin System
    `;

    const blob = new Blob([invoiceContent], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Invoice_${invoiceNumber}.txt`;
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
    URL.revokeObjectURL(url);

    alert('Invoice generated successfully! (Text copy downloaded).');
}
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
