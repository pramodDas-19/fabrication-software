<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/length_stock_helper.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];
$isInventoryRole = in_array(strtolower($role ?? ''), ['inventory', 'inventory_manager'], true);
ensureLengthStockSchema($conn);
$lengthStockMap = getProductLengthStockMap($conn);

// Fetch Products with Category, Warehouse Location Capacity/Used, Deducted Stock, and Latest Purchase Description
$stock_sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.description AS product_description,
        p.calculation_mode,
        p.quantity AS remaining_stock,
        COALESCE(p.stock_threshold, 50) AS stock_threshold,
        p.rate,
        COALESCE(p.bundle_rate, 0) AS bundle_rate,
        p.location_code,
        p.grid_code,
        p.brand_name,
        c.category_name,
        COALESCE(wg.capacity, wl.capacity) AS loc_capacity,
        COALESCE(wg.used_units, wl.used_units) AS loc_used,
        COALESCE(SUM(CASE WHEN sl.stock_type IN ('OUT', 'STOCK_ADJUST_OUT', 'CUT_PIECE_OUT', 'CUT_PIECE_SCRAP') THEN sl.quantity ELSE 0 END), 0) AS deducted_stock,
        (SELECT pi.additional_info FROM purchase_items pi INNER JOIN purchase_invoices inv ON (inv.id = pi.purchase_invoice_id OR inv.id = pi.invoice_id) WHERE pi.product_id = p.product_id AND inv.approval_status = 'approved' ORDER BY pi.id DESC LIMIT 1) AS latest_purchase_info
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN warehouse_locations wl ON UPPER(wl.location_code) = UPPER(p.location_code)
    LEFT JOIN warehouse_grids wg ON UPPER(wg.location_code) = UPPER(p.location_code) AND UPPER(wg.grid_code) = UPPER(p.grid_code)
    LEFT JOIN stock_logs sl ON sl.product_id = p.product_id
    GROUP BY p.product_id, p.product_name, p.description, p.calculation_mode, p.quantity, p.stock_threshold, p.rate, p.bundle_rate, p.location_code, p.grid_code, p.brand_name, c.category_name, wg.capacity, wg.used_units, wl.capacity, wl.used_units
    ORDER BY c.category_name ASC, p.product_name ASC
";
$stock_result = $conn->query($stock_sql);

// Group products by category for category-wise layout
$groupedCategories = [];
$totalProductsCount = 0;
if ($stock_result) {
    while ($row = $stock_result->fetch_assoc()) {
        $catName = trim($row['category_name'] ?? '') !== '' ? $row['category_name'] : 'Uncategorized';

        // Resolve Description: prefer latest Purchase Entry description if present, else Product Master description
        $resolvedDesc = trim((string)($row['product_description'] ?? ''));
        if (!empty($row['latest_purchase_info'])) {
            $decodedInfo = json_decode($row['latest_purchase_info'], true);
            if (is_array($decodedInfo) && !empty(trim((string)($decodedInfo['notes'] ?? '')))) {
                $resolvedDesc = trim((string)$decodedInfo['notes']);
            }
        }
        $row['resolved_description'] = $resolvedDesc;

        if (!isset($groupedCategories[$catName])) {
            $groupedCategories[$catName] = [
                'name' => $catName,
                'total_stock' => 0,
                'items' => []
            ];
        }
        $groupedCategories[$catName]['total_stock'] += (float)$row['remaining_stock'];
        $groupedCategories[$catName]['items'][] = $row;
        $totalProductsCount++;
    }
}

// Fetch All Products for the Quick Adjust Modal Dropdown
$all_prods_res = $conn->query("SELECT product_id, product_name, quantity, location_code FROM products ORDER BY product_name ASC");
$all_products = [];
if ($all_prods_res) {
    while ($p = $all_prods_res->fetch_assoc()) {
        $all_products[] = $p;
    }
}

// Fetch Warehouse Locations for the Quick Adjust Modal Dropdown
$locations_res = $conn->query("SELECT location_code, row_name FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
$warehouse_locations = [];
if ($locations_res) {
    while ($loc = $locations_res->fetch_assoc()) {
        $warehouse_locations[] = $loc;
    }
}

// Fetch Categories for Filter Dropdown
$categories_res = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
$categories = [];
if ($categories_res) {
    while ($cat = $categories_res->fetch_assoc()) {
        $categories[] = $cat;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .stock-page { padding-bottom: 40px; }
    .stock-page .page-header { margin-bottom: 22px; }

    /* KPI Summary Cards */
    .stock-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 24px; }
    .stock-summary-card { padding: 20px 22px; background: #fff; border: 1px solid #e2e8f0; border-radius: 14px; box-shadow: 0 2px 10px rgba(30,90,168,.04); }
    .stock-summary-card span { display: block; color: #64748b; font-size: 11.5px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; }
    .stock-summary-card strong { display: block; margin-top: 8px; color: #0f172a; font-size: 26px; font-weight: 800; }
    .stock-summary-card.received { border-left: 4px solid #10b981; }
    .stock-summary-card.deducted { border-left: 4px solid #ef4444; }
    .stock-summary-card.remaining { border-left: 4px solid #1E5AA8; }
    .stock-summary-card.received strong { color: #059669; }
    .stock-summary-card.deducted strong { color: #dc2626; }
    .stock-summary-card.remaining strong { color: #1E5AA8; }

    /* Modern Filter Bar */
    .catalog-filter-bar {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        box-shadow: 0 2px 10px rgba(30,90,168,.03);
    }
    .catalog-filter-bar .search-input { flex: 1; min-width: 260px; border-radius: 8px; }
    .catalog-filter-bar .form-select { border-radius: 8px; }

    /* Category Section Cards (like Product Catalog, modernized) */
    .category-stock-section {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 3px 14px rgba(15, 23, 42, 0.04);
        margin-bottom: 22px;
        overflow: hidden;
    }
    .category-section-banner {
        background: linear-gradient(135deg, #1E5AA8 0%, #2563eb 100%);
        color: #fff;
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        cursor: pointer;
        user-select: none;
    }
    .category-section-banner:hover {
        filter: brightness(1.04);
    }
    .cat-banner-left {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .cat-banner-right {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 12px;
        font-weight: 600;
    }
    .cat-pill {
        background: rgba(255, 255, 255, 0.18);
        color: #fff;
        padding: 4px 10px;
        border-radius: 20px;
        backdrop-filter: blur(4px);
    }

    /* Stock Table inside Category */
    .stock-table { margin: 0; width: 100%; border-collapse: collapse; }
    .stock-table thead th {
        padding: 12px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        color: #475569;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .45px;
        text-transform: uppercase;
        white-space: nowrap;
    }
    .stock-table tbody td {
        padding: 14px 16px;
        color: #334155;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
    }
    .stock-table tbody tr:last-child td { border-bottom: none; }
    .stock-table tbody tr:hover { background-color: #f8fafc; }

    .prod-title-cell {
        font-weight: 700;
        color: #1E5AA8;
        font-size: 13.5px;
        margin-bottom: 2px;
    }
    .prod-desc-cell {
        font-size: 12px;
        color: #64748b;
        line-height: 1.35;
        max-width: 320px;
    }

    .location-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 4px 9px;
        border-radius: 6px;
        background: #eef2ff;
        color: #3730a3;
        font-weight: 600;
        font-size: 12px;
    }
    .location-pill.unassigned { background: #fef2f2; color: #991b1b; }

    .cap-used-val {
        font-weight: 700;
        color: #0f172a;
        font-size: 13px;
    }

    .deducted-subtext {
        display: block;
        margin-top: 4px;
        font-size: 11.5px;
        font-weight: 600;
        color: #dc2626;
    }

    .btn-history {
        background: #eff6ff;
        color: #1E5AA8;
        border: 1px solid #bfdbfe;
        font-weight: 600;
        font-size: 12px;
        padding: 6px 12px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .btn-history:hover {
        background: #1E5AA8;
        color: #ffffff;
        border-color: #1E5AA8;
    }

    .btn-gradient {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: #fff;
        border: none;
        font-weight: 600;
        padding: 8px 18px;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        gap: 8px;
    }
    .btn-gradient:hover { color: #fff; opacity: 0.92; }

    .modal-header {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
    }
    .modal-title { color: #fff; font-weight: 700; }
    .btn-close-white { filter: invert(1) grayscale(100%) brightness(200%); }

    .stock-badge { display: inline-block; padding: 3px 8px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .stock-badge.in { background: #e8f7ef; color: #16845b; }
    .stock-badge.out { background: #fdeceb; color: #c0392b; }

    @media (max-width: 767px) {
        .stock-summary { grid-template-columns: 1fr; }
    }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content stock-page">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-title">
            <h4>Stock Management</h4>
            <h6>Category-wise physical stock, warehouse capacity & full product history</h6>
        </div>
    </div>

    <?php
    // 1. Grids Available (empty or partial grids with free space)
    $availableGridsList = [];
    $emptyGridsCount = 0;
    $partialGridsCount = 0;
    $agRes = $conn->query("SELECT location_code, grid_code, capacity, used_units, status FROM warehouse_grids WHERE used_units < capacity ORDER BY (CASE WHEN used_units = 0 THEN 0 ELSE 1 END), location_code ASC, id ASC");
    if ($agRes) {
        while ($ag = $agRes->fetch_assoc()) {
            $availableGridsList[] = $ag;
            if ((float)$ag['used_units'] <= 0) $emptyGridsCount++;
            else $partialGridsCount++;
        }
    }

    // 2. Low Stock Products (quantity <= stock_threshold)
    $lowStockList = [];
    $lsRes = $conn->query("
        SELECT p.product_id, p.product_name, p.quantity, COALESCE(p.stock_threshold, 50) AS stock_threshold, p.rate, p.location_code, p.grid_code, c.category_name
        FROM products p
        LEFT JOIN categories c ON c.category_id = p.category_id
        WHERE COALESCE(p.quantity, 0) <= COALESCE(p.stock_threshold, 50)
        ORDER BY p.quantity ASC, p.product_name ASC
    ");
    if ($lsRes) {
        while ($ls = $lsRes->fetch_assoc()) {
            $lowStockList[] = $ls;
        }
    }

    // 3. Items given in Quotations (for quick Quotation Items Search card)
    $quotedItemsList = [];
    $qiRes = $conn->query("
        SELECT qi.quantity AS quoted_qty, qi.rate AS quoted_rate,
               q.id AS quotation_id, q.quotation_number, q.status AS quotation_status,
               c.name AS customer_name,
               p.product_id, p.product_name, p.quantity AS current_stock, p.location_code, p.grid_code
        FROM quotation_items qi
        INNER JOIN quotations q ON q.id = qi.quotation_id
        LEFT JOIN customers c ON c.id = q.customer_id
        LEFT JOIN products p ON p.product_id = qi.product_id
        ORDER BY q.id DESC, qi.id DESC
        LIMIT 300
    ");
    if ($qiRes) {
        while ($qi = $qiRes->fetch_assoc()) {
            $quotedItemsList[] = $qi;
        }
    }
    ?>

    <!-- Top Action / Operational KPI Cards -->
    <div class="stock-summary">
        <!-- Card 1: Grids Available -->
        <div class="stock-summary-card received" style="cursor:pointer;" onclick="$('#availableGridsModal').modal('show')" title="Click to view all available storage grids">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fas fa-th me-1"></i> Grids Available</span>
                <small style="color:#059669; font-weight:700;">View All →</small>
            </div>
            <strong><?= count($availableGridsList) ?></strong>
            <div style="font-size:12px; color:#64748b; margin-top:4px;">
                <?= $emptyGridsCount ?> Empty &middot; <?= $partialGridsCount ?> Partial (Free Space)
            </div>
        </div>

        <!-- Card 2: Low Stock List -->
        <div class="stock-summary-card deducted" style="cursor:pointer;" onclick="$('#lowStockModal').modal('show')" title="Click to view low stock products">
            <div class="d-flex justify-content-between align-items-center">
                <span><i class="fas fa-exclamation-triangle me-1"></i> Low Stock List</span>
                <small style="color:#dc2626; font-weight:700;">View List →</small>
            </div>
            <strong><?= count($lowStockList) ?></strong>
            <div style="font-size:12px; color:#64748b; margin-top:4px;">
                Products with &le; 10 units remaining
            </div>
        </div>

        <!-- Card 3: Search Bar for Items Given in Quotation -->
        <div class="stock-summary-card remaining">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span><i class="fas fa-file-invoice me-1"></i> Items Given in Quotation</span>
                <small style="color:#1E5AA8; font-weight:700;"><?= count($quotedItemsList) ?> Quoted</small>
            </div>
            <div class="input-group input-group-sm">
                <input type="text" id="quotedItemSearchInput" class="form-control" placeholder="Search product, quote # or customer..." oninput="searchQuotedItems(this.value)">
                <button type="button" class="btn btn-primary" onclick="openQuotedItemsModal()" title="View All Quoted Items">
                    <i class="fas fa-search"></i>
                </button>
            </div>
            <div style="font-size:11.5px; color:#64748b; margin-top:6px;">
                Type to check quoted qty vs live stock &amp; grid
            </div>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="catalog-filter-bar">
        <input type="text" id="stockSearchInput" class="form-control search-input" placeholder="Search by product name, description, category, or location...">
        
        <select id="categoryFilter" class="form-select" style="max-width: 240px;">
            <option value="">All Categories (<?= count($groupedCategories) ?>)</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= strtolower(htmlspecialchars($cat['category_name'])) ?>">
                    <?= htmlspecialchars($cat['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select id="stockStatusFilter" class="form-select" style="max-width: 180px;">
            <option value="">All Stock Status</option>
            <option value="in_stock">In Stock (>0)</option>
            <option value="low_stock">Low Stock (<=10)</option>
            <option value="out_of_stock">Out of Stock (&le;0)</option>
        </select>

        <button type="button" class="btn btn-outline-secondary" onclick="resetStockFilters()">
            <i class="fas fa-sync-alt"></i> Reset
        </button>
    </div>

    <!-- Category-Wise Stock List -->
    <?php if (empty($groupedCategories)): ?>
        <div class="category-stock-section text-center py-5 text-muted">
            No stock records found.
        </div>
    <?php else: ?>
        <?php $catIdx = 0; foreach ($groupedCategories as $catName => $catGroup): $catIdx++; ?>
            <div class="category-stock-section" data-category-section="<?= strtolower(htmlspecialchars($catName)) ?>">
                <div class="category-section-banner" onclick="toggleCategoryBody(<?= $catIdx ?>)">
                    <div class="cat-banner-left">
                        <i class="fas fa-folder-open"></i>
                        <span><?= htmlspecialchars($catName) ?></span>
                    </div>
                    <div class="cat-banner-right">
                        <span class="cat-pill"><?= count($catGroup['items']) ?> SKUs</span>
                        <span class="cat-pill"><?= number_format($catGroup['total_stock']) ?> Units</span>
                        <i class="fas fa-chevron-down" id="catChevron-<?= $catIdx ?>"></i>
                    </div>
                </div>

                <div class="table-responsive" id="catBody-<?= $catIdx ?>">
                    <table class="table stock-table">
                        <thead>
                            <tr>
                                <th style="width: 48px;">#</th>
                                <th>Product & Description</th>
                                <th>Mode</th>
                                <th>Location</th>
                                <th>Capacity</th>
                                <th>Threshold</th>
                                <th>Remaining Stock</th>
                                <?php if (!$isInventoryRole): ?>
                                <th>Current Unit Price</th>
                                <?php endif; ?>
                                <th class="text-end">History</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php $rowNum = 1; foreach ($catGroup['items'] as $row): 
                            $remStock  = (float)$row['remaining_stock'];
                            $threshold = (int)($row['stock_threshold'] ?? 50);
                            $isLow     = ($remStock <= $threshold);
                            $dedStock  = (float)$row['deducted_stock'];
                            $hasLoc    = !empty($row['location_code']);
                            $locCap    = ($hasLoc && $row['loc_capacity'] !== null) ? number_format((int)$row['loc_capacity']) : '—';
                        ?>
                            <tr class="stock-item-row"
                                data-product="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                                data-desc="<?= strtolower(htmlspecialchars($row['resolved_description'] ?? '')) ?>"
                                data-category="<?= strtolower(htmlspecialchars($catName)) ?>"
                                data-location="<?= strtolower(htmlspecialchars($row['location_code'] ?? '')) ?>"
                                data-stock="<?= $remStock > 0 ? 'in_stock' : 'out_of_stock' ?>"
                                data-low-stock="<?= $isLow ? '1' : '0' ?>">
                                <td><?= $rowNum++ ?></td>
                                <td>
                                    <div class="prod-title-cell"><?= htmlspecialchars($row['product_name'] ?? '') ?></div>
                                    <div class="prod-desc-cell">
                                        <?= $row['resolved_description'] !== '' ? htmlspecialchars($row['resolved_description']) : '<span class="text-muted fst-italic">No description</span>' ?>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark"><?= htmlspecialchars($row['calculation_mode'] ?? 'Standard') ?></span></td>
                                <td>
                                    <?php if ($hasLoc): ?>
                                        <span class="location-pill"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location_code']) ?></span>
                                    <?php else: ?>
                                        <span class="location-pill unassigned"><i class="fas fa-question-circle"></i> Unassigned</span>
                                    <?php endif; ?>
                                </td>
                                <td class="cap-used-val"><?= $locCap ?></td>
                                <td>
                                    <input type="number" min="0" class="form-control form-control-sm threshold-input"
                                           value="<?= $threshold ?>"
                                           data-product-id="<?= (int)$row['product_id'] ?>"
                                           data-rem-stock="<?= $remStock ?>"
                                           style="width: 78px; font-weight: 700; text-align: center;"
                                           title="Edit minimum stock threshold (alerts red when Remaining Stock <= Threshold)">
                                </td>
                                <td>
                                    <?php
                                    $pid = (int)$row['product_id'];
                                    $lenRows = $lengthStockMap[$pid] ?? [];
                                    if (!empty($lenRows)):
                                        $lenSum = 0.0;
                                        foreach ($lenRows as $lr) {
                                            $lenSum += (float)$lr['quantity'];
                                        }
                                        $displayTotal = $lenSum;
                                    ?>
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            <?php foreach ($lenRows as $lr):
                                                $lQty = (float)$lr['quantity'];
                                                $lenBadgeCls = $lQty > 0 ? 'bg-success' : ($lQty < 0 ? 'bg-danger' : 'bg-secondary');
                                            ?>
                                                <span class="badge <?= $lenBadgeCls ?> px-2 py-1" style="font-size: 11.5px;">
                                                    <?= htmlspecialchars($lr['length_label']) ?> &mdash; <?= number_format($lQty) ?> pcs
                                                </span>
                                            <?php endforeach; ?>
                                        </div>
                                        <span class="deducted-subtext">
                                            <span class="main-stock-badge badge <?= $displayTotal <= $threshold ? 'bg-danger' : 'bg-success' ?>" style="font-size:10.5px;">Total: <?= number_format($displayTotal) ?> pcs</span>
                                            &middot; Deducted: -<?= number_format($dedStock) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="main-stock-badge badge <?= $isLow ? 'bg-danger' : 'bg-success' ?> px-2 py-1" style="font-size: 12.5px;">
                                            <?= number_format($remStock) ?> pcs
                                        </span>
                                        <span class="deducted-subtext">
                                            <?= $isLow ? '<strong class="text-danger">Below Threshold</strong> &middot; ' : '' ?>Deducted: -<?= number_format($dedStock) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <?php if (!$isInventoryRole): ?>
                                <td style="font-weight: 700; color: #059669;">
                                    <?php if (($row['calculation_mode'] ?? '') === 'per_meter'): ?>
                                        <div>₹<?= number_format((float)$row['rate'], 2) ?> <span class="text-muted fw-normal" style="font-size:11px;">/m</span></div>
                                        <?php if ((float)($row['bundle_rate'] ?? 0) > 0): ?>
                                            <div class="text-primary" style="font-size:11.5px;">₹<?= number_format((float)$row['bundle_rate'], 2) ?> <span class="text-muted fw-normal">/bdl</span></div>
                                        <?php endif; ?>
                                    <?php elseif (($row['calculation_mode'] ?? '') === 'per_bundle'): ?>
                                        <div>₹<?= number_format((float)$row['rate'], 2) ?> <span class="text-muted fw-normal" style="font-size:11px;">/bdl</span></div>
                                    <?php else: ?>
                                        ₹<?= number_format((float)$row['rate'], 2) ?>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                                <td class="text-end">
                                    <button type="button" class="btn-history" onclick="openProductHistoryModal(<?= (int)$row['product_id'] ?>)">
                                        <i class="fas fa-history"></i> History
                                    </button>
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
</div>
</div>

<!-- Modal: Available Grids -->
<div class="modal fade" id="availableGridsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-th me-2"></i> Available Storage Grids (<?= count($availableGridsList) ?>)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 18px; background: #f8fafc;">
                <div class="table-responsive bg-white rounded border">
                    <table class="table table-sm table-hover mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 py-2">Location</th>
                                <th class="px-3 py-2">Grid</th>
                                <th class="px-3 py-2">Used</th>
                                <th class="px-3 py-2">Capacity</th>
                                <th class="px-3 py-2">Free Space</th>
                                <th class="px-3 py-2">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($availableGridsList as $ag): 
                            $agFree = max(0, (int)$ag['capacity'] - (float)$ag['used_units']);
                        ?>
                            <tr>
                                <td class="px-3 py-2 fw-bold text-primary"><?= htmlspecialchars($ag['location_code']) ?></td>
                                <td class="px-3 py-2"><span class="location-pill"><?= htmlspecialchars($ag['grid_code']) ?></span></td>
                                <td class="px-3 py-2"><?= (float)$ag['used_units'] ?></td>
                                <td class="px-3 py-2"><?= (int)$ag['capacity'] ?></td>
                                <td class="px-3 py-2 fw-bold text-success"><?= $agFree ?></td>
                                <td class="px-3 py-2"><span class="badge <?= $ag['status'] === 'empty' ? 'bg-secondary' : 'bg-warning text-dark' ?>"><?= strtoupper($ag['status']) ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <a href="warehouse_locations.php" class="btn btn-primary btn-sm">Open Warehouse Grid Map →</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Low Stock Products -->
<div class="modal fade" id="lowStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-exclamation-triangle me-2"></i> Low Stock Products (&le; Threshold)</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 18px; background: #f8fafc;">
                <div class="table-responsive bg-white rounded border">
                    <table class="table table-sm table-hover mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 py-2">Product</th>
                                <th class="px-3 py-2">Category</th>
                                <th class="px-3 py-2">Location &middot; Grid</th>
                                <th class="px-3 py-2">Threshold</th>
                                <th class="px-3 py-2">Remaining</th>
                                <?php if (!$isInventoryRole): ?>
                                <th class="px-3 py-2">Unit Price</th>
                                <?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($lowStockList)): ?>
                            <tr><td colspan="<?= $isInventoryRole ? 5 : 6 ?>" class="text-center text-muted py-4">All products are above their threshold.</td></tr>
                        <?php else: foreach ($lowStockList as $ls): ?>
                            <tr>
                                <td class="px-3 py-2 fw-bold text-primary"><?= htmlspecialchars($ls['product_name']) ?></td>
                                <td class="px-3 py-2 text-muted"><?= htmlspecialchars($ls['category_name'] ?? 'General') ?></td>
                                <td class="px-3 py-2"><?= !empty($ls['location_code']) ? htmlspecialchars($ls['location_code'] . (!empty($ls['grid_code']) ? ' · ' . $ls['grid_code'] : '')) : 'Unassigned' ?></td>
                                <td class="px-3 py-2 fw-semibold"><?= (int)$ls['stock_threshold'] ?> pcs</td>
                                <td class="px-3 py-2"><span class="badge bg-danger"><?= (float)$ls['quantity'] ?> pcs</span></td>
                                <?php if (!$isInventoryRole): ?>
                                <td class="px-3 py-2 fw-semibold">₹<?= number_format((float)$ls['rate'], 2) ?></td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-warning btn-sm fw-bold" onclick="filterToLowStock()">Filter Table to Low Stock</button>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Items Given in Quotation Search -->
<div class="modal fade" id="quotedItemsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-file-invoice me-2"></i> Items Given in Quotations</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="padding: 18px; background: #f8fafc;">
                <input type="text" id="quotedModalFilterInput" class="form-control mb-3" placeholder="Filter by product name, quotation #, or customer..." oninput="renderQuotedItemsTable(this.value)">
                <div class="table-responsive bg-white rounded border">
                    <table class="table table-sm table-hover mb-0" style="font-size: 13px;">
                        <thead class="table-light">
                            <tr>
                                <th class="px-3 py-2">Quotation #</th>
                                <th class="px-3 py-2">Customer</th>
                                <th class="px-3 py-2">Product</th>
                                <th class="px-3 py-2">Quoted Qty</th>
                                <?php if (!$isInventoryRole): ?>
                                <th class="px-3 py-2">Quoted Rate</th>
                                <?php endif; ?>
                                <th class="px-3 py-2">Live Stock</th>
                                <th class="px-3 py-2">Location &middot; Grid</th>
                                <th class="px-3 py-2">Quote Status</th>
                            </tr>
                        </thead>
                        <tbody id="quotedItemsTableBody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Product Complete History (Prices, Weights, Locations, Stock Added & Audit Logs) -->
<div class="modal fade" id="productHistoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="histModalTitle"><i class="fas fa-history me-2"></i> Product Stock & Price History</h5>
                    <small id="histModalSub" style="opacity: 0.9;"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="background: #f8fafc; padding: 22px;">
                <div id="historyLoading" class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="mt-2 text-muted" style="font-size: 13px;">Loading product history...</div>
                </div>

                <div id="historyContent" style="display:none;">
                    <!-- Per-Length Stock Breakdown -->
                    <div id="histLengthSection" class="mb-3 p-3" style="display:none; background:#fff; border:1px solid #e2e8f0; border-radius:10px;">
                        <div style="font-size:12px; font-weight:700; color:#1E5AA8; margin-bottom:8px;">
                            <i class="fas fa-ruler-horizontal me-1"></i> Current Stock by Length
                        </div>
                        <div id="histLengthBadges" class="d-flex flex-wrap gap-2"></div>
                    </div>

                    <!-- Purchase / Price / Weight / Location History -->
                    <div class="mb-4" style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                        <div style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; background: #f1f5f9;">
                            <h6 style="margin:0; font-weight: 700; color: #1E5AA8;">
                                <i class="fas fa-file-invoice-dollar me-1"></i> Purchase, Price, Weight & Location History
                            </h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0" style="font-size: 13px;">
                                <thead style="background: #f8fafc;">
                                    <tr>
                                        <th class="px-3 py-2">Date</th>
                                        <th class="px-3 py-2">Invoice #</th>
                                        <th class="px-3 py-2">Supplier</th>
                                        <th class="px-3 py-2">Qty Added</th>
                                        <th class="px-3 py-2">Weight (kg)</th>
                                        <?php if (!$isInventoryRole): ?>
                                        <th class="px-3 py-2">Unit Price (₹)</th>
                                        <?php endif; ?>
                                        <th class="px-3 py-2">Location</th>
                                        <th class="px-3 py-2">Description</th>
                                    </tr>
                                </thead>
                                <tbody id="histPurchaseBody"></tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Stock Movement Log -->
                    <div style="background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; overflow: hidden;">
                        <div style="padding: 14px 18px; border-bottom: 1px solid #e2e8f0; background: #f1f5f9;">
                            <h6 style="margin:0; font-weight: 700; color: #1E5AA8;">
                                <i class="fas fa-exchange-alt me-1"></i> Stock Movement Log (In / Out / Adjustments)
                            </h6>
                        </div>
                        <div class="table-responsive">
                            <table class="table table-sm table-hover mb-0" style="font-size: 13px;">
                                <thead style="background: #f8fafc;">
                                    <tr>
                                        <th class="px-3 py-2">Date & Time</th>
                                        <th class="px-3 py-2">Movement Type</th>
                                        <th class="px-3 py-2">Quantity</th>
                                        <th class="px-3 py-2">Remarks</th>
                                    </tr>
                                </thead>
                                <tbody id="histMovementBody"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #fff;">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Adjust Stock Quantity & Location -->
<div class="modal fade" id="adjustStockModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-sliders-h"></i> Adjust Product Stock</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="adjustStockForm">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" id="modalProductId" class="form-select" required onchange="onProductSelectChange()">
                            <option value="">-- Select Product --</option>
                            <?php foreach ($all_products as $p): ?>
                                <option value="<?= $p['product_id'] ?>" data-qty="<?= (float)$p['quantity'] ?>" data-loc="<?= htmlspecialchars($p['location_code'] ?? '') ?>">
                                    <?= htmlspecialchars($p['product_name']) ?> (Current: <?= (float)$p['quantity'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="alert alert-info py-2" style="font-size: 13px;">
                        Current Stock on Record: <strong id="modalCurrentQty">0</strong> units
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Adjustment Action <span class="text-danger">*</span></label>
                        <select name="adjust_type" id="modalAdjustType" class="form-select" required>
                            <option value="add">➕ Add Stock (Stock In / Found)</option>
                            <option value="deduct">➖ Deduct Stock (Damage / Scrap / Loss)</option>
                            <option value="set">🔢 Set Exact Stock (Physical Audit Count)</option>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Quantity <span class="text-danger">*</span></label>
                            <input type="number" step="1" name="quantity" id="modalQuantity" class="form-control" placeholder="e.g. 10" min="0" required>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Storage Location</label>
                            <select name="location_code" id="modalLocationCode" class="form-select">
                                <option value="">-- Keep Existing --</option>
                                <?php foreach ($warehouse_locations as $loc): ?>
                                    <option value="<?= htmlspecialchars($loc['location_code']) ?>">
                                        <?= htmlspecialchars($loc['location_code']) ?> (<?= htmlspecialchars($loc['row_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Reason / Audit Remarks <span class="text-danger">*</span></label>
                        <textarea name="remarks" id="modalRemarks" class="form-control" rows="2" placeholder="e.g. Physical inventory count verified on yard inspection" required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Commit Stock Adjustment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>

<script>
const quotedItemsData = <?= json_encode($quotedItemsList ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function filterToLowStock() {
    $('#lowStockModal').modal('hide');
    $('#stockStatusFilter').val('low_stock').trigger('change');
}

function searchQuotedItems(val) {
    if (val && val.trim().length >= 2) {
        $('#quotedModalFilterInput').val(val);
        renderQuotedItemsTable(val);
        if (!$('#quotedItemsModal').hasClass('show')) {
            $('#quotedItemsModal').modal('show');
        }
    }
}

function openQuotedItemsModal() {
    const val = $('#quotedItemSearchInput').val() || '';
    $('#quotedModalFilterInput').val(val);
    renderQuotedItemsTable(val);
    $('#quotedItemsModal').modal('show');
}

function renderQuotedItemsTable(query) {
    const q = (query || '').toLowerCase().trim();
    const filtered = quotedItemsData.filter(item => {
        if (!q) return true;
        return (item.product_name || '').toLowerCase().includes(q)
            || (item.quotation_number || '').toLowerCase().includes(q)
            || (item.customer_name || '').toLowerCase().includes(q);
    });

    const isInventoryRole = <?= $isInventoryRole ? 'true' : 'false' ?>;
    const tbody = document.getElementById('quotedItemsTableBody');
    if (filtered.length === 0) {
        tbody.innerHTML = '<tr><td colspan="' + (isInventoryRole ? 7 : 8) + '" class="text-center text-muted py-4">No matching quotation items found.</td></tr>';
        return;
    }

    tbody.innerHTML = filtered.map(it => {
        const loc = it.location_code ? (it.location_code + (it.grid_code ? ' · ' + it.grid_code : '')) : 'Unassigned';
        const st = (it.quotation_status || 'draft').toLowerCase();
        const badgeCls = st === 'converted' ? 'bg-success' : (st === 'final' ? 'bg-primary' : 'bg-warning text-dark');
        return `
            <tr>
                <td class="px-3 py-2 fw-bold"><a href="../quotations/quotation_view.php?id=${it.quotation_id}">${escHtml(it.quotation_number || ('QTN-' + it.quotation_id))}</a></td>
                <td class="px-3 py-2">${escHtml(it.customer_name || 'Direct')}</td>
                <td class="px-3 py-2 fw-semibold text-primary">${escHtml(it.product_name || 'Product #' + it.product_id)}</td>
                <td class="px-3 py-2 fw-bold">${it.quoted_qty}</td>
                ${!isInventoryRole ? `<td class="px-3 py-2">₹${parseFloat(it.quoted_rate || 0).toFixed(2)}</td>` : ''}
                <td class="px-3 py-2"><span class="badge ${(parseFloat(it.current_stock) > 0) ? 'bg-success' : 'bg-danger'}">${it.current_stock ?? 0} pcs</span></td>
                <td class="px-3 py-2"><span class="location-pill">${escHtml(loc)}</span></td>
                <td class="px-3 py-2"><span class="badge ${badgeCls}">${escHtml(st.toUpperCase())}</span></td>
            </tr>
        `;
    }).join('');
}

function escHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function toggleCategoryBody(idx) {
    const body = document.getElementById('catBody-' + idx);
    const icon = document.getElementById('catChevron-' + idx);
    if (!body) return;
    if (body.style.display === 'none') {
        body.style.display = '';
        if (icon) icon.className = 'fas fa-chevron-down';
    } else {
        body.style.display = 'none';
        if (icon) icon.className = 'fas fa-chevron-right';
    }
}

// Filter across all Category Sections
$('#stockSearchInput, #categoryFilter, #stockStatusFilter').on('input change', function() {
    const search = $('#stockSearchInput').val().toLowerCase().trim();
    const cat = $('#categoryFilter').val().trim();
    const stockStatus = $('#stockStatusFilter').val().trim();

    $('.category-stock-section').each(function() {
        const section = $(this);
        let visibleCount = 0;

        section.find('tbody tr.stock-item-row').each(function() {
            const prod = $(this).attr('data-product') || '';
            const desc = $(this).attr('data-desc') || '';
            const rowCat = $(this).attr('data-category') || '';
            const loc = $(this).attr('data-location') || '';
            const rowStock = $(this).attr('data-stock') || '';
            const isLow = $(this).attr('data-low-stock') === '1';

            const matchSearch = !search || (typeof window.smartProductMatch === 'function'
                ? window.smartProductMatch(`${prod} ${desc} ${rowCat} ${loc}`, search)
                : (prod.includes(search) || desc.includes(search) || rowCat.includes(search) || loc.includes(search)));
            const matchCat = !cat || rowCat === cat;
            const matchStock = !stockStatus || (stockStatus === 'low_stock' ? isLow : rowStock === stockStatus);

            if (matchSearch && matchCat && matchStock) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        if (visibleCount > 0) {
            section.show();
        } else {
            section.hide();
        }
    });
});

function resetStockFilters() {
    $('#stockSearchInput').val('');
    $('#categoryFilter').val('');
    $('#stockStatusFilter').val('');
    $('.category-stock-section').show();
    $('.stock-item-row').show();
}

// Open Product History Modal
function openProductHistoryModal(productId) {
    $('#historyLoading').show();
    $('#historyContent').hide();
    $('#histModalTitle').html('<i class="fas fa-history me-2"></i> Product Stock & Price History');
    $('#histModalSub').text('');
    $('#productHistoryModal').modal('show');

    fetch('/api/get_product_stock_history.php?product_id=' + productId)
        .then(r => r.json())
        .then(res => {
            if (res.status !== 'success') {
                $('#historyLoading').html('<div class="text-danger">' + escHtml(res.message || 'Failed to load history.') + '</div>');
                return;
            }

            const isInvRole = <?= $isInventoryRole ? 'true' : 'false' ?>;
            const p = res.product;
            $('#histModalTitle').html('<i class="fas fa-history me-2"></i> ' + escHtml(p.product_name));
            $('#histModalSub').text(
                (p.category_name || 'General') +
                ' · Current Stock: ' + p.quantity + ' pcs' +
                (!isInvRole ? ' · Current Unit Price: ₹' + parseFloat(p.rate || 0).toFixed(2) : '') +
                (p.location_code ? ' · Location: ' + p.location_code : '')
            );

            // Render Length Breakdown
            const lenSec = document.getElementById('histLengthSection');
            const lenBadges = document.getElementById('histLengthBadges');
            if (Array.isArray(res.lengths) && res.lengths.length > 0) {
                lenBadges.innerHTML = res.lengths.map(lr => {
                    const q = parseFloat(lr.quantity) || 0;
                    const cls = q > 0 ? 'bg-success' : (q < 0 ? 'bg-danger' : 'bg-secondary');
                    const wtTxt = (parseFloat(lr.weight_per_piece) || 0) > 0 ? ` (${lr.weight_per_piece} kg)` : '';
                    return `<span class="badge ${cls} px-2 py-1" style="font-size:12px;">${escHtml(lr.length_label)}${wtTxt} &mdash; ${q} pcs</span>`;
                }).join('');
                lenSec.style.display = '';
            } else {
                lenBadges.innerHTML = '';
                lenSec.style.display = 'none';
            }

            // Render Purchase History
            const pBody = document.getElementById('histPurchaseBody');
            if (!res.purchases || res.purchases.length === 0) {
                pBody.innerHTML = '<tr><td colspan="' + (isInvRole ? 7 : 8) + '" class="text-center text-muted py-3">No purchase history recorded for this product yet.</td></tr>';
            } else {
                pBody.innerHTML = res.purchases.map(item => `
                    <tr>
                        <td class="px-3 py-2">${escHtml(item.date)}</td>
                        <td class="px-3 py-2"><strong>${escHtml(item.invoice_number)}</strong>${item.length_label ? ` <span class="badge bg-info text-dark" style="font-size:10.5px;">${escHtml(item.length_label)}</span>` : ''}</td>
                        <td class="px-3 py-2">${escHtml(item.supplier)}</td>
                        <td class="px-3 py-2"><span class="badge bg-success">+${item.quantity}</span></td>
                        <td class="px-3 py-2">${item.weight > 0 ? item.weight.toFixed(2) + ' kg' : '—'}</td>
                        ${!isInvRole ? `<td class="px-3 py-2"><strong>₹${parseFloat(item.rate || 0).toFixed(2)}</strong></td>` : ''}
                        <td class="px-3 py-2"><span class="location-pill">${escHtml(item.location)}</span></td>
                        <td class="px-3 py-2">${item.description ? escHtml(item.description) : '<span class="text-muted">—</span>'}</td>
                    </tr>
                `).join('');
            }

            // Render Stock Movement Logs
            const mBody = document.getElementById('histMovementBody');
            if (!res.movements || res.movements.length === 0) {
                mBody.innerHTML = '<tr><td colspan="4" class="text-center text-muted py-3">No stock movements logged yet.</td></tr>';
            } else {
                mBody.innerHTML = res.movements.map(m => {
                    const isIn = (m.stock_type || '').indexOf('IN') !== -1;
                    return `
                        <tr>
                            <td class="px-3 py-2">${escHtml(m.created_at)}</td>
                            <td class="px-3 py-2"><span class="stock-badge ${isIn ? 'in' : 'out'}">${escHtml(m.stock_type)}</span></td>
                            <td class="px-3 py-2" style="font-weight:700; color:${isIn ? '#16845b' : '#c0392b'};">${isIn ? '+' : '-'}${m.quantity}</td>
                            <td class="px-3 py-2">${escHtml(m.remarks)}</td>
                        </tr>
                    `;
                }).join('');
            }

            $('#historyLoading').hide();
            $('#historyContent').show();
        })
        .catch(() => {
            $('#historyLoading').html('<div class="text-danger">Network error while loading product history.</div>');
        });
}

// Open Adjust Modal
function openAdjustModal(prodId, prodName, currentQty, locCode) {
    if (prodId) {
        $('#modalProductId').val(prodId);
        $('#modalCurrentQty').text(currentQty);
        if (locCode) {
            $('#modalLocationCode').val(locCode);
        }
    } else {
        $('#modalProductId').val('');
        $('#modalCurrentQty').text('0');
        $('#modalLocationCode').val('');
    }
    $('#modalQuantity').val('');
    $('#modalRemarks').val('Physical inventory audit count adjustment');
    $('#adjustStockModal').modal('show');
}

function onProductSelectChange() {
    const selected = $('#modalProductId option:selected');
    const qty = selected.attr('data-qty') || 0;
    const loc = selected.attr('data-loc') || '';
    $('#modalCurrentQty').text(qty);
    if (loc) {
        $('#modalLocationCode').val(loc);
    }
}

// Handle Adjust Form Submission
$('#adjustStockForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/adjust_stock.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            alert(res.message);
            location.reload();
        } else {
            alert(res.message || 'Failed to adjust stock.');
        }
    }, 'json').fail(function() {
        alert('Network error occurred.');
    });
});
// Inline Threshold Update
$(document).on('change', '.threshold-input', function() {
    const input = $(this);
    const pid = parseInt(input.data('product-id'), 10);
    const remStock = parseFloat(input.data('rem-stock')) || 0;
    const threshold = Math.max(0, parseInt(input.val(), 10) || 0);
    input.val(threshold);

    $.post('/api/update_product_threshold.php', { product_id: pid, threshold: threshold }, function(res) {
        if (res.status === 'success') {
            const tr = input.closest('tr');
            const isLow = remStock <= threshold;
            tr.attr('data-low-stock', isLow ? '1' : '0');
            const badge = tr.find('.main-stock-badge');
            badge.removeClass('bg-success bg-danger').addClass(isLow ? 'bg-danger' : 'bg-success');
            input.css('border-color', '#10b981');
            setTimeout(() => input.css('border-color', ''), 1200);
        } else {
            alert(res.message || 'Failed to update threshold.');
        }
    }, 'json').fail(function() {
        alert('Network error while saving threshold.');
    });
});
</script>
</body>
</html>
