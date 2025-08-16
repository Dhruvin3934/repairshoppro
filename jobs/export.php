<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Build query
$sql = "SELECT j.id, j.status, j.estimated_cost, j.actual_cost, j.advance_payment, j.created_at, 
               c.name as customer_name, c.mobile as customer_mobile, d.brand, d.model, u.name as technician_name 
        FROM jobs j 
        JOIN customers c ON j.customer_id = c.id 
        JOIN devices d ON j.device_id = d.id 
        LEFT JOIN users u ON j.assigned_to = u.id 
        ORDER BY j.created_at DESC";
$result = mysqli_query($conn, $sql);

$jobs = [];
while ($row = mysqli_fetch_assoc($result)) {
    $jobs[] = $row;
}

// Prepare headers
$headers = ['Job ID', 'Customer', 'Mobile', 'Device', 'Status', 'Technician', 'Estimated Cost', 'Actual Cost', 'Advance Payment', 'Created Date'];

// Prepare data
$data = [];
foreach ($jobs as $job) {
    $data[] = [
        '#' . $job['id'],
        $job['customer_name'],
        $job['customer_mobile'],
        $job['brand'] . ' ' . $job['model'],
        ucwords(str_replace('_', ' ', $job['status'])),
        $job['technician_name'] ?? 'Not assigned',
        $job['estimated_cost'],
        $job['actual_cost'],
        $job['advance_payment'],
        format_date($job['created_at'])
    ];
}

// Export to CSV
export_to_csv('jobs_' . date('Y-m-d') . '.csv', $headers, $data);
?>