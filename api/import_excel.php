<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    die('Unauthorized: Only administrators can import excel files.');
}

require '../vendor/autoload.php';
include '../src/config/db.php'; // Your DB connection

use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_FILES['excel_file']['tmp_name'])) {
    $filePath = $_FILES['excel_file']['tmp_name'];

    $spreadsheet = IOFactory::load($filePath);
    $sheet = $spreadsheet->getActiveSheet();
    $data = $sheet->toArray();

    // Skip header row
    for ($i = 1; $i < count($data); $i++) {
        $row = $data[$i];

        $pname = $row[0];
        $calculation = $row[1];
        $weight = $row[2];
        $rate = $row[3];
        $category = $row[4];

        $stmt = $conn->prepare("INSERT INTO products1 (product_name, calculation_mode, weight, rate, category) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssds", $pname, $calculation, $weight, $rate, $category);
        $stmt->execute();
    }

    echo "<script>alert('Excel imported successfully!'); window.location.href='productlist.php';</script>";
} else {
    echo "No file uploaded.";
}
