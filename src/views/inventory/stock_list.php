<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];

// Fetch Products with Stock Aggregations
$stock_sql = "
    SELECT
        p.product_id,
        p.product_name,
        p.calculation_mode,
        p.quantity AS remaining_stock,
        p.rate,
        p.location_code,
        p.brand_name,
        c.category_name,
        COALESCE(SUM(CASE WHEN sl.stock_type IN ('IN', 'STOCK_ADJUST_IN', 'CUT_PIECE_IN') THEN sl.quantity ELSE 0 END), 0) AS received_stock,
        COALESCE(SUM(CASE WHEN sl.stock_type IN ('OUT', 'STOCK_ADJUST_OUT', 'CUT_PIECE_OUT', 'CUT_PIECE_SCRAP') THEN sl.quantity ELSE 0 END), 0) AS deducted_stock,
        MAX(sl.created_at) AS last_activity
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN stock_logs sl ON sl.product_id = p.product_id
    GROUP BY p.product_id, p.product_name, p.calculation_mode, p.quantity, p.rate, p.location_code, p.brand_name, c.category_name
    ORDER BY p.product_name ASC
";
$stock_result = $conn->query($stock_sql);

// Fetch All Products for the Modal Dropdown
$all_prods_res = $conn->query("SELECT product_id, product_name, quantity, location_code FROM products ORDER BY product_name ASC");
$all_products = [];
if ($all_prods_res) {
    while ($p = $all_prods_res->fetch_assoc()) {
        $all_products[] = $p;
    }
}

// Fetch Warehouse Locations for the Modal Dropdown
$locations_res = $conn->query("SELECT location_code, row_name FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
$warehouse_locations = [];
if ($locations_res) {
    while ($loc = $locations_res->fetch_assoc()) {
        $warehouse_locations[] = $loc;
    }
}

// Fetch Categories for the Filter
$categories_res = $conn->query("SELECT category_id, category_name FROM categories ORDER BY category_name ASC");
$categories = [];
if ($categories_res) {
    while ($cat = $categories_res->fetch_assoc()) {
        $categories[] = $cat;
    }
}

// Fetch Recent Movement History
$movement_sql = "
    SELECT sl.stock_type, sl.quantity, sl.remarks, sl.created_at, p.product_name
    FROM stock_logs sl
    LEFT JOIN products p ON p.product_id = sl.product_id
    ORDER BY sl.created_at DESC, sl.id DESC
    LIMIT 100
";
$movement_result = $conn->query($movement_sql);
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .stock-page .page-header { margin-bottom: 22px; }
    .stock-summary { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-bottom: 22px; }
    .stock-summary-card { padding: 20px 22px; background: #fff; border: 1px solid #e9ecef; border-radius: 12px; box-shadow: 0 3px 14px rgba(30,90,168,.05); }
    .stock-summary-card span { display: block; color: #6c757d; font-size: 12px; font-weight: 600; letter-spacing: .5px; text-transform: uppercase; }
    .stock-summary-card strong { display: block; margin-top: 8px; color: #1d2939; font-size: 25px; }
    .stock-summary-card.received { border-left: 4px solid #16845b; }
    .stock-summary-card.deducted { border-left: 4px solid #d9534f; }
    .stock-summary-card.remaining { border-left: 4px solid #1E5AA8; }
    .stock-summary-card.received strong { color: #16845b; }
    .stock-summary-card.deducted strong { color: #c0392b; }
    .stock-summary-card.remaining strong { color: #1E5AA8; }

    .stock-panel { background: #fff; border: 1px solid #e9ecef; border-radius: 12px; box-shadow: 0 3px 14px rgba(30,90,168,.05); overflow: hidden; margin-bottom: 24px; }
    .stock-panel-heading { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 18px 22px; border-bottom: 1px solid #e9ecef; flex-wrap: wrap; }
    .stock-panel-heading h5 { margin: 0; color: #1E5AA8; font-size: 17px; font-weight: 700; display: flex; align-items: center; gap: 8px; }
    .stock-panel-heading span { color: #98a2b3; font-size: 13px; }

    .filter-bar {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 14px 22px;
        background: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
        flex-wrap: wrap;
    }
    .filter-bar .search-input { min-width: 260px; flex: 1; }

    .stock-table { margin: 0; min-width: 900px; width: 100%; }
    .stock-table thead th { padding: 13px 16px; background: #ebf5fb; border-bottom: 2px solid #5dade2; color: #1a5276; font-size: 11px; font-weight: 700; letter-spacing: .4px; text-transform: uppercase; white-space: nowrap; }
    .stock-table tbody td { padding: 14px 16px; color: #475467; vertical-align: middle; border-bottom: 1px solid #f0f2f5; font-size: 13px; }
    .stock-table tbody tr:hover { background-color: #fafbfc; }
    .stock-table .product-name { color: #1E5AA8; font-weight: 600; }

    .stock-number { font-weight: 700; }
    .stock-number.remaining { color: #1E5AA8; font-size: 14px; }
    .stock-number.in { color: #16845b; }
    .stock-number.out { color: #c0392b; }

    .stock-badge { display: inline-block; padding: 4px 9px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .stock-badge.in { background: #e8f7ef; color: #16845b; }
    .stock-badge.out { background: #fdeceb; color: #c0392b; }

    .location-pill {
        display: inline-flex;
        align-items: center;
        gap: 5px;
        padding: 3px 8px;
        border-radius: 6px;
        background: #eef2ff;
        color: #3730a3;
        font-weight: 600;
        font-size: 12px;
    }
    .location-pill.unassigned { background: #fef2f2; color: #991b1b; }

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
    @media (max-width: 767px) { .stock-summary { grid-template-columns: 1fr; } .stock-panel-heading { align-items: flex-start; flex-direction: column; } }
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
            <h6>Track received, deducted, and physical warehouse stock in real time</h6>
        </div>
        <div class="page-btn">
            <button type="button" class="btn btn-gradient" onclick="openAdjustModal('', '', 0, '')">
                <i class="fas fa-sliders-h"></i> Quick Stock Adjustment
            </button>
        </div>
    </div>

    <?php
    $summary_result = $conn->query("SELECT
        COALESCE(SUM(CASE WHEN stock_type IN ('IN', 'STOCK_ADJUST_IN', 'CUT_PIECE_IN') THEN quantity ELSE 0 END), 0) AS received,
        COALESCE(SUM(CASE WHEN stock_type IN ('OUT', 'STOCK_ADJUST_OUT', 'CUT_PIECE_OUT', 'CUT_PIECE_SCRAP') THEN quantity ELSE 0 END), 0) AS deducted
        FROM stock_logs");
    $summary = $summary_result ? $summary_result->fetch_assoc() : ['received' => 0, 'deducted' => 0];
    $remaining_total = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS remaining FROM products");
    $remaining = $remaining_total ? $remaining_total->fetch_assoc()['remaining'] : 0;
    ?>

    <!-- Summary KPI Cards -->
    <div class="stock-summary">
        <div class="stock-summary-card received"><span>Total Inflow (Received)</span><strong>+<?= number_format((float)$summary['received']) ?></strong></div>
        <div class="stock-summary-card deducted"><span>Total Outflow (Deducted)</span><strong>-<?= number_format((float)$summary['deducted']) ?></strong></div>
        <div class="stock-summary-card remaining"><span>Current Total In Stock</span><strong><?= number_format((float)$remaining) ?></strong></div>
    </div>

    <!-- Current Stock Table Panel -->
    <div class="stock-panel">
        <div class="stock-panel-heading">
            <h5><i class="fas fa-boxes"></i> Current Stock By Product</h5>
            <span>Live inventory counts across all categories</span>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <input type="text" id="stockSearchInput" class="form-control search-input" placeholder="Search by product name, category, or location...">
            
            <select id="categoryFilter" class="form-select" style="max-width: 220px;">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= strtolower(htmlspecialchars($cat['category_name'])) ?>">
                        <?= htmlspecialchars($cat['category_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select id="stockStatusFilter" class="form-select" style="max-width: 180px;">
                <option value="">All Stock Status</option>
                <option value="in_stock">In Stock (>0)</option>
                <option value="out_of_stock">Out of Stock (=0)</option>
            </select>

            <button type="button" class="btn btn-outline-secondary" onclick="resetStockFilters()">
                <i class="fas fa-sync-alt"></i> Reset
            </button>
        </div>

        <div class="table-responsive">
            <table class="table stock-table" id="stockTable">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Product & Category</th>
                        <th>Mode</th>
                        <th>Location</th>
                        <th>Received</th>
                        <th>Deducted</th>
                        <th>Remaining Stock</th>
                        <th>Unit Price</th>
                        <th>Last Activity</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$stock_result || $stock_result->num_rows === 0): ?>
                    <tr><td colspan="10" class="text-center py-5 text-muted">No stock records found.</td></tr>
                <?php else: $i = 1; while ($row = $stock_result->fetch_assoc()): 
                    $remStock = (float)$row['remaining_stock'];
                ?>
                    <tr data-product="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                        data-category="<?= strtolower(htmlspecialchars($row['category_name'] ?? '')) ?>"
                        data-location="<?= strtolower(htmlspecialchars($row['location_code'] ?? '')) ?>"
                        data-stock="<?= $remStock > 0 ? 'in_stock' : 'out_of_stock' ?>">
                        <td><?= $i++ ?></td>
                        <td>
                            <div class="product-name"><?= htmlspecialchars($row['product_name'] ?? '') ?></div>
                            <small class="text-muted"><?= htmlspecialchars($row['category_name'] ?? 'General') ?></small>
                        </td>
                        <td><span class="badge bg-light text-dark"><?= htmlspecialchars($row['calculation_mode'] ?? 'Standard') ?></span></td>
                        <td>
                            <?php if (!empty($row['location_code'])): ?>
                                <span class="location-pill"><i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location_code']) ?></span>
                            <?php else: ?>
                                <span class="location-pill unassigned"><i class="fas fa-question-circle"></i> Unassigned</span>
                            <?php endif; ?>
                        </td>
                        <td class="stock-number in">+<?= number_format((float)$row['received_stock']) ?></td>
                        <td class="stock-number out">-<?= number_format((float)$row['deducted_stock']) ?></td>
                        <td>
                            <span class="badge <?= $remStock > 0 ? 'bg-success' : 'bg-danger' ?> px-2 py-1" style="font-size: 13px;">
                                <?= number_format($remStock) ?> pcs
                            </span>
                        </td>
                        <td style="font-weight: 600; color: #16845b;">₹<?= number_format((float)$row['rate'], 2) ?></td>
                        <td style="font-size: 12px;"><?= $row['last_activity'] ? date('d-m-Y H:i', strtotime($row['last_activity'])) : 'Initial Intake' ?></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-primary" title="Adjust Stock Quantity"
                                    onclick="openAdjustModal(<?= $row['product_id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'])) ?>', <?= $remStock ?>, '<?= htmlspecialchars(addslashes($row['location_code'] ?? '')) ?>')">
                                <i class="fas fa-sliders-h"></i> Adjust Stock
                            </button>
                        </td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Stock Movement History Panel -->
    <div class="stock-panel">
        <div class="stock-panel-heading">
            <h5><i class="fas fa-history"></i> Stock Movement Audit History</h5>
            <span>Latest 100 inventory movements (purchases, sales, adjustments, cut-pieces)</span>
        </div>
        <div class="table-responsive">
            <table class="table stock-table">
                <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>Product</th>
                        <th>Movement Type</th>
                        <th>Quantity</th>
                        <th>Audit Remarks / Reason</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$movement_result || $movement_result->num_rows === 0): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No stock movements recorded yet.</td></tr>
                <?php else: while ($movement = $movement_result->fetch_assoc()): ?>
                    <tr>
                        <td style="font-size: 12px;"><?= date('d-m-Y H:i', strtotime($movement['created_at'])) ?></td>
                        <td class="product-name"><?= htmlspecialchars($movement['product_name'] ?? 'Unknown product') ?></td>
                        <td>
                            <?php 
                            $type = $movement['stock_type'];
                            $isIn = strpos($type, 'IN') !== false;
                            ?>
                            <span class="stock-badge <?= $isIn ? 'in' : 'out' ?>">
                                <?= htmlspecialchars($type) ?>
                            </span>
                        </td>
                        <td class="stock-number <?= $isIn ? 'in' : 'out' ?>">
                            <?= $isIn ? '+' : '-' ?><?= number_format((float)$movement['quantity']) ?>
                        </td>
                        <td style="font-size: 12px; color: #4b5563;"><?= htmlspecialchars($movement['remarks'] ?? '') ?></td>
                    </tr>
                <?php endwhile; endif; ?>
                </tbody>
            </table>
        </div>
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
// Filter Table Rows
$('#stockSearchInput, #categoryFilter, #stockStatusFilter').on('input change', function() {
    const search = $('#stockSearchInput').val().toLowerCase().trim();
    const cat = $('#categoryFilter').val().trim();
    const stockStatus = $('#stockStatusFilter').val().trim();

    $('#stockTable tbody tr').each(function() {
        const prod = $(this).attr('data-product') || '';
        const rowCat = $(this).attr('data-category') || '';
        const loc = $(this).attr('data-location') || '';
        const rowStock = $(this).attr('data-stock') || '';

        const matchSearch = !search || prod.includes(search) || rowCat.includes(search) || loc.includes(search);
        const matchCat = !cat || rowCat.includes(cat);
        const matchStock = !stockStatus || rowStock === stockStatus;

        if (matchSearch && matchCat && matchStock) {
            $(this).show();
        } else {
            $(this).hide();
        }
    });
});

function resetStockFilters() {
    $('#stockSearchInput').val('');
    $('#categoryFilter').val('');
    $('#stockStatusFilter').val('');
    $('#stockTable tbody tr').show();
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

// Handle Form Submission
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
</script>
</body>
</html>
