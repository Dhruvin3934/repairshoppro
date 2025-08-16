<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $template_id = (int)$_POST['id'];
    
    if ($template_id > 0) {
        $sql = "SELECT * FROM whatsapp_templates WHERE id = ?";
        $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "i", $template_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $template = mysqli_fetch_assoc($result);
            echo json_encode($template);
        } else {
            echo json_encode(['error' => 'Template not found']);
        }
    } else {
        echo json_encode(['error' => 'Invalid template ID']);
    }
}
?>