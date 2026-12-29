<?php
include __DIR__ . '/../../config/db.php';
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

if ($_SESSION['user']['role'] !== 'admin') {
    echo "Unauthorized access.";
    exit;
}

$query = "SELECT * FROM users ORDER BY id DESC";
$result = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<link rel="stylesheet" href="<?= $assets_path ?>css/premium-tables.css">
<style>
    .user-list-card { overflow: hidden; }
    .user-list-wrap { max-width: 100%; overflow-x: hidden; }
    .user-list-table { width: 100% !important; min-width: 0 !important; margin: 0; table-layout: fixed; }
    .user-list-table th, .user-list-table td { min-width: 0; padding: 10px 7px !important; white-space: normal; overflow-wrap: anywhere; }
    .user-list-table th { font-size: 10px !important; }
    .user-list-table th:nth-child(1) { width: 7%; }
    .user-list-table th:nth-child(2) { width: 14%; }
    .user-list-table th:nth-child(3) { width: 9%; }
    .user-list-table th:nth-child(4) { width: 20%; }
    .user-list-table th:nth-child(5) { width: 13%; }
    .user-list-table th:nth-child(6) { width: 17%; }
    .user-list-table th:nth-child(7) { width: 10%; }
    .user-list-table th:nth-child(8) { width: 10%; }
    .user-list-table td:first-child { color: #5B6479; text-align: center; }
    .user-list-table td:last-child { white-space: nowrap; }
    .user-list-table td:last-child a { display: inline-flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 7px; transition: .15s; }
    .user-list-table td:last-child a:hover { background: #FFF1E6; }
    @media (max-width: 991.98px) {
        .user-list-card .card-body { padding: 10px; }
        .user-list-wrap { overflow-x: auto !important; -webkit-overflow-scrolling: touch; }
        .user-list-table { width: auto !important; min-width: 820px !important; table-layout: auto !important; }
        .user-list-table th, .user-list-table td { padding: 10px 10px !important; font-size: 12px !important; white-space: nowrap !important; }
        .user-list-table th { font-size: 10.5px !important; }
        .user-list-table th:nth-child(n) { width: auto !important; }
        .user-list-table td:last-child a { width: 26px; height: 26px; }
        .user-list-table td:last-child a img { max-width: 14px; }
        .user-list-table .badges { white-space: nowrap; font-size: 11px; }
    }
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
<h4>User List</h4>
<h6>Manage your User</h6>
</div>
<div class="page-btn">
<a href="adduser.php" class="btn btn-added"><img src="<?= $assets_path ?>img/icons/plus.svg" alt="img">Add User</a>
</div>
</div>

<div class="card user-list-card">
<div class="card-body">
<div class="table-responsive user-list-wrap">
<table class="table datanew user-list-table">
<thead>
<tr>
    <th>Sr. No.</th>
    <th>Name</th>
    <th>User Code</th>
    <th>Email</th>
    <th>Role</th>
    <th>Created On</th>
    <th>Status</th>
    <th>Action</th>
</tr>
</thead>
<tbody>
<?php if (!$result || $result->num_rows === 0): ?>
<tr><td colspan="8" class="pt-empty">No users found.</td></tr>
<?php else: $serialNumber = 1; while ($row = $result->fetch_assoc()): ?>
<tr>
    <td><?= $serialNumber++ ?></td>
    <td><?= htmlspecialchars($row['name'] ?? '') ?></td>
    <td><?= htmlspecialchars($row['user_code'] ?? '') ?></td>
    <td><?= htmlspecialchars($row['email'] ?? '') ?></td>
    <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $row['role'] ?? ''))) ?></td>
    <td><?= !empty($row['created_at']) ? date('d-m-Y H:i', strtotime($row['created_at'])) : '' ?></td>
    <td>
        <?php if (in_array(strtolower((string)($row['status'] ?? '')), ['1', 'active', 'enabled'], true)): ?>
            <span class="bg-lightgreen badges">Active</span>
        <?php else: ?>
            <span class="bg-lightred badges">Disabled</span>
        <?php endif; ?>
    </td>
    <td>
        <a href="useredit.php?id=<?= (int)$row['id'] ?>" title="Edit" aria-label="Edit user">
            <img src="<?= $assets_path ?>img/icons/edit.svg" alt="">
        </a>
        <a href="userdelete.php?id=<?= (int)$row['id'] ?>" onclick="return confirm('Delete this user? This action cannot be undone.');" title="Delete" aria-label="Delete user">
            <img src="<?= $assets_path ?>img/icons/delete.svg" alt="">
        </a>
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


<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>
</body>
</html>
