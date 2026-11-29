<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../../config/db.php';

$docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
if (basename($docRoot) === 'public' || file_exists($docRoot . '/assets/css/style.css')) {
    $assets_path = '/assets/';
} elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
    $assets_path = '/public/assets/';
} else {
    $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $assets_path = basename($current_dir) === 'public' ? 'assets/' : '../../../public/assets/';
}

$quotation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($quotation_id <= 0) {
    die("Invalid Quotation ID.");
}

$sql = $conn->query("
    SELECT q.*, c.name AS client_name, c.phone AS client_phone,
           c.company AS client_company, c.contact_person, c.address AS client_address
    FROM quotations q
    LEFT JOIN customers c ON c.id = q.customer_id
    WHERE q.id = $quotation_id
");

if (!$sql || $sql->num_rows == 0) {
    die("Quotation not found.");
}

$q = $sql->fetch_assoc();

$items = $conn->query("
    SELECT qi.*, p.product_name, p.brand_name, COALESCE(p.standard_size, '') AS standard_size,
           p.location_code
    FROM quotation_items qi
    LEFT JOIN products p ON qi.product_id = p.product_id
    WHERE qi.quotation_id = $quotation_id
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quotation #QTN-<?= str_pad($quotation_id, 4, '0', STR_PAD_LEFT) ?> - Om Sai Steel</title>
    <style>
        * { box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f8fafc; color: #1e293b; margin: 0; padding: 24px; }
        .invoice-card { max-width: 860px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 24px rgba(0,0,0,0.08); padding: 40px; }
        .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #e2e8f0; padding-bottom: 24px; margin-bottom: 24px; }
        .brand { display: flex; align-items: center; gap: 16px; }
        .brand img { display: block; width: 120px; height: auto; background: #fff; border-radius: 8px; }
        .brand h1 { margin: 0; font-size: 24px; color: #1e5aa8; font-weight: 800; }
        .brand p { margin: 4px 0 0 0; color: #64748b; font-size: 13px; }
        .doc-title { text-align: right; }
        .doc-title h2 { margin: 0; font-size: 22px; color: #f97316; font-weight: 800; text-transform: uppercase; }
        .doc-title p { margin: 4px 0 0 0; color: #475569; font-size: 13px; font-weight: 600; }
        .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
        .info-box { background: #f1f5f9; padding: 16px 20px; border-radius: 8px; }
        .info-box h3 { margin: 0 0 10px 0; font-size: 12px; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px; }
        .info-box p { margin: 3px 0; font-size: 14px; color: #1e293b; }
        .table-wrap { margin-bottom: 24px; }
        table { width: 100%; border-collapse: collapse; text-align: left; }
        th { background: #1e5aa8; color: #fff; padding: 10px 14px; font-size: 12px; font-weight: 700; text-transform: uppercase; }
        td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; font-size: 13px; color: #334155; }
        tr:nth-child(even) td { background: #f8fafc; }
        .totals-section { display: flex; justify-content: flex-end; margin-bottom: 30px; }
        .totals-box { width: 320px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 16px 20px; }
        .total-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: 13px; color: #475569; }
        .total-row.grand { border-top: 2px solid #cbd5e1; margin-top: 6px; padding-top: 10px; font-size: 16px; font-weight: 800; color: #1e5aa8; }
        .footer { text-align: center; border-top: 1px solid #e2e8f0; padding-top: 20px; color: #94a3b8; font-size: 12px; }
        .no-print { display: flex; gap: 12px; justify-content: center; margin-bottom: 20px; }
        .btn { padding: 10px 20px; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; border: none; }
        .btn-primary { background: #1e5aa8; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        @media print {
            @page { size: A4; margin: 10mm 12mm; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff; padding: 0; font-size: 12px; }
            .invoice-card { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; }
            .table-wrap { overflow: visible; }
            tr, .totals-section, .footer { page-break-inside: avoid; break-inside: avoid; }
            .no-print { display: none; }
        }
        @media (max-width: 640px) {
            .header { gap: 16px; }
            .brand { gap: 10px; }
            .brand img { width: 80px; }
            .brand h1 { font-size: 18px; }
            .brand p { font-size: 11px; }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button class="btn btn-primary" onclick="window.print()">🖨 Print / Save as PDF</button>
    <a href="quotation_view.php?id=<?= $quotation_id ?>" class="btn btn-secondary">← Back to View</a>
</div>

<div class="invoice-card">
    <div class="header">
        <div class="brand">
            <img src="<?= htmlspecialchars($assets_path . 'img/OM SAI LOGO.jpeg') ?>" alt="OM SAI Steel & Hardware">
            <div>
                <h1>OM SAI STEEL & HARDWARE</h1>
                <p>Dealers in MS & GI Tubes, Roofing Sheets, Structural Steel & EcoPro Panels</p>
                <p>Contact: +91 98765 43210 | info@omsaisteel.com</p>
            </div>
        </div>
        <div class="doc-title">
            <h2>Quotation</h2>
            <p><strong>No:</strong> <?= htmlspecialchars(!empty($q['quotation_number']) ? $q['quotation_number'] : ('QTN-' . str_pad($quotation_id, 4, '0', STR_PAD_LEFT))) ?></p>
            <p><strong>Date:</strong> <?= date('d M Y', strtotime($q['created_at'])) ?></p>
            <p><strong>Status:</strong> <?= strtoupper($q['status'] ?? 'DRAFT') ?></p>
        </div>
    </div>

    <div class="info-grid">
        <div class="info-box">
            <h3>Customer / Client Details</h3>
            <p><strong><?= htmlspecialchars($q['client_name'] ?? 'Walk-in Customer') ?></strong></p>
            <?php if (!empty($q['client_company'])): ?><p>Company: <?= htmlspecialchars($q['client_company']) ?></p><?php endif; ?>
            <?php if (!empty($q['contact_person'])): ?><p>Attn: <?= htmlspecialchars($q['contact_person']) ?></p><?php endif; ?>
            <?php if (!empty($q['client_phone'])): ?><p>Phone: <?= htmlspecialchars($q['client_phone']) ?></p><?php endif; ?>
            <?php if (!empty($q['client_address'])): ?><p>Address: <?= htmlspecialchars($q['client_address']) ?></p><?php endif; ?>
        </div>
        <div class="info-box">
            <h3>Quotation Terms & Followup</h3>
            <p><strong>Pricing Validity:</strong> 7 Days from issue</p>
            <?php if (!empty($q['followup_date'])): ?><p>Follow-up Date: <?= date('d M Y', strtotime($q['followup_date'])) ?></p><?php endif; ?>
            <?php if (!empty($q['notes'])): ?><p>Notes: <?= htmlspecialchars($q['notes']) ?></p><?php endif; ?>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 40px;">#</th>
                    <th>Material Description</th>
                    <th>Location</th>
                    <th style="text-align: right;">Qty</th>
                    <th style="text-align: right;">Rate (₹)</th>
                    <th style="text-align: right;">Amount (₹)</th>
                </tr>
            </thead>
            <tbody>
                <?php
                $num = 1;
                $subtotal = 0;
                if ($items && $items->num_rows > 0) {
                    while ($it = $items->fetch_assoc()) {
                        $qty = (float)($it['quantity'] ?? 1);
                        $rate = (float)($it['final_price'] ?? $it['rate'] ?? $it['base_price'] ?? 0);
                        $amount = (float)($it['amount'] ?? ($qty * $rate));
                        $subtotal += $amount;
                        $spec = trim(($it['brand_name'] ? $it['brand_name'] . ' - ' : '') . ($it['standard_size'] ?? ''));
                        ?>
                        <tr>
                            <td><?= $num++ ?></td>
                            <td>
                                <strong><?= htmlspecialchars($it['product_name'] ?? 'Product') ?></strong>
                                <?php if (!empty($it['length_label'])): ?> <span style="display:inline-block; background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; border-radius:4px; padding:1px 6px; font-size:10.5px; font-weight:700;"><?= htmlspecialchars($it['length_label']) ?></span><?php endif; ?>
                                <?php if ($spec): ?><br><small style="color: #64748b;"><?= htmlspecialchars($spec) ?></small><?php endif; ?>
                                <?php if (!empty($it['item_description'])): ?><br><small style="color: #334155; font-style: italic;"><?= htmlspecialchars($it['item_description']) ?></small><?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($it['location_code'] ?: 'Unassigned') ?></td>
                            <td style="text-align: right;"><?= $qty ?></td>
                            <td style="text-align: right;">₹<?= number_format($rate, 2) ?></td>
                            <td style="text-align: right;"><strong>₹<?= number_format($amount, 2) ?></strong></td>
                        </tr>
                        <?php
                    }
                } else {
                    echo '<tr><td colspan="6" style="text-align:center;">No line items found.</td></tr>';
                }
                ?>
            </tbody>
        </table>
    </div>

    <div class="totals-section">
        <div class="totals-box">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>₹<?= number_format($subtotal, 2) ?></span>
            </div>
            <?php
            $logistics = (float)($q['transport_charges'] ?? 0);
            $logisticsGst = round($logistics * 0.18, 2);
            $discountPct = (float)($q['discount_percent'] ?? 0);
            $discountAmt = $subtotal * ($discountPct / 100);
            $grand = (float)($q['grand_total'] ?? ($subtotal + $logistics + $logisticsGst - $discountAmt));
            $otherDiff = $grand - ($subtotal + $logistics + $logisticsGst - $discountAmt);
            $taxInclusive18 = $grand * 0.18;
            ?>
            <?php if ($logistics > 0): ?>
            <div class="total-row">
                <span>Transport / Logistics:</span>
                <span>+ ₹<?= number_format($logistics, 2) ?></span>
            </div>
            <div class="total-row">
                <span>Transport GST (18%):</span>
                <span>+ ₹<?= number_format($logisticsGst, 2) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($discountAmt > 0): ?>
            <div class="total-row">
                <span>Discount <?= $discountPct > 0 ? '(' . number_format($discountPct, 1) . '%)' : '' ?>:</span>
                <span style="color: #dc2626;">- ₹<?= number_format($discountAmt, 2) ?></span>
            </div>
            <?php endif; ?>
            <?php if (abs($otherDiff) > 0.01): ?>
            <div class="total-row">
                <span>Adjustment:</span>
                <span><?= ($otherDiff > 0 ? '+' : '-') ?> ₹<?= number_format(abs($otherDiff), 2) ?></span>
            </div>
            <?php endif; ?>
            <div class="total-row" style="color: #64748b; font-style: italic; border-top: 1px dashed #cbd5e1; padding-top: 8px; margin-top: 6px;">
                <span>18% Tax Inclusive</span>
                <span></span>
            </div>
            <div class="total-row grand">
                <span>Grand Total:</span>
                <span>₹<?= number_format($grand, 2) ?></span>
            </div>
        </div>
    </div>

    <div class="footer">
        <p>Thank you for your business! For inquiries, please reference Quotation #<?= htmlspecialchars(!empty($q['quotation_number']) ? $q['quotation_number'] : ('QTN-' . str_pad($quotation_id, 4, '0', STR_PAD_LEFT))) ?>.</p>
    </div>
</div>

</body>
</html>
