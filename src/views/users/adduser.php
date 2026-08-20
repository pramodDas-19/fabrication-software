<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
    echo "Unauthorized access.";
    exit;
}

if ($_SESSION['user']['role'] !== 'admin') {
    echo "Unauthorized access.";
    exit;
}

$success = $error = "";

// Handle form submission
if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $role === '') {
        $error = "Name, Email, Password and Role are all required.";
    } else {
        $status = 1;
        $created_at = date('Y-m-d H:i:s');
        $hashedPassword = md5($password);

        $stmt = $conn->prepare("INSERT INTO users (name, email, password, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssis", $name, $email, $hashedPassword, $role, $status, $created_at);

        if ($stmt->execute()) {
            $success = "User added successfully!";
        } else {
            $error = "Error adding user: " . $conn->error();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php';?>
<body>
<div class="main-wrapper">
    <?php include __DIR__ . '/../partials/header.php'; ?>
    <?php include __DIR__ . '/../partials/sidebar.php'; ?>

    <div class="page-wrapper">
        <div class="content">
            <div class="page-header">
                <div class="page-title">
                    <h4>User Management</h4>
                    <h6>Add User</h6>
                </div>
            </div>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php elseif ($error): ?>
                <div class="alert alert-danger"><?php echo $error; ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="card">
                    <div class="card-body">
                        <div class="row">
                            <!-- Name -->
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Name</label>
                                    <input type="text" name="name" class="form-control" required>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" required>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="password" name="password" class="form-control" required>
                                </div>
                            </div>
                            <?php
                            // Canonical roles the sidebar knows how to render. Any other
                            // role already present in the DB (legacy data) is appended
                            // too, so nothing already in use silently disappears.
                            $roles = ['admin' => 'Admin', 'sales' => 'Sales', 'inventory_manager' => 'Inventory Manager'];
                            $result = $conn->query("SELECT DISTINCT role FROM users WHERE role IS NOT NULL AND role != '' ORDER BY role ASC");
                            if ($result) {
                                while ($row = $result->fetch_assoc()) {
                                    $r = $row['role'];
                                    if (!isset($roles[$r])) {
                                        $roles[$r] = ucwords(str_replace('_', ' ', $r));
                                    }
                                }
                            }
                            ?>
                            <!-- Role -->
                          <div class="col-lg-4 col-sm-6 col-12">
                            <div class="form-group">
                                <label>Role</label>
                                <select name="role" class="form-control select2" required>
                                    <option value="">-- Select or enter role --</option>
                                    <?php foreach ($roles as $value => $label): ?>
                                        <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <small>You can type a new role if not listed.</small>
                            </div>
                        </div>


                            <!-- Submit -->
                            <div class="col-lg-12">
                                <button type="submit" name="submit" class="btn btn-primary">Submit</button>
                                <a href="userlists.php" class="btn btn-secondary">Cancel</a>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

        </div>
    </div>
</div>

<?php include __DIR__ . '/../partials/footer_scripts.php'; ?>

<script>
$(document).ready(function() {
    $('.select2').select2({
        tags: true,
        placeholder: "Select or add role",
        allowClear: true,
        createTag: function(params) {
            return {
                id: params.term,
                text: params.term,
                newOption: true
            };
        },
        insertTag: function (data, tag) {
            // Insert new tag at the end of the list
            data.push(tag);
        }
    });

    // Ensure role is set before form submit
    $('form').submit(function() {
        const selectedRole = $('select[name="role"]').val();
        if (!selectedRole || selectedRole.trim() === "") {
            alert("Please select or enter a role.");
            return false;
        }
    });
});
</script>

</body>
</html>
