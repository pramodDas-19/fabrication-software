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
        <h4>Add Product</h4>
        <h6>Create new product with complete profile</h6>
    </div>
</div>

<div class="card">
    <div class="card-body">
        <form id="productForm" method="post" enctype="multipart/form-data">
            
            <!-- Basic Information -->
            <div class="form-section">
                <div class="form-section-title">Basic Information</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Category <span class="required-field">*</span></label>
                            <select name="category_id" id="category_select" class="form-control select2" required>
                                <option value="">Select Category</option>
                                <option value="1">Structural Steel</option>
                                <option value="2">Pipes & Tubes</option>
                                <option value="3">Fasteners</option>
                                <option value="4">Flat Sheets</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Sub-Category <span class="required-field">*</span></label>
                            <select name="subcategory_id" id="subcategory_select" class="form-control select2" required>
                                <option value="">Select Sub-Category</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Product Name <span class="required-field">*</span></label>
                            <input type="text" name="product_name" class="form-control" required placeholder="e.g., MS Channel 100x50mm">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Brand</label>
                            <input type="text" name="brand" class="form-control" placeholder="e.g., Tata Steel, JSW">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Quality / Grade</label>
                            <input type="text" name="quality_grade" class="form-control" placeholder="e.g., Grade A, Mild Steel, IS 2062">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Measurement Method -->
            <div class="form-section">
                <div class="form-section-title">Measurement Method</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_piece', this)">
                            <div class="measurement-method-title">Per Piece</div>
                            <div class="measurement-method-desc">Individual units (nuts, bolts, sheets)</div>
                            <input type="radio" name="measurement_method" value="per_piece" style="display: none;">
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_meter', this)">
                            <div class="measurement-method-title">Per Running Meter</div>
                            <div class="measurement-method-desc">Length-based (pipes, channels, angles)</div>
                            <input type="radio" name="measurement_method" value="per_meter" style="display: none;">
                        </div>
                    </div>
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="measurement-method-card" onclick="selectMeasurementMethod('per_foot', this)">
                            <div class="measurement-method-title">Per Running Feet</div>
                            <div class="measurement-method-desc">Custom length materials</div>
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
                            <input type="text" name="size" class="form-control" required placeholder="e.g., 100x50mm, 6.0 Meters">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Standard Size</label>
                            <input type="text" name="standard_size" class="form-control" placeholder="e.g., 6.0 Meters, 18 Feet">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Weight per Piece (kg)</label>
                            <input type="number" step="0.01" name="weight_per_piece" class="form-control" placeholder="e.g., 57.0">
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Specifications</label>
                            <textarea name="specifications" class="form-control" rows="2" placeholder="e.g., IS 2062 Grade E250, ASTM standards"></textarea>
                        </div>
                    </div>

                    <div class="col-lg-6 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Colour</label>
                            <input type="text" name="colour" class="form-control" placeholder="e.g., Galvanized, Black, Red">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pricing -->
            <div class="form-section">
                <div class="form-section-title">Pricing</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Base Price <span class="required-field">*</span></label>
                            <input type="number" step="0.01" name="base_price" class="form-control" required placeholder="₹">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Selling Price <span class="required-field">*</span></label>
                            <input type="number" step="0.01" name="selling_price" class="form-control" required placeholder="₹">
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Price Unit</label>
                            <select name="price_unit" class="form-control">
                                <option value="per_piece">Per Piece</option>
                                <option value="per_kg">Per Kg</option>
                                <option value="per_meter">Per Meter</option>
                                <option value="per_foot">Per Foot</option>
                                <option value="per_ton">Per Ton</option>
                            </select>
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
                <div class="form-section-title">Warehouse Location</div>
                <div class="row">
                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Storage Location <span class="required-field">*</span></label>
                            <select name="storage_location" class="form-control" required>
                                <option value="">Select Location</option>
                                <option value="A1">Row A - Location A1 (Steel Pipes)</option>
                                <option value="A2">Row A - Location A2 (Steel Pipes)</option>
                                <option value="A3">Row A - Location A3 (Steel Pipes)</option>
                                <option value="B1">Row B - Location B1 (Fasteners)</option>
                                <option value="B2">Row B - Location B2 (Fasteners)</option>
                                <option value="B3">Row B - Location B3 (Fasteners)</option>
                                <option value="C1">Row C - Location C1 (Plates/Sheets)</option>
                                <option value="C2">Row C - Location C2 (Plates/Sheets)</option>
                                <option value="C3">Row C - Location C3 (Plates/Sheets)</option>
                            </select>
                        </div>
                    </div>

                    <div class="col-lg-4 col-sm-6 col-12">
                        <div class="form-group">
                            <label>Zone/Area</label>
                            <input type="text" name="zone" class="form-control" placeholder="e.g., Steel Yard East">
                        </div>
                    </div>
                </div>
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
                                    <img src="<?= $assets_path ?>img/icons/upload.svg" alt="upload" style="width: 48px; margin-bottom: 12px;">
                                    <h4>Drag and drop or click to upload</h4>
                                    <p style="color: #999; font-size: 12px;">Supports: JPG, PNG, GIF (Max 5MB)</p>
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
                        <button type="submit" name="add" class="btn btn-submit me-2">Save Product</button>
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
$(document).ready(function() {
    $('.select2').select2({
        placeholder: "Select an option",
        allowClear: true,
        width: '100%'
    });

    // Load subcategories based on category selection
    $('#category_select').on('change', function() {
        const categoryId = $(this).val();
        const subcategories = {
            '1': [
                {id: 11, name: 'Channels'},
                {id: 12, name: 'Angles'},
                {id: 13, name: 'Beams'}
            ],
            '2': [
                {id: 21, name: 'Mild Steel Pipes'},
                {id: 22, name: 'Seamless Pipes'},
                {id: 23, name: 'Hollow Sections'}
            ],
            '3': [
                {id: 31, name: 'Bolts'},
                {id: 32, name: 'Nuts'},
                {id: 33, name: 'Screws'}
            ],
            '4': [
                {id: 41, name: 'Chequered Plates'},
                {id: 42, name: 'Galvanized Sheets'},
                {id: 43, name: 'Cold Rolled Sheets'}
            ]
        };

        const subcat Select = $('#subcategory_select');
        subcatSelect.empty().append('<option value="">Select Sub-Category</option>');

        if (subcategories[categoryId]) {
            subcategories[categoryId].forEach(sub => {
                subcatSelect.append(`<option value="${sub.id}">${sub.name}</option>`);
            });
        }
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

        // Frontend demo - in production, this would be an AJAX call
        const formData = new FormData(this);
        console.log('Saving product:', Object.fromEntries(formData));
        alert('Product saved successfully (frontend demo)');
        
        // Redirect to product list
        window.location.href = 'productlist.php';
    });
});

function selectMeasurementMethod(method, element) {
    // Remove selected class from all cards
    $('.measurement-method-card').removeClass('selected');
    
    // Add selected class to clicked card
    $(element).addClass('selected');
    
    // Check the radio button
    $(element).find('input[type="radio"]').prop('checked', true);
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
