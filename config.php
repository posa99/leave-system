<?php
// Database Configuration
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'leave_management');

// Create connection with error handling
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Check connection
    if ($conn->connect_error) {
        throw new Exception("Connection failed: " . $conn->connect_error);
    }
    
    $conn->set_charset("utf8");
    
} catch (Exception $e) {
    // Try alternative connection
    try {
        $conn = new mysqli('localhost', DB_USER, DB_PASS, DB_NAME);
        if ($conn->connect_error) {
            throw new Exception("Alternative connection also failed: " . $conn->connect_error);
        }
        $conn->set_charset("utf8");
    } catch (Exception $e2) {
        die("Database connection failed. Please check your XAMPP MySQL server. Error: " . $e2->getMessage());
    }
}
?>
