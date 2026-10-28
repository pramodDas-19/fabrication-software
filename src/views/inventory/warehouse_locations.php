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
<style>
    .warehouse-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .warehouse-section {
        background: #f8f9fa;
        border-radius: 12px;
        border: 2px solid #e9ecef;
        overflow: hidden;
        min-width: 0;
    }

    .warehouse-section-header {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
        padding: 16px 20px;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .warehouse-section-header h3 {
        font-size: 16px;
        font-weight: 700;
        margin: 0;
    }

    .warehouse-section-body {
        padding: 20px;
    }

    .location-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    /* Odd one out (e.g. a row of 3) drops to its own line below the pair,
       spanning both columns instead of leaving a gap next to it. */
    .location-cell:last-child:nth-child(odd) {
        grid-column: 1 / -1;
    }

    .location-cell {
        background: white;
        border: 2px solid #dee2e6;
        border-radius: 8px;
        padding: 34px 16px 16px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
        min-width: 0;
    }

    .location-cell:hover {
        border-color: #5dade2;
        background: #ebf5fb;
        transform: translateY(-2px);
        box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    }

    .location-cell.occupied {
        background: #d4efdf;
        border-color: #27ae60;
    }

    .location-cell.partial {
        background: #fcf3cf;
        border-color: #f39c12;
    }

    .location-cell.empty {
        background: #ffffff;
        border-color: #dee2e6;
    }

    .location-code {
        font-size: 18px;
        font-weight: 700;
        color: #1a5276;
        margin-bottom: 4px;
    }

    .location-status {
        font-size: 11px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        margin-bottom: 8px;
    }

    .location-cell.occupied .location-status {
        color: #27ae60;
    }

    .location-cell.partial .location-status {
        color: #f39c12;
    }

    .location-cell.empty .location-status {
        color: #95a5a6;
    }

    .location-items {
        font-size: 12px;
        color: #666;
        overflow-wrap: break-word;
        word-break: break-word;
    }

    .location-actions {
        position: absolute;
        top: 6px;
        right: 6px;
        display: none;
        gap: 4px;
        opacity: 0;
        transform: translateY(-4px);
        transition: opacity 0.15s ease, transform 0.15s ease;
    }

    .location-cell:hover .location-actions {
        display: flex;
        opacity: 1;
        transform: translateY(0);
    }

    .location-action-btn {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        border: none;
        background: #ffffff;
        color: #6c757d;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        line-height: 1;
        box-shadow: 0 2px 6px rgba(0,0,0,0.18);
        transition: all 0.15s ease;
    }

    .location-action-btn:hover {
        transform: translateY(-1px) scale(1.08);
        box-shadow: 0 3px 8px rgba(0,0,0,0.25);
    }

    .location-action-btn.edit:hover {
        background: #1E5AA8;
        color: #fff;
    }

    .location-action-btn.delete:hover {
        background: #e74c3c;
        color: #fff;
    }

    .legend {
        display: flex;
        gap: 20px;
        margin-top: 20px;
        padding: 16px;
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 13px;
        font-weight: 600;
    }

    .legend-color {
        width: 16px;
        height: 16px;
        border-radius: 4px;
        border: 2px solid;
    }

    .legend-color.occupied {
        background: #d4efdf;
        border-color: #27ae60;
    }

    .legend-color.partial {
        background: #fcf3cf;
        border-color: #f39c12;
    }

    .legend-color.empty {
        background: #ffffff;
        border-color: #dee2e6;
    }

    .modal-header {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
    }

    .modal-title {
        color: white;
    }

    .close {
        color: white;
    }

    .stats-card {
        background: white;
        border-radius: 8px;
        padding: 16px;
        border: 1px solid #e9ecef;
        text-align: center;
    }

    .stats-value {
        font-size: 24px;
        font-weight: 700;
        color: #1E5AA8;
    }

    .stats-label {
        font-size: 12px;
        color: #666;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    @media (max-width: 768px) {
        .warehouse-grid {
            grid-template-columns: 1fr;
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
<div class="page-header">
    <div class="page-title">
        <h4>Warehouse Locations</h4>
        <h6>Manage storage locations and track inventory placement</h6>
    </div>
    <div class="page-btn">
        <button class="btn btn-added" data-bs-toggle="modal" data-bs-target="#addLocationModal">
            <img src="<?= $assets_path ?>img/icons/plus.svg" alt="img" class="me-1">Add Location
        </button>
    </div>
</div>

<?php
$allLocsQuery = $conn->query("SELECT * FROM warehouse_locations ORDER BY row_name ASC, location_code ASC");
$locationsByRow = [];
$totalCount = 0;
$occupiedCount = 0;
$partialCount = 0;
$emptyCount = 0;

if ($allLocsQuery) {
    while ($loc = $allLocsQuery->fetch_assoc()) {
        $totalCount++;
        $st = strtolower($loc['status'] ?? 'empty');
        if ($st === 'occupied') $occupiedCount++;
        elseif ($st === 'partial') $partialCount++;
        else $emptyCount++;

        $rowName = $loc['row_name'] ?: 'General Yard';
        $locationsByRow[$rowName][] = $loc;
    }
}
?>

<!-- Statistics -->
<div class="row" style="margin-bottom: 20px;">
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value"><?= $totalCount ?></div>
            <div class="stats-label">Total Locations</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value" style="color: #27ae60;"><?= $occupiedCount ?></div>
            <div class="stats-label">Occupied</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value" style="color: #f39c12;"><?= $partialCount ?></div>
            <div class="stats-label">Partial</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value" style="color: #95a5a6;"><?= $emptyCount ?></div>
            <div class="stats-label">Empty</div>
        </div>
    </div>
</div>

<!-- Search & Filter Bar -->
<div class="card mb-4" style="border-radius: 12px; border: 1px solid #e2e8f0; box-shadow: 0 2px 8px rgba(0,0,0,0.02);">
    <div class="card-body p-3">
        <div class="row g-2 align-items-center">
            <div class="col-md-5 col-12">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0" style="border-color: #cbd5e1;">
                        <i class="fas fa-search text-muted"></i>
                    </span>
                    <input type="text" id="locSearchInput" class="form-control border-start-0" placeholder="Search by location code, row, description..." style="border-color: #cbd5e1; font-size: 13px;">
                </div>
            </div>
            <div class="col-md-3 col-6">
                <select id="locStatusFilter" class="form-select" style="border-color: #cbd5e1; font-size: 13px;">
                    <option value="all">All Statuses (<?= $totalCount ?>)</option>
                    <option value="occupied">Occupied (<?= $occupiedCount ?>)</option>
                    <option value="partial">Partial (<?= $partialCount ?>)</option>
                    <option value="empty">Empty (<?= $emptyCount ?>)</option>
                </select>
            </div>
            <div class="col-md-4 col-6 text-end">
                <span class="text-muted" style="font-size: 13px;">Showing <strong id="locVisibleCount"><?= $totalCount ?></strong> locations</span>
            </div>
        </div>
    </div>
</div>

<!-- Warehouse Locations List / Table View -->
<div class="card" style="border-radius: 12px; border: 1px solid #e2e8f0; overflow: hidden; box-shadow: 0 3px 12px rgba(30,90,168,0.03);">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="locationsListTable" style="font-size: 13px;">
            <thead style="background: #ebf5fb; border-bottom: 2px solid #5dade2; color: #1a5276; font-size: 11px; font-weight: 700; text-transform: uppercase;">
                <tr>
                    <th style="width: 50px; padding: 14px 16px;">#</th>
                    <th style="min-width: 130px;">Location Code</th>
                    <th style="min-width: 170px;">Row / Zone Area</th>
                    <th>Description & Notes</th>
                    <th style="width: 110px; text-align: right;">Capacity</th>
                    <th style="width: 110px; text-align: right;">Used</th>
                    <th style="width: 110px; text-align: right;">Available</th>
                    <th style="width: 130px;">Occupancy</th>
                    <th style="width: 110px; text-align: center;">Status</th>
                    <th style="width: 120px; text-align: end; padding-right: 16px;">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php 
                $locIndex = 1;
                if (!empty($locationsByRow)):
                    foreach ($locationsByRow as $rowName => $locList):
                        foreach ($locList as $locItem):
                            $lCode = htmlspecialchars($locItem['location_code']);
                            $lStatus = strtolower($locItem['status'] ?? 'empty');
                            $cap = (int)($locItem['capacity'] ?? 0);
                            $used = (int)($locItem['used_units'] ?? 0);
                            $avail = max(0, $cap - $used);
                            $pct = ($cap > 0) ? min(100, round(($used / $cap) * 100)) : 0;
                            $lDesc = htmlspecialchars($locItem['description'] ?: 'Standard storage coordinate');
                            $statusBadgeClass = ($lStatus === 'occupied') ? 'bg-success' : (($lStatus === 'partial') ? 'bg-warning text-dark' : 'bg-secondary');
                            $barColor = ($lStatus === 'occupied') ? '#10b981' : (($lStatus === 'partial') ? '#f59e0b' : '#94a3b8');
                ?>
                    <tr class="loc-row" 
                        data-code="<?= strtolower($lCode) ?>" 
                        data-row="<?= strtolower(htmlspecialchars($rowName)) ?>" 
                        data-desc="<?= strtolower($lDesc) ?>" 
                        data-status="<?= $lStatus ?>">
                        <td style="padding: 14px 16px; color: #64748b;"><?= $locIndex++ ?></td>
                        <td>
                            <a href="javascript:void(0);" onclick="viewLocationDetails('<?= $lCode ?>')" style="font-weight: 700; color: #1E5AA8; font-size: 14px; text-decoration: none;">
                                <i class="fas fa-map-marker-alt me-1 text-danger"></i> <?= $lCode ?>
                            </a>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($rowName) ?></strong>
                        </td>
                        <td style="color: #475569;">
                            <?= $lDesc ?>
                        </td>
                        <td style="text-align: right; font-weight: 600; color: #1e293b;"><?= $cap ?></td>
                        <td style="text-align: right; font-weight: 600; color: #0284c7;"><?= $used ?></td>
                        <td style="text-align: right; font-weight: 600; color: #16a34a;"><?= $avail ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 6px; background: #e2e8f0; border-radius: 4px;">
                                    <div class="progress-bar" style="width: <?= $pct ?>%; background: <?= $barColor ?>;"></div>
                                </div>
                                <span style="font-size: 11px; font-weight: 600; color: #64748b; min-width: 30px; text-align: right;"><?= $pct ?>%</span>
                            </div>
                        </td>
                        <td style="text-align: center;">
                            <span class="badge <?= $statusBadgeClass ?>" style="padding: 5px 10px; font-size: 11px; text-transform: uppercase; font-weight: 700;">
                                <?= ucfirst($lStatus) ?>
                            </span>
                        </td>
                        <td style="text-align: end; padding-right: 16px;">
                            <div class="btn-group" role="group">
                                <button type="button" class="btn btn-sm btn-outline-primary" title="View Stored Products" onclick="viewLocationDetails('<?= $lCode ?>')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info" title="Edit Location" onclick="editLocation('<?= $lCode ?>')">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-danger" title="Delete Location" onclick="deleteLocation('<?= $lCode ?>')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                <?php 
                        endforeach;
                    endforeach;
                else: 
                ?>
                    <tr>
                        <td colspan="10" class="text-center py-5 text-muted">
                            <i class="fas fa-warehouse fa-3x mb-3 text-secondary" style="opacity: 0.3;"></i>
                            <h5>No warehouse locations configured yet.</h5>
                            <p>Click 'Add Location' above to create your first coordinate.</p>
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('locSearchInput');
    const statusFilter = document.getElementById('locStatusFilter');
    const countEl = document.getElementById('locVisibleCount');

    function filterLocations() {
        const query = (searchInput.value || '').toLowerCase().trim();
        const selectedStatus = (statusFilter.value || 'all').toLowerCase();
        let visible = 0;

        document.querySelectorAll('.loc-row').forEach(row => {
            const code = row.dataset.code || '';
            const rowName = row.dataset.row || '';
            const desc = row.dataset.desc || '';
            const status = row.dataset.status || '';

            const matchesQuery = !query || code.includes(query) || rowName.includes(query) || desc.includes(query);
            const matchesStatus = (selectedStatus === 'all') || (status === selectedStatus);

            if (matchesQuery && matchesStatus) {
                row.style.display = '';
                visible++;
            } else {
                row.style.display = 'none';
            }
        });

        if (countEl) countEl.textContent = visible;
    }

    if (searchInput) searchInput.addEventListener('input', filterLocations);
    if (statusFilter) statusFilter.addEventListener('change', filterLocations);
});
</script>

</div>
</div>
</div>

<!-- Add Location Modal -->
<div class="modal fade" id="addLocationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add New Location</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="addLocationForm">
                    <div class="form-group">
                        <label>Row <span class="text-danger">*</span></label>
                        <select name="row_name" class="form-control" required>
                            <option value="">Select Row</option>
                            <option value="Row A - Steel Pipes">Row A - Steel Pipes</option>
                            <option value="Row B - Fasteners">Row B - Fasteners</option>
                            <option value="Row C - Plates/Sheets">Row C - Plates/Sheets</option>
                            <option value="Row D - Angles & Channels">Row D - Angles &amp; Channels</option>
                        </select>
                    </div>
                    <div class="form-group mt-3">
                        <label>Location Code <span class="text-danger">*</span></label>
                        <input type="text" name="location_code" class="form-control" required placeholder="e.g., A9, B7">
                    </div>
                    <div class="form-group mt-3">
                        <label>Description</label>
                        <textarea name="description" class="form-control" rows="2" placeholder="e.g., Near loading dock, Corner location"></textarea>
                    </div>
                    <div class="form-group mt-3">
                        <label>Capacity (units)</label>
                        <input type="number" name="capacity" class="form-control" placeholder="e.g., 100">
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-submit" onclick="saveLocation()">Save Location</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Location Modal -->
<div class="modal fade" id="editLocationModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Location</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="editLocationForm">
                    <input type="hidden" name="location_id" id="editLocationId">
                    <div class="form-group">
                        <label>Location Code</label>
                        <input type="text" name="location_code" id="editLocationCode" class="form-control" readonly>
                    </div>
                    <div class="form-group mt-3">
                        <label>Description</label>
                        <textarea name="description" id="editDescription" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group mt-3">
                        <label>Capacity (units)</label>
                        <input type="number" name="capacity" id="editCapacity" class="form-control">
                    </div>
                    <div class="form-group mt-3">
                        <label>Status</label>
                        <select name="status" id="editStatus" class="form-control">
                            <option value="empty">Empty</option>
                            <option value="partial">Partial</option>
                            <option value="occupied">Occupied</option>
                        </select>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-submit" onclick="updateLocation()">Update Location</button>
            </div>
        </div>
    </div>
</div>

<!-- Location Details Modal -->
<div class="modal fade" id="locationDetailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Location Details</h5>
                <button type="button" class="btn-close close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="locationDetailsContent">
                    <!-- Details will be loaded dynamically -->
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-cancel" data-bs-dismiss="modal">Close</button>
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
function viewLocationDetails(locationCode) {
    $.getJSON('/api/get_locations.php?code=' + encodeURIComponent(locationCode), function(res) {
        if (res.status === 'success' && res.data) {
            const data = res.data;
            const itemsList = data.items || [];
            const itemsHtml = itemsList.length > 0 
                ? itemsList.map(item => `<li style="padding: 4px 0; border-bottom: 1px solid #eee;">${item}</li>`).join('')
                : '<li style="color: #999; font-style: italic;">No items stored</li>';

            const pct = data.capacity > 0 ? Math.round((data.used_units / data.capacity) * 100) : 0;
            const content = `
                <div style="margin-bottom: 16px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <strong>Location Code:</strong>
                        <span>${data.location_code}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <strong>Row:</strong>
                        <span>${data.row_name}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <strong>Status:</strong>
                        <span style="color: ${data.status === 'occupied' ? '#27ae60' : data.status === 'partial' ? '#f39c12' : '#95a5a6'}; font-weight: 600; text-transform: uppercase;">${data.status}</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <strong>Capacity:</strong>
                        <span>${data.capacity} units</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                        <strong>Used:</strong>
                        <span>${data.used_units} units (${pct}%)</span>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-bottom: 16px;">
                        <strong>Description:</strong>
                        <span>${data.description || 'N/A'}</span>
                    </div>
                    <div style="margin-top: 16px;">
                        <strong>Stored Items:</strong>
                        <ul style="margin: 8px 0; padding-left: 20px;">
                            ${itemsHtml}
                        </ul>
                    </div>
                </div>
            `;
            document.getElementById('locationDetailsContent').innerHTML = content;
            $('#locationDetailsModal').modal('show');
        } else {
            alert(res.message || 'Error fetching location details.');
        }
    }).fail(function() {
        alert('Network error fetching location details.');
    });
}

function editLocation(locationCode) {
    $.getJSON('/api/get_locations.php?code=' + encodeURIComponent(locationCode), function(res) {
        if (res.status === 'success' && res.data) {
            const data = res.data;
            document.getElementById('editLocationCode').value = data.location_code;
            document.getElementById('editLocationId').value = data.location_code;
            document.getElementById('editDescription').value = data.description || '';
            document.getElementById('editCapacity').value = data.capacity || 500;
            document.getElementById('editStatus').value = data.status || 'empty';
            $('#editLocationModal').modal('show');
        }
    });
}

function saveLocation() {
    const formData = $('#addLocationForm').serialize();
    $.post('/api/save_location.php', formData, function(res) {
        if (res.status === 'success') {
            alert(res.message);
            $('#addLocationModal').modal('hide');
            location.reload();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to save location.');
    });
}

function deleteLocation(locationCode) {
    if (!confirm('Are you sure you want to delete location ' + locationCode + '?')) {
        return;
    }
    $.post('/api/delete_location.php', { location_code: locationCode }, function(res) {
        if (res.status === 'success') {
            alert(res.message);
            location.reload();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to delete location.');
    });
}

function updateLocation() {
    const formData = $('#editLocationForm').serialize();
    $.post('/api/update_location.php', formData, function(res) {
        if (res.status === 'success') {
            alert(res.message);
            $('#editLocationModal').modal('hide');
            location.reload();
        } else {
            alert('Error: ' + res.message);
        }
    }, 'json').fail(function() {
        alert('Failed to update location.');
    });
}
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
