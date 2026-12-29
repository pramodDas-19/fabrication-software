<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../config/rbac_helper.php';
require_once __DIR__ . '/../../config/approval_challan_helper.php';

requireRoles(['admin', 'manager', 'sales', 'inventory']);
ensureApprovalAndChallanSchema($conn);

$docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
if (basename($docRoot) === 'public' || file_exists($docRoot . '/assets/css/style.css')) {
    $assets_path = '/assets/';
} elseif (file_exists($docRoot . '/public/assets/css/style.css')) {
    $assets_path = '/public/assets/';
} else {
    $current_dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_FILENAME'] ?? ''));
    $assets_path = basename($current_dir) === 'public' ? 'assets/' : '../../../public/assets/';
}
$imgBase = rtrim($assets_path, '/') . '/img/';

$challanId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($challanId <= 0) {
    die('Invalid Challan ID.');
}

$cRes = $conn->query("
    SELECT dc.*, i.invoice_number, i.invoice_date,
           c.name AS client_name, c.company AS client_company,
           c.phone AS client_phone, c.address AS client_address, c.contact_person
    FROM delivery_challans dc
    INNER JOIN sales_invoices i ON i.id = dc.invoice_id
    LEFT JOIN customers c ON c.id = dc.customer_id
    WHERE dc.id = $challanId
    LIMIT 1
");

if (!$cRes || $cRes->num_rows === 0) {
    die('Delivery Challan not found.');
}
$ch = $cRes->fetch_assoc();

$items = [];
$itRes = $conn->query("SELECT * FROM delivery_challan_items WHERE challan_id = $challanId ORDER BY id ASC");
if ($itRes) {
    while ($r = $itRes->fetch_assoc()) {
        $items[] = $r;
    }
}
$totalDispatched = array_sum(array_map(static fn($x) => (float)$x['quantity'], $items));
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delivery Challan #<?= htmlspecialchars($ch['challan_number']) ?> - Om Sai Steel</title>
  <style>
    * { box-sizing: border-box; }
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
    .brand { display: flex; align-items: center; gap: 16px; }
    .brand img { display: block; width: 120px; height: auto; background: #fff; border-radius: 8px; }
    .brand h1 { margin: 0; font-size: 22px; color: #0f766e; font-weight: 800; letter-spacing: -0.5px; }
    .brand p { margin: 3px 0 0; color: #64748b; font-size: 12px; }
    .doc-title { text-align: right; }
    .doc-title h2 { margin: 0; font-size: 22px; color: #1e293b; text-transform: uppercase; letter-spacing: 1px; }
    .doc-title p { margin: 3px 0 0; color: #64748b; font-size: 12px; }
    .info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 28px; }
    .info-box { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 14px 18px; }
    .info-box h3 { margin: 0 0 8px; font-size: 11px; text-transform: uppercase; color: #0f766e; letter-spacing: 0.5px; font-weight: 700; }
    .info-box p { margin: 0 0 3px; font-size: 13px; color: #334155; }
    .table-wrap { margin-bottom: 24px; }
    table { width: 100%; border-collapse: collapse; }
    th {
      background: #f1f5f9; color: #475569; font-size: 11px; text-transform: uppercase;
      font-weight: 700; text-align: left; padding: 10px 14px; border-bottom: 2px solid #cbd5e1;
    }
    td { padding: 12px 14px; border-bottom: 1px solid #e2e8f0; font-size: 13px; }
    .item-sub { color: #64748b; font-size: 11px; display: block; }
    .totals-box {
      width: 245px; background: #f8fafc; border: 1px solid #e2e8f0;
      border-radius: 8px; padding: 14px 16px; flex-shrink: 0;
    }
    .total-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; color: #475569; }
    .total-row.grand {
      border-top: 2px solid #0f766e; margin-top: 6px; padding-top: 8px;
      font-size: 15px; font-weight: 800; color: #0f766e;
    }
    .summary-bottom-row {
      margin-top: 20px; display: flex; justify-content: space-between; align-items: flex-end;
      gap: 16px; padding-top: 18px; border-top: 1px dashed #cbd5e1;
      page-break-inside: avoid; break-inside: avoid;
    }
    .stamp-sign-box { text-align: center; min-width: 155px; flex-shrink: 0; }
    .stamp-img { width: 105px; height: 105px; object-fit: contain; display: block; margin: 0 auto -10px; }
    .receiver-box {
      flex: 1; background: #f8fafc; border: 1px solid #e2e8f0;
      border-radius: 8px; padding: 12px 14px; font-size: 11.5px; color: #334155;
    }
    .footer { text-align: center; border-top: 1px solid #e2e8f0; padding-top: 16px; margin-top: 24px; color: #94a3b8; font-size: 12px; }
    .no-print { display: flex; gap: 12px; justify-content: center; margin-bottom: 20px; }
    .btn { padding: 10px 20px; border-radius: 6px; font-weight: 600; font-size: 14px; cursor: pointer; text-decoration: none; border: none; }
    .btn-primary { background: #0f766e; color: #fff; }
    .btn-secondary { background: #e2e8f0; color: #334155; }
    @media print {
      @page { size: A4; margin: 9mm 10mm; }
      * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
      body { background: #fff; padding: 0; font-size: 11px; }
      .invoice-card { box-shadow: none; padding: 0; max-width: 100%; border-radius: 0; min-height: 277mm; display: flex; flex-direction: column; }
      .header { padding-bottom: 12px; margin-bottom: 14px; }
      .brand img { width: 92px; }
      .stamp-img { width: 86px; height: 86px; margin: 0 auto -8px; }
      .footer { padding-top: 6px; margin-top: auto !important; font-size: 9.5px; }
      tr, .summary-bottom-row, .footer { page-break-inside: avoid; break-inside: avoid; }
      .no-print { display: none; }
    }
    @media (max-width: 640px) {
      body { padding: 10px; }
      .invoice-card { padding: 16px; }
      .header { flex-direction: column; gap: 12px; }
      .doc-title { text-align: left; }
      .info-grid { grid-template-columns: 1fr; gap: 12px; }
      .table-wrap { overflow-x: auto; -webkit-overflow-scrolling: touch; }
      .summary-bottom-row { flex-direction: column; align-items: stretch; }
      .totals-box { width: 100%; }
    }
  </style>
</head>
<body>

  <div class="no-print">
    <button class="btn btn-primary" onclick="window.print()">&#128424; Print / Save as PDF</button>
    <a href="invoice_view.php?id=<?= (int)$ch['invoice_id'] ?>" class="btn btn-secondary">&larr; Back to Invoice</a>
  </div>

  <div class="invoice-card">
    <div class="header">
      <div class="brand">
        <img src="<?= htmlspecialchars($imgBase . 'OM SAI LOGO.jpeg') ?>" alt="OM SAI Steel &amp; Hardware">
        <div>
          <h1>OM SAI STEEL &amp; HARDWARE</h1>
          <p>Dealers in MS &amp; GI Tubes, Roofing Sheets, Structural Steel &amp; EcoPro Panels</p>
          <p>Contact: +91 98765 43210 | info@omsaisteel.com</p>
        </div>
      </div>
      <div class="doc-title">
        <h2>DELIVERY CHALLAN</h2>
        <p><strong>Challan #:</strong> <?= htmlspecialchars($ch['challan_number']) ?></p>
        <p><strong>Date:</strong> <?= date('d M Y', strtotime($ch['challan_date'])) ?></p>
        <p><strong>Invoice Ref:</strong> <?= htmlspecialchars($ch['invoice_number']) ?></p>
        <p><strong>Status:</strong> <?= strtoupper(htmlspecialchars($ch['delivery_status'])) ?></p>
      </div>
    </div>

    <div class="info-grid">
      <div class="info-box">
        <h3>Deliver To (Client Details)</h3>
        <p><strong><?= htmlspecialchars($ch['client_name'] ?? 'Walk-in Customer') ?></strong></p>
        <?php if (!empty($ch['client_company'])): ?><p>Company: <?= htmlspecialchars($ch['client_company']) ?></p><?php endif; ?>
        <?php if (!empty($ch['contact_person'])): ?><p>Attn: <?= htmlspecialchars($ch['contact_person']) ?></p><?php endif; ?>
        <?php if (!empty($ch['client_phone'])): ?><p>Phone: <?= htmlspecialchars($ch['client_phone']) ?></p><?php endif; ?>
        <?php if (!empty($ch['client_address'])): ?><p>Address: <?= htmlspecialchars($ch['client_address']) ?></p><?php endif; ?>
      </div>
      <div class="info-box">
        <h3>Dispatch &amp; Reference Details</h3>
        <p><strong>Original Invoice:</strong> <?= htmlspecialchars($ch['invoice_number']) ?></p>
        <p><strong>Invoice Date:</strong> <?= !empty($ch['invoice_date']) ? date('d M Y', strtotime($ch['invoice_date'])) : '-' ?></p>
        <p><strong>Prepared By:</strong> <?= htmlspecialchars($ch['created_by_name'] ?: 'Staff') ?></p>
        <p><strong>Delivery Status:</strong> <?= ucfirst(htmlspecialchars($ch['delivery_status'])) ?></p>
        <?php if (!empty($ch['remarks'])): ?><p><strong>Remarks:</strong> <?= htmlspecialchars($ch['remarks']) ?></p><?php endif; ?>
      </div>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th style="width: 40px;">#</th>
            <th>Material Description</th>
            <th>Dimensions / Size</th>
            <th>Unit / Mode</th>
            <th style="text-align: right;">Qty Dispatched</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($items as $i => $it): ?>
          <tr>
            <td><?= $i + 1 ?></td>
            <td>
              <strong><?= htmlspecialchars($it['product_name']) ?></strong>
              <?php if (!empty($it['description'])): ?>
                <span class="item-sub"><?= htmlspecialchars($it['description']) ?></span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($it['dimensions'] ?: '-') ?></td>
            <td><?= htmlspecialchars($it['unit_label'] ?: 'pcs') ?></td>
            <td style="text-align: right;"><strong><?= rtrim(rtrim(number_format((float)$it['quantity'], 2), '0'), '.') ?></strong></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="summary-bottom-row">
      <!-- Leftmost: Receiver Acknowledgement -->
      <div class="receiver-box">
        <strong style="color:#0f766e; text-transform:uppercase; font-size:10.5px;">Receiver Acknowledgement</strong>
        <p style="margin:4px 0 18px; color:#64748b;">Received the above materials in good condition.</p>
        <div style="border-bottom:1px dashed #94a3b8; margin-bottom:4px;"></div>
        <div style="display:flex; justify-content:space-between; font-size:10.5px; color:#475569;">
          <span>Receiver Name &amp; Sign</span>
          <span>Date &amp; Time</span>
        </div>
      </div>

      <!-- Middle: Stamp & Signature -->
      <div class="stamp-sign-box">
        <img src="<?= htmlspecialchars($imgBase . 'company_stamp_sig.png') ?>" alt="Company Stamp &amp; Signature" class="stamp-img">
        <div style="border-bottom: 1px solid #334155; width: 145px; margin: 0 auto 4px;"></div>
        <p style="font-size: 11px; font-weight: 700; color: #334155; margin: 0;">Authorised Signatory</p>
        <p style="font-size: 10px; color: #64748b; margin: 0;">Om Sai Steel &amp; Hardware</p>
      </div>

      <!-- Rightmost: Quantity Summary (No Financial Totals) -->
      <div class="totals-box">
        <div class="total-row">
          <span>Line Items:</span>
          <strong><?= count($items) ?></strong>
        </div>
        <div class="total-row">
          <span>Delivery Status:</span>
          <strong><?= htmlspecialchars($ch['delivery_status']) ?></strong>
        </div>
        <div class="total-row grand">
          <span>Total Qty Dispatched:</span>
          <span><?= rtrim(rtrim(number_format($totalDispatched, 2), '0'), '.') ?></span>
        </div>
      </div>
    </div>

    <div class="footer">
      <p>Quantity-only Delivery Challan linked to Invoice <?= htmlspecialchars($ch['invoice_number']) ?> &bull; No prices or taxes are shown on this document.</p>
    </div>
  </div>

</body>
</html>
