<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Get inventory items
$sql = "SELECT id, part_name, part_number, quantity, price, threshold, supplier FROM inventory ORDER BY part_name ASC";
$result = mysqli_query($conn, $sql);

$inventory_items = [];
while ($row = mysqli_fetch_assoc($result)) {
    $inventory_items[] = $row;
}

// Prepare headers
$headers = ['ID', 'Part Name', 'Part Number', 'Quantity', 'Price', 'Threshold', 'Supplier'];

// Prepare data
$data = [];
foreach ($inventory_items as $item) {
    $data[] = [
        $item['id'],
        $item['part_name'],
        $item['part_number'] ?? '',
        $item['quantity'],
        $item['price'],
        $item['threshold'],
        $item['supplier'] ?? ''
    ];
}

// Export to CSV
export_to_csv('inventory_' . date('Y-m-d') . '.csv', $headers, $data);
?>