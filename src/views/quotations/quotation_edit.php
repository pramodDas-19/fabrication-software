<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/length_stock_helper.php';
require_once __DIR__ . '/../../config/erp_enhancements_helper.php';

requireRoles(['admin', 'sales']);

$quotationId = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
if ($quotationId <= 0) {
    die('Quotation not found.');
}

$error = '';
$success = '';

// Handle POST Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $conn->begin_transaction();
    try {
        $customerId = (int)($_POST['client_id'] ?? $_POST['customer_id'] ?? 0);
        if ($customerId <= 0) {
            throw new Exception('Please select a valid customer.');
        }

        $transportCharges = isset($_POST['transport_charges']) ? (float)$_POST['transport_charges'] : 0;
        $discountPercent = isset($_POST['discount']) ? (float)$_POST['discount'] : (float)($_POST['discount_percent'] ?? 0);
        $notes = !empty($_POST['notes']) ? $conn->real_escape_string(trim($_POST['notes'])) : '';
        $followupDate = !empty($_POST['followup_date']) ? $conn->real_escape_string($_POST['followup_date']) : null;
        $followupSql = $followupDate ? "'$followupDate'" : "NULL";

        if (!isset($_POST['product_id']) || !is_array($_POST['product_id'])) {
            throw new Exception('Please add at least one material.');
        }

        $items = [];
        $itemsSubtotal = 0;
        $count = count($_POST['product_id']);

        for ($i = 0; $i < $count; $i++) {
            $pid = (int)($_POST['product_id'][$i] ?? 0);
            $qty = (float)($_POST['quantity'][$i] ?? 0);

            if ($pid <= 0 || $qty <= 0) {
                continue;
            }

            $prodRes = $conn->query("SELECT product_id, product_name, calculation_mode, rate, weight, standard_size FROM products WHERE product_id = $pid");
            if (!$prodRes || $prodRes->num_rows === 0) {
                throw new Exception("Product #$pid could not be found.");
            }
            $pData = $prodRes->fetch_assoc();

            $mode = $conn->real_escape_string(trim($_POST['mode'][$i] ?? $pData['calculation_mode'] ?? 'per_piece'));
            $weight = (float)($pData['weight'] ?? 0);
            $basePrice = isset($_POST['base_price'][$i]) && $_POST['base_price'][$i] !== '' ? (float)$_POST['base_price'][$i] : (float)$pData['rate'];
            $adjustment = isset($_POST['adjustment'][$i]) && $_POST['adjustment'][$i] !== '' ? (float)$_POST['adjustment'][$i] : 0;
            $finalPrice = isset($_POST['final_price'][$i]) && $_POST['final_price'][$i] !== '' ? (float)$_POST['final_price'][$i] : ($basePrice + $adjustment);
            $lengthLabel = $conn->real_escape_string(trim((string)($_POST['length_label'][$i] ?? '')));
            $sellBy = $conn->real_escape_string(trim((string)($_POST['sell_by'][$i] ?? '')));
            $itemDesc = $conn->real_escape_string(trim((string)($_POST['item_description'][$i] ?? '')));

            $rowAmount = round($qty * $finalPrice, 2);

            $itemsSubtotal += $rowAmount;

            $items[] = [
                'product_id'       => $pid,
                'mode'             => $mode,
                'length_label'     => $lengthLabel,
                'sell_by'          => $sellBy,
                'item_description' => $itemDesc,
                'qty'              => $qty,
                'weight'           => $weight,
                'base_price'       => $basePrice,
                'adjustment'       => $adjustment,
                'final_price'      => $finalPrice,
                'rate'             => $finalPrice,
                'amount'           => $rowAmount,
            ];
        }

        if (empty($items)) {
            throw new Exception('Please include at least one material with a quantity greater than zero.');
        }

        $discountAmount = max(0, $discountPercent);
        $transportGst   = round($transportCharges * 0.18, 2);
        $grandTotal = $itemsSubtotal + $transportCharges + $transportGst - $discountAmount;

        // 1. Update Quotation record
        $updateQ = "UPDATE quotations SET 
                    customer_id = $customerId,
                    transport_charges = $transportCharges,
                    discount_percent = $discountPercent,
                    total_amount = $itemsSubtotal,
                    grand_total = $grandTotal,
                    notes = '$notes',
                    followup_date = $followupSql
                    WHERE id = $quotationId";

        if (!$conn->query($updateQ)) {
            throw new Exception('Failed to update quotation: ' . $conn->error);
        }

        // 2. Delete existing quotation_items and re-insert
        $conn->query("DELETE FROM quotation_items WHERE quotation_id = $quotationId");

        foreach ($items as $it) {
            $insertItem = "INSERT INTO quotation_items 
                           (quotation_id, product_id, mode, length_label, sell_by, item_description, quantity, rate, total, base_price, adjustment, final_price, amount)
                           VALUES 
                           ($quotationId, {$it['product_id']}, '{$it['mode']}', '{$it['length_label']}', '{$it['sell_by']}', '{$it['item_description']}', {$it['qty']}, {$it['final_price']}, {$it['amount']}, {$it['base_price']}, {$it['adjustment']}, {$it['final_price']}, {$it['amount']})";
            if (!$conn->query($insertItem)) {
                throw new Exception('Failed to save line item: ' . $conn->error);
            }
        }

        $conn->commit();
        logActivity($conn, 'Quotations', "Updated quotation #$quotationId", '', "₹" . number_format((float)$grandTotal, 2) . " (" . count($items) . " items)");
        header("Location: quotation_view.php?id=$quotationId&updated=1");
        exit;

    } catch (Exception $e) {
        $conn->rollback();
        $error = $e->getMessage();
    }
}

// Fetch Quotation Data
$quotationResult = $conn->query("SELECT * FROM quotations WHERE id = $quotationId");
$quotation = $quotationResult ? $quotationResult->fetch_assoc() : null;
if (!$quotation) {
    die('Quotation not found.');
}

// Fetch Customers
$customers = $conn->query("SELECT id, name, company, phone, contact_person, address, additional_info FROM customers ORDER BY name ASC");

// Fetch Products for dropdown (grouped by category)
ensureLengthStockSchema($conn);
$lengthStockMap = getProductLengthStockMap($conn);
$suggestedProducts = getSuggestedProducts($conn, 8);
$products_res = $conn->query("
    SELECT p.product_id, p.product_name, p.brand_name, p.weight, COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size, p.calculation_mode, p.rate, COALESCE(p.bundle_rate, 0) AS bundle_rate, p.location_code, COALESCE(p.quantity, 0) AS stock, COALESCE(NULLIF(c.category_name, ''), 'Uncategorized') AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY category_name ASC, p.product_name ASC
");
$all_products = [];
$grouped_products = [];
if ($products_res) {
    while ($p = $products_res->fetch_assoc()) {
        $all_products[] = $p;
        $grouped_products[$p['category_name']][] = $p;
    }
}

// Fetch Existing Line Items
$existingItemsRes = $conn->query("
    SELECT qi.*, p.product_name, p.brand_name, p.weight AS prod_weight, COALESCE(NULLIF(p.size, ''), p.standard_size, '') AS standard_size, p.calculation_mode AS prod_mode, p.rate AS prod_rate, p.location_code, COALESCE(p.quantity, 0) AS stock,
           COALESCE(NULLIF(pls.rate, 0), p.rate, 0) AS live_rate,
           COALESCE(NULLIF(pls.weight_per_piece, 0), p.weight, 0) AS live_weight
    FROM quotation_items qi
    LEFT JOIN products p ON qi.product_id = p.product_id
    LEFT JOIN product_length_stock pls ON pls.product_id = qi.product_id AND pls.length_label = qi.length_label AND qi.length_label != ''
    WHERE qi.quotation_id = $quotationId
    ORDER BY qi.id ASC
");
$existingItems = [];
if ($existingItemsRes) {
    while ($it = $existingItemsRes->fetch_assoc()) {
        $existingItems[] = $it;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .quote-page { margin-bottom: 40px; }
    .quote-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 3px 14px rgba(30, 90, 168, 0.05);
        padding: 22px;
        margin-bottom: 20px;
    }
    .quote-card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding-bottom: 12px;
        margin-bottom: 16px;
        border-bottom: 1px solid #eef2f6;
    }
    .quote-card-header h5 {
        margin: 0;
        color: #1E5AA8;
        font-size: 16px;
        font-weight: 700;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .customer-preview-box {
        display: none;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 14px 18px;
        margin-top: 14px;
    }
    .customer-preview-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 10px 16px;
        font-size: 13px;
    }
    .cust-info-item span {
        color: #64748b;
        font-size: 11px;
        text-transform: uppercase;
        display: block;
        font-weight: 600;
    }
    .cust-info-item strong {
        color: #1e293b;
        font-size: 13px;
    }
    .items-table { margin-bottom: 0; width: 100%; }
    .items-table thead th {
        background: #ebf5fb;
        border-bottom: 2px solid #5dade2;
        color: #1a5276;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 10px 8px;
        white-space: nowrap;
    }
    .items-table td {
        vertical-align: middle;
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
    .stock-chip.low { background: #fce8e6; color: #c5221f; }
    .sticky-summary { position: sticky; top: 20px; }
    .summary-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 22px;
        box-shadow: 0 4px 20px rgba(30, 90, 168, 0.08);
    }
    .summary-card h6 {
        font-size: 15px;
        font-weight: 700;
        color: #1E5AA8;
        border-bottom: 2px solid #5dade2;
        padding-bottom: 10px;
        margin-bottom: 16px;
    }
    .summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        font-size: 13px;
        color: #475569;
    }
    .summary-row.grand-total {
        border-top: 2px solid #e2e8f0;
        padding-top: 14px;
        margin-top: 8px;
        font-size: 18px;
        font-weight: 800;
        color: #1E5AA8;
    }
    .btn-gradient-submit {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        border: none;
        color: #fff;
        font-weight: 700;
        padding: 12px 24px;
        border-radius: 8px;
        width: 100%;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        transition: all 0.2s ease;
    }
    .btn-gradient-submit:hover {
        color: #fff;
        opacity: 0.95;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(30, 90, 168, 0.25);
    }
    /* Select2 in quotation items table */
    .items-table .select2-container { width: 100% !important; }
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
    .item-num-badge { width: 28px; height: 28px; border-radius: 50%; background: #eff6ff; color: #1E5AA8; border: 1px solid #bfdbfe; font-weight: 800; font-size: 12px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .quick-suggest-chip { border: 1px solid #cbd5e1; background: #f8fafc; color: #1e293b; border-radius: 999px; padding: 4px 11px; font-size: 11.5px; font-weight: 600; cursor: pointer; transition: all 0.15s ease; }
    .quick-suggest-chip:hover { background: #1E5AA8; color: #fff; border-color: #1E5AA8; }
    .select2-dropdown {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12) !important;
        z-index: 9999 !important;
    }
    .select2-search--dropdown { padding: 8px !important; }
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
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper"><div class="content quote-page">

    <!-- Top Breadcrumb & Heading -->
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 gap-2">
        <div>
            <h4 style="font-weight: 800; color: #1e293b; margin: 0; font-size: 22px;">
                <i class="fas fa-edit text-primary me-2"></i> Edit Quotation
            </h4>
            <span class="text-muted" style="font-size: 13px;">
                Quotation #<?= htmlspecialchars(!empty($quotation['quotation_number']) ? $quotation['quotation_number'] : ('QTN-' . str_pad($quotationId, 4, '0', STR_PAD_LEFT))) ?>
                &middot; Created on <?= date('d M Y', strtotime($quotation['created_at'])) ?>
            </span>
        </div>
        <div class="d-flex gap-2">
            <a href="quotation_view.php?id=<?= $quotationId ?>" class="btn btn-outline-secondary" style="border-radius: 8px; font-weight: 600;">
                <i class="fas fa-eye me-1"></i> View Quotation
            </a>
            <a href="quotation_list.php" class="btn btn-light" style="border-radius: 8px; font-weight: 600;">
                <i class="fas fa-arrow-left me-1"></i> Quotation List
            </a>
        </div>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="fas fa-exclamation-circle me-1"></i> <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="POST" id="quotationForm">
        <input type="hidden" name="id" value="<?= $quotationId ?>">
        <div class="row">
            <!-- Left Column: Form Fields -->
            <div class="col-lg-8 col-12">

                <!-- 1. Customer Card -->
                <div class="quote-card">
                    <div class="quote-card-header">
                        <h5><i class="fas fa-user-check"></i> Customer Information</h5>
                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#newCustomerModal" style="border-radius: 6px; font-weight: 600;">
                            <i class="fas fa-plus me-1"></i> New Customer
                        </button>
                    </div>

                    <div class="row">
                        <div class="col-12">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Select Existing Customer</label>
                            <select name="client_id" id="customer_select" class="form-select select2" required style="font-size: 14px;">
                                <option value="">-- Choose Customer --</option>
                                <?php
                                if ($customers) {
                                    while ($row = $customers->fetch_assoc()) {
                                        $selected = ($row['id'] == $quotation['customer_id']) ? 'selected' : '';
                                        $label = htmlspecialchars($row['name']);
                                        if (!empty($row['company'])) $label .= " (" . htmlspecialchars($row['company']) . ")";
                                        if (!empty($row['phone'])) $label .= " - " . htmlspecialchars($row['phone']);
                                        echo "<option value='{$row['id']}' $selected>$label</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>

                    <!-- Customer Preview Box -->
                    <div class="customer-preview-box" id="customerPreview">
                        <div class="customer-preview-grid">
                            <div class="cust-info-item">
                                <span>Phone Number</span>
                                <strong id="lblPhone">-</strong>
                            </div>
                            <div class="cust-info-item">
                                <span>Company / Entity</span>
                                <strong id="lblCompany">-</strong>
                            </div>
                            <div class="cust-info-item">
                                <span>Contact Person</span>
                                <strong id="lblContact">-</strong>
                            </div>
                            <div class="cust-info-item">
                                <span>Billing Address</span>
                                <strong id="lblAddress">-</strong>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" name="client_phone" id="client_phone">
                    <input type="hidden" name="client_company" id="client_company">
                    <input type="hidden" name="contact_person" id="contact_person">
                    <input type="hidden" name="client_address" id="client_address">
                    <input type="hidden" name="additional_info" id="additional_info">
                </div>

                <!-- 2. Quotation Line Items Card -->
                <div class="quote-card">
                    <div class="quote-card-header">
                        <h5><i class="fas fa-layer-group"></i> Materials & Line Items <span class="badge bg-primary ms-2" id="itemsCountBadge" style="font-size: 11px;"><?= max(1, count($existingItems)) ?> item(s)</span></h5>
                        <span class="text-muted" style="font-size: 12px;">Modify materials, quantities, and rates</span>
                    </div>

                    <?php if (!empty($suggestedProducts)): ?>
                    <div class="mb-3 p-2 rounded" style="background: #f8fafc; border: 1px dashed #cbd5e1;">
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
                        <?php if (!empty($existingItems)): ?>
                            <?php foreach ($existingItems as $idx => $it): 
                                $rowPid = (int)$it['product_id'];
                                $rowMode = $it['mode'] ?? $it['prod_mode'] ?? 'per_piece';
                                $rowProdMode = $it['prod_mode'] ?: $rowMode;
                                $rowBase = (float)($it['base_price'] ?? $it['prod_rate'] ?? 0);
                                $rowAdj = (float)($it['adjustment'] ?? 0);
                                $rowFinal = (float)($it['final_price'] ?? $it['rate'] ?? ($rowBase + $rowAdj));
                                $rowQty = (float)($it['quantity'] ?? 1);
                                $rowSubtotal = (float)($it['amount'] ?? $it['total'] ?? ($rowFinal * $rowQty));
                                $rowStock = (float)($it['stock'] ?? 0);
                                $rowLoc = $it['location_code'] ?? 'Unassigned';
                                $rowWeight = (float)($it['prod_weight'] ?? 0);
                                $rowLenLbl = trim((string)($it['length_label'] ?? ''));
                                $rowSellBy = trim((string)($it['sell_by'] ?? ''));
                                $rowLengths = $lengthStockMap[$rowPid] ?? [];
                                $rowProdRate = (float)($it['prod_rate'] ?? 0);
                                $rowBundleRate = 0.0;
                                foreach ($all_products as $ap) {
                                    if ((int)$ap['product_id'] === $rowPid) { $rowBundleRate = (float)($ap['bundle_rate'] ?? 0); break; }
                                }
                            ?>
                                <div class="product_row item-card mb-3 p-3 bg-white" style="border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);" data-stock="<?= $rowStock ?>" data-mode="<?= htmlspecialchars($rowProdMode) ?>" data-weight="<?= $rowWeight ?>" data-fallback-rate="<?= $rowProdRate ?>" data-bundle-rate="<?= $rowBundleRate ?>" data-loc="<?= htmlspecialchars($rowLoc) ?>">
                                    <!-- Row 1: Numbering, Material / Product & Actions -->
                                    <div class="d-flex align-items-center gap-2 mb-2">
                                        <span class="item-num-badge"><?= $idx + 1 ?></span>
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
                                                        <?php foreach ($catProds as $p):
                                                            $pSelected = ($p['product_id'] == $rowPid) ? 'selected' : '';
                                                        ?>
                                                            <option value="<?= $p['product_id'] ?>"
                                                                    <?= $pSelected ?>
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
                                        <select name="length_label[]" class="form-select form-select-sm length_select" style="<?= empty($rowLengths) ? 'display:none;' : '' ?> max-width: 240px; font-size: 12px; font-weight: 600; border-color: #93c5fd; background-color: #eff6ff; color: #1e40af;">
                                            <?php if (empty($rowLengths)): ?>
                                                <option value="<?= htmlspecialchars($rowLenLbl) ?>" selected><?= htmlspecialchars($rowLenLbl) ?></option>
                                            <?php else: ?>
                                                <?php foreach ($rowLengths as $ls):
                                                    $lLbl = $ls['length_label'];
                                                    $wtTxt = ((float)$ls['weight_per_piece'] > 0) ? " | {$ls['weight_per_piece']} kg" : '';
                                                ?>
                                                    <option value="<?= htmlspecialchars($lLbl) ?>" <?= (strcasecmp($lLbl, $rowLenLbl) === 0) ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($lLbl) ?> (Stock: <?= $ls['quantity'] ?><?= $wtTxt ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </select>
                                        <select name="sell_by[]" class="form-select form-select-sm sell_by_select" style="<?= ($rowProdMode !== 'per_meter') ? 'display:none;' : '' ?> max-width: 230px; font-size: 12px; font-weight: 600; border-color: #6ee7b7; background-color: #ecfdf5; color: #065f46;">
                                            <?php if ($rowProdMode !== 'per_meter'): ?>
                                                <option value="" selected></option>
                                            <?php else: ?>
                                                <option value="meter" <?= ($rowSellBy !== 'bundle') ? 'selected' : '' ?>>Sell By: Meter (₹<?= number_format($rowProdRate, 2) ?>/m)</option>
                                                <option value="bundle" <?= ($rowSellBy === 'bundle') ? 'selected' : '' ?>>Sell By: Full Bundle/Roll<?= $rowBundleRate > 0 ? ' (₹' . number_format($rowBundleRate, 2) . ')' : '' ?></option>
                                            <?php endif; ?>
                                        </select>
                                        <span class="stock-chip stock-chip-display <?= $rowStock <= 0 ? 'low' : '' ?>">
                                            <i class="fas fa-boxes"></i> In Stock: <?= $rowStock ?>
                                        </span>
                                        <span class="location-chip" style="font-size: 11px; color:#475569;">
                                            <i class="fas fa-map-marker-alt"></i> Yard: <?= htmlspecialchars($rowLoc) ?>
                                            <?= $rowWeight > 0 ? " &middot; {$rowWeight} kg/pc" : '' ?>
                                        </span>
                                        <?php
                                            $liveRawRate = (float)($it['live_rate'] ?? $rowBase);
                                            $liveWeight = (float)preg_replace('/[^0-9.]/', '', (string)($it['live_weight'] ?? $rowWeight));
                                            $sizeTxt = trim($rowLenLbl . ' ' . ($it['standard_size'] ?? '') . ' ' . ($it['product_name'] ?? ''));
                                            $liveUnitRate = calculateQuotationUnitRate($liveRawRate, $it['prod_mode'] ?: $rowMode, $liveWeight, $sizeTxt);
                                            if (abs($liveUnitRate - $rowBase) > 0.01):
                                        ?>
                                            <span class="badge bg-warning text-dark price-alert-badge d-inline-flex align-items-center gap-1" style="font-size: 11px; padding: 4px 8px;">
                                                <i class="fas fa-exclamation-triangle"></i>
                                                Price Updated: ₹<?= number_format($rowBase, 2) ?> &rarr; ₹<?= number_format($liveUnitRate, 2) ?>
                                                <button type="button" class="btn btn-dark btn-sm py-0 px-2 ms-1 apply-latest-price-btn"
                                                        data-latest-rate="<?= $liveUnitRate ?>"
                                                        data-latest-weight="<?= $liveWeight ?>"
                                                        style="font-size: 10.5px;">
                                                    Update This Price
                                                </button>
                                            </span>
                                        <?php endif; ?>
                                        <input type="hidden" class="stock_display" value="<?= $rowStock ?>">
                                    </div>

                                    <!-- Row 2: 4 Clean Columns (Zero side scrolling!) -->
                                    <div class="row g-2 align-items-center">
                                        <div class="col-md-3 col-6">
                                            <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Unit Mode</label>
                                            <input type="text" name="mode[]" class="form-control calc_mode" readonly value="<?= htmlspecialchars($rowMode) ?>" style="font-size: 12px; background: #f8fafc; height: 38px;">
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Rate (₹)</label>
                                            <input type="number" step="any" name="final_price[]" class="form-control final_price" value="<?= number_format($rowFinal, 2, '.', '') ?>" required style="font-size: 13px; font-weight: 700; color: #1E5AA8; height: 38px;">
                                            <input type="hidden" name="base_price[]" class="base_price" value="<?= number_format($rowBase, 2, '.', '') ?>">
                                            <input type="hidden" name="adjustment[]" class="adjustment" value="<?= number_format((float)($it['adjustment'] ?? 0), 2, '.', '') ?>">
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Quantity</label>
                                            <input type="number" name="quantity[]" class="form-control qty" min="1" step="any" value="<?= $rowQty ?>" required style="font-size: 14px; font-weight: 700; height: 38px;">
                                            <span class="stock-warning text-danger" style="display:none; font-size: 10px; font-weight: 700;">Exceeds stock!</span>
                                        </div>
                                        <div class="col-md-3 col-6">
                                            <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Subtotal (₹)</label>
                                            <input type="text" name="subtotal[]" class="form-control subtotal" readonly value="<?= number_format($rowSubtotal, 2, '.', '') ?>" style="font-size: 14px; font-weight: 800; color: #1E5AA8; background: #f8fafc; height: 38px;">
                                        </div>
                                        <div class="col-12 mt-1">
                                            <input type="text" name="item_description[]" class="form-control form-control-sm" value="<?= htmlspecialchars($it['item_description'] ?? '') ?>" placeholder="Optional item note / description" style="font-size: 12px;">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="product_row item-card mb-3 p-3 bg-white" style="border: 1px solid #e2e8f0; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                                <!-- Row 1: Numbering, Material / Product & Actions -->
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <span class="item-num-badge">1</span>
                                    <div class="flex-grow-1" style="min-width: 0;">
                                        <select name="product_id[]" class="form-select product_select" required style="font-size: 13px;">
                                            <option value="">-- Select Material --</option>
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

                                <!-- Row 2: 4 Clean Columns (Zero side scrolling!) -->
                                <div class="row g-2 align-items-center">
                                    <div class="col-md-3 col-6">
                                        <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Unit Mode</label>
                                        <input type="text" name="mode[]" class="form-control calc_mode" readonly placeholder="Auto" style="font-size: 12px; background: #f8fafc; height: 38px;">
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Rate (₹)</label>
                                        <input type="number" step="any" name="final_price[]" class="form-control final_price" required style="font-size: 13px; font-weight: 700; color: #1E5AA8; height: 38px;">
                                        <input type="hidden" name="base_price[]" class="base_price">
                                        <input type="hidden" name="adjustment[]" class="adjustment" value="0">
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Quantity</label>
                                        <input type="number" name="quantity[]" class="form-control qty" min="1" step="any" required style="font-size: 14px; font-weight: 700; height: 38px;">
                                        <span class="stock-warning text-danger" style="display:none; font-size: 10px; font-weight: 700;">Exceeds stock!</span>
                                    </div>
                                    <div class="col-md-3 col-6">
                                        <label class="form-label text-muted mb-1" style="font-size: 11px; font-weight: 700; text-transform: uppercase;">Subtotal (₹)</label>
                                        <input type="text" name="subtotal[]" class="form-control subtotal" readonly style="font-size: 14px; font-weight: 800; color: #1E5AA8; background: #f8fafc; height: 38px;">
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="mt-3">
                        <button type="button" class="btn btn-outline-primary" id="add_product" style="border-radius: 8px; font-weight: 600;">
                            <i class="fas fa-plus me-1"></i> Add Another Material
                        </button>
                    </div>
                </div>

                <!-- 3. Follow-up & Commercial Notes Card -->
                <div class="quote-card">
                    <div class="quote-card-header">
                        <h5><i class="fas fa-calendar-alt"></i> Follow-up & Commercial Notes</h5>
                    </div>
                    <div class="row">
                        <div class="col-md-4 col-12 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Follow-up Date</label>
                            <input type="date" name="followup_date" class="form-control" value="<?= htmlspecialchars($quotation['followup_date'] ?? '') ?>" style="font-size: 13px;">
                        </div>
                        <div class="col-md-8 col-12 mb-3">
                            <label class="form-label" style="font-size: 12px; text-transform: uppercase; font-weight: 600; color: #475569;">Commercial Terms / Remarks</label>
                            <textarea name="notes" class="form-control" rows="2" placeholder="e.g., Payment 50% advance, delivery within 3 days..." style="font-size: 13px;"><?= htmlspecialchars($quotation['notes'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Column: Sticky Pricing & Action Summary -->
            <div class="col-lg-4 col-12">
                <div class="sticky-summary">
                    <div class="summary-card">
                        <h6><i class="fas fa-receipt me-1"></i> Quotation Summary</h6>

                        <div class="summary-row">
                            <span>Materials Subtotal:</span>
                            <strong>₹ <span id="itemsSubtotal"><?= number_format((float)($quotation['total_amount'] ?? 0), 2) ?></span></strong>
                        </div>

                        <!-- Transport / Logistics -->
                        <div class="mb-3 mt-2">
                            <label class="form-label" style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #475569;">
                                Transport / Logistics (₹)
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light text-primary font-weight-bold">₹</span>
                                <input type="number" step="0.01" min="0" name="transport_charges" id="transport_charges" class="form-control text-end font-weight-bold" value="<?= (float)($quotation['transport_charges'] ?? 0) ?>">
                            </div>
                            <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 11px;">
                                <span>Transport GST (18%):</span>
                                <span class="text-success">+ ₹ <span id="transportGstAmt"><?= number_format((float)($quotation['transport_charges'] ?? 0) * 0.18, 2) ?></span></span>
                            </div>
                        </div>

                        <!-- Discount (₹) -->
                        <div class="mb-3">
                            <label class="form-label" style="font-size: 11px; text-transform: uppercase; font-weight: 700; color: #475569;">
                                Discount (₹)
                            </label>
                            <div class="input-group input-group-sm">
                                <span class="input-group-text bg-light font-weight-bold">₹</span>
                                <input type="number" step="any" min="0" name="discount" id="discount" class="form-control text-end font-weight-bold" value="<?= (float)($quotation['discount_percent'] ?? 0) ?>">
                            </div>
                            <div class="d-flex justify-content-between text-muted mt-1" style="font-size: 11px;">
                                <span>Discount Amount:</span>
                                <span class="text-danger">- ₹ <span id="discountAmt"><?= number_format((float)($quotation['discount_percent'] ?? 0), 2) ?></span></span>
                            </div>
                        </div>

                        <div class="summary-row grand-total">
                            <span>Grand Total:</span>
                            <span>₹ <span id="grandTotalAmt"><?= number_format((float)($quotation['grand_total'] ?? 0), 2) ?></span></span>
                        </div>
                        <input type="hidden" name="grand_total" id="grand_total_input" value="<?= (float)($quotation['grand_total'] ?? 0) ?>">

                        <div class="mt-4">
                            <button type="submit" class="btn btn-gradient-submit">
                                <i class="fas fa-check-circle"></i> Update Quotation
                            </button>
                            <a href="quotation_list.php" class="btn btn-light w-100 mt-2" style="border-radius: 8px; font-weight: 600; color: #64748b;">
                                Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>

</div></div>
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

const productLengthStockMap = <?= json_encode($lengthStockMap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function applySelectedLengthToRow(row, lengthObj, fallbackRate, fallbackWeight, fallbackStock, loc) {
    const rate = (lengthObj && parseFloat(lengthObj.rate) > 0) ? parseFloat(lengthObj.rate) : fallbackRate;
    const weight = (lengthObj && parseFloat(lengthObj.weight_per_piece) > 0) ? parseFloat(lengthObj.weight_per_piece) : fallbackWeight;
    const stock = lengthObj ? (parseFloat(lengthObj.quantity) || 0) : fallbackStock;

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
    if ((mode === 'weight_x_cost' || mode === 'Weight x Cost') && weight > 0) {
        unitRate = rate * weight;
    } else if (mode === 'per_foot') {
        const selOpt = row.find('.product_select option:selected');
        const lenTxt = (lengthObj && lengthObj.length_label) ? lengthObj.length_label : (row.find('.length_select').val() || '');
        const szTxt = String(lenTxt + ' ' + (selOpt.data('size') || '') + ' ' + (selOpt.text() || ''));
        const ftMatch = szTxt.match(/(\d+(?:\.\d+)?)\s*ft/i);
        const sizeFt = ftMatch ? parseFloat(ftMatch[1]) : 0;
        if (sizeFt > 0) unitRate = rate * sizeFt;
    }
    row.find('.base_price').val(unitRate.toFixed(2));
    row.find('.final_price').val((unitRate + adj).toFixed(2));
    recalcRow(row);
}

$(document).ready(function() {
    $('#customer_select').select2({
        placeholder: '-- Search & Choose Customer --',
        width: '100%'
    });

    $('#customer_select').on('change', function() {
        const customerId = $(this).val();
        if (customerId) {
            $.getJSON('/api/get_customer.php', { id: customerId }, function(data) {
                if (data.error) {
                    return;
                }
                $('#client_phone').val(data.phone || '');
                $('#client_company').val(data.company || '');
                $('#client_address').val(data.address || '');
                $('#contact_person').val(data.contact_person || '');
                $('#additional_info').val(data.additional_info || '');

                $('#lblPhone').text(data.phone || 'N/A');
                $('#lblCompany').text(data.company || 'N/A');
                $('#lblContact').text(data.contact_person || 'N/A');
                $('#lblAddress').text(data.address || 'N/A');

                $('#customerPreview').slideDown(200);
            });
        } else {
            $('#customerPreview').slideUp(200);
        }
    });

    initProductSelect2();

    // Trigger initial customer load if customer selected
    if ($('#customer_select').val()) {
        $('#customer_select').trigger('change');
    }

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

                let label = res.name;
                if (res.company) label += ' (' + res.company + ')';
                if (res.phone) label += ' - ' + res.phone;

                const newOpt = new Option(label, res.id, true, true);
                $('#customer_select').append(newOpt).val(res.id).trigger('change');

                const modalEl = document.getElementById('newCustomerModal');
                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                modal.hide();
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
});

// Product selection logic
$(document).on('change', '.product_select', function () {
    const row = $(this).closest('.product_row');
    const selectedOption = $(this).find('option:selected');
    const lenSelect = row.find('.length_select');
    const sellBySel = row.find('.sell_by_select');

    if (!$(this).val()) {
        row.find('.base_price, .adjustment, .final_price, .subtotal, .calc_mode').val('');
        row.find('.stock-chip-display').html('<i class="fas fa-boxes"></i> Stock: -').removeClass('low');
        row.find('.location-chip').html('<i class="fas fa-map-marker-alt"></i> Yard: -');
        lenSelect.hide().html('<option value="" selected></option>');
        sellBySel.hide().html('<option value="" selected></option>');
        row.find('.stock-warning').hide();
        row.removeData('stock').removeData('mode').removeData('weight');
        recalcAll();
        return;
    }

    const productId = $(this).val();
    const rate = parseFloat(selectedOption.data('rate')) || 0;
    const bundleRate = parseFloat(selectedOption.data('bundle-rate')) || 0;
    const mode = selectedOption.data('mode') || 'per_piece';
    const weight = parseFloat(String(selectedOption.data('weight') || '').replace(/[^0-9.]/g, '')) || 0;
    const stock = parseFloat(selectedOption.data('stock')) || 0;
    const loc = selectedOption.data('loc') || 'Unassigned';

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
    const pid = row.find('.product_select').val();
    const val = $(this).val();
    const lengths = productLengthStockMap[pid] || [];
    const lengthObj = lengths.find(l => l.length_label === val) || null;
    applySelectedLengthToRow(
        row,
        lengthObj,
        parseFloat(row.data('fallbackRate')) || 0,
        parseFloat(row.data('fallbackWeight')) || 0,
        parseFloat(row.data('fallbackStock')) || 0,
        row.data('loc') || 'Unassigned'
    );
});

// Adjustment input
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
    const finalPrice = parseFloat(row.find('.final_price').val()) || 0;
    const qty = parseFloat(row.find('.qty').val()) || 0;
    const stock = parseFloat(row.data('stock')) || 0;

    // finalPrice already represents the effective per-unit rate (weight*rate or ft*rate)
    const subtotal = finalPrice * qty;
    row.find('.subtotal').val(subtotal.toFixed(2));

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

    const transport = parseFloat($('#transport_charges').val()) || 0;
    const transportGst = Math.round(transport * 0.18 * 100) / 100;
    const discountAmt = Math.max(0, parseFloat($('#discount').val()) || 0);
    const grandTotal = subtotalSum + transport + transportGst - discountAmt;

    $('#itemsSubtotal').text(subtotalSum.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#transportGstAmt').text(transportGst.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#discountAmt').text(discountAmt.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#grandTotalAmt').text(grandTotal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
    $('#grand_total_input').val(grandTotal.toFixed(2));
}

$('#transport_charges, #discount').on('input', recalcAll);

// Per-row "Update This Price" button in Edit Quotation
$(document).on('click', '.apply-latest-price-btn', function () {
    const btn = $(this);
    const row = btn.closest('.product_row');
    const latestRate = parseFloat(btn.data('latest-rate')) || 0;
    const latestWeight = parseFloat(btn.data('latest-weight')) || 0;
    const adj = parseFloat(row.find('.adjustment').val()) || 0;

    row.find('.base_price').val(latestRate.toFixed(2));
    row.find('.final_price').val((latestRate + adj).toFixed(2));
    if (latestWeight > 0) {
        row.data('weight', latestWeight);
    }
    btn.closest('.price-alert-badge').fadeOut(150, function () { $(this).remove(); });
    recalcRow(row);
});

// Add Row
$('#add_product').click(function () {
    let row = $('.product_row:first').clone();
    row.find('input').val('');
    row.find('.adjustment').val('0');
    row.find('.price-alert-badge').remove();
    row.find('.bundle-alloc-btn').remove();
    row.find('.bundle-alloc-badge').remove();
    row.find('.bundle_allocation_input').remove();
    row.find('.select2-container').remove();
    row.find('select.product_select').removeClass('select2-hidden-accessible').val('').show();
    row.find('.length_select').hide().html('<option value="" selected></option>');
    row.find('.sell_by_select').hide().html('<option value="" selected></option>');
    row.find('.stock-chip-display').html('<i class="fas fa-boxes"></i> Stock: -').removeClass('low');
    row.find('.location-chip').html('<i class="fas fa-map-marker-alt"></i> Yard: -');
    row.find('.stock-warning').hide();
    row.removeData('stock').removeData('mode').removeData('weight').removeData('fallbackRate').removeData('bundleRate');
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
        alert('Quotation must contain at least one line item.');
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
    if (sel.hasClass('select2-hidden-accessible')) sel.select2('destroy');
    if (isUp) sibling.before(row); else sibling.after(row);
    sel.val(val);
    initProductSelect2(row);
    renumberProductRows();
});

// Form Submit Validation
$('#quotationForm').on('submit', function (e) {
    let hasZeroQty = false;
    let hasSelected = false;

    $('.product_row').each(function () {
        const prod = $(this).find('.product_select').val();
        if (prod) {
            hasSelected = true;
            const qty = parseFloat($(this).find('.qty').val()) || 0;
            if (qty <= 0) {
                hasZeroQty = true;
            }
        }
    });

    if (!hasSelected) {
        e.preventDefault();
        alert('Please select at least one material.');
        return false;
    }

    if (hasZeroQty) {
        e.preventDefault();
        alert('Please enter a valid quantity greater than 0 for all selected materials.');
        return false;
    }
});
</script>
</body>
</html>
