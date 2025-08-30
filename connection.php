<?php
// Enable error reporting
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Log errors
ini_set('log_errors', 1);
ini_set('error_log', 'C:/xampp/htdocs/php_errors.log');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "auction_db";

// Create connection
$conn = new mysqli($servername, $username, $password, $dbname);

// Check connection
if ($conn->connect_error) {
    error_log("Connection failed: " . $conn->connect_error);
    die("Connection failed: " . htmlspecialchars($conn->connect_error));
}

// Verify database
if (!$conn->select_db($dbname)) {
    error_log("Database $dbname not found");
    die("Database $dbname not found");
}

// Verify tables
$tables = ['users', 'teams', 'players', 'bids'];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows == 0) {
        error_log("Table '$table' not found in $dbname");
        die("Table '$table' not found. Run setup SQL.");
    }
}

// Set timezone
date_default_timezone_set('Asia/Kolkata');
?>