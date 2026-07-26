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
<h4>All Quotations</h4>
<h6>Manage your Quotations</h6>
</div>
<div class="page-btn">
<a href="create_quotation.php" class="btn btn-added">
<img src="../../../public/assets/img/icons/plus.svg" alt="img" class="me-2"> Add Quotation
</a>
</div>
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
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="pdf"><img src="../../../public/assets/img/icons/pdf.svg" alt="img"></a></li>
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="excel"><img src="../../../public/assets/img/icons/excel.svg" alt="img"></a></li>
        <li><a data-bs-toggle="tooltip" data-bs-placement="top" title="print"><img src="../../../public/assets/img/icons/printer.svg" alt="img"></a></li>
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
            <input type="text" placeholder="Search Customer Name" class="form-control">
          </div>
        </div>
        <div class="col-lg-1 col-sm-6 col-12 ms-auto">
          <div class="form-group">
            <a class="btn btn-filters ms-auto"><img src="../../../public/assets/img/icons/search-whites.svg" alt="img"></a>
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
          <th>Quotation No</th>
          <th>Customer Name</th>
          <th>Quotation Date</th>
          <th>Status</th>
          <th>Product</th>
          <th>Mode</th>
          <th>Qty</th>
          <th>Base Price</th>
          <th>+/-</th>
          <th>Final Price</th>
          <th>Subtotal</th>
          <th>Grand Total</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $sql = "SELECT
                    q.quotation_id,
                    q.client_name,
                    q.status,
                    q.created_at,
                    q.grand_total,
                    p.product_name,
                    qi.mode,
                    qi.quantity,
                    qi.base_price,
                    qi.adjustment,
                    qi.final_price,
                    qi.amount
                FROM quotations q
                JOIN quotation_items qi ON qi.quotation_id = q.quotation_id
                JOIN products p ON p.product_id = qi.product_id
                ORDER BY q.quotation_id DESC";

        $res = $conn->query($sql);

        if (!$res) {
            echo "<tr><td colspan='14'>Error loading quotations: " . htmlspecialchars($conn->error()) . "</td></tr>";
        } elseif ($res->num_rows() == 0) {
            echo "<tr><td colspan='14' class='text-center'>No quotations found.</td></tr>";
        } else {
            while ($row = $res->fetch_assoc()) {

                $statusBadge = $row['status'] === 'final'
                    ? "<span class='badge bg-success'>Final</span>"
                    : "<span class='badge bg-warning text-dark'>Draft</span>";

                $adjustmentDisplay = $row['adjustment'] > 0
                    ? "+" . number_format($row['adjustment'], 2)
                    : number_format($row['adjustment'], 2);

                echo "<tr>
                    <td><label class='checkboxs'><input type='checkbox'><span class='checkmarks'></span></label></td>
                    <td>QTN-" . str_pad($row['quotation_id'], 4, '0', STR_PAD_LEFT) . "</td>
                    <td>{$row['client_name']}</td>
                    <td>" . date('d-m-Y', strtotime($row['created_at'])) . "</td>
                    <td>$statusBadge</td>
                    <td>{$row['product_name']}</td>
                    <td>{$row['mode']}</td>
                    <td>{$row['quantity']}</td>
                    <td>" . number_format($row['base_price'], 2) . "</td>
                    <td>$adjustmentDisplay</td>
                    <td>" . number_format($row['final_price'], 2) . "</td>
                    <td>" . number_format($row['amount'], 2) . "</td>
                    <td>" . number_format($row['grand_total'], 2) . "</td>
                    <td>";

                echo "<a class='me-3' href='quotation_view.php?id={$row['quotation_id']}' data-bs-toggle='tooltip' title='View'><img src=\"../../../public/assets/img/icons/eye.svg\" alt=\"View\"></a>";

                if ($role === 'admin') {
                    echo "<a class='me-3' href='quotation_edit.php?id={$row['quotation_id']}' data-bs-toggle='tooltip' title='Edit'><img src=\"../../../public/assets/img/icons/edit.svg\" alt=\"Edit\"></a>
                          <a class='me-3' href='quotation_delete.php?id={$row['quotation_id']}' onclick=\"return confirm('Are you sure you want to delete this quotation?')\" data-bs-toggle='tooltip' title='Delete'><img src=\"../../../public/assets/img/icons/delete.svg\" alt=\"Delete\"></a>
                          <a class='me-3' href='quotation_print.php?id={$row['quotation_id']}' target='_blank' data-bs-toggle='tooltip' title='Print'><img src=\"../../../public/assets/img/icons/printer.svg\" alt=\"Print\"></a>";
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


<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>

<script src="../../../public/assets/js/feather.min.js"></script>

<script src="../../../public/assets/js/jquery.slimscroll.min.js"></script>

<script src="../../../public/assets/js/jquery.dataTables.min.js"></script>
<script src="../../../public/assets/js/dataTables.bootstrap4.min.js"></script>

<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>

<script src="../../../public/assets/js/moment.min.js"></script>
<script src="../../../public/assets/js/bootstrap-datetimepicker.min.js"></script>

<script src="../../../public/assets/plugins/select2/js/select2.min.js"></script>

<script src="../../../public/assets/plugins/sweetalert/sweetalert2.all.min.js"></script>
<script src="../../../public/assets/plugins/sweetalert/sweetalerts.min.js"></script>

<script src="../../../public/assets/js/script.js"></script>
</body>
</html>
