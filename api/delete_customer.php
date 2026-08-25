<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include __DIR__ . '/../src/config/db.php';

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    http_response_code(403);
    exit('Only administrators and sales users can delete customers.');
}

$customerId = (int)($_GET['id'] ?? 0);
if ($customerId <= 0) {
    exit('Invalid customer ID.');
}

$quotationCheck = $conn->query("SELECT id FROM quotations WHERE customer_id = $customerId LIMIT 1");
if ($quotationCheck && $quotationCheck->num_rows > 0) {
    echo "<script>alert('Cannot delete: this customer is linked to an existing quotation.'); window.location.href='../src/views/customers/customer_list.php';</script>";
    exit;
}

if ($conn->query("DELETE FROM customers WHERE id = $customerId")) {
    echo "<script>alert('Customer deleted successfully.'); window.location.href='../src/views/customers/customer_list.php';</script>";
} else {
    echo "<script>alert('Unable to delete customer.'); window.location.href='../src/views/customers/customer_list.php';</script>";
}
