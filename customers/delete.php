<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Get customer ID
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($customer_id <= 0) {
    toast('Invalid customer ID', 'error');
    redirect('index.php');
}

// Check if customer has jobs, invoices, or warranties
$sql = "SELECT (SELECT COUNT(*) FROM jobs WHERE customer_id = ?) + 
               (SELECT COUNT(*) FROM invoices WHERE job_id IN (SELECT id FROM jobs WHERE customer_id = ?)) + 
               (SELECT COUNT(*) FROM warranties WHERE customer_id = ?) as total";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "iii", $customer_id, $customer_id, $customer_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$row = mysqli_fetch_assoc($result);

if ($row['total'] > 0) {
    toast('Cannot delete customer. Customer has associated records.', 'error');
    redirect('view.php?id=' . $customer_id);
}

// Delete customer
$sql = "DELETE FROM customers WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $customer_id);

if (mysqli_stmt_execute($stmt)) {
    toast('Customer deleted successfully', 'success');
    redirect('index.php');
} else {
    toast('Error deleting customer: ' . mysqli_error($conn), 'error');
    redirect('view.php?id=' . $customer_id);
}
?>