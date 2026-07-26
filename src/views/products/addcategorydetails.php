<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

if (isset($_POST['add'])) {
    $category = $conn->real_escape_string($_POST['category']);
    $product_name = $conn->real_escape_string($_POST['product_name']);
    $calculation_mode = $conn->real_escape_string($_POST['calculation_mode']);
    $brand = $conn->real_escape_string($_POST['brand']);
    
    $weight = $conn->real_escape_string($_POST['weight']);
    $rate = (float)$_POST['rate'];
    $size = $conn->real_escape_string($_POST['size']);

    // Image Upload
    $imgFile = $_FILES["product_image"]["name"];
    $target_dir = "../../public/uploads/product_images/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $target_file = $target_dir . basename($_FILES["product_image"]["name"]);

    if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file)) {
        // Insert category if not exists
        $cat_check = $conn->query("SELECT category_id FROM categories WHERE category_name = '$category'");
        if ($cat_check && $cat_check->num_rows() > 0) {
            $cat = $cat_check->fetch_assoc();
            $category_id = $cat['category_id'];
        } else {
            $conn->query("INSERT INTO categories (category_name) VALUES ('$category')");
            $category_id = $conn->insert_id();
        }

        // Insert product
        $sql = "INSERT INTO products (category_id, product_name, calculation_mode, weight, size, rate, image)
                VALUES ($category_id, '$product_name', '$calculation_mode', '$weight', '$size', $rate, '$imgFile')";
        if ($conn->query($sql)) {
            echo "<script>alert('Product added successfully.'); window.location.href='categorylist.php';</script>";
        } else {
            echo "<script>alert('Error: " . $conn->error() . "');</script>";
        }
    } else {
        echo "<script>alert('Image upload failed.');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .quantity-selector input {
        width: 60px;
    }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"> </div></div>

<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Add Products</h4>
        <h6>Create new Product Entry</h6>
    </div>
</div>

<div class="card">
<div class="card-body">
<form method="post" enctype="multipart/form-data">
<div class="row">

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Category</label>
           <select name="category" id="category_select" class="form-control select2" required>
  <?php
    $res = $conn->query("SELECT category_name FROM categories ORDER BY category_name ASC");
    while ($row = $res ? $res->fetch_assoc() : null) {
      echo "<option value='{$row['category_name']}'>{$row['category_name']}</option>";
    }
  ?>
</select>

        </div>
    </div>

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Product Name</label>
            <input type="text" name="product_name" class="form-control" required>
        </div>
    </div>

    <div class="col-lg-4 col-sm-6 col-12">
        <div class="form-group">
            <label>Mode of Calculation</label>
            <select class="select form-control" name="calculation_mode" required>
                <option value="">Choose</option>
                <option>Per Piece</option>
                <option>By Running Foot</option>
                <option>By Running Meter</option>
                <option>By Weight</option>
            </select>
        </div>
    </div>


    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Weight</label>
            <input type="text" name="weight" class="form-control">
        </div>
    </div>
    
    <div class="col-lg-6 col-sm-6 col-12">
      <div class="form-group">
        <label>Size</label>
        <input type="text" name="size" class="form-control">
      </div>
    </div>


    <div class="col-lg-6 col-sm-6 col-12">
        <div class="form-group">
            <label>Rate</label>
            <input type="text" name="rate" class="form-control">
        </div>
    </div>

    <div class="col-lg-12">
        <div class="form-group">
            <label>Product Image</label>
            <div class="image-upload">
                <input type="file" name="product_image" required>
                <div class="image-uploads">
                    <img src="../../public/assets/img/icons/upload.svg" alt="img">
                    <h4>Drag and drop a file to upload</h4>
                </div>
            </div>
        </div>
    </div>

</div>

<div class="col-lg-12">
    <button type="submit" name="add" class="btn btn-submit me-2">Submit</button>
    <a href="productlist.php" class="btn btn-cancel">Cancel</a>
</div>

</form>
</div>
</div>

</div>
</div>
</div>

<script src="../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../public/assets/js/feather.min.js"></script>
<script src="../../public/assets/js/jquery.slimscroll.min.js"></script>
<script src="../../public/assets/js/dataTables.bootstrap4.min.js"></script>
<script src="../../public/assets/plugins/select2/js/select2.min.js"></script>
<script src="../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../public/assets/js/script.js"></script>
<script>
$(document).ready(function () {
    $('#category_select').select2({
        tags: true,
        placeholder: "Select or type a category",
        allowClear: true,
        width: '100%'
    });

    // Change the search box placeholder
    $('#category_select').on('select2:open', function () {
        $('.select2-search__field').attr('placeholder', 'Search & Add Category');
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
<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
