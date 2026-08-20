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

$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($user_id <= 0) {
    echo "Invalid user ID.";
    exit;
}

$result = $conn->query("SELECT * FROM users WHERE id = $user_id");
$user = $result ? $result->fetch_assoc() : null;

if (!$user) {
    echo "User not found.";
    exit;
}

$isSelf = $user_id === (int)$_SESSION['user']['id'];
$success = $error = "";

// Handle form submission
if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');
    $status = isset($_POST['status']) ? (int)$_POST['status'] : 1;

    if ($name === '' || $email === '' || $role === '') {
        $error = "Name, Email and Role are required.";
    } elseif ($isSelf && ($role !== $user['role'] || $status !== (int)$user['status'])) {
        $error = "You cannot change your own role or disable your own account.";
    } else {
        $dupCheck = $conn->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
        $dupCheck->bind_param("si", $email, $user_id);
        $dupCheck->execute();
        $dupResult = $dupCheck->get_result();

        if ($dupResult && $dupResult->num_rows > 0) {
            $error = "Another user already uses this email.";
        } else {
            if ($password !== '') {
                $hashedPassword = md5($password);
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, password = ?, role = ?, status = ? WHERE id = ?");
                $stmt->bind_param("ssssii", $name, $email, $hashedPassword, $role, $status, $user_id);
            } else {
                $stmt = $conn->prepare("UPDATE users SET name = ?, email = ?, role = ?, status = ? WHERE id = ?");
                $stmt->bind_param("sssii", $name, $email, $role, $status, $user_id);
            }

            if ($stmt->execute()) {
                $success = "User updated successfully!";
                $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
                $user = $result->fetch_assoc();
            } else {
                $error = "Error updating user: " . $conn->error();
            }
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
                    <h6>Edit User</h6>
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
                                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                                </div>
                            </div>

                            <!-- Email -->
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                                </div>
                            </div>

                            <!-- Password -->
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Password</label>
                                    <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                                </div>
                            </div>

                            <?php
                            // Canonical roles the sidebar knows how to render. Any other
                            // role already present in the DB (legacy data) is appended
                            // too, so nothing already in use silently disappears.
                            $roles = ['admin' => 'Admin', 'sales' => 'Sales', 'inventory_manager' => 'Inventory Manager'];
                            $roleResult = $conn->query("SELECT DISTINCT role FROM users WHERE role IS NOT NULL AND role != '' ORDER BY role ASC");
                            if ($roleResult) {
                                while ($row = $roleResult->fetch_assoc()) {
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
                                    <select name="role" class="form-control select2" required <?= $isSelf ? 'disabled' : '' ?>>
                                        <option value="">-- Select or enter role --</option>
                                        <?php foreach ($roles as $value => $label): ?>
                                            <option value="<?= htmlspecialchars($value) ?>" <?= $value === $user['role'] ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if ($isSelf): ?>
                                        <input type="hidden" name="role" value="<?= htmlspecialchars($user['role']) ?>">
                                        <small>You cannot change your own role.</small>
                                    <?php else: ?>
                                        <small>You can type a new role if not listed.</small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Status -->
                            <div class="col-lg-4 col-sm-6 col-12">
                                <div class="form-group">
                                    <label>Status</label>
                                    <select name="status" class="form-control" <?= $isSelf ? 'disabled' : '' ?>>
                                        <option value="1" <?= (int)$user['status'] === 1 ? 'selected' : '' ?>>Active</option>
                                        <option value="0" <?= (int)$user['status'] === 0 ? 'selected' : '' ?>>Disabled</option>
                                    </select>
                                    <?php if ($isSelf): ?>
                                        <input type="hidden" name="status" value="<?= (int)$user['status'] ?>">
                                        <small>You cannot disable your own account.</small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Submit -->
                            <div class="col-lg-12">
                                <button type="submit" name="submit" class="btn btn-primary">Save Changes</button>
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
            data.push(tag);
        }
    });
});
</script>

</body>
</html>
