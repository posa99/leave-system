<?php
include 'config.php';

echo "<h2>Advanced Duplicate Removal System</h2>";
echo "<style>
    .filter-section { background: #f8f9fa; padding: 15px; margin: 20px 0; border-radius: 5px; }
    .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; margin: 20px 0; }
    .stat-card { background: white; padding: 15px; border-radius: 5px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); text-align: center; }
    .stat-number { font-size: 24px; font-weight: bold; color: #007bff; }
    .duplicate-row { background: #fff3cd; }
    .keep-row { background: #d4edda; }
    .delete-row { background: #f8d7da; }
    table { width: 100%; border-collapse: collapse; margin: 15px 0; }
    th, td { padding: 8px; text-align: left; border: 1px solid #ddd; }
    th { background: #f0f0f0; }
    .btn { padding: 8px 16px; border: none; border-radius: 4px; cursor: pointer; text-decoration: none; display: inline-block; }
    .btn-primary { background: #007bff; color: white; }
    .btn-danger { background: #dc3545; color: white; }
    .btn-success { background: #28a745; color: white; }
    .btn-warning { background: #ffc107; color: black; }
    .btn-secondary { background: #6c757d; color: white; }
</style>";

// Handle form submissions
$action = $_GET['action'] ?? '';
$division_filter = $_GET['division'] ?? '';
$employee_filter = $_GET['employee'] ?? '';

// Step 1: Get all available divisions for filter
$divisions_query = "SELECT DISTINCT division FROM leave_forms WHERE division IS NOT NULL AND division != '' ORDER BY division";
$divisions_result = $conn->query($divisions_query);
$divisions = array();
while ($row = $divisions_result->fetch_assoc()) {
    $divisions[] = $row['division'];
}

// Filter section
echo "<div class='filter-section'>";
echo "<h3>🔍 Filter Options</h3>";
echo "<form method='GET' style='display: flex; gap: 15px; align-items: center; flex-wrap: wrap;'>";
echo "<input type='hidden' name='action' value='analyze'>";
echo "<select name='division' style='padding: 8px; border-radius: 4px; border: 1px solid #ddd;'>";
echo "<option value=''>All Divisions</option>";
foreach ($divisions as $div) {
    $selected = $division_filter == $div ? 'selected' : '';
    echo "<option value='" . htmlspecialchars($div) . "' $selected>" . htmlspecialchars($div) . "</option>";
}
echo "</select>";
echo "<input type='text' name='employee' placeholder='Employee No (optional)' value='" . htmlspecialchars($employee_filter) . "' style='padding: 8px; border-radius: 4px; border: 1px solid #ddd;'>";
echo "<button type='submit' class='btn btn-primary'>Analyze Duplicates</button>";
echo "<a href='remove-duplicates.php' class='btn btn-secondary'>Reset</a>";
echo "</form>";
echo "</div>";

// Build WHERE clause for filtering
$where_conditions = array();
$params = array();

if (!empty($division_filter)) {
    $where_conditions[] = "division = ?";
    $params[] = $division_filter;
}

if (!empty($employee_filter)) {
    $where_conditions[] = "employee_no LIKE ?";
    $params[] = $employee_filter . '%';
}

$where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';

// Step 2: Overall Statistics
echo "<h3>📊 Database Statistics</h3>";
$stats_query = "
    SELECT 
        COUNT(DISTINCT employee_no) as unique_employees,
        COUNT(*) as total_records,
        COUNT(*) - COUNT(DISTINCT employee_no) as duplicate_count,
        COUNT(DISTINCT division) as division_count,
        COUNT(DISTINCT CASE WHEN division IS NOT NULL AND division != '' THEN division END) as non_empty_divisions
    FROM leave_forms
    $where_clause
";

if (!empty($params)) {
    $stmt = $conn->prepare($stats_query);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $stats_result = $stmt->get_result();
    $stats = $stats_result->fetch_assoc();
    $stmt->close();
} else {
    $stats_result = $conn->query($stats_query);
    $stats = $stats_result->fetch_assoc();
}

echo "<div class='stats-grid'>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $stats['unique_employees'] . "</div>";
echo "<div>Unique Employees</div>";
echo "</div>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $stats['total_records'] . "</div>";
echo "<div>Total Records</div>";
echo "</div>";
echo "<div class='stat-card'>";
echo "<div class='stat-number' style='color: " . ($stats['duplicate_count'] > 0 ? '#dc3545' : '#28a745') . ";'>" . $stats['duplicate_count'] . "</div>";
echo "<div>Duplicate Records</div>";
echo "</div>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $stats['division_count'] . "</div>";
echo "<div>Total Divisions</div>";
echo "</div>";
echo "</div>";

// Step 3: Find duplicates by employee
$duplicates_query = "
    SELECT employee_no, name, school, division, COUNT(*) as duplicate_count,
           MAX(created_at) as latest_date, MIN(created_at) as earliest_date
    FROM leave_forms
    $where_clause
    GROUP BY employee_no, name, school, division
    HAVING COUNT(*) > 1
    ORDER BY division, employee_no
";

if (!empty($params)) {
    $stmt = $conn->prepare($duplicates_query);
    $stmt->bind_param(str_repeat('s', count($params)), ...$params);
    $stmt->execute();
    $duplicates_result = $stmt->get_result();
    $stmt->close();
} else {
    $duplicates_result = $conn->query($duplicates_query);
}

echo "<h3>🔍 Duplicate Employees Found</h3>";

if ($duplicates_result->num_rows == 0) {
    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<p style='color: #155724; margin: 0;'>✅ No duplicate employee records found" . (!empty($division_filter) ? " in division: " . htmlspecialchars($division_filter) : "") . "!</p>";
    echo "</div>";
} else {
    echo "<table>";
    echo "<tr style='background: #f0f0f0;'>";
    echo "<th>Employee No</th><th>Name</th><th>School</th><th>Division</th><th>Duplicate Count</th><th>Date Range</th><th>Action</th>";
    echo "</tr>";
    
    $total_duplicates_to_remove = 0;
    while ($row = $duplicates_result->fetch_assoc()) {
        $records_to_remove = $row['duplicate_count'] - 1;
        $total_duplicates_to_remove += $records_to_remove;
        
        echo "<tr class='duplicate-row'>";
        echo "<td>" . htmlspecialchars($row['employee_no']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['school']) . "</td>";
        echo "<td>" . htmlspecialchars($row['division']) . "</td>";
        echo "<td style='color: red; font-weight: bold;'>" . $row['duplicate_count'] . "</td>";
        echo "<td>" . $row['earliest_date'] . " → " . $row['latest_date'] . "</td>";
        echo "<td><a href='?action=view_details&employee=" . urlencode($row['employee_no']) . "&division=" . urlencode($row['division']) . "' class='btn btn-warning'>View Details</a></td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
    echo "<p><strong>📈 Summary:</strong> Found " . $duplicates_result->num_rows . " employees with duplicates, totaling " . $total_duplicates_to_remove . " records that can be safely removed.</p>";
    echo "</div>";
}

// Step 4: View detailed records for a specific employee
if ($action == 'view_details' && !empty($_GET['employee'])) {
    $employee_no = $_GET['employee'];
    $division = $_GET['division'] ?? '';
    
    echo "<h3>📋 Detailed Records for Employee: " . htmlspecialchars($employee_no) . "</h3>";
    
    $details_query = "
        SELECT id, employee_no, name, school, division, earned_leave, enjoyed_leave, 
               special_order_no, created_at, status,
               ROW_NUMBER() OVER (PARTITION BY employee_no ORDER BY created_at DESC) as row_num
        FROM leave_forms
        WHERE employee_no = ?
        " . (!empty($division) ? "AND division = ?" : "") . "
        ORDER BY created_at DESC
    ";
    
    $stmt = $conn->prepare($details_query);
    if (!empty($division)) {
        $stmt->bind_param('ss', $employee_no, $division);
    } else {
        $stmt->bind_param('s', $employee_no);
    }
    $stmt->execute();
    $details_result = $stmt->get_result();
    $stmt->close();
    
    if ($details_result->num_rows > 0) {
        $to_delete = array();
        echo "<table>";
        echo "<tr style='background: #f0f0f0;'>";
        echo "<th>ID</th><th>Employee No</th><th>Name</th><th>School</th><th>Division</th>";
        echo "<th>Earned</th><th>Enjoyed</th><th>Special Order</th><th>Status</th><th>Created At</th><th>Action</th>";
        echo "</tr>";
        
        while ($row = $details_result->fetch_assoc()) {
            $row_class = $row['row_num'] == 1 ? 'keep-row' : 'delete-row';
            $action = $row['row_num'] == 1 ? '✅ KEEP (Newest)' : '🗑️ DELETE';
            
            echo "<tr class='$row_class'>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['employee_no']) . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['school']) . "</td>";
            echo "<td>" . htmlspecialchars($row['division']) . "</td>";
            echo "<td>" . $row['earned_leave'] . "</td>";
            echo "<td>" . $row['enjoyed_leave'] . "</td>";
            echo "<td>" . htmlspecialchars($row['special_order_no']) . "</td>";
            echo "<td>" . htmlspecialchars($row['status']) . "</td>";
            echo "<td>" . $row['created_at'] . "</td>";
            echo "<td><strong>$action</strong></td>";
            echo "</tr>";
            
            if ($row['row_num'] > 1) {
                $to_delete[] = $row['id'];
            }
        }
        echo "</table>";
        
        echo "<div style='margin: 20px 0;'>";
        echo "<a href='?action=bulk_remove&employee=" . urlencode($employee_no) . "&division=" . urlencode($division) . "' class='btn btn-danger' onclick='return confirm(\"Are you sure you want to delete " . count($to_delete) . " duplicate records for this employee?\")'>🗑️ Remove " . count($to_delete) . " Duplicates</a>";
        echo "<a href='remove-duplicates.php' class='btn btn-secondary' style='margin-left: 10px;'>← Back</a>";
        echo "</div>";
    }
}

// Step 5: Bulk removal for specific employee
if ($action == 'bulk_remove' && !empty($_GET['employee'])) {
    $employee_no = $_GET['employee'];
    $division = $_GET['division'] ?? '';
    
    echo "<h3>🗑️ Removing Duplicates for Employee: " . htmlspecialchars($employee_no) . "</h3>";
    
    // Get IDs to delete (keep only the newest)
    $delete_query = "
        SELECT id FROM leave_forms
        WHERE employee_no = ?
        " . (!empty($division) ? "AND division = ?" : "") . "
        ORDER BY created_at DESC
        LIMIT 1, 999999
    ";
    
    $stmt = $conn->prepare($delete_query);
    if (!empty($division)) {
        $stmt->bind_param('ss', $employee_no, $division);
    } else {
        $stmt->bind_param('s', $employee_no);
    }
    $stmt->execute();
    $delete_result = $stmt->get_result();
    $stmt->close();
    
    $to_delete = array();
    while ($row = $delete_result->fetch_assoc()) {
        $to_delete[] = $row['id'];
    }
    
    if (!empty($to_delete)) {
        $conn->begin_transaction();
        $deleted_count = 0;
        $errors = array();
        
        try {
            foreach ($to_delete as $id) {
                // Delete period services first
                $delete_periods = "DELETE FROM period_services WHERE leave_form_id = ?";
                $stmt = $conn->prepare($delete_periods);
                $stmt->bind_param('i', $id);
                if (!$stmt->execute()) {
                    $errors[] = "Error deleting periods for ID $id: " . $stmt->error;
                }
                $stmt->close();
                
                // Delete leave form
                $delete_form = "DELETE FROM leave_forms WHERE id = ?";
                $stmt = $conn->prepare($delete_form);
                $stmt->bind_param('i', $id);
                if (!$stmt->execute()) {
                    $errors[] = "Error deleting leave form ID $id: " . $stmt->error;
                } else {
                    $deleted_count++;
                }
                $stmt->close();
            }
            
            if (empty($errors)) {
                $conn->commit();
                echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                echo "<p style='color: #155724;'><strong>✅ Success!</strong> Deleted $deleted_count duplicate records for employee " . htmlspecialchars($employee_no) . ".</p>";
                echo "</div>";
            } else {
                $conn->rollback();
                echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                echo "<p style='color: #721c24;'><strong>❌ Errors occurred:</strong></p>";
                foreach ($errors as $error) {
                    echo "<p style='color: #721c24;'>- $error</p>";
                }
                echo "</div>";
            }
        } catch (Exception $e) {
            $conn->rollback();
            echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
            echo "<p style='color: #721c24;'><strong>❌ Transaction failed: " . $e->getMessage() . "</strong></p>";
            echo "</div>";
        }
    }
    
    echo "<p><a href='remove-duplicates.php' class='btn btn-primary'>← Back to Duplicate Analysis</a></p>";
}

// Step 6: Global duplicate removal option
if ($action == 'global_remove') {
    echo "<h3>🌍 Global Duplicate Removal</h3>";
    
    // Get all duplicate records to delete
    $global_delete_query = "
        SELECT id FROM leave_forms
        WHERE id NOT IN (
            SELECT MIN(id) FROM leave_forms GROUP BY employee_no
        )
        " . (!empty($where_clause) ? "AND ($where_clause)" : "") . "
    ";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($global_delete_query);
        $stmt->bind_param(str_repeat('s', count($params)), ...$params);
        $stmt->execute();
        $global_result = $stmt->get_result();
        $stmt->close();
    } else {
        $global_result = $conn->query($global_delete_query);
    }
    
    $all_to_delete = array();
    while ($row = $global_result->fetch_assoc()) {
        $all_to_delete[] = $row['id'];
    }
    
    if (!empty($all_to_delete)) {
        echo "<div style='background: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<p style='color: #856404;'><strong>⚠️ Warning:</strong> About to delete " . count($all_to_delete) . " duplicate records globally.</p>";
        echo "<p>This will keep only the oldest record for each employee and remove all newer duplicates.</p>";
        echo "</div>";
        
        if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
            $conn->begin_transaction();
            $global_deleted = 0;
            $global_errors = array();
            
            try {
                foreach ($all_to_delete as $id) {
                    // Delete period services first
                    $delete_periods = "DELETE FROM period_services WHERE leave_form_id = ?";
                    $stmt = $conn->prepare($delete_periods);
                    $stmt->bind_param('i', $id);
                    if (!$stmt->execute()) {
                        $global_errors[] = "Error deleting periods for ID $id";
                    }
                    $stmt->close();
                    
                    // Delete leave form
                    $delete_form = "DELETE FROM leave_forms WHERE id = ?";
                    $stmt = $conn->prepare($delete_form);
                    $stmt->bind_param('i', $id);
                    if (!$stmt->execute()) {
                        $global_errors[] = "Error deleting leave form ID $id";
                    } else {
                        $global_deleted++;
                    }
                    $stmt->close();
                }
                
                if (empty($global_errors)) {
                    $conn->commit();
                    echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                    echo "<p style='color: #155724;'><strong>✅ Global Success!</strong> Deleted $global_deleted duplicate records.</p>";
                    echo "</div>";
                } else {
                    $conn->rollback();
                    echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                    echo "<p style='color: #721c24;'><strong>❌ Global Errors:</strong></p>";
                    foreach ($global_errors as $error) {
                        echo "<p style='color: #721c24;'>- $error</p>";
                    }
                    echo "</div>";
                }
            } catch (Exception $e) {
                $conn->rollback();
                echo "<div style='background: #f8d7da; border: 1px solid #f5c6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
                echo "<p style='color: #721c24;'><strong>❌ Global Transaction failed: " . $e->getMessage() . "</strong></p>";
                echo "</div>";
            }
        } else {
            echo "<a href='?action=global_remove&confirm=yes" . (!empty($division_filter) ? "&division=" . urlencode($division_filter) : "") . (!empty($employee_filter) ? "&employee=" . urlencode($employee_filter) : "") . "' class='btn btn-danger' style='margin-right: 10px;'>🗑️ Confirm Global Deletion</a>";
            echo "<a href='remove-duplicates.php' class='btn btn-secondary'>Cancel</a>";
        }
    } else {
        echo "<div style='background: #d4edda; border: 1px solid #c3e6cb; padding: 15px; border-radius: 5px; margin: 20px 0;'>";
        echo "<p style='color: #155724;'>✅ No duplicates found to remove globally.</p>";
        echo "</div>";
    }
}

// Show global removal option if duplicates exist
if ($duplicates_result->num_rows > 0 && $action != 'view_details' && $action != 'bulk_remove') {
    echo "<div style='text-align: center; margin: 30px 0;'>";
    echo "<h3>🌍 Bulk Actions</h3>";
    echo "<a href='?action=global_remove" . (!empty($division_filter) ? "&division=" . urlencode($division_filter) : "") . (!empty($employee_filter) ? "&employee=" . urlencode($employee_filter) : "") . "' class='btn btn-danger' style='font-size: 16px; padding: 12px 24px;'>🗑️ Remove All Duplicates</a>";
    echo "</div>";
}

echo "<hr style='margin: 40px 0;'>";
echo "<p><a href='index.php' class='btn btn-primary'>← Back to Main Page</a></p>";

$conn->close();
?>
