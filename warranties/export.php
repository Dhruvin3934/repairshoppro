<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Build query
$sql = "SELECT w.id, w.duration, w.expiry_date, w.status, w.notes, 
               c.name as customer_name, c.mobile as customer_mobile, 
               d.brand, d.model, j.id as job_id 
        FROM warranties w 
        JOIN customers c ON w.customer_id = c.id 
        JOIN devices d ON w.device_id = d.id 
        JOIN jobs j ON w.job_id = j.id 
        ORDER BY w.expiry_date DESC";
$result = mysqli_query($conn, $sql);

$warranties = [];
while ($row = mysqli_fetch_assoc($result)) {
    $warranties[] = $row;
}

// Prepare headers
$headers = ['ID', 'Customer', 'Mobile', 'Device', 'Job ID', 'Duration', 'Expiry Date', 'Status', 'Notes'];

// Prepare data
$data = [];
foreach ($warranties as $warranty) {
    $data[] = [
        '#' . $warranty['id'],
        $warranty['customer_name'],
        $warranty['customer_mobile'],
        $warranty['brand'] . ' ' . $warranty['model'],
        '#' . $warranty['job_id'],
        $warranty['duration'] . ' days',
        format_date($warranty['expiry_date']),
        ucfirst($warranty['status']),
        $warranty['notes'] ?? ''
    ];
}

// Export to CSV
export_to_csv('warranties_' . date('Y-m-d') . '.csv', $headers, $data);
?>