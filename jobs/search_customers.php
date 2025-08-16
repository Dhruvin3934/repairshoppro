<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

// Set content type header
header('Content-Type: application/json');

// Log that the file was accessed
error_log("search_customers.php accessed");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Log POST request
    error_log("POST request received");
    
    // Check if search parameter exists
    if (isset($_POST['search'])) {
        $search = sanitize_input($_POST['search']);
        error_log("Search term: " . $search);
        
        if (strlen($search) >= 2) {
            $sql = "SELECT id, name, mobile, email, address FROM customers WHERE name LIKE ? OR mobile LIKE ? ORDER BY name ASC LIMIT 10";
            $stmt = mysqli_prepare($conn, $sql);
            $search_param = "%$search%";
            mysqli_stmt_bind_param($stmt, "ss", $search_param, $search_param);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            $customers = [];
            while ($row = mysqli_fetch_assoc($result)) {
                $customers[] = $row;
            }
            
            error_log("Found " . count($customers) . " customers");
            echo json_encode($customers);
        } else {
            error_log("Search term too short");
            echo json_encode([]);
        }
    } else {
        error_log("No search parameter provided");
        echo json_encode([]);
    }
} else {
    error_log("Not a POST request");
    echo json_encode([]);
}
?>