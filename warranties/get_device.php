<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $job_id = (int)$_POST['job_id'];
    
    if ($job_id > 0) {
        $sql = "SELECT device_id FROM jobs WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $job_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $job = mysqli_fetch_assoc($result);
            echo json_encode(['device_id' => $job['device_id']]);
        } else {
            echo json_encode(['device_id' => '']);
        }
    } else {
        echo json_encode(['device_id' => '']);
    }
}
?>