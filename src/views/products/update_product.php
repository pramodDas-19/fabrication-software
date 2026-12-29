<?php
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
requireRoles(['admin']);

$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$product = null;
if ($product_id > 0) {
    $result = $conn->query("SELECT * FROM products WHERE product_id = $product_id");
    $product = $result ? $result->fetch_assoc() : null;
}

if (!$product) {
    echo "Invalid product ID.";
    exit;
}

function normalizeCalcMode($mode) {
    $map = [
        'Per Piece' => 'per_piece',
        'By Running Foot' => 'per_foot',
        'By Running Meter' => 'per_meter',
        'Weight x Cost' => 'weight_x_cost',
        'weight_x_cost' => 'weight_x_cost',
        'per_bundle' => 'per_bundle'
    ];
    if (isset($map[$mode])) return $map[$mode];
    if (in_array($mode, ['weight_x_cost', 'per_piece', 'per_bundle', 'per_meter', 'per_foot'], true)) return $mode;
    return 'per_piece';
}

$currentCalcMode = normalizeCalcMode($product['calculation_mode'] ?? '');
$existingImage = $product['image'] ?? '';
$imageExists = !empty($existingImage) && file_exists(__DIR__ . '/../../../public/uploads/product_images/' . $existingImage);

// Load existing per-location stock assignments for this product
$existingLocations = [];
$locRes = $conn->query("SELECT location_code, quantity FROM product_locations WHERE product_id = $product_id ORDER BY id ASC");
if ($locRes) {
    while ($locRow = $locRes->fetch_assoc()) {
        $existingLocations[] = [
            'code' => $locRow['location_code'],
            'qty' => (int)$locRow['quantity'],
            'zone' => $product['zone'] ?? ''
        ];
    }
}
// Fall back to the legacy single-location columns if no product_locations rows exist yet
if (empty($existingLocations) && !empty($product['location_code'])) {
    $existingLocations[] = [
        'code' => $product['location_code'],
        'qty' => (int)($product['quantity'] ?? 0),
        'zone' => $product['zone'] ?? ''
    ];
}
if (empty($existingLocations)) {
    $existingLocations[] = ['code' => '', 'qty' => '', 'zone' => ''];
}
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
        <h4>Edit Product</h4>
        <h6>Update product profile</h6>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form id="productForm" method="post" enctype="multipart/form-data">
            <input type="hidden" name="product_id" value="<?= (int)$product['product_id'] ?>">

            <!-- Basic Information -->
            <div class="form-section">
                <div class="form-section-title">Basic Information</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Category <span class="required-field">*</span></label>
                            <select name="category_id" id="category_select" class="form-control select2" required>
                                <option value="">Select Category</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Sub-Category</label>
                            <select name="subcategory_id" id="subcategory_select" class="form-control select2">
                                <option value="">Select Sub-Category</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Product Name <span class="required-field">*</span></label>
                            <input type="text" name="product_name" class="form-control" required placeholder="e.g., MS Channel 100x50mm" value="<?= htmlspecialchars($product['product_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Brand</label>
                            <input type="text" name="brand" class="form-control" placeholder="e.g., Tata Steel, JSW" value="<?= htmlspecialchars($product['brand_name'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Quality / Grade</label>
                            <input type="text" name="quality_grade" class="form-control" placeholder="e.g., Grade A, Mild Steel, IS 2062" value="<?= htmlspecialchars($product['quality_grade'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Measurement Method -->
            <div class="form-section">
                <div class="form-section-title">Measurement Method <span class="required-field">*</span></div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card<?= $currentCalcMode === 'weight_x_cost' ? ' selected' : '' ?>" onclick="selectMeasurementMethod('weight_x_cost', this)">
                            <div class="measurement-method-title">⚖️ Weight × Rate (Per Kg)</div>
                            <div class="measurement-method-desc">Steel items: Tubes, Pipes, Flats, Angles, Beams, Channels, Plates</div>
                            <input type="radio" name="measurement_method" value="weight_x_cost" style="display: none;" <?= $currentCalcMode === 'weight_x_cost' ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card<?= $currentCalcMode === 'per_piece' ? ' selected' : '' ?>" onclick="selectMeasurementMethod('per_piece', this)">
                            <div class="measurement-method-title">📦 Per Piece</div>
                            <div class="measurement-method-desc">Individual units (fasteners, fittings, sheets, planks)</div>
                            <input type="radio" name="measurement_method" value="per_piece" style="display: none;" <?= $currentCalcMode === 'per_piece' ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card<?= $currentCalcMode === 'per_bundle' ? ' selected' : '' ?>" onclick="selectMeasurementMethod('per_bundle', this)">
                            <div class="measurement-method-title">🌀 Per Bundle / Roll</div>
                            <div class="measurement-method-desc">Fixed bundles: Chainlink fencing, welded mesh rolls, multiwall rolls</div>
                            <input type="radio" name="measurement_method" value="per_bundle" style="display: none;" <?= $currentCalcMode === 'per_bundle' ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="measurement-method-card<?= $currentCalcMode === 'per_meter' ? ' selected' : '' ?>" onclick="selectMeasurementMethod('per_meter', this)">
                            <div class="measurement-method-title">📏 Per Running Meter</div>
                            <div class="measurement-method-desc">Length-based cuts (polycarbonate rolls, red rolls, mesh)</div>
                            <input type="radio" name="measurement_method" value="per_meter" style="display: none;" <?= $currentCalcMode === 'per_meter' ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="measurement-method-card<?= $currentCalcMode === 'per_foot' ? ' selected' : '' ?>" onclick="selectMeasurementMethod('per_foot', this)">
                            <div class="measurement-method-title">📐 Per Running Feet</div>
                            <div class="measurement-method-desc">Custom length materials (roofing sheets 8ft to 22ft)</div>
                            <input type="radio" name="measurement_method" value="per_foot" style="display: none;" <?= $currentCalcMode === 'per_foot' ? 'checked' : '' ?>>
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
                            <label>Product Size <small class="text-muted">(Optional)</small></label>
                            <input type="text" name="size" class="form-control" placeholder="e.g., 20x20x1.40mm, 100x50mm, 8x4ft" value="<?= htmlspecialchars($product['size'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Standard Size / Length</label>
                            <input type="text" name="standard_size" class="form-control" placeholder="e.g., 20 Feet, 18 Feet, 6.0 Meters, 15m Roll" value="<?= htmlspecialchars($product['standard_size'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Weight per Piece / Unit (kg)</label>
                            <input type="number" step="0.001" name="weight_per_piece" id="weight_per_piece" class="form-control" placeholder="e.g., 5.0" value="<?= htmlspecialchars($product['weight'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Specifications</label>
                            <textarea name="specifications" class="form-control" rows="2" placeholder="e.g., IS 2062 Grade E250, ASTM standards"><?= htmlspecialchars($product['specifications'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Colour</label>
                            <input type="text" name="colour" class="form-control" placeholder="e.g., Galvanized, Black, Red" value="<?= htmlspecialchars($product['colour'] ?? '') ?>">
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
                            <input type="number" step="0.01" name="base_price" id="base_price" class="form-control" required placeholder="₹ Rate" value="<?= htmlspecialchars($product['base_price'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Selling Price (₹) <small class="text-muted">(Optional - defaults to Base Rate)</small></label>
                            <input type="number" step="0.01" name="selling_price" id="selling_price" class="form-control" placeholder="Optional (defaults to Base Rate)" value="<?= htmlspecialchars($product['rate'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Price Unit</label>
                            <?php $priceUnit = $product['price_unit'] ?? ($currentCalcMode === 'weight_x_cost' ? 'per_kg' : 'per_piece'); ?>
                            <select name="price_unit" id="price_unit_select" class="form-control">
                                <option value="per_kg" <?= $priceUnit === 'per_kg' ? 'selected' : '' ?>>Per Kg (Weight-based)</option>
                                <option value="per_piece" <?= $priceUnit === 'per_piece' ? 'selected' : '' ?>>Per Piece</option>
                                <option value="per_bundle" <?= $priceUnit === 'per_bundle' ? 'selected' : '' ?>>Per Bundle / Roll</option>
                                <option value="per_meter" <?= $priceUnit === 'per_meter' ? 'selected' : '' ?>>Per Running Meter</option>
                                <option value="per_foot" <?= $priceUnit === 'per_foot' ? 'selected' : '' ?>>Per Running Foot</option>
                                <option value="per_ton" <?= $priceUnit === 'per_ton' ? 'selected' : '' ?>>Per Metric Ton</option>
                            </select>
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
                            <textarea name="description" class="form-control" rows="3" placeholder="General notes, application tips, or instructions"><?= htmlspecialchars($product['description'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label>Ordering Instructions</label>
                            <textarea name="ordering_instructions" class="form-control" rows="2" placeholder="e.g., Must order in bundles of 5, Minimum order quantity: 100 pieces"><?= htmlspecialchars($product['ordering_instructions'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="col-lg-12">
                        <div class="form-group">
                            <label>Delivery Instructions</label>
                            <textarea name="delivery_instructions" class="form-control" rows="2" placeholder="e.g., Requires crane unloading, Fragile threads, Keep dry"><?= htmlspecialchars($product['delivery_instructions'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Warehouse Location -->
            <div class="form-section">
                <div class="form-section-title">Warehouse Location(s)</div>
                <div id="locationRows">
                    <?php foreach ($existingLocations as $loc): ?>
                        <div class="row location-row align-items-end mb-2">
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Storage Location <span class="required-field">*</span></label>
                                    <select name="locations[]" class="form-control location-select" data-selected="<?= htmlspecialchars($loc['code']) ?>">
                                        <option value="">Select Location</option>
                                    </select>
                                </div>
                            </div>

                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Quantity at Location</label>
                                    <input type="number" name="location_qty[]" class="form-control" placeholder="e.g., 50" value="<?= htmlspecialchars((string)$loc['qty']) ?>">
                                </div>
                            </div>

                            <div class="col-lg-3 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Zone/Area</label>
                                    <input type="text" name="location_zone[]" class="form-control" placeholder="e.g., Steel Yard East" value="<?= htmlspecialchars($loc['zone']) ?>">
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
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-outline-primary btn-sm" id="addLocationRow">
                    <i class="fas fa-plus me-1"></i> Add Another Location
                </button>
            </div>

            <!-- Product Images -->
            <div class="form-section">
                <div class="form-section-title">Product Images</div>
                <div class="row">
                    <div class="col-lg-12">
                        <div class="form-group">
                            <label>Primary Image</label>
                            <div class="image-upload-area" onclick="document.getElementById('product_image').click()">
                                <input type="file" name="product_image" id="product_image" accept="image/*" style="display: none;" onchange="previewImage(this)">
                                <div id="imagePreview">
                                    <?php if ($imageExists): ?>
                                        <img src="<?= str_replace('assets/', 'uploads/', $assets_path) . 'product_images/' . rawurlencode($existingImage) ?>" alt="Current image" style="max-width: 200px; max-height: 200px; border-radius: 8px;">
                                        <p style="margin-top: 8px; color: #666; font-size: 12px;">Click to change image</p>
                                    <?php else: ?>
                                        <img src="<?= $assets_path ?>img/icons/upload.svg" alt="upload" style="width: 48px; margin-bottom: 12px;">
                                        <h4>Drag and drop or click to upload</h4>
                                        <p style="color: #999; font-size: 12px;">Supports: JPG, PNG, GIF (Max 5MB)</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div class="row">
                <div class="col-lg-12">
                    <div class="form-group" style="text-align: right; margin-top: 20px;">
                        <button type="submit" name="update" class="btn btn-submit me-2">Update Product</button>
                        <a href="productlist.php" class="btn btn-cancel">Cancel</a>
                    </div>
                </div>
            </div>

        </form>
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
const currentCategoryId = <?= (int)($product['category_id'] ?? 0) ?>;
const currentSubcategoryId = <?= (int)($product['subcategory_id'] ?? 0) ?>;

function escapeAttr(str) {
    return String(str ?? '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
}

function escapeHtml(str) {
    return String(str ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
}

function loadCategoryOptions() {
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

        if (currentCategoryId) {
            catSelect.val(String(currentCategoryId));
        }
        catSelect.trigger('change.select2');
        populateSubcategoryOptions(currentCategoryId, currentSubcategoryId);
    });
}

function populateSubcategoryOptions(categoryId, selectedSubcategoryId) {
    const subcatSelect = $('#subcategory_select');
    subcatSelect.empty().append('<option value="">Select Sub-Category</option>');

    const category = categoriesData.find(cat => String(cat.id) === String(categoryId));
    if (category) {
        (category.subcategories || []).forEach(sub => {
            subcatSelect.append(`<option value="${sub.id}">${escapeHtml(sub.name)}</option>`);
        });
    }
    if (selectedSubcategoryId) {
        subcatSelect.val(String(selectedSubcategoryId));
    }
    subcatSelect.trigger('change.select2');
}

let locationOptionsHtml = '<option value="">Select Location</option>';

function loadLocationOptions() {
    $.getJSON('/api/get_locations.php', function(res) {
        if (res.status !== 'success') {
            return;
        }
        let html = '<option value="">Select Location</option>';
        (res.data || []).forEach(loc => {
            html += `<option value="${escapeAttr(loc.location_code)}">${escapeHtml(loc.location_code)}</option>`;
        });
        locationOptionsHtml = html;
        $('.location-select').each(function() {
            const selectedVal = $(this).data('selected') || '';
            $(this).html(locationOptionsHtml).val(selectedVal);
        });
    });
}

function updateRemoveLocationButtons() {
    const $rows = $('#locationRows .location-row');
    $rows.find('.btn-remove-location').toggle($rows.length > 1);
}

function addLocationRow() {
    const $newRow = $('#locationRows .location-row').first().clone();
    $newRow.find('.location-select').removeAttr('data-selected').html(locationOptionsHtml).val('');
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

    // Load subcategories when the user changes category
    $('#category_select').on('change', function() {
        populateSubcategoryOptions($(this).val(), null);
    });

    // Form submission
    $('#productForm').on('submit', function(e) {
        e.preventDefault();

        // Validate measurement method selection
        const measurementMethod = $('input[name="measurement_method"]:checked').val();
        if (!measurementMethod) {
            alert('Please select a measurement method');
            return false;
        }

        // Auto-sync selling price when base_price changes (unless user manually edited selling_price)
        const basePriceVal = parseFloat($('#base_price').val()) || 0;
        let sellingPriceInput = $('#selling_price');
        if (!sellingPriceInput.data('manuallyEdited') || !sellingPriceInput.val() || parseFloat(sellingPriceInput.val()) <= 0) {
            sellingPriceInput.val(basePriceVal);
        }

        const formData = new FormData(this);
        const submitBtn = $(this).find('button[type="submit"]');
        submitBtn.prop('disabled', true);

        $.ajax({
            url: '/api/update_full_product.php',
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json'
        }).done(function(res) {
            if (res.status === 'success') {
                window.location.href = 'productlist.php';
            } else {
                alert('Error: ' + res.message);
                submitBtn.prop('disabled', false);
            }
        }).fail(function() {
            alert('Failed to update product.');
            submitBtn.prop('disabled', false);
        });
    });

    $('#selling_price').on('input', function() { $(this).data('manuallyEdited', true); });
    $('#weight_per_piece, #base_price').on('input', updateWeightCostPreview);
    updateWeightCostPreview();
});

function updateWeightCostPreview() {
    const method = $('input[name="measurement_method"]:checked').val();
    const wt = parseFloat($('#weight_per_piece').val()) || 0;
    const rate = parseFloat($('#base_price').val()) || 0;

    if (method === 'weight_x_cost' && wt > 0 && rate > 0) {
        const pieceCost = (wt * rate).toFixed(2);
        $('#previewCalculatedPrice').text('₹' + pieceCost);
        $('#previewFormula').text(wt + ' kg × ₹' + rate.toFixed(2) + '/kg');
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
