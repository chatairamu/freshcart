<?php
// /includes/db_connect.php

// --- Database Configuration ---
// Replace with your actual database credentials.
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Default XAMPP/MAMP username
define('DB_PASSWORD', ''); // Default XAMPP/MAMP password is empty
define('DB_NAME', 'freshcart');

// --- Establish Database Connection ---
$mysqli = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// Check connection
if ($mysqli->connect_errno) {
    // In a real application, you would log this error and show a user-friendly message.
    // For development, we can show the detailed error.
    die("Database connection failed: " . $mysqli->connect_error);
}

// --- Set Character Set ---
// It's good practice to set the character set to utf8mb4 for full Unicode support.
if (!$mysqli->set_charset("utf8mb4")) {
    // Handle error if charset couldn't be set
    // For development, we can print the error.
    error_log("Error loading character set utf8mb4: " . $mysqli->error);
}

// The $mysqli object is now ready to be used in other PHP scripts.
// Example usage:
// require_once 'includes/db_connect.php';
// $result = $mysqli->query("SELECT * FROM products");
?>
