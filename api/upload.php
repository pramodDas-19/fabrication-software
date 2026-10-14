<?php
/*require '../vendor/autoload.php';
//use PhpOffice\PhpSpreadsheet\IOFactory;

include '../src/config/db.php';

if (isset($_POST['import'])) {
    $fileName = $_FILES['excel_file']['name'];
    $fileTmp = $_FILES['excel_file']['tmp_name'];

    $spreadsheet = IOFactory::load($fileTmp);
    $sheet = $spreadsheet->getActiveSheet();
    $rows = $sheet->toArray();

    // Skip first row if it's a header
    for ($i = 1; $i < count($rows); $i++) {
        $name = $conn->real_escape_string($rows[$i][0]);
        $mode = $conn->real_escape_string($rows[$i][1]);
        $desc = $conn->real_escape_string($rows[$i][2]);
        $price = floatval($rows[$i][2]);
        $qty = intval($rows[$i][4]);

        $conn->query("INSERT INTO products3 (product_name, mode_of_calculation, price, quantity)
                      VALUES ('$name','$mode', '$price', '$qty')");
    }

    header("Location: ../src/views/products/addproductexcel.php");
}*/
?>

<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include '../src/config/db.php';

if (!isset($_SESSION['user']['role']) || $_SESSION['user']['role'] !== 'admin') {
    http_response_code(403);
    die('Unauthorized: Only administrators can import excel files.');
}

require '../vendor/autoload.php'; // Composer autoload for PhpSpreadsheet

use PhpOffice\PhpSpreadsheet\IOFactory;

if (isset($_POST['import'])) {
    if (isset($_FILES['excel_file']) && $_FILES['excel_file']['error'] == 0) {
        $file = $_FILES['excel_file']['tmp_name'];

        $spreadsheet = IOFactory::load($file);
        $sheet = $spreadsheet->getActiveSheet();
        $data = $sheet->toArray();

       
        // Skip the header (index 0)
        for ($i = 1; $i < count($data); $i++) {
            $product_name = $conn->real_escape_string($data[$i][0]);
            $category = $conn->real_escape_string($data[$i][1]);
            $mode = $conn->real_escape_string($data[$i][2]);
            $weight = $conn->real_escape_string($data[$i][3]);
            $rate = floatval($data[$i][4]);
            $qty = intval($data[$i][5]);

            $sql = "INSERT INTO products3 (product_name, category, mode_of_calculation, weight, price, quantity)
                    VALUES ('$product_name', '$category', '$mode', '$weight', '$rate', '$qty')";

            $conn->query($sql);
        }

        echo "<script>alert('Import successful.'); window.location.href='addproductexcel.php';</script>";
    } else {
        echo "File upload failed.";
    }
}
?>
