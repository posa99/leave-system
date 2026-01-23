<?php
/**
 * Test PDF Generation Script
 * This script tests the PDF generation functionality with sample data
 */

include 'config.php';
include 'export-functions.php';

// Create sample test data if no records exist
function createTestData($conn) {
    // Check if we have any test records
    $check_sql = "SELECT COUNT(*) as count FROM leave_forms WHERE employee_no = 'TEST001'";
    $result = $conn->query($check_sql);
    $row = $result->fetch_assoc();
    
    if ($row['count'] == 0) {
        // Insert test employee
        $emp_sql = "INSERT IGNORE INTO employees (name, employee_no, school, division) 
                   VALUES ('ROSEMARIE JESSA G. MACASA', 'TEST001', 'Southville I Elementary School', 'Elementary')";
        $conn->query($emp_sql);
        
        // Insert multiple leave records for testing
        $leave_records = [
            ['SO-2025-001', '2 years', 5, 5],
            ['SO-2025-002', '3 months', 3, 2],
            ['SO-2025-003', '6 months', 8, 8],
            ['SO-2025-004', '1 year', 10, 11],
            ['SO-2025-005', '4 months', 0, 0]
        ];
        
        foreach ($leave_records as $record) {
            $sql = "INSERT INTO leave_forms (name, school, employee_no, division, special_order_no, earned_leave, enjoyed_leave, period_service) 
                   VALUES ('ROSEMARIE JESSA G. MACASA', 'Southville I Elementary School', 'TEST001', 'Elementary', ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("siis", $record[0], $record[1], $record[2], $record[3]);
            $stmt->execute();
            $stmt->close();
        }
        
        echo "<div class='alert alert-success'>Test data created successfully!</div>";
    }
}

// Create test data
createTestData($conn);

// Test PDF generation
echo "<h2>PDF Generation Test</h2>";

try {
    // Test with test employee
    $employee_no = 'TEST001';
    $leave_records = getEmployeeLeaveRecords($conn, $employee_no);
    
    if (!empty($leave_records)) {
        echo "<div class='alert alert-info'>Found " . count($leave_records) . " leave records for employee $employee_no</div>";
        
        // Display records found
        echo "<table border='1' style='margin: 20px 0;'>";
        echo "<tr><th>Special Order No.</th><th>Period</th><th colspan='2'>Total Number of Days</th><th>Balance</th></tr>";
        echo "<tr><th colspan='2'></th><th>Earned</th><th>Enjoyed</th><th></th></tr>";
        
        $total_earned = 0;
        $total_enjoyed = 0;
        
        // Show totals at the top
        foreach ($leave_records as $record) {
            $total_earned += $record['earned_leave'];
            $total_enjoyed += $record['enjoyed_leave'];
        }
        echo "<tr><td></td><td></td><td><strong>$total_earned</strong></td><td><strong>$total_enjoyed</strong></td><td></td></tr>";
        
        foreach ($leave_records as $record) {
            $balance = $record['earned_leave'] - $record['enjoyed_leave'];
            echo "<tr>";
            echo "<td>{$record['special_order_no']}</td>";
            echo "<td>{$record['period_service']}</td>";
            echo "<td>{$record['earned_leave']}</td>";
            echo "<td>{$record['enjoyed_leave']}</td>";
            echo "<td>$balance</td>";
            echo "</tr>";
        }
        
        $total_balance = $total_earned - $total_enjoyed;
        echo "<tr style='font-weight: bold;'>";
        echo "<td>TOTAL</td>";
        echo "<td></td>";
        echo "<td>$total_earned</td>";
        echo "<td>$total_enjoyed</td>";
        echo "<td>$total_balance</td>";
        echo "</tr>";
        echo "</table>";
        
        echo "<p><a href='report.php?id={$leave_records[0]['id']}&export=pdf' class='btn btn-primary'>Download PDF Test</a></p>";
        echo "<p><a href='report.php?id={$leave_records[0]['id']}' class='btn btn-secondary'>View Report</a></p>";
        
    } else {
        echo "<div class='alert alert-warning'>No test records found. Creating test data...</div>";
        createTestData($conn);
    }
    
} catch (Exception $e) {
    echo "<div class='alert alert-danger'>Error: " . $e->getMessage() . "</div>";
}

echo "<p><a href='index.php' class='btn btn-secondary'>Back to Main System</a></p>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PDF Generation Test</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .alert { padding: 15px; margin: 10px 0; border-radius: 4px; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .alert-warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .btn { padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 4px; display: inline-block; margin: 5px; }
        .btn:hover { background-color: #0056b3; }
        .btn-secondary { background-color: #6c757d; }
        .btn-secondary:hover { background-color: #545b62; }
        .btn-primary { background-color: #007bff; }
        .btn-primary:hover { background-color: #0056b3; }
        table { border-collapse: collapse; width: 100%; }
        th, td { padding: 8px; text-align: center; }
        th { background-color: #f8f9fa; }
    </style>
</head>
<body>
</body>
</html>
