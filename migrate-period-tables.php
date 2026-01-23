<?php
/**
 * Database Migration Script
 * Migrate from single period_service field to separate period_services table
 * Run this script once to update existing database structure
 */

include 'config.php';

echo "<h2>Database Migration: Period Services Table Structure</h2>";

try {
    // Check if period_services table exists
    $check_table = "SHOW TABLES LIKE 'period_services'";
    $result = $conn->query($check_table);
    
    if ($result->num_rows == 0) {
        // Create period_services table
        $create_table = "CREATE TABLE period_services (
            id INT PRIMARY KEY AUTO_INCREMENT,
            leave_form_id INT NOT NULL,
            period_service VARCHAR(200) NOT NULL,
            earned_leave INT DEFAULT 0,
            enjoyed_leave INT DEFAULT 0,
            balance INT DEFAULT 0,
            special_order_no VARCHAR(100),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (leave_form_id) REFERENCES leave_forms(id) ON DELETE CASCADE,
            INDEX idx_leave_form_id (leave_form_id)
        )";
        
        if ($conn->query($create_table)) {
            echo "<div style='color: green; padding: 10px; background: #d4edda; margin: 10px 0; border-radius: 4px;'>";
            echo "✅ Created period_services table successfully";
            echo "</div>";
        } else {
            echo "<div style='color: red; padding: 10px; background: #f8d7da; margin: 10px 0; border-radius: 4px;'>";
            echo "❌ Error creating period_services table: " . htmlspecialchars($conn->error);
            echo "</div>";
        }
    } else {
        echo "<div style='color: blue; padding: 10px; background: #d1ecf1; margin: 10px 0; border-radius: 4px;'>";
        echo "ℹ️ period_services table already exists";
        echo "</div>";
    }
    
    // Check if leave_forms table has period_service column
    $check_column = "SHOW COLUMNS FROM leave_forms LIKE 'period_service'";
    $result = $conn->query($check_column);
    
    if ($result->num_rows > 0) {
        // Migrate existing data
        echo "<h3>Migrating Existing Data...</h3>";
        
        // Get all leave forms with period_service data
        $migrate_query = "SELECT id, period_service, earned_leave, enjoyed_leave, special_order_no 
                         FROM leave_forms 
                         WHERE period_service IS NOT NULL AND period_service != ''";
        $result = $conn->query($migrate_query);
        
        $migrated_count = 0;
        while ($row = $result->fetch_assoc()) {
            // Split multiple periods by semicolon
            $periods = explode(';', $row['period_service']);
            
            foreach ($periods as $period) {
                $period = trim($period);
                if (!empty($period)) {
                    // Insert into period_services table
                    $insert_query = "INSERT INTO period_services 
                                   (leave_form_id, period_service, earned_leave, enjoyed_leave, balance, special_order_no) 
                                   VALUES (?, ?, ?, ?, ?, ?)";
                    
                    $balance = $row['earned_leave'] - $row['enjoyed_leave'];
                    $stmt = $conn->prepare($insert_query);
                    $stmt->bind_param("isiiis", 
                        $row['id'], 
                        $period, 
                        $row['earned_leave'], 
                        $row['enjoyed_leave'], 
                        $balance,
                        $row['special_order_no']
                    );
                    
                    if ($stmt->execute()) {
                        $migrated_count++;
                    }
                    $stmt->close();
                }
            }
        }
        
        echo "<div style='color: green; padding: 10px; background: #d4edda; margin: 10px 0; border-radius: 4px;'>";
        echo "✅ Migrated $migrated_count period records successfully";
        echo "</div>";
        
        // Remove period_service column from leave_forms table
        $drop_column = "ALTER TABLE leave_forms DROP COLUMN period_service";
        if ($conn->query($drop_column)) {
            echo "<div style='color: green; padding: 10px; background: #d4edda; margin: 10px 0; border-radius: 4px;'>";
            echo "✅ Removed period_service column from leave_forms table";
            echo "</div>";
        } else {
            echo "<div style='color: orange; padding: 10px; background: #fff3cd; margin: 10px 0; border-radius: 4px;'>";
            echo "⚠️ Note: Could not remove period_service column (may have been already removed): " . htmlspecialchars($conn->error);
            echo "</div>";
        }
    }
    
    // Show final table structure
    echo "<h3>Updated Database Structure:</h3>";
    
    echo "<h4>Leave Forms Table:</h4>";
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
    
    echo "<h4>Period Services Table:</h4>";
    $describe_query = "DESCRIBE period_services";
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
    
} catch (Exception $e) {
    echo "<div style='color: red; padding: 10px; background: #f8d7da; margin: 10px 0; border-radius: 4px;'>";
    echo "❌ Migration error: " . htmlspecialchars($e->getMessage());
    echo "</div>";
}

echo "<hr>";
echo "<p><strong>Migration Complete!</strong></p>";
echo "<p><strong>Note:</strong> After successful migration, you can safely delete this file.</p>";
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
