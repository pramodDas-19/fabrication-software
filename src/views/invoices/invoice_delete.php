<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    exit('Unauthorized access.');
}

$invoice_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$redirect = 'invoice_list.php';

if ($invoice_id > 0) {
    $conn->begin_transaction();
    try {
        // Delete items first
        $conn->query("DELETE FROM sales_invoice_items WHERE invoice_id = $invoice_id");
        // Delete invoice
        $conn->query("DELETE FROM sales_invoices WHERE id = $invoice_id");
        $conn->commit();
    } catch (Exception $e) {
        $conn->rollback();
    }
}

header("Location: $redirect");
exit;
