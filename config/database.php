<?php
// Disable error display for production and enable logging
ini_set('display_errors', 0); // Change to 0 for production
ini_set('display_startup_errors', 0); // Change to 0 for production
error_reporting(E_ALL); // Still report all errors, but they will be logged, not displayed

// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root'); // Default XAMPP user
define('DB_PASS', '');     // Default XAMPP password
define('DB_NAME', 'lumpiez_db'); // Updated to lumpiez_db

// Attempt to connect to MySQL database
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    // Set default fetch mode to associative array
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    // Disable emulation of prepared statements for security
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    // Log the error to a file (optional, depends on server config)
    error_log("Database connection error: " . $e->getMessage());
    // Display a generic error message to the user
    die("ERROR: Could not connect to database. Please try again later.");
}
?>