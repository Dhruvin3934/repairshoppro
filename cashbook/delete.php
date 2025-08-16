<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Get transaction ID
$transaction_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($transaction_id <= 0) {
    toast('Invalid transaction ID', 'error');
    redirect('index.php');
}

// Delete transaction
$sql = "DELETE FROM transactions WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $transaction_id);

if (mysqli_stmt_execute($stmt)) {
    toast('Transaction deleted successfully', 'success');
    redirect('index.php');
} else {
    toast('Error deleting transaction: ' . mysqli_error($conn), 'error');
    redirect('index.php');
}
?>