<?php
require 'print/vendor/autoload.php';
use Dompdf\Dompdf;

include __DIR__ . '/../../config/db.php';

$purchase_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($purchase_id <= 0) die("Invalid Invoice ID");

// Fetch invoice details
$invoice_sql = "SELECT * FROM purchase_invoices WHERE id = $purchase_id OR purchase_id = $purchase_id";
$invoice_result = $conn->query($invoice_sql);
$invoice = $invoice_result ? $invoice_result->fetch_assoc() : [];

// Fetch product items
$items_sql = "SELECT p.product_name, it.quantity, it.weight, it.mode, COALESCE(it.rate, 0) as price
              FROM purchase_items it
              JOIN products p ON p.product_id = it.product_id
              WHERE it.purchase_invoice_id = $purchase_id OR it.invoice_id = $purchase_id";
$items_result = $conn->query($items_sql);
$items = $items_result ? $items_result->fetch_all() : [];
?>

<!DOCTYPE html>
<html>
<head>
  <style>
    body { font-family: DejaVu Sans, sans-serif; color: #333; }
    .invoice-box {
      max-width: 800px;
      margin: auto;
      padding: 30px;
      border: 1px solid #eee;
      box-shadow: 0 0 10px rgba(0, 0, 0, .15);
    }
    .invoice-box h2 { margin-bottom: 0; color: #155ba3; }
    .invoice-box p { margin: 5px 0; }

    table {
      width: 100%;
      line-height: inherit;
      text-align: left;
      border-collapse: collapse;
      margin-top: 20px;
    }

    table th {
      background: #155ba3;
      color: white;
      font-weight: bold;
      padding: 8px;
    }

    table td {
      padding: 8px;
      border-bottom: 1px solid #ddd;
    }

    .footer {
      margin-top: 40px;
      text-align: center;
      font-size: 12px;
      color: #777;
    }
  </style>
</head>
<body>
  <div class="invoice-box">
      <img src="your-logo-path.png" style="width:150px; margin-bottom:20px;">

    <h2>Purchase Invoice</h2>

    <p><strong>Invoice No:</strong> <?= $invoice['invoice_no'] ?? '' ?></p>
    <p><strong>Date:</strong> <?= isset($invoice['invoice_date']) ? date('d M Y', strtotime($invoice['invoice_date'])) : '' ?></p>
    <p><strong>Party Name:</strong> <?= $invoice['party_name'] ?? '' ?></p>
    <p><strong>Delivery Details:</strong> <?= $invoice['delivery_details'] ?? '' ?></p>
    <p><strong>Vehicle No:</strong> <?= $invoice['vehicle_no'] ?? '' ?></p>
    <p><strong>Driver Name:</strong> <?= $invoice['driver_name'] ?? '' ?></p>

    <table>
      <thead>
        <tr>
          <th>Product</th>
          <th>Qty</th>
          <th>Weight</th>
          <th>Mode</th>
          <th>Rate</th>
          <th>Total</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $grand_total = 0;
        foreach ($items as $item) {
          $total = ($item['quantity'] ?? 0) * ($item['price'] ?? 0);
          $grand_total += $total;
        ?>
        <tr>
          <td><?= $item['product_name'] ?></td>
          <td><?= $item['quantity'] ?></td>
          <td><?= $item['weight'] ?></td>
          <td><?= $item['mode'] ?></td>
          <td>₹<?= number_format($item['price'], 2) ?></td>
          <td>₹<?= number_format($total, 2) ?></td>
        </tr>
        <?php } ?>
        <tr>
          <td colspan="5" style="text-align:right;"><strong>Grand Total:</strong></td>
          <td><strong>₹<?= number_format($grand_total, 2) ?></strong></td>
        </tr>
      </tbody>
    </table>

    <div class="footer">
      Thank you for your business!<br>
      This is a system-generated invoice.
    </div>
  </div>
</body>
</html>

<?php
$html = ob_get_clean();

// Generate PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream("invoice_{$invoice['invoice_no']}.pdf", ["Attachment" => false]);
