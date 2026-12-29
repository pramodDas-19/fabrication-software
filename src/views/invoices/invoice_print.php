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

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($invoice_id <= 0) {
    die("Invalid Invoice ID.");
}

$sql = $conn->query("
    SELECT i.*, 
           c.name AS client_name, c.phone AS client_phone,
           c.company AS client_company, c.contact_person, c.address AS client_address
    FROM sales_invoices i
    LEFT JOIN customers c ON c.id = i.customer_id
    WHERE i.id = $invoice_id
");

if (!$sql || $sql->num_rows == 0) {
    die("Invoice not found.");
}

$inv = $sql->fetch_assoc();

$items = $conn->query("
    SELECT sii.*, p.product_name, p.brand_name, COALESCE(p.standard_size, '') AS standard_size
    FROM sales_invoice_items sii
    LEFT JOIN products p ON sii.product_id = p.product_id
    WHERE sii.invoice_id = $invoice_id
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice #<?= htmlspecialchars($inv['invoice_number']) ?> - Om Sai Steel</title>
    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background: #f1f5f9;
            margin: 0;
            padding: 30px;
            color: #1e293b;
            font-size: 13px;
            line-height: 1.5;
        }

        .invoice-card {
            max-width: 860px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 24px rgba(0, 0, 0, 0.08);
            padding: 40px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f766e;
            padding-bottom: 20px;
            margin-bottom: 24px;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .brand img {
            display: block;
            width: 120px;
            height: auto;
            background: #fff;
            border-radius: 8px;
        }

        .brand h1 {
            margin: 0;
            font-size: 22px;
            color: #0f766e;
            font-weight: 800;
            letter-spacing: -0.5px;
        }

        .brand p {
            margin: 3px 0 0;
            color: #64748b;
            font-size: 12px;
        }

        .doc-title {
            text-align: right;
        }

        .doc-title h2 {
            margin: 0;
            font-size: 22px;
            color: #1e293b;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .doc-title p {
            margin: 3px 0 0;
            color: #64748b;
            font-size: 12px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 28px;
        }

        .info-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 18px;
        }

        .info-box h3 {
            margin: 0 0 8px;
            font-size: 11px;
            text-transform: uppercase;
            color: #0f766e;
            letter-spacing: 0.5px;
            font-weight: 700;
        }

        .info-box p {
            margin: 0 0 3px;
            font-size: 13px;
            color: #334155;
        }

        .table-wrap {
            margin-bottom: 24px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f1f5f9;
            color: #475569;
            font-size: 11px;
            text-transform: uppercase;
            font-weight: 700;
            text-align: left;
            padding: 10px 14px;
            border-bottom: 2px solid #cbd5e1;
        }

        td {
            padding: 12px 14px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 13px;
        }

        .totals-box {
            width: 245px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 14px 16px;
            flex-shrink: 0;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 5px 0;
            font-size: 13px;
            color: #475569;
        }

        .total-row.grand {
            border-top: 2px solid #0f766e;
            margin-top: 6px;
            padding-top: 8px;
            font-size: 15px;
            font-weight: 800;
            color: #0f766e;
        }

        .footer {
            text-align: center;
            border-top: 1px solid #e2e8f0;
            padding-top: 16px;
            margin-top: 16px;
            color: #94a3b8;
            font-size: 12px;
        }

        .no-print {
            display: flex;
            gap: 12px;
            justify-content: center;
            margin-bottom: 20px;
        }

        .btn {
            padding: 10px 20px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 14px;
            cursor: pointer;
            text-decoration: none;
            border: none;
        }

        .btn-primary {
            background: #0f766e;
            color: #fff;
        }

        .btn-secondary {
            background: #e2e8f0;
            color: #334155;
        }

        .summary-bottom-row {
            margin-top: 20px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            gap: 16px;
            padding-top: 18px;
            border-top: 1px dashed #cbd5e1;
            page-break-inside: avoid;
            break-inside: avoid;
        }

        .stamp-sign-box {
            text-align: center;
            min-width: 155px;
            flex-shrink: 0;
        }

        .bank-qr-box {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .qr-img {
            width: 88px;
            height: 88px;
            object-fit: contain;
            display: block;
        }

        .stamp-img {
            width: 105px;
            height: 105px;
            object-fit: contain;
            display: block;
            margin: 0 auto -10px;
        }

        .item-sub {
            color: #64748b;
            font-size: 11px;
            display: block;
        }

        @media print {
            @page {
                size: A4;
                margin: 9mm 10mm;
            }

            * {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }

            body {
                background: #fff;
                padding: 0;
                font-size: 11px;
            }

            .invoice-card {
                box-shadow: none;
                padding: 0;
                max-width: 100%;
                border-radius: 0;
                min-height: 277mm;
                display: flex;
                flex-direction: column;
            }

            .header {
                padding-bottom: 12px;
                margin-bottom: 12px;
            }

            .brand {
                gap: 12px;
            }

            .brand img {
                width: 84px;
            }

            .brand h1 {
                font-size: 20px;
            }

            .brand p {
                font-size: 11px;
                margin-top: 2px;
            }

            .doc-title h2 {
                font-size: 18px;
            }

            .doc-title p {
                font-size: 11px;
                margin-top: 2px;
            }

            .info-grid {
                gap: 14px;
                margin-bottom: 12px;
            }

            .info-box {
                padding: 10px 14px;
            }

            .info-box h3 {
                font-size: 10px;
                margin-bottom: 5px;
            }

            .info-box p {
                font-size: 11px;
                margin: 2px 0;
                line-height: 1.3;
            }

            .table-wrap {
                overflow: visible;
                margin-bottom: 12px;
            }

            thead {
                display: table-header-group;
            }

            th {
                padding: 8px 9px;
                font-size: 10.5px;
            }

            td {
                padding: 8.5px 9px;
                font-size: 11.5px;
                line-height: 1.32;
            }

            .page-break-row {
                page-break-after: always;
                break-after: page;
            }

            .item-sub {
                display: inline;
                font-size: 9.5px;
                margin-left: 5px;
            }

            .totals-box {
                width: 220px;
                padding: 10px 12px;
            }

            .total-row {
                padding: 3px 0;
                font-size: 11px;
            }

            .total-row.grand {
                margin-top: 5px;
                padding-top: 6px;
                font-size: 13.5px;
            }

            .summary-bottom-row {
                margin-top: auto;
                padding-top: 12px;
                gap: 12px;
            }

            .stamp-sign-box {
                min-width: 145px;
            }

            .bank-qr-box {
                gap: 10px;
            }

            .qr-img {
                width: 76px;
                height: 76px;
            }

            .stamp-img {
                width: 86px;
                height: 86px;
                margin: 0 auto -8px;
            }

            .bank-details {
                font-size: 10.5px !important;
                line-height: 1.38 !important;
            }

            .footer {
                padding-top: 6px;
                margin-top: 6px !important;
                font-size: 9.5px;
            }

            tr,
            .summary-bottom-row,
            .footer {
                page-break-inside: avoid;
                break-inside: avoid;
            }

            .no-print {
                display: none;
            }
        }

        @media (max-width: 640px) {
            .header {
                gap: 16px;
            }

            .brand {
                gap: 10px;
            }

            .brand img {
                width: 80px;
            }

            .brand h1 {
                font-size: 18px;
            }

            .brand p {
                font-size: 11px;
            }
        }
    </style>
</head>

<body>

    <div class="no-print">
        <button class="btn btn-primary" onclick="window.print()">🖨 Print / Save as PDF</button>
        <a href="invoice_view.php?id=<?= $invoice_id ?>" class="btn btn-secondary">← Back to View</a>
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
                <h2>TAX INVOICE</h2>
                <p><strong>Invoice #:</strong> <?= htmlspecialchars($inv['invoice_number']) ?></p>
                <p><strong>Date:</strong> <?= date('d M Y', strtotime($inv['invoice_date'] ?? $inv['created_at'])) ?>
                </p>
                <p><strong>Status:</strong>
                    <?= strtolower($inv['payment_status'] ?? 'unpaid') === 'unpaid' && strtolower($inv['delivery_status'] ?? 'pending') === 'delivered' ? 'DELIVERED BUT UNPAID' : strtoupper($inv['payment_status'] ?? 'UNPAID') ?>
                </p>
            </div>
        </div>

        <div class="info-grid">
            <div class="info-box">
                <h3>Billed To (Client Details)</h3>
                <p><strong><?= htmlspecialchars($inv['client_name'] ?? 'Walk-in Customer') ?></strong></p>
                <?php if (!empty($inv['client_company'])): ?>
                    <p>Company: <?= htmlspecialchars($inv['client_company']) ?></p><?php endif; ?>
                <?php if (!empty($inv['contact_person'])): ?>
                    <p>Attn: <?= htmlspecialchars($inv['contact_person']) ?></p><?php endif; ?>
                <?php if (!empty($inv['client_phone'])): ?>
                    <p>Phone: <?= htmlspecialchars($inv['client_phone']) ?></p><?php endif; ?>
                <?php if (!empty($inv['client_address'])): ?>
                    <p>Address: <?= htmlspecialchars($inv['client_address']) ?></p><?php endif; ?>
            </div>
            <div class="info-box">
                <h3>Invoice Terms & Payment</h3>
                <p><strong>Payment Status:</strong> <?= ucfirst($inv['payment_status'] ?? 'Unpaid') ?></p>
                <p><strong>Delivery Status:</strong>
                    <?= strtolower($inv['payment_status'] ?? 'unpaid') === 'unpaid' && strtolower($inv['delivery_status'] ?? 'pending') === 'delivered' ? 'Delivered but unpaid' : ucfirst($inv['delivery_status'] ?? 'Pending') ?>
                </p>
                <p><strong>Payment Mode:</strong> <?= strtoupper($inv['payment_method'] ?? 'CASH') ?></p>
                <?php if (!empty($inv['due_date'])): ?>
                    <p><strong>Due Date:</strong> <?= date('d M Y', strtotime($inv['due_date'])) ?></p><?php endif; ?>
                <?php if (!empty($inv['quotation_id'])): ?>
                    <p>Ref Quotation: QTN-<?= str_pad($inv['quotation_id'], 4, '0', STR_PAD_LEFT) ?></p><?php endif; ?>
                <?php if (!empty($inv['notes'])): ?>
                    <p>Notes: <?= htmlspecialchars($inv['notes']) ?></p><?php endif; ?>
            </div>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th style="width: 40px;">#</th>
                        <th>Material Description</th>
                        <th>Mode</th>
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
                            $qty = (float) ($it['quantity'] ?? 1);
                            $rate = (float) ($it['final_price'] ?? $it['rate'] ?? $it['base_price'] ?? 0);
                            $amount = (float) ($it['amount'] ?? ($qty * $rate));
                            $subtotal += $amount;
                            $brandClean = (strtolower(trim((string)($it['brand_name'] ?? ''))) === 'standard') ? '' : trim((string)($it['brand_name'] ?? ''));
                            $spec = trim(($brandClean ? $brandClean . ' - ' : '') . ($it['standard_size'] ?? ''));
                            $isPageBreakRow = ($totalItems > 20 && $num % 20 === 0 && $num < $totalItems);
                            ?>
                            <tr<?= $isPageBreakRow ? ' class="page-break-row"' : '' ?>>
                                <td><?= $num++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($it['product_name']) ?></strong>
                                    <?php if (!empty($it['length_label'])): ?> <span
                                            style="display:inline-block; background:#f0fdfa; color:#0f766e; border:1px solid #99f6e4; border-radius:4px; padding:1px 6px; font-size:10.5px; font-weight:700;"><?= htmlspecialchars($it['length_label']) ?></span><?php endif; ?>
                                    <?php if ($spec): ?><span
                                            class="item-sub"><?= htmlspecialchars($spec) ?></span><?php endif; ?>
                                    <?php if (!empty($it['item_description'])): ?><span class="item-sub"
                                            style="color: #334155; font-style: italic;"><?= htmlspecialchars($it['item_description']) ?></span><?php endif; ?>
                                </td>
                                <td><span
                                        style="font-size: 11px; color: #475569;"><?= htmlspecialchars($it['mode'] ?? 'Piece') ?></span>
                                </td>
                                <td style="text-align: right; font-weight: 700;"><?= $qty ?></td>
                                <td style="text-align: right;">₹ <?= number_format($rate, 2) ?></td>
                                <td style="text-align: right; font-weight: 700;">₹ <?= number_format($amount, 2) ?></td>
                            </tr>
                            <?php
                        }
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
                <div
                    style="border: 1px solid #e2e8f0; border-radius: 8px; padding: 5px; background: #fff; text-align: center;">
                    <img src="<?= $imgBase ?>payment_qr.png" alt="Payment QR" class="qr-img">
                    <span style="font-size: 8.5px; font-weight: 700; color: #475569; text-transform: uppercase;">Scan to
                        Pay</span>
                </div>
                <div class="bank-details" style="font-size: 11px; color: #334155; line-height: 1.5;">
                    <div
                        style="font-weight: 800; color: #0f172a; margin-bottom: 2px; text-transform: uppercase; font-size: 10.5px;">
                        Bank Account Details</div>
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
                <?php
                $transportGst18 = round((float) $inv['transport_charges'] * 0.18, 2);
                $taxInclusive18 = (float) $inv['grand_total'] * 0.18;
                ?>
                <div class="total-row">
                    <span>Materials Subtotal:</span>
                    <strong>₹ <?= number_format((float) $inv['total_amount'], 2) ?></strong>
                </div>
                <div class="total-row" style="color: #16845b;">
                    <span>Transport / Logistics:</span>
                    <strong>+ ₹ <?= number_format((float) $inv['transport_charges'], 2) ?></strong>
                </div>
                <?php if ((float) $inv['transport_charges'] > 0): ?>
                    <div class="total-row" style="color: #16845b;">
                        <span>Transport GST (18%):</span>
                        <strong>+ ₹ <?= number_format($transportGst18, 2) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ((float) $inv['margin_percent'] > 0): ?>
                    <div class="total-row" style="color: #16845b;">
                        <span>Margin (+<?= (float) $inv['margin_percent'] ?>%):</span>
                        <strong>+ ₹
                            <?= number_format((float) $inv['total_amount'] * ((float) $inv['margin_percent'] / 100), 2) ?></strong>
                    </div>
                <?php endif; ?>
                <?php if ((float) $inv['discount_percent'] > 0): ?>
                    <div class="total-row" style="color: #dc2626;">
                        <span>Discount:</span>
                        <strong>- ₹ <?= number_format((float) $inv['discount_percent'], 2) ?></strong>
                    </div>
                <?php endif; ?>
                <div class="total-row"
                    style="color: #64748b; font-style: italic; border-top: 1px dashed #cbd5e1; padding-top: 6px; margin-top: 4px;">
                    <span>18% Tax Inclusive</span>
                    <span></span>
                </div>
                <div class="total-row grand">
                    <span>Grand Total:</span>
                    <span>₹ <?= number_format((float) $inv['grand_total'], 2) ?></span>
                </div>
            </div>
        </div>

        <div class="footer" style="margin-top: 24px;">
            <p>Thank you for your business! Goods once sold are not returnable.</p>
        </div>
    </div>

</body>

</html>