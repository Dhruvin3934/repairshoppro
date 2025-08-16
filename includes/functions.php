<?php
require_once 'config.php';
require_once 'db_connect.php';

// Function to sanitize input
// Function to sanitize input
function sanitize_input($data) {
    global $conn;
    
    // Check if data is null
    if ($data === null) {
        return '';
    }
    
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return mysqli_real_escape_string($conn, $data);
}

// Function to get setting value
function get_setting($key) {
    global $conn;
    $sql = "SELECT setting_value FROM settings WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "s", $key);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    return $row ? $row['setting_value'] : '';
}

// Function to update setting
function update_setting($key, $value) {
    global $conn;
    $sql = "UPDATE settings SET setting_value = ? WHERE setting_key = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "ss", $value, $key);
    return mysqli_stmt_execute($stmt);
}

// Function to check if user is logged in
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

// Function to check if user has required role
function has_role($role) {
    if (!is_logged_in()) {
        return false;
    }
    return $_SESSION['user_role'] === $role;
}

// Function to redirect
function redirect($url) {
    header("Location: $url");
    exit();
}

// Function to display toast notification
function toast($message, $type = 'success') {
    $_SESSION['toast'] = [
        'message' => $message,
        'type' => $type
    ];
}

// Function to format currency
function format_currency($amount) {
    $currency = get_setting('currency');
    return $currency . number_format($amount, 2);
}

// Function to format date
function format_date($date) {
    $format = get_setting('date_format');
    return date($format, strtotime($date));
}

// Function to generate invoice number
function generate_invoice_number() {
    global $conn;
    $prefix = get_setting('invoice_prefix');
    $year = date('Y');
    $month = date('m');
    
    // Get last invoice number
    $sql = "SELECT invoice_number FROM invoices WHERE invoice_number LIKE ? ORDER BY id DESC LIMIT 1";
    $stmt = mysqli_prepare($conn, $sql);
    $pattern = $prefix . $year . $month . '%';
    mysqli_stmt_bind_param($stmt, "s", $pattern);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    if (mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        $last_number = intval(substr($row['invoice_number'], -4));
        $new_number = $last_number + 1;
    } else {
        $new_number = 1;
    }
    
    return $prefix . $year . $month . str_pad($new_number, 4, '0', STR_PAD_LEFT);
}

// Function to check session timeout
function check_session_timeout() {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > SESSION_TIMEOUT)) {
        // Session expired
        session_unset();
        session_destroy();
        redirect('login.php?timeout=1');
    }
    $_SESSION['last_activity'] = time();
}

// Function to send WhatsApp message (placeholder)
function send_whatsapp($phone, $message) {
    // This is a placeholder function
    // In a real implementation, you would integrate with a WhatsApp API service
    
    // Log the message
    global $conn;
    $user_id = $_SESSION['user_id'] ?? 0;
    $sql = "INSERT INTO whatsapp_logs (phone, message, user_id, created_at) VALUES (?, ?, ?, NOW())";
    $stmt = mysqli_prepare($conn, $sql);
        mysqli_stmt_bind_param($stmt, "ssi", $phone, $message, $user_id);
    mysqli_stmt_execute($stmt);
    
    // Return success (in a real implementation, this would be the actual API response)
    return true;
}

// Function to get customer statistics
function get_customer_stats($customer_id) {
    global $conn;
    
    // Total jobs
    $sql = "SELECT COUNT(*) as total_jobs FROM jobs WHERE customer_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $stats['total_jobs'] = $row['total_jobs'];
    
    // Total spent
    $sql = "SELECT SUM(total_amount) as total_spent FROM invoices 
            JOIN jobs ON invoices.job_id = jobs.id 
            WHERE jobs.customer_id = ? AND invoices.status = 'paid'";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $stats['total_spent'] = $row['total_spent'] ?? 0;
    
    // Last visit
    $sql = "SELECT MAX(created_at) as last_visit FROM jobs WHERE customer_id = ?";
    $stmt = mysqli_prepare($conn, $sql);
    mysqli_stmt_bind_param($stmt, "i", $customer_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    $stats['last_visit'] = $row['last_visit'];
    
    return $stats;
}

// Function to export data to CSV
function export_to_csv($filename, $headers, $data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=' . $filename);
    
    $output = fopen('php://output', 'w');
    
    // Add headers
    fputcsv($output, $headers);
    
    // Add data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// Function to create database backup
function create_database_backup() {
    global $conn;
    
    $tables = array();
    $result = mysqli_query($conn, "SHOW TABLES");
    
    while ($row = mysqli_fetch_row($result)) {
        $tables[] = $row[0];
    }
    
    $return = "";
    
    // Cycle through tables
    foreach ($tables as $table) {
        $result = mysqli_query($conn, "SELECT * FROM $table");
        $num_fields = mysqli_num_fields($result);
        
        $return .= "DROP TABLE IF EXISTS `$table`;\n";
        
        $row2 = mysqli_fetch_row(mysqli_query($conn, "SHOW CREATE TABLE $table"));
        $return .= "\n\n" . $row2[1] . ";\n\n";
        
        for ($i = 0; $i < $num_fields; $i++) {
            while ($row = mysqli_fetch_row($result)) {
            $return .= "INSERT INTO `$table` VALUES(";
                for ($j = 0; $j < $num_fields; $j++) {
                    $row[$j] = addslashes($row[$j]);
                    if (isset($row[$j])) {
                        $return .= '"' . $row[$j] . '"';
                    } else {
                        $return .= '""';
                    }
                    if ($j < ($num_fields - 1)) {
                        $return .= ',';
                    }
                }
                $return .= ");\n";
            }
        }
        $return .= "\n\n\n";
    }
    
    // Save file
    $filename = 'backups/repairshoppro_backup_' . date('Y-m-d_H-i-s') . '.sql';
    $handle = fopen($filename, 'w+');
    fwrite($handle, $return);
    fclose($handle);
    
    return $filename;
}
?>