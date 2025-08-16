<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Build query
$sql = "SELECT i.invoice_number, i.amount, i.discount_type, i.discount_value, i.gst_amount, i.total_amount, i.status, i.created_at, 
               j.id as job_id, c.name as customer_name, c.mobile as customer_mobile 
        FROM invoices i 
        JOIN jobs j ON i.job_id = j.id 
        JOIN customers c ON j.customer_id = c.id 
        ORDER BY i.created_at DESC";
$result = mysqli_query($conn, $sql);

$invoices = [];
while ($row = mysqli_fetch_assoc($result)) {
    $invoices[] = $row;
}

// Prepare headers
$headers = ['Invoice #', 'Job ID', 'Customer', 'Mobile', 'Amount', 'Discount', 'GST', 'Total', 'Status', 'Date'];

// Prepare data
$data = [];
foreach ($invoices as $invoice) {
    $discount = '';
    if ($invoice['discount_value'] > 0) {
        $discount = $invoice['discount_type'] == 'percentage' ? 
            $invoice['discount_value'] . '%' : 
            format_currency($invoice['discount_value']);
    }
    
    $data[] = [
        $invoice['invoice_number'],
        '#' . $invoice['job_id'],
        $invoice['customer_name'],
        $invoice['customer_mobile'],
        $invoice['amount'],
        $discount,
        $invoice['gst_amount'],
        $invoice['total_amount'],
        ucfirst($invoice['status']),
        format_date($invoice['created_at'])
    ];
}

// Export to CSV
export_to_csv('invoices_' . date('Y-m-d') . '.csv', $headers, $data);
?>