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

    .form-control[readonly] {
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

    /* Product Selection Grid */
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
        gap: 16px;
        margin-top: 16px;
    }

    .product-card {
        border: 2px solid var(--border);
        border-radius: 8px;
        padding: 16px;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .product-card:hover {
        border-color: var(--primary-light);
        background: #ebf5fb;
    }

    .product-card.selected {
        border-color: var(--primary);
        background: #ebf5fb;
        box-shadow: 0 0 0 3px rgba(30, 90, 168, 0.1);
    }

    .product-card h4 {
        font-size: 14px;
        font-weight: 600;
        color: var(--primary);
        margin: 0 0 8px 0;
    }

    .product-card p {
        font-size: 12px;
        color: var(--text-muted);
        margin: 4px 0;
    }

    /* Location Grid */
    .location-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
        margin-top: 16px;
    }

    .location-card {
        border: 2px solid var(--border);
        border-radius: 8px;
        padding: 16px;
        cursor: pointer;
        transition: all 0.2s ease;
        text-align: center;
    }

    .location-card:hover {
        border-color: var(--primary-light);
        background: #ebf5fb;
    }

    .location-card.selected {
        border-color: var(--primary);
        background: #ebf5fb;
        box-shadow: 0 0 0 3px rgba(30, 90, 168, 0.1);
    }

    .location-card .location-code {
        font-size: 20px;
        font-weight: 700;
        color: var(--primary);
    }

    .location-card .location-desc {
        font-size: 12px;
        color: var(--text-muted);
        margin-top: 4px;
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
        .location-grid {
            grid-template-columns: repeat(2, 1fr);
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
        <p>Stock Replenishment Workflow - Follow the steps to log new inventory</p>
    </div>

    <!-- Step Progress -->
    <div class="step-progress">
        <div class="step-item active" id="step1-indicator">
            <div class="step-circle">1</div>
            <div class="step-label">Invoice Details</div>
        </div>
        <div class="step-item" id="step2-indicator">
            <div class="step-circle">2</div>
            <div class="step-label">Category</div>
        </div>
        <div class="step-item" id="step3-indicator">
            <div class="step-circle">3</div>
            <div class="step-label">Sub-Category</div>
        </div>
        <div class="step-item" id="step4-indicator">
            <div class="step-circle">4</div>
            <div class="step-label">Product</div>
        </div>
        <div class="step-item" id="step5-indicator">
            <div class="step-circle">5</div>
            <div class="step-label">Quantity</div>
        </div>
        <div class="step-item" id="step6-indicator">
            <div class="step-circle">6</div>
            <div class="step-label">Weight</div>
        </div>
        <div class="step-item" id="step7-indicator">
            <div class="step-circle">7</div>
            <div class="step-label">Cost</div>
        </div>
        <div class="step-item" id="step8-indicator">
            <div class="step-circle">8</div>
            <div class="step-label">Location</div>
        </div>
        <div class="step-item" id="step9-indicator">
            <div class="step-circle">9</div>
            <div class="step-label">Review</div>
        </div>
        <div class="step-item" id="step10-indicator">
            <div class="step-circle">10</div>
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
                            <input type="number" step="0.01" name="invoice_total" id="invoiceTotalInput" class="form-control" required placeholder="Auto-calculated from material or enter total">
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
                    <button type="button" class="btn btn-primary" onclick="goToStep(2)">Next: Select Category →</button>
                </div>
            </div>
        </div>

        <!-- Step 2: Select Category -->
        <div class="step-content" id="step2">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 2: Select Category</h3>
                    <p>Choose the main category for the material being received</p>
                </div>
                <div class="form-card-body">
                    <div class="product-grid" id="categoryGrid">
                        <p style="grid-column: 1/-1; text-align: center; color: #999;">Loading categories…</p>
                    </div>
                    <input type="hidden" name="category_id" id="selectedCategory">
                    <input type="hidden" name="category_name" id="selectedCategoryName">
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(1)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(3)">Next: Select Sub-Category →</button>
                </div>
            </div>
        </div>

        <!-- Step 3: Select Sub-Category -->
        <div class="step-content" id="step3">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 3: Select Sub-Category</h3>
                    <p>Choose the specific sub-category</p>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label>Selected Category: <strong id="displayCategoryName"></strong></label>
                    </div>
                    <div class="product-grid" id="subcategoryGrid">
                        <!-- Subcategories will be loaded dynamically -->
                    </div>
                    <input type="hidden" name="subcategory_id" id="selectedSubcategory">
                    <input type="hidden" name="subcategory_name" id="selectedSubcategoryName">
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(2)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(4)">Next: Select Product →</button>
                </div>
            </div>
        </div>

        <!-- Step 4: Select Product -->
        <div class="step-content" id="step4">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 4: Select Product & Variation</h3>
                    <p>Choose the specific product to replenish</p>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label>Category: <strong id="displayCategoryName4"></strong></label>
                    </div>
                    <div class="form-group">
                        <label>Sub-Category: <strong id="displaySubcategoryName4"></strong></label>
                    </div>
                    <div class="product-grid" id="productGrid">
                        <!-- Products will be loaded dynamically -->
                    </div>
                    <input type="hidden" name="product_id" id="selectedProduct">
                    <input type="hidden" name="product_name" id="selectedProductName">
                    <input type="hidden" name="measurement_method" id="selectedMeasurementMethod">
                    <input type="hidden" id="selectedProductWeight">
                    <input type="hidden" id="selectedProductRate">
                    <input type="hidden" id="selectedProductHomeLoc">
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(3)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(5)">Next: Enter Quantity →</button>
                </div>
            </div>
        </div>

        <!-- Step 5: Enter Quantity -->
        <div class="step-content" id="step5">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 5: Enter Quantity Received</h3>
                    <p>Specify how many units were received (Weight, Cost & Location will be auto-calculated)</p>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label>Selected Product: <strong id="displayProductName5"></strong></label>
                    </div>
                    <div class="form-group">
                        <label>Measurement Method: <strong id="displayMeasurementMethod5"></strong></label>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Quantity Received <span class="required">*</span></label>
                            <input type="number" name="quantity" id="quantityInput" class="form-control" required min="1" placeholder="Enter quantity (e.g. 50)" style="font-size: 16px; font-weight: 700;">
                        </div>
                        <div class="form-group">
                            <label>Unit</label>
                            <input type="text" id="unitDisplay" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="alert alert-info py-2" style="font-size: 13px;" id="autoCalcPreviewNotice">
                        <i class="fas fa-magic text-primary"></i> <strong>Smart Autofill Ready:</strong> Enter quantity and click below to review instantly, or proceed step-by-step.
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(4)">← Back</button>
                    <button type="button" class="btn btn-outline-primary" style="font-weight: 700;" onclick="expressJumpToReview()">
                        ⚡ Auto-Fill All & Jump to Review →
                    </button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(6)">Next: Enter Weight →</button>
                </div>
            </div>
        </div>

        <!-- Step 6: Enter Weight -->
        <div class="step-content" id="step6">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 6: Enter Total Weight</h3>
                    <p>Specify the total weight of the received material</p>
                </div>
                <div class="form-card-body">
                    <div class="form-group">
                        <label>Quantity: <strong id="displayQuantity6"></strong></label>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Weight (kg) <span class="required">*</span></label>
                            <input type="number" step="0.01" name="total_weight" id="weightInput" class="form-control" required placeholder="Enter total weight">
                        </div>
                        <div class="form-group">
                            <label>Weight per Unit (kg)</label>
                            <input type="number" step="0.01" name="weight_per_unit" id="weightPerUnit" class="form-control" readonly>
                        </div>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(5)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(7)">Next: Enter Cost →</button>
                </div>
            </div>
        </div>

        <!-- Step 7: Enter Cost -->
        <div class="step-content" id="step7">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 7: Enter Purchase Cost</h3>
                    <p>Specify the cost at which this material was purchased</p>
                </div>
                <div class="form-card-body">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Total Cost (₹) <span class="required">*</span></label>
                            <input type="number" step="0.01" name="total_cost" id="costInput" class="form-control" required placeholder="Enter total cost">
                        </div>
                        <div class="form-group">
                            <label>Cost per Unit (₹)</label>
                            <input type="number" step="0.01" name="cost_per_unit" id="costPerUnit" class="form-control" readonly>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Additional Notes</label>
                        <textarea name="cost_notes" class="form-control" placeholder="Any additional cost-related notes"></textarea>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(6)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(8)">Next: Assign Location →</button>
                </div>
            </div>
        </div>

        <!-- Step 8: Assign Location -->
        <div class="step-content" id="step8">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 8: Assign Storage Location</h3>
                    <p>Specify where this material should be stored in the warehouse</p>
                </div>
                <div class="form-card-body">
                    <div class="location-grid" id="locationGrid">
                        <p style="grid-column: 1/-1; text-align: center; color: #999;">Loading locations…</p>
                    </div>
                    <input type="hidden" name="storage_location" id="selectedLocation">
                    <input type="hidden" name="storage_location_desc" id="selectedLocationDesc">
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(7)">← Back</button>
                    <button type="button" class="btn btn-primary" onclick="goToStep(9)">Next: Review →</button>
                </div>
            </div>
        </div>

        <!-- Step 9: Review -->
        <div class="step-content" id="step9">
            <div class="form-card">
                <div class="form-card-header">
                    <h3>Step 9: Review & Confirm</h3>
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
                        <div style="margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid rgba(0,0,0,0.1);">
                            <h4 style="font-size: 14px; color: #1E5AA8; margin: 0 0 12px 0;">📦 Product Information</h4>
                            <div class="summary-item">
                                <span class="summary-label">Category:</span>
                                <span class="summary-value" id="summaryCategory"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Sub-Category:</span>
                                <span class="summary-value" id="summarySubcategory"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Product:</span>
                                <span class="summary-value" id="summaryProduct"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Quantity:</span>
                                <span class="summary-value" id="summaryQuantity"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Total Weight:</span>
                                <span class="summary-value" id="summaryWeight"></span>
                            </div>
                            <div class="summary-item">
                                <span class="summary-label">Purchase Cost:</span>
                                <span class="summary-value" id="summaryCost"></span>
                            </div>
                        </div>
                        
                        <!-- Storage Details -->
                        <div>
                            <h4 style="font-size: 14px; color: #1E5AA8; margin: 0 0 12px 0;">🏭 Storage Information</h4>
                            <div class="summary-item">
                                <span class="summary-label">Storage Location:</span>
                                <span class="summary-value" id="summaryLocation"></span>
                            </div>
                        </div>
                    </div>
                    <div class="form-group" style="margin-top: 20px;">
                        <label>⚠️ Important Note:</label>
                        <div style="background: #fff3cd; border: 1px solid #ffc107; border-radius: 8px; padding: 12px; font-size: 13px; color: #856404;">
                            <strong>Unified Pricing Rule:</strong> When you save this entry, the system will automatically update the selling price for ALL existing stock of this product to match the new purchase cost. This ensures consistent pricing across your entire inventory.
                        </div>
                    </div>
                </div>
                <div class="btn-group">
                    <button type="button" class="btn btn-secondary" onclick="goToStep(8)">← Back</button>
                    <button type="button" class="btn btn-success" onclick="savePurchaseEntry()">✓ Save & Commit Stock</button>
                </div>
            </div>
        </div>

        <!-- Step 10: Complete -->
        <div class="step-content" id="step10">
            <div class="form-card">
                <div class="form-card-body" style="text-align: center; padding: 60px 24px;">
                    <div style="font-size: 64px; margin-bottom: 20px;">✅</div>
                    <h2 style="color: var(--success); margin-bottom: 16px;">Stock Successfully Updated!</h2>
                    <p style="color: var(--text-muted); margin-bottom: 24px;">
                        The inventory has been updated and pricing has been unified across all stock.
                    </p>
                    <div class="summary-card" style="text-align: left; max-width: 500px; margin: 0 auto;">
                        <h3>What Happened:</h3>
                        <div class="summary-item">
                            <span class="summary-label">Stock Added:</span>
                            <span class="summary-value" id="finalQuantity"></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">New Price Applied:</span>
                            <span class="summary-value" id="finalPrice"></span>
                        </div>
                        <div class="summary-item">
                            <span class="summary-label">Storage Location:</span>
                            <span class="summary-value" id="finalLocation"></span>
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
const totalSteps = 10;
let categoriesData = [];
let locationsLoaded = false;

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
    
    // Calculate: Invoice Total + Tax - Discount
    const taxAmount = invoiceTotal * (taxRate / 100);
    const netAmount = invoiceTotal + taxAmount - discount;
    
    document.querySelector('input[name="net_amount"]').value = netAmount.toFixed(2);
}

// Add event listeners for auto-calculation
document.addEventListener('DOMContentLoaded', function() {
    const invoiceTotal = document.querySelector('input[name="invoice_total"]');
    const taxRate = document.querySelector('input[name="tax_rate"]');
    const discount = document.querySelector('input[name="discount"]');
    
    if (invoiceTotal) invoiceTotal.addEventListener('input', calculateNetAmount);
    if (taxRate) taxRate.addEventListener('input', calculateNetAmount);
    if (discount) discount.addEventListener('input', calculateNetAmount);

    loadCategories();

    // Auto-calculate weight and cost live as quantity changes
    const qtyInput = document.getElementById('quantityInput');
    if (qtyInput) {
        qtyInput.addEventListener('input', function() {
            const qty = parseFloat(this.value) || 0;
            const perUnitWeight = parseFloat(document.getElementById('selectedProductWeight').value) || 0;
            const perUnitRate = parseFloat(document.getElementById('selectedProductRate').value) || 0;

            const weightInput = document.getElementById('weightInput');
            if (weightInput && !weightInput.dataset.userEdited) {
                weightInput.value = (qty * perUnitWeight).toFixed(2);
                document.getElementById('weightPerUnit').value = perUnitWeight.toFixed(2);
            }

            const costInput = document.getElementById('costInput');
            if (costInput && !costInput.dataset.userEdited) {
                const computedCost = (qty * perUnitRate).toFixed(2);
                costInput.value = computedCost;
                document.getElementById('costPerUnit').value = perUnitRate.toFixed(2);

                const invTotal = document.getElementById('invoiceTotalInput');
                if (invTotal && (!invTotal.value || parseFloat(invTotal.value) === 0)) {
                    invTotal.value = computedCost;
                    calculateNetAmount();
                }
            }
        });
    }

    document.getElementById('weightInput').addEventListener('input', function() {
        this.dataset.userEdited = '1';
        const totalWeight = parseFloat(this.value) || 0;
        const qty = parseFloat(document.getElementById('quantityInput').value) || 1;
        document.getElementById('weightPerUnit').value = (totalWeight / qty).toFixed(2);
    });

    document.getElementById('costInput').addEventListener('input', function() {
        this.dataset.userEdited = '1';
        const totalCost = parseFloat(this.value) || 0;
        const qty = parseFloat(document.getElementById('quantityInput').value) || 1;
        document.getElementById('costPerUnit').value = (totalCost / qty).toFixed(2);
    });
});

function escapeAttr(str) {
    return String(str ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function loadCategories() {
    fetch('/api/get_categories.php')
        .then(r => r.json())
        .then(res => {
            categoriesData = (res.status === 'success') ? (res.data || []) : [];
            const grid = document.getElementById('categoryGrid');
            grid.innerHTML = '';
            if (categoriesData.length === 0) {
                grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: #999;">No categories yet. Add one via the Categories page first.</p>';
                return;
            }
            categoriesData.forEach(cat => {
                grid.innerHTML += `
                    <div class="product-card" onclick="selectCategory(${cat.id}, '${escapeAttr(cat.name)}', this)">
                        <h4>${escapeHtml(cat.name)}</h4>
                        <p>${escapeHtml(cat.description || '')}</p>
                    </div>
                `;
            });
        });
}

function loadLocations() {
    const homeLoc = (document.getElementById('selectedProductHomeLoc').value || '').trim();
    fetch('/api/get_locations.php')
        .then(r => r.json())
        .then(res => {
            const grid = document.getElementById('locationGrid');
            grid.innerHTML = '';
            const locs = (res.status === 'success') ? (res.data || []) : [];
            if (locs.length === 0) {
                grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: #999;">No warehouse locations configured yet.</p>';
                return;
            }
            locs.forEach(loc => {
                const desc = loc.row_name || '';
                const isHome = (homeLoc !== '' && loc.location_code.toUpperCase() === homeLoc.toUpperCase());
                if (isHome && !document.getElementById('selectedLocation').value) {
                    document.getElementById('selectedLocation').value = loc.location_code;
                    document.getElementById('selectedLocationDesc').value = desc + ' - ' + loc.location_code;
                }
                grid.innerHTML += `
                    <div class="location-card ${isHome ? 'selected' : ''}" onclick="selectLocation('${escapeAttr(loc.location_code)}', '${escapeAttr(desc)} - ${escapeAttr(loc.location_code)}', this)">
                        <div class="location-code">${escapeHtml(loc.location_code)}</div>
                        <div class="location-desc">${escapeHtml(desc)}</div>
                        ${isHome ? '<span class="badge bg-primary mt-1" style="font-size:10px;">★ Product Home Location</span>' : ''}
                    </div>
                `;
            });
            locationsLoaded = true;
        });
}

function goToStep(step) {
    // Validation before moving forward
    if (step > currentStep) {
        if (!validateCurrentStep()) {
            return false;
        }
    }

    // Hide current step
    document.getElementById(`step${currentStep}`).classList.remove('active');
    document.getElementById(`step${currentStep}-indicator`).classList.remove('active');
    
    // Mark as completed
    if (step > currentStep) {
        document.getElementById(`step${currentStep}-indicator`).classList.add('completed');
    } else {
        document.getElementById(`step${currentStep}-indicator`).classList.remove('completed');
    }

    // Show new step
    currentStep = step;
    document.getElementById(`step${currentStep}`).classList.add('active');
    document.getElementById(`step${currentStep}-indicator`).classList.add('active');

    // Update step-specific displays
    updateStepDisplays();
}

function validateCurrentStep() {
    switch(currentStep) {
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
            if (!document.getElementById('selectedCategory').value) {
                alert('Please select a category');
                return false;
            }
            break;
        case 3:
            const catForSub = categoriesData.find(c => String(c.id) === String(document.getElementById('selectedCategory').value));
            const hasSubcategories = catForSub && (catForSub.subcategories || []).length > 0;
            if (hasSubcategories && !document.getElementById('selectedSubcategory').value) {
                alert('Please select a sub-category');
                return false;
            }
            break;
        case 4:
            if (!document.getElementById('selectedProduct').value) {
                alert('Please select a product');
                return false;
            }
            break;
        case 5:
            const quantity = document.getElementById('quantityInput').value;
            if (!quantity || quantity <= 0) {
                alert('Please enter a valid quantity');
                return false;
            }
            break;
        case 6:
            const weight = document.getElementById('weightInput').value;
            if (!weight || weight <= 0) {
                alert('Please enter a valid weight');
                return false;
            }
            break;
        case 7:
            const cost = document.getElementById('costInput').value;
            if (!cost || cost <= 0) {
                alert('Please enter a valid cost');
                return false;
            }
            break;
        case 8:
            if (!document.getElementById('selectedLocation').value) {
                alert('Please select a storage location');
                return false;
            }
            break;
    }
    return true;
}

function updateStepDisplays() {
    if (currentStep === 3) {
        const categoryId = document.getElementById('selectedCategory').value;
        const categoryName = document.getElementById('selectedCategoryName').value;
        document.getElementById('displayCategoryName').textContent = categoryName;
        loadSubcategories(categoryId);
    }

    if (currentStep === 4) {
        document.getElementById('displayCategoryName4').textContent = document.getElementById('selectedCategoryName').value;
        document.getElementById('displaySubcategoryName4').textContent = document.getElementById('selectedSubcategoryName').value || 'None';
        const categoryId = document.getElementById('selectedCategory').value;
        const subcategoryId = document.getElementById('selectedSubcategory').value;
        loadProducts(categoryId, subcategoryId);
    }

    if (currentStep === 5) {
        document.getElementById('displayProductName5').textContent = document.getElementById('selectedProductName').value;
        const method = document.getElementById('selectedMeasurementMethod').value;
        document.getElementById('displayMeasurementMethod5').textContent = method || 'Not specified';
        document.getElementById('unitDisplay').value = 'Pieces / Units';
    }

    if (currentStep === 6) {
        const quantity = document.getElementById('quantityInput').value;
        document.getElementById('displayQuantity6').textContent = quantity;

        const weightInput = document.getElementById('weightInput');
        if (!weightInput.dataset.userEdited) {
            const perUnit = parseFloat(document.getElementById('selectedProductWeight').value) || 0;
            const qty = parseFloat(quantity) || 0;
            weightInput.value = (qty * perUnit).toFixed(2);
            document.getElementById('weightPerUnit').value = perUnit.toFixed(2);
        }
    }

    if (currentStep === 7) {
        const costInput = document.getElementById('costInput');
        if (!costInput.dataset.userEdited) {
            const rate = parseFloat(document.getElementById('selectedProductRate').value) || 0;
            const qty = parseFloat(document.getElementById('quantityInput').value) || 0;
            costInput.value = (rate * qty).toFixed(2);
        }
        const totalCost = parseFloat(costInput.value) || 0;
        const qty = parseFloat(document.getElementById('quantityInput').value) || 1;
        document.getElementById('costPerUnit').value = (totalCost / qty).toFixed(2);
    }

    if (currentStep === 8) {
        loadLocations();
    }

    if (currentStep === 9) {
        updateSummary();
    }
}

function selectCategory(id, name, element) {
    document.querySelectorAll('#categoryGrid .product-card').forEach(card => card.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('selectedCategory').value = id;
    document.getElementById('selectedCategoryName').value = name;
    document.getElementById('selectedSubcategory').value = '';
    document.getElementById('selectedSubcategoryName').value = '';
    document.getElementById('selectedProduct').value = '';
}

function loadSubcategories(categoryId) {
    const grid = document.getElementById('subcategoryGrid');
    grid.innerHTML = '';

    const category = categoriesData.find(c => String(c.id) === String(categoryId));
    const subs = category ? (category.subcategories || []) : [];

    if (subs.length === 0) {
        grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: #999;">This category has no sub-categories. Click Next to continue.</p>';
        return;
    }

    subs.forEach(sub => {
        grid.innerHTML += `
            <div class="product-card" onclick="selectSubcategory(${sub.id}, '${escapeAttr(sub.name)}', this)">
                <h4>${escapeHtml(sub.name)}</h4>
            </div>
        `;
    });
}

function selectSubcategory(id, name, element) {
    document.querySelectorAll('#subcategoryGrid .product-card').forEach(card => card.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('selectedSubcategory').value = id;
    document.getElementById('selectedSubcategoryName').value = name;
    document.getElementById('selectedProduct').value = '';
}

function loadProducts(categoryId, subcategoryId) {
    const grid = document.getElementById('productGrid');
    grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: #999;">Loading products…</p>';

    let url = '/api/get_products_by_category.php?category_id=' + encodeURIComponent(categoryId);
    if (subcategoryId) {
        url += '&subcategory_id=' + encodeURIComponent(subcategoryId);
    }

    fetch(url).then(r => r.json()).then(res => {
        grid.innerHTML = '';
        const prods = (res.status === 'success') ? (res.data || []) : [];
        if (prods.length === 0) {
            grid.innerHTML = '<p style="grid-column: 1/-1; text-align: center; color: #999;">No products found here yet. Add one via the Add Product page first.</p>';
            return;
        }
        prods.forEach(prod => {
            const rawWeight = parseFloat(String(prod.weight).replace(/[^0-9.]/g, '')) || 0;
            const homeLoc = prod.location || '';
            grid.innerHTML += `
                <div class="product-card" onclick="selectProduct(${prod.id}, '${escapeAttr(prod.name)}', '${escapeAttr(prod.mode)}', ${rawWeight}, ${parseFloat(prod.rate) || 0}, '${escapeAttr(homeLoc)}', this)">
                    <h4>${escapeHtml(prod.name)}</h4>
                    <p>${escapeHtml(prod.size || '')}</p>
                    <p><strong>${escapeHtml(prod.mode || 'Not specified')}</strong></p>
                    <p>Stock: ${prod.stock} pcs</p>
                    ${homeLoc ? `<span style="display:inline-block; font-size:11px; font-weight:600; color:#3730a3; background:#eef2ff; padding:2px 6px; border-radius:4px; margin-top:4px;"><i class="fas fa-map-marker-alt"></i> Home: Rack ${escapeHtml(homeLoc)}</span>` : ''}
                </div>
            `;
        });
    });
}

function selectProduct(id, name, method, perUnitValue, rate, locationCode, element) {
    document.querySelectorAll('#productGrid .product-card').forEach(card => card.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('selectedProduct').value = id;
    document.getElementById('selectedProductName').value = name;
    document.getElementById('selectedMeasurementMethod').value = method;
    document.getElementById('selectedProductWeight').value = perUnitValue;
    document.getElementById('selectedProductRate').value = rate;
    document.getElementById('selectedProductHomeLoc').value = locationCode || '';

    delete document.getElementById('weightInput').dataset.userEdited;
    delete document.getElementById('costInput').dataset.userEdited;
}

function selectLocation(code, desc, element) {
    document.querySelectorAll('.location-card').forEach(card => card.classList.remove('selected'));
    element.classList.add('selected');
    document.getElementById('selectedLocation').value = code;
    document.getElementById('selectedLocationDesc').value = desc;
}

function expressJumpToReview() {
    const quantity = parseFloat(document.getElementById('quantityInput').value) || 0;
    if (quantity <= 0) {
        alert('Please enter a valid quantity first.');
        document.getElementById('quantityInput').focus();
        return;
    }

    // Auto-calculate Weight
    const perUnitWeight = parseFloat(document.getElementById('selectedProductWeight').value) || 0;
    document.getElementById('weightInput').value = (quantity * perUnitWeight).toFixed(2);
    document.getElementById('weightPerUnit').value = perUnitWeight.toFixed(2);

    // Auto-calculate Cost
    const perUnitRate = parseFloat(document.getElementById('selectedProductRate').value) || 0;
    const computedCost = (quantity * perUnitRate).toFixed(2);
    document.getElementById('costInput').value = computedCost;
    document.getElementById('costPerUnit').value = perUnitRate.toFixed(2);

    const invTotal = document.getElementById('invoiceTotalInput');
    if (invTotal && (!invTotal.value || parseFloat(invTotal.value) === 0)) {
        invTotal.value = computedCost;
        calculateNetAmount();
    }

    // Auto-select Home Location if available
    const homeLoc = document.getElementById('selectedProductHomeLoc').value || 'A1';
    if (!document.getElementById('selectedLocation').value) {
        document.getElementById('selectedLocation').value = homeLoc;
        document.getElementById('selectedLocationDesc').value = 'Assigned - ' + homeLoc;
    }

    // Mark steps 5, 6, 7, 8 as completed
    for (let s = 5; s <= 8; s++) {
        const ind = document.getElementById(`step${s}-indicator`);
        if (ind) ind.classList.add('completed');
    }

    goToStep(9);
}

function updateSummary() {
    // Invoice Details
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
    
    // Product Details
    document.getElementById('summaryCategory').textContent = document.getElementById('selectedCategoryName').value;
    document.getElementById('summarySubcategory').textContent = document.getElementById('selectedSubcategoryName').value || 'None';
    document.getElementById('summaryProduct').textContent = document.getElementById('selectedProductName').value;
    document.getElementById('summaryQuantity').textContent = document.getElementById('quantityInput').value;
    document.getElementById('summaryWeight').textContent = document.getElementById('weightInput').value + ' kg';
    document.getElementById('summaryCost').textContent = '₹' + document.getElementById('costInput').value;
    
    // Storage Details
    document.getElementById('summaryLocation').textContent = document.getElementById('selectedLocationDesc').value;
}

function savePurchaseEntry() {
    const formData = new FormData(document.getElementById('purchaseForm'));
    const saveBtn = document.querySelector('#step9 .btn-success');
    if (saveBtn) saveBtn.disabled = true;

    fetch('/api/save_purchase_entry.php', {
        method: 'POST',
        body: formData
    })
    .then(r => r.json())
    .then(res => {
        if (res.status === 'success') {
            document.getElementById('finalQuantity').textContent = document.getElementById('quantityInput').value + ' units';
            document.getElementById('finalPrice').textContent = '₹' + (parseFloat(res.rate) || 0).toFixed(2) + ' per unit';
            document.getElementById('finalLocation').textContent = document.getElementById('selectedLocationDesc').value;
            goToStep(10);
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
    document.querySelectorAll('.step-content').forEach(step => step.classList.remove('active'));
    document.querySelectorAll('.step-item').forEach(item => {
        item.classList.remove('active', 'completed');
    });
    document.getElementById('step1').classList.add('active');
    document.getElementById('step1-indicator').classList.add('active');

    document.querySelectorAll('.product-card, .location-card').forEach(card => card.classList.remove('selected'));
    document.getElementById('subcategoryGrid').innerHTML = '';
    document.getElementById('productGrid').innerHTML = '';
    delete document.getElementById('weightInput').dataset.userEdited;
    delete document.getElementById('costInput').dataset.userEdited;
    const saveBtn = document.querySelector('#step9 .btn-success');
    if (saveBtn) saveBtn.disabled = false;
    generateNewInvoiceNo();
}

function generateInvoicePDF() {
    const formData = new FormData(document.getElementById('purchaseForm'));
    const data = Object.fromEntries(formData);
    
    console.log('Generating Invoice PDF with data:', data);
    
    const invoiceContent = `
INVOICE
========================================
Supplier: ${data.supplier_name}
Invoice Number: ${data.invoice_number}
Invoice Date: ${data.invoice_date}
========================================
Product: ${data.product_name}
Category: ${data.category_name}
Sub-Category: ${data.subcategory_name}
Quantity: ${data.quantity}
Weight: ${data.total_weight} kg
Cost: ₹${data.total_cost}
Location: ${data.storage_location_desc}
========================================
Invoice Total: ₹${data.invoice_total}
Tax: ${data.tax_rate}%
Discount: ₹${data.discount}
Net Amount: ₹${data.net_amount}
Payment Terms: ${data.payment_terms}
========================================
Generated by Fabrication Admin System
    `;
    
    const blob = new Blob([invoiceContent], { type: 'text/plain' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = `Invoice_${data.invoice_number}.txt`;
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
