<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

// Ensure product_locations has capacity column (SQLite + MySQL compatible)
$capCheck = @$conn->query("SELECT capacity FROM product_locations LIMIT 1");
if (!$capCheck) {
    @$conn->query("ALTER TABLE product_locations ADD COLUMN capacity DOUBLE DEFAULT 0");
}

// Fetch product-wise rows per location (merging any legacy grid rows by product_id + location_code)
$productsByLocation = [];
$productLocationIndex = [];
$locProductsText = [];

$totalProductEntries = 0;
$totalCapacityAll = 0;
$totalQuantityAll = 0;
$fullOrOverCapCount = 0;

$plRes = $conn->query("
    SELECT UPPER(pl.location_code) AS loc,
           p.product_id,
           p.product_name,
           COALESCE(p.standard_size, '') AS standard_size,
           COALESCE(p.calculation_mode, '') AS calculation_mode,
           COALESCE(SUM(pl.quantity), 0) AS qty,
           COALESCE(MAX(pl.capacity), 0) AS capacity
    FROM product_locations pl
    INNER JOIN products p ON p.product_id = pl.product_id
    WHERE pl.location_code IS NOT NULL AND pl.location_code != ''
    GROUP BY UPPER(pl.location_code), p.product_id, p.product_name, p.standard_size, p.calculation_mode
    ORDER BY p.product_name ASC
");

if ($plRes) {
    while ($row = $plRes->fetch_assoc()) {
        $loc = $row['loc'];
        $qty = (float)$row['qty'];
        $cap = (float)$row['capacity'];
        $pName = trim((string)$row['product_name']);

        // Determine row status
        if ($qty <= 0 && $cap <= 0) {
            $rowStatus = 'empty';
        } elseif ($cap > 0 && $qty > $cap) {
            $rowStatus = 'over';
            $fullOrOverCapCount++;
        } elseif ($cap > 0 && $qty >= $cap) {
            $rowStatus = 'full';
            $fullOrOverCapCount++;
        } elseif ($qty <= 0) {
            $rowStatus = 'empty';
        } else {
            $rowStatus = 'available';
        }

        $item = [
            'product_id'       => (int)$row['product_id'],
            'product_name'     => $pName,
            'standard_size'    => $row['standard_size'],
            'calculation_mode' => $row['calculation_mode'],
            'qty'              => $qty,
            'capacity'         => $cap,
            'status'           => $rowStatus,
        ];

        $productsByLocation[$loc][] = $item;
        $locProductsText[$loc][] = strtolower($pName);

        $productLocationIndex[] = [
            'name' => $pName,
            'loc'  => $loc,
            'pid'  => (int)$row['product_id'],
            'qty'  => $qty,
            'cap'  => $cap,
        ];

        $totalProductEntries++;
        $totalCapacityAll += $cap;
        $totalQuantityAll += $qty;
    }
}

// Fetch all warehouse locations grouped by Row/Zone
$zones = [];
$allLocationCodes = [];
$totalLocations = 0;

$wlRes = $conn->query("SELECT * FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
if ($wlRes) {
    while ($wl = $wlRes->fetch_assoc()) {
        $lc = strtoupper(trim($wl['location_code']));
        $prods = $productsByLocation[$lc] ?? [];

        $locUsed = 0;
        $locCap = 0;
        $hasOver = false;
        $hasFull = false;

        foreach ($prods as $p) {
            $locUsed += $p['qty'];
            $locCap += $p['capacity'];
            if ($p['status'] === 'over') $hasOver = true;
            if ($p['status'] === 'full') $hasFull = true;
        }

        if ($locCap <= 0) {
            $locCap = (float)($wl['capacity'] ?? 0);
        }

        if ($locUsed <= 0) {
            $locStatus = 'empty';
        } elseif ($hasOver || ($locCap > 0 && $locUsed > $locCap)) {
            $locStatus = 'over';
        } elseif ($locCap > 0 && $locUsed >= $locCap) {
            $locStatus = 'full';
        } else {
            $locStatus = 'available';
        }

        $wl['products'] = $prods;
        $wl['total_used'] = $locUsed;
        $wl['total_capacity'] = $locCap;
        $wl['computed_status'] = $locStatus;

        $rowName = trim($wl['row_name'] ?: 'General Zone');
        $zones[$rowName][] = $wl;
        $allLocationCodes[] = $lc;
        $totalLocations++;
    }
}

// Fetch all products for the "Reassign Product to Location" dropdown
$allProductsDropdown = [];
$prodListRes = $conn->query("SELECT product_id, product_name, standard_size, COALESCE(location_code, '') AS location_code, COALESCE(quantity, 0) AS quantity FROM products ORDER BY product_name ASC");
if ($prodListRes) {
    while ($pr = $prodListRes->fetch_assoc()) {
        $allProductsDropdown[] = $pr;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .wl-page { padding-bottom: 48px; }

    /* Top KPI Grid */
    .wl-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 14px;
        margin-bottom: 20px;
    }
    @media (max-width: 1100px) { .wl-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 640px) { .wl-kpi-grid { grid-template-columns: repeat(2, 1fr); } }

    .wl-kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 15px 18px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .wl-kpi-card span {
        display: block;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: #64748b;
    }
    .wl-kpi-card strong {
        display: block;
        font-size: 24px;
        font-weight: 800;
        margin-top: 4px;
        color: #0f172a;
    }
    .wl-kpi-card.accent-blue strong { color: #1E5AA8; }
    .wl-kpi-card.accent-green strong { color: #059669; }
    .wl-kpi-card.accent-amber strong { color: #d97706; }
    .wl-kpi-card.accent-red strong { color: #dc2626; }

    /* Filter Bar */
    .wl-filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        background: #fff;
        padding: 14px 16px;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        margin-bottom: 18px;
        align-items: center;
    }
    .wl-filter-bar .search-input { flex: 1; min-width: 240px; }

    /* Zone Header */
    .zone-section { margin-bottom: 28px; }
    .zone-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 10px 16px;
        background: linear-gradient(135deg, #1E5AA8 0%, #2b6cb0 100%);
        color: #fff;
        border-radius: 10px;
        margin-bottom: 14px;
    }
    .zone-header h5 { margin: 0; font-size: 15px; font-weight: 700; color: #fff; display: flex; align-items: center; gap: 8px; }

    /* Product-Wise Location Cards Grid */
    .locations-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(490px, 1fr));
        gap: 18px;
    }
    @media (max-width: 640px) {
        .locations-card-grid { grid-template-columns: 1fr; }
    }

    .loc-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        display: flex;
        flex-direction: column;
    }

    .loc-card-header {
        padding: 14px 16px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        flex-wrap: wrap;
        justify-content: space-between;
        align-items: center;
        gap: 10px;
    }

    .loc-code-title {
        display: flex;
        align-items: center;
        gap: 10px;
    }
    .loc-code-pill {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        background: #0E1A30;
        color: #fff;
        font-size: 17px;
        font-weight: 800;
        padding: 5px 12px;
        border-radius: 8px;
        letter-spacing: 0.02em;
    }
    .loc-code-pill i { color: #F97316; font-size: 13px; }
    .loc-meta-sub { font-size: 12px; color: #64748b; }

    .loc-header-actions {
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .status-pill {
        font-size: 10.5px;
        font-weight: 700;
        padding: 4px 9px;
        border-radius: 999px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
    }
    .status-pill.available { background: #dbeafe; color: #1d4ed8; }
    .status-pill.full      { background: #fef3c7; color: #b45309; }
    .status-pill.over      { background: #fee2e2; color: #b91c1c; }
    .status-pill.empty     { background: #f1f5f9; color: #64748b; }

    /* Product-Wise Table (matching A1 -> Name | Capacity | Qunt) */
    .loc-table-wrap {
        max-height: 430px;
        overflow-y: auto;
    }
    .loc-prod-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }
    .loc-prod-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f1f5f9;
        color: #334155;
        font-size: 11.5px;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 9px 12px;
        border-bottom: 1px solid #cbd5e1;
    }
    .loc-prod-table tbody td {
        padding: 8px 12px;
        border-bottom: 1px solid #f1f5f9;
        vertical-align: middle;
        color: #0f172a;
    }
    .loc-prod-table tbody tr:hover {
        background: #f8fafc;
    }
    .loc-prod-table tbody tr.row-highlight {
        background: #eff6ff !important;
        outline: 2px solid #1E5AA8;
    }

    .prod-name-cell {
        font-weight: 600;
        color: #0f172a;
    }
    .prod-sub-tag {
        font-size: 11px;
        color: #64748b;
        font-weight: 400;
        display: block;
    }
    .num-cell {
        font-weight: 700;
        font-variant-numeric: tabular-nums;
        text-align: right;
    }
    .qty-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 6px;
        font-weight: 700;
        font-size: 12.5px;
    }
    .qty-badge.available { background: #ecfdf5; color: #047857; }
    .qty-badge.full      { background: #fef3c7; color: #b45309; }
    .qty-badge.over      { background: #fee2e2; color: #b91c1c; }
    .qty-badge.empty     { background: #f1f5f9; color: #64748b; }

    .mini-bar {
        height: 4px;
        background: #e2e8f0;
        border-radius: 99px;
        overflow: hidden;
        margin-top: 4px;
    }
    .mini-bar-fill { height: 100%; border-radius: 99px; background: #10b981; }
    .mini-bar-fill.full { background: #f59e0b; }
    .mini-bar-fill.over { background: #ef4444; }

    .loc-card-footer {
        padding: 10px 14px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
    }

    .btn-gradient {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: #fff;
        border: none;
        font-weight: 600;
        padding: 8px 18px;
        border-radius: 8px;
    }
    .btn-gradient:hover { color: #fff; opacity: 0.92; }
    .modal-header { background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; }
    .btn-close-white { filter: invert(1) grayscale(100%) brightness(200%); }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content wl-page">

    <!-- Page Header -->
    <div class="page-header">
        <div class="page-title">
            <h4>Warehouse Locations (Product-Wise)</h4>
            <h6>Manage each rack/location with per-product capacity &amp; live stock quantity</h6>
        </div>
        <div class="page-btn">
            <button type="button" class="btn btn-gradient" onclick="openAddLocationModal()">
                <i class="fas fa-plus me-1"></i> Add Location
            </button>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="wl-kpi-grid">
        <div class="wl-kpi-card"><span>Total Locations</span><strong><?= number_format($totalLocations) ?></strong></div>
        <div class="wl-kpi-card accent-blue"><span>Product Assignments</span><strong><?= number_format($totalProductEntries) ?></strong></div>
        <div class="wl-kpi-card accent-green"><span>Total Capacity</span><strong><?= number_format($totalCapacityAll) ?></strong></div>
        <div class="wl-kpi-card accent-amber"><span>Total Quantity</span><strong><?= number_format($totalQuantityAll) ?></strong></div>
        <div class="wl-kpi-card accent-red"><span>Full / Over Cap</span><strong><?= number_format($fullOrOverCapCount) ?></strong></div>
    </div>

    <!-- Filter Bar -->
    <div class="wl-filter-bar">
        <input type="text" id="wlSearchInput" class="form-control search-input" placeholder="Search by product name, location code (e.g. A1), or zone...">
        <select id="wlLocationFilter" class="form-select" style="max-width: 180px;">
            <option value="">All Locations</option>
            <?php foreach ($allLocationCodes as $locOpt): ?>
                <option value="<?= strtolower(htmlspecialchars($locOpt)) ?>"><?= htmlspecialchars($locOpt) ?></option>
            <?php endforeach; ?>
        </select>
        <select id="wlStatusFilter" class="form-select" style="max-width: 180px;">
            <option value="">All Statuses</option>
            <option value="available">Available</option>
            <option value="full">Full (100%)</option>
            <option value="over">Over Capacity</option>
            <option value="empty">Empty</option>
        </select>
        <button type="button" class="btn btn-outline-secondary" onclick="resetWlFilters()">
            <i class="fas fa-sync-alt"></i> Reset
        </button>
    </div>

    <div id="wlProductMatches" style="display:none; background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:10px 14px; margin-bottom:16px;"></div>

    <!-- Zone-wise Location Cards (Product-Wise Table inside each Location) -->
    <?php if (empty($zones)): ?>
        <div class="card p-5 text-center text-muted">
            <i class="fas fa-warehouse fa-3x mb-3 opacity-50"></i>
            <h5>No Warehouse Locations Found</h5>
            <p class="mb-3">Create your first warehouse location (e.g. A1, A2, B1) to start tracking product capacities.</p>
            <div>
                <button type="button" class="btn btn-gradient" onclick="openAddLocationModal()">+ Add Location</button>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($zones as $zoneName => $locList): ?>
            <div class="zone-section">
                <div class="zone-header">
                    <h5><i class="fas fa-warehouse"></i> <?= htmlspecialchars($zoneName) ?></h5>
                    <span class="badge bg-light text-dark"><?= count($locList) ?> Locations</span>
                </div>

                <div class="locations-card-grid">
                    <?php foreach ($locList as $loc):
                        $lc = htmlspecialchars($loc['location_code']);
                        $lcId = preg_replace('/[^a-zA-Z0-9_-]/', '_', $loc['location_code']);
                        $st = $loc['computed_status'];
                        $stLabel = ($st === 'over') ? 'OVER CAP' : (($st === 'full') ? 'FULL' : (($st === 'available') ? 'AVAILABLE' : 'EMPTY'));
                        $prods = $loc['products'];
                        $prodCount = count($prods);
                    ?>
                        <div class="loc-card"
                             id="loc-card-<?= htmlspecialchars($lcId) ?>"
                             data-code="<?= strtolower($lc) ?>"
                             data-zone="<?= strtolower(htmlspecialchars($zoneName)) ?>"
                             data-products="<?= htmlspecialchars(implode(' | ', $locProductsText[strtoupper($loc['location_code'])] ?? [])) ?>"
                             data-status="<?= $st ?>">

                            <!-- Location Header -->
                            <div class="loc-card-header">
                                <div class="loc-code-title">
                                    <span class="loc-code-pill">
                                        <i class="fas fa-map-marker-alt"></i> <?= $lc ?>
                                    </span>
                                    <div>
                                        <div class="fw-bold text-dark" style="font-size: 13px;"><?= $prodCount ?> Product<?= $prodCount === 1 ? '' : 's' ?></div>
                                        <div class="loc-meta-sub"><?= htmlspecialchars($loc['description'] ?: $zoneName) ?></div>
                                    </div>
                                </div>

                                <div class="loc-header-actions">
                                    <span class="status-pill <?= $st ?>"><?= $stLabel ?></span>
                                    <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2"
                                            title="Reassign Product to <?= $lc ?>"
                                            onclick="openAssignProductModal('<?= $lc ?>')">
                                        <i class="fas fa-exchange-alt"></i> Reassign
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-1 px-2"
                                            title="Delete Location"
                                            onclick="deleteLocation('<?= $lc ?>')">
                                        <i class="fas fa-trash" style="font-size: 11px;"></i>
                                    </button>
                                </div>
                            </div>

                            <!-- Product-Wise Table: Name | Capacity | Qunt -->
                            <div class="loc-table-wrap">
                                <?php if (empty($prods)): ?>
                                    <div class="text-center py-4 text-muted" style="font-size: 13px;">
                                        <i class="fas fa-box-open mb-2 d-block fa-lg opacity-50"></i>
                                        No products assigned to <strong><?= $lc ?></strong> yet.
                                    </div>
                                <?php else: ?>
                                    <table class="loc-prod-table">
                                        <thead>
                                            <tr>
                                                <th style="width: 48%;">Name</th>
                                                <th style="width: 20%; text-align: right;">Capacity</th>
                                                <th style="width: 20%; text-align: right;">Qunt</th>
                                                <th style="width: 12%; text-align: center;">Edit</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($prods as $p):
                                                $pCap = (float)$p['capacity'];
                                                $pQty = (float)$p['qty'];
                                                $pSt  = $p['status'];
                                                $pct  = $pCap > 0 ? min(100, round(($pQty / $pCap) * 100)) : 0;
                                            ?>
                                                <tr class="loc-prod-row"
                                                    data-prod-id="<?= (int)$p['product_id'] ?>"
                                                    data-prod-name="<?= strtolower(htmlspecialchars($p['product_name'])) ?>"
                                                    data-row-status="<?= $pSt ?>">
                                                    <td class="prod-name-cell">
                                                        <?= htmlspecialchars($p['product_name']) ?>
                                                        <?php if (!empty($p['standard_size'])): ?>
                                                            <span class="prod-sub-tag"><?= htmlspecialchars($p['standard_size']) ?></span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="num-cell">
                                                        <?= $pCap > 0 ? number_format($pCap, ($pCap == (int)$pCap ? 0 : 2)) : '<span class="text-muted">—</span>' ?>
                                                    </td>
                                                    <td class="num-cell">
                                                        <span class="qty-badge <?= $pSt ?>">
                                                            <?= number_format($pQty, ($pQty == (int)$pQty ? 0 : 2)) ?>
                                                        </span>
                                                        <?php if ($pCap > 0): ?>
                                                            <div class="mini-bar" title="<?= $pct ?>% of capacity">
                                                                <div class="mini-bar-fill <?= $pSt ?>" style="width: <?= $pct ?>%;"></div>
                                                            </div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <button type="button"
                                                                class="btn btn-sm btn-light border py-0 px-2"
                                                                title="Edit Capacity / Quantity"
                                                                onclick="openEditProductCapModal('<?= $lc ?>', <?= (int)$p['product_id'] ?>, '<?= htmlspecialchars(addslashes($p['product_name'])) ?>', <?= $pCap ?>, <?= $pQty ?>)">
                                                            <i class="fas fa-pen text-primary" style="font-size: 11px;"></i>
                                                        </button>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                <?php endif; ?>
                            </div>

                            <!-- Location Footer Totals -->
                            <div class="loc-card-footer">
                                <span>Total in <?= $lc ?></span>
                                <span>
                                    Capacity: <span class="text-primary"><?= number_format($loc['total_capacity']) ?></span>
                                    &nbsp;|&nbsp;
                                    Qunt: <span class="text-dark"><?= number_format($loc['total_used']) ?></span>
                                </span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

</div>
</div>
</div>

<!-- Modal: Add New Location (No Grids) -->
<div class="modal fade" id="addLocationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus-circle me-1"></i> Add New Warehouse Location</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="addLocationForm">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Location Code *</label>
                            <input type="text" name="location_code" class="form-control" required placeholder="e.g. A1, B2, E1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Row / Zone Area *</label>
                            <input type="text" name="row_name" class="form-control" required placeholder="e.g. Row A - Pipes">
                        </div>
                        <div class="col-md-12">
                            <label class="form-label fw-bold">Default Location Capacity</label>
                            <input type="number" name="capacity" class="form-control" value="500" min="0">
                            <small class="text-muted">Per-product capacities can be set individually once products are added.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Description / Notes</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Optional storage notes"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Create Location</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Edit Product Capacity & Quantity in Location -->
<div class="modal fade" id="editProdCapModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header">
                <h6 class="modal-title mb-0"><i class="fas fa-sliders-h me-1"></i> Edit Capacity &amp; Qty</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editProdCapForm">
                <div class="modal-body">
                    <input type="hidden" id="editCapLocCode">
                    <input type="hidden" id="editCapProdId">
                    <div class="mb-2">
                        <span class="badge bg-dark" id="editCapLocBadge">A1</span>
                        <div class="fw-bold mt-1" id="editCapProdName" style="font-size: 14px;"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1">Capacity</label>
                        <input type="number" step="0.01" min="0" id="editCapValue" class="form-control" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold mb-1">Quantity (Qunt)</label>
                        <input type="number" step="0.01" min="0" id="editQtyValue" class="form-control" required>
                    </div>
                </div>
                <div class="modal-footer justify-content-between">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeProductFromLocation()">
                        <i class="fas fa-trash"></i> Remove
                    </button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-sm btn-gradient">Save</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Reassign Product to Location -->
<div class="modal fade" id="assignProdModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius: 12px; overflow: hidden;">
            <div class="modal-header">
                <h6 class="modal-title mb-0"><i class="fas fa-exchange-alt me-1"></i> Reassign Product to <span id="assignLocLabel"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="assignProdForm">
                <div class="modal-body">
                    <input type="hidden" id="assignLocCode">
                    <div class="mb-3">
                        <label class="form-label small fw-bold mb-1">Select Product *</label>
                        <select id="assignProdSelect" class="form-select" required onchange="onReassignProdChange(this)">
                            <option value="">-- Choose Product --</option>
                            <?php foreach ($allProductsDropdown as $ap):
                                $curLoc = strtoupper(trim($ap['location_code']));
                                $curQty = (float)$ap['quantity'];
                                $locInfo = $curLoc ? " [Current: $curLoc | Qty: $curQty]" : " [Unassigned | Qty: $curQty]";
                            ?>
                                <option value="<?= (int)$ap['product_id'] ?>" data-qty="<?= $curQty ?>" data-loc="<?= htmlspecialchars($curLoc) ?>">
                                    <?= htmlspecialchars($ap['product_name']) ?><?= !empty($ap['standard_size']) ? ' (' . htmlspecialchars($ap['standard_size']) . ')' : '' ?><?= htmlspecialchars($locInfo) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Capacity *</label>
                            <input type="number" step="0.01" min="0" id="assignProdCap" class="form-control" value="50" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold mb-1">Quantity (Qunt)</label>
                            <input type="number" step="0.01" min="0" id="assignProdQty" class="form-control" value="0" required>
                        </div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="moveFromPrevLoc" checked>
                        <label class="form-check-label small fw-semibold" for="moveFromPrevLoc">
                            Move from previous location (clear old location assignment)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Reassign to Location</button>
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
const productLocationIndex = <?= json_encode($productLocationIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function escHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function applyWlFilters() {
    const q = $('#wlSearchInput').val().toLowerCase().trim();
    const locFilter = $('#wlLocationFilter').val().toLowerCase().trim();
    const stFilter = $('#wlStatusFilter').val().trim();

    $('.loc-prod-row').removeClass('row-highlight');

    $('.zone-section').each(function() {
        let visibleCards = 0;
        $(this).find('.loc-card').each(function() {
            const code = $(this).attr('data-code') || '';
            const zone = $(this).attr('data-zone') || '';
            const prods = $(this).attr('data-products') || '';
            const cardSt = $(this).attr('data-status') || '';

            const matchLoc = !locFilter || code === locFilter;
            const matchQ = !q || code.includes(q) || zone.includes(q) || prods.includes(q);

            // Filter rows inside card when searching by product or status
            let visibleRows = 0;
            $(this).find('.loc-prod-row').each(function() {
                const pName = $(this).attr('data-prod-name') || '';
                const rSt = $(this).attr('data-row-status') || '';
                const rowMatchQ = !q || code.includes(q) || zone.includes(q) || pName.includes(q);
                const rowMatchSt = !stFilter || rSt === stFilter;
                if (rowMatchQ && rowMatchSt) {
                    $(this).show();
                    if (q && pName.includes(q)) $(this).addClass('row-highlight');
                    visibleRows++;
                } else {
                    $(this).hide();
                }
            });

            const matchSt = !stFilter || cardSt === stFilter || visibleRows > 0;
            if (matchLoc && matchQ && matchSt) {
                $(this).show();
                visibleCards++;
            } else {
                $(this).hide();
            }
        });
        $(this).toggle(visibleCards > 0);
    });

    const matchBox = $('#wlProductMatches');
    if (q.length >= 2) {
        const matches = productLocationIndex.filter(it => it.name.toLowerCase().includes(q));
        if (matches.length > 0) {
            let totalAvail = 0;
            const rowsHtml = matches.slice(0, 25).map(m => {
                totalAvail += parseFloat(m.qty) || 0;
                return `<tr style="cursor:pointer;" onclick="jumpToProduct('${escHtml(m.loc)}', ${m.pid})">
                    <td class="fw-semibold">${escHtml(m.name)}</td>
                    <td><span class="badge bg-dark">${escHtml(m.loc)}</span></td>
                    <td class="text-end fw-bold text-primary">${m.qty}</td>
                    <td class="text-end text-muted">${m.cap > 0 ? m.cap : '—'}</td>
                </tr>`;
            }).join('');
            matchBox.html(`
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-primary" style="font-size:13px;">
                        <i class="fas fa-search me-1"></i> Product Stock Across Warehouse Locations (${matches.length} match${matches.length === 1 ? '' : 'es'})
                    </span>
                    <span class="badge bg-primary" style="font-size:12px;">Total Available: ${totalAvail}</span>
                </div>
                <div class="table-responsive" style="max-height:220px; overflow-y:auto;">
                    <table class="table table-sm table-hover bg-white mb-0 rounded" style="font-size:12.5px;">
                        <thead class="table-light">
                            <tr>
                                <th>Product Name</th>
                                <th>Warehouse Location</th>
                                <th class="text-end">Available Quantity</th>
                                <th class="text-end">Capacity</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <td colspan="2">Total</td>
                                <td class="text-end text-primary">${totalAvail}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            `).show();
        } else {
            matchBox.hide().empty();
        }
    } else {
        matchBox.hide().empty();
    }
}

$('#wlSearchInput').on('input', applyWlFilters);
$('#wlLocationFilter, #wlStatusFilter').on('change', applyWlFilters);

function resetWlFilters() {
    $('#wlSearchInput').val('');
    $('#wlLocationFilter').val('');
    $('#wlStatusFilter').val('');
    $('.loc-prod-row').show().removeClass('row-highlight');
    $('#wlProductMatches').hide().empty();
    $('.zone-section, .loc-card').show();
}

function jumpToProduct(locCode, pid) {
    const safeId = 'loc-card-' + locCode.replace(/[^a-zA-Z0-9_-]/g, '_');
    const card = document.getElementById(safeId);
    if (card) {
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        const row = card.querySelector(`.loc-prod-row[data-prod-id="${pid}"]`);
        if (row) {
            $('.loc-prod-row').removeClass('row-highlight');
            row.classList.add('row-highlight');
            row.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }
}

function openAddLocationModal() {
    $('#addLocationForm')[0].reset();
    $('#addLocationModal').modal('show');
}

$('#addLocationForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/save_location.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            location.reload();
        } else {
            alert(res.message || 'Error creating location');
        }
    }, 'json').fail(() => alert('Request failed.'));
});

function deleteLocation(code) {
    if (!confirm(`Delete location ${code}? (Only possible if no products are stored here)`)) return;
    $.post('/api/delete_location.php', { action: 'delete_location', location_code: code }, function(res) {
        if (res.status === 'success') {
            location.reload();
        } else {
            alert(res.message || 'Cannot delete location');
        }
    }, 'json').fail(() => alert('Request failed.'));
}

function openEditProductCapModal(locCode, pid, prodName, cap, qty) {
    $('#editCapLocCode').val(locCode);
    $('#editCapProdId').val(pid);
    $('#editCapLocBadge').text(locCode);
    $('#editCapProdName').text(prodName);
    $('#editCapValue').val(cap);
    $('#editQtyValue').val(qty);
    $('#editProdCapModal').modal('show');
}

$('#editProdCapForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/update_location.php', {
        action: 'update_product_capacity',
        location_code: $('#editCapLocCode').val(),
        product_id: $('#editCapProdId').val(),
        capacity: $('#editCapValue').val(),
        quantity: $('#editQtyValue').val()
    }, function(res) {
        if (res.status === 'success') {
            location.reload();
        } else {
            alert(res.message || 'Failed to update');
        }
    }, 'json').fail(() => alert('Request failed.'));
});

function removeProductFromLocation() {
    const loc = $('#editCapLocCode').val();
    const pid = $('#editCapProdId').val();
    if (!confirm(`Remove this product assignment from ${loc}?`)) return;
    $.post('/api/update_location.php', {
        action: 'remove_product',
        location_code: loc,
        product_id: pid
    }, function(res) {
        if (res.status === 'success') {
            location.reload();
        } else {
            alert(res.message || 'Failed to remove');
        }
    }, 'json').fail(() => alert('Request failed.'));
}

function openAssignProductModal(locCode) {
    $('#assignLocCode').val(locCode);
    $('#assignLocLabel').text(locCode);
    $('#assignProdForm')[0].reset();
    $('#assignLocCode').val(locCode);
    $('#assignProdModal').modal('show');
}

function onReassignProdChange(sel) {
    const opt = sel.options[sel.selectedIndex];
    if (!opt || !opt.value) return;
    const qty = parseFloat(opt.getAttribute('data-qty')) || 0;
    $('#assignProdQty').val(qty);
}

$('#assignProdForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/update_location.php', {
        action: 'assign_product',
        location_code: $('#assignLocCode').val(),
        product_id: $('#assignProdSelect').val(),
        capacity: $('#assignProdCap').val(),
        quantity: $('#assignProdQty').val(),
        move_from_previous: $('#moveFromPrevLoc').is(':checked') ? 1 : 0
    }, function(res) {
        if (res.status === 'success') {
            location.reload();
        } else {
            alert(res.message || 'Failed to assign product');
        }
    }, 'json').fail(() => alert('Request failed.'));
});
</script>
</body>
</html>
