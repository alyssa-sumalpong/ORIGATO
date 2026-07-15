<?php
// log_db.php - Login Log Database Connection
// This file is optional - we're using the main connection for logging now

// Use the main connection for logging
// If you want a separate connection, uncomment below:
/*
$log_host = 'localhost';
$log_username = 'root';
$log_password = '';
$log_database = 'origato_b2b';

$log_conn = new mysqli($log_host, $log_username, $log_password, $log_database);

if ($log_conn->connect_error) {
    // Don't die - just log the error
    error_log("Log database connection failed: " . $log_conn->connect_error);
    $log_conn = null;
}

if ($log_conn) {
    $log_conn->set_charset("utf8mb4");
}
*/
?>