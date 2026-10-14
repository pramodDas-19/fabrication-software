<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    exit('Unauthorized');
}

if (file_exists('../src/config/db.php')) {
    include '../src/config/db.php';
} else {
    include '../../config/db.php';
}
ob_start();
?>

<div class="product-row row border-bottom pb-3 mb-3">
  <div class="col-lg-4 col-sm-6 col-12">
    <div class="form-group">
      <label>Product <span style="color:red">*</span></label>
      <select name="product_id[]" class="select form-control product-select" required>
        <option value="">Choose Product</option>
        <?php
        $result = $conn->query("SELECT product_id, product_name FROM products ORDER BY product_name ASC");
        if ($result) {
          while ($row = $result->fetch_assoc()) {
            echo "<option value='{$row['product_id']}'>{$row['product_name']}</option>";
          }
        }
        ?>
      </select>
    </div>
  </div>

  <div class="col-lg-4 col-sm-6 col-12">
    <div class="form-group">
      <label>Mode of Calculation <span style="color:red">*</span></label>
      <input type="text" name="mode[]" class="form-control" readonly>
    </div>
  </div>

  <div class="col-lg-4 col-sm-6 col-12">
    <div class="form-group">
      <label>Quantity <span style="color:red">*</span></label>
      <div class="input-group quantity-selector">
        <button type="button" class="btn btn-outline-secondary btn-minus">−</button>
        <input type="text" name="quantity[]" class="form-control text-center" value="0" readonly>
        <button type="button" class="btn btn-outline-secondary btn-plus">+</button>
      </div>
    </div>
  </div>

  <div class="col-lg-4 col-sm-6 col-12">
    <div class="form-group">
      <label>Size <span style="color:red">*</span></label>
      <input type="text" name="size[]" class="form-control" readonly>
    </div>
  </div>

  <div class="col-lg-4 col-sm-6 col-12">
    <div class="form-group">
      <label>Weight <span style="color:red">*</span></label>
      <input type="text" name="weight[]" class="form-control">
      <input type="hidden" name="per_unit_weight[]" class="per_unit_weight" readonly>
    </div>
  </div>

  <div class="col-lg-6 col-sm-6 col-12">
    <div class="form-group">
      <label>Price (optional)</label>
      <input type="text" name="price[]" class="form-control" readonly>
    </div>
  </div>

  <div class="col-lg-6 col-sm-12 col-12">
    <div class="form-group">
      <label>Additional Info / Description <span style="color:red">*</span></label>
      <textarea name="additional_info[]" class="form-control" rows="2"></textarea>
    </div>
  </div>

  <div class="col-lg-12 text-end">
    <button type="button" class="btn btn-danger btn-remove-row">Remove</button>
  </div>
</div>

<?php
echo ob_get_clean();
?>
