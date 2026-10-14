<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

include __DIR__ . '/../src/config/db.php';

// Set proper headers
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Disable error display to prevent HTML in JSON response
ini_set('display_errors', 0);
error_reporting(0);

try {
    if (isset($_GET['id']) && !empty($_GET['id'])) {
        $id = (int)$_GET['id'];
        
        // Use prepared statement for security
        $stmt = $conn->prepare("SELECT phone, company, contact_person, address, additional_info FROM customers WHERE id = ?");
        
        if ($stmt) {
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result && $result->num_rows > 0) {
                $data = $result->fetch_assoc();
                
                // Create response array without trailing commas
                $response = array(
                    "phone" => isset($data['phone']) ? $data['phone'] : '',
                    "company" => isset($data['company']) ? $data['company'] : '',
                    "contact_person" => isset($data['contact_person']) ? $data['contact_person'] : '',
                    "address" => isset($data['address']) ? $data['address'] : '',
                    "additional_info" => isset($data['additional_info']) ? $data['additional_info'] : ''
                );
                
                echo json_encode($response);
            } else {
                // Return empty values if no record found
                $response = array(
                    "phone" => '',
                    "company" => '',
                    "contact_person" => '',
                    "address" => '',
                    "additional_info" => ''
                );
                
                echo json_encode($response);
            }
            
            $stmt->close();
        } else {
            throw new Exception("Database query failed");
        }
    } else {
        throw new Exception("No customer ID provided");
    }
} catch (Exception $e) {
    // Return error as JSON
    http_response_code(400);
    echo json_encode(array('error' => $e->getMessage()));
}
?>