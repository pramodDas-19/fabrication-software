<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

$role = $_SESSION['user']['role'];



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
<h4>Product Add</h4>
<h6>Create new product</h6>
</div>
</div>

<div class="card">
<div class="card-body">
<form method="post" action="upload.php" enctype="multipart/form-data">
    
<div class="row">


<div class="col-lg-12">
<div class="form-group">
<label> Product File</label>
<div class="image-upload">
    

<input type="file" name="excel_file" required>
<div class="image-uploads">
<img src="../../../public/assets/img/icons/upload.svg" alt="img">
<h4>Drag and drop a file to upload</h4>
</div>
</div>
</div>
</div>

</div>
<div class="col-lg-12">
<button type="submit" class="btn btn-submit me-2" name="import">Import</button>
<a href="productlist.php" class="btn btn-cancel">Cancel</a>
</div>
</div>
</form>
</div>

 
    
    <div class="card">
<div class="card-body">
<div class="table-top">
<div class="search-set">
<div class="search-path">
<a class="btn btn-filter" id="filter_search">
<img src="../../../public/assets/img/icons/filter.svg" alt="img">
<span><img src="../../../public/assets/img/icons/closes.svg" alt="img"></span>
</a>
</div>
<div class="search-input">
<a class="btn btn-searchset"><img src="../../../public/assets/img/icons/search-white.svg" alt="img"></a>
</div>
</div>
<div class="wordset">
<ul>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="pdf"><img src="../../../public/assets/img/icons/pdf.svg" alt="img"></a>
</li>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="excel"><img src="../../../public/assets/img/icons/excel.svg" alt="img"></a>
</li>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="print"><img src="../../../public/assets/img/icons/printer.svg" alt="img"></a>
</li>
</ul>
</div>
</div>



<div class="table-responsive">
<table class="table  datanew">
<thead>
 <tr>
            <th>ID</th>
            <th>Product Name</th>
            <th>Category</th>
            <th>Mode of Calculation</th>
            <th>Weight</th>
            <th>Rate</th>
            <th>Quantity</th>
        </tr>
</thead>
<tbody>
       <?php
        $result = $conn->query("SELECT * FROM products3");
        while ($row = $result->fetch_assoc()) {
            echo "<tr>
                <td>{$row['id']}</td>
                <td>{$row['product_name']}</td>
                <td>{$row['category']}</td>
                <td>{$row['mode_of_calculation']}</td>
                <td>{$row['weight']}</td>
                <td>{$row['price']}</td>
                <td>{$row['quantity']}</td>
            </tr>";
        }
        ?>


</tbody>
</table>
</div>
</div>
</div>

</body>
</html>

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
