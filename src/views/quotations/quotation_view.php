<?php
include __DIR__ . '/../../config/db.php';

if (!isset($_GET['id'])) {
    die("Quotation not found.");
}

$quotation_id = intval($_GET['id']);

$sql = $conn->query("
SELECT *
FROM quotations
WHERE quotation_id='$quotation_id'
");

if (!$sql || $sql->num_rows() == 0){
    die("Quotation not found.");
}

$q = $sql->fetch_assoc();

$item_sql = $conn->query("
SELECT
qi.*,
p.product_name
FROM quotation_items qi
LEFT JOIN products p
ON qi.product_id=p.product_id
WHERE qi.quotation_id='$quotation_id'
");
?>

<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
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
<h4>Quotation Details</h4>
<h6>View Quotation</h6>
</div>

<div class="page-btn">
<a href="quotation_print.php?id=<?php echo $quotation_id; ?>"
class="btn btn-primary" target="_blank">
Print
</a>

<a href="quotation_list.php"
class="btn btn-secondary">
Back
</a>
</div>
</div>

<div class="card">
<div class="card-body">

<div class="row">

<div class="col-lg-3">
<label><b>Quotation No</b></label>
<p>QTN-<?php echo str_pad($quotation_id,4,'0',STR_PAD_LEFT); ?></p>
</div>

<div class="col-lg-3">
<label><b>Date</b></label>
<p><?php echo date('d-m-Y',strtotime($q['created_at'])); ?></p>
</div>

<div class="col-lg-3">
<label><b>Status</b></label>

<p>

<?php

if($q['status']=="final"){
echo "<span class='badge bg-success'>Final</span>";
}else{
echo "<span class='badge bg-warning text-dark'>Draft</span>";
}

?>

</p>

</div>

<div class="col-lg-3">
<label><b>Grand Total</b></label>

<p>
₹ <?php echo number_format($q['grand_total'],2); ?>
</p>

</div>

</div>

<hr>

<div class="row">

<div class="col-lg-4">
<label><b>Customer Name</b></label>
<p><?php echo $q['client_name']; ?></p>
</div>

<div class="col-lg-4">
<label><b>Phone</b></label>
<p><?php echo $q['client_phone']; ?></p>
</div>

<div class="col-lg-4">
<label><b>Address</b></label>
<p><?php echo $q['client_address']; ?></p>
</div>

</div>

<hr>

<div class="table-responsive">

<table class="table table-bordered">

<thead>

<tr>

<th>#</th>

<th>Product</th>

<th>Mode</th>

<th>Qty</th>

<th>Base Price</th>

<th>+/-</th>

<th>Final Price</th>

<th>Amount</th>

</tr>

</thead>

<tbody>

<?php

$i=1;

while($row = $item_sql ? $item_sql->fetch_assoc() : null)
{

echo "<tr>

<td>".$i++."</td>

<td>".$row['product_name']."</td>

<td>".$row['mode']."</td>

<td>".$row['quantity']."</td>

<td>".number_format($row['base_price'],2)."</td>

<td>".number_format($row['adjustment'],2)."</td>

<td>".number_format($row['final_price'],2)."</td>

<td>".number_format($row['amount'],2)."</td>

</tr>";

}

?>

</tbody>

</table>

</div>

<br>

<div class="row justify-content-end">

<div class="col-lg-4">

<table class="table table-bordered">

<tr>

<th>Items Subtotal</th>

<td>
₹ <?php echo number_format($q['items_subtotal'],2); ?>
</td>

</tr>

<tr>

<th>Margin %</th>

<td>
<?php echo number_format($q['margin_percent'],2); ?> %
</td>

</tr>

<tr>

<th>Discount %</th>

<td>
<?php echo number_format($q['discount_percent'],2); ?> %
</td>

</tr>

<tr class="table-success">

<th>Grand Total</th>

<td>

<strong>

₹ <?php echo number_format($q['grand_total'],2); ?>

</strong>

</td>

</tr>

</table>

</div>

</div>

</div>

</div>

</div>

</div>

</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>

<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>

<script src="../../../public/assets/js/feather.min.js"></script>

<script src="../../../public/assets/js/script.js"></script>

</body>
</html>
