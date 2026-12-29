<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/approval_challan_helper.php';

requireRoles(['admin']);
ensureApprovalAndChallanSchema($conn);
$isInventoryRole = false;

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

// Fetch all categories for filter
$categories_res = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
$categories = [];
if ($categories_res) {
    while ($c = $categories_res->fetch_assoc()) {
        $categories[] = $c;
    }
}

// Fetch all products with category info and last purchase price
$products_res = $conn->query("
    SELECT p.*, c.category_name, s.subcategory_name,
           (SELECT pi.rate FROM purchase_items pi WHERE pi.product_id = p.product_id ORDER BY pi.id DESC LIMIT 1) AS last_purchase_price
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
    WHERE COALESCE(p.is_active, 1) = 1
    ORDER BY c.category_name ASC, s.subcategory_name ASC, p.product_name ASC
");
$products = [];
if ($products_res) {
    while ($p = $products_res->fetch_assoc()) {
        $products[] = $p;
    }
}

// Fetch per-product warehouse location & grid assignments (a product can be stored in multiple locations/grids)
$productLocationsMap = [];
$plRes = $conn->query("SELECT product_id, location_code, grid_code, quantity FROM product_locations ORDER BY id ASC");
if ($plRes) {
    while ($pl = $plRes->fetch_assoc()) {
        $label = $pl['location_code'] . (!empty($pl['grid_code']) ? ' · ' . $pl['grid_code'] : '');
        $productLocationsMap[$pl['product_id']][] = [
            'code' => $label,
            'qty' => (int)$pl['quantity']
        ];
    }
}

// Fetch length variants keyed by product_id
$lengthVariantsMap = [];
$lenRes = $conn->query("SELECT product_id, length_label, length_ft, weight_per_piece, rate FROM product_length_stock WHERE length_ft > 0 ORDER BY length_ft ASC");
if ($lenRes) {
    while ($lr = $lenRes->fetch_assoc()) {
        $lengthVariantsMap[(int)$lr['product_id']][] = $lr;
    }
}

// Attach a resolved location list & length-variant prices to every product
foreach ($products as &$p) {
    if (!empty($productLocationsMap[$p['product_id']])) {
        $p['locations'] = $productLocationsMap[$p['product_id']];
    } elseif (!empty($p['location_code'])) {
        $label = $p['location_code'] . (!empty($p['grid_code']) ? ' · ' . $p['grid_code'] : '');
        $p['locations'] = [['code' => $label, 'qty' => (int)$p['quantity']]];
    } else {
        $p['locations'] = [];
    }
    $p['_length_variants'] = getProductLengthPriceVariants($p, $lengthVariantsMap[(int)$p['product_id']] ?? []);
}
unset($p);
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<style>
    /* View Toggle Buttons */
    .view-toggle-btn {
        padding: 8px 14px;
        border: 1px solid #cbd5e1;
        background: #fff;
        color: #475569;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.2s;
    }
    .view-toggle-btn:first-child {
        border-radius: 8px 0 0 8px;
        border-right: none;
    }
    .view-toggle-btn:last-child {
        border-radius: 0 8px 8px 0;
    }
    .view-toggle-btn.active {
        background: #1E5AA8;
        color: #fff;
        border-color: #1E5AA8;
    }

    /* Filter Bar */
    .catalog-filter-bar {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 20px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 14px;
        flex-wrap: wrap;
        box-shadow: 0 2px 10px rgba(30,90,168,0.03);
    }
    .catalog-filter-bar .search-box {
        flex: 1;
        min-width: 260px;
    }

    /* Product Grid Cards */
    .product-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 22px;
        margin-bottom: 30px;
    }

    .prod-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
        box-shadow: 0 3px 12px rgba(30,90,168,0.04);
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        position: relative;
    }
    .prod-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 10px 25px rgba(30,90,168,0.1);
        border-color: #cbd5e1;
    }

    .prod-card-top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 12px;
    }
    .brand-tag {
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .5px;
        padding: 3px 8px;
        border-radius: 6px;
        background: #eef2ff;
        color: #3730a3;
    }
    .cat-tag {
        font-size: 11px;
        font-weight: 600;
        padding: 3px 8px;
        border-radius: 6px;
        background: #f1f5f9;
        color: #475569;
        max-width: 150px;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .prod-card-title {
        font-size: 16px;
        font-weight: 700;
        color: #1E5AA8;
        line-height: 1.35;
        margin: 0 0 14px 0;
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 42px;
    }
    .prod-card-title a {
        color: #1E5AA8;
        text-decoration: none;
    }
    .prod-card-title a:hover {
        color: #F08A2E;
    }

    .prod-specs-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px 12px;
        background: #f8fafc;
        border: 1px solid #f1f5f9;
        border-radius: 8px;
        padding: 10px 12px;
        margin-bottom: 16px;
    }
    .spec-item {
        font-size: 12px;
    }
    .spec-label {
        color: #64748b;
        font-size: 11px;
        display: block;
        text-transform: uppercase;
        letter-spacing: .4px;
    }
    .spec-val {
        color: #1e293b;
        font-weight: 600;
        margin-top: 1px;
        display: block;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .prod-card-pricing {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: 8px;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        margin-bottom: 16px;
    }
    .price-value {
        font-size: 20px;
        font-weight: 800;
        color: #16845b;
        line-height: 1;
    }
    .price-unit {
        font-size: 11px;
        color: #64748b;
        font-weight: 500;
    }
    .stock-status-badge {
        font-size: 12px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 20px;
    }
    .stock-status-badge.in-stock {
        background: #e8f7ef;
        color: #16845b;
    }
    .stock-status-badge.out-of-stock {
        background: #fef2f2;
        color: #dc2626;
    }

    .prod-card-actions {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        gap: 8px;
    }
    .btn-card-action {
        padding: 7px 12px;
        font-size: 12px;
        font-weight: 600;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 5px;
        text-decoration: none;
    }

    /* Table View Styles */
    .table-view-container {
        display: none;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 3px 12px rgba(30,90,168,0.04);
        padding: 20px;
    }
    .product-list-table thead th {
        background: #ebf5fb;
        border-bottom: 2px solid #5dade2;
        color: #1a5276;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        padding: 12px 14px;
        white-space: nowrap;
    }
    .product-list-table tbody td {
        padding: 12px 14px;
        vertical-align: middle;
        font-size: 13px;
        border-bottom: 1px solid #f0f2f5;
    }
    .category-block {
        margin-bottom: 24px;
    }
    .category-section-title {
        background: #1E5AA8;
        color: #ffffff;
        font-size: 13px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .4px;
        padding: 10px 16px;
        border-radius: 8px;
        display: flex;
        align-items: center;
    }
    .subcategory-block {
        margin: 12px 0 0 12px;
    }
    .subcategory-section-title {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 9px 12px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-bottom: none;
        border-radius: 8px 8px 0 0;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
    }
    .category-block .table-responsive {
        border: 1px solid #e2e8f0;
        border-radius: 0 0 10px 10px;
        overflow-x: auto;
        max-width: 100%;
        -webkit-overflow-scrolling: touch;
    }
    .category-block .table-responsive::-webkit-scrollbar {
        height: 8px;
    }
    .category-block .table-responsive::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 4px;
    }
    .category-block .table-responsive::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }
    .category-block .product-list-table {
        min-width: 1050px;
        margin-bottom: 0;
    }

    /* Excel-style inline price editing */
    .editable-price-cell {
        font-weight: 700;
        color: #16845b;
        cursor: cell;
        position: relative;
    }
    .editable-price-cell:hover {
        background: #fffbeb;
        outline: 1px dashed #F08A2E;
        outline-offset: -3px;
    }
    .editable-price-cell.saving {
        opacity: 0.6;
        pointer-events: none;
    }
    .editable-price-cell.save-success {
        animation: priceSaved 0.9s ease;
    }
    @keyframes priceSaved {
        0% { background: #dcfce7; }
        100% { background: transparent; }
    }
    .price-edit-input {
        width: 110px;
        padding: 4px 6px;
        font-size: 13px;
        font-weight: 700;
        color: #1e293b;
        border: 2px solid #1E5AA8;
        border-radius: 6px;
        outline: none;
        box-shadow: 0 0 0 3px rgba(30,90,168,0.15);
    }
    .product-list-table th,
    .product-list-table td { border-bottom: 1px solid #cbd5e1 !important; }
    .product-list-table tbody tr:hover { background-color: #f1f5f9 !important; }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php';?>
<?php include __DIR__ . '/../partials/sidebar.php';?>

<div class="page-wrapper">
<div class="content">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-title">
            <h4>Edit Product List <span class="badge bg-danger ms-1" style="font-size:11px;vertical-align:middle;">Admin Only</span></h4>
            <h6>Manage product details, calculation modes, and selling prices (Stock quantities are managed in Stock List)</h6>
        </div>
        <div class="page-btn d-flex align-items-center gap-3">
            <!-- View Mode Switcher -->
            <div class="btn-group" role="group">
                <button type="button" class="view-toggle-btn active" id="btnTableView" onclick="switchView('table')">
                    <i class="fas fa-list"></i> Table
                </button>
                <button type="button" class="view-toggle-btn" id="btnGridView" onclick="switchView('grid')">
                    <i class="fas fa-th-large"></i> Grid
                </button>
            </div>

            <a href="add_product.php" class="btn btn-added" style="background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; font-weight: 600; border: none; border-radius: 8px; padding: 8px 18px;">
                <i class="fas fa-plus me-1"></i> Add Product
            </a>
            <?php if (!$isInventoryRole): ?>
            <button type="button" class="btn btn-outline-primary" id="bulk-price-selected-products" style="border-radius: 8px; font-weight: 600;" disabled>
                <i class="fas fa-tag me-1"></i> Change Price
            </button>
            <?php endif; ?>
            <button type="button" class="btn btn-outline-danger" id="delete-selected-products" style="border-radius: 8px; font-weight: 600;" disabled>
                <i class="fas fa-trash-alt me-1"></i> Delete Selected
            </button>
        </div>
    </div>

    <!-- Filter & Search Toolbar -->
    <div class="catalog-filter-bar">
        <div class="search-box">
            <input type="text" id="catalogSearch" class="form-control" placeholder="Search by product name, category, brand, size, location...">
        </div>

        <select id="categoryFilter" class="form-select" style="max-width: 220px;">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= strtolower(htmlspecialchars($cat['category_name'])) ?>">
                    <?= htmlspecialchars($cat['category_name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <select id="modeFilter" class="form-select" style="max-width: 190px;">
            <option value="">All Calculation Modes</option>
            <option value="per_piece">Per Piece</option>
            <option value="weight_x_cost">Weight Based</option>
            <option value="per_foot">Per Foot</option>
            <option value="per_bundle">Per Bundle</option>
            <option value="per_meter">Per Meter</option>
        </select>

        <button type="button" class="btn btn-outline-secondary" onclick="resetCatalogFilters()">
            <i class="fas fa-sync-alt"></i> Reset
        </button>
    </div>

    <!-- 1. Card Grid View -->
    <div class="product-grid" id="productCardGrid" style="display:none;">
        <?php if (!empty($products)): ?>
            <?php foreach ($products as $row): 
                $modeMap = [
                    'per_piece' => 'Per Piece',
                    'per_meter' => 'Per Meter',
                    'per_foot' => 'Per Foot',
                    'per_kg' => 'Per Kg'
                ];
                $calcMode = $modeMap[$row['calculation_mode']] ?? (ucwords(str_replace('_', ' ', $row['calculation_mode'] ?: 'Standard')));
                $unitShort = str_replace('Per ', '', $calcMode);
                $qty = (int)$row['quantity'];
                $locCodes = array_column($row['locations'], 'code');
                $locCodesDisplay = !empty($locCodes) ? implode(', ', $locCodes) : 'Unassigned';
                $locCodesSearch = implode(' ', array_map('strtolower', $locCodes));
            ?>
                <div class="prod-card"
                     data-name="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                     data-cat="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
                     data-brand="<?= strtolower(htmlspecialchars($row['brand_name'] ?? '')) ?>"
                     data-mode="<?= htmlspecialchars($row['calculation_mode'] ?? '') ?>"
                     data-loc="<?= strtolower(htmlspecialchars($locCodesSearch)) ?>"
                     data-size="<?= strtolower(htmlspecialchars($row['standard_size'] ?? '')) ?>"
                     data-stock="<?= $qty > 0 ? 'in_stock' : 'out_of_stock' ?>">
                    
                    <div>
                        <div class="prod-card-top">
                            <span class="brand-tag"><?= htmlspecialchars($row['brand_name'] ?: 'Standard') ?></span>
                            <span class="cat-tag" title="<?= htmlspecialchars($row['category_name'] ?? 'General') ?><?= $row['subcategory_name'] ? ' / ' . htmlspecialchars($row['subcategory_name']) : '' ?>">
                                <?= htmlspecialchars($row['category_name'] ?? 'General') ?><?php if ($row['subcategory_name']): ?> / <?= htmlspecialchars($row['subcategory_name']) ?><?php endif; ?>
                            </span>
                        </div>

                        <h5 class="prod-card-title">
                            <a href="product_card.php?id=<?= $row['product_id'] ?>">
                                <?= htmlspecialchars($row['product_name']) ?>
                            </a>
                        </h5>

                        <div class="prod-specs-grid">
                            <div class="spec-item">
                                <span class="spec-label">Size / Dimension</span>
                                <span class="spec-val"><?= htmlspecialchars($row['standard_size'] ?: 'Standard') ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Unit Weight</span>
                                <span class="spec-val"><?= htmlspecialchars($row['weight'] ?: '-') ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Calc Mode</span>
                                <span class="spec-val"><?= htmlspecialchars($calcMode) ?></span>
                            </div>
                            <div class="spec-item">
                                <span class="spec-label">Storage Yard</span>
                                <span class="spec-val" style="color:#3730a3;" title="<?= htmlspecialchars($locCodesDisplay) ?>">
                                    <i class="fas fa-map-marker-alt" style="font-size:10px;"></i> <?= htmlspecialchars($locCodesDisplay) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="prod-card-pricing">
                            <?php if (!$isInventoryRole): ?>
                            <div>
                                <span class="price-value">₹<?= number_format((float)$row['rate'], 2) ?></span>
                                <span class="price-unit">/ <?= htmlspecialchars($unitShort) ?></span>
                                <?php if (!empty($row['_length_variants'])): ?>
                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        <?php foreach ($row['_length_variants'] as $lv): ?>
                                            <span class="badge bg-success bg-opacity-10 text-success border border-success-subtle" style="font-size:10.5px;" title="<?= htmlspecialchars($lv['formula']) ?>">
                                                <?= htmlspecialchars($lv['label']) ?>: ₹<?= number_format((float)$lv['final_price'], 2) ?>
                                            </span>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (!empty($row['last_purchase_price']) && (float)$row['last_purchase_price'] > 0): ?>
                                    <div style="font-size: 11px; color: #64748b; margin-top: 3px;" title="Latest purchase shipment cost">
                                        Last Purchase: <strong style="color: #0f172a;">₹<?= number_format((float)$row['last_purchase_price'], 2) ?></strong>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <?php else: ?>
                            <div></div>
                            <?php endif; ?>
                        </div>

                        <div class="prod-card-actions">
                            <a href="product_card.php?id=<?= $row['product_id'] ?>" class="btn-card-action btn btn-outline-primary" title="View Detail Card">
                                <i class="fas fa-eye"></i> View Card
                            </a>
                            <a href="update_product.php?id=<?= $row['product_id'] ?>" class="btn-card-action btn btn-outline-info" title="Edit Product">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <button type="button" onclick="confirmDeleteProduct(<?= (int)$row['product_id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'])) ?>')" class="btn-card-action btn btn-outline-danger" title="Delete Product">
                                <i class="fas fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="col-12 text-center py-5 text-muted">
                <i class="fas fa-box-open fa-3x mb-3 text-secondary" style="opacity: 0.4;"></i>
                <h5>No products found in catalog.</h5>
                <p>Click 'Add Product' above to create your first item.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- 2. Table View (Default) -->
    <div class="table-view-container" id="productTableView" style="display:block;">
        <?php
        // Group already-sorted products by category so each category renders as its own titled table
        $productsByCategory = [];
        foreach ($products as $row) {
            $productsByCategory[$row['category_name'] ?: 'General'][] = $row;
        }
        ?>
        <?php foreach ($productsByCategory as $catName => $catProducts): ?>
            <div class="category-block" data-category-name="<?= strtolower(htmlspecialchars($catName)) ?>">
                <div class="category-section-title">
                    <label class="checkboxs me-2">
                        <input type="checkbox" class="select-all-group" aria-label="Select all products in <?= htmlspecialchars($catName) ?>">
                        <span class="checkmarks"></span>
                    </label>
                    <i class="fas fa-folder-open me-1" aria-hidden="true"></i> <?= htmlspecialchars($catName) ?>
                </div>
                <?php
                $productsBySubcategory = [];
                foreach ($catProducts as $categoryProduct) {
                    $subcategoryName = $categoryProduct['subcategory_name'] ?: 'Uncategorized';
                    $productsBySubcategory[$subcategoryName][] = $categoryProduct;
                }
                ?>
                <?php foreach ($productsBySubcategory as $subcategoryName => $subcategoryProducts): ?>
                <div class="subcategory-block">
                    <div class="subcategory-section-title">
                        <label class="checkboxs">
                            <input type="checkbox" class="select-all-subcategory" aria-label="Select all products in <?= htmlspecialchars($subcategoryName) ?>">
                            <span class="checkmarks"></span>
                        </label>
                        <i class="fas fa-folder me-1" aria-hidden="true"></i>
                        <span><?= htmlspecialchars($subcategoryName) ?></span>
                        <span class="text-muted fw-normal">(<?= count($subcategoryProducts) ?>)</span>
                    </div>
                <div class="table-responsive">
                    <table class="table product-list-table">
                        <thead>
                            <tr>
                                <th style="width: 36px;"></th>
                                <th>Product Name</th>
                                <th>Mode</th>
                                <th>Brand</th>
                                <th>Location</th>
                                <th>Weight</th>
                                <?php if (!$isInventoryRole): ?>
                                <th>Last Purchase Price</th>
                                <th>Price / Rate</th>
                                <?php endif; ?>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($subcategoryProducts as $row):
                                $modeMap = [
                                    'per_piece' => 'Per Piece',
                                    'per_meter' => 'Per Meter',
                                    'per_foot' => 'Per Foot',
                                    'per_kg' => 'Per Kg'
                                ];
                                $calcMode = $modeMap[$row['calculation_mode']] ?? (ucwords(str_replace('_', ' ', $row['calculation_mode'] ?: 'Standard')));
                                $unitShort = str_replace('Per ', '', $calcMode);
                                $qty = (int)$row['quantity'];
                                $locCodes = array_column($row['locations'], 'code');
                                $locCodesSearch = implode(' ', array_map('strtolower', $locCodes));
                            ?>
                                <tr data-name="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                                    data-cat="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
                                    data-brand="<?= strtolower(htmlspecialchars($row['brand_name'] ?? '')) ?>"
                                    data-mode="<?= htmlspecialchars($row['calculation_mode'] ?? '') ?>"
                                    data-loc="<?= strtolower(htmlspecialchars($locCodesSearch)) ?>"
                                    data-size="<?= strtolower(htmlspecialchars($row['standard_size'] ?? '')) ?>"
                                    data-stock="<?= $qty > 0 ? 'in_stock' : 'out_of_stock' ?>">
                                    <td>
                                        <label class="checkboxs">
                                            <input type="checkbox" class="product-checkbox" value="<?= (int)$row['product_id'] ?>">
                                            <span class="checkmarks"></span>
                                        </label>
                                    </td>
                                    <td>
                                        <a href="product_card.php?id=<?= $row['product_id'] ?>" style="font-weight: 600; color: #1E5AA8;">
                                            <?= htmlspecialchars($row['product_name']) ?>
                                        </a>
                                    </td>
                                    <td><?= htmlspecialchars($calcMode) ?></td>
                                    <td><?= htmlspecialchars($row['brand_name'] ?: 'Standard') ?></td>
                                    <td>
                                        <?php if (!empty($row['locations'])): ?>
                                            <?php foreach ($row['locations'] as $loc): ?>
                                                <span class="badge bg-light text-dark me-1 mb-1"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($loc['code']) ?></span>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <span class="badge bg-light text-dark">Unassigned</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($row['weight'] ?: '-') ?></td>
                                    <?php if (!$isInventoryRole): ?>
                                    <td>
                                        <?php if (!empty($row['last_purchase_price']) && (float)$row['last_purchase_price'] > 0): ?>
                                            <span class="text-dark fw-bold">₹<?= number_format((float)$row['last_purchase_price'], 2) ?></span>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="editable-price-cell" data-product-id="<?= (int)$row['product_id'] ?>" data-rate="<?= (float)$row['rate'] ?>" title="Click to edit price">
                                        <span class="price-display">₹<?= number_format((float)$row['rate'], 2) ?></span> <small class="text-muted">/ <?= htmlspecialchars($unitShort) ?></small>
                                        <?php if (!empty($row['_length_variants'])): ?>
                                            <div class="d-flex flex-wrap gap-1 mt-1">
                                                <?php foreach ($row['_length_variants'] as $lv): ?>
                                                    <span class="badge bg-success bg-opacity-10 text-success border" style="font-size:10px;" title="<?= htmlspecialchars($lv['formula']) ?>">
                                                        <?= htmlspecialchars($lv['label']) ?>: ₹<?= number_format((float)$lv['final_price'], 2) ?>
                                                    </span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <?php endif; ?>
                                    <td class="text-end">
                                        <div class="btn-group" role="group">
                                            <a class="btn btn-sm btn-outline-primary" href="product_card.php?id=<?= $row['product_id'] ?>" title="View Card">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <a class="btn btn-sm btn-outline-info" href="update_product.php?id=<?= $row['product_id'] ?>" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <a class="btn btn-sm btn-outline-danger" href="/api/delete_product.php?id=<?= $row['product_id'] ?>" onclick="return confirm('Delete this product?');" title="Delete">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

</div>
</div>
</div>

<!-- Bulk Price Change Modal -->
<div class="modal fade" id="bulkPriceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 14px; border: none;">
            <div class="modal-header" style="border-bottom: 1px solid #f0f2f5;">
                <h5 class="modal-title" style="font-weight: 700; color: #1E5AA8;">
                    <i class="fas fa-tag me-1"></i> Change Price
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2" style="font-size: 14px; color: #475569;">
                    Set a new price for <strong id="bulkPriceCount">0</strong> selected product(s).
                </p>
                <label class="form-label" style="font-size: 12.5px; font-weight: 600; color: #64748b;">New Price (₹)</label>
                <input type="number" step="0.01" min="0" class="form-control" id="bulkPriceInput" placeholder="e.g. 450.00">
            </div>
            <div class="modal-footer" style="border-top: 1px solid #f0f2f5;">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal" style="border-radius: 8px; font-weight: 600;">Cancel</button>
                <button type="button" class="btn btn-primary" id="applyBulkPriceBtn" style="border-radius: 8px; font-weight: 600; background: #1E5AA8; border-color: #1E5AA8;">Apply to Selected</button>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
<script>
// Switch between Grid Card View and Table View
function switchView(mode) {
    if (mode === 'grid') {
        $('#productCardGrid').show();
        $('#productTableView').hide();
        $('#btnGridView').addClass('active');
        $('#btnTableView').removeClass('active');
        $('#delete-selected-products').hide();
        $('#bulk-price-selected-products').hide();
        localStorage.setItem('product_view_mode', 'grid');
    } else {
        $('#productCardGrid').hide();
        $('#productTableView').show();
        $('#btnTableView').addClass('active');
        $('#btnGridView').removeClass('active');
        $('#delete-selected-products').show();
        $('#bulk-price-selected-products').show();
        localStorage.setItem('product_view_mode', 'table');
    }
}

// Filter both Card Grid and Table View
$('#catalogSearch, #categoryFilter, #modeFilter').on('input change', function() {
    const search = $('#catalogSearch').val().toLowerCase().trim();
    const cat = $('#categoryFilter').val().trim();
    const mode = $('#modeFilter').val().trim();

    function matchElement(el) {
        const name = $(el).attr('data-name') || '';
        const rowCat = $(el).attr('data-cat') || '';
        const brand = $(el).attr('data-brand') || '';
        const rowMode = $(el).attr('data-mode') || '';
        const loc = $(el).attr('data-loc') || '';
        const size = $(el).attr('data-size') || '';

        const matchSearch = !search || (typeof window.smartProductMatch === 'function'
            ? window.smartProductMatch(`${name} ${rowCat} ${brand} ${loc} ${size}`, search)
            : (name.includes(search) || rowCat.includes(search) || brand.includes(search) || loc.includes(search) || size.includes(search)));
        const matchCat = !cat || rowCat.includes(cat);
        const matchMode = !mode || rowMode === mode;

        return matchSearch && matchCat && matchMode;
    }

    // Filter Cards
    $('#productCardGrid .prod-card').each(function() {
        if (matchElement(this)) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });

    // Filter Table Rows (each category has its own table)
    $('.product-list-table tbody tr').each(function() {
        const matched = matchElement(this);
        $(this).toggleClass('filter-match', matched).toggle(matched);
    });

    $('.subcategory-block').each(function() {
        const hasVisibleProducts = $(this).find('tbody tr[data-name].filter-match').length > 0;
        $(this).toggle(hasVisibleProducts);
    });

    // Hide/show entire category block based on whether any of its product rows matched
    $('.category-block').each(function() {
        const hasVisible = $(this).find('tbody tr[data-name].filter-match').length > 0;
        $(this).toggle(hasVisible);
    });
});

function resetCatalogFilters() {
    $('#catalogSearch').val('');
    $('#categoryFilter').val('');
    $('#modeFilter').val('');
    $('#productCardGrid .prod-card').show();
    $('.category-block').show();
    $('.subcategory-block').show();
    $('.product-list-table tbody tr').show();
}

function confirmDeleteProduct(productId, productName) {
    if (typeof Swal !== 'undefined') {
        Swal.fire({
            title: 'Delete / Archive Product?',
            html: `<div class="text-start small">
                    <p class="mb-2"><strong>Product:</strong> ${productName}</p>
                    <p class="mb-1 text-warning"><i class="fas fa-exclamation-triangle me-1"></i> <strong>Impact Warning:</strong></p>
                    <ul class="mb-0 ps-3">
                      <li>Linked purchase invoices, quotations, and sales invoices will be checked.</li>
                      <li>If historical records exist, the product will be <strong>safely archived</strong> instead of deleted so past bills stay intact.</li>
                    </ul>
                   </div>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, Proceed',
            cancelButtonText: 'Cancel'
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = '/api/delete_product.php?id=' + productId;
            }
        });
    } else if (confirm('Delete / archive ' + productName + '?')) {
        window.location.href = '/api/delete_product.php?id=' + productId;
    }
}

// Initialize View Mode Preference
$(function() {
    const savedMode = localStorage.getItem('product_view_mode') || 'grid';
    switchView(savedMode);

    // Bulk delete / bulk price handlers for table view (one "select all" checkbox per category table)
    const deleteButton = $('#delete-selected-products');
    const bulkPriceButton = $('#bulk-price-selected-products');

    function updateBulkDeleteState() {
        const checkedCount = $('.product-checkbox:checked').length;
        deleteButton.prop('disabled', checkedCount === 0);
        bulkPriceButton.prop('disabled', checkedCount === 0);

        $('.select-all-group').each(function () {
            const $checkboxes = $(this).closest('.category-block').find('.product-checkbox');
            $(this).prop('checked', $checkboxes.length > 0 && $checkboxes.filter(':checked').length === $checkboxes.length);
        });

        $('.select-all-subcategory').each(function () {
            const $checkboxes = $(this).closest('.subcategory-block').find('.product-checkbox');
            $(this).prop('checked', $checkboxes.length > 0 && $checkboxes.filter(':checked').length === $checkboxes.length);
        });
    }

    $(document).on('change', '.select-all-group', function () {
        $(this).closest('.category-block').find('.product-checkbox').prop('checked', this.checked);
        updateBulkDeleteState();
    });

    $(document).on('change', '.select-all-subcategory', function () {
        $(this).closest('.subcategory-block').find('.product-checkbox').prop('checked', this.checked);
        updateBulkDeleteState();
    });

    $(document).on('change', '.product-checkbox', updateBulkDeleteState);

    deleteButton.on('click', function () {
        const productIds = $('.product-checkbox:checked').map(function () { return this.value; }).get();
        if (!productIds.length) {
            alert('Please select at least one product.');
            return;
        }
        if (!confirm('Delete the selected products? Products used in purchases or quotations will be skipped.')) {
            return;
        }

        deleteButton.prop('disabled', true);
        $.ajax({
            url: '/api/delete_products.php',
            type: 'POST',
            data: { product_ids: productIds },
            dataType: 'json'
        }).done(function (response) {
            alert(response.message || 'Bulk delete completed.');
            window.location.reload();
        }).fail(function (xhr) {
            alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to delete selected products.');
            updateBulkDeleteState();
        });
    });

    // Bulk price change for selected (or "select all") products
    bulkPriceButton.on('click', function () {
        const checkedCount = $('.product-checkbox:checked').length;
        if (!checkedCount) {
            alert('Please select at least one product.');
            return;
        }
        $('#bulkPriceCount').text(checkedCount);
        $('#bulkPriceInput').val('');
        $('#bulkPriceModal').modal('show');
    });

    $('#applyBulkPriceBtn').on('click', function () {
        const productIds = $('.product-checkbox:checked').map(function () { return this.value; }).get();
        const newRate = parseFloat($('#bulkPriceInput').val());

        if (!productIds.length) {
            alert('Please select at least one product.');
            return;
        }
        if (isNaN(newRate) || newRate < 0) {
            alert('Enter a valid price.');
            return;
        }

        const $btn = $(this);
        $btn.prop('disabled', true).text('Applying…');

        $.ajax({
            url: '/api/bulk_update_price.php',
            type: 'POST',
            data: { product_ids: productIds, rate: newRate },
            dataType: 'json'
        }).done(function (response) {
            if (response.status === 'success') {
                // Reflect the new price on every affected row without a full page reload
                productIds.forEach(function (id) {
                    const $cell = $('.editable-price-cell[data-product-id="' + id + '"]');
                    $cell.attr('data-rate', response.rate);
                    $cell.find('.price-display').text('₹' + response.rate_formatted);
                    $cell.addClass('save-success');
                    setTimeout(function () { $cell.removeClass('save-success'); }, 900);
                });
                $('#bulkPriceModal').modal('hide');
                alert(response.message || 'Prices updated.');
            } else {
                alert(response.message || 'Unable to update prices.');
            }
        }).fail(function (xhr) {
            alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to update prices.');
        }).always(function () {
            $btn.prop('disabled', false).text('Apply to Selected');
        });
    });

    // Excel-style inline price editing in the table view
    function restorePriceDisplay($cell, rate) {
        const text = parseFloat(rate).toFixed(2);
        $cell.find('.price-edit-input').replaceWith('<span class="price-display">₹' + text + '</span>');
    }

    function focusNextPriceCell($cell) {
        const $nextRow = $cell.closest('tr').nextAll('tr:visible').first();
        const $nextCell = $nextRow.find('.editable-price-cell');
        if ($nextCell.length) {
            $nextCell.trigger('click');
        }
    }

    function commitPriceEdit($cell, $input, moveNext) {
        if ($input.data('committed')) return;
        $input.data('committed', true);

        const oldRate = parseFloat($cell.attr('data-rate'));
        const newRate = parseFloat($input.val());
        const productId = $cell.data('product-id');
        const prodName = $cell.closest('tr').find('td:nth-child(2) a').text().trim() || ('Product #' + productId);
        const unitLabel = $cell.closest('tr').find('td:nth-child(3)').text().trim() || 'Unit';

        if (isNaN(newRate) || newRate < 0) {
            alert('Enter a valid price.');
            restorePriceDisplay($cell, oldRate);
            return;
        }

        if (newRate === oldRate) {
            restorePriceDisplay($cell, oldRate);
            if (moveNext) focusNextPriceCell($cell);
            return;
        }

        const executeUpdate = () => {
            $cell.addClass('saving');
            $.ajax({
                url: '/api/update_product_price.php',
                type: 'POST',
                data: { product_id: productId, rate: newRate },
                dataType: 'json'
            }).done(function (response) {
                if (response.status === 'success') {
                    $cell.attr('data-rate', response.rate);
                    restorePriceDisplay($cell, response.rate);
                    $cell.addClass('save-success');
                    setTimeout(function () { $cell.removeClass('save-success'); }, 900);
                } else {
                    alert(response.message || 'Unable to update price.');
                    restorePriceDisplay($cell, oldRate);
                }
            }).fail(function (xhr) {
                alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to update price.');
                restorePriceDisplay($cell, oldRate);
            }).always(function () {
                $cell.removeClass('saving');
                if (moveNext) focusNextPriceCell($cell);
            });
        };

        if (typeof Swal !== 'undefined') {
            const diff = newRate - oldRate;
            const diffText = (diff >= 0 ? '+₹' : '-₹') + Math.abs(diff).toFixed(2);
            Swal.fire({
                title: 'Confirm Price Change',
                html: `<div class="text-start small">
                        <p class="mb-1"><strong>Product:</strong> ${prodName}</p>
                        <p class="mb-1"><strong>Pricing Unit:</strong> ${unitLabel}</p>
                        <p class="mb-1"><strong>Existing Price:</strong> ₹${oldRate.toFixed(2)}</p>
                        <p class="mb-1"><strong>New Price:</strong> <span class="text-primary fw-bold">₹${newRate.toFixed(2)}</span> (${diffText})</p>
                        <p class="mb-0 text-muted mt-2">New quotations, invoices, and the Price List will reflect this rate immediately.</p>
                       </div>`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Update Price',
                cancelButtonText: 'Cancel'
            }).then((res) => {
                if (res.isConfirmed) {
                    executeUpdate();
                } else {
                    restorePriceDisplay($cell, oldRate);
                }
            });
        } else {
            executeUpdate();
        }
    }

    $(document).on('click', '.editable-price-cell', function () {
        const $cell = $(this);
        if ($cell.find('.price-edit-input').length) return;

        const currentRate = parseFloat($cell.attr('data-rate'));
        const $input = $('<input type="number" step="0.01" min="0" class="price-edit-input">').val(currentRate);
        $cell.find('.price-display').replaceWith($input);
        $input.trigger('focus').select();
    });

    $(document).on('keydown', '.price-edit-input', function (e) {
        const $input = $(this);
        if (e.key === 'Enter') {
            e.preventDefault();
            $input.data('action', 'enter');
            $input.trigger('blur');
        } else if (e.key === 'Escape') {
            e.preventDefault();
            $input.data('action', 'escape');
            $input.trigger('blur');
        }
    });

    $(document).on('blur', '.price-edit-input', function () {
        const $input = $(this);
        const $cell = $input.closest('.editable-price-cell');
        const action = $input.data('action') || 'blur';

        if (action === 'escape') {
            restorePriceDisplay($cell, $cell.attr('data-rate'));
            return;
        }

        commitPriceEdit($cell, $input, action === 'enter');
    });
});
</script>
</body>
</html>