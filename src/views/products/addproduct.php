<?php
include '../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];


if( isset($_POST['add'])  ) {
    $category = $_POST['category'];
    $pname = $_POST['product_name'];
    $mode = $_POST['calculation_mode'];
    $brand = $_POST['brand'];
    $qty = $_POST['quantity'];
    $weight=$_POST['weight'];
    $rate = $_POST['rate'];

	
    $imgFile1 = $_FILES["product_image"]["name"]; 
    
    $folder1 = "../../public/uploads/../../public/uploads/product_images/".$imgFile1; 
    
        $target_dir = "../../public/uploads/../../public/uploads/product_images/";
 if(!is_dir($target_dir))
 {
mkdir($target_dir, 0777, true);
 }
$target_file1 = $target_dir . basename($_FILES["product_image"]["name"]);

 if (move_uploaded_file($_FILES["product_image"]["tmp_name"], $target_file1)) {
    echo "The file ". basename( $_FILES["product_image"]["name"]). " has been uploaded.";
  } else {
    echo "Sorry, there was an error uploading your file.";
  }
 
 
    $sql = "INSERT INTO products (category_id, product_name, calculation_mode, brand_name, quantity, weight, rate, image)
               VALUES ('$category', '$pname', '$mode', '$brand', '$qty', '$weight', '$rate', '$imgFile1')";

    if ($conn->query($sql)) {
        echo "<script>alert('Product added successfully.'); window.location.href='productlist.php';</script>";
    } else {
        echo "Error: " . $conn->error();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        .quantity-selector input {
  width: 60px;
}

    </style>
<?php include '../partials/head.php';?>
</head>
<body>
<div id="global-loader">
<div class="whirly-loader"> </div>
</div>

<div class="main-wrapper">

<?php include '../partials/header.php';?>

<?php include '../partials/sidebar.php';?>

<div class="page-wrapper">
<div class="content">
<div class="page-header">
<div class="page-title">
<h4>Product Add</h4>
<h6>Create new product</h6>
</div>
</div>

<div class="card">
<div class="card-body">
<form method="post" enctype="multipart/form-data">
    
<div class="row">
<div class="col-lg-4 col-sm-6 col-12">
  <div class="form-group">
    <label>Category</label>
    <select class="select form-control" name="category" required>
      <option value="">Choose Category</option>
      <?php
        $result = $conn->query("SELECT * FROM categories ORDER BY category_name ASC");
        if ($result) {
          while ($row = $result->fetch_assoc()) {
            $cat_id = $row['category_id'] ?? $row['cid'] ?? 0;
            echo "<option value='{$cat_id}'>{$row['category_name']}</option>";
          }
        }
      ?>
    </select>
  </div>
</div>


<div class="col-lg-4 col-sm-6 col-12">
<div class="form-group">
<label>Product Name</label>
<input type="text" name="product_name">
</div>
</div>

<div class="col-lg-4 col-sm-6 col-12">
<div class="form-group">
<label>Mode of Calculation</label>
<select class="select" name="calculation_mode">
<option>Choose Mode of Calculation</option>
<option>By Weight</option>
<option>By Running Foot</option>
<option>By Running Meter</option>
<option>Per Piece</option>
</select>
</div>
</div>

<div class="col-lg-4 col-sm-6 col-12">
<div class="form-group">
<label>Brand</label>
<select class="select" name="brand">
<option>Choose Brand</option>
<option>Brand</option>
</select>
</div>
</div>

<div class="col-lg-4 col-sm-6 col-12">
<div class="form-group">
  <label for="quantity">Quantity</label>
  <div class="input-group quantity-selector" style="max-width: 500px;">
    <button type="button" class="btn btn-outline-secondary btn-minus">−</button>
    <input type="text" id="quantity" name="quantity" class="form-control text-center" value="0" readonly>
    <button type="button" class="btn btn-outline-secondary btn-plus">+</button>
  </div>
</div>
</div>

<div class="col-lg-4 col-sm-6 col-12">
<div class="form-group">
<label>Weight</label>
<input type="text" name="weight">
</div>
</div>

<div class="col-lg-6 col-sm-6 col-12">
<div class="form-group">
<label>Rate</label>
<input type="text" name="rate">
</div>
</div>

<div class="col-lg-12">
<div class="form-group">
<label> Product Image</label>
<div class="image-upload">
<input type="file" name="product_image" >
<div class="image-uploads">
<img src="../../public/../../public/assets/img/icons/upload.svg" alt="img">
<h4>Drag and drop a file to upload</h4>
</div>
</div>
</div>
</div>

<div class="col-lg-12">
<div class="form-group">
<label> Product Description</label>
<textarea class="form-control">
</textarea>
</div>
</div>
</div>
<div class="col-lg-12">
<button type="submit" class="btn btn-submit me-2" name="add">Submit</button>

<a href="productlist.php" class="btn btn-cancel">Cancel</a>
</div>
</div>
</form>
</div>
</div>

</div>
</div>
</div>


<script src="../../public/../../public/assets/js/jquery-3.6.0.min.js"></script>

<script src="../../public/../../public/assets/js/feather.min.js"></script>

<script src="../../public/../../public/assets/js/jquery.slimscroll.min.js"></script>

<script src="../../public/../../public/assets/js/jquery.dataTables.min.js"></script>
<script src="../../public/../../public/assets/js/dataTables.bootstrap4.min.js"></script>

<script src="../../public/../../public/assets/js/bootstrap.bundle.min.js"></script>

<script src="../../public/../../public/assets/plugins/select2/js/select2.min.js"></script>

<script src="../../public/../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../public/../../public/assets/plugins/sweetalert/sweetalerts.min.js"></script>

<script src="../../public/../../public/assets/js/script.js"></script>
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

<div class="page-wrapper">
<div class="content">
<div class="page-header">
<div class="page-title">
<h4>Product List</h4>
<h6>Manage your products</h6>
</div>
<div class="page-btn">
<a href="addproduct.php" class="btn btn-added"><img src="../../public/../../public/assets/img/icons/plus.svg" alt="img" class="me-1">Add New Product</a>
</div>
</div>

<div class="card">
<div class="card-body">
<div class="table-top">
<div class="search-set">
<div class="search-path">
<a class="btn btn-filter" id="filter_search">
<img src="../../public/../../public/assets/img/icons/filter.svg" alt="img">
<span><img src="../../public/../../public/assets/img/icons/closes.svg" alt="img"></span>
</a>
</div>
<div class="search-input">
<a class="btn btn-searchset"><img src="../../public/../../public/assets/img/icons/search-white.svg" alt="img"></a>
</div>
</div>
<div class="wordset">
<ul>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="pdf"><img src="../../public/../../public/assets/img/icons/pdf.svg" alt="img"></a>
</li>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="excel"><img src="../../public/../../public/assets/img/icons/excel.svg" alt="img"></a>
</li>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="print"><img src="../../public/../../public/assets/img/icons/printer.svg" alt="img"></a>
</li>
</ul>
</div>
</div>



<div class="table-responsive">
<table class="table  datanew">
<thead>
<tr>
<th>
<label class="checkboxs">
<input type="checkbox" id="select-all">
<span class="checkmarks"></span>
</label>
</th>
<th>Product Name</th>
<th>Category </th>
<th>Mode of Calculation</th>
<th>Brand</th>
<th>Quantity</th>
<th>Weight</th>
<th>Rate</th>
<th>Image</th>
<th>Action</th>
</tr>
</thead>
<tbody>
      <?php
				   $query_date = date("Y-m-d");
				  $i=1;
				  $results1 = $conn->query("select * from products");
          if ($results1) {
                  while ($row1 = $results1->fetch_assoc()) { 
			
				  ?>   

<tr>
<td>
<label class="checkboxs">
<input type="checkbox">
<span class="checkmarks"></span>
</label>
<td class="productimgname">
<a><?php echo $row1['product_name']; ?></a>
</td>
<td><a><?php echo $row1['category_id']; ?></a></td>
<td><a><?php echo $row1['calculation_mode']; ?></a></td>
<td><a><?php echo $row1['brand_name']; ?></a></td>
<td><a><?php echo $row1['quantity']; ?></a></td>
<td><a><?php echo $row1['weight']; ?></a></td>
<td><a><?php echo $row1['rate']; ?></a></td>
<td><img src="../../public/uploads/../../public/uploads/product_images/<?php echo $row1['image']; ?>" alt="product" width="80"></td>

<td>
<a class="me-3" href="product-details.html">
<img src="../../public/../../public/assets/img/icons/eye.svg" alt="img">
</a>
<a class="me-3" href="editproduct.html">
<img src="../../public/../../public/assets/img/icons/edit.svg" alt="img">
</a>
<a class="confirm-text" href="javascript:void(0);">
<img src="../../public/../../public/assets/img/icons/delete.svg" alt="img">
</a>
</td>
</tr>
<?php } } ?>
</tbody>
</table>
</div>
</div>
</div>

</div>
</div>
