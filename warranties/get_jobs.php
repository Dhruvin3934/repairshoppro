<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = (int)$_POST['customer_id'];
    
    if ($customer_id > 0) {
        $sql = "SELECT j.id, d.brand, d.model 
                FROM jobs j 
                JOIN devices d ON j.device_id = d.id 
                WHERE j.customer_id = ? AND j.status = 'completed'
                ORDER BY j.created_at DESC";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $customer_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $jobs = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $jobs[] = $row;
        }
        
        echo json_encode($jobs);
    } else {
        echo json_encode([]);
    }
}
?>