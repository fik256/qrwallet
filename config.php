<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');      // Change if you have a different MySQL user
define('DB_PASS', '');          // Change if you have a password
define('DB_NAME', 'qrwallet');

// Create connection
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

// Check connection
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

// Base URL (adjust if your project folder is different)
define('BASE_URL', 'http://localhost/qrwallet/');

// Fee percentage for withdrawals (e.g., 1% = 0.01)
define('WITHDRAWAL_FEE_PERCENT', 0.01);

// Include phpqrcode library
require_once 'phpqrcode/qrlib.php';
?>