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
<a href="../purchases/purchase_entry.php" class="btn btn-added">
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
      <div class="search-input">
        <a class="btn btn-searchset"><img src="<?= $assets_path ?>img/icons/search-white.svg" alt="img"></a>
      </div>
    </div>
    <div class="wordset">
      <ul>
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="print" onclick="window.print()"><img src="<?= $assets_path ?>img/icons/printer.svg" alt="img"></a></li>
      </ul>
    </div>
  </div>

  <div class="table-responsive">
    <table class="table datanew">
      <thead>
        <tr>
          <th><label class="checkboxs"><input type="checkbox" id="select-all"><span class="checkmarks"></span></label></th>
          <th>Invoice No</th>
          <th>Supplier / Party</th>
          <th>Invoice Date</th>
          <th>Product Name</th>
          <th>Qty</th>
          <th>Weight</th>
          <th>Unit Rate</th>
          <th>Total Cost</th>
          <th>Vehicle No</th>
          <th>Driver Name</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $sql = "SELECT 
                    pi.id AS invoice_id,
                    COALESCE(pi.invoice_no, pi.invoice_number, 'PINV-' || pi.id) AS invoice_no,
                    COALESCE(pi.party_name, pi.supplier_name, 'Supplier') AS party_name,
                    pi.invoice_date,
                    COALESCE(pi.delivery_details, '-') AS delivery_details,
                    COALESCE(pi.vehicle_no, '-') AS vehicle_no,
                    COALESCE(pi.driver_name, '-') AS driver_name,
                    COALESCE(p.product_name, 'General Material') AS product_name,
                    COALESCE(it.quantity, 0) AS quantity,
                    COALESCE(it.weight, 0) AS weight,
                    COALESCE(it.mode, p.calculation_mode, 'per_piece') AS mode,
                    COALESCE(it.rate, 0) AS rate,
                    COALESCE(it.amount, it.total, pi.grand_total, pi.total_amount, 0) AS total_amount
                FROM purchase_invoices pi
                LEFT JOIN purchase_items it ON (pi.id = it.purchase_invoice_id OR pi.id = it.invoice_id)
                LEFT JOIN products p ON it.product_id = p.product_id
                ORDER BY pi.id DESC";

        $res = $conn->query($sql);
        if ($res) {
          while ($row = $res->fetch_assoc()) {
            $formattedRate = number_format((float)$row['rate'], 2);
            $formattedTotal = number_format((float)$row['total_amount'], 2);
            $formattedWeight = number_format((float)$row['weight'], 2);
            echo "<tr>
              <td><label class='checkboxs'><input type='checkbox'><span class='checkmarks'></span></label></td>
              <td><span class='badge bg-light text-dark font-weight-bold'>{$row['invoice_no']}</span></td>
              <td><strong>{$row['party_name']}</strong></td>
              <td>{$row['invoice_date']}</td>
              <td>{$row['product_name']}</td>
              <td><span class='badge bg-info text-dark font-weight-bold'>{$row['quantity']}</span></td>
              <td>{$formattedWeight} kg</td>
              <td>₹{$formattedRate}</td>
              <td><strong class='text-success'>₹{$formattedTotal}</strong></td>
              <td>{$row['vehicle_no']}</td>
              <td>{$row['driver_name']}</td>
              <td>";
            if ($role === 'admin') {
              echo "<a class='me-3' href='../purchases/updatepurchase.php?id={$row['invoice_id']}' title='Edit'><img src=\"{$assets_path}img/icons/edit.svg\" alt=\"Edit\"></a>
                    <a class='me-3' href='../purchases/print_invoice.php?id={$row['invoice_id']}' target='_blank' title='Print Invoice'><img src=\"{$assets_path}img/icons/printer.svg\" alt=\"Print\"></a>";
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