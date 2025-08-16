<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $mobile = sanitize_input($_POST['mobile']);
    
    if ($mobile) {
        $sql = "SELECT id FROM customers WHERE mobile = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "s", $mobile);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        $response = [
            'exists' => mysqli_num_rows($result) > 0
        ];
        
        echo json_encode($response);
    } else {
        echo json_encode(['exists' => false]);
    }
}
?>