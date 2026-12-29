<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
requireRoles(['admin', 'sales']);

$customers = $conn->query("SELECT id, name, phone, company, contact_person, address, additional_info, created_at FROM customers ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<link rel="stylesheet" href="<?= $assets_path ?>css/premium-tables.css">
<style>
    .customer-list-card { overflow: hidden; }
    .customer-list-wrap { max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
    .customer-list-table { min-width: 900px; margin: 0; }
    .customer-list-table th, .customer-list-table td { white-space: nowrap; }
    .customer-list-table th { min-width: 130px; }
    .customer-list-table th:first-child { min-width: 180px; }
    .customer-list-table th:nth-child(5), .customer-list-table th:nth-child(6) { min-width: 190px; }
    .customer-list-table th:last-child { min-width: 110px; width: 110px; }
    .customer-list-table th:first-child { min-width: 44px; width: 44px; }
    .customer-list-table td:nth-child(5), .customer-list-table td:nth-child(6) { max-width: 230px; overflow: hidden; text-overflow: ellipsis; }
    .customer-list-table td:last-child a { display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; transition: .15s; }
    .customer-list-table td:last-child a:hover { background: #FFF1E6; }
    @media (max-width: 767px) { .customer-list-card .card-body { padding: 14px; } .customer-list-table { min-width: 820px; } }
</style>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>
<div class="page-wrapper">
<div class="content">
<div class="page-header">
    <div class="page-title">
        <h4>Customer List</h4>
        <h6>Manage customer information</h6>
    </div>
    <div class="page-btn">
        <a href="add_customer.php" class="btn btn-added">
            <img src="<?= $assets_path ?>img/icons/plus.svg" alt="img" class="me-1">Add Customer
        </a>
        <?php if (in_array($role, ['admin', 'sales'], true)): ?>
        <button type="button" class="btn btn-added ms-2" id="delete-selected-customers">
            <img src="<?= $assets_path ?>img/icons/delete.svg" alt="Delete" class="me-1">Delete Selected
        </button>
        <?php endif; ?>
    </div>
</div>

<div class="card customer-list-card">
<div class="card-body">
<div class="row mb-3 align-items-center g-2">
    <div class="col-md-5 col-lg-4">
        <div class="input-group">
            <span class="input-group-text bg-white"><i class="fas fa-search text-muted"></i></span>
            <input type="text" id="customerSearchInput" class="form-control" placeholder="Search by name, company, contact, phone, address...">
            <button type="button" class="btn btn-outline-secondary d-none" id="clearCustomerSearch" title="Clear search">&times;</button>
        </div>
    </div>
</div>
<div class="table-responsive customer-list-wrap">
<table class="table datanew customer-list-table">
<thead>
<tr>
    <th><label class="checkboxs"><input type="checkbox" id="select-all-customers" aria-label="Select all customers"><span class="checkmarks"></span></label></th>
    <th>Customer Name</th>
    <th>Company</th>
    <th>Contact Person</th>
    <th>Phone</th>
    <th>Address</th>
    <th>Additional Info</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php if (!$customers || $customers->num_rows === 0): ?>
<tr><td colspan="8" class="text-center">No customers found.</td></tr>
<?php else: while ($customer = $customers->fetch_assoc()):
    $custSearch = strtolower(trim(
        ($customer['name'] ?? '') . ' ' .
        ($customer['company'] ?? '') . ' ' .
        ($customer['contact_person'] ?? '') . ' ' .
        ($customer['phone'] ?? '') . ' ' .
        ($customer['address'] ?? '') . ' ' .
        ($customer['additional_info'] ?? '')
    ));
?>
<tr class="customer-row" data-search="<?= htmlspecialchars($custSearch) ?>">
    <td><label class="checkboxs"><input type="checkbox" class="customer-checkbox" value="<?= (int)$customer['id'] ?>" aria-label="Select <?= htmlspecialchars($customer['name']) ?>"><span class="checkmarks"></span></label></td>
    <td><?= htmlspecialchars($customer['name'] ?? '') ?></td>
    <td><?= htmlspecialchars($customer['company'] ?? '') ?></td>
    <td><?= htmlspecialchars($customer['contact_person'] ?? '') ?></td>
    <td><?= htmlspecialchars($customer['phone'] ?? '') ?></td>
    <td><?= htmlspecialchars($customer['address'] ?? '') ?></td>
    <td><?= htmlspecialchars($customer['additional_info'] ?? '') ?></td>
    <td>
        <a href="ledger.php?customer_id=<?= (int)$customer['id'] ?>" class="me-2 text-primary" data-bs-toggle="tooltip" title="View Customer Ledger">
            <i class="fas fa-book-open"></i>
        </a>
        <a class="me-3" href="customer_edit.php?id=<?= (int)$customer['id'] ?>" data-bs-toggle="tooltip" title="Edit">
            <img src="<?= $assets_path ?>img/icons/edit.svg" alt="Edit">
        </a>
        <?php if (in_array($role, ['admin', 'sales'], true)): ?>
        <a class="confirm-text" href="../../api/delete_customer.php?id=<?= (int)$customer['id'] ?>" onclick="return confirm('Delete this customer? Customers linked to quotations cannot be deleted.');" data-bs-toggle="tooltip" title="Delete">
            <img src="<?= $assets_path ?>img/icons/delete.svg" alt="Delete">
        </a>
        <?php endif; ?>
    </td>
</tr>
<?php endwhile; endif; ?>
</tbody>
</table>
</div>
</div>
</div>
</div>
</div>
</div>
<script src="<?= $assets_path ?>js/jquery-3.6.0.min.js"></script>
<script src="<?= $assets_path ?>js/bootstrap.bundle.min.js"></script>
<script src="<?= $assets_path ?>js/feather.min.js"></script>
<script src="<?= $assets_path ?>js/script.js"></script>
<?php if (in_array($role, ['admin', 'sales'], true)): ?>
<script>
$(function () {
    function filterCustomers() {
        const q = ($('#customerSearchInput').val() || '').toLowerCase().trim();
        $('#clearCustomerSearch').toggleClass('d-none', q === '');
        const tokens = q ? q.split(/\s+/).filter(Boolean) : [];
        let visible = 0;
        $('.customer-row').each(function () {
            const hay = ($(this).data('search') || '').toString();
            const match = tokens.every(t => hay.indexOf(t) !== -1);
            $(this).toggle(match);
            if (match) visible++;
        });
    }
    $('#customerSearchInput').on('input', filterCustomers);
    $('#clearCustomerSearch').on('click', function () {
        $('#customerSearchInput').val('').trigger('input').focus();
    });

    const selectAll = $('#select-all-customers');
    const deleteButton = $('#delete-selected-customers');

    function updateCustomerSelection() {
        const checked = $('.customer-checkbox:checked').length;
        deleteButton.prop('disabled', checked === 0);
        selectAll.prop('checked', $('.customer-checkbox').length > 0 && checked === $('.customer-checkbox').length);
    }

    selectAll.on('change', function () {
        $('.customer-checkbox').prop('checked', this.checked);
        updateCustomerSelection();
    });

    $(document).on('change', '.customer-checkbox', updateCustomerSelection);
    deleteButton.on('click', function () {
        const customerIds = $('.customer-checkbox:checked').map(function () { return this.value; }).get();
        if (!customerIds.length) {
            alert('Please select at least one customer.');
            return;
        }
        if (!confirm('Delete the selected customers? Customers linked to quotations will be skipped.')) {
            return;
        }

        deleteButton.prop('disabled', true);
        $.ajax({
            url: '/api/delete_customers.php',
            type: 'POST',
            data: { customer_ids: customerIds },
            dataType: 'json'
        }).done(function (response) {
            alert(response.message || 'Bulk delete completed.');
            window.location.reload();
        }).fail(function (xhr) {
            alert(xhr.responseJSON && xhr.responseJSON.message ? xhr.responseJSON.message : 'Unable to delete selected customers.');
            updateCustomerSelection();
        });
    });
});
</script>
<?php endif; ?>
</body>
</html>
