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
      .customer-section {
        background: #fff;
        border: 1px solid #e9ecef;
        box-shadow: 0 3px 14px rgba(30, 90, 168, 0.06);
      }
      .customer-section .form-section-title {
        display: flex;
        align-items: center;
        gap: 10px;
        color: #1E5AA8;
        border-bottom-color: #d6eaf5;
      }
      .customer-section .form-section-title::before {
        content: "";
        width: 8px;
        height: 8px;
        background: #F08A2E;
        border-radius: 50%;
      }
      .customer-section .form-group { margin-bottom: 18px; }
      .customer-section .customer-field { padding-left: 12px; padding-right: 12px; }
      .customer-section label {
        display: block;
        margin-bottom: 7px;
        color: #344054;
        font-size: 12px;
        font-weight: 600;
        letter-spacing: .3px;
        text-transform: uppercase;
      }
      .customer-section .form-control {
        min-height: 42px;
        border-color: #d9e2ec;
        border-radius: 6px;
        color: #2c3e50;
      }
      .customer-section .form-control[readonly] {
        background: #f7f9fb;
        color: #475467;
        cursor: default;
      }
      .customer-selector {
        display: flex;
        align-items: stretch;
        gap: 8px;
      }
      .customer-selector select { flex: 1; }
      .customer-selector .add-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 42px;
        min-width: 42px;
        border-radius: 6px;
        background: #F08A2E;
        transition: background .2s ease, transform .2s ease;
      }
      .customer-selector .add-icon:hover {
        background: #d97520;
        transform: translateY(-1px);
      }
      .customer-selector .add-icon img { width: 18px; height: 18px; }
      .customer-section textarea.form-control { min-height: 76px; resize: vertical; }
      @media (max-width: 575px) {
        .customer-section { padding: 16px; }
        .customer-selector .add-icon { width: 40px; min-width: 40px; }
      }
    .required-field {
        color: #e74c3c;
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
        color: white;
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
    #quotationProductsTable thead th {
        background: #ebf5fb;
        color: #1a5276;
        font-weight: 700;
        font-size: 13px;
        border-bottom: 2px solid #5dade2;
    }
    #quotationProductsTable td {
        vertical-align: middle;
    }
    .total-order {
        background: #f8f9fa;
        border-radius: 8px;
        border: 1px solid #e9ecef;
        padding: 20px 24px;
    }
    .total-order ul li {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
    }
    .total-order ul li h4 {
        font-size: 14px;
        font-weight: 600;
        color: #666;
        margin: 0;
    }
    .total-order ul li h5 {
        font-size: 15px;
        font-weight: 600;
        color: #2c3e50;
        margin: 0;
    }
    .total-order ul li.total {
        border-top: 2px solid #5dade2;
        margin-top: 8px;
        padding-top: 14px;
    }
    .total-order ul li.total h4,
    .total-order ul li.total h5 {
        font-size: 18px;
        font-weight: 700;
        color: #1a5276;
    }
</style>
<body>
<div id="global-loader">
<div class="whirly-loader"> </div>
</div>

<div class="main-wrapper">

<?php include __DIR__ . '/../partials/header.php'; ?>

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

            <!-- Customer Information -->
            <div class="form-section customer-section">
              <div class="form-section-title">Customer Information</div>
              <div class="row">
                <!-- Customer Dropdown with + icon -->
                <div class="col-lg-6 col-md-6 col-12 customer-field">
                  <div class="form-group">
                    <label>Customer Name <span class="required-field">*</span></label>
                    <div class="customer-selector">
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
                        <div class="add-icon">
                          <a href="../customers/add_customer.php" aria-label="Add new customer">
                            <img src="<?= $assets_path ?>img/icons/plus1.svg" alt="Add" title="Add New Customer">
                          </a>
                        </div>
                    </div>
                  </div>
                </div>

                <div class="col-lg-6 col-md-6 col-12 customer-field">
                  <div class="form-group">
                    <label>Phone</label>
                    <input type="text" name="client_phone" id="client_phone" class="form-control" readonly>
                  </div>
                </div>

                <div class="col-lg-6 col-md-6 col-12 customer-field">
                  <div class="form-group">
                    <label>Company</label>
                    <input type="text" name="client_company" id="client_company" class="form-control" readonly>
                  </div>
                </div>

                <div class="col-lg-6 col-md-6 col-12 customer-field">
                  <div class="form-group">
                    <label>Contact Person</label>
                    <input type="text" name="contact_person" id="contact_person" class="form-control" readonly>
                  </div>
                </div>

                <div class="col-lg-12 col-12 customer-field">
                  <div class="form-group">
                    <label>Address</label>
                    <textarea name="client_address" id="client_address" class="form-control" readonly></textarea>
                  </div>
                </div>

                <div class="col-lg-12 col-12 customer-field">
                  <div class="form-group">
                    <label>Additional Info</label>
                    <textarea name="additional_info" id="additional_info" class="form-control" readonly></textarea>
                  </div>
                </div>
              </div>
            </div>

            <!-- Product Entry Section -->
            <div class="form-section">
              <div class="form-section-title">Products</div>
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

              <div class="text-end mt-2">
                <button type="button" class="btn btn-cancel" id="add_product">+ Add Product</button>
              </div>
            </div>

            <!-- Pricing Adjustments -->
            <div class="form-section">
              <div class="form-section-title">Pricing Adjustments</div>
              <div class="row">
                <div class="col-lg-3 col-sm-6 col-12">
                  <div class="form-group">
                    <label>Margin %</label>
                    <input type="number" name="margin" id="margin" class="form-control" step="0.01" value="0">
                  </div>
                </div>
                <div class="col-lg-3 col-sm-6 col-12">
                  <div class="form-group">
                    <label>Discount %</label>
                    <input type="number" name="discount" id="discount" class="form-control" step="0.01" value="0">
                  </div>
                </div>
              </div>
            </div>

            <!-- Follow-up -->
            <div class="form-section">
              <div class="form-section-title">Follow-up</div>
              <div class="row">
                <div class="col-lg-3 col-sm-6 col-12">
                  <div class="form-group">
                    <label>Follow-up Date</label>
                    <input type="date" name="followup_date" class="form-control">
                  </div>
                </div>
                <div class="col-lg-3 col-sm-6 col-12">
                  <div class="form-group">
                    <label>Follow-up Method</label>
                    <select name="method" class="form-control">
                      <option value="call">Call</option>
                      <option value="email">Email</option>
                      <option value="message">Message</option>
                    </select>
                  </div>
                </div>
                <div class="col-lg-6 col-sm-12 col-12">
                  <div class="form-group">
                    <label>Follow-up Notes</label>
                    <input type="text" name="notes" class="form-control">
                  </div>
                </div>
              </div>
            </div>

            <!-- Order summary -->
            <div class="row">
              <div class="col-lg-5 col-md-7 col-12 ms-auto">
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

            <div class="row">
              <div class="col-lg-12">
                <div class="form-group" style="text-align: right; margin-top: 20px;">
                  <button type="submit" name="save_draft" class="btn btn-cancel me-2">Save as Draft</button>
                  <button type="submit" name="save_final" class="btn btn-submit" id="finalizeBtn">Save & Finalize</button>
                </div>
              </div>
            </div>

          </form>
        </div>
      </div>

</div>
</div>
</div>


<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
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

  $.getJSON('/api/get_product_details.php', { product_id: productId }, function (data) {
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
                url: '/api/get_customer.php',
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

</body>
</html>
