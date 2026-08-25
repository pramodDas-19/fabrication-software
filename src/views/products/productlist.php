<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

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

// Fetch all products with category info
$products_res = $conn->query("
    SELECT p.*, c.category_name, s.subcategory_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
    ORDER BY p.product_name ASC
");
$products = [];
if ($products_res) {
    while ($p = $products_res->fetch_assoc()) {
        $products[] = $p;
    }
}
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
            <h4>Product Catalog</h4>
            <h6>Browse, filter, and manage products, specifications, pricing, and stock</h6>
        </div>
        <div class="page-btn d-flex align-items-center gap-3">
            <!-- View Mode Switcher -->
            <div class="btn-group" role="group">
                <button type="button" class="view-toggle-btn active" id="btnGridView" onclick="switchView('grid')">
                    <i class="fas fa-th-large"></i> Grid
                </button>
                <button type="button" class="view-toggle-btn" id="btnTableView" onclick="switchView('table')">
                    <i class="fas fa-list"></i> Table
                </button>
            </div>

            <a href="add_product.php" class="btn btn-added" style="background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; font-weight: 600; border: none; border-radius: 8px; padding: 8px 18px;">
                <i class="fas fa-plus me-1"></i> Add Product
            </a>
            <button type="button" class="btn btn-outline-danger" id="delete-selected-products" style="display:none; border-radius: 8px; font-weight: 600;" disabled>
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
            <option value="per_meter">Per Meter</option>
            <option value="per_foot">Per Foot</option>
        </select>

        <select id="stockFilter" class="form-select" style="max-width: 170px;">
            <option value="">All Stock</option>
            <option value="in_stock">In Stock (>0)</option>
            <option value="out_of_stock">Out of Stock (=0)</option>
        </select>

        <button type="button" class="btn btn-outline-secondary" onclick="resetCatalogFilters()">
            <i class="fas fa-sync-alt"></i> Reset
        </button>
    </div>

    <!-- 1. Card Grid View -->
    <div class="product-grid" id="productCardGrid">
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
            ?>
                <div class="prod-card" 
                     data-name="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                     data-cat="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
                     data-brand="<?= strtolower(htmlspecialchars($row['brand_name'] ?? '')) ?>"
                     data-mode="<?= htmlspecialchars($row['calculation_mode'] ?? '') ?>"
                     data-loc="<?= strtolower(htmlspecialchars($row['location_code'] ?? '')) ?>"
                     data-size="<?= strtolower(htmlspecialchars($row['standard_size'] ?? '')) ?>"
                     data-stock="<?= $qty > 0 ? 'in_stock' : 'out_of_stock' ?>">
                    
                    <div>
                        <div class="prod-card-top">
                            <span class="brand-tag"><?= htmlspecialchars($row['brand_name'] ?: 'Standard') ?></span>
                            <span class="cat-tag" title="<?= htmlspecialchars($row['category_name'] ?? 'General') ?>">
                                <?= htmlspecialchars($row['category_name'] ?? 'General') ?>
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
                                <span class="spec-val" style="color:#3730a3;">
                                    <i class="fas fa-map-marker-alt" style="font-size:10px;"></i> <?= htmlspecialchars($row['location_code'] ?: 'Unassigned') ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div class="prod-card-pricing">
                            <div>
                                <span class="price-value">₹<?= number_format((float)$row['rate'], 2) ?></span>
                                <span class="price-unit">/ <?= htmlspecialchars($unitShort) ?></span>
                            </div>
                            <span class="stock-status-badge <?= $qty > 0 ? 'in-stock' : 'out-of-stock' ?>">
                                <?= $qty > 0 ? $qty . ' in stock' : 'Out of Stock' ?>
                            </span>
                        </div>

                        <div class="prod-card-actions">
                            <a href="product_card.php?id=<?= $row['product_id'] ?>" class="btn-card-action btn btn-outline-primary" title="View Detail Card">
                                <i class="fas fa-eye"></i> View Card
                            </a>
                            <a href="update_product.php?id=<?= $row['product_id'] ?>" class="btn-card-action btn btn-outline-info" title="Edit Product">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <a href="/api/delete_product.php?id=<?= $row['product_id'] ?>" onclick="return confirm('Are you sure you want to delete this product?');" class="btn-card-action btn btn-outline-danger" title="Delete Product">
                                <i class="fas fa-trash-alt"></i>
                            </a>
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

    <!-- 2. Table View (Secondary Alternative) -->
    <div class="table-view-container" id="productTableView">
        <div class="table-responsive">
            <table class="table product-list-table" id="productTable">
                <thead>
                    <tr>
                        <th style="width: 36px;">
                            <label class="checkboxs">
                                <input type="checkbox" id="select-all" aria-label="Select all products">
                                <span class="checkmarks"></span>
                            </label>
                        </th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Mode</th>
                        <th>Brand</th>
                        <th>Location</th>
                        <th>Quantity</th>
                        <th>Weight</th>
                        <th>Price / Rate</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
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
                    ?>
                        <tr data-name="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                            data-cat="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
                            data-brand="<?= strtolower(htmlspecialchars($row['brand_name'] ?? '')) ?>"
                            data-mode="<?= htmlspecialchars($row['calculation_mode'] ?? '') ?>"
                            data-loc="<?= strtolower(htmlspecialchars($row['location_code'] ?? '')) ?>"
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
                            <td><span class="cat-tag"><?= htmlspecialchars($row['category_name'] ?? 'General') ?></span></td>
                            <td><?= htmlspecialchars($calcMode) ?></td>
                            <td><?= htmlspecialchars($row['brand_name'] ?: 'Standard') ?></td>
                            <td><span class="badge bg-light text-dark"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location_code'] ?: 'Unassigned') ?></span></td>
                            <td>
                                <span class="badge <?= $qty > 0 ? 'bg-success' : 'bg-danger' ?> px-2 py-1">
                                    <?= $qty ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($row['weight'] ?: '-') ?></td>
                            <td style="font-weight: 700; color: #16845b;">
                                ₹<?= number_format((float)$row['rate'], 2) ?> <small class="text-muted">/ <?= htmlspecialchars($unitShort) ?></small>
                            </td>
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
        localStorage.setItem('product_view_mode', 'grid');
    } else {
        $('#productCardGrid').hide();
        $('#productTableView').show();
        $('#btnTableView').addClass('active');
        $('#btnGridView').removeClass('active');
        $('#delete-selected-products').show();
        localStorage.setItem('product_view_mode', 'table');
    }
}

// Filter both Card Grid and Table View
$('#catalogSearch, #categoryFilter, #modeFilter, #stockFilter').on('input change', function() {
    const search = $('#catalogSearch').val().toLowerCase().trim();
    const cat = $('#categoryFilter').val().trim();
    const mode = $('#modeFilter').val().trim();
    const stock = $('#stockFilter').val().trim();

    function matchElement(el) {
        const name = $(el).attr('data-name') || '';
        const rowCat = $(el).attr('data-cat') || '';
        const brand = $(el).attr('data-brand') || '';
        const rowMode = $(el).attr('data-mode') || '';
        const loc = $(el).attr('data-loc') || '';
        const size = $(el).attr('data-size') || '';
        const rowStock = $(el).attr('data-stock') || '';

        const matchSearch = !search || name.includes(search) || rowCat.includes(search) || brand.includes(search) || loc.includes(search) || size.includes(search);
        const matchCat = !cat || rowCat.includes(cat);
        const matchMode = !mode || rowMode === mode;
        const matchStock = !stock || rowStock === stock;

        return matchSearch && matchCat && matchMode && matchStock;
    }

    // Filter Cards
    $('#productCardGrid .prod-card').each(function() {
        if (matchElement(this)) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });

    // Filter Table Rows
    $('#productTable tbody tr').each(function() {
        if (matchElement(this)) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
});

function resetCatalogFilters() {
    $('#catalogSearch').val('');
    $('#categoryFilter').val('');
    $('#modeFilter').val('');
    $('#stockFilter').val('');
    $('#productCardGrid .prod-card').show();
    $('#productTable tbody tr').show();
}

// Initialize View Mode Preference
$(function() {
    const savedMode = localStorage.getItem('product_view_mode') || 'grid';
    switchView(savedMode);

    // Bulk delete handlers for table view
    const selectAll = $('#select-all');
    const deleteButton = $('#delete-selected-products');

    function updateBulkDeleteState() {
        const checkedCount = $('.product-checkbox:checked').length;
        deleteButton.prop('disabled', checkedCount === 0);
        selectAll.prop('checked', $('.product-checkbox').length > 0 && checkedCount === $('.product-checkbox').length);
    }

    selectAll.on('change', function () {
        $('.product-checkbox').prop('checked', this.checked);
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
});
</script>
</body>
</html>