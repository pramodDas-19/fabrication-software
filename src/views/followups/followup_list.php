<?php
include __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../config/erp_enhancements_helper.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || !in_array(strtolower($_SESSION['user']['role']), ['admin', 'sales'], true)) {
    echo "Unauthorized access.";
    exit;
}

ensureErpEnhancementTables($conn);

$today = date('Y-m-d');
$filterParam = trim($_GET['filter'] ?? 'all');

// Fetch all follow-ups joined with quotations, customers, and assigned user
$sql = "SELECT f.*,
               q.quotation_number, q.grand_total, q.status AS quote_status, q.created_by,
               c.name AS customer_name, c.phone AS customer_phone, c.company AS customer_company,
               COALESCE(u.name, u.email, 'Unassigned') AS salesperson_name
        FROM quotation_followups f
        INNER JOIN quotations q ON q.id = f.quotation_id
        LEFT JOIN customers c ON c.id = q.customer_id
        LEFT JOIN users u ON u.id = COALESCE(NULLIF(f.assigned_to, 0), q.created_by)
        ORDER BY
            CASE WHEN COALESCE(f.status, 'Pending') IN ('Converted', 'Not Interested') THEN 1 ELSE 0 END ASC,
            f.followup_date ASC, f.id DESC";

$followups = [];
$kpi = ['total' => 0, 'today' => 0, 'upcoming' => 0, 'pending' => 0, 'overdue' => 0, 'completed' => 0];

$res = $conn->query($sql);
if ($res) {
    while ($r = $res->fetch_assoc()) {
        $st = trim($r['status'] ?: 'Pending');
        if ($r['quote_status'] === 'converted' && $st !== 'Converted') {
            $st = 'Converted';
        }
        $r['resolved_status'] = $st;
        $fdate = substr((string)$r['followup_date'], 0, 10);
        $r['fdate_only'] = $fdate;

        $isDone = in_array($st, ['Converted', 'Not Interested'], true);
        $kpi['total']++;
        if ($isDone) {
            $kpi['completed']++;
        } else {
            $kpi['pending']++;
            if ($fdate === $today) $kpi['today']++;
            elseif ($fdate > $today) $kpi['upcoming']++;
            elseif ($fdate !== '' && $fdate < $today) $kpi['overdue']++;
        }
        $followups[] = $r;
    }
}

// Fetch quotations without follow-ups for quick-add dropdown
$quotesDropdown = [];
$qRes = $conn->query("SELECT q.id, q.quotation_number, q.grand_total, c.name AS customer_name
                      FROM quotations q LEFT JOIN customers c ON c.id = q.customer_id
                      ORDER BY q.id DESC LIMIT 100");
if ($qRes) {
    while ($qr = $qRes->fetch_assoc()) $quotesDropdown[] = $qr;
}

// Salespeople dropdown
$staffList = [];
$uRes = $conn->query("SELECT id, COALESCE(name, email) AS label FROM users WHERE LOWER(role) IN ('admin','sales') ORDER BY label ASC");
if ($uRes) {
    while ($ur = $uRes->fetch_assoc()) $staffList[] = $ur;
}
?>
<!DOCTYPE html>
<html lang="en">
<?php include __DIR__ . '/../partials/head.php'; ?>
<style>
    .fu-kpi-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 14px; margin-bottom: 20px; }
    @media (max-width: 1100px) { .fu-kpi-grid { grid-template-columns: repeat(3, 1fr); } }
    @media (max-width: 640px) { .fu-kpi-grid { grid-template-columns: repeat(2, 1fr); } }
    .fu-kpi { background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; cursor: pointer; transition: all 0.2s; }
    .fu-kpi:hover, .fu-kpi.active { border-color: #1E5AA8; box-shadow: 0 4px 12px rgba(30,90,168,0.12); }
    .fu-kpi span { display: block; font-size: 11px; font-weight: 700; text-transform: uppercase; color: #64748b; }
    .fu-kpi strong { display: block; font-size: 24px; font-weight: 800; color: #0f172a; margin-top: 4px; }
    .fu-kpi.today strong { color: #d97706; }
    .fu-kpi.overdue strong { color: #dc2626; }
    .fu-kpi.done strong { color: #059669; }
    .st-pill { font-size: 11px; font-weight: 700; padding: 4px 10px; border-radius: 999px; display: inline-block; }
    .st-Pending { background: #f1f5f9; color: #475569; }
    .st-Follow-Up-Today { background: #fef3c7; color: #b45309; }
    .st-Contacted { background: #e0f2fe; color: #0369a1; }
    .st-Interested { background: #dbeafe; color: #1d4ed8; }
    .st-Negotiation { background: #ede9fe; color: #6d28d9; }
    .st-Converted { background: #d1fae5; color: #047857; }
    .st-Not-Interested { background: #fee2e2; color: #b91c1c; }
    .btn-wa { background: #25D366; color: #fff; border: none; font-weight: 600; }
    .btn-wa:hover { background: #1ebe5d; color: #fff; }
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
            <h4>Customer Follow-Ups &amp; WhatsApp CRM</h4>
            <h6>Track pending quotations, scheduled follow-ups, and communicate directly on WhatsApp</h6>
        </div>
        <div class="page-btn">
            <button type="button" class="btn btn-primary" onclick="$('#newFollowupModal').modal('show')">
                <i class="fas fa-plus me-1"></i> Add Follow-Up
            </button>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="fu-kpi-grid">
        <div class="fu-kpi" onclick="setDateFilter('all')"><span>Total Follow-Ups</span><strong><?= $kpi['total'] ?></strong></div>
        <div class="fu-kpi today" onclick="setDateFilter('today')"><span>Today's Follow-Ups</span><strong><?= $kpi['today'] ?></strong></div>
        <div class="fu-kpi" onclick="setDateFilter('upcoming')"><span>Upcoming</span><strong><?= $kpi['upcoming'] ?></strong></div>
        <div class="fu-kpi overdue" onclick="setDateFilter('overdue')"><span>Overdue / Pending</span><strong><?= $kpi['overdue'] ?> <small style="font-size:12px;color:#64748b;">(<?= $kpi['pending'] ?> active)</small></strong></div>
        <div class="fu-kpi done" onclick="setDateFilter('completed')"><span>Completed / Converted</span><strong><?= $kpi['completed'] ?></strong></div>
    </div>

    <!-- Filter Bar -->
    <div class="card p-3 mb-3 border-0 shadow-sm">
        <div class="row g-2 align-items-center">
            <div class="col-md-4">
                <input type="text" id="fuSearch" class="form-control" placeholder="Search customer, phone, or quotation #...">
            </div>
            <div class="col-md-3">
                <select id="fuStatusFilter" class="form-select">
                    <option value="">All Statuses</option>
                    <option value="Pending">Pending</option>
                    <option value="Follow-Up Today">Follow-Up Today</option>
                    <option value="Contacted">Contacted</option>
                    <option value="Interested">Interested</option>
                    <option value="Negotiation">Negotiation</option>
                    <option value="Converted">Converted</option>
                    <option value="Not Interested">Not Interested</option>
                </select>
            </div>
            <div class="col-md-3">
                <select id="fuDateFilter" class="form-select">
                    <option value="all" <?= $filterParam === 'all' ? 'selected' : '' ?>>All Dates</option>
                    <option value="today" <?= $filterParam === 'today' ? 'selected' : '' ?>>Today's Follow-Ups</option>
                    <option value="upcoming" <?= $filterParam === 'upcoming' ? 'selected' : '' ?>>Upcoming</option>
                    <option value="overdue" <?= $filterParam === 'overdue' ? 'selected' : '' ?>>Overdue</option>
                    <option value="pending" <?= $filterParam === 'pending' ? 'selected' : '' ?>>All Pending / Active</option>
                    <option value="completed" <?= $filterParam === 'completed' ? 'selected' : '' ?>>Completed / Converted</option>
                </select>
            </div>
            <div class="col-md-2">
                <button type="button" class="btn btn-outline-secondary w-100" onclick="resetFuFilters()">Reset</button>
            </div>
        </div>
    </div>

    <!-- Follow-Ups Table -->
    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>Customer</th>
                            <th>Quotation</th>
                            <th>Amount (₹)</th>
                            <th>Follow-Up Date</th>
                            <th>Status</th>
                            <th>Salesperson</th>
                            <th>Remarks</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="fuTableBody">
                        <?php if (empty($followups)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">No follow-up records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($followups as $f):
                                $st = $f['resolved_status'];
                                $stClass = 'st-' . str_replace(' ', '-', $st);
                                $fdate = $f['fdate_only'];
                                $isDone = in_array($st, ['Converted', 'Not Interested'], true);
                                $bucket = $isDone ? 'completed' : (($fdate === $today) ? 'today' : (($fdate > $today) ? 'upcoming' : 'overdue'));
                                $qNum = !empty($f['quotation_number']) ? $f['quotation_number'] : ('QTN-' . str_pad($f['quotation_id'], 4, '0', STR_PAD_LEFT));
                            ?>
                                <tr class="fu-row"
                                    data-search="<?= strtolower(htmlspecialchars(($f['customer_name'] ?? '') . ' ' . ($f['customer_phone'] ?? '') . ' ' . $qNum)) ?>"
                                    data-status="<?= htmlspecialchars($st) ?>"
                                    data-bucket="<?= $bucket ?>"
                                    data-active="<?= $isDone ? '0' : '1' ?>">
                                    <td>
                                        <div class="fw-bold"><?= htmlspecialchars($f['customer_name'] ?: 'Walk-in') ?></div>
                                        <div class="text-muted small"><i class="fas fa-phone me-1"></i><?= htmlspecialchars($f['customer_phone'] ?: 'No phone') ?></div>
                                    </td>
                                    <td>
                                        <a href="../quotations/quotation_view.php?id=<?= (int)$f['quotation_id'] ?>" class="fw-bold text-primary">
                                            <?= htmlspecialchars($qNum) ?>
                                        </a>
                                    </td>
                                    <td class="fw-bold">₹ <?= number_format((float)$f['grand_total'], 2) ?></td>
                                    <td>
                                        <span class="fw-semibold"><?= $fdate ? date('d M Y', strtotime($fdate)) : '—' ?></span>
                                        <?php if (!$isDone && $fdate !== '' && $fdate < $today): ?>
                                            <span class="badge bg-danger ms-1" style="font-size:10px;">Overdue</span>
                                        <?php elseif (!$isDone && $fdate === $today): ?>
                                            <span class="badge bg-warning text-dark ms-1" style="font-size:10px;">Today</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="st-pill <?= htmlspecialchars($stClass) ?>"><?= htmlspecialchars($st) ?></span></td>
                                    <td><?= htmlspecialchars($f['salesperson_name']) ?></td>
                                    <td style="max-width: 220px;"><span class="text-muted"><?= htmlspecialchars($f['notes'] ?: '—') ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-sm btn-wa"
                                                title="Send WhatsApp Follow-Up"
                                                onclick="openWhatsAppModal(<?= (int)$f['id'] ?>, '<?= htmlspecialchars(addslashes($f['customer_name'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($f['customer_phone'] ?? '')) ?>', '<?= htmlspecialchars(addslashes($qNum)) ?>', '<?= number_format((float)$f['grand_total'], 2) ?>')">
                                            <i class="fab fa-whatsapp"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-primary"
                                                title="Update Follow-Up"
                                                onclick="openEditFollowup(<?= (int)$f['id'] ?>, '<?= htmlspecialchars(addslashes($f['customer_name'] ?? '')) ?>', '<?= htmlspecialchars($fdate) ?>', '<?= htmlspecialchars($st) ?>', <?= (int)($f['assigned_to'] ?: $f['created_by']) ?>, '<?= htmlspecialchars(addslashes($f['notes'] ?? '')) ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-secondary"
                                                title="View Follow-Up History"
                                                onclick="openHistoryModal(<?= (int)$f['id'] ?>, '<?= htmlspecialchars(addslashes($qNum)) ?>')">
                                            <i class="fas fa-history"></i>
                                        </button>
                                    </td>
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

<!-- Modal: WhatsApp Predefined Message & Quick Log -->
<div class="modal fade" id="waModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; overflow:hidden;">
            <div class="modal-header" style="background:#25D366; color:#fff;">
                <h6 class="modal-title mb-0"><i class="fab fa-whatsapp me-1"></i> Send WhatsApp Follow-Up</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="waFollowupId">
                <div class="mb-2"><strong>Customer:</strong> <span id="waCustName"></span> (<span id="waCustPhone"></span>)</div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Message Template</label>
                    <select id="waTemplateSelect" class="form-select form-select-sm" onchange="applyWaTemplate()">
                        <option value="followup">Quotation Follow-Up</option>
                        <option value="reminder">Gentle Validity Reminder (2 Days)</option>
                        <option value="ready">Material Ready / Order Confirmation</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Message Preview</label>
                    <textarea id="waMessageText" class="form-control" rows="4"></textarea>
                </div>
                <small class="text-muted">Sending via your active WhatsApp (Om Sai Steel &amp; Hardware)</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-wa" onclick="launchWhatsApp()">
                    <i class="fab fa-whatsapp me-1"></i> Open WhatsApp &amp; Log Remark
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Update Follow-Up -->
<div class="modal fade" id="editFuModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; overflow:hidden;">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title mb-0"><i class="fas fa-calendar-check me-1"></i> Update Follow-Up — <span id="editFuCust"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="editFuForm">
                <div class="modal-body">
                    <input type="hidden" id="editFuId" name="followup_id">
                    <input type="hidden" name="action" value="update_followup">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Follow-Up Date</label>
                            <input type="date" id="editFuDate" name="followup_date" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Status</label>
                            <select id="editFuStatus" name="status" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Follow-Up Today">Follow-Up Today</option>
                                <option value="Contacted">Contacted</option>
                                <option value="Interested">Interested</option>
                                <option value="Negotiation">Negotiation</option>
                                <option value="Converted">Converted</option>
                                <option value="Not Interested">Not Interested</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Assigned Salesperson</label>
                            <select id="editFuAssigned" name="assigned_to" class="form-select">
                                <?php foreach ($staffList as $stf): ?>
                                    <option value="<?= (int)$stf['id'] ?>"><?= htmlspecialchars($stf['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold">Communication Remarks / Notes</label>
                            <textarea id="editFuRemarks" name="remarks" class="form-control" rows="3" placeholder="Enter customer feedback or next steps..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Follow-Up History -->
<div class="modal fade" id="fuHistoryModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content" style="border-radius:12px; overflow:hidden;">
            <div class="modal-header bg-dark text-white">
                <h6 class="modal-title mb-0"><i class="fas fa-history me-1"></i> Follow-Up History — <span id="histQuoteNum"></span></h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="fuHistoryBody" style="max-height: 400px; overflow-y: auto;"></div>
        </div>
    </div>
</div>

<!-- Modal: Add New Follow-Up -->
<div class="modal fade" id="newFollowupModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content" style="border-radius:12px; overflow:hidden;">
            <div class="modal-header bg-primary text-white">
                <h6 class="modal-title mb-0"><i class="fas fa-plus me-1"></i> Schedule Follow-Up</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <form id="newFollowupForm">
                <div class="modal-body">
                    <input type="hidden" name="action" value="create_followup">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Quotation *</label>
                        <select name="quotation_id" class="form-select" required>
                            <option value="">-- Select Quotation --</option>
                            <?php foreach ($quotesDropdown as $qd): ?>
                                <option value="<?= (int)$qd['id'] ?>">
                                    <?= htmlspecialchars(($qd['quotation_number'] ?: 'QTN-'.$qd['id']) . ' - ' . ($qd['customer_name'] ?: 'Customer') . ' (₹' . number_format((float)$qd['grand_total'], 2) . ')') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Follow-Up Date</label>
                            <input type="date" name="followup_date" class="form-control" value="<?= date('Y-m-d', strtotime('+1 day')) ?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Status</label>
                            <select name="status" class="form-select">
                                <option value="Pending">Pending</option>
                                <option value="Follow-Up Today">Follow-Up Today</option>
                                <option value="Contacted">Contacted</option>
                                <option value="Interested">Interested</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-bold">Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="../../../public/assets/js/jquery-3.6.0.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>
<script>
let waCtx = {};

function filterFollowups() {
    const q = $('#fuSearch').val().toLowerCase().trim();
    const st = $('#fuStatusFilter').val();
    const df = $('#fuDateFilter').val();

    $('.fu-row').each(function() {
        const s = $(this).data('search') || '';
        const rst = $(this).data('status') || '';
        const bkt = $(this).data('bucket') || '';
        const act = String($(this).data('active'));

        const mQ = !q || s.includes(q);
        const mSt = !st || rst === st;
        let mDf = true;
        if (df === 'pending') mDf = (act === '1');
        else if (df !== 'all') mDf = (bkt === df);

        $(this).toggle(mQ && mSt && mDf);
    });
}
$('#fuSearch').on('input', filterFollowups);
$('#fuStatusFilter, #fuDateFilter').on('change', filterFollowups);
function setDateFilter(val) { $('#fuDateFilter').val(val).trigger('change'); }
function resetFuFilters() { $('#fuSearch').val(''); $('#fuStatusFilter').val(''); $('#fuDateFilter').val('all'); filterFollowups(); }
$(document).ready(filterFollowups);

function openWhatsAppModal(fid, name, phone, qNum, amt) {
    waCtx = { fid, name, phone, qNum, amt };
    $('#waFollowupId').val(fid);
    $('#waCustName').text(name || 'Customer');
    $('#waCustPhone').text(phone || 'No Phone');
    $('#waTemplateSelect').val('followup');
    applyWaTemplate();
    $('#waModal').modal('show');
}

function applyWaTemplate() {
    const tpl = $('#waTemplateSelect').val();
    const { name, qNum, amt } = waCtx;
    let msg = '';
    if (tpl === 'followup') {
        msg = `Hello ${name}, greetings from Om Sai Steel & Hardware. Following up regarding your Quotation #${qNum} (Amount: ₹${amt}). Please let us know if you would like to proceed or need any revisions.`;
    } else if (tpl === 'reminder') {
        msg = `Hello ${name}, gentle reminder from Om Sai Steel & Hardware: Quotation #${qNum} (₹${amt}) is valid for 2 days. Kindly confirm to lock in current steel rates.`;
    } else {
        msg = `Hello ${name}, your order for Quotation #${qNum} (₹${amt}) is ready for dispatch/pickup at Om Sai Steel & Hardware.`;
    }
    $('#waMessageText').val(msg);
}

function launchWhatsApp() {
    let digits = String(waCtx.phone || '').replace(/[^0-9]/g, '');
    if (digits.length === 10) digits = '91' + digits;
    if (!digits) { alert('Customer phone number is missing!'); return; }
    const url = `https://wa.me/${digits}?text=${encodeURIComponent($('#waMessageText').val())}`;
    window.open(url, '_blank');
    $('#waModal').modal('hide');
}

function openEditFollowup(fid, cust, fdate, status, assigned, remarks) {
    $('#editFuId').val(fid);
    $('#editFuCust').text(cust);
    $('#editFuDate').val(fdate);
    $('#editFuStatus').val(status);
    $('#editFuAssigned').val(assigned);
    $('#editFuRemarks').val(remarks);
    $('#editFuModal').modal('show');
}

$('#editFuForm, #newFollowupForm').on('submit', function(e) {
    e.preventDefault();
    $.post('/api/followup_action.php', $(this).serialize(), function(res) {
        if (res.status === 'success') location.reload();
        else alert(res.message || 'Error saving follow-up');
    }, 'json').fail(() => alert('Request failed'));
});

function openHistoryModal(fid, qNum) {
    $('#histQuoteNum').text(qNum);
    $('#fuHistoryBody').html('<div class="text-center py-3 text-muted">Loading...</div>');
    $('#fuHistoryModal').modal('show');
    $.getJSON('/api/followup_action.php?action=get_history&followup_id=' + fid, function(res) {
        const rows = res.data || [];
        if (rows.length === 0) {
            $('#fuHistoryBody').html('<div class="text-center py-4 text-muted">No follow-up history logged yet.</div>');
            return;
        }
        const html = rows.map(h => `
            <div class="border-bottom pb-2 mb-2">
                <div class="d-flex justify-content-between">
                    <strong>${h.user_name || 'Staff'}</strong>
                    <small class="text-muted">${h.created_at}</small>
                </div>
                <div class="small">Status: <span class="badge bg-light text-dark">${h.previous_status || '—'}</span> &rarr; <span class="badge bg-primary">${h.new_status}</span> | Date: ${h.new_date || '—'}</div>
                <div class="small text-muted mt-1">${h.remarks || 'No remarks'}</div>
            </div>
        `).join('');
        $('#fuHistoryBody').html(html);
    });
}
</script>
</body>
</html>
