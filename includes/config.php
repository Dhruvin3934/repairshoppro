<?php
// Start session
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'repairshoppro');

// Site configuration
define('SITE_NAME', 'RepairShop Pro');
define('SITE_URL', 'http://localhost/repairshoppro/');
define('ASSETS_URL', SITE_URL . 'assets/');

// Session timeout in seconds (30 minutes)
define('SESSION_TIMEOUT', 1800);

// Set timezone
date_default_timezone_set('Asia/Kolkata');

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>  