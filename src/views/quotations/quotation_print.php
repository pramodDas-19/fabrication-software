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
        .totals-box { width: 245px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 16px; flex-shrink: 0; }
        .total-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; color: #475569; }
        .total-row.grand { border-top: 2px solid #cbd5e1; margin-top: 6px; padding-top: 8px; font-size: 15px; font-weight: 800; color: #1e5aa8; }
        .footer { text-align: center; border-top: 1px solid #e2e8f0; padding-top: 16px; margin-top: 16px; color: #94a3b8; font-size: 12px; }
        .no-print { display: flex; gap: 12px; justify-content: center; margin-bottom: 20px; }
        .btn { padding: 10px 20px; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; border: none; }
        .btn-primary { background: #1e5aa8; color: #fff; }
        .btn-secondary { background: #e2e8f0; color: #334155; }
        .summary-bottom-row { margin-top: 20px; display: flex; justify-content: space-between; align-items: flex-end; gap: 16px; padding-top: 18px; border-top: 1px dashed #cbd5e1; page-break-inside: avoid; break-inside: avoid; }
        .stamp-sign-box { text-align: center; min-width: 155px; flex-shrink: 0; }
        .bank-qr-box { display: flex; align-items: center; gap: 12px; }
        .qr-img { width: 88px; height: 88px; object-fit: contain; display: block; }
        .stamp-img { width: 105px; height: 105px; object-fit: contain; display: block; margin: 0 auto -10px; }
        .item-sub { color: #64748b; font-size: 11px; display: block; }
        @media print {
            @page { size: A4; margin: 9mm 10mm; }
            * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
            body { background: #fff; padding: 0; font-size: 11px; }
            .invoice-card { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; min-height: 277mm; display: flex; flex-direction: column; }
            .header { padding-bottom: 12px; margin-bottom: 12px; }
            .brand { gap: 12px; }
            .brand img { width: 84px; }
            .brand h1 { font-size: 20px; }
            .brand p { font-size: 11px; margin-top: 2px; }
            .doc-title h2 { font-size: 18px; }
            .doc-title p { font-size: 11px; margin-top: 2px; }
            .info-grid { gap: 14px; margin-bottom: 12px; }
            .info-box { padding: 10px 14px; }
            .info-box h3 { font-size: 10px; margin-bottom: 5px; }
            .info-box p { font-size: 11px; margin: 2px 0; line-height: 1.3; }
            .table-wrap { overflow: visible; margin-bottom: 12px; }
            thead { display: table-header-group; }
            th { padding: 8px 9px; font-size: 10.5px; }
            td { padding: 8.5px 9px; font-size: 11.5px; line-height: 1.32; }
            .page-break-row { page-break-after: always; break-after: page; }
            .item-sub { display: inline; font-size: 9.5px; margin-left: 5px; }
            .totals-box { width: 220px; padding: 10px 12px; }
            .total-row { padding: 3px 0; font-size: 11px; }
            .total-row.grand { margin-top: 5px; padding-top: 6px; font-size: 13.5px; }
            .summary-bottom-row { margin-top: auto; padding-top: 12px; gap: 12px; }
            .stamp-sign-box { min-width: 145px; }
            .bank-qr-box { gap: 10px; }
            .qr-img { width: 76px; height: 76px; }
            .stamp-img { width: 86px; height: 86px; margin: 0 auto -8px; }
            .bank-details { font-size: 10.5px !important; line-height: 1.38 !important; }
            .footer { padding-top: 8px; margin-top: 8px; font-size: 10px; }
            tr, .summary-bottom-row, .footer { page-break-inside: avoid; break-inside: avoid; }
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
            <p><strong>Pricing Validity:</strong> 2 Days from issue</p>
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
                $totalItems = ($items && $items->num_rows > 0) ? $items->num_rows : 0;
                if ($items && $totalItems > 0) {
                    while ($it = $items->fetch_assoc()) {
                        $qty = (float)($it['quantity'] ?? 1);
                        $rate = (float)($it['final_price'] ?? $it['rate'] ?? $it['base_price'] ?? 0);
                        $amount = (float)($it['amount'] ?? ($qty * $rate));
                        $subtotal += $amount;
                        $brandClean = (strtolower(trim((string)($it['brand_name'] ?? ''))) === 'standard') ? '' : trim((string)($it['brand_name'] ?? ''));
                        $spec = trim(($brandClean ? $brandClean . ' - ' : '') . ($it['standard_size'] ?? ''));
                        $isPageBreakRow = ($totalItems > 20 && $num % 20 === 0 && $num < $totalItems);
                        ?>
                        <tr<?= $isPageBreakRow ? ' class="page-break-row"' : '' ?>>
                            <td><?= $num++ ?></td>
                            <td>
                                <strong><?= htmlspecialchars($it['product_name'] ?? 'Product') ?></strong>
                                <?php if (!empty($it['length_label'])): ?> <span style="display:inline-block; background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; border-radius:4px; padding:1px 6px; font-size:10.5px; font-weight:700;"><?= htmlspecialchars($it['length_label']) ?></span><?php endif; ?>
                                <?php if ($spec): ?><span class="item-sub"><?= htmlspecialchars($spec) ?></span><?php endif; ?>
                                <?php if (!empty($it['item_description'])): ?><span class="item-sub" style="color: #334155; font-style: italic;"><?= htmlspecialchars($it['item_description']) ?></span><?php endif; ?>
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

    <?php
    $docRootNorm = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
    $imgBase = (basename($docRootNorm) === 'public' || file_exists($docRootNorm . '/assets/img/payment_qr.png')) ? '/assets/img/' : '../../../public/assets/img/';
    ?>
    <div class="summary-bottom-row">
        <!-- Leftmost: QR & Bank Details -->
        <div class="bank-qr-box">
            <div style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 5px; background: #fff; text-align: center;">
                <img src="<?= $imgBase ?>payment_qr.png" alt="Payment QR" class="qr-img">
                <span style="font-size: 8.5px; font-weight: 700; color: #475569; text-transform: uppercase;">Scan to Pay</span>
            </div>
            <div class="bank-details" style="font-size: 11px; color: #334155; line-height: 1.5;">
                <div style="font-weight: 800; color: #0f172a; margin-bottom: 2px; text-transform: uppercase; font-size: 10.5px;">Bank Account Details</div>
                <div><strong>Bank Name:</strong> Union Bank of India</div>
                <div><strong>Branch:</strong> Duler</div>
                <div><strong>A/C Name:</strong> Om Sai Steel and Hardware</div>
                <div><strong>A/C No:</strong> 611401010050123</div>
                <div><strong>IFSC Code:</strong> UBIN0561142</div>
            </div>
        </div>

        <!-- Middle: Stamp & Signature -->
        <div class="stamp-sign-box">
            <img src="<?= $imgBase ?>company_stamp_sig.png" alt="Company Stamp & Signature" class="stamp-img">
            <div style="border-bottom: 1px solid #334155; width: 145px; margin: 0 auto 4px;"></div>
            <p style="font-size: 11px; font-weight: 700; color: #334155; margin: 0;">Authorised Signatory</p>
            <p style="font-size: 10px; color: #64748b; margin: 0;">Om Sai Steel &amp; Hardware</p>
        </div>

        <!-- Rightmost: Total Cost -->
        <div class="totals-box">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>₹<?= number_format($subtotal, 2) ?></span>
            </div>
            <?php
            $logistics = (float)($q['transport_charges'] ?? 0);
            $logisticsGst = round($logistics * 0.18, 2);
            $discountAmt = (float)($q['discount_percent'] ?? 0);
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
                <span>Discount:</span>
                <span style="color: #dc2626;">- ₹<?= number_format($discountAmt, 2) ?></span>
            </div>
            <?php endif; ?>
            <?php if (abs($otherDiff) > 0.01): ?>
            <div class="total-row">
                <span>Adjustment:</span>
                <span><?= ($otherDiff > 0 ? '+' : '-') ?> ₹<?= number_format(abs($otherDiff), 2) ?></span>
            </div>
            <?php endif; ?>
            <div class="total-row" style="color: #64748b; font-style: italic; border-top: 1px dashed #cbd5e1; padding-top: 6px; margin-top: 4px;">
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
