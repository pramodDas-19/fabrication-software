<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];
?>
<?php
include __DIR__ . '/../../config/db.php';
$selected_customer = $_GET['new_customer'] ?? '';
?>


<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<style>
    .stock-warning {
        color: #dc3545;
        font-size: 11px;
        display: block;
        margin-top: 2px;
    }
    .product_row.row-danger {
        background-color: #ffe3e3;
        border-radius: 4px;
    }
</style>
</head>
<body>
<div id="global-loader">
<div class="whirly-loader"> </div>
</div>

<div class="main-wrapper">

<div class="header">

<div class="header-left active">
<a href="index.html" class="logo">
<img src="../../public/../../public/assets/img/logo.png" alt="">
</a>
<a href="index.html" class="logo-small">
<img src="../../public/../../public/assets/img/logo-small.png" alt="">
</a>
<a id="toggle_btn" href="javascript:void(0);">
</a>
</div>

<a id="mobile_btn" class="mobile_btn" href="#sidebar">
<span class="bar-icon">
<span></span>
<span></span>
<span></span>
</span>
</a>

<ul class="nav user-menu">

<li class="nav-item">
<div class="top-nav-search">
<a href="javascript:void(0);" class="responsive-search">
<i class="fa fa-search"></i>
</a>
<form action="#">
<div class="searchinputs">
<input type="text" placeholder="Search Here ...">
<div class="search-addon">
<span><img src="../../public/../../public/assets/img/icons/closes.svg" alt="img"></span>
</div>
</div>
<a class="btn" id="searchdiv"><img src="../../public/assets/img/icons/search.svg" alt="img"></a>
</form>
</div>
</li>


<li class="nav-item dropdown has-arrow flag-nav">
<a class="nav-link dropdown-toggle" data-bs-toggle="dropdown" href="javascript:void(0);" role="button">
<img src="../../public/assets/img/flags/us1.png" alt="" height="20">
</a>
<div class="dropdown-menu dropdown-menu-right">
<a href="javascript:void(0);" class="dropdown-item">
<img src="../../public/assets/img/flags/us.png" alt="" height="16"> English
</a>
<a href="javascript:void(0);" class="dropdown-item">
<img src="../../public/assets/img/flags/fr.png" alt="" height="16"> French
</a>
<a href="javascript:void(0);" class="dropdown-item">
<img src="../../public/assets/img/flags/es.png" alt="" height="16"> Spanish
</a>
<a href="javascript:void(0);" class="dropdown-item">
<img src="../../public/assets/img/flags/de.png" alt="" height="16"> German
</a>
</div>
</li>


<li class="nav-item dropdown">
<a href="javascript:void(0);" class="dropdown-toggle nav-link" data-bs-toggle="dropdown">
<img src="../../public/assets/img/icons/notification-bing.svg" alt="img"> <span class="badge rounded-pill">4</span>
</a>
<div class="dropdown-menu notifications">
<div class="topnav-dropdown-header">
<span class="notification-title">Notifications</span>
<a href="javascript:void(0)" class="clear-noti"> Clear All </a>
</div>
<div class="noti-content">
<ul class="notification-list">
<li class="notification-message">
<a href="activities.html">
<div class="media d-flex">
<span class="avatar shrink-0">
<img alt="" src="../../public/assets/img/profiles/avatar-02.jpg">
</span>
<div class="media-body grow">
<p class="noti-details"><span class="noti-title">John Doe</span> added new task <span class="noti-title">Patient appointment booking</span></p>
<p class="noti-time"><span class="notification-time">4 mins ago</span></p>
</div>
</div>
</a>
</li>
<li class="notification-message">
<a href="activities.html">
<div class="media d-flex">
<span class="avatar shrink-0">
<img alt="" src="../../public/assets/img/profiles/avatar-03.jpg">
</span>
<div class="media-body grow">
<p class="noti-details"><span class="noti-title">Tarah Shropshire</span> changed the task name <span class="noti-title">Appointment booking with payment gateway</span></p>
<p class="noti-time"><span class="notification-time">6 mins ago</span></p>
</div>
</div>
</a>
</li>
<li class="notification-message">
<a href="activities.html">
<div class="media d-flex">
<span class="avatar shrink-0">
<img alt="" src="../../public/assets/img/profiles/avatar-06.jpg">
</span>
<div class="media-body grow">
<p class="noti-details"><span class="noti-title">Misty Tison</span> added <span class="noti-title">Domenic Houston</span> and <span class="noti-title">Claire Mapes</span> to project <span class="noti-title">Doctor available module</span></p>
<p class="noti-time"><span class="notification-time">8 mins ago</span></p>
</div>
</div>
</a>
</li>
<li class="notification-message">
<a href="activities.html">
<div class="media d-flex">
<span class="avatar shrink-0">
<img alt="" src="../../public/assets/img/profiles/avatar-17.jpg">
</span>
<div class="media-body grow">
<p class="noti-details"><span class="noti-title">Rolland Webber</span> completed task <span class="noti-title">Patient and Doctor video conferencing</span></p>
<p class="noti-time"><span class="notification-time">12 mins ago</span></p>
</div>
</div>
</a>
</li>
<li class="notification-message">
<a href="activities.html">
<div class="media d-flex">
<span class="avatar shrink-0">
<img alt="" src="../../public/assets/img/profiles/avatar-13.jpg">
</span>
<div class="media-body grow">
<p class="noti-details"><span class="noti-title">Bernardo Galaviz</span> added new task <span class="noti-title">Private chat module</span></p>
<p class="noti-time"><span class="notification-time">2 days ago</span></p>
</div>
</div>
</a>
</li>
</ul>
</div>
<div class="topnav-dropdown-footer">
<a href="activities.html">View all Notifications</a>
</div>
</div>
</li>

<li class="nav-item dropdown has-arrow main-drop">
<a href="javascript:void(0);" class="dropdown-toggle nav-link userset" data-bs-toggle="dropdown">
<span class="user-img"><img src="../../public/assets/img/profiles/avator1.jpg" alt="">
<span class="status online"></span></span>
</a>
<div class="dropdown-menu menu-drop-user">
<div class="profilename">
<div class="profileset">
<span class="user-img"><img src="../../public/assets/img/profiles/avator1.jpg" alt="">
<span class="status online"></span></span>
<div class="profilesets">
<h6>John Doe</h6>
<h5>Admin</h5>
</div>
</div>
<hr class="m-0">
<a class="dropdown-item" href="profile.html"> <i class="me-2" data-feather="user"></i> My Profile</a>
<a class="dropdown-item" href="generalsettings.html"><i class="me-2" data-feather="settings"></i>Settings</a>
<hr class="m-0">
<a class="dropdown-item logout pb-0" href="signin.html"><img src="../../public/assets/img/icons/log-out.svg" class="me-2" alt="img">Logout</a>
</div>
</div>
</li>
</ul>


<div class="dropdown mobile-user-menu">
<a href="javascript:void(0);" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"><i class="fa fa-ellipsis-v"></i></a>
<div class="dropdown-menu dropdown-menu-right">
<a class="dropdown-item" href="profile.html">My Profile</a>
<a class="dropdown-item" href="generalsettings.html">Settings</a>
<a class="dropdown-item" href="signin.html">Logout</a>
</div>
</div>

</div>


<?php include __DIR__ . '/../partials/sidebar.php';?>

<div class="page-wrapper">
<div class="content">
<div class="page-header">
  <div class="page-title">
    <h4>Quotation Add</h4>
    <h6>Add / Update Quotation</h6>
  </div>
</div>

  <div class="card">
        <div class="card-body">
          <?php if ($selected_customer): ?>
            <div class="alert alert-success">Customer added successfully!</div>
          <?php endif; ?>

          <form action="quotation_save.php" method="post" id="quotationForm">
            <div class="row">
              <!-- Customer Dropdown with + icon -->
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Customer Name</label>
                  <div class="row">
                    <div class="col-lg-10 col-sm-10 col-10">
                      <select name="client_id" class="form-control" id="customer_select" required>
                        <option value="">Select Customer</option>
                        <?php
                        $res = $conn->query("SELECT id, name FROM customers");
                        if ($res) {
                            while ($row = $res->fetch_assoc()) {
                                $selected = ($row['id'] == $selected_customer) ? 'selected' : '';
                                echo "<option value='{$row['id']}' $selected>{$row['name']}</option>";
                            }
                        }
                        ?>
                      </select>
                    </div>
                    <div class="col-lg-2 col-sm-2 col-2 ps-0">
                      <div class="add-icon">
                        <a href="add_customer.php">
                          <img src="../../public/assets/img/icons/plus1.svg" alt="Add" title="Add New Customer">
                        </a>
                      </div>
                    </div>
                  </div>
                </div>
              </div>

              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Phone</label>
                  <input type="text" name="client_phone" id="client_phone" class="form-control" readonly>
                </div>
              </div>

              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Company</label>
                  <input type="text" name="client_company" id="client_company" class="form-control" readonly>
                </div>
              </div>

              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Contact Person</label>
                  <input type="text" name="contact_person" id="contact_person" class="form-control" readonly>
                </div>
              </div>

              <div class="col-lg-8 col-sm-6 col-12">
                <div class="form-group">
                  <label>Address</label>
                  <textarea name="client_address" id="client_address" class="form-control" readonly></textarea>
                </div>
              </div>

              <div class="col-lg-12">
                <div class="form-group">
                  <label>Additional Info</label>
                  <textarea name="additional_info" id="additional_info" class="form-control" readonly></textarea>
                </div>
              </div>

<!-- Product Entry Section -->
<div class="table-responsive">
<table class="table" id="quotationProductsTable">
  <thead>
    <tr>
      <th style="min-width:220px;">Product Name</th>
      <th style="min-width:110px;">Calc. Mode</th>
      <th style="min-width:80px;">Qty</th>
      <th style="min-width:110px;">Base Price</th>
      <th style="min-width:80px;">+/-</th>
      <th style="min-width:110px;">Final Price</th>
      <th style="min-width:110px;">Subtotal</th>
      <th></th>
    </tr>
  </thead>
  <tbody id="product_rows">
    <tr class="product_row">
      <!-- Product Name Search -->
      <td>
        <div class="input-groupicon">
          <select name="product_id[]" class="form-control product_select" required>
            <option value="">Select Product</option>
            <?php
              $products = $conn->query("SELECT product_id, product_name FROM products");
              if ($products) {
                while ($p = $products->fetch_assoc()) {
                  echo "<option value='{$p['product_id']}'>{$p['product_name']}</option>";
                }
              }
            ?>
          </select>
          <div class="addonset">
            <img src="../../public/assets/img/icons/scanners.svg" alt="Scan">
          </div>
        </div>
        <!-- Stock: tracked internally for validation, not shown to the user -->
        <input type="hidden" class="stock_display">
      </td>

      <!-- Calculation Mode: auto-filled from the product, not user-picked -->
      <td>
        <input type="text" name="mode[]" class="form-control calc_mode" readonly placeholder="Auto">
      </td>

      <!-- Quantity -->
      <td>
        <input type="number" name="quantity[]" class="form-control qty" min="1" required>
        <span class="stock-warning" style="display:none;">Exceeds stock!</span>
      </td>

      <!-- Base Price -->
      <td>
        <input type="text" name="base_price[]" class="form-control base_price" readonly>
      </td>

      <!-- +/- Adjustment: markup (+) or discount (-) applied to base price -->
      <td>
        <input type="number" step="0.01" name="adjustment[]" class="form-control adjustment" value="0" title="Positive = markup, Negative = discount off base price">
      </td>

      <!-- Final Price: auto = base + adjustment, still editable -->
      <td>
        <input type="text" name="final_price[]" class="form-control final_price">
      </td>

      <!-- Subtotal: final_price * qty, read-only, auto-calculated -->
      <td>
        <input type="text" name="subtotal[]" class="form-control subtotal" readonly>
      </td>

      <!-- Remove row -->
      <td>
        <button type="button" class="btn btn-danger remove_row">×</button>
      </td>
    </tr>
  </tbody>
</table>
</div>

<div class="text-end my-2">
  <button type="button" class="btn btn-sm btn-secondary" id="add_product">+ Add Product</button>
</div>

<!-- Margin & Discount -->
<div class="row">
  <div class="col-lg-3">
    <div class="form-group">
      <label>Margin %</label>
      <input type="number" name="margin" id="margin" class="form-control" step="0.01" value="0">
    </div>
  </div>
  <div class="col-lg-3">
    <div class="form-group">
      <label>Discount %</label>
      <input type="number" name="discount" id="discount" class="form-control" step="0.01" value="0">
    </div>
  </div>
</div>

<!-- Follow-up -->
<div class="row">
  <div class="col-lg-3">
    <div class="form-group">
      <label>Follow-up Date</label>
      <input type="date" name="followup_date" class="form-control">
    </div>
  </div>
  <div class="col-lg-3">
    <div class="form-group">
      <label>Follow-up Method</label>
      <select name="method" class="form-control">
        <option value="call">Call</option>
        <option value="email">Email</option>
        <option value="message">Message</option>
      </select>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="form-group">
      <label>Follow-up Notes</label>
      <input type="text" name="notes" class="form-control">
    </div>
  </div>
</div>

<!-- Order summary -->
<div class="row">
  <div class="col-lg-12">
    <div class="total-order">
      <ul>
        <li>
          <h4>Items Subtotal</h4>
          <h5>$ <span id="itemsSubtotal">0.00</span></h5>
        </li>
        <li>
          <h4>Margin</h4>
          <h5>$ <span id="marginAmt">0.00</span></h5>
        </li>
        <li>
          <h4>Discount</h4>
          <h5>$ <span id="discountAmt">0.00</span></h5>
        </li>
        <li class="total">
          <h4>Grand Total</h4>
          <h5>$ <span id="grandTotalAmt">0.00</span></h5>
        </li>
      </ul>
    </div>
  </div>
</div>

<input type="hidden" name="grand_total" id="grand_total_input">

<div class="text-end mt-3">
  <button type="submit" name="save_draft" class="btn btn-warning">Save as Draft</button>
  <button type="submit" name="save_final" class="btn btn-success" id="finalizeBtn">Save & Finalize</button>
</div>

</form>
</div>
</div>
</div>
</div>
</div>


<script src="../../public/assets/js/jquery-3.6.0.min.js"></script>

<script src="../../public/assets/js/feather.min.js"></script>

<script src="../../public/assets/js/jquery.slimscroll.min.js"></script>

<script src="../../public/assets/js/jquery.dataTables.min.js"></script>
<script src="../../public/assets/js/dataTables.bootstrap4.min.js"></script>

<script src="../../public/assets/js/bootstrap.bundle.min.js"></script>

<script src="../../public/assets/plugins/select2/js/select2.min.js"></script>

<script src="../../public/assets/js/moment.min.js"></script>
<script src="../../public/assets/js/bootstrap-datetimepicker.min.js"></script>

<script src="../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../public/assets/plugins/sweetalert/sweetalerts.min.js"></script>

<script src="../../public/assets/js/script.js"></script>
<script>
// ---- Product selected: fetch base price, calculation mode, and stock together ----
$(document).on('change', '.product_select', function () {
  const row = $(this).closest('.product_row');
  const productId = $(this).val();

  if (!productId) {
    row.find('.base_price, .calc_mode, .stock_display, .final_price, .subtotal').val('');
    row.data('stock', 0);
    return;
  }

  $.getJSON('get_price.php', { product_id: productId }, function (data) {
    // Expected response: { rate: "123.00", calculation_mode: "Per Piece", stock: 45 }
    const basePrice = parseFloat(data.rate) || 0;
    const stock = parseFloat(data.stock) || 0;

    row.find('.base_price').val(basePrice.toFixed(2));
    row.find('.calc_mode').val(data.calculation_mode || '');
    row.find('.stock_display').val(stock);
    row.data('stock', stock);

    const adj = parseFloat(row.find('.adjustment').val()) || 0;
    row.find('.final_price').val((basePrice + adj).toFixed(2));

    recalcRow(row);
  }).fail(function () {
    alert('Could not fetch product details. Please try again.');
  });
});

// ---- Adjustment changes final price ----
$(document).on('input', '.adjustment', function () {
  const row = $(this).closest('.product_row');
  const base = parseFloat(row.find('.base_price').val()) || 0;
  const adj = parseFloat($(this).val()) || 0;
  row.find('.final_price').val((base + adj).toFixed(2));
  recalcRow(row);
});

// ---- Final price or qty changes: recompute subtotal + stock check ----
$(document).on('input', '.final_price, .qty', function () {
  const row = $(this).closest('.product_row');
  recalcRow(row);
});

function recalcRow(row) {
  const finalPrice = parseFloat(row.find('.final_price').val()) || 0;
  const qty = parseFloat(row.find('.qty').val()) || 0;
  const stock = parseFloat(row.data('stock')) || 0;

  const subtotal = finalPrice * qty;
  row.find('.subtotal').val(subtotal.toFixed(2));

  if (qty > stock && row.find('.product_select').val()) {
    row.addClass('row-danger');
    row.find('.stock-warning').show();
  } else {
    row.removeClass('row-danger');
    row.find('.stock-warning').hide();
  }

  recalcAll();
}

function recalcAll() {
  let subtotalSum = 0;
  $('.product_row').each(function () {
    subtotalSum += parseFloat($(this).find('.subtotal').val()) || 0;
  });

  const marginPercent = parseFloat($('#margin').val()) || 0;
  const discountPercent = parseFloat($('#discount').val()) || 0;

  const marginAmt = subtotalSum * (marginPercent / 100);
  const discountAmt = subtotalSum * (discountPercent / 100);
  const grandTotal = subtotalSum + marginAmt - discountAmt;

  $('#itemsSubtotal').text(subtotalSum.toFixed(2));
  $('#marginAmt').text(marginAmt.toFixed(2));
  $('#discountAmt').text(discountAmt.toFixed(2));
  $('#grandTotalAmt').text(grandTotal.toFixed(2));
  $('#grand_total_input').val(grandTotal.toFixed(2));
}

$('#margin, #discount').on('input', recalcAll);

// ---- Add a new blank product row ----
$('#add_product').click(function () {
  let row = $('.product_row:first').clone();
  row.find('input').val('');
  row.find('select').val('');
  row.find('.stock-warning').hide();
  row.removeClass('row-danger');
  row.removeData('stock');
  $('#product_rows').append(row);
});

// ---- Remove a row ----
$(document).on('click', '.remove_row', function () {
  if ($('.product_row').length > 1) {
    $(this).closest('.product_row').remove();
    recalcAll();
  }
});

// ---- Block submit if any row exceeds available stock ----
$('#quotationForm').on('submit', function (e) {
  let hasStockIssue = false;
  $('.product_row').each(function () {
    const qty = parseFloat($(this).find('.qty').val()) || 0;
    const stock = parseFloat($(this).data('stock')) || 0;
    if ($(this).find('.product_select').val() && qty > stock) {
      hasStockIssue = true;
    }
  });

  if (hasStockIssue) {
    e.preventDefault();
    alert('One or more products exceed available stock. Please adjust quantity before submitting.');
  }
});
</script>
<script>
$(document).ready(function() {
    $('#customer_select').on('change', function() {
        var customerId = $(this).val();
        console.log('Selected customer ID:', customerId);
        
        if (customerId) {
            $.ajax({
                url: 'get_customer.php',
                type: 'GET',
                data: { id: customerId },
                dataType: 'json',
                success: function(response) {
                    console.log('Success response:', response);
                    
                    if (response.error) {
                        console.error('Server error:', response.error);
                        alert('Error: ' + response.error);
                        return;
                    }
                    
                    // Fill the form fields
                    $('#client_phone').val(response.phone || '');
                    $('#client_company').val(response.company || '');
                    $('#client_address').val(response.address || '');
                    $('#contact_person').val(response.contact_person || '');
                    $('#additional_info').val(response.additional_info || '');
                },
                error: function(xhr, status, error) {
                    console.error('AJAX Error:', error);
                    console.error('Status:', status);
                    console.error('Response Text:', xhr.responseText);
                    
                    alert('Error loading customer data. Please check the console for details.');
                }
            });
        } else {
            // Clear fields when no customer is selected
            $('#client_phone, #client_company, #client_address, #contact_person, #additional_info').val('');
        }
    });

    // Handle URL parameter for new customer
    const urlParams = new URLSearchParams(window.location.search);
    const newCustomerId = urlParams.get('new_customer');
    if (newCustomerId) {
        $('#customer_select').val(newCustomerId).trigger('change');
    }
});
</script>
<script src="../../public/assets/js/bootstrap.bundle.min.js"></script>



</body>
</html>
