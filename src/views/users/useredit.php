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
$userIsActive = in_array(strtolower(trim((string)($user['status'] ?? ''))), ['1', 'active', 'enabled'], true);
$success = $error = "";

// Handle form submission
if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = trim($_POST['role'] ?? '');
    $status = (string)($_POST['status'] ?? '') === '1' ? 1 : 0;

    if ($name === '' || $email === '' || $role === '') {
        $error = "Name, Email and Role are required.";
    } elseif ($isSelf && ($role !== $user['role'] || ($userIsActive && $status === 0))) {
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
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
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
                $userIsActive = in_array(strtolower(trim((string)($user['status'] ?? ''))), ['1', 'active', 'enabled'], true);
                if ($isSelf) {
                    $_SESSION['user']['status'] = $status;
                }
            } else {
                $error = "Error updating user: " . $conn->error();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        .user-form-card { max-width: 960px; margin: 0 auto; border: 1px solid #e9ecef; border-radius: 14px; box-shadow: 0 4px 20px rgba(16,24,40,.08); overflow: hidden; }
        .user-form-header { padding: 24px 30px; background: linear-gradient(135deg, #1E5AA8 0%, #F08A2E 100%); color: #fff; }
        .user-form-header h5 { margin: 0 0 5px; color: #fff; font-size: 22px; font-weight: 700; }
        .user-form-header p { margin: 0; color: rgba(255,255,255,.85); font-size: 13px; }
        .user-form-body { padding: 30px; }
        .user-form-section { margin-bottom: 24px; padding: 20px; background: #f8f9fa; border: 1px solid #e9ecef; border-radius: 8px; }
        .user-form-section h6 { margin: 0 0 18px; padding-bottom: 10px; border-bottom: 1px solid #d6eaf5; color: #1E5AA8; font-size: 16px; font-weight: 700; }
        .user-form-section label { display: block; margin-bottom: 7px; color: #344054; font-size: 12px; font-weight: 600; letter-spacing: .4px; text-transform: uppercase; }
        .user-form-section .form-control { min-height: 42px; border-color: #d9e2ec; border-radius: 6px; }
        .user-form-section .select2-container .select2-selection--single { min-height: 42px; border-color: #d9e2ec; border-radius: 6px; }
        .user-form-section .select2-container .select2-selection__rendered { line-height: 40px; }
        .user-form-section .select2-container .select2-selection__arrow { height: 40px; }
        .user-form-help { display: block; margin-top: 7px; color: #667085; font-size: 12px; }
        .user-required { color: #e74c3c; }
        .user-form-actions { text-align: right; }
        .user-form-actions .btn { min-width: 130px; margin-left: 8px; }
        @media (max-width: 575px) {
            .user-form-body { padding: 18px; }
            .user-form-header { padding: 20px; }
            .user-form-section { padding: 16px; }
            .user-form-actions { text-align: left; }
            .user-form-actions .btn { margin: 0 8px 0 0; }
        }
    </style>
<?php include __DIR__ . '/../partials/head.php';?>
</head>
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

            <div class="user-form-card">
                <div class="user-form-header">
                    <h5>Edit User Information</h5>
                    <p>Update account details, access role, and account status.</p>
                </div>
                <div class="user-form-body">
                    <?php if ($success): ?>
                        <div class="alert alert-success"><?php echo $success; ?></div>
                    <?php elseif ($error): ?>
                        <div class="alert alert-danger"><?php echo $error; ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="user-form-section">
                            <h6>Account Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Name <span class="user-required">*</span></label>
                                        <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($user['name'] ?? '') ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Email <span class="user-required">*</span></label>
                                        <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($user['email'] ?? '') ?>" required>
                                    </div>
                                </div>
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
                        <div class="user-form-section">
                            <h6>Access Details</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Password</label>
                                        <input type="password" name="password" class="form-control" placeholder="Leave blank to keep current password">
                                        <small class="user-form-help">Leave blank to keep the current password.</small>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Role <span class="user-required">*</span></label>
                                        <select name="role" class="form-control select2" required <?= $isSelf ? 'disabled' : '' ?>>
                                            <option value="">-- Select or enter role --</option>
                                            <?php foreach ($roles as $value => $label): ?>
                                                <option value="<?= htmlspecialchars($value) ?>" <?= $value === $user['role'] ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($isSelf): ?>
                                            <input type="hidden" name="role" value="<?= htmlspecialchars($user['role']) ?>">
                                            <small class="user-form-help">You cannot change your own role.</small>
                                        <?php else: ?>
                                            <small class="user-form-help">Select a listed role or type a new one.</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Status</label>
                                        <select name="status" class="form-control" <?= ($isSelf && $userIsActive) ? 'disabled' : '' ?>>
                                            <option value="1" <?= $userIsActive ? 'selected' : '' ?>>Active</option>
                                            <option value="0" <?= !$userIsActive ? 'selected' : '' ?>>Disabled</option>
                                        </select>
                                        <?php if ($isSelf && $userIsActive): ?>
                                            <input type="hidden" name="status" value="1">
                                            <small class="user-form-help">You cannot disable your own account.</small>
                                        <?php elseif ($isSelf): ?>
                                            <small class="user-form-help">Select Active to restore your account.</small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="user-form-actions">
                            <button type="submit" name="submit" class="btn btn-submit">Save Changes</button>
                            <a href="userlists.php" class="btn btn-cancel">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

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
