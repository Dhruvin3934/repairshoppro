<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Get item ID
$item_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($item_id <= 0) {
    toast('Invalid item ID', 'error');
    redirect('index.php');
}

// Check if item is used in any jobs
$sql = "SELECT COUNT(*) as total FROM job_parts WHERE inventory_id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $item_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if ($row['total'] > 0) {
    toast('Cannot delete inventory item. It is used in one or more jobs.', 'error');
    redirect('index.php');
}

// Delete inventory item
$sql = "DELETE FROM inventory WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $item_id);

if (mysqli_stmt_execute($stmt)) {
    toast('Inventory item deleted successfully', 'success');
    redirect('index.php');
} else {
    toast('Error deleting inventory item: ' . mysqli_error($conn), 'error');
    redirect('index.php');
}
?>