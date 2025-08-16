<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Check if user is admin
if (!has_role('admin')) {
    toast('You do not have permission to perform this action', 'error');
    redirect('dashboard.php');
}

// Get user ID
$user_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($user_id <= 0) {
    toast('Invalid user ID', 'error');
    redirect('index.php');
}

// Prevent deleting own account
if ($user_id == $_SESSION['user_id']) {
    toast('You cannot delete your own account', 'error');
    redirect('index.php');
}

// Delete user
$sql = "DELETE FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $user_id);

if (mysqli_stmt_execute($stmt)) {
    toast('User deleted successfully', 'success');
    redirect('index.php');
} else {
    toast('Error deleting user: ' . mysqli_error($conn), 'error');
    redirect('index.php');
}
?>