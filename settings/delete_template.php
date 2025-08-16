<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!has_role('admin')) {
    toast('You do not have permission to perform this action', 'error');
    redirect('settings/index.php#whatsapp');
}

// Get template ID
$template_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($template_id <= 0) {
    toast('Invalid template ID', 'error');
    redirect('settings/index.php#whatsapp');
}

// Delete template
$sql = "DELETE FROM whatsapp_templates WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $template_id);

if (mysqli_stmt_execute($stmt)) {
    toast('WhatsApp template deleted successfully', 'success');
    redirect('settings/index.php#whatsapp');
} else {
    toast('Error deleting WhatsApp template: ' . mysqli_error($conn), 'error');
    redirect('settings/index.php#whatsapp');
}
?>