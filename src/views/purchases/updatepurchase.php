<?php
include __DIR__ . '/../../config/db.php';
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}
$role = $_SESSION['user']['role'] ?? '';

$purchase_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($purchase_id === 0) {
  die("Invalid purchase ID.");
}

// Fetch invoice data
$invoice_sql = "SELECT * FROM purchase_invoices WHERE id = $purchase_id OR purchase_id = $purchase_id";
$invoice_result = $conn->query($invoice_sql);
if (!$invoice_result) {
  die("Invoice Query Error: " . $conn->error());
}
$invoice = $invoice_result->fetch_assoc() ?? [];

// Fetch item data
$item_sql = "SELECT * FROM purchase_items WHERE purchase_invoice_id = $purchase_id OR invoice_id = $purchase_id";
$item_result = $conn->query($item_sql);
if (!$item_result) {
  die("Item Query Error: " . $conn->error());
}
$item = $item_result->fetch_assoc() ?? [];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        .quantity-selector input {
  width: 60px;
}

    </style>
<?php include __DIR__ . '/../partials/head.php';?>
</head>
<body>
<div id="global-loader">
<div class="whirly-loader"> </div>
</div>

<div class="main-wrapper">


<?php include __DIR__ . '/../partials/header.php';?>

<?php include __DIR__ . '/../partials/sidebar.php';?>

<div class="page-wrapper">
  <div class="content">
    <div class="page-header">
      <div class="page-title">
        <h4>Update Inventory</h4>
        <h6>Edit existing inventory invoice</h6>
      </div>
    </div>

    <div class="card">
      <div class="card-body">
        <form method="post" action="update_purchase_invoice_save.php">
          
          <input type="hidden" name="purchase_id" value="<?php echo $purchase_id; ?>">
            <input type="hidden" name="invoice_id" value="<?php echo $invoice_id; ?>">

          <input type="hidden" name="item_id" value="<?= $item['id'] ?>">

          <!-- Step 1 -->
          <div id="step1">
            <div class="row">
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Party Name</label>
                  <input type="text" name="party_name" value="<?= $invoice['party_name'] ?>" required class="form-control">
                </div>
              </div>
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Invoice Date</label>
                  <input type="date" name="invoice_date" value="<?= $invoice['invoice_date'] ?>" required class="form-control">
                </div>
              </div>
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Invoice Number</label>
                  <input type="text" name="invoice_no" value="<?= $invoice['invoice_no'] ?>" required class="form-control">
                </div>
              </div>
              <div class="col-lg-12">
                <div class="form-group">
                  <label>Delivery Details</label>
                  <textarea name="delivery_details" rows="2" class="form-control" required><?= $invoice['delivery_details'] ?></textarea>
                </div>
              </div>
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Driver Name</label>
                  <input type="text" name="driver_name" value="<?= $invoice['driver_name'] ?>" class="form-control">
                </div>
              </div>
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Vehicle Number</label>
                  <input type="text" name="vehicle_no" value="<?= $invoice['vehicle_no'] ?>" class="form-control">
                </div>
              </div>
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Driver Contact</label>
                  <input type="text" name="driver_contact" value="<?= $invoice['driver_contact'] ?>" class="form-control">
                </div>
              </div>
              <div class="col-lg-12 text-end">
                <button type="button" class="btn btn-primary" onclick="goToStep2()">Proceed to Product Details</button>
              </div>
            </div>
          </div>

          <!-- Step 2 -->
          <div id="step2" style="display:none;">
            <div class="row mt-4 border-top pt-3">
              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Category</label>
                  <select class="select form-control" name="category" required>
                    <option value="">Choose Category</option>
                    <?php
                    $result = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");
                    if ($result) {
                      while ($row = $result->fetch_assoc()) {
                        $selected = (isset($item['category_id']) && $row['category_id'] == $item['category_id']) ? 'selected' : '';
                        echo "<option value='{$row['category_id']}' $selected>{$row['category_name']}</option>";
                      }
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Product</label>
                  <select name="product_id" class="select form-control" id="product_select" required>
                    <option value="">Choose Product</option>
                    <?php
                    $products = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
                    if ($products) {
                      while ($prod = $products->fetch_assoc()) {
                        $sel = (isset($item['product_id']) && $prod['product_id'] == $item['product_id']) ? 'selected' : '';
                        echo "<option value='{$prod['product_id']}' $sel>{$prod['product_name']}</option>";
                      }
                    }
                    ?>
                  </select>
                </div>
              </div>

              <div class="col-lg-4 col-sm-6 col-12">
                <div class="form-group">
                  <label>Mode of Calculation</label>
                  <input type="text" name="mode" class="form-control" value="<?= $item['mode'] ?>">
                </div>
              </div>

              <div class="col-lg-6 col-sm-6 col-12">
                <div class="form-group">
                  <label>Quantity</label>
                  <div class="input-group quantity-selector">
                    <button type="button" class="btn btn-outline-secondary btn-minus">−</button>
                    <input type="text" name="quantity" class="form-control text-center" value="<?= $item['quantity'] ?>">
                    <button type="button" class="btn btn-outline-secondary btn-plus">+</button>
                  </div>
                </div>
              </div>

              <div class="col-lg-6 col-sm-6 col-12">
                <div class="form-group">
                  <label>Size</label>
                  <input type="text" name="size" class="form-control" value="<?= $item['size'] ?>">
                </div>
              </div>

              <div class="col-lg-6 col-sm-6 col-12">
                <div class="form-group">
                  <label>Weight</label>
                  <input type="text" name="weight" class="form-control" value="<?= $item['weight'] ?>">
                  <input type="hidden" name="per_unit_weight" id="per_unit_weight">

                </div>
              </div>

              <div class="col-lg-6 col-sm-6 col-12">
                <div class="form-group">
                  <label>Price</label>
                  <input type="text" name="price" class="form-control" value="<?= $item['price'] ?>">
                </div>
              </div>

              <div class="col-lg-12 col-sm-12 col-12">
                <div class="form-group">
                  <label>Additional Info</label>
                  <textarea name="additional_info" class="form-control" rows="2"><?= $item['additional_info'] ?></textarea>
                </div>
              </div>

              <div class="col-lg-12 text-end">
                <button type="button" class="btn btn-secondary me-2" onclick="backToStep1()">Back</button>
                <button type="submit" name="update" class="btn btn-success">Update Invoice</button>
              </div>
            </div>
          </div>
        </form>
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
function goToStep2() {
  document.getElementById("step1").style.display = "none";
  document.getElementById("step2").style.display = "block";
}
function backToStep1() {
  document.getElementById("step2").style.display = "none";
  document.getElementById("step1").style.display = "block";
}
</script>
<script>
document.addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('.quantity-selector').forEach(function (group) {
    const input = group.querySelector('input');
    const btnMinus = group.querySelector('.btn-minus');
    const btnPlus = group.querySelector('.btn-plus');
    btnMinus.addEventListener('click', function () {
      let value = parseInt(input.value) || 0;
      if (value > 0) input.value = value - 1;
    });
    btnPlus.addEventListener('click', function () {
      let value = parseInt(input.value) || 0;
      input.value = value + 1;
    });
  });
});
</script>
<script>
function calculateWeight() {
  var qty = parseInt($('input[name="quantity"]').val()) || 0;
  var perWeight = parseFloat($('#per_unit_weight').val()) || 0;
  var totalWeight = qty * perWeight;
  $('input[name="weight"]').val(totalWeight.toFixed(2));
}

$(document).ready(function () {
  $('#product_select').on('change', function () {
    var productId = $(this).val();
    if (productId !== '') {
      $.ajax({
        url: 'get_product_details.php',
        type: 'GET',
        data: { product_id: productId },
        dataType: 'json',
        success: function (data) {
          $('input[name="mode"]').val(data.mode || '');
          $('input[name="per_unit_weight"]').val(data.weight || '0');

          let qty = parseInt($('input[name="quantity"]').val()) || 1;
          let unitWeight = parseFloat(data.weight || 0);
          $('input[name="weight"]').val((unitWeight * qty).toFixed(2));

          $('input[name="price"]').val(data.price || '');
          $('input[name="quantity"]').val(data.quantity || '0');
          $('input[name="size"]').val(data.size || '');
          calculateWeight();
        },
        error: function () {
          alert('Could not fetch product details.');
        }
      });
    }
  });

  // Recalculate weight when quantity changes
  $('.btn-minus, .btn-plus').on('click', function () {
    setTimeout(calculateWeight, 100); // slight delay to allow DOM update
  });

  $('input[name="quantity"]').on('input', calculateWeight);
});
</script>

</body>
</html>
