<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

include __DIR__ . '/../../config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = $conn->real_escape_string($_POST['name']);
    $phone = $conn->real_escape_string($_POST['phone']);
    $company = $conn->real_escape_string($_POST['company']);
    $address = $conn->real_escape_string($_POST['address']);
    $info = $conn->real_escape_string($_POST['additional_info']);

    $sql = "INSERT INTO customers (name, phone, company, address, additional_info)
            VALUES ('$name', '$phone', '$company','$address', '$info')";

    if ($conn->query($sql)) {
        $new_id = $conn->insert_id();
        header("Location: ../quotations/create_quotation.php?new_customer=$new_id");
        exit;
    } else {
        $error = "Error saving customer: " . $conn->error();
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
          <h4>Customer Add</h4>
          <h6>Add New Customer</h6>
        </div>
      </div>

      <div class="card">
        <div class="card-body">
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
          <?php endif; ?>

          <form method="post">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Customer Name</label>
                  <input type="text" name="name" class="form-control" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Phone</label>
                  <input type="text" name="phone" class="form-control" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Company</label>
                  <input type="text" name="company" class="form-control">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Contact Person</label>
                  <input type="text" name="contact_person" class="form-control">
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label>Address</label>
                  <textarea name="address" class="form-control" rows="2"></textarea>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label>Additional Info</label>
                  <textarea name="additional_info" class="form-control" rows="2"></textarea>
                </div>
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-success">Save Customer</button>
                <a href="../quotations/create_quotation.php" class="btn btn-secondary">Cancel</a>
              </div>
            </div>
          </form>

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
