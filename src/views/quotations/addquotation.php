<?php
/*if (session_status() == PHP_SESSION_NONE) {
    //session_start();
//}

//if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
   // echo "Unauthorized access.";
   // exit;
//}

$role = $_SESSION['user']['role'];*/
?>
<?php 
include __DIR__ . '/../../config/db.php';?>

<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        .quantity-selector input {
  width: 60px;
}
.product-group{
    position:relative;
}

.product-group label{
    width:100%;
    position:relative;
}

.add-product-icon{
    position:absolute;
    right:0;
    top:-2px;
    width:22px;
    height:22px;
    background:#28a745;
    color:#fff;
    border-radius:4px;
    text-align:center;
    line-height:22px;
    text-decoration:none;
    font-size:13px;
}

.add-product-icon:hover{
    background:#218838;
    color:#fff;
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
<h4>Quotation Add</h4>
<h6>Add/Update Quotation</h6>
</div>
</div>
<div class="card">
<div class="card-body">
<div class="row">
<div class="col-lg-3 col-sm-6 col-12">
<div class="form-group">
<label>Customer Name</label>
<div class="row">
<div class="col-lg-10 col-sm-10 col-10">
<select class="select">
<option>Select Customer</option>
<option>Customer</option>
</select>
</div>
<div class="col-lg-2 col-sm-2 col-2 ps-0">
<div class="add-icon">
<a href="javascript:void(0);"><img src="../../public/assets/img/icons/plus1.svg" alt="img"></a>
</div>
</div>
</div>
</div>
</div>
<div class="col-lg-3 col-sm-6 col-12">
<div class="form-group">
<label>Quotation Date </label>
<div class="input-groupicon">
<input type="text" placeholder="DD-MM-YYYY" class="datetimepicker">
<div class="addonset">
<img src="../../public/assets/img/icons/calendars.svg" alt="img">
</div>
</div>
</div>
</div>
<div class="col-lg-6 col-sm-6 col-12">
<div class="form-group">
<label>Reference No.</label>
<input type="text">
</div>
</div>
<div class="col-lg-12 col-sm-6 col-12">
<div class="form-group">
<label>Product Name</label>
<div class="input-groupicon">
<input type="text" placeholder="Scan/Search Product by code and select...">
<div class="addonset">
<img src="../../public/assets/img/icons/scanners.svg" alt="img">
</div>
</div>
</div>
</div>
</div>
<div class="row">
<div class="table-responsive">
<table class="table">
<thead>
<tr>
<th>Product</th>
<th>Net Unit Price($)	</th>
<th>Stock</th>
<th>Qty</th>
<th>Discount($)	</th>
<th>Tax %	</th>
<th class="text-end">Subtotal ($)</th>
<th></th>
</tr>
</thead>
<tbody>
<tr>
<td class="productimgname">
<a class="product-img">
<img src="../../public/assets/img/product/product7.jpg" alt="product">
</a>
<a href="javascript:void(0);">Apple Earpods</a>
</td>
<td>150</td>
<td>500</td>
<td>500</td>
<td>100</td>
<td>250</td>
<td class="text-end">500</td>
<td>
<a href="javascript:void(0);" class="delete-set"><img src="../../public/assets/img/icons/delete.svg" alt="svg"></a>
</td>
</tr>
<tr>
<td class="productimgname">
<a class="product-img">
<img src="../../public/assets/img/product/product6.jpg" alt="product">
</a>
<a href="javascript:void(0);">Macbook Pro</a>
</td>
<td>15.00</td>
<td>6000.00</td>
<td>100.00</td>
<td>0.00</td>
<td>0.00</td>
<td class="text-end">1000.00</td>
<td>
<a href="javascript:void(0);" class="delete-set"><img src="../../public/assets/img/icons/delete.svg" alt="svg"></a>
</td>
</tr>
</tbody>
</table>
</div>
</div>
<div class="row ">
<div class="col-lg-12 float-md-right">
<div class="total-order">
<ul>
<li>
<h4>Order Tax</h4>
<h5>$ 0.00 (0.00%)</h5>
</li>
<li>
<h4>Discount	</h4>
<h5>$ 0.00</h5>
</li>
<li>
<h4>Shipping</h4>
<h5>$ 0.00</h5>
</li>
<li class="total">
<h4>Grand Total</h4>
<h5>$ 0.00</h5>
</li>
</ul>
</div>
</div>
</div>
<div class="row">
<div class="col-lg-3 col-sm-6 col-12">
<div class="form-group">
<label>Order Tax</label>
<input type="text">
</div>
</div>
<div class="col-lg-3 col-sm-6 col-12">
<div class="form-group">
<label>Discount</label>
<input type="text">
</div>
</div>
<div class="col-lg-3 col-sm-6 col-12">
<div class="form-group">
<label>Shipping</label>
<input type="text">
</div>
</div>
<div class="col-lg-3 col-sm-6 col-12">
<div class="form-group">
<label>Status</label>
<select class="select">
<option>Choose Status</option>
<option>Completed</option>
<option>Inprogress</option>
</select>
</div>
</div>
<div class="col-lg-12">
<div class="form-group">
<label>Description</label>
<textarea class="form-control"></textarea>
</div>
</div>
<div class="col-lg-12">
<a href="javascript:void(0);" class="btn btn-submit me-2">Submit</a>
<a href="quotationList.html" class="btn btn-cancel">Cancel</a>
</div>
</div>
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
</body>
</html>
