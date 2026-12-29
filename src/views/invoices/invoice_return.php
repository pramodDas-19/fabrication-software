<?php
include __DIR__ . '/../../config/db.php';
include_once __DIR__ . '/../../config/erp_enhancements_helper.php';
include_once __DIR__ . '/../../config/length_stock_helper.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user']) || !isset($_SESSION['user']['id'])) {
    echo "Unauthorized access.";
    exit;
}

ensureErpEnhancementTables($conn);
ensureLengthStockSchema($conn);

$invoiceId = (int)($_GET['id'] ?? $_POST['invoice_id'] ?? 0);
$successMsg = !empty($_GET['ret']) ? ('Return <strong>' . htmlspecialchars($_GET['ret']) . '</strong> processed! Stock has been added back to the selected warehouse location(s).') : '';
$errorMsg = '';

// Fetch all warehouse locations for destination selector
$locations = [];
$wlRes = $conn->query("SELECT id, location_code, row_name FROM warehouse_locations ORDER BY location_code ASC");
if ($wlRes) {
    while ($wl = $wlRes->fetch_assoc()) $locations[] = $wl;
}

// Handle Return Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $invoiceId > 0) {
    $invChk = $conn->query("SELECT id, invoice_number, customer_id FROM sales_invoices WHERE id = $invoiceId LIMIT 1");
    if (!$invChk || $invChk->num_rows === 0) {
        $errorMsg = "Invoice not found.";
    } else {
        $invRow = $invChk->fetch_assoc();
        $invNum = $invRow['invoice_number'] ?: ('INV-' . $invoiceId);
        $custId = (int)$invRow['customer_id'];
        $notes  = trim($conn->real_escape_string($_POST['return_notes'] ?? ''));

        $retQtys  = $_POST['return_qty'] ?? [];
        $locCodes = $_POST['location_code'] ?? [];

        // Fetch sold quantities & previously returned quantities per product
        $soldMap = [];
        $itemRes = $conn->query("SELECT sii.product_id, COALESCE(p.product_name, sii.item_description, 'Product') AS product_name,
                                        COALESCE(sii.length_label, '') AS length_label, SUM(sii.quantity) AS sold_qty
                                 FROM sales_invoice_items sii
                                 LEFT JOIN products p ON p.product_id = sii.product_id
                                 WHERE sii.invoice_id = $invoiceId
                                 GROUP BY sii.product_id, p.product_name, sii.item_description, sii.length_label");
        if ($itemRes) {
            while ($ir = $itemRes->fetch_assoc()) {
                $pidKey = (int)$ir['product_id'];
                if (!isset($soldMap[$pidKey])) {
                    $soldMap[$pidKey] = [
                        'name' => $ir['product_name'],
                        'sold' => 0,
                        'length_label' => trim((string)($ir['length_label'] ?? '')),
                    ];
                }
                $soldMap[$pidKey]['sold'] += (float)$ir['sold_qty'];
            }
        }

        $prevRetMap = [];
        $prRes = $conn->query("SELECT product_id, COALESCE(SUM(return_qty), 0) AS prev_ret FROM invoice_return_items WHERE invoice_id = $invoiceId GROUP BY product_id");
        if ($prRes) {
            while ($pr = $prRes->fetch_assoc()) {
                $prevRetMap[(int)$pr['product_id']] = (float)$pr['prev_ret'];
            }
        }

        $toProcess = [];
        foreach ($retQtys as $pidKey => $qtyRaw) {
            $pid = (int)$pidKey;
            $rQty = (float)$qtyRaw;
            $destLoc = strtoupper(trim((string)($locCodes[$pidKey] ?? '')));
            if ($pid <= 0 || $rQty <= 0) continue;

            $sold = $soldMap[$pid]['sold'] ?? 0;
            $prev = $prevRetMap[$pid] ?? 0;
            $returnable = max(0, $sold - $prev);

            if ($rQty > $returnable + 0.0001) {
                $errorMsg = "Return quantity ($rQty) for {$soldMap[$pid]['name']} exceeds returnable quantity ($returnable).";
                break;
            }
            if ($destLoc === '') {
                $errorMsg = "Please select a destination warehouse location for {$soldMap[$pid]['name']}.";
                break;
            }
            $toProcess[] = [
                'pid' => $pid,
                'name' => $soldMap[$pid]['name'],
                'sold' => $sold,
                'rQty' => $rQty,
                'loc' => $destLoc,
                'length_label' => $soldMap[$pid]['length_label'] ?? '',
            ];
        }

        if ($errorMsg === '' && empty($toProcess)) {
            $errorMsg = "Please enter a return quantity greater than 0 for at least one product.";
        }

        if ($errorMsg === '') {
            $conn->begin_transaction();
            try {
                $retNum = 'RET-' . date('Ymd-His');
                $uid = (int)($_SESSION['user']['id'] ?? 0);
                $uname = $conn->real_escape_string((string)($_SESSION['user']['name'] ?? $_SESSION['user']['email'] ?? 'Staff'));

                $conn->query("INSERT INTO invoice_returns (return_number, invoice_id, customer_id, processed_by, processed_by_name, notes)
                              VALUES ('$retNum', $invoiceId, $custId, $uid, '$uname', '$notes')");
                $returnId = (int)$conn->insert_id();

                foreach ($toProcess as $tp) {
                    $pid = $tp['pid'];
                    $pNameEsc = $conn->real_escape_string($tp['name']);
                    $sold = $tp['sold'];
                    $rQty = $tp['rQty'];
                    $locEsc = $conn->real_escape_string($tp['loc']);
                    $lenLbl = trim((string)($tp['length_label'] ?? ''));
                    $lenTag = $lenLbl !== '' ? " [$lenLbl]" : "";

                    $conn->query("INSERT INTO invoice_return_items (return_id, invoice_id, product_id, product_name, sold_qty, return_qty, location_code)
                                  VALUES ($returnId, $invoiceId, $pid, '$pNameEsc', $sold, $rQty, '$locEsc')");

                    // 1. Add back to product_length_stock (if length_label exists) and products.quantity
                    if ($lenLbl !== '') {
                        upsertProductLengthStock($conn, $pid, $lenLbl, $rQty);
                    } else {
                        $conn->query("UPDATE products SET quantity = quantity + $rQty WHERE product_id = $pid");
                    }

                    // 2. Add back to selected warehouse location in product_locations
                    $locId = 0;
                    $wlRow = $conn->query("SELECT id FROM warehouse_locations WHERE UPPER(location_code) = UPPER('$locEsc') LIMIT 1")->fetch_assoc();
                    if ($wlRow) $locId = (int)$wlRow['id'];

                    $plChk = $conn->query("SELECT id FROM product_locations WHERE product_id = $pid AND UPPER(location_code) = UPPER('$locEsc') LIMIT 1");
                    if ($plChk && $plRow = $plChk->fetch_assoc()) {
                        $conn->query("UPDATE product_locations SET quantity = quantity + $rQty, updated_at = CURRENT_TIMESTAMP WHERE id = " . (int)$plRow['id']);
                    } else {
                        $conn->query("INSERT INTO product_locations (product_id, location_id, location_code, quantity, capacity)
                                      VALUES ($pid, $locId, '$locEsc', $rQty, 100)");
                    }

                    // Update warehouse_locations totals
                    if ($locId > 0) {
                        $sumRes = $conn->query("SELECT COALESCE(SUM(quantity), 0) AS used_qty, COALESCE(SUM(capacity), 0) AS cap FROM product_locations WHERE UPPER(location_code) = UPPER('$locEsc')");
                        if ($sumRes && $sr = $sumRes->fetch_assoc()) {
                            $u = (float)$sr['used_qty'];
                            $c = (float)$sr['cap'];
                            $st = ($u <= 0) ? 'empty' : (($c > 0 && $u >= $c) ? 'occupied' : 'partial');
                            $conn->query("UPDATE warehouse_locations SET used_units = $u, status = '$st' WHERE id = $locId");
                        }
                    }

                    // 3. Stock audit log
                    $remEsc = $conn->real_escape_string("Sales Return $retNum from $invNum to Location $locEsc{$lenTag}");
                    $conn->query("INSERT INTO stock_logs (product_id, stock_type, quantity, remarks) VALUES ($pid, 'RETURN_IN', $rQty, '$remEsc')");

                    // 4. Activity log
                    logActivity($conn, 'Invoice Returns', "Returned $rQty × {$tp['name']}{$lenTag} ($invNum)", "Location: $locEsc", "Return #$retNum");
                }

                $conn->commit();
                header("Location: invoice_return.php?id=" . $invoiceId . "&ret=" . urlencode($retNum));
                exit;
            } catch (Exception $e) {
                $conn->rollback();
                $errorMsg = "Error processing return: " . $e->getMessage();
            }
        }
    }
}

// Fetch Invoice & Items if $invoiceId > 0
$invoice = null;
$invoiceItems = [];
if ($invoiceId > 0) {
    $invRes = $conn->query("SELECT i.*, c.name AS customer_name, c.phone AS customer_phone
                            FROM sales_invoices i LEFT JOIN customers c ON c.id = i.customer_id
                            WHERE i.id = $invoiceId LIMIT 1");
    if ($invRes && $invRes->num_rows > 0) {
        $invoice = $invRes->fetch_assoc();

        $prevMap = [];
        $prRes = $conn->query("SELECT product_id, COALESCE(SUM(return_qty), 0) AS prev_ret FROM invoice_return_items WHERE invoice_id = $invoiceId GROUP BY product_id");
        if ($prRes) {
            while ($pr = $prRes->fetch_assoc()) $prevMap[(int)$pr['product_id']] = (float)$pr['prev_ret'];
        }

        $itRes = $conn->query("SELECT sii.product_id, COALESCE(p.product_name, sii.item_description, 'Product') AS product_name, SUM(sii.quantity) AS sold_qty, COALESCE(p.location_code, '') AS default_loc
                               FROM sales_invoice_items sii
                               LEFT JOIN products p ON p.product_id = sii.product_id
                               WHERE sii.invoice_id = $invoiceId
                               GROUP BY sii.product_id, p.product_name, sii.item_description, p.location_code");
        if ($itRes) {
            $merged = [];
            while ($it = $itRes->fetch_assoc()) {
                $pid = (int)$it['product_id'];
                if (!isset($merged[$pid])) {
                    $merged[$pid] = $it;
                    $merged[$pid]['sold_qty'] = 0;
                }
                $merged[$pid]['sold_qty'] += (float)$it['sold_qty'];
            }
            foreach ($merged as $pid => $it) {
                $sold = (float)$it['sold_qty'];
                $prev = $prevMap[$pid] ?? 0;
                $it['prev_returned'] = $prev;
                $it['returnable'] = max(0, $sold - $prev);
                $invoiceItems[] = $it;
            }
        }
    }
}

// Fetch Return History (filtered by invoice if $invoiceId > 0, else all recent returns)
$whereHist = $invoiceId > 0 ? "WHERE r.invoice_id = $invoiceId" : "";
$historyRows = [];
$hRes = $conn->query("SELECT r.return_number, r.created_at, r.processed_by_name, r.notes,
                             i.invoice_number, c.name AS customer_name,
                             ri.product_name, ri.sold_qty, ri.return_qty, ri.location_code
                      FROM invoice_return_items ri
                      INNER JOIN invoice_returns r ON r.id = ri.return_id
                      LEFT JOIN sales_invoices i ON i.id = r.invoice_id
                      LEFT JOIN customers c ON c.id = r.customer_id
                      $whereHist
                      ORDER BY ri.id DESC LIMIT 200");
if ($hRes) {
    while ($hr = $hRes->fetch_assoc()) $historyRows[] = $hr;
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
            <h4>Sales Invoice Return Management</h4>
            <h6>Process partial or full customer returns and restore stock directly to selected warehouse locations</h6>
        </div>
        <div class="page-btn">
            <a href="invoice_list.php" class="btn btn-outline-secondary">← Back to Invoices</a>
        </div>
    </div>

    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= $successMsg ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($errorMsg) ?></div>
    <?php endif; ?>

    <?php if (!$invoice): ?>
        <?php
        $recentInvs = [];
        $riRes = $conn->query("SELECT i.id, i.invoice_number, i.grand_total, c.name AS customer_name, c.phone AS customer_phone FROM sales_invoices i LEFT JOIN customers c ON c.id = i.customer_id ORDER BY i.id DESC LIMIT 500");
        if ($riRes) {
            while ($ri = $riRes->fetch_assoc()) $recentInvs[] = $ri;
        }
        ?>
        <div class="card border-0 shadow-sm mb-4 p-3">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-8">
                    <label class="form-label fw-bold small mb-1">Select Sales Invoice to Process Return</label>
                    <select name="id" id="returnInvoiceSelect" class="form-select" required>
                        <option value="">-- Search &amp; Choose Invoice --</option>
                        <?php foreach ($recentInvs as $ri): ?>
                            <option value="<?= (int)$ri['id'] ?>">
                                <?= htmlspecialchars(($ri['invoice_number'] ?: 'INV-'.$ri['id']) . ' — ' . ($ri['customer_name'] ?: 'Walk-in') . (!empty($ri['customer_phone']) ? ' (' . $ri['customer_phone'] . ')' : '') . ' (₹' . number_format((float)$ri['grand_total'], 2) . ')') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary w-100 fw-semibold">Load Invoice Items →</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <?php if ($invoice): ?>
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-primary text-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <strong>Invoice: <?= htmlspecialchars($invoice['invoice_number'] ?: ('INV-' . $invoice['id'])) ?></strong>
                    &nbsp;|&nbsp; Customer: <strong><?= htmlspecialchars($invoice['customer_name'] ?: 'Walk-in') ?></strong>
                    (<?= htmlspecialchars($invoice['customer_phone'] ?: 'No Phone') ?>)
                </div>
                <div class="d-flex align-items-center gap-2">
                    <?php
                    $hasReturnable = false;
                    foreach ($invoiceItems as $chkIt) {
                        if ($chkIt['returnable'] > 0) { $hasReturnable = true; break; }
                    }
                    ?>
                    <?php if ($hasReturnable): ?>
                        <button type="button" class="btn btn-sm btn-warning fw-bold" onclick="selectAllForReturn()">
                            <i class="fas fa-check-double me-1"></i> Return All Products
                        </button>
                    <?php else: ?>
                        <span class="badge bg-success"><i class="fas fa-check-circle me-1"></i> Fully Returned</span>
                    <?php endif; ?>
                    <span class="badge bg-light text-dark"><?= date('d M Y', strtotime($invoice['invoice_date'] ?: $invoice['created_at'])) ?></span>
                </div>
            </div>
            <form method="POST">
                <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 42px;" class="text-center">
                                        <input type="checkbox" id="retSelectAllChk" title="Select / Deselect All">
                                    </th>
                                    <th>Product Name</th>
                                    <th class="text-center">Sold Qty</th>
                                    <th class="text-center">Previously Returned</th>
                                    <th class="text-center">Returnable Qty</th>
                                    <th style="width: 140px;">Return Qty</th>
                                    <th style="width: 210px;">Target Warehouse Location</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($invoiceItems)): ?>
                                    <tr><td colspan="7" class="text-center py-4 text-muted">No line items found on this invoice.</td></tr>
                                <?php else: ?>
                                <?php foreach ($invoiceItems as $it):
                                    $pidRow = (int)$it['product_id'];
                                    $retAble = $it['returnable'];
                                    $defLoc = strtoupper(trim($it['default_loc']));
                                ?>
                                    <tr>
                                        <td class="text-center">
                                            <input type="checkbox" class="ret-item-chk" data-max="<?= $retAble ?>" <?= $retAble <= 0 ? 'disabled' : '' ?>>
                                        </td>
                                        <td class="fw-bold">
                                            <?= htmlspecialchars($it['product_name']) ?>
                                        </td>
                                        <td class="text-center fw-semibold"><?= $it['sold_qty'] ?></td>
                                        <td class="text-center text-muted"><?= $it['prev_returned'] ?></td>
                                        <td class="text-center">
                                            <?php if ($retAble > 0): ?>
                                                <span class="badge bg-info text-dark"><?= $retAble ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">0 (Fully Returned)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <input type="number" name="return_qty[<?= $pidRow ?>]" class="form-control form-control-sm ret-qty-input"
                                                   min="0" max="<?= $retAble ?>" step="0.01" value="0"
                                                   <?= $retAble <= 0 ? 'readonly' : '' ?>>
                                        </td>
                                        <td>
                                            <select name="location_code[<?= $pidRow ?>]" class="form-select form-select-sm" <?= $retAble <= 0 ? 'style="pointer-events:none;background:#f1f5f9;"' : '' ?>>
                                                <option value="">-- Select Location --</option>
                                                <?php foreach ($locations as $loc):
                                                    $lc = strtoupper($loc['location_code']);
                                                    $sel = ($defLoc === $lc) ? 'selected' : '';
                                                ?>
                                                    <option value="<?= htmlspecialchars($lc) ?>" <?= $sel ?>>
                                                        <?= htmlspecialchars($lc . ($loc['row_name'] ? ' (' . $loc['row_name'] . ')' : '')) ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php if ($hasReturnable): ?>
                <div class="card-footer bg-light d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <input type="text" name="return_notes" class="form-control form-control-sm" style="max-width: 420px;" placeholder="Return reason / notes (optional)">
                    <button type="submit" class="btn btn-primary fw-semibold">
                        <i class="fas fa-undo me-1"></i> Confirm &amp; Return Stock
                    </button>
                </div>
                <?php else: ?>
                <div class="card-footer bg-light text-success fw-semibold small">
                    <i class="fas fa-check-circle me-1"></i> All products on this invoice have already been fully returned. See Return History below.
                </div>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- Return History -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0 fw-bold"><i class="fas fa-history me-1 text-primary"></i> Return History</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0" style="font-size: 13px;">
                    <thead class="table-light">
                        <tr>
                            <th>Return #</th>
                            <th>Invoice #</th>
                            <th>Customer</th>
                            <th>Returned Product</th>
                            <th class="text-center">Returned Qty</th>
                            <th>Warehouse Destination</th>
                            <th>Processed By</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($historyRows)): ?>
                            <tr><td colspan="8" class="text-center py-4 text-muted">No returns recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($historyRows as $hr): ?>
                                <tr>
                                    <td class="fw-bold text-primary"><?= htmlspecialchars($hr['return_number']) ?></td>
                                    <td><?= htmlspecialchars($hr['invoice_number'] ?: '—') ?></td>
                                    <td><?= htmlspecialchars($hr['customer_name'] ?: 'Walk-in') ?></td>
                                    <td class="fw-semibold"><?= htmlspecialchars($hr['product_name']) ?></td>
                                    <td class="text-center"><span class="badge bg-success">+<?= $hr['return_qty'] ?></span></td>
                                    <td><span class="badge bg-dark"><?= htmlspecialchars($hr['location_code']) ?></span></td>
                                    <td><?= htmlspecialchars($hr['processed_by_name'] ?: 'Staff') ?></td>
                                    <td class="text-muted text-nowrap"><?= htmlspecialchars($hr['created_at']) ?></td>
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
<script src="../../../public/assets/plugins/select2/js/select2.min.js"></script>
<script src="../../../public/assets/js/bootstrap.bundle.min.js"></script>
<script src="../../../public/assets/js/feather.min.js"></script>
<script src="../../../public/assets/js/script.js"></script>
<script>
$(document).ready(function() {
    if ($('#returnInvoiceSelect').length && $.fn.select2) {
        $('#returnInvoiceSelect').select2({
            placeholder: '-- Search Invoice #, Customer Name, or Phone --',
            allowClear: true,
            width: '100%'
        });
    }
});
$('#retSelectAllChk').on('change', function() {
    const checked = $(this).is(':checked');
    $('.ret-item-chk:not(:disabled)').each(function() {
        $(this).prop('checked', checked).trigger('change');
    });
});

$('.ret-item-chk').on('change', function() {
    const row = $(this).closest('tr');
    const qtyInput = row.find('.ret-qty-input');
    const maxQty = parseFloat($(this).data('max')) || 0;
    if ($(this).is(':checked')) {
        if ((parseFloat(qtyInput.val()) || 0) <= 0) {
            qtyInput.val(maxQty);
        }
    } else {
        qtyInput.val(0);
    }
});

$('.ret-qty-input').on('input', function() {
    const val = parseFloat($(this).val()) || 0;
    const chk = $(this).closest('tr').find('.ret-item-chk');
    if (!chk.is(':disabled')) {
        chk.prop('checked', val > 0);
    }
});

function selectAllForReturn() {
    $('#retSelectAllChk').prop('checked', true).trigger('change');
}
</script>
</body>
</html>
