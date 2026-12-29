<?php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
// Standalone Category page removed per ERP redesign: Category creation is integrated into Category & Add Product.
header('Location: add_product.php');
exit;
