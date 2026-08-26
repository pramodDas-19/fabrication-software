<?php
include __DIR__ . '/../src/config/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['user']['role'] ?? '';
if ($role !== 'admin') {
    $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
              (isset($_GET['ajax']) && $_GET['ajax'] == '1');
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Unauthorized access. Only admin can delete invoices.']);
        exit;
    }
    echo "<script>alert('Unauthorized access. Only admin can delete invoices.'); window.history.back();</script>";
    exit;
}

$redirectTo = $_SERVER['HTTP_REFERER'] ?? '/src/views/inventory/inventory.php';
$redirectToJs = json_encode($redirectTo);

$invoice_id = isset($_GET['id']) ? (int)$_GET['id'] : (isset($_POST['id']) ? (int)$_POST['id'] : 0);
$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') || 
          (isset($_GET['ajax']) && $_GET['ajax'] == '1') || 
          (isset($_POST['ajax']) && $_POST['ajax'] == '1');

if ($invoice_id > 0) {
    // 1. Delete associated purchase items
    $delItems = $conn->query("DELETE FROM purchase_items WHERE purchase_invoice_id = $invoice_id OR invoice_id = $invoice_id");
    
    // 2. Delete the purchase invoice
    $delInvoice = $conn->query("DELETE FROM purchase_invoices WHERE id = $invoice_id");

    if ($delInvoice) {
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'success', 'message' => 'Purchase invoice deleted successfully.']);
            exit;
        }
        echo "<script>alert('Invoice deleted successfully.'); window.location.href=$redirectToJs;</script>";
        exit;
    } else {
        $err = $conn->error();
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode(['status' => 'error', 'message' => 'Error deleting invoice: ' . $err]);
            exit;
        }
        echo "<script>alert('Error deleting invoice: " . addslashes($err) . "'); window.location.href=$redirectToJs;</script>";
        exit;
    }
} else {
    if ($isAjax) {
        header('Content-Type: application/json');
        echo json_encode(['status' => 'error', 'message' => 'Invalid invoice ID.']);
        exit;
    }
    echo "<script>alert('Invalid invoice ID.'); window.location.href=$redirectToJs;</script>";
    exit;
}
