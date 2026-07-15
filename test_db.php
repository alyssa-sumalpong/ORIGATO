<?php
// test_db.php - REMOVE THIS FILE IN PRODUCTION!
// This file exposes database credentials and should be deleted before deployment.

// If you must keep it, add authentication check
if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
    die('Access denied.');
}

$conn = mysqli_connect("localhost", "root", "", "origato_b2b");

if ($conn) {
    echo "✅ Database connection successful!";
} else {
    echo "❌ Connection failed: " . mysqli_connect_error();
}
?>