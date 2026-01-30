<?php
// Simple test to check if PHP is working
echo "PHP is working!";

// Test database connection
include 'config.php';

if (isset($conn)) {
    echo "<br>Database connection included";
    
    // Test query
    $result = $conn->query("SELECT COUNT(*) as count FROM leave_forms");
    if ($result) {
        $count = $result->fetch_assoc()['count'];
        echo "<br>Database query successful. Records: " . $count;
    } else {
        echo "<br>Database query failed: " . $conn->error;
    }
} else {
    echo "<br>Database connection failed";
}
?>
