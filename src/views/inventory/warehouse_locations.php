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
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-top: 20px;
    }

    .warehouse-section {
        background: #f8f9fa;
        border-radius: 12px;
        border: 2px solid #e9ecef;
        overflow: hidden;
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
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }

    .location-cell {
        background: white;
        border: 2px solid #dee2e6;
        border-radius: 8px;
        padding: 16px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
        position: relative;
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
    }

    .location-actions {
        position: absolute;
        top: 8px;
        right: 8px;
        display: none;
        gap: 4px;
    }

    .location-cell:hover .location-actions {
        display: flex;
    }

    .location-action-btn {
        width: 24px;
        height: 24px;
        border-radius: 4px;
        border: none;
        background: rgba(0,0,0,0.1);
        color: #666;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        transition: all 0.2s ease;
    }

    .location-action-btn:hover {
        background: #1E5AA8;
        color: white;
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

<!-- Statistics -->
<div class="row" style="margin-bottom: 20px;">
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value">24</div>
            <div class="stats-label">Total Locations</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value" style="color: #27ae60;">18</div>
            <div class="stats-label">Occupied</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value" style="color: #f39c12;">4</div>
            <div class="stats-label">Partial</div>
        </div>
    </div>
    <div class="col-lg-3 col-sm-6 col-12">
        <div class="stats-card">
            <div class="stats-value" style="color: #95a5a6;">2</div>
            <div class="stats-label">Empty</div>
        </div>
    </div>
</div>

<!-- Legend -->
<div class="legend">
    <div class="legend-item">
        <div class="legend-color occupied"></div>
        <span>Occupied (Full)</span>
    </div>
    <div class="legend-item">
        <div class="legend-color partial"></div>
        <span>Partial (Some Space)</span>
    </div>
    <div class="legend-item">
        <div class="legend-color empty"></div>
        <span>Empty (Available)</span>
    </div>
</div>

<!-- Warehouse Grid -->
<div class="warehouse-grid">
    
    <!-- Row A - Steel Pipes -->
    <div class="warehouse-section">
        <div class="warehouse-section-header">
            <h3>Row A - Steel Pipes</h3>
            <span style="font-size: 12px; opacity: 0.9;">8 Locations</span>
        </div>
        <div class="warehouse-section-body">
            <div class="location-grid">
                <div class="location-cell occupied" onclick="viewLocationDetails('A1')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A1')">✎</button>
                    </div>
                    <div class="location-code">A1</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">MS Pipes, 50mm</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('A2')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A2')">✎</button>
                    </div>
                    <div class="location-code">A2</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">MS Pipes, 25mm</div>
                </div>
                <div class="location-cell partial" onclick="viewLocationDetails('A3')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A3')">✎</button>
                    </div>
                    <div class="location-code">A3</div>
                    <div class="location-status">Partial</div>
                    <div class="location-items">Seamless Pipes</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('A4')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A4')">✎</button>
                    </div>
                    <div class="location-code">A4</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Hollow Sections</div>
                </div>
                <div class="location-cell empty" onclick="viewLocationDetails('A5')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A5')">✎</button>
                    </div>
                    <div class="location-code">A5</div>
                    <div class="location-status">Empty</div>
                    <div class="location-items">Available</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('A6')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A6')">✎</button>
                    </div>
                    <div class="location-code">A6</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">GI Pipes</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('A7')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A7')">✎</button>
                    </div>
                    <div class="location-code">A7</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">MS Pipes, 100mm</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('A8')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('A8')">✎</button>
                    </div>
                    <div class="location-code">A8</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">PVC Pipes</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row B - Fasteners -->
    <div class="warehouse-section">
        <div class="warehouse-section-header">
            <h3>Row B - Fasteners</h3>
            <span style="font-size: 12px; opacity: 0.9;">6 Locations</span>
        </div>
        <div class="warehouse-section-body">
            <div class="location-grid">
                <div class="location-cell occupied" onclick="viewLocationDetails('B1')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('B1')">✎</button>
                    </div>
                    <div class="location-code">B1</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Hex Bolts M12</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('B2')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('B2')">✎</button>
                    </div>
                    <div class="location-code">B2</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Hex Bolts M16</div>
                </div>
                <div class="location-cell partial" onclick="viewLocationDetails('B3')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('B3')">✎</button>
                    </div>
                    <div class="location-code">B3</div>
                    <div class="location-status">Partial</div>
                    <div class="location-items">Nuts & Washers</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('B4')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('B4')">✎</button>
                    </div>
                    <div class="location-code">B4</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Machine Screws</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('B5')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('B5')">✎</button>
                    </div>
                    <div class="location-code">B5</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Anchor Bolts</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('B6')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('B6')">✎</button>
                    </div>
                    <div class="location-code">B6</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Self-Tapping</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row C - Plates/Sheets -->
    <div class="warehouse-section">
        <div class="warehouse-section-header">
            <h3>Row C - Plates/Sheets</h3>
            <span style="font-size: 12px; opacity: 0.9;">6 Locations</span>
        </div>
        <div class="warehouse-section-body">
            <div class="location-grid">
                <div class="location-cell occupied" onclick="viewLocationDetails('C1')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('C1')">✎</button>
                    </div>
                    <div class="location-code">C1</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Chequered Plates</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('C2')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('C2')">✎</button>
                    </div>
                    <div class="location-code">C2</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">GI Sheets</div>
                </div>
                <div class="location-cell partial" onclick="viewLocationDetails('C3')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('C3')">✎</button>
                    </div>
                    <div class="location-code">C3</div>
                    <div class="location-status">Partial</div>
                    <div class="location-items">CR Sheets</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('C4')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('C4')">✎</button>
                    </div>
                    <div class="location-code">C4</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">HR Sheets</div>
                </div>
                <div class="location-cell empty" onclick="viewLocationDetails('C5')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('C5')">✎</button>
                    </div>
                    <div class="location-code">C5</div>
                    <div class="location-status">Empty</div>
                    <div class="location-items">Available</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('C6')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('C6')">✎</button>
                    </div>
                    <div class="location-code">C6</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Steel Plates</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Row D - Structural Steel -->
    <div class="warehouse-section">
        <div class="warehouse-section-header">
            <h3>Row D - Structural Steel</h3>
            <span style="font-size: 12px; opacity: 0.9;">4 Locations</span>
        </div>
        <div class="warehouse-section-body">
            <div class="location-grid">
                <div class="location-cell occupied" onclick="viewLocationDetails('D1')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('D1')">✎</button>
                    </div>
                    <div class="location-code">D1</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">MS Channels</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('D2')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('D2')">✎</button>
                    </div>
                    <div class="location-code">D2</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">Angles</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('D3')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('D3')">✎</button>
                    </div>
                    <div class="location-code">D3</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">I-Beams</div>
                </div>
                <div class="location-cell occupied" onclick="viewLocationDetails('D4')">
                    <div class="location-actions">
                        <button class="location-action-btn" onclick="event.stopPropagation(); editLocation('D4')">✎</button>
                    </div>
                    <div class="location-code">D4</div>
                    <div class="location-status">Occupied</div>
                    <div class="location-items">H-Beams</div>
                </div>
            </div>
        </div>
    </div>

</div>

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
                        <select name="row" class="form-control" required>
                            <option value="">Select Row</option>
                            <option value="A">Row A - Steel Pipes</option>
                            <option value="B">Row B - Fasteners</option>
                            <option value="C">Row C - Plates/Sheets</option>
                            <option value="D">Row D - Structural Steel</option>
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
    // Sample data for demo
    const locationData = {
        'A1': {
            code: 'A1',
            row: 'Row A - Steel Pipes',
            status: 'Occupied',
            capacity: 500,
            used: 500,
            items: ['MS Pipes 25mm - 200 pcs', 'MS Pipes 50mm - 150 pcs', 'MS Pipes 100mm - 150 pcs'],
            lastUpdated: '2024-01-15'
        },
        'A3': {
            code: 'A3',
            row: 'Row A - Steel Pipes',
            status: 'Partial',
            capacity: 400,
            used: 250,
            items: ['Seamless Pipes 50mm - 250 pcs'],
            lastUpdated: '2024-01-14'
        }
    };

    const data = locationData[locationCode] || {
        code: locationCode,
        row: 'Unknown',
        status: 'Empty',
        capacity: 0,
        used: 0,
        items: [],
        lastUpdated: 'N/A'
    };

    const itemsHtml = data.items.length > 0 
        ? data.items.map(item => `<li style="padding: 4px 0; border-bottom: 1px solid #eee;">${item}</li>`).join('')
        : '<li style="color: #999; font-style: italic;">No items stored</li>';

    const content = `
        <div style="margin-bottom: 16px;">
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <strong>Location Code:</strong>
                <span>${data.code}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <strong>Row:</strong>
                <span>${data.row}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <strong>Status:</strong>
                <span style="color: ${data.status === 'Occupied' ? '#27ae60' : data.status === 'Partial' ? '#f39c12' : '#95a5a6'}; font-weight: 600;">${data.status}</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <strong>Capacity:</strong>
                <span>${data.capacity} units</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                <strong>Used:</strong>
                <span>${data.used} units (${Math.round(data.used/data.capacity*100)}%)</span>
            </div>
            <div style="display: flex; justify-content: space-between; margin-bottom: 16px;">
                <strong>Last Updated:</strong>
                <span>${data.lastUpdated}</span>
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
}

function editLocation(locationCode) {
    document.getElementById('editLocationCode').value = locationCode;
    document.getElementById('editLocationId').value = locationCode;
    document.getElementById('editDescription').value = '';
    document.getElementById('editCapacity').value = '500';
    document.getElementById('editStatus').value = 'occupied';
    $('#editLocationModal').modal('show');
}

function saveLocation() {
    const formData = $('#addLocationForm').serialize();
    console.log('Saving location:', formData);
    alert('Location saved successfully (frontend demo)');
    $('#addLocationModal').modal('hide');
}

function updateLocation() {
    const formData = $('#editLocationForm').serialize();
    console.log('Updating location:', formData);
    alert('Location updated successfully (frontend demo)');
    $('#editLocationModal').modal('hide');
}
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
