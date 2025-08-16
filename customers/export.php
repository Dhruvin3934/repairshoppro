<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Get customers
$sql = "SELECT id, name, mobile, email, address, created_at FROM customers ORDER BY name ASC";
$result = mysqli_query($conn, $sql);

$customers = [];
while ($row = mysqli_fetch_assoc($result)) {
    $customers[] = $row;
}

// Prepare headers
$headers = ['ID', 'Name', 'Mobile', 'Email', 'Address', 'Registered Date'];

// Prepare data
$data = [];
foreach ($customers as $customer) {
    $data[] = [
        $customer['id'],
        $customer['name'],
        $customer['mobile'],
        $customer['email'] ?? '',
        $customer['address'] ?? '',
        format_date($customer['created_at'])
    ];
}

// Export to CSV
export_to_csv('customers_' . date('Y-m-d') . '.csv', $headers, $data);
?>