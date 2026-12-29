<?php
include __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../config/erp_enhancements_helper.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || strtolower($_SESSION['user']['role'] ?? '') !== 'admin') {
    echo "Unauthorized access. Admin only.";
    exit;
}

ensureErpEnhancementTables($conn);

$logs = [];
$modules = [];
$res = $conn->query("SELECT * FROM activity_logs ORDER BY id DESC LIMIT 500");
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $logs[] = $r;
        if (!empty($r['module'])) $modules[$r['module']] = true;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<body>
<div id="global-loader"><div class="whirly-loader"></div></div>
<div class="main-wrapper">
<?php include __DIR__ . '/../partials/header.php'; ?>
<?php include __DIR__ . '/../partials/sidebar.php'; ?>

<div class="page-wrapper">
<div class="content">
    <div class="page-header">
        <div class="page-title">
            <h4>Active Logs &amp; Activity Tracking</h4>
            <h6>Audit trail of employee actions across Products, Stock, Warehouse, Quotations, Invoices, Follow-Ups &amp; Returns</h6>
        </div>
    </div>

    <div class="card p-3 mb-3 border-0 shadow-sm">
        <div class="row g-2">
            <div class="col-md-5">
                <input type="text" id="logSearch" class="form-control" placeholder="Search by employee, activity, or value...">
            </div>
            <div class="col-md-4">
                <select id="logModuleFilter" class="form-select">
                    <option value="">All Modules</option>
                    <?php foreach (array_keys($modules) as $m): ?>
                        <option value="<?= strtolower(htmlspecialchars($m)) ?>"><?= htmlspecialchars($m) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="button" class="btn btn-outline-secondary w-100" onclick="$('#logSearch').val(''); $('#logModuleFilter').val(''); filterLogs();">Reset</button>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>#</th>
                            <th>Employee</th>
                            <th>Module</th>
                            <th>Activity Performed</th>
                            <th>Previous Value</th>
                            <th>Updated Value</th>
                            <th>Date &amp; Time</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($logs)): ?>
                            <tr><td colspan="7" class="text-center py-4 text-muted">No activity logs recorded yet. Actions performed from now on will appear here.</td></tr>
                        <?php else: ?>
                            <?php foreach ($logs as $l): ?>
                                <tr class="log-row"
                                    data-search="<?= strtolower(htmlspecialchars(($l['user_name'] ?? '') . ' ' . ($l['activity'] ?? '') . ' ' . ($l['previous_value'] ?? '') . ' ' . ($l['updated_value'] ?? ''))) ?>"
                                    data-mod="<?= strtolower(htmlspecialchars($l['module'] ?? '')) ?>">
                                    <td class="text-muted"><?= (int)$l['id'] ?></td>
                                    <td class="fw-bold"><?= htmlspecialchars($l['user_name'] ?: 'System') ?></td>
                                    <td><span class="badge bg-primary"><?= htmlspecialchars($l['module']) ?></span></td>
                                    <td><?= htmlspecialchars($l['activity']) ?></td>
                                    <td class="text-muted"><?= htmlspecialchars($l['previous_value'] ?: '—') ?></td>
                                    <td class="text-success fw-semibold"><?= htmlspecialchars($l['updated_value'] ?: '—') ?></td>
                                    <td class="text-nowrap text-muted"><?php
                                        $rawTs = trim((string)($l['created_at'] ?? ''));
                                        if ($rawTs !== '') {
                                            try {
                                                $dt = new DateTime($rawTs, new DateTimeZone('UTC'));
                                                $dt->setTimezone(new DateTimeZone('Asia/Kolkata'));
                                                echo htmlspecialchars($dt->format('d M Y, h:i:s A'));
                                            } catch (Throwable $e) {
                                                echo htmlspecialchars($rawTs);
                                            }
                                        } else {
                                            echo '—';
                                        }
                                    ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
</div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>
<script>
function filterLogs() {
    const q = $('#logSearch').val().toLowerCase().trim();
    const m = $('#logModuleFilter').val().toLowerCase().trim();
    $('.log-row').each(function() {
        const s = $(this).data('search') || '';
        const mod = $(this).data('mod') || '';
        $(this).toggle((!q || s.includes(q)) && (!m || mod === m));
    });
}
$('#logSearch').on('input', filterLogs);
$('#logModuleFilter').on('change', filterLogs);
</script>
</body>
</html>
