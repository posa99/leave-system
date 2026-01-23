<?php
/**
 * Database Migration Script
 * Update period_service field from VARCHAR(100) to TEXT
 * Run this script once to update existing database
 */

include 'config.php';

echo "<h2>Database Migration: Period Service Field Update</h2>";

try {
    // Check if the field is already TEXT
    $check_query = "SHOW COLUMNS FROM leave_forms LIKE 'period_service'";
    $result = $conn->query($check_query);
    $row = $result->fetch_assoc();
    
    if ($row && $row['Type'] === 'text') {
        echo "<div style='color: green; padding: 10px; background: #d4edda; margin: 10px 0; border-radius: 4px;'>";
        echo "✅ Period service field is already TEXT type. No migration needed.";
        echo "</div>";
    } else {
        // Alter the table to change VARCHAR(100) to TEXT
        $alter_query = "ALTER TABLE leave_forms MODIFY COLUMN period_service TEXT";
        
        if ($conn->query($alter_query)) {
            echo "<div style='color: green; padding: 10px; background: #d4edda; margin: 10px 0; border-radius: 4px;'>";
            echo "✅ Successfully updated period_service field from VARCHAR(100) to TEXT";
            echo "</div>";
            
            // Show current table structure
            echo "<h3>Updated Table Structure:</h3>";
            $describe_query = "DESCRIBE leave_forms";
            $result = $conn->query($describe_query);
            
            echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
            echo "<tr style='background: #f0f0f0;'>";
            echo "<th>Field</th><th>Type</th><th>Null</th><th>Key</th>";
            echo "</tr>";
            
            while ($row = $result->fetch_assoc()) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($row['Field']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Type']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Null']) . "</td>";
                echo "<td>" . htmlspecialchars($row['Key']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
            
        } else {
            echo "<div style='color: red; padding: 10px; background: #f8d7da; margin: 10px 0; border-radius: 4px;'>";
            echo "❌ Error updating period_service field: " . htmlspecialchars($conn->error);
            echo "</div>";
        }
    }
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #f8d7da; margin: 10px 0; border-radius: 4px;'>";
    echo "❌ Migration error: " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "<hr>";
echo "<p><strong>Note:</strong> After migration, you can safely delete this file.</p>";
echo "<p><a href='index.php'>← Back to Leave System</a></p>";
?>

<!DOCTYPE html>
<html>
<head>
    <title>Database Migration</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        table { width: 100%; }
        th, td { padding: 8px; text-align: left; }
    </style>
</head>
</html>
