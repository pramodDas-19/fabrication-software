<?php
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
requireRoles(['admin', 'manager']);
$isAdminUser = isAdminRole();
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<link rel="stylesheet" href="<?= $assets_path ?>css/custom.css">
<style>
    .form-section {
        background: #f8f9fa;
        border-radius: 8px;
        padding: 20px;
        margin-bottom: 20px;
        border: 1px solid #e9ecef;
    }
    .form-section-title {
        font-size: 16px;
        font-weight: 700;
        color: #1a5276;
        margin-bottom: 16px;
        padding-bottom: 8px;
        border-bottom: 2px solid #5dade2;
    }
    .required-field {
        color: #e74c3c;
    }
    .measurement-method-card {
        border: 2px solid #e9ecef;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 12px;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .measurement-method-card:hover {
        border-color: #5dade2;
        background: #ebf5fb;
    }
    .measurement-method-card.selected {
        border-color: #1a5276;
        background: #ebf5fb;
        box-shadow: 0 0 0 3px rgba(26, 82, 118, 0.1);
    }
    .measurement-method-title {
        font-weight: 600;
        color: #1a5276;
        margin-bottom: 4px;
    }
    .measurement-method-desc {
        font-size: 12px;
        color: #666;
    }
    .image-upload-area {
        border: 2px dashed #dee2e6;
        border-radius: 8px;
        padding: 30px;
        text-align: center;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    .image-upload-area:hover {
        border-color: #5dade2;
        background: #ebf5fb;
    }
    .btn-submit {
        background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%);
        color: white;
        border: none;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .btn-submit:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(30, 90, 168, 0.3);
    }
    .btn-cancel {
        background: #fff;
        color: #666;
        border: 1px solid #dee2e6;
        padding: 12px 24px;
        border-radius: 8px;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    .btn-cancel:hover {
        background: #f8f9fa;
        border-color: #adb5bd;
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
        <h4>Category &amp; Add Product</h4>
        <h6>Step 1: Select or create category &bull; Step 2: Add product details<?= !$isAdminUser ? ' (Submits for Admin Approval)' : '' ?></h6>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form id="productForm" method="post" enctype="multipart/form-data">
            
            <!-- Step 1: Category & Sub-Category -->
            <div class="form-section" style="border-left: 4px solid #1E5AA8;">
                <div class="form-section-title d-flex justify-content-between align-items-center">
                    <span>Step 1: Select or Create Category <span class="required-field">*</span></span>
                    <span class="badge bg-primary" id="step1StatusBadge">Select a category to continue</span>
                </div>
                <div class="row align-items-end">
                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="mb-0">Category <span class="required-field">*</span></label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" data-bs-toggle="modal" data-bs-target="#newCategoryModal">
                                    <i class="fas fa-plus-circle me-1"></i>Create New Category
                                </button>
                            </div>
                            <select name="category_id" id="category_select" class="form-control select2" required>
                                <option value="">Select Category</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="mb-0">Sub-Category (Optional)</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold" id="btnOpenNewSubcatModal" disabled>
                                    <i class="fas fa-plus-circle me-1"></i>Create New Sub-Category
                                </button>
                            </div>
                            <select name="subcategory_id" id="subcategory_select" class="form-control select2">
                                <option value="">Select Sub-Category</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Product Details (Unlocked after Category selection) -->
            <div id="step2ProductWrapper" style="opacity:0.55; pointer-events:none; transition: opacity 0.2s ease;">
            <div class="form-section">
                <div class="form-section-title">Step 2: Basic Product Details</div>
                <div class="row">
                    <div class="col-lg-5 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Product Name <span class="required-field">*</span></label>
                            <input type="text" name="product_name" class="form-control" required placeholder="e.g., MS Channel 100x50mm">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Brand</label>
                            <input type="text" name="brand" class="form-control" placeholder="e.g., Tata Steel, JSW">
                        </div>
                    </div>

                    <div class="col-lg-3 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Product Code / SKU</label>
                            <input type="text" name="product_code" class="form-control" placeholder="Optional SKU">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Measurement Method -->
            <div class="form-section">
                <div class="form-section-title">Measurement Method <span class="required-field">*</span></div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('weight_x_cost', this)">
                            <div class="measurement-method-title">⚖️ Weight × Rate (Per Kg)</div>
                            <div class="measurement-method-desc">Steel items: Tubes, Pipes, Flats, Angles, Beams, Channels, Plates</div>
                            <input type="radio" name="measurement_method" value="weight_x_cost" style="display: none;">
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_piece', this)">
                            <div class="measurement-method-title">📦 Per Piece</div>
                            <div class="measurement-method-desc">Individual units (fasteners, fittings, sheets, planks)</div>
                            <input type="radio" name="measurement_method" value="per_piece" style="display: none;">
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_bundle', this)">
                            <div class="measurement-method-title">🌀 Per Bundle / Roll</div>
                            <div class="measurement-method-desc">Fixed bundles: Chainlink fencing, welded mesh rolls, multiwall rolls</div>
                            <input type="radio" name="measurement_method" value="per_bundle" style="display: none;">
                        </div>
                    </div>
                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_meter', this)">
                            <div class="measurement-method-title">📏 Per Running Meter</div>
                            <div class="measurement-method-desc">Length-based cuts (polycarbonate rolls, red rolls, mesh)</div>
                            <input type="radio" name="measurement_method" value="per_meter" style="display: none;">
                        </div>
                    </div>
                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_foot', this)">
                            <div class="measurement-method-title">📐 Per Running Feet</div>
                            <div class="measurement-method-desc">Custom length materials (roofing sheets 8ft to 22ft)</div>
                            <input type="radio" name="measurement_method" value="per_foot" style="display: none;">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Specifications -->
            <div class="form-section">
                <div class="form-section-title">Specifications</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Product Size <span class="required-field">*</span></label>
                            <input type="text" name="size" class="form-control" required placeholder="e.g., 20x20x1.40mm, 100x50mm, 8x4ft">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Standard Size / Length</label>
                            <input type="text" name="standard_size" class="form-control" placeholder="e.g., 20 Feet, 18 Feet, 6.0 Meters, 15m Roll">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Weight per Piece / Unit (kg)</label>
                            <input type="number" step="0.001" name="weight_per_piece" id="weight_per_piece" class="form-control" placeholder="e.g., 5.0">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Specifications</label>
                            <textarea name="specifications" class="form-control" rows="2" placeholder="e.g., IS 2062 Grade E250, 1.40mm wall thickness"></textarea>
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Colour</label>
                            <input type="text" name="colour" class="form-control" placeholder="e.g., Galvanized, Mill Finish, Blue, White">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pricing -->
            <div class="form-section">
                <div class="form-section-title">Pricing & Unit Rate</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Base Rate / Cost (₹) <span class="required-field">*</span></label>
                            <input type="number" step="0.01" name="base_price" id="base_price" class="form-control" required placeholder="₹ Rate (e.g. 86.00)">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Selling Price (₹) <small class="text-muted">(Optional - defaults to Base Rate)</small></label>
                            <input type="number" step="0.01" name="selling_price" id="selling_price" class="form-control" placeholder="Optional (defaults to Base Rate)">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Price Unit</label>
                            <select name="price_unit" id="price_unit_select" class="form-control">
                                <option value="per_kg">Per Kg (Weight-based)</option>
                                <option value="per_piece">Per Piece</option>
                                <option value="per_bundle">Per Bundle / Roll</option>
                                <option value="per_meter">Per Running Meter</option>
                                <option value="per_foot">Per Running Foot</option>
                                <option value="per_ton">Per Metric Ton</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Standard Length (ft / m)</label>
                            <input type="number" step="0.01" min="0" name="standard_length" id="standard_length" class="form-control" placeholder="e.g., 20 (ft) or 15 (m)">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Low Stock Threshold</label>
                            <input type="number" step="1" min="0" name="stock_threshold" id="stock_threshold" class="form-control" value="50" placeholder="Default 50">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12" id="bundleRateGroup" style="display:none;">
                        <div class="form-group">
                            <label>Full Bundle / Roll Rate (₹)</label>
                            <input type="number" step="0.01" min="0" name="bundle_rate" id="bundle_rate" class="form-control" placeholder="₹ Full Bundle Rate">
                        </div>
                    </div>

                    <div class="col-12">
                        <div id="weightCostPreview" class="alert alert-info py-2 px-3 mt-2" style="display:none; font-size: 13px;">
                            <i class="fas fa-calculator me-1"></i> <strong>Calculated Estimated Piece Price:</strong> <span id="previewCalculatedPrice" class="text-primary fw-bold">₹0.00</span> (<span id="previewFormula"></span>)
                        </div>
                    </div>
                </div>
            </div>

            <!-- Instructions -->
            <div class="form-section">
                <div class="form-section-title">Instructions</div>
                <div class="row">
                    <div class="col-lg-12">
                        <div class="form-group">
                            <label>Description</label>
                            <textarea name="description" class="form-control" rows="3" placeholder="General notes, application tips, or instructions"></textarea>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label>Ordering Instructions</label>
                            <textarea name="ordering_instructions" class="form-control" rows="2" placeholder="e.g., Must order in bundles of 5, Minimum order quantity: 100 pieces"></textarea>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label>Delivery Instructions</label>
                            <textarea name="delivery_instructions" class="form-control" rows="2" placeholder="e.g., Requires crane unloading, Fragile threads, Keep dry"></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Warehouse Location -->
            <div class="form-section">
                <div class="form-section-title">Warehouse Location(s) <small class="text-muted">(Optional)</small></div>
                <div id="locationRows">
                    <div class="row location-row align-items-end mb-2">
                        <div class="col-lg-4 col-sm-6 col-12">
                            <div class="form-group">
                                <label>Storage Location</label>
                                <select name="locations[]" class="form-control location-select">
                                    <option value="">Select Location</option>
                                </select>
                            </div>
                        </div>

                        <div class="col-lg-3 col-sm-6 col-12">
                            <div class="form-group">
                                <label>Quantity at Location</label>
                                <input type="number" min="0" name="location_qty[]" class="form-control" placeholder="e.g., 50">
                            </div>
                        </div>

                        <div class="col-lg-3 col-sm-6 col-12">
                            <div class="form-group">
                                <label>Zone/Area</label>
                                <input type="text" name="location_zone[]" class="form-control" placeholder="e.g., Steel Yard East">
                            </div>
                        </div>

                        <div class="col-lg-2 col-sm-6 col-12">
                            <div class="form-group">
                                <button type="button" class="btn btn-outline-danger btn-remove-location" style="display:none;" title="Remove Location">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm" id="addLocationRow">
                    <i class="fas fa-plus me-1"></i> Add Another Location
                </button>
            </div>

            <!-- Form Actions -->
            <div class="row">
                <div class="col-lg-12">
                    <div class="form-group" style="text-align: right; margin-top: 20px;">
                        <button type="submit" name="add" class="btn btn-submit me-2"><?= $isAdminUser ? 'Save Product' : 'Submit for Admin Approval' ?></button>
                        <a href="price_list.php" class="btn btn-cancel">Cancel</a>
                    </div>
                </div>
            </div>
            </div><!-- /#step2ProductWrapper -->

        </form>
    </div>
</div>

<!-- Create New Category Modal -->
<div class="modal fade" id="newCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1E5AA8,#F08A2E);color:#fff;">
                <h5 class="modal-title text-white"><i class="fas fa-folder-plus me-2"></i>Create New Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Category Name <span class="text-danger">*</span></label>
                    <input type="text" id="newCategoryNameInput" class="form-control" placeholder="e.g., Roofing Sheets">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-bold">Description (Optional)</label>
                    <textarea id="newCategoryDescInput" class="form-control" rows="2" placeholder="Optional category notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveNewCategoryBtn">Create Category</button>
            </div>
        </div>
    </div>
</div>

<!-- Create New Sub-Category Modal -->
<div class="modal fade" id="newSubcategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header" style="background:linear-gradient(135deg,#1E5AA8,#F08A2E);color:#fff;">
                <h5 class="modal-title text-white"><i class="fas fa-sitemap me-2"></i>Create New Sub-Category</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2 text-muted small">Parent Category: <strong id="subcatParentNameLabel">-</strong></div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Sub-Category Name <span class="text-danger">*</span></label>
                    <input type="text" id="newSubcategoryNameInput" class="form-control" placeholder="e.g., Colour Coated">
                </div>
                <div class="mb-2">
                    <label class="form-label fw-bold">Description (Optional)</label>
                    <textarea id="newSubcategoryDescInput" class="form-control" rows="2" placeholder="Optional notes"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="saveNewSubcategoryBtn">Create Sub-Category</button>
            </div>
        </div>
    </div>
</div>

</div>
</div>
</div>

<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/jquery.slimscroll.min.js"></script>
<script src="<?= $assets_path ?>plugins/select2/js/select2.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>

<script>
let categoriesData = [];

function escapeAttr(str) {
    return String(str ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function loadCategoryOptions(selectedCatId = null, selectedSubId = null) {
    $.getJSON('/api/get_categories.php', function(res) {
        if (res.status !== 'success') {
            return;
        }
        categoriesData = res.data || [];
        const catSelect = $('#category_select');
        catSelect.empty().append('<option value="">Select Category</option>');
        categoriesData.forEach(cat => {
            catSelect.append(`<option value="${cat.id}">${escapeHtml(cat.name)}</option>`);
        });
        if (selectedCatId) {
            catSelect.val(String(selectedCatId));
        }
        catSelect.trigger('change');
        if (selectedSubId) {
            setTimeout(() => {
                $('#subcategory_select').val(String(selectedSubId)).trigger('change.select2');
            }, 60);
        }
    });
}

let locationOptionsHtml = '<option value="">Select Location</option>';

function loadLocationOptions() {
    $.getJSON('/api/get_locations.php', function(res) {
        if (res.status !== 'success') {
            return;
        }
        let html = '<option value="">Select Location</option>';
        (res.data || []).forEach(loc => {
            const label = (loc.row_name ? loc.row_name + ' - ' : '') + loc.location_code;
            html += `<option value="${escapeAttr(loc.location_code)}">${escapeHtml(label)}</option>`;
        });
        locationOptionsHtml = html;
        $('.location-select').html(locationOptionsHtml);
    });
}

function updateRemoveLocationButtons() {
    const $rows = $('#locationRows .location-row');
    $rows.find('.btn-remove-location').toggle($rows.length > 1);
}

function addLocationRow() {
    const $newRow = $('#locationRows .location-row').first().clone();
    $newRow.find('.location-select').html(locationOptionsHtml).val('');
    $newRow.find('input[name="location_qty[]"]').val('');
    $newRow.find('input[name="location_zone[]"]').val('');
    $('#locationRows').append($newRow);
    updateRemoveLocationButtons();
}

$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Select an option",
        allowClear: true,
        width: '100%'
    });

    loadCategoryOptions();
    loadLocationOptions();
    updateRemoveLocationButtons();

    $('#addLocationRow').on('click', addLocationRow);

    $(document).on('click', '.btn-remove-location', function() {
        if ($('#locationRows .location-row').length > 1) {
            $(this).closest('.location-row').remove();
            updateRemoveLocationButtons();
        }
    });

    // Load subcategories based on category selection & unlock Step 2
    $('#category_select').on('change', function() {
        const categoryId = $(this).val();
        const subcatSelect = $('#subcategory_select');
        subcatSelect.empty().append('<option value="">Select Sub-Category</option>');

        const category = categoriesData.find(cat => String(cat.id) === String(categoryId));
        if (category) {
            (category.subcategories || []).forEach(sub => {
                subcatSelect.append(`<option value="${sub.id}">${escapeHtml(sub.name)}</option>`);
            });
            $('#step2ProductWrapper').css({ opacity: 1, pointerEvents: 'auto' });
            $('#step1StatusBadge').removeClass('bg-primary').addClass('bg-success').text('Category Ready: ' + category.name);
            $('#btnOpenNewSubcatModal').prop('disabled', false);
        } else {
            $('#step2ProductWrapper').css({ opacity: 0.55, pointerEvents: 'none' });
            $('#step1StatusBadge').removeClass('bg-success').addClass('bg-primary').text('Select a category to continue');
            $('#btnOpenNewSubcatModal').prop('disabled', true);
        }
        subcatSelect.trigger('change.select2');
    });

    // Open New Sub-Category modal
    $('#btnOpenNewSubcatModal').on('click', function() {
        const catId = $('#category_select').val();
        const catName = $('#category_select option:selected').text();
        if (!catId) return;
        $('#subcatParentNameLabel').text(catName);
        $('#newSubcategoryNameInput').val('');
        $('#newSubcategoryDescInput').val('');
        new bootstrap.Modal(document.getElementById('newSubcategoryModal')).show();
    });

    // Save New Category
    $('#saveNewCategoryBtn').on('click', function() {
        const name = $('#newCategoryNameInput').val().trim();
        const desc = $('#newCategoryDescInput').val().trim();
        if (!name) {
            Swal ? Swal.fire('Required', 'Please enter a category name.', 'warning') : alert('Please enter a category name.');
            return;
        }
        const btn = $(this).prop('disabled', true);
        $.post('/api/save_category.php', { category_name: name, description: desc }, function(res) {
            btn.prop('disabled', false);
            if (res.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('newCategoryModal')).hide();
                $('#newCategoryNameInput').val('');
                $('#newCategoryDescInput').val('');
                loadCategoryOptions(res.category_id);
            } else {
                typeof Swal !== 'undefined' ? Swal.fire('Duplicate / Error', res.message, 'error') : alert(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            alert('Failed to create category.');
        });
    });

    // Save New Sub-Category
    $('#saveNewSubcategoryBtn').on('click', function() {
        const catId = $('#category_select').val();
        const name = $('#newSubcategoryNameInput').val().trim();
        const desc = $('#newSubcategoryDescInput').val().trim();
        if (!catId || !name) {
            typeof Swal !== 'undefined' ? Swal.fire('Required', 'Please enter a sub-category name.', 'warning') : alert('Please enter a sub-category name.');
            return;
        }
        const btn = $(this).prop('disabled', true);
        $.post('/api/save_subcategory.php', { category_id: catId, subcategory_name: name, description: desc }, function(res) {
            btn.prop('disabled', false);
            if (res.status === 'success') {
                bootstrap.Modal.getInstance(document.getElementById('newSubcategoryModal')).hide();
                loadCategoryOptions(catId, res.subcategory_id);
            } else {
                typeof Swal !== 'undefined' ? Swal.fire('Duplicate / Error', res.message, 'error') : alert(res.message);
            }
        }, 'json').fail(function() {
            btn.prop('disabled', false);
            alert('Failed to create sub-category.');
        });
    });

    // Form submission
    $('#productForm').on('submit', function(e) {
        e.preventDefault();

        // Validate measurement method selection
        const measurementMethod = $('input[name="measurement_method"]:checked').val();
        if (!measurementMethod) {
            alert('Please select a measurement method (e.g. Weight × Rate, Per Piece, etc.)');
            return false;
        }

        // Auto-fill selling price if left empty
        const basePriceVal = parseFloat($('#base_price').val()) || 0;
        let sellingPriceInput = $('#selling_price');
        if (!sellingPriceInput.val() || parseFloat(sellingPriceInput.val()) <= 0) {
            sellingPriceInput.val(basePriceVal);
        }

        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true);

        $.ajax({
            url: '/api/save_full_product.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(res) {
            if (res.status === 'success') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Saved!', res.message, 'success').then(() => {
                        window.location.href = '<?= $isAdminUser ? "productlist.php" : "price_list.php" ?>';
                    });
                } else {
                    window.location.href = '<?= $isAdminUser ? "productlist.php" : "price_list.php" ?>';
                }
            } else if (res.status === 'pending_approval') {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Submitted for Admin Approval', res.message, 'info').then(() => {
                        window.location.href = 'price_list.php';
                    });
                } else {
                    alert(res.message);
                    window.location.href = 'price_list.php';
                }
            } else {
                alert('Error: ' + res.message);
                submitBtn.prop('disabled', false);
            }
        }).fail(function() {
            alert('Failed to save product.');
            submitBtn.prop('disabled', false);
        });
    });

    $('#weight_per_piece, #base_price, #standard_length').on('input', updateWeightCostPreview);
});

function updateWeightCostPreview() {
    const method = $('input[name="measurement_method"]:checked').val();
    const wt = parseFloat($('#weight_per_piece').val()) || 0;
    const rate = parseFloat($('#base_price').val()) || 0;
    const stdLen = parseFloat($('#standard_length').val()) || 0;

    if (method === 'weight_x_cost' && wt > 0 && rate > 0) {
        const pieceCost = (wt * rate).toFixed(2);
        $('#previewCalculatedPrice').text('₹' + pieceCost);
        $('#previewFormula').text(wt + ' kg × ₹' + rate.toFixed(2) + '/kg');
        $('#weightCostPreview').slideDown(150);
    } else if (method === 'per_foot' && stdLen > 0 && rate > 0) {
        const pieceCost = (stdLen * rate).toFixed(2);
        $('#previewCalculatedPrice').text('₹' + pieceCost);
        $('#previewFormula').text(stdLen + ' ft × ₹' + rate.toFixed(2) + '/ft');
        $('#weightCostPreview').slideDown(150);
    } else {
        $('#weightCostPreview').slideUp(150);
    }
}

function selectMeasurementMethod(method, element) {
    // Remove selected class from all cards
    $('.measurement-method-card').removeClass('selected');
    
    // Add selected class to clicked card
    $(element).addClass('selected');
    
    // Check the radio button
    $(element).find('input[type="radio"]').prop('checked', true);

    // Toggle bundle rate field
    if (method === 'per_bundle' || method === 'per_meter') {
        $('#bundleRateGroup').show();
    } else {
        $('#bundleRateGroup').hide();
    }

    // Auto-sync price unit dropdown
    const unitMap = {
        'weight_x_cost': 'per_kg',
        'per_bundle': 'per_bundle',
        'per_meter': 'per_meter',
        'per_foot': 'per_foot',
        'per_piece': 'per_piece'
    };
    if (unitMap[method]) {
        $('#price_unit_select').val(unitMap[method]);
    }

    updateWeightCostPreview();
}

function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            $('#imagePreview').html(`
                <img src="${e.target.result}" alt="Preview" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
                <p style="margin-top: 8px; color: #666; font-size: 12px;">Click to change image</p>
            `);
        }
        reader.readAsDataURL(input.files[0]);
    }
}
</script>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
