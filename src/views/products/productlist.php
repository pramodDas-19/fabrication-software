<?php
include __DIR__ . '/../../config/db.php';

/* Needed early so the stylesheet <link> below can use it — same
   fallback logic already used in header.php/sidebar.php. Safe to
   compute here even though header.php also checks for it later. */
if (!isset($assets_path)) {
    $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    if (basename($docRoot) === 'public' || (file_exists($docRoot . '/assets/css/style.css'))) {
        $assets_path = '/assets/';
    } elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
        $assets_path = '/public/assets/';
    } else {
        $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $is_public = (basename($current_dir) === 'public');
        $assets_path = $is_public ? 'assets/' : '../../../public/assets/';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<link rel="stylesheet" href="<?= $assets_path ?>css/premium-tables.css">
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
<h4>Product List</h4>
<h6>Manage your products</h6>
</div>
<div class="page-btn">
<a href="add_product.php" class="btn btn-added"><img src="<?= $assets_path ?>img/icons/plus.svg" alt="img" class="me-1">Add New Product</a>
</div>
</div>

<div class="card">
<div class="card-body">
<div class="table-top">
<div class="search-set">
<div class="search-path">
<a class="btn btn-filter" id="filter_search">
<img src="<?= $assets_path ?>img/icons/filter.svg" alt="img">
<span><img src="<?= $assets_path ?>img/icons/closes.svg" alt="img"></span>
</a>
</div>
<div class="search-input">
<a class="btn btn-searchset"><img src="<?= $assets_path ?>img/icons/search-white.svg" alt="img"></a>
</div>
</div>
<div class="wordset">
<ul>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="pdf"><img src="<?= $assets_path ?>img/icons/pdf.svg" alt="img"></a>
</li>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="excel"><img src="<?= $assets_path ?>img/icons/excel.svg" alt="img"></a>
</li>
<li>
<a data-bs-toggle="tooltip" data-bs-placement="top" title="print"><img src="<?= $assets_path ?>img/icons/printer.svg" alt="img"></a>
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
				  $results1 = $conn->query("
                      SELECT p.*, c.category_name
                      FROM products p
                      LEFT JOIN categories c ON p.category_id = c.category_id
                      ORDER BY p.product_name ASC
                  ");
                  while ($row1 = $results1 ? $results1->fetch_array() : null) {

				  ?>

<tr>
<td>
<label class="checkboxs">
<input type="checkbox">
<span class="checkmarks"></span>
</label>
</td>
<td class="productimgname">
<a><?php echo htmlspecialchars($row1['product_name']); ?></a>
</td>
<td><a><?php echo htmlspecialchars($row1['category_name'] ?? 'Uncategorized'); ?></a></td>
<td><a><?php echo htmlspecialchars($row1['calculation_mode']); ?></a></td>
<td><a><?php echo htmlspecialchars($row1['brand_name']); ?></a></td>
<td><a><?php echo htmlspecialchars($row1['quantity']); ?></a></td>
<td><a><?php echo htmlspecialchars($row1['weight']); ?></a></td>
<td><a><?php echo htmlspecialchars($row1['rate']); ?></a></td>
<td>
<?php if (!empty($row1['image']) && file_exists(__DIR__ . '/../../../public/uploads/product_images/' . $row1['image'])): ?>
<img src="<?= str_replace('assets/', 'uploads/', $assets_path) ?>product_images/<?php echo htmlspecialchars($row1['image']); ?>" alt="product" width="80">
<?php else: ?>
<img src="<?= $assets_path ?>img/icons/upload.svg" alt="no image" width="40">
<?php endif; ?>
</td>

<td>
<a class="me-3" href="product_card.php?id=<?= $row1['product_id'] ?>" data-bs-toggle="tooltip" title="View">
<img src="<?= $assets_path ?>img/icons/eye.svg" alt="img">
</a>
<a class="me-3" href="update_product.php?id=<?= $row1['product_id'] ?>" data-bs-toggle="tooltip" title="Edit">
<img src="<?= $assets_path ?>img/icons/edit.svg" alt="img">
</a>
<a class="confirm-text" href="/api/delete_product.php?id=<?= $row1['product_id'] ?>" onclick="return confirm('Are you sure you want to delete this product?');" data-bs-toggle="tooltip" title="Delete">
<img src="<?= $assets_path ?>img/icons/delete.svg" alt="img">
</a>
</td>
</tr>
<?php }?>
</tbody>
</table>
</div>
</div>
</div>

</div>
</div>
</div>


<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>