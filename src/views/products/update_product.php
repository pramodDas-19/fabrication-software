<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) session_start();

// Check if editing
if (isset($_GET['id'])) {
    $product_id = (int)$_GET['id'];
    $query = $conn->query("SELECT * FROM products p JOIN categories c ON p.category_id = c.category_id WHERE product_id = $product_id");
    if (!$query || $query->num_rows() == 0) {
        die("Invalid product ID.");
    }
    $product = $query->fetch_assoc();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    $product_id = (int)$_POST['product_id'];
    $category = $conn->real_escape_string($_POST['category']);
    $product_name = $conn->real_escape_string($_POST['product_name']);
    $calculation_mode = $conn->real_escape_string($_POST['calculation_mode']);
    $quantity = (int)$_POST['quantity'];
    $weight = $conn->real_escape_string($_POST['weight']);
    $rate = (float)$_POST['rate'];
    $size = $conn->real_escape_string($_POST['size']);

    // Category ID check or insert
    $cat_check = $conn->query("SELECT category_id FROM categories WHERE category_name = '$category'");
    if ($cat_check && $cat_check->num_rows() > 0) {
        $cat = $cat_check->fetch_assoc();
        $category_id = $cat['category_id'];
    } else {
        $conn->query("INSERT INTO categories (category_name) VALUES ('$category')");
        $category_id = $conn->insert_id();
    }

    // Image handling
    if (!empty($_FILES['product_image']['name'])) {
        $imgFile = $_FILES['product_image']['name'];
        $target_dir = "../../public/uploads/product_images/";
        if (!is_dir($target_dir)) mkdir($target_dir, 0777, true);
        $target_file = $target_dir . basename($imgFile);
        move_uploaded_file($_FILES['product_image']['tmp_name'], $target_file);

        $img_query = ", image = '$imgFile'";
    } else {
        $img_query = "";
    }

    // Update query
    $sql = "UPDATE products SET 
                category_id = $category_id, 
                product_name = '$product_name',
                calculation_mode = '$calculation_mode',
                quantity = $quantity,
                weight = '$weight',
                size = '$size',
                rate = $rate
                $img_query
            WHERE product_id = $product_id";

    if ($conn->query($sql)) {
        echo "<script>alert('Product updated successfully.'); window.location.href='categorylist.php';</script>";
    } else {
        echo "<script>alert('Error: " . $conn->error() . "');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <?php include __DIR__ . '/../partials/head.php'; ?>
    <style>
        .quantity-selector input {
            width: 60px;
        }
    </style>
</head>
<body>
<div id="global-loader"><div class="whirly-loader"> </div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Add Product</h4>
        <h6>Create new product entry</h6>
    </div>
</div>

<div class="card">
<div class="card-body">
<form method="post" enctype="multipart/form-data">
<div class="row">

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Category</label>
            <select name="category" class="form-control select2" id="category_select" required>
                <option value="<?= $product['category_name'] ?>" selected><?= $product['category_name'] ?></option>
                <?php
                  $res = $conn->query("SELECT category_name FROM categories ORDER BY category_name ASC");
                  while ($row = $res ? $res->fetch_assoc() : null) {
                    $selected = ($row['category_name'] === $product['category_name']) ? "selected" : "";
                    echo "<option value='{$row['category_name']}' $selected>{$row['category_name']}</option>";
                  }
                ?>
              </select>

         </div>
    </div>
<input type="hidden" name="product_id" value="<?= $product['product_id'] ?>">

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="product_name" class="form-control"  value="<?= $product['product_name'] ?>" required>
        </div>
    </div>

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Mode of Calculation</label>
            <select name="calculation_mode" class="form-control select2" required>
    <option value="Per Piece" <?= $product['calculation_mode'] === 'Per Piece' ? 'selected' : '' ?>>Per Piece</option>
    <option value="By Running Foot" <?= $product['calculation_mode'] === 'By Running Foot' ? 'selected' : '' ?>>By Running Foot</option>
    <option value="By Running Meter" <?= $product['calculation_mode'] === 'By Running Meter' ? 'selected' : '' ?>>By Running Meter</option>
    <option value="By Weight" <?= $product['calculation_mode'] === 'By Weight' ? 'selected' : '' ?>>By Weight</option>
  </select>
        </div>
    </div>

  

    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Quantity</label>
            <div class="input-group quantity-selector">
                <button type="button" class="btn btn-outline-secondary btn-minus">−</button>
                <input type="text" name="quantity" class="form-control text-center" value="<?= $product['quantity'] ?>">
                <button type="button" class="btn btn-outline-secondary btn-plus">+</button>
            </div>
        </div>
    </div>

    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Weight</label>
            <input type="text" name="weight" class="form-control" value="<?= $product['weight'] ?>">
        </div>
    </div>
    
    <div class="col-lg-6 col-sm-6 col-12">
      <div class="form-group">
        <label>Size</label>
        <input type="text" name="size" class="form-control" value="<?= $product['size'] ?>">
      </div>
    </div>


    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Rate</label>
            <input type="text" name="rate" class="form-control" value="<?= $product['rate'] ?>">
        </div>
    </div>

    <div class="col-lg-12">
        <div class="form-group">
 <label>Change Product Image (optional)</label>
  <input type="file" name="product_image">
  <br>
  <img src="../../public/uploads/product_images/<?= $product['image'] ?>" width="100">
        </div>
    </div>

</div>

<div class="col-lg-12">
    <button type="submit" name="update" class="btn btn-primary">Update</button>
<a href="categorylist.php" class="btn btn-secondary">Cancel</a>
</div>

</form>
</div>
</div>

</div>
</div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/jquery.slimscroll.min.js"></script>
<script src="../../../public/assets/js/dataTables.bootstrap4.min.js"></script>
<script src="../../../public/assets/plugins/select2/js/select2.min.js"></script>
<script src="../../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>
<script>
    $(document).ready(function() {
  $('#category_select').select2({
    tags: true,
    placeholder: "Select or type a category",
    allowClear: true,
    width: '100%'
  });
});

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

</body>
</html>
