<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';
require_once '../includes/db_connect.php';
require_once '../includes/auth.php';

// Build query with filters
$sql = "SELECT t.type, t.category, t.amount, t.description, t.date, u.name as user_name 
        FROM transactions t 
        JOIN users u ON t.user_id = u.id 
        WHERE 1=1";
$params = [];
$types = "";

// Add filters from query string
if (!empty($_GET['type'])) {
    $type = sanitize_input($_GET['type']);
    $sql .= " AND t.type = ?";
    $params[] = $type;
    $types .= "s";
}

if (!empty($_GET['category'])) {
    $category = sanitize_input($_GET['category']);
    $sql .= " AND t.category = ?";
    $params[] = $category;
    $types .= "s";
}

if (!empty($_GET['from_date'])) {
    $from_date = sanitize_input($_GET['from_date']);
    $sql .= " AND t.date >= ?";
    $params[] = $from_date;
    $types .= "s";
}

if (!empty($_GET['to_date'])) {
    $to_date = sanitize_input($_GET['to_date']);
    $sql .= " AND t.date <= ?";
    $params[] = $to_date;
    $types .= "s";
}

$sql .= " ORDER BY t.date DESC, t.created_at DESC";

// Prepare and execute query
if (!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, $types, ...$params);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$transactions = [];
while ($row = mysqli_fetch_assoc($result)) {
    $transactions[] = $row;
}

// Prepare headers
$headers = ['Date', 'Type', 'Category', 'Description', 'Amount', 'User'];

// Prepare data
$data = [];
foreach ($transactions as $transaction) {
    $data[] = [
        format_date($transaction['date']),
        ucfirst($transaction['type']),
        $transaction['category'],
        $transaction['description'] ?? '',
        $transaction['amount'],
        $transaction['user_name']
    ];
}

// Export to CSV
export_to_csv('cashbook_' . date('Y-m-d') . '.csv', $headers, $data);
?>