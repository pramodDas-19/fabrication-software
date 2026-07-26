<?php 
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<link rel="stylesheet" href="../../../public/assets/css/custom.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
   
    /* Step indicator */
    .as-steps{
        display:flex; align-items:center; gap:10px; margin-bottom:20px;
    }
    .as-step{
        display:flex; align-items:center; gap:8px;
        font-size:13px; font-weight:700; color:var(--as-ink-soft);
        padding:8px 14px; border-radius:999px; border:1.5px solid var(--as-line);
        background:var(--as-surface);
    }
    .as-step .num{
        width:20px; height:20px; border-radius:50%; background:var(--as-line);
        color:var(--as-ink-soft); font-size:11.5px; display:flex; align-items:center; justify-content:center;
    }
    .as-step.active{ border-color:var(--as-primary); color:var(--as-primary); background:var(--as-primary-soft); }
    .as-step.active .num{ background:var(--as-primary); color:#fff; }
    .as-step-sep{ width:24px; height:1.5px; background:var(--as-line); }

    .as-card{
        background:var(--as-surface);
        border:1px solid var(--as-line);
        border-radius:var(--as-radius);
        box-shadow:var(--as-shadow);
        overflow:hidden;
        margin-bottom:24px;
    }

    .as-card-head{
        padding:22px 28px;
        border-bottom:1px solid var(--as-line);
        background:linear-gradient(135deg, var(--as-primary-soft), #fbfbff);
    }
    .as-card-head h2{ font-size:16px; font-weight:700; margin:0 0 2px; }
    .as-card-head span{ font-size:13px; color:var(--as-ink-soft); }

    .as-card-body{ padding:28px; }

    .as-grid{
        display:grid;
        grid-template-columns:repeat(3, 1fr);
        gap:20px;
    }
    .as-grid .span-2{ grid-column:span 2; }
    .as-grid .span-3{ grid-column:1 / -1; }

    .as-field{ position:relative; }
    .as-field label{
        display:block; font-size:12.5px; font-weight:600; color:var(--as-ink-soft);
        margin-bottom:7px; letter-spacing:.01em;
    }
    .as-field label .req{ color:var(--as-danger); margin-left:2px; }

    .as-field .form-control,
    .as-field textarea,
    .as-field .select2-container--default .select2-selection--single{
        border:1.5px solid var(--as-line) !important;
        border-radius:var(--as-radius-sm) !important;
        font-size:14px;
        background:#fbfbfd !important;
        color:var(--as-ink);
        height:44px;
        transition:border-color .15s ease, box-shadow .15s ease, background .15s ease;
    }
    .as-field textarea{ height:auto; padding:11px 14px; }
    .as-field .form-control:focus,
    .as-field textarea:focus{
        outline:none;
        border-color:var(--as-primary) !important;
        box-shadow:0 0 0 4px var(--as-primary-soft);
        background:#fff !important;
    }
    .as-field .form-control[readonly]{ color:var(--as-ink-soft); cursor:default; }

    .select2-container--default .select2-selection--single .select2-selection__rendered{
        line-height:44px !important; padding-left:14px !important; color:var(--as-ink);
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow{ height:42px !important; }
    .select2-container--open .select2-dropdown{ border-color:var(--as-primary) !important; }
    .select2-container--default .select2-results__option--highlighted[aria-selected]{
        background:var(--as-primary) !important;
    }

    /* Quantity stepper */
    .quantity-selector.input-group{
        display:flex; align-items:stretch; border:1.5px solid var(--as-line);
        border-radius:var(--as-radius-sm); overflow:hidden; background:#fbfbfd; height:44px;
        flex-wrap:nowrap;
    }
    .quantity-selector .btn-minus,
    .quantity-selector .btn-plus{
        width:44px; border:none; background:transparent; font-size:18px; font-weight:700;
        color:var(--as-ink-soft); cursor:pointer; transition:.15s ease; border-radius:0 !important;
    }
    .quantity-selector .btn-minus:hover,
    .quantity-selector .btn-plus:hover{ background:var(--as-primary-soft); color:var(--as-primary); }
    .quantity-selector input.form-control{
        flex:1; border:none !important; border-left:1.5px solid var(--as-line) !important;
        border-right:1.5px solid var(--as-line) !important;
        text-align:center; font-size:15px; font-weight:700; background:#fff !important; color:var(--as-ink);
        height:auto !important;
    }
    .quantity-selector input.form-control:focus{ box-shadow:none; }

    /* Product row */
    .product-group{ position:relative; }
    .product-group label{ width:100%; position:relative; }
    .add-product-icon{
        position:absolute; right:0; top:-2px; width:22px; height:22px;
        background:var(--as-success); color:#fff; border-radius:6px;
        text-align:center; line-height:22px; text-decoration:none; font-size:13px;
        transition:.15s ease;
    }
    .add-product-icon:hover{ background:#0c7d47; color:#fff; }

    .product-row{
        padding:22px; margin-bottom:18px; border:1px dashed var(--as-line);
        border-radius:var(--as-radius-sm); background:var(--as-bg);
        display:grid; grid-template-columns:repeat(3, 1fr); gap:20px; position:relative;
    }
    .product-row .span-2{ grid-column:span 2; }
    .product-row .span-3{ grid-column:1 / -1; }

    .as-footer{
        display:flex; align-items:center; justify-content:flex-end; gap:12px;
        padding:20px 28px; border-top:1px solid var(--as-line); background:#fbfbfd;
    }
    .as-footer.between{ justify-content:space-between; }
    .as-btn{
        padding:11px 22px; border-radius:10px; font-size:14px; font-weight:700;
        border:1.5px solid transparent; cursor:pointer; transition:.15s ease;
        display:inline-flex; align-items:center; gap:8px;
    }
    .as-btn-cancel{
        background:#fff; color:var(--as-ink-soft); border-color:var(--as-line);
    }
    .as-btn-cancel:hover{ color:var(--as-ink); border-color:#c9cbd8; }
    .as-btn-secondary{
        background:#fff; color:var(--as-ink); border-color:var(--as-line);
    }
    .as-btn-secondary:hover{ border-color:#c9cbd8; }
    .as-btn-info{
        background:var(--as-primary-soft); color:var(--as-primary); border-color:var(--as-primary-soft);
    }
    .as-btn-info:hover{ filter:brightness(0.97); }
    .as-btn-danger{
        background:var(--as-danger-soft); color:var(--as-danger); border-color:var(--as-danger-soft);
        padding:8px 16px; font-size:13px;
    }
    .as-btn-danger:hover{ filter:brightness(0.97); }
    .as-btn-submit{
        background:linear-gradient(135deg, #185A9E 0%, #ED812F 100%);
        color:#fff; box-shadow:0 10px 24px -10px rgba(67,56,202,.55);
    }
    .as-btn-submit:hover{ filter:brightness(1.05); transform:translateY(-1px); }

    @media (max-width: 900px){
        .as-grid, .product-row{ grid-template-columns:repeat(2, 1fr); }
        .as-grid .span-2, .product-row .span-2{ grid-column:span 2; }
    }
    @media (max-width: 600px){
        .as-grid, .product-row{ grid-template-columns:1fr; }
        .as-grid .span-2, .as-grid .span-3,
        .product-row .span-2, .product-row .span-3{ grid-column:1 / -1; }
    }
</style>
<body>
<div id="global-loader">
<div class="whirly-loader"> </div>
</div>

<div class="main-wrapper">

<?php include __DIR__ . '/../partials/header.php';?>

<?php include __DIR__ . '/../partials/sidebar.php';?>

<div class="page-wrapper">
<div class="content">

<div class="add-stock-page">
<div class="as-container">

    <div class="as-header">
        <div>
            <p class="eyebrow">Inventory</p>
            <h1>Add Invoice</h1>
            <p>Restocking Material Entry</p>
        </div>
    </div>

    <div class="as-steps">
        <div class="as-step active" id="stepIndicator1"><span class="num">1</span> Invoice &amp; Driver Details</div>
        <div class="as-step-sep"></div>
        <div class="as-step" id="stepIndicator2"><span class="num">2</span> Product Details</div>
    </div>

    <form method="post" action="purchase_invoice_save.php">
      <!-- Step 1: Invoice & Driver Details -->
      <div id="step1">
        <div class="as-card">
            <div class="as-card-head">
                <h2>Invoice &amp; Driver Details</h2>
                <span>Fields marked with * are required</span>
            </div>
            <div class="as-card-body">
                <div class="as-grid">

                    <div class="as-field">
                        <label>Party Name<span class="req">*</span></label>
                        <input type="text" name="party_name" required class="form-control">
                    </div>

                    <div class="as-field">
                        <label>Invoice Date<span class="req">*</span></label>
                        <input type="date" name="invoice_date" required class="form-control">
                    </div>

                    <div class="as-field">
                        <label>Invoice Number<span class="req">*</span></label>
                        <input type="text" name="invoice_no" required class="form-control">
                    </div>

                    <div class="as-field span-3">
                        <label>Delivery Details<span class="req">*</span></label>
                        <textarea name="delivery_details" rows="2" class="form-control" required></textarea>
                    </div>

                    <div class="as-field">
                        <label>Driver Name<span class="req">*</span></label>
                        <input type="text" name="driver_name" class="form-control" required>
                    </div>

                    <div class="as-field">
                        <label>Vehicle Number<span class="req">*</span></label>
                        <input type="text" name="vehicle_no" class="form-control" required>
                    </div>

                    <div class="as-field">
                        <label>Driver Contact</label>
                        <input type="text" name="driver_contact" class="form-control">
                    </div>

                </div>
            </div>
            <div class="as-footer">
                <button type="button" class="as-btn as-btn-submit" onclick="goToStep2()">Proceed to Product Details</button>
            </div>
        </div>
      </div>

      <!-- Step 2: Product Details (Hidden Initially) -->
      <div id="step2" style="display:none;">
        <div class="as-card">
            <div class="as-card-head">
                <h2>Product Details</h2>
                <span>Add each product being received in this invoice</span>
            </div>
            <div class="as-card-body">
                <div id="product-container">
                    <!-- Product Row Template -->
                    <div class="product-row">

                        <div class="as-field product-group">
                            <label>
                                Product <span class="req">*</span>
                                <a href="#" id="openProductModal" class="add-product-icon">
                                    <i class="fas fa-plus"></i>
                                </a>
                            </label>
                            <select name="product_id[]" class="select form-control product-select" required>
                                <option value="">Choose Product</option>
                                <?php
                                $result = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
                                while ($row = $result->fetch_assoc()) {
                                    echo "<option value='{$row['product_id']}'>{$row['product_name']}</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="as-field">
                            <label>Mode of Calculation <span class="req">*</span></label>
                            <input type="text" name="mode[]" class="form-control" readonly>
                        </div>

                        <div class="as-field">
                            <label>Quantity <span class="req">*</span></label>
                            <div class="input-group quantity-selector">
                                <button type="button" class="btn btn-outline-secondary btn-minus">−</button>
                                <input type="text" name="quantity[]" class="form-control text-center" value="0" readonly>
                                <button type="button" class="btn btn-outline-secondary btn-plus">+</button>
                            </div>
                        </div>

                        <div class="as-field">
                            <label>Size <span class="req">*</span></label>
                            <input type="text" name="size[]" class="form-control" readonly>
                        </div>

                        <div class="as-field">
                            <label>Weight <span class="req">*</span></label>
                            <input type="text" name="weight[]" class="form-control" readonly>
                            <input type="hidden" name="per_unit_weight[]" class="per_unit_weight">
                        </div>

                        <div class="as-field">
                            <label>Price (optional)</label>
                            <input type="text" name="price[]" class="form-control" readonly>
                        </div>

                        <div class="as-field span-3">
                            <label>Additional Info / Description <span class="req">*</span></label>
                            <textarea name="additional_info[]" class="form-control" rows="2"></textarea>
                        </div>

                        <div class="span-3" style="text-align:right;">
                            <button type="button" class="as-btn as-btn-danger btn-remove-row" style="display:none;">Remove</button>
                        </div>
                    </div>
                </div>

                <div style="text-align:right; margin-top:6px;">
                    <button type="button" class="as-btn as-btn-info" id="addProductRow">
                        <i class="fas fa-plus-circle"></i> Add Another Product
                    </button>
                </div>
            </div>

            <div class="as-footer between">
                <button type="button" class="as-btn as-btn-secondary" onclick="backToStep1()">Back</button>
                <button type="submit" name="submit" class="as-btn as-btn-submit">Save Invoice</button>
            </div>
        </div>
      </div>

    </form>

</div>
</div>
</div>

</div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>

<script src="../../../public/assets/js/feather.min.js"></script>

<script src="../../../public/assets/js/jquery.slimscroll.min.js"></script>

<script src="../../../public/assets/js/jquery.dataTables.min.js"></script>
<script src="../../../public/assets/js/dataTables.bootstrap4.min.js"></script>

<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>

<script src="../../../public/assets/plugins/select2/js/select2.min.js"></script>

<script src="../../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../../public/assets/plugins/sweetalert/sweetalerts.min.js"></script>

<script src="../../../public/assets/js/script.js"></script>
<script>
    $(document).on('click', '.btn-plus', function () {
    
        let row = $(this).closest('.product-row');
    
        let input = row.find('input[name="quantity[]"]');
    
        let value = parseInt(input.val()) || 0;
    
        input.val(value + 1).trigger('input');
    
    });
    
    $(document).on('click', '.btn-minus', function () {
    
        let row = $(this).closest('.product-row');
    
        let input = row.find('input[name="quantity[]"]');
    
        let value = parseInt(input.val()) || 0;
    
        if(value > 0){
            input.val(value - 1).trigger('input');
        }
    
    });

$(document).on('click', '#openProductModal', function(e){

    e.preventDefault();

    $('#productModal').modal('show');

});
</script>
<?php include __DIR__ . '/product_modal.php'; ?>
<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>

<script>
function goToStep2() {
  document.getElementById("step1").style.display = "none";
  document.getElementById("step2").style.display = "block";
  document.getElementById("stepIndicator1").classList.remove("active");
  document.getElementById("stepIndicator2").classList.add("active");
}
function backToStep1() {
  document.getElementById("step2").style.display = "none";
  document.getElementById("step1").style.display = "block";
  document.getElementById("stepIndicator2").classList.remove("active");
  document.getElementById("stepIndicator1").classList.add("active");
}

function calculateWeight(row) {
  let qty = parseFloat(row.find('input[name="quantity[]"]').val()) || 0;
  let perUnitWeight = parseFloat(row.find('.per_unit_weight').val()) || 0;
  let totalWeight = qty * perUnitWeight;
  row.find('input[name="weight[]"]').val(totalWeight.toFixed(2));
}

$(document).ready(function () {
  // Initial select2 activation
  $('.select').select2({
    placeholder: "Select or type product name",
    allowClear: true,
    width: '100%'
  });

  // Reinitialize on dynamic row addition
  $('#addProductRow').on('click', function () {
    $.ajax({
      url: '../../../api/get_product_row_template.php',
      type: 'GET',
      success: function (html) {
        $('#product-container').append(html);

        // Re-initialize select2 for newly added select boxes
        $('.select').select2({
          placeholder: "Select or type product name",
          allowClear: true,
          width: '100%'
        });
      }
    });
  });
});

// When quantity input changes (manual or via +/-)
$(document).on('input', 'input[name="quantity[]"]', function () {
  let row = $(this).closest('.product-row');
  calculateWeight(row);
});

$(document).on('click', '#addProductRowTop', function () {
    $('#addProductRow').click();
});

// Remove product row
$(document).on('click', '.btn-remove-row', function () {
  $(this).closest('.product-row').remove();
});

// AJAX-based autofill when product is selected (for dynamic product rows)
$(document).on('change', '.product-select', function () {
  var row = $(this).closest('.product-row');
  var productId = $(this).val();

  if (productId !== '') {
    $.ajax({
      url: '../../../api/get_product_details.php',
      type: 'GET',
      data: { product_id: productId },
      dataType: 'json',
      success: function (data) {
        row.find('input[name="mode[]"]').val(data.mode || '');
        row.find('.per_unit_weight').val(data.weight || '0');

        let unitWeight = parseFloat(data.weight || 0);

        row.find('input[name="quantity[]"]').val(0);
        row.find('input[name="weight[]"]').val("0.00");

        row.find('input[name="price[]"]').val(data.price || '');
        row.find('input[name="size[]"]').val(data.size || '');
      },
      error: function () {
        alert('Could not fetch product details.');
      }
    });
  }
});
</script>
</body>
</html>