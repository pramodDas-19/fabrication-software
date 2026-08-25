<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include __DIR__ . '/../../config/db.php';

if (!isset($_SESSION['user']['role']) || !in_array($_SESSION['user']['role'], ['admin', 'sales'], true)) {
    http_response_code(403);
    exit('Only administrators and sales users can delete quotations.');
}

$quotationId = (int)($_GET['id'] ?? 0);
$redirect = 'quotation_list.php';
if ($quotationId <= 0) {
    echo "<script>alert('Invalid quotation ID.'); window.location.href='$redirect';</script>";
    exit;
}

$quotationResult = $conn->query("SELECT status FROM quotations WHERE id = $quotationId");
$quotation = $quotationResult ? $quotationResult->fetch_assoc() : null;
if (!$quotation) {
    echo "<script>alert('Quotation not found.'); window.location.href='$redirect';</script>";
    exit;
}
if (($quotation['status'] ?? '') === 'final') {
    echo "<script>alert('Finalized quotations cannot be deleted because they have affected stock.'); window.location.href='$redirect';</script>";
    exit;
}

try {
    $conn->begin_transaction();
    $conn->query("DELETE FROM quotation_followups WHERE quotation_id = $quotationId");
    $conn->query("DELETE FROM quotation_items WHERE quotation_id = $quotationId");
    $deleted = $conn->query("DELETE FROM quotations WHERE id = $quotationId");
    if (!$deleted) {
        throw new Exception($conn->error());
    }
    $conn->commit();
    echo "<script>alert('Quotation deleted successfully.'); window.location.href='$redirect';</script>";
} catch (Throwable $e) {
    $conn->rollback();
    echo "<script>alert('Unable to delete quotation.'); window.location.href='$redirect';</script>";
}
