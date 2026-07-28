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
<h4>All Invoices</h4>
<h6>Manage your Invoices</h6>
</div>
<div class="page-btn">
<a href="purchase_entry.php" class="btn btn-added">
<img src="<?= $assets_path ?>img/icons/plus.svg" alt="img" class="me-2"> Add Invoice
</a>
</div>
</div>

<?php
include __DIR__ . '/../../config/db.php';
?>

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
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="pdf"><img src="<?= $assets_path ?>img/icons/pdf.svg" alt="img"></a></li>
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="excel"><img src="<?= $assets_path ?>img/icons/excel.svg" alt="img"></a></li>
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="print"><img src="<?= $assets_path ?>img/icons/printer.svg" alt="img"></a></li>
      </ul>
    </div>
  </div>

  <div class="card" id="filter_inputs">
    <div class="card-body pb-0">
      <div class="row">
        <div class="col-lg-3 col-sm-6 col-12">
          <div class="form-group">
            <input type="date" class="form-control" placeholder="From Date">
          </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-12">
          <div class="form-group">
            <input type="date" class="form-control" placeholder="To Date">
          </div>
        </div>
        <div class="col-lg-3 col-sm-6 col-12">
          <div class="form-group">
            <input type="text" placeholder="Search Party Name" class="form-control">
          </div>
        </div>
        <div class="col-lg-1 col-sm-6 col-12 ms-auto">
          <div class="form-group">
            <a class="btn btn-filters ms-auto"><img src="<?= $assets_path ?>img/icons/search-whites.svg" alt="img"></a>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table datanew">
      <thead>
        <tr>
          <th><label class="checkboxs"><input type="checkbox" id="select-all"><span class="checkmarks"></span></label></th>
          <th>Invoice No</th>
          <th>Party Name</th>
          <th>Invoice Date</th>
          <th>Delivery Details</th>
          <th>Vehicle No</th>
          <th>Driver Name</th>
          <th>Product</th>
          <th>Qty</th>
          <th>Weight</th>
          <th>Mode</th>
          
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $sql = "SELECT pi.invoice_no, COALESCE(pi.purchase_id, pi.id) as purchase_id, pi.party_name, pi.invoice_date, p.product_name, it.quantity, it.mode, it.weight, pi.delivery_details, pi.vehicle_no, pi.driver_name
                FROM purchase_invoices pi
                JOIN purchase_items it ON (pi.id = it.purchase_invoice_id OR pi.purchase_id = it.purchase_invoice_id OR pi.id = it.invoice_id)
                JOIN products p ON it.product_id = p.product_id
                ORDER BY pi.id DESC";

        $res = $conn->query($sql);
        if ($res) {
          while ($row = $res->fetch_assoc()) {
          echo "<tr>
            <td><label class='checkboxs'><input type='checkbox'><span class='checkmarks'></span></label></td>
            <td>{$row['invoice_no']}</td>
            <td>{$row['party_name']}</td>
            <td>{$row['invoice_date']}</td>
            <td>{$row['delivery_details']}</td>
             <td>{$row['vehicle_no']}</td>
            <td>{$row['driver_name']}</td>
            <td>{$row['product_name']}</td>
            <td>{$row['quantity']}</td>
            <td>{$row['weight']}</td>
            <td>{$row['mode']}</td>
            <td>";
         if ($role === 'admin') {
  echo "<a class='me-3' href='updatepurchase.php?id={$row['purchase_id']}'><img src=\"{$assets_path}img/icons/edit.svg\" alt=\"img\"></a>
        <a class='me-3' href=''><img src=\"{$assets_path}img/icons/delete.svg\" alt=\"img\"></a>
        <a class='me-3' href='print_invoice.php?id={$row['purchase_id']}' target='_blank'><img src=\"{$assets_path}img/icons/printer.svg\" alt=\"Print\"></a>";
}

          echo "</td></tr>";
        }
        }
        ?>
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