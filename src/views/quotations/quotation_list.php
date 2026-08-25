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
<link rel="stylesheet" href="../../../public/assets/css/premium-tables.css">
<style>
  .quotation-list-card { overflow: hidden; }
  .quotation-list-wrap { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .quotation-list-table { min-width: 980px; margin: 0; }
  .quotation-list-table th, .quotation-list-table td { white-space: nowrap; }
  .quotation-list-table th { min-width: 125px; }
  .quotation-list-table th:first-child { min-width: 44px; width: 44px; }
  .quotation-list-table th:nth-child(2) { min-width: 130px; }
  .quotation-list-table th:nth-child(3) { min-width: 170px; }
  .quotation-list-table th:nth-child(4), .quotation-list-table th:nth-child(5) { min-width: 150px; }
  .quotation-list-table th:last-child { min-width: 135px; width: 135px; }
  .quotation-list-table td:nth-child(4), .quotation-list-table td:nth-child(5) { max-width: 220px; overflow: hidden; text-overflow: ellipsis; }
  .quotation-list-table td:last-child a { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; transition: .15s; }
  .quotation-list-table td:last-child a:hover { background: #FFF1E6; }
  @media (max-width: 767px) { .quotation-list-card .card-body { padding: 14px; } .quotation-list-table { min-width: 900px; } }
</style>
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
<button type="button" class="btn btn-added ms-2" id="delete-selected-quotations">
<img src="../../../public/assets/img/icons/delete.svg" alt="Delete" class="me-2"> Delete Selected
</button>
</div>
</div>

<div class="card quotation-list-card">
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

  <div class="table-responsive quotation-list-wrap">
    <table class="table datanew quotation-list-table">
      <thead>
        <tr>
          <th><label class="checkboxs"><input type="checkbox" id="select-all"><span class="checkmarks"></span></label></th>
          <th>Quotation No</th>
          <th>Customer Name</th>
          <th>Company</th>
          <th>Contact Person</th>
          <th>Phone</th>
          <th>Quotation Date</th>
          <th>Status</th>
          <th>Grand Total</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $sql = "SELECT
              q.id AS quotation_id,
              c.name AS client_name,
              c.company,
              c.contact_person,
              c.phone,
              q.status,
              q.created_at,
              q.grand_total
                FROM quotations q
            JOIN customers c ON c.id = q.customer_id
            ORDER BY q.id DESC";

        $res = $conn->query($sql);

        if (!$res) {
            echo "<tr><td colspan='10'>Error loading quotations: " . htmlspecialchars($conn->error()) . "</td></tr>";
        } elseif ($res->num_rows == 0) {
            echo "<tr><td colspan='10' class='text-center'>No quotations found.</td></tr>";
        } else {
            while ($row = $res->fetch_assoc()) {

                $statusBadge = $row['status'] === 'final'
                    ? "<span class='badge bg-success'>Final</span>"
                    : "<span class='badge bg-warning text-dark'>Draft</span>";

                echo "<tr>
                    <td><label class='checkboxs'><input type='checkbox' class='quotation-checkbox' value='{$row['quotation_id']}' aria-label='Select quotation'><span class='checkmarks'></span></label></td>
                    <td>QTN-" . str_pad($row['quotation_id'], 4, '0', STR_PAD_LEFT) . "</td>
                  <td>" . htmlspecialchars($row['client_name'] ?? '') . "</td>
                  <td>" . htmlspecialchars($row['company'] ?? '') . "</td>
                  <td>" . htmlspecialchars($row['contact_person'] ?? '') . "</td>
                  <td>" . htmlspecialchars($row['phone'] ?? '') . "</td>
                  <td>" . date('d-m-Y', strtotime($row['created_at'])) . "</td>
                  <td>$statusBadge</td>
                    <td>" . number_format($row['grand_total'], 2) . "</td>
                    <td>";

                echo "<a class='me-3' href='quotation_view.php?id={$row['quotation_id']}' data-bs-toggle='tooltip' title='View'><img src=\"../../../public/assets/img/icons/eye.svg\" alt=\"View\"></a>";

                if (in_array($role, ['admin', 'sales'], true)) {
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
<script>
$(function () {
  const selectAll = $('#select-all');
  const deleteButton = $('#delete-selected-quotations');

  function updateQuotationSelection() {
    const checked = $('.quotation-checkbox:checked').length;
    deleteButton.prop('disabled', checked === 0);
    selectAll.prop('checked', $('.quotation-checkbox').length > 0 && checked === $('.quotation-checkbox').length);
  }

  selectAll.on('change', function () {
    $('.quotation-checkbox').prop('checked', this.checked);
    updateQuotationSelection();
  });
  $(document).on('change', '.quotation-checkbox', updateQuotationSelection);

  deleteButton.on('click', function () {
    const quotationIds = $('.quotation-checkbox:checked').map(function () { return this.value; }).get();
    if (!quotationIds.length) {
      alert('Please select at least one quotation.');
      return;
    }
    if (!confirm('Delete the selected quotations? Finalized quotations will be skipped.')) {
      return;
    }

    deleteButton.prop('disabled', true);
    $.ajax({
      url: '/api/delete_quotations.php',
      type: 'POST',
      data: { quotation_ids: quotationIds },
      dataType: 'json'
    }).done(function (response) {
      alert(response.message || 'Bulk delete completed.');
      window.location.reload();
    }).fail(function (xhr) {
      alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to delete selected quotations.');
      updateQuotationSelection();
    });
  });
});
</script>
</body>
</html>
