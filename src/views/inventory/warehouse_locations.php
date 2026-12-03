<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

// Fetch all grids grouped by location_code with live product counts
$gridsByLocation = [];
$totalGrids = 0;
$occupiedGrids = 0;
$partialGrids = 0;
$emptyGrids = 0;

$gridProductCounts = [];
$gpcRes = $conn->query("SELECT UPPER(location_code) AS loc, UPPER(grid_code) AS grid, COUNT(DISTINCT product_id) AS prod_cnt, COALESCE(SUM(quantity), 0) AS used_qty FROM product_locations WHERE quantity > 0 GROUP BY UPPER(location_code), UPPER(grid_code)");
if ($gpcRes) {
    while ($gpc = $gpcRes->fetch_assoc()) {
        $gridProductCounts[$gpc['loc']][$gpc['grid']] = [
            'prod_cnt' => (int)$gpc['prod_cnt'],
            'used_qty' => (float)$gpc['used_qty']
        ];
    }
}

// Fetch product -> location & grid index for instant product search
$productLocationIndex = [];
$locProductsText = [];
$gridProductsText = [];
$gpIdxRes = $conn->query("
    SELECT UPPER(pl.location_code) AS loc, UPPER(COALESCE(pl.grid_code, '')) AS grid, p.product_name, pl.quantity
    FROM product_locations pl
    INNER JOIN products p ON p.product_id = pl.product_id
    WHERE pl.location_code IS NOT NULL AND pl.location_code != ''
    ORDER BY p.product_name ASC
");
if ($gpIdxRes) {
    while ($gp = $gpIdxRes->fetch_assoc()) {
        $locKey = $gp['loc'];
        $gridKey = $gp['grid'];
        $pName = trim((string)$gp['product_name']);
        $pQty = (float)$gp['quantity'];
        $productLocationIndex[] = [
            'name' => $pName,
            'loc' => $locKey,
            'grid' => $gridKey,
            'qty' => $pQty,
        ];
        $locProductsText[$locKey][] = strtolower($pName);
        if ($gridKey !== '') {
            $gridProductsText[$locKey][$gridKey][] = strtolower($pName);
        }
    }
}

$gRes = $conn->query("SELECT * FROM warehouse_grids ORDER BY location_code ASC, id ASC");
if ($gRes) {
    while ($g = $gRes->fetch_assoc()) {
        $lc = strtoupper($g['location_code']);
        $gc = strtoupper($g['grid_code']);
        $cap = max(1, (int)($g['capacity'] ?? 500));
        $used = isset($gridProductCounts[$lc][$gc]) ? $gridProductCounts[$lc][$gc]['used_qty'] : (float)$g['used_units'];
        $prodCnt = isset($gridProductCounts[$lc][$gc]) ? $gridProductCounts[$lc][$gc]['prod_cnt'] : 0;
        $status = ($used <= 0) ? 'empty' : (($used < $cap) ? 'partial' : 'occupied');

        $g['capacity'] = $cap;
        $g['used_units'] = $used;
        $g['status'] = $status;
        $g['prod_cnt'] = $prodCnt;
        $gridsByLocation[$lc][] = $g;

        $totalGrids++;
        if ($status === 'occupied') $occupiedGrids++;
        elseif ($status === 'partial') $partialGrids++;
        else $emptyGrids++;
    }
}

// Fetch all warehouse locations grouped by Row/Zone
$zones = [];
$totalLocations = 0;
$wlRes = $conn->query("SELECT * FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
if ($wlRes) {
    while ($wl = $wlRes->fetch_assoc()) {
        $lc = strtoupper($wl['location_code']);
        $locGrids = $gridsByLocation[$lc] ?? [];
        $locCap = 0;
        $locUsed = 0;
        $locProdTotal = 0;
        foreach ($locGrids as $lg) {
            $locCap += (int)$lg['capacity'];
            $locUsed += (float)$lg['used_units'];
            $locProdTotal += (int)$lg['prod_cnt'];
        }
        if ($locCap <= 0) $locCap = max(1, (int)($wl['capacity'] ?? 500));
        $locStatus = ($locUsed <= 0) ? 'empty' : (($locUsed < $locCap) ? 'partial' : 'occupied');

        $wl['grids'] = $locGrids;
        $wl['total_capacity'] = $locCap;
        $wl['total_used'] = $locUsed;
        $wl['computed_status'] = $locStatus;
        $wl['prod_cnt'] = $locProdTotal;

        $rowName = trim($wl['row_name'] ?: 'General Zone');
        $zones[$rowName][] = $wl;
        $totalLocations++;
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
        margin-bottom: 22px;
    }
    @media (max-width: 1100px) { .wl-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 640px) { .wl-kpi-grid { grid-template-columns: repeat(2, 1fr); } }

    .wl-kpi-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 18px;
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
    .wl-kpi-card.occupied strong { color: #059669; }
    .wl-kpi-card.partial strong  { color: #d97706; }
    .wl-kpi-card.empty strong    { color: #64748b; }
    .wl-kpi-card.grids strong    { color: #1E5AA8; }

    /* Filter Bar */
    .wl-filter-bar {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 14px 18px;
        margin-bottom: 24px;
        display: flex;
        align-items: center;
        gap: 12px;
        flex-wrap: wrap;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .wl-filter-bar .search-input { flex: 1; min-width: 240px; border-radius: 8px; }

    /* Zone Section */
    .zone-section {
        margin-bottom: 26px;
    }
    .zone-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 14px;
        padding-bottom: 8px;
        border-bottom: 2px solid #e2e8f0;
    }
    .zone-header h5 {
        margin: 0;
        font-size: 16px;
        font-weight: 700;
        color: #1E5AA8;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    /* Big Location Squares Grid */
    .locations-card-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(310px, 1fr));
        gap: 18px;
    }

    .loc-big-card {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
        transition: all 0.2s ease;
        cursor: pointer;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
    }
    .loc-big-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 24px rgba(30, 90, 168, 0.12);
        border-color: #93c5fd;
    }

    .loc-card-top {
        padding: 14px 18px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
    }
    .loc-code-badge {
        font-size: 18px;
        font-weight: 800;
        color: #1E5AA8;
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .status-pill {
        font-size: 11px;
        font-weight: 700;
        padding: 3px 9px;
        border-radius: 20px;
        text-transform: uppercase;
    }
    .status-pill.occupied { background: #dcfce7; color: #15803d; }
    .status-pill.partial  { background: #fef3c7; color: #b45309; }
    .status-pill.empty    { background: #f1f5f9; color: #64748b; }

    /* Mini 3x3 Preview Grid inside Big Card */
    .mini-grid-preview {
        padding: 16px 18px;
    }
    .mini-grid-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        margin-bottom: 8px;
        display: flex;
        justify-content: space-between;
    }
    .mini-squares {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 6px;
    }
    .mini-sq {
        border-radius: 6px;
        padding: 7px 4px;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        border: 1px solid transparent;
    }
    .mini-sq.empty    { background: #f8fafc; border-color: #e2e8f0; color: #64748b; }
    .mini-sq.partial  { background: #fef3c7; border-color: #fde68a; color: #92400e; }
    .mini-sq.occupied { background: #dcfce7; border-color: #86efac; color: #166534; }
    .mini-sq small { display: block; font-size: 9.5px; font-weight: 600; opacity: 0.85; }

    .loc-card-footer {
        padding: 12px 18px;
        border-top: 1px solid #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: space-between;
        font-size: 12px;
        color: #475569;
    }

    /* Interactive Grid Map Modal (3x3 Big Squares) */
    .modal-grid-board {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }
    @media (max-width: 768px) { .modal-grid-board { grid-template-columns: repeat(2, 1fr); } }

    .grid-tile {
        border-radius: 12px;
        padding: 14px;
        border: 2px solid #e2e8f0;
        background: #fff;
        cursor: pointer;
        transition: all 0.2s;
        position: relative;
    }
    .grid-tile:hover { transform: translateY(-2px); box-shadow: 0 6px 14px rgba(0,0,0,0.08); }
    .grid-tile.selected { border-color: #1E5AA8 !important; box-shadow: 0 0 0 3px rgba(30, 90, 168, 0.2); }
    .grid-tile.empty    { background: #ffffff; border-color: #e2e8f0; }
    .grid-tile.partial  { background: #fffbeb; border-color: #fcd34d; }
    .grid-tile.occupied { background: #ecfdf5; border-color: #6ee7b7; }

    .grid-tile-code { font-size: 16px; font-weight: 800; color: #0f172a; }
    .grid-tile-stats { font-size: 12px; font-weight: 600; color: #475569; margin: 4px 0 8px; }
    .grid-tile-bar { height: 6px; background: rgba(0,0,0,0.08); border-radius: 99px; overflow: hidden; margin-bottom: 6px; }
    .grid-tile-fill { height: 100%; background: #1E5AA8; border-radius: 99px; }
    .grid-tile.occupied .grid-tile-fill { background: #10b981; }
    .grid-tile.partial .grid-tile-fill  { background: #f59e0b; }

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
            <h4>Warehouse Locations & Grid Map</h4>
            <h6>Each location is divided into unique storage grids (e.g. A1-G1–A1-G9, A2-G1–A2-G9) with independent capacities & multi-product tracking</h6>
        </div>
        <div class="page-btn">
            <button type="button" class="btn btn-gradient" onclick="openAddLocationModal()">
                <i class="fas fa-plus me-1"></i> Add Location
            </button>
        </div>
    </div>

    <!-- KPI Row -->
    <div class="wl-kpi-grid">
        <div class="wl-kpi-card"><span>Total Locations</span><strong><?= $totalLocations ?></strong></div>
        <div class="wl-kpi-card grids"><span>Total Storage Grids</span><strong><?= $totalGrids ?></strong></div>
        <div class="wl-kpi-card occupied"><span>Occupied Grids</span><strong><?= $occupiedGrids ?></strong></div>
        <div class="wl-kpi-card partial"><span>Partial Grids</span><strong><?= $partialGrids ?></strong></div>
        <div class="wl-kpi-card empty"><span>Empty Grids</span><strong><?= $emptyGrids ?></strong></div>
    </div>

    <!-- Filter Bar -->
    <div class="wl-filter-bar">
        <input type="text" id="wlSearchInput" class="form-control search-input" placeholder="Search by product name, location code, grid, or zone...">
        <select id="wlStatusFilter" class="form-select" style="max-width: 200px;">
            <option value="">All Statuses</option>
            <option value="occupied">Occupied</option>
            <option value="partial">Partial</option>
            <option value="empty">Empty</option>
        </select>
        <button type="button" class="btn btn-outline-secondary" onclick="resetWlFilters()">
            <i class="fas fa-sync-alt"></i> Reset
        </button>
    </div>
    <div id="wlProductMatches" style="display:none; background:#eff6ff; border:1px solid #bfdbfe; border-radius:10px; padding:10px 14px; margin-bottom:16px;"></div>

    <!-- Zone-wise Location Cards -->
    <?php foreach ($zones as $zoneName => $locList): ?>
        <div class="zone-section">
            <div class="zone-header">
                <h5><i class="fas fa-warehouse"></i> <?= htmlspecialchars($zoneName) ?></h5>
                <span class="badge bg-light text-dark"><?= count($locList) ?> Locations</span>
            </div>

            <div class="locations-card-grid">
                <?php foreach ($locList as $loc): 
                    $lc = htmlspecialchars($loc['location_code']);
                    $st = $loc['computed_status'];
                    $pct = $loc['total_capacity'] > 0 ? min(100, round(($loc['total_used'] / $loc['total_capacity']) * 100)) : 0;
                ?>
                    <div class="loc-big-card"
                         data-code="<?= strtolower($lc) ?>"
                         data-zone="<?= strtolower(htmlspecialchars($zoneName)) ?>"
                         data-desc="<?= strtolower(htmlspecialchars($loc['description'] ?? '')) ?>"
                         data-products="<?= htmlspecialchars(implode(' | ', $locProductsText[strtoupper($loc['location_code'])] ?? [])) ?>"
                         data-status="<?= $st ?>"
                         onclick="openGridMapModal('<?= $lc ?>')">
                        <div>
                            <div class="loc-card-top">
                                <div class="loc-code-badge">
                                    <i class="fas fa-map-marker-alt text-danger"></i> <?= $lc ?>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <span class="status-pill <?= $st ?>"><?= strtoupper($st) ?></span>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1"
                                            title="Delete Location"
                                            onclick="event.stopPropagation(); deleteLocation('<?= $lc ?>')">
                                        <i class="fas fa-trash" style="font-size: 11px;"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mini-grid-preview">
                                <div class="mini-grid-label">
                                    <span>Storage Grids (<?= count($loc['grids']) ?>)</span>
                                    <span><?= number_format($loc['total_used']) ?> / <?= number_format($loc['total_capacity']) ?> (<?= $pct ?>%)</span>
                                </div>
                                <div class="mini-squares">
                                    <?php foreach ($loc['grids'] as $g):
                                        $gcUp = strtoupper($g['grid_code']);
                                        $lcUp = strtoupper($loc['location_code']);
                                        $gProds = implode(' | ', $gridProductsText[$lcUp][$gcUp] ?? []);
                                    ?>
                                        <div class="mini-sq <?= $g['status'] ?>" data-grid-code="<?= strtolower(htmlspecialchars($g['grid_code'])) ?>" data-products="<?= htmlspecialchars($gProds) ?>" title="<?= htmlspecialchars($g['grid_code']) ?>: <?= $g['used_units'] ?>/<?= $g['capacity'] ?>">
                                            <?= htmlspecialchars($g['grid_code']) ?>
                                            <small><?= (float)$g['used_units'] ?>/<?= (int)$g['capacity'] ?></small>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <div class="loc-card-footer">
                            <span><?= htmlspecialchars($loc['description'] ?: 'Click to inspect grids & products') ?></span>
                            <span style="font-weight: 700; color: #1E5AA8;">Open Map →</span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>

</div>
</div>
</div>

<!-- Modal: Interactive Grid Map & Inspector -->
<div class="modal fade" id="gridMapModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content" style="border-radius: 14px; overflow: hidden;">
            <div class="modal-header">
                <div>
                    <h5 class="modal-title" id="gridMapTitle"><i class="fas fa-th me-2"></i> Location Grid Map</h5>
                    <small id="gridMapSub" style="opacity: 0.9;"></small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" style="background: #f8fafc; padding: 22px;">
                <div class="row g-4">
                    <!-- Left: Visual Grids -->
                    <div class="col-lg-7">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-primary mb-0">Select a Grid Square to View / Edit</h6>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold" onclick="showAddGridForm()">
                                <i class="fas fa-plus me-1"></i> Add Grid
                            </button>
                        </div>

                        <!-- Inline Add Grid Form (hidden by default) -->
                        <div id="addGridInlineBox" class="card p-3 mb-3 border-primary" style="display:none;">
                            <div class="row g-2 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Grid Code</label>
                                    <input type="text" id="newGridCode" class="form-control form-control-sm" placeholder="e.g. AG10">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label small fw-bold mb-1">Capacity</label>
                                    <input type="number" id="newGridCap" class="form-control form-control-sm" value="500" min="1">
                                </div>
                                <div class="col-md-4 d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-primary flex-fill" onclick="submitNewGrid()">Save</button>
                                    <button type="button" class="btn btn-sm btn-light" onclick="$('#addGridInlineBox').hide()">Cancel</button>
                                </div>
                            </div>
                        </div>

                        <div class="modal-grid-board" id="modalGridBoard"></div>
                    </div>

                    <!-- Right: Selected Grid Inspector -->
                    <div class="col-lg-5">
                        <div class="card border-0 shadow-sm p-3" style="border-radius: 12px;">
                            <div id="gridInspectorEmpty" class="text-center py-5 text-muted">
                                <i class="fas fa-mouse-pointer fa-2x mb-2"></i>
                                <div>Click any grid square on the left to view products & edit capacity.</div>
                            </div>
                            <div id="gridInspectorPanel" style="display:none;">
                                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                                    <div>
                                        <h5 class="fw-bold mb-0 text-primary" id="inspGridTitle">Grid AG1</h5>
                                        <small class="text-muted" id="inspGridStats">0 / 500 used</small>
                                    </div>
                                    <span class="status-pill" id="inspGridStatus">EMPTY</span>
                                </div>

                                <!-- Edit Grid Capacity -->
                                <div class="bg-light p-3 rounded mb-3">
                                    <div class="row g-2 align-items-end">
                                        <div class="col-6">
                                            <label class="form-label small fw-bold mb-1">Grid Capacity</label>
                                            <input type="number" id="inspGridCap" class="form-control form-control-sm" min="1">
                                        </div>
                                        <div class="col-6 d-flex gap-1">
                                            <button type="button" class="btn btn-sm btn-primary flex-fill" onclick="saveGridCapacity()">Update Cap</button>
                                            <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Empty Grid" onclick="deleteSelectedGrid()">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <h6 class="fw-bold small text-uppercase text-muted mb-2">Products Stored in This Grid</h6>
                                <div id="inspGridProducts" style="max-height: 280px; overflow-y: auto;"></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add New Location -->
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
                            <input type="text" name="location_code" class="form-control" required placeholder="e.g. E1">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Row / Zone Area *</label>
                            <input type="text" name="row_name" class="form-control" required placeholder="e.g. Row E - Sheets">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Number of Grids</label>
                            <input type="number" name="grid_count" class="form-control" value="9" min="1" max="36" required>
                            <small class="text-muted">e.g. 9 grids (EG1–EG9)</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Capacity per Grid</label>
                            <input type="number" name="capacity" class="form-control" value="500" min="1" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-bold">Description / Notes</label>
                            <textarea name="description" class="form-control" rows="2" placeholder="Optional storage notes"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-gradient">Create Location & Grids</button>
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
let activeLocationData = null;
let activeGridCode = null;
const productLocationIndex = <?= json_encode($productLocationIndex, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

function escHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

// Filters (supports product name, location code, grid code, zone, description)
$('#wlSearchInput, #wlStatusFilter').on('input change', function() {
    const q = $('#wlSearchInput').val().toLowerCase().trim();
    const st = $('#wlStatusFilter').val().trim();

    $('.mini-sq').css({ 'box-shadow': '', 'transform': '' });

    $('.zone-section').each(function() {
        let visible = 0;
        $(this).find('.loc-big-card').each(function() {
            const code = $(this).attr('data-code') || '';
            const zone = $(this).attr('data-zone') || '';
            const desc = $(this).attr('data-desc') || '';
            const prods = $(this).attr('data-products') || '';
            const cardSt = $(this).attr('data-status') || '';

            let gridMatch = false;
            if (q) {
                $(this).find('.mini-sq').each(function() {
                    const gc = $(this).attr('data-grid-code') || '';
                    const gp = $(this).attr('data-products') || '';
                    if (gc.includes(q) || gp.includes(q)) {
                        gridMatch = true;
                        $(this).css({ 'box-shadow': '0 0 0 2.5px #1E5AA8', 'transform': 'scale(1.04)' });
                    }
                });
            }

            const matchQ = !q || code.includes(q) || zone.includes(q) || desc.includes(q) || prods.includes(q) || gridMatch;
            const matchSt = !st || cardSt === st;

            if (matchQ && matchSt) {
                $(this).show();
                visible++;
            } else {
                $(this).hide();
            }
        });
        $(this).toggle(visible > 0);
    });

    const matchBox = $('#wlProductMatches');
    if (q.length >= 2) {
        const matches = productLocationIndex.filter(it => it.name.toLowerCase().includes(q)).slice(0, 12);
        if (matches.length > 0) {
            const pills = matches.map(m =>
                `<button type="button" class="btn btn-sm btn-light border text-start" style="font-size:12px;" onclick="openGridMapModal('${escHtml(m.loc)}')">
                    <strong>${escHtml(m.name)}</strong> &rarr; <span class="text-primary fw-bold">${escHtml(m.loc)}${m.grid ? ' &middot; ' + escHtml(m.grid) : ''}</span>
                    <span class="text-muted">(${m.qty} pcs)</span>
                </button>`
            ).join('');
            matchBox.html(`<div class="d-flex flex-wrap align-items-center gap-2"><span class="fw-bold text-primary" style="font-size:12px;"><i class="fas fa-search me-1"></i> Product Matches:</span>${pills}</div>`).show();
        } else {
            matchBox.hide().empty();
        }
    } else {
        matchBox.hide().empty();
    }
});

function resetWlFilters() {
    $('#wlSearchInput').val('');
    $('#wlStatusFilter').val('');
    $('.mini-sq').css({ 'box-shadow': '', 'transform': '' });
    $('#wlProductMatches').hide().empty();
    $('.zone-section, .loc-big-card').show();
}

function openAddLocationModal() {
    $('#addLocationForm')[0].reset();
    $('#addLocationModal').modal('show');
}

$('#addLocationForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/save_location.php', $(this).serialize(), function(res) {
        if (res.status === 'success') {
            alert('✓ ' + res.message);
            location.reload();
        } else {
            alert(res.message || 'Failed to add location.');
        }
    }, 'json');
});

function deleteLocation(code) {
    if (!confirm(`Delete location ${code} and all its grids?`)) return;
    $.post('/api/delete_location.php', { action: 'delete_location', location_code: code }, function(res) {
        if (res.status === 'success') {
            location.reload();
        } else {
            alert(res.message || 'Cannot delete location.');
        }
    }, 'json');
}

function openGridMapModal(locCode, selectGrid = null) {
    $('#addGridInlineBox').hide();
    fetch('/api/get_locations.php?code=' + encodeURIComponent(locCode))
        .then(r => r.json())
        .then(res => {
            if (res.status !== 'success') {
                alert(res.message || 'Failed to load location.');
                return;
            }
            activeLocationData = res.data;
            $('#gridMapTitle').html(`<i class="fas fa-th me-2"></i> Location ${escHtml(activeLocationData.location_code)} — Grid Map`);
            $('#gridMapSub').text(`${activeLocationData.row_name || ''} · Total Used: ${activeLocationData.used_units} / ${activeLocationData.capacity}`);

            renderModalGrids(selectGrid);
            $('#gridMapModal').modal('show');
        });
}

function renderModalGrids(selectGrid = null) {
    const grids = activeLocationData.grids || [];
    const board = document.getElementById('modalGridBoard');

    if (grids.length === 0) {
        board.innerHTML = '<div class="col-12 text-muted text-center py-4">No grids found. Click "+ Add Grid" to create one.</div>';
        $('#gridInspectorEmpty').show();
        $('#gridInspectorPanel').hide();
        return;
    }

    board.innerHTML = grids.map(g => {
        const pct = g.capacity > 0 ? Math.min(100, Math.round((g.used_units / g.capacity) * 100)) : 0;
        const prodCount = (g.products || []).length;
        const isSel = (selectGrid && g.grid_code === selectGrid) ? 'selected' : '';
        return `
            <div class="grid-tile ${g.status} ${isSel}" id="gridTile-${escHtml(g.grid_code)}" onclick="selectGridTile('${escHtml(g.grid_code)}')">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="grid-tile-code">${escHtml(g.grid_code)}</span>
                    <span class="status-pill ${g.status}" style="font-size:10px;">${g.status.toUpperCase()}</span>
                </div>
                <div class="grid-tile-stats">${g.used_units} / ${g.capacity} (${pct}%)</div>
                <div class="grid-tile-bar"><div class="grid-tile-fill" style="width:${pct}%;"></div></div>
                <div class="text-muted" style="font-size:11px;">
                    <i class="fas fa-box me-1"></i> ${prodCount} product${prodCount === 1 ? '' : 's'}
                </div>
            </div>
        `;
    }).join('');

    const targetGrid = selectGrid || grids[0].grid_code;
    selectGridTile(targetGrid);
}

function selectGridTile(gridCode) {
    activeGridCode = gridCode;
    document.querySelectorAll('.grid-tile').forEach(el => el.classList.remove('selected'));
    const tile = document.getElementById('gridTile-' + gridCode);
    if (tile) tile.classList.add('selected');

    const grid = (activeLocationData.grids || []).find(g => g.grid_code === gridCode);
    if (!grid) return;

    $('#gridInspectorEmpty').hide();
    $('#gridInspectorPanel').show();

    $('#inspGridTitle').text(`${activeLocationData.location_code} · Grid ${grid.grid_code}`);
    const avail = Math.max(0, grid.capacity - grid.used_units);
    $('#inspGridStats').text(`Used: ${grid.used_units} · Capacity: ${grid.capacity} · Available: ${avail}`);
    $('#inspGridStatus').attr('class', 'status-pill ' + grid.status).text(grid.status.toUpperCase());
    $('#inspGridCap').val(grid.capacity);

    const prods = grid.products || [];
    const prodBox = document.getElementById('inspGridProducts');
    if (prods.length === 0) {
        prodBox.innerHTML = '<div class="text-muted small py-3 text-center bg-light rounded">This grid is currently empty.</div>';
    } else {
        prodBox.innerHTML = prods.map(p => `
            <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                <div>
                    <div class="fw-semibold" style="font-size:13px; color:#1E5AA8;">${escHtml(p.product_name)}</div>
                    <small class="text-muted">${escHtml(p.calculation_mode || 'Standard')}${p.size ? ' · ' + escHtml(p.size) : ''}</small>
                </div>
                <span class="badge bg-primary">${p.qty}</span>
            </div>
        `).join('');
    }
}

function showAddGridForm() {
    if (!activeLocationData) return;
    const prefix = activeLocationData.location_code.charAt(0) + 'G';
    const nextNum = (activeLocationData.grids || []).length + 1;
    $('#newGridCode').val(prefix + nextNum);
    $('#newGridCap').val(500);
    $('#addGridInlineBox').show();
}

function submitNewGrid() {
    const code = $('#newGridCode').val().trim().toUpperCase();
    const cap = parseInt($('#newGridCap').val(), 10) || 500;
    if (!code) { alert('Enter Grid Code.'); return; }

    $.post('/api/save_location.php', {
        action: 'add_grid',
        location_code: activeLocationData.location_code,
        grid_code: code,
        capacity: cap
    }, function(res) {
        if (res.status === 'success') {
            openGridMapModal(activeLocationData.location_code, code);
        } else {
            alert(res.message || 'Failed to add grid.');
        }
    }, 'json');
}

function saveGridCapacity() {
    const cap = parseInt($('#inspGridCap').val(), 10) || 500;
    $.post('/api/update_location.php', {
        action: 'update_grid',
        location_code: activeLocationData.location_code,
        grid_code: activeGridCode,
        capacity: cap
    }, function(res) {
        if (res.status === 'success') {
            openGridMapModal(activeLocationData.location_code, activeGridCode);
        } else {
            alert(res.message || 'Failed to update grid.');
        }
    }, 'json');
}

function deleteSelectedGrid() {
    if (!confirm(`Delete Grid ${activeGridCode} from ${activeLocationData.location_code}?`)) return;
    $.post('/api/delete_location.php', {
        action: 'delete_grid',
        location_code: activeLocationData.location_code,
        grid_code: activeGridCode
    }, function(res) {
        if (res.status === 'success') {
            openGridMapModal(activeLocationData.location_code);
        } else {
            alert(res.message || 'Cannot delete grid.');
        }
    }, 'json');
}
</script>
</body>
</html>
