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

// Fetch Summary Stats (Active open pieces only)
$summarySql = "
    SELECT 
        COALESCE(SUM(quantity), 0) AS total_pieces,
        COALESCE(SUM(remaining_length * quantity), 0) AS total_length,
        COUNT(DISTINCT product_id) AS total_products,
        COUNT(DISTINCT location_code) AS total_locations
    FROM cut_pieces
    WHERE remaining_length > 0 AND quantity > 0
";
$summaryRes = $conn->query($summarySql);
$summary = $summaryRes ? $summaryRes->fetch_assoc() : [
    'total_pieces' => 0,
    'total_length' => 0,
    'total_products' => 0,
    'total_locations' => 0
];

// Fetch Active Cut Pieces grouped by Category
$listSql = "
    SELECT cp.*, 
           p.product_name, 
           p.calculation_mode, 
           p.brand_name,
           p.rate AS product_rate,
           p.grid_code AS product_grid,
           c.category_name,
           s.subcategory_name
    FROM cut_pieces cp
    LEFT JOIN products p ON cp.product_id = p.product_id
    LEFT JOIN categories c ON p.category_id = c.category_id
    LEFT JOIN subcategories s ON p.subcategory_id = s.subcategory_id
    WHERE cp.remaining_length > 0 AND cp.quantity > 0
    ORDER BY c.category_name ASC, p.product_name ASC, cp.remaining_length DESC
";
$listResult = $conn->query($listSql);

$groupedCutPieces = [];
$totalActiveRows = 0;
if ($listResult) {
    while ($row = $listResult->fetch_assoc()) {
        $catName = trim($row['category_name'] ?? '') !== '' ? $row['category_name'] : 'General';
        if (!isset($groupedCutPieces[$catName])) {
            $groupedCutPieces[$catName] = [
                'total_pieces' => 0,
                'total_meters' => 0,
                'items' => []
            ];
        }
        $groupedCutPieces[$catName]['total_pieces'] += (int)$row['quantity'];
        $groupedCutPieces[$catName]['total_meters'] += ((float)$row['remaining_length'] * (int)$row['quantity']);
        $groupedCutPieces[$catName]['items'][] = $row;
        $totalActiveRows++;
    }
}

// Fetch Products for dropdown
$productsSql = "
    SELECT p.product_id, p.product_name, p.calculation_mode, c.category_name 
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.category_id
    ORDER BY p.product_name ASC
";
$productsResult = $conn->query($productsSql);
$products = [];
if ($productsResult) {
    while ($p = $productsResult->fetch_assoc()) {
        $products[] = $p;
    }
}

// Fetch Warehouse Locations for dropdown
$locationsSql = "SELECT location_code, row_name FROM warehouse_locations ORDER BY row_name ASC, location_code ASC";
$locResult = $conn->query($locationsSql);
$locations = [];
if ($locResult) {
    while ($l = $locResult->fetch_assoc()) {
        $locations[] = $l;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .cut-pieces-page { padding-bottom: 40px; }
    .cut-pieces-page .page-header { margin-bottom: 22px; }

    .kpi-summary {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px;
        margin-bottom: 24px;
    }
    @media (max-width: 992px) { .kpi-summary { grid-template-columns: repeat(2, 1fr); } }
    @media (max-width: 576px) { .kpi-summary { grid-template-columns: 1fr; } }

    .kpi-card {
        padding: 18px 20px;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        display: flex;
        align-items: center;
        gap: 14px;
    }
    .kpi-icon {
        width: 46px;
        height: 46px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .kpi-icon.blue   { background: #eff6ff; color: #1E5AA8; }
    .kpi-icon.orange { background: #fff7ed; color: #F97316; }
    .kpi-icon.green  { background: #ecfdf5; color: #10B981; }
    .kpi-icon.purple { background: #f5f3ff; color: #7c3aed; }

    .kpi-content span {
        display: block;
        color: #64748b;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .5px;
        text-transform: uppercase;
    }
    .kpi-content strong {
        display: block;
        margin-top: 4px;
        color: #0f172a;
        font-size: 24px;
        font-weight: 800;
    }

    /* Filter Bar */
    .catalog-filter-bar {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 16px 20px;
        margin-bottom: 22px;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .catalog-filter-bar .search-input { flex: 1; min-width: 260px; border-radius: 8px; }

    /* Category Section Cards */
    .cut-category-section {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 3px 14px rgba(15, 23, 42, 0.04);
        margin-bottom: 22px;
        overflow: hidden;
    }
    .cut-category-banner {
        background: linear-gradient(135deg, #1E5AA8 0%, #0f766e 100%);
        color: #fff;
        padding: 14px 20px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        cursor: pointer;
        user-select: none;
    }
    .cut-category-banner:hover { filter: brightness(1.04); }
    .cut-cat-left {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 14px;
        font-weight: 700;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }
    .cut-cat-right {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 12px;
        font-weight: 600;
    }
    .cat-pill {
        background: rgba(255, 255, 255, 0.18);
        color: #fff;
        padding: 4px 10px;
        border-radius: 20px;
    }

    .cut-table { margin: 0; width: 100%; border-collapse: collapse; }
    .cut-table thead th {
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
    .cut-table tbody td {
        padding: 14px 16px;
        color: #334155;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 13px;
    }
    .cut-table tbody tr:last-child td { border-bottom: none; }
    .cut-table tbody tr:hover { background-color: #f8fafc; }

    .progress-bar-container {
        width: 110px;
        height: 6px;
        background: #e2e8f0;
        border-radius: 99px;
        overflow: hidden;
        margin-top: 5px;
    }
    .progress-bar-fill {
        height: 100%;
        background: linear-gradient(90deg, #F97316, #10B981);
        border-radius: 99px;
    }

    .location-badge {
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
    .location-badge.empty {
        background: #fef2f2;
        color: #991b1b;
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
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>

<div class="main-wrapper">
    <?php include __DIR__ . '/../partials/header.php'; ?>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="page-wrapper cut-pieces-page">
        <div class="content">
            
            <!-- Page Header -->
            <div class="page-header">
                <div class="page-title">
                    <h4>Cut-Pieces & Open Bundles Yard</h4>
                    <h6>Category-wise open bundles, off-cut lengths, and yard location tracking</h6>
                </div>
                <div class="page-btn">
                    <button type="button" class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#addCutPieceModal">
                        <i class="fas fa-plus"></i> Add Cut Piece
                    </button>
                </div>
            </div>

            <!-- Summary KPI Cards -->
            <div class="kpi-summary">
                <div class="kpi-card">
                    <div class="kpi-icon blue"><i class="fas fa-layer-group fa-lg"></i></div>
                    <div class="kpi-content">
                        <span>Active Open Pieces</span>
                        <strong><?= number_format($summary['total_pieces']) ?></strong>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon orange"><i class="fas fa-ruler-combined fa-lg"></i></div>
                    <div class="kpi-content">
                        <span>Total Length in Yard</span>
                        <strong><?= number_format($summary['total_length'], 2) ?> <small style="font-size:14px;color:#64748b;">M</small></strong>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon green"><i class="fas fa-boxes fa-lg"></i></div>
                    <div class="kpi-content">
                        <span>Products with Cut-Offs</span>
                        <strong><?= number_format($summary['total_products']) ?></strong>
                    </div>
                </div>

                <div class="kpi-card">
                    <div class="kpi-icon purple"><i class="fas fa-warehouse fa-lg"></i></div>
                    <div class="kpi-content">
                        <span>Yard Locations Used</span>
                        <strong><?= number_format($summary['total_locations']) ?></strong>
                    </div>
                </div>
            </div>

            <!-- Filter Bar -->
            <div class="catalog-filter-bar">
                <input type="text" id="tableSearch" class="form-control search-input" placeholder="Search by product, category, notes, or location...">
                
                <select id="locationFilter" class="form-select" style="max-width: 240px;">
                    <option value="">All Yard Locations</option>
                    <?php foreach ($locations as $loc): ?>
                        <option value="<?= htmlspecialchars($loc['location_code']) ?>">
                            <?= htmlspecialchars($loc['location_code']) ?> (<?= htmlspecialchars($loc['row_name']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="button" class="btn btn-outline-secondary" onclick="resetFilters()">
                    <i class="fas fa-sync-alt"></i> Reset
                </button>
            </div>

            <!-- Category-Wise Cut Pieces Sections -->
            <?php if (empty($groupedCutPieces)): ?>
                <div class="cut-category-section text-center py-5 text-muted">
                    <i class="fas fa-layer-group fa-3x mb-3 text-secondary" style="opacity: 0.4;"></i>
                    <h6>No active cut pieces or open bundles in yard stock.</h6>
                    <p style="font-size: 13px;">Off-cuts are logged automatically when sealed bundles are opened on invoices, or you can add them manually above.</p>
                </div>
            <?php else: ?>
                <?php $catIdx = 0; foreach ($groupedCutPieces as $catName => $catGroup): $catIdx++; ?>
                    <div class="cut-category-section">
                        <div class="cut-category-banner" onclick="toggleCutCategory(<?= $catIdx ?>)">
                            <div class="cut-cat-left">
                                <i class="fas fa-cut"></i>
                                <span><?= htmlspecialchars($catName) ?></span>
                            </div>
                            <div class="cut-cat-right">
                                <span class="cat-pill"><?= $catGroup['total_pieces'] ?> Open Piece<?= $catGroup['total_pieces'] === 1 ? '' : 's' ?></span>
                                <span class="cat-pill"><?= number_format($catGroup['total_meters'], 2) ?> m Total</span>
                                <i class="fas fa-chevron-down" id="cutChevron-<?= $catIdx ?>"></i>
                            </div>
                        </div>

                        <div class="table-responsive" id="cutBody-<?= $catIdx ?>">
                            <table class="table cut-table">
                                <thead>
                                    <tr>
                                        <th style="width: 48px;">#</th>
                                        <th>Product &amp; Specs</th>
                                        <th>Remaining Length</th>
                                        <th>Quantity</th>
                                        <th>Yard Location</th>
                                        <th>Origin / Notes</th>
                                        <th>Logged Date</th>
                                        <th class="text-end">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php $index = 1; foreach ($catGroup['items'] as $row): 
                                    $orig = (float)($row['original_length'] ?: 6.0);
                                    $rem = (float)$row['remaining_length'];
                                    $pct = $orig > 0 ? min(100, round(($rem / $orig) * 100)) : 100;
                                ?>
                                    <tr class="cut-item-row"
                                        data-product="<?= strtolower(htmlspecialchars($row['product_name'] ?? '')) ?>"
                                        data-category="<?= strtolower(htmlspecialchars($catName)) ?>"
                                        data-location="<?= htmlspecialchars($row['location_code'] ?? '') ?>"
                                        data-notes="<?= strtolower(htmlspecialchars($row['notes'] ?? '')) ?>">
                                        <td><?= $index++ ?></td>
                                        <td>
                                            <div style="font-weight: 700; color: #1E5AA8;">
                                                <?= htmlspecialchars($row['product_name'] ?? 'Unknown Product') ?>
                                            </div>
                                            <div style="font-size: 11.5px; color: #64748b; margin-top: 2px;">
                                                <?= htmlspecialchars($row['subcategory_name'] ?: 'Standard') ?>
                                                <?php if (!empty($row['brand_name'])): ?>
                                                    &bull; <span class="badge bg-light text-dark"><?= htmlspecialchars($row['brand_name']) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <div>
                                                <strong style="color: #F97316; font-size: 14px;"><?= number_format($rem, 2) ?> m</strong>
                                                <span style="font-size: 11px; color: #64748b;">/ <?= number_format($orig, 2) ?> m</span>
                                            </div>
                                            <div class="progress-bar-container" title="<?= $pct ?>% remaining">
                                                <div class="progress-bar-fill" style="width: <?= $pct ?>%;"></div>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary px-2 py-1" style="font-size: 12.5px;">
                                                <?= (int)$row['quantity'] ?> pcs
                                            </span>
                                        </td>
                                        <td>
                                            <?php if (!empty($row['location_code'])): ?>
                                                <span class="location-badge">
                                                    <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($row['location_code']) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="location-badge empty">
                                                    <i class="fas fa-question-circle"></i> Unassigned
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span style="font-size: 12px; color: #475569;">
                                                <?= htmlspecialchars($row['notes'] ?: 'No notes') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-size: 12px; color: #64748b;">
                                                <?= !empty($row['created_at']) ? date('d-m-Y', strtotime($row['created_at'])) : '-' ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group">
                                                <button type="button" class="btn btn-sm btn-outline-primary" title="Edit Location / Notes"
                                                        onclick="openEditModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'] ?? '')) ?>', <?= $rem ?>, <?= (int)$row['quantity'] ?>, '<?= htmlspecialchars(addslashes($row['location_code'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($row['notes'] ?? '')) ?>')">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-success" title="Allocate / Use"
                                                        onclick="openAllocateModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'] ?? '')) ?>', <?= $rem ?>, <?= (int)$row['quantity'] ?>)">
                                                    <i class="fas fa-check-circle"></i> Use
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger" title="Scrap / Delete"
                                                        onclick="openScrapModal(<?= $row['id'] ?>, '<?= htmlspecialchars(addslashes($row['product_name'] ?? '')) ?>', <?= $rem ?>, <?= (int)$row['quantity'] ?>)">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </div>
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

<!-- Modal: Add Cut Piece -->
<div class="modal fade" id="addCutPieceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle"></i> Log Manual Cut Piece</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="addCutPieceForm">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Product <span class="text-danger">*</span></label>
                        <select name="product_id" class="form-select" required>
                            <option value="">-- Select Product --</option>
                            <?php foreach ($products as $p): ?>
                                <option value="<?= $p['product_id'] ?>">
                                    <?= htmlspecialchars($p['product_name']) ?> (<?= htmlspecialchars($p['category_name'] ?? 'General') ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Standard Length (m)</label>
                            <input type="number" step="0.01" name="original_length" class="form-control" value="6.00" required>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Remaining Length (m) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="remaining_length" class="form-control" placeholder="e.g. 3.50" required>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" class="form-control" value="1" min="1" required>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Yard Storage Location</label>
                            <select name="location_code" class="form-select">
                                <option value="">-- Unassigned --</option>
                                <?php foreach ($locations as $loc): ?>
                                    <option value="<?= htmlspecialchars($loc['location_code']) ?>">
                                        <?= htmlspecialchars($loc['location_code']) ?> (<?= htmlspecialchars($loc['row_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Notes / Yard Remarks</label>
                        <textarea name="notes" class="form-control" rows="2" placeholder="e.g. Off-cut from tata structural angle, smooth cut"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Save Cut Piece</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Cut Piece -->
<div class="modal fade" id="editCutPieceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-edit"></i> Edit Cut Piece Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editCutPieceForm">
                <input type="hidden" name="id" id="editId">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Product</label>
                        <input type="text" id="editProductName" class="form-control bg-light" readonly>
                    </div>

                    <div class="row">
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Remaining Length (m) <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" name="remaining_length" id="editRemainingLength" class="form-control" required>
                        </div>
                        <div class="col-md-6 form-group mb-3">
                            <label class="form-label font-weight-bold">Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="quantity" id="editQuantity" class="form-control" min="1" required>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Yard Storage Location</label>
                        <select name="location_code" id="editLocationCode" class="form-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($locations as $loc): ?>
                                <option value="<?= htmlspecialchars($loc['location_code']) ?>">
                                    <?= htmlspecialchars($loc['location_code']) ?> (<?= htmlspecialchars($loc['row_name']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Notes</label>
                        <textarea name="notes" id="editNotes" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Update Details</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Allocate / Use Cut Piece -->
<div class="modal fade" id="allocateCutPieceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title text-white"><i class="fas fa-check-circle"></i> Allocate Cut Piece</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="allocateCutPieceForm">
                <input type="hidden" name="id" id="allocateId">
                <div class="modal-body">
                    <p style="font-size: 14px; color: #374151;">
                        Allocating remnant piece for <strong id="allocateProductName"></strong> (<span id="allocateLength"></span> m).
                    </p>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Quantity to Use <span class="text-danger">*</span></label>
                        <input type="number" name="quantity_used" id="allocateQtyUsed" class="form-control" value="1" min="1" required>
                        <small class="text-muted">Available in yard: <strong id="allocateMaxQty"></strong> pcs</small>
                    </div>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Reason / Job Order Ref</label>
                        <input type="text" name="reason" class="form-control" placeholder="e.g. Used for Client Job #204 / Custom frame fabrication" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Confirm Allocation</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Scrap / Delete Cut Piece -->
<div class="modal fade" id="scrapCutPieceModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title text-white"><i class="fas fa-trash-alt"></i> Scrap / Remove Cut Piece</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="scrapCutPieceForm">
                <input type="hidden" name="id" id="scrapId">
                <div class="modal-body">
                    <p style="font-size: 14px; color: #374151;">
                        Are you sure you want to remove <strong id="scrapProductName"></strong> (<span id="scrapLength"></span> m, <span id="scrapQty"></span> pcs) from yard stock?
                    </p>

                    <div class="form-group mb-3">
                        <label class="form-label font-weight-bold">Scrap Reason</label>
                        <input type="text" name="reason" class="form-control" value="Scrapped / Material damaged / Yard clean-up" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Confirm Scrap</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.slimscroll.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>

<script>
function toggleCutCategory(idx) {
    const body = document.getElementById('cutBody-' + idx);
    const icon = document.getElementById('cutChevron-' + idx);
    if (!body) return;
    if (body.style.display === 'none') {
        body.style.display = '';
        if (icon) icon.className = 'fas fa-chevron-down';
    } else {
        body.style.display = 'none';
        if (icon) icon.className = 'fas fa-chevron-right';
    }
}

// Filter across Category Sections
$('#tableSearch, #locationFilter').on('input change', function() {
    const search = $('#tableSearch').val().toLowerCase().trim();
    const loc = $('#locationFilter').val().trim();

    $('.cut-category-section').each(function() {
        const section = $(this);
        let visibleCount = 0;

        section.find('tbody tr.cut-item-row').each(function() {
            const prod = $(this).attr('data-product') || '';
            const cat = $(this).attr('data-category') || '';
            const notes = $(this).attr('data-notes') || '';
            const rowLoc = $(this).attr('data-location') || '';

            const matchSearch = !search || prod.includes(search) || cat.includes(search) || notes.includes(search) || rowLoc.toLowerCase().includes(search);
            const matchLoc = !loc || rowLoc === loc;

            if (matchSearch && matchLoc) {
                $(this).show();
                visibleCount++;
            } else {
                $(this).hide();
            }
        });

        section.toggle(visibleCount > 0);
    });
});

function resetFilters() {
    $('#tableSearch').val('');
    $('#locationFilter').val('');
    $('.cut-category-section, .cut-item-row').show();
}

function openEditModal(id, name, remLength, qty, loc, notes) {
    $('#editId').val(id);
    $('#editProductName').val(name);
    $('#editRemainingLength').val(remLength);
    $('#editQuantity').val(qty);
    $('#editLocationCode').val(loc);
    $('#editNotes').val(notes);
    $('#editCutPieceModal').modal('show');
}

function openAllocateModal(id, name, remLength, maxQty) {
    $('#allocateId').val(id);
    $('#allocateProductName').text(name);
    $('#allocateLength').text(remLength);
    $('#allocateMaxQty').text(maxQty);
    $('#allocateQtyUsed').val(1).attr('max', maxQty);
    $('#allocateCutPieceModal').modal('show');
}

function openScrapModal(id, name, remLength, qty) {
    $('#scrapId').val(id);
    $('#scrapProductName').text(name);
    $('#scrapLength').text(remLength);
    $('#scrapQty').text(qty);
    $('#scrapCutPieceModal').modal('show');
}

$('#addCutPieceForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/save_cut_piece.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            alert(res.message);
            location.reload();
        } else {
            alert(res.message || 'Failed to save cut piece.');
        }
    }, 'json').fail(function() { alert('Network error occurred.'); });
});

$('#editCutPieceForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/save_cut_piece.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            alert(res.message);
            location.reload();
        } else {
            alert(res.message || 'Failed to update cut piece.');
        }
    }, 'json').fail(function() { alert('Network error occurred.'); });
});

$('#allocateCutPieceForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/use_cut_piece.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            alert(res.message);
            location.reload();
        } else {
            alert(res.message || 'Failed to allocate cut piece.');
        }
    }, 'json').fail(function() { alert('Network error occurred.'); });
});

$('#scrapCutPieceForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/delete_cut_piece.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            alert(res.message);
            location.reload();
        } else {
            alert(res.message || 'Failed to scrap cut piece.');
        }
    }, 'json').fail(function() { alert('Network error occurred.'); });
});
</script>
</body>
</html>
