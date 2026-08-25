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
    $contact_person = $conn->real_escape_string($_POST['contact_person'] ?? '');
    $address = $conn->real_escape_string($_POST['address']);
    $info = $conn->real_escape_string($_POST['additional_info']);

        $sql = "INSERT INTO customers (name, phone, company, contact_person, address, additional_info)
          VALUES ('$name', '$phone', '$company', '$contact_person', '$address', '$info')";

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
    .customer-form-card { max-width: 960px; margin: 0 auto; border: 1px solid #e9ecef; border-radius: 14px; box-shadow: 0 4px 20px rgba(16,24,40,.08); overflow: hidden; }
    .customer-form-header { padding: 24px 30px; background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; }
    .customer-form-header h5 { margin: 0 0 5px; color: #fff; font-size: 22px; font-weight: 700; }
    .customer-form-header p { margin: 0; color: rgba(255,255,255,.85); font-size: 13px; }
    .customer-form-body { padding: 30px; }
    .customer-form-section { margin-bottom: 24px; padding: 20px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; }
    .customer-form-section h6 { margin: 0 0 18px; padding-bottom: 10px; border-bottom: 1px solid #d6eaf5; color: #1E5AA8; font-size: 16px; font-weight: 700; }
    .customer-form-section label { display: block; margin-bottom: 7px; color: #344054; font-size: 12px; font-weight: 600; letter-spacing: .4px; text-transform: uppercase; }
    .customer-form-section .form-control { min-height: 42px; border-color: #d9e2ec; border-radius: 6px; }
    .customer-form-section textarea.form-control { min-height: 86px; resize: vertical; }
    .customer-required { color: #e74c3c; }
    .customer-form-actions { text-align: right; }
    .customer-form-actions .btn { min-width: 130px; margin-left: 8px; }
    @media (max-width: 575px) { .customer-form-body { padding: 18px; } .customer-form-header { padding: 20px; } .customer-form-section { padding: 16px; } .customer-form-actions { text-align: left; } .customer-form-actions .btn { margin: 0 8px 0 0; } }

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

      <div class="customer-form-card">
        <div class="customer-form-header">
          <h5>Customer Information</h5>
          <p>Add the customer and billing contact details below.</p>
        </div>
        <div class="customer-form-body">
          <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
          <?php endif; ?>

          <form method="post">
            <div class="customer-form-section">
              <h6>Basic Details</h6>
              <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Customer Name <span class="customer-required">*</span></label>
                  <input type="text" name="name" class="form-control" required>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Phone</label>
                  <input type="text" name="phone" class="form-control" required>
                </div>
              </div>
              </div>
            </div>
            <div class="customer-form-section">
              <h6>Contact Details</h6>
              <div class="row">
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
              </div>
            </div>
            <div class="customer-form-section">
              <h6>Additional Information</h6>
              <div class="row">
              <div class="col-md-12">
                <div class="form-group">
                  <label>Additional Info</label>
                  <textarea name="additional_info" class="form-control" rows="2"></textarea>
                </div>
              </div>
              </div>
            </div>
            <div class="customer-form-actions">
              <div class="col-12">
                <button type="submit" class="btn btn-submit">Save Customer</button>
                <a href="customer_list.php" class="btn btn-cancel">Cancel</a>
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
