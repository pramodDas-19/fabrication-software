<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/erp_enhancements_helper.php';

requireRoles(['admin']);

$success = $error = "";

// Handle form submission
if (isset($_POST['submit'])) {
    $name = trim($_POST['name'] ?? '');
    $requestedCode = strtoupper(trim(preg_replace('/[^a-z0-9]/i', '', $_POST['user_code'] ?? '')));
    $password = $_POST['password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';
    $role = trim($_POST['role'] ?? '');
    $status = (string)($_POST['status'] ?? '1') === '0' ? 'inactive' : 'active';

    if ($name === '' || $password === '' || $role === '') {
        $error = "Full Name, Password and Role are required.";
    } elseif ($password !== $confirmPassword) {
        $error = "Password and Confirm Password do not match.";
    } elseif (strlen($password) < 4) {
        $error = "Password must be at least 4 characters.";
    } else {
        // Server-side unique User Code check / auto-generation (e.g., RAH001)
        $clean = strtoupper(preg_replace('/[^a-z]/i', '', $name));
        $prefix = str_pad(substr($clean, 0, 3), 3, 'U');
        $userCode = $requestedCode !== '' ? $requestedCode : ($prefix . '001');

        $codeCheck = $conn->prepare("SELECT id FROM users WHERE LOWER(user_code) = LOWER(?) LIMIT 1");
        $seq = 1;
        while (true) {
            $codeCheck->bind_param("s", $userCode);
            $codeCheck->execute();
            $codeResult = $codeCheck->get_result();
            if (!$codeResult || $codeResult->num_rows === 0) {
                break;
            }
            $userCode = $prefix . sprintf('%03d', $seq);
            $seq++;
        }

        $created_at = date('Y-m-d H:i:s');
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $conn->prepare("INSERT INTO users (name, user_code, email, password, role, status, created_at) VALUES (?, ?, NULL, ?, ?, ?, ?)");
        $stmt->bind_param("ssssss", $name, $userCode, $hashedPassword, $role, $status, $created_at);

        if ($stmt->execute()) {
            logActivity($conn, 'Users', "Created user $name ($userCode) with role $role", '', "Code: $userCode | Role: $role | Status: $status");
            header("Location: userlists.php?created=" . urlencode($userCode));
            exit;
        } else {
            $error = "Error adding user: " . $stmt->error;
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
                </div>
            </div>

            <div class="user-form-card">
                <div class="user-form-header">
                    <h5>User Information</h5>
                    <p>Create a user account and assign its access role.</p>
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
                                        <label>Full Name <span class="user-required">*</span></label>
                                        <input type="text" name="name" id="fullNameInput" class="form-control" placeholder="e.g., Rahul Sharma" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>User Code (Auto-Generated) <span class="user-required">*</span></label>
                                        <div class="input-group">
                                            <input type="text" name="user_code" id="userCodeInput" class="form-control fw-bold text-primary" placeholder="e.g., RAH001" readonly required>
                                            <button type="button" class="btn btn-outline-primary" id="regenCodeBtn" title="Regenerate User Code">
                                                <i class="fas fa-sync-alt"></i> Regenerate
                                            </button>
                                        </div>
                                        <small class="user-form-help">Staff will use this User Code + Password to sign in.</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <?php
                        $roles = ['admin' => 'Admin', 'manager' => 'Manager', 'sales' => 'Sales', 'inventory_manager' => 'Inventory Manager'];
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
                        <div class="user-form-section">
                            <h6>Access Details</h6>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Password <span class="user-required">*</span></label>
                                        <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Enter password" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Confirm Password <span class="user-required">*</span></label>
                                        <input type="password" name="confirm_password" id="confirmPasswordInput" class="form-control" placeholder="Re-enter password" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Role <span class="user-required">*</span></label>
                                        <select name="role" class="form-control select2" required>
                                            <option value="">-- Select role --</option>
                                            <?php foreach ($roles as $value => $label): ?>
                                                <option value="<?= htmlspecialchars($value) ?>"><?= htmlspecialchars($label) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group">
                                        <label>Account Status <span class="user-required">*</span></label>
                                        <select name="status" class="form-control" required>
                                            <option value="1" selected>Active</option>
                                            <option value="0">Inactive (Disabled)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="user-form-actions">
                            <button type="submit" name="submit" class="btn btn-submit">Add User</button>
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
    let codeOffset = 0;
    function fetchUserCode(offsetVal) {
        const name = $('#fullNameInput').val().trim();
        if (!name) {
            $('#userCodeInput').val('');
            return;
        }
        $.getJSON('/api/generate_user_code.php', { name: name, offset: offsetVal }, function(res) {
            if (res && res.success) {
                $('#userCodeInput').val(res.user_code);
            }
        });
    }

    $('#fullNameInput').on('input blur', function() {
        codeOffset = 0;
        fetchUserCode(0);
    });

    $('#regenCodeBtn').on('click', function() {
        codeOffset++;
        fetchUserCode(codeOffset);
    });

    $('.select2').select2({
        placeholder: "Select role",
        allowClear: true
    });

    // Ensure role & password match before submit
    $('form').submit(function() {
        const selectedRole = $('select[name="role"]').val();
        if (!selectedRole || selectedRole.trim() === "") {
            alert("Please select a role.");
            return false;
        }
        if ($('#passwordInput').val() !== $('#confirmPasswordInput').val()) {
            alert("Password and Confirm Password do not match.");
            return false;
        }
    });
});
</script>

</body>
</html>
