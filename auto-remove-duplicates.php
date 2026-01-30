<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Advanced Record Management System</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; margin: 0; padding: 20px; background: linear-gradient(135deg, #1e3c72 0%, #2a5298 50%, #7e57c2 100%); min-height: 100vh; }
        .container { max-width: 1200px; margin: 0 auto; background: rgba(255, 255, 255, 0.95); border-radius: 16px; box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3), 0 0 0 1px rgba(255, 255, 255, 0.1); overflow: hidden; backdrop-filter: blur(10px); }
        .header { background: linear-gradient(135deg, #1a237e 0%, #283593 50%, #3949ab 100%); color: white; padding: 40px; text-align: center; position: relative; overflow: hidden; }
        .header::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 100%); }
        .header h1 { margin: 0; font-size: 2.8em; font-weight: 300; position: relative; z-index: 1; text-shadow: 0 2px 4px rgba(0,0,0,0.3); }
        .header p { margin: 10px 0 0 0; opacity: 0.9; font-size: 1.1em; position: relative; z-index: 1; }
        .tabs { display: flex; background: rgba(30, 41, 59, 0.9); border-bottom: 3px solid rgba(99, 102, 241, 0.5); }
        .tab { flex: 1; padding: 20px 24px; background: transparent; border: none; cursor: pointer; font-size: 16px; font-weight: 500; color: #cbd5e0; transition: all 0.3s ease; border-bottom: 3px solid transparent; position: relative; }
        .tab:hover { background: rgba(99, 102, 241, 0.2); color: #e2e8f0; }
        .tab.active { background: rgba(255, 255, 255, 0.95); color: #4c51bf; border-bottom-color: #667eea; box-shadow: 0 -2px 10px rgba(99, 102, 241, 0.2); }
        .tab-content { padding: 40px; display: none; background: rgba(255, 255, 255, 0.5); }
        .tab-content.active { display: block; }
        .card { background: rgba(255, 255, 255, 0.9); border-radius: 12px; padding: 30px; margin-bottom: 25px; border: 1px solid rgba(99, 102, 241, 0.2); box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1), 0 0 0 1px rgba(255, 255, 255, 0.2); backdrop-filter: blur(5px); }
        .card-header { display: flex; align-items: center; margin-bottom: 25px; }
        .card-icon { font-size: 28px; margin-right: 15px; width: 40px; height: 40px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; }
        .card h3 { margin: 0; color: #2d3748; font-size: 1.5em; font-weight: 600; }
        .card h4 { margin: 0; color: #4a5568; font-size: 1.3em; font-weight: 500; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px; margin: 25px 0; }
        .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; border-radius: 16px; text-align: center; box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4), 0 0 0 1px rgba(255, 255, 255, 0.1); position: relative; overflow: hidden; }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: linear-gradient(45deg, rgba(255,255,255,0.1) 0%, transparent 100%); }
        .stat-number { font-size: 2.8em; font-weight: bold; margin-bottom: 8px; position: relative; z-index: 1; text-shadow: 0 2px 4px rgba(0,0,0,0.2); }
        .stat-label { opacity: 0.95; font-size: 0.95em; position: relative; z-index: 1; }
        .search-box { background: rgba(255, 255, 255, 0.8); padding: 30px; border-radius: 16px; margin-bottom: 30px; border: 1px solid rgba(99, 102, 241, 0.2); backdrop-filter: blur(5px); }
        .search-form { display: grid; grid-template-columns: 2fr 1fr auto auto; gap: 20px; align-items: center; }
        .form-control { padding: 14px 18px; border: 2px solid rgba(99, 102, 241, 0.3); border-radius: 10px; font-size: 14px; transition: all 0.3s ease; background: rgba(255, 255, 255, 0.9); }
        .form-control:focus { outline: none; border-color: #667eea; box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.2), 0 2px 8px rgba(0, 0, 0, 0.1); background: white; }
        .btn { padding: 14px 28px; border: none; border-radius: 10px; cursor: pointer; text-decoration: none; display: inline-block; font-weight: 600; font-size: 14px; transition: all 0.3s ease; border: 2px solid transparent; position: relative; overflow: hidden; }
        .btn::before { content: ''; position: absolute; top: 0; left: -100%; width: 100%; height: 100%; background: linear-gradient(90deg, transparent, rgba(255,255,255,0.2), transparent); transition: left 0.5s; }
        .btn:hover::before { left: 100%; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3); }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4); }
        .btn-danger { background: linear-gradient(135deg, #e53e3e 0%, #c53030 100%); color: white; box-shadow: 0 4px 15px rgba(229, 62, 62, 0.3); }
        .btn-danger:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(229, 62, 62, 0.4); }
        .btn-secondary { background: linear-gradient(135deg, #4a5568 0%, #2d3748 100%); color: white; }
        .btn-secondary:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(74, 85, 104, 0.3); }
        .table-responsive { overflow-x: auto; border-radius: 12px; box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1); background: rgba(255, 255, 255, 0.9); }
        table { width: 100%; border-collapse: collapse; background: transparent; }
        th { background: linear-gradient(135deg, #4c51bf 0%, #667eea 100%); color: white; padding: 18px 15px; text-align: left; font-weight: 600; border-bottom: 2px solid rgba(99, 102, 241, 0.3); text-shadow: 0 1px 2px rgba(0,0,0,0.2); }
        td { padding: 18px 15px; border-bottom: 1px solid rgba(99, 102, 241, 0.1); color: #2d3748; }
        tr:hover { background: rgba(99, 102, 241, 0.05); }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; }
        .badge-success { background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); color: white; }
        .badge-warning { background: linear-gradient(135deg, #ed8936 0%, #dd6b20 100%); color: white; }
        .badge-danger { background: linear-gradient(135deg, #f56565 0%, #e53e3e 100%); color: white; }
        .badge-info { background: linear-gradient(135deg, #4299e1 0%, #3182ce 100%); color: white; }
        .alert { padding: 20px 25px; border-radius: 12px; margin-bottom: 25px; border-left: 4px solid; position: relative; backdrop-filter: blur(5px); }
        .alert-success { background: linear-gradient(135deg, rgba(72, 187, 120, 0.1) 0%, rgba(56, 161, 105, 0.1) 100%); border-color: #48bb78; color: #22543d; }
        .alert-warning { background: linear-gradient(135deg, rgba(237, 137, 54, 0.1) 0%, rgba(221, 107, 32, 0.1) 100%); border-color: #ed8936; color: #744210; }
        .alert-danger { background: linear-gradient(135deg, rgba(245, 101, 101, 0.1) 0%, rgba(229, 62, 62, 0.1) 100%); border-color: #f56565; color: #742a2a; }
        .alert-info { background: linear-gradient(135deg, rgba(66, 153, 225, 0.1) 0%, rgba(49, 130, 206, 0.1) 100%); border-color: #4299e1; color: #2c5282; }
        .text-center { text-align: center; }
        .mt-20 { margin-top: 20px; }
        .mb-20 { margin-bottom: 20px; }
        .icon { margin-right: 8px; }
        .progress-bar { background: rgba(226, 232, 240, 0.8); border-radius: 12px; overflow: hidden; height: 24px; margin: 20px 0; box-shadow: inset 0 2px 4px rgba(0,0,0,0.1); }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.7); backdrop-filter: blur(5px); }
        .modal-content { background: linear-gradient(135deg, #ffffff 0%, #f7fafc 100%); margin: 10% auto; padding: 40px; border-radius: 16px; width: 500px; max-width: 90%; box-shadow: 0 20px 40px rgba(0,0,0,0.3), 0 0 0 1px rgba(255, 255, 255, 0.1); text-align: center; }
        .modal-icon { font-size: 56px; margin-bottom: 25px; }
        .modal h2 { margin: 0 0 20px 0; color: #2d3748; font-weight: 600; }
        .modal p { margin: 0 0 25px 0; color: #4a5568; line-height: 1.6; }
        .modal-close { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 14px 35px; border-radius: 10px; cursor: pointer; font-weight: 600; }
        .modal-close:hover { transform: translateY(-2px); box-shadow: 0 6px 20px rgba(102, 126, 234, 0.4); }
    </style>
    <script>
        function showModal(message, type = 'success') {
            const modal = document.createElement('div');
            modal.className = 'modal';
            modal.style.display = 'block';
            
            const icon = type === 'success' ? 'Success' : 'Error';
            const title = type === 'success' ? 'Record Deleted Successfully!' : 'Deletion Failed';
            
            modal.innerHTML = `
                <div class='modal-content'>
                    <div class='modal-icon'>${icon}</div>
                    <h2>${title}</h2>
                    <p>${message}</p>
                    <button class='modal-close' onclick='this.closest(".modal").remove()'>OK</button>
                </div>
            `;
            
            document.body.appendChild(modal);
            
            // Auto-close after 5 seconds
            setTimeout(() => {
                if (modal.parentNode) {
                    modal.remove();
                }
            }, 5000);
        }
        
        // Check for deletion message in URL parameters
        function checkDeletionMessage() {
            const urlParams = new URLSearchParams(window.location.search);
            const deleted = urlParams.get('deleted');
            const error = urlParams.get('error');
            const details = urlParams.get('details');
            
            if (deleted) {
                showModal(`Record ID: ${deleted}${details ? '<br><br><strong>Details:</strong><br>' + details.replace(/\|/g, '<br>') : ''}`, 'success');
                
                // Refresh the records list after showing the popup
                setTimeout(() => {
                    refreshRecordsList();
                }, 1000);
                
                // Clean URL
                const cleanUrl = window.location.pathname + window.location.search.replace(/[?&]deleted=[^&]*/, '').replace(/[?&]details=[^&]*/, '').replace(/^&/, '?');
                window.history.replaceState({}, '', cleanUrl);
            } else if (error) {
                showModal(`Error: ${error}${details ? '<br><br><strong>Details:</strong><br>' + details.replace(/\|/g, '<br>') : ''}`, 'error');
                
                // Clean URL
                const cleanUrl = window.location.pathname + window.location.search.replace(/[?&]error=[^&]*/, '').replace(/[?&]details=[^&]*/, '').replace(/^&/, '?');
                window.history.replaceState({}, '', cleanUrl);
            }
        }
        
        // Function to refresh the records list
        function refreshRecordsList() {
            // Get current search and filter values
            const searchValue = document.querySelector('input[name="search"]')?.value || '';
            const divisionValue = document.querySelector('select[name="division_filter"]')?.value || '';
            
            // Build URL with current search parameters
            const params = new URLSearchParams({
                'tab': 'delete',
                'refresh': Date.now() // Add timestamp to prevent caching
            });
            
            if (searchValue) params.set('search', searchValue);
            if (divisionValue) params.set('division_filter', divisionValue);
            
            // Fetch updated records
            fetch(`${window.location.pathname}?${params.toString()}`)
                .then(response => response.text())
                .then(html => {
                    // Create a temporary element to parse the HTML
                    const temp = document.createElement('div');
                    temp.innerHTML = html;
                    
                    // Find the records table in the response
                    const newTable = temp.querySelector('.table-responsive');
                    const currentTable = document.querySelector('.table-responsive');
                    
                    if (newTable && currentTable) {
                        // Replace the current table with the updated one
                        currentTable.innerHTML = newTable.innerHTML;
                        
                        // Update the record count
                        const newCount = temp.querySelector('p strong');
                        const currentCount = document.querySelector('p strong');
                        if (newCount && currentCount) {
                            currentCount.textContent = newCount.textContent;
                        }
                        
                        // Update the total records stat
                        const newStat = temp.querySelector('.stat-number');
                        const currentStat = document.querySelector('.stat-number');
                        if (newStat && currentStat) {
                            currentStat.textContent = newStat.textContent;
                        }
                        
                        // Add a subtle animation to show the update
                        currentTable.style.opacity = '0.5';
                        setTimeout(() => {
                            currentTable.style.opacity = '1';
                        }, 100);
                    }
                })
                .catch(error => {
                    console.error('Error refreshing records:', error);
                });
        }
        
        // Run check when page loads
        window.addEventListener('load', checkDeletionMessage);
    </script>
</head>
<body>
<?php
include 'config.php';

echo "<div class='container'>";
echo "<div class='header'>";
echo "<h1>Record Management System</h1>";
echo "<p>Manage and delete leave records efficiently</p>";
echo "</div>";

// Tab system
$active_tab = $_GET['tab'] ?? 'delete';

echo "<div class='tabs'>";
echo "<div class='tab " . ($active_tab == 'duplicates' ? 'active' : '') . "' onclick='window.location=\"?tab=duplicates\"'>Remove Duplicates</div>";
echo "<div class='tab " . ($active_tab == 'delete' ? 'active' : '') . "' onclick='window.location=\"?tab=delete\"'>Delete Records</div>";
echo "</div>";

// Tab 1: Duplicate Removal
echo "<div class='tab-content " . ($active_tab == 'duplicates' ? 'active' : '') . "'>";

echo "<div class='card'>";
echo "<div class='card-header'>";
echo "<div class='card-icon'></div>";
echo "<h3>Remove Duplicate Records</h3>";
echo "</div>";

// Step 1: Get current statistics
echo "<div class='card-header'>";
echo "<div class='card-icon'></div>";
echo "<h4>Current Database Status</h4>";
echo "</div>";

$current_stats_query = "
    SELECT 
        COUNT(DISTINCT employee_no) as unique_employees,
        COUNT(*) as total_records,
        COUNT(*) - COUNT(DISTINCT employee_no) as duplicate_count,
        COUNT(DISTINCT division) as division_count
    FROM leave_forms
";

$current_result = $conn->query($current_stats_query);
$current_stats = $current_result->fetch_assoc();

echo "<div class='stats-grid'>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $current_stats['unique_employees'] . "</div>";
echo "<div class='stat-label'>Unique Employees</div>";
echo "</div>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $current_stats['total_records'] . "</div>";
echo "<div class='stat-label'>Total Records</div>";
echo "</div>";
echo "<div class='stat-card' style='background: " . ($current_stats['duplicate_count'] > 0 ? 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)' : 'linear-gradient(135deg, #28a745 0%, #20c997 100%)') . ";'>";
echo "<div class='stat-number'>" . $current_stats['duplicate_count'] . "</div>";
echo "<div class='stat-label'>Duplicate Records</div>";
echo "</div>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $current_stats['division_count'] . "</div>";
echo "<div class='stat-label'>Total Divisions</div>";
echo "</div>";
echo "</div>";

if ($current_stats['duplicate_count'] == 0) {
    echo "<div class='alert alert-success'>";
    echo "<strong>No Duplicates Found!</strong> Your database is clean with no duplicate records.";
    echo "</div>";
} else {
    // Step 2: Show duplicates before removal
    echo "<div class='card-header'>";
    echo "<div class='card-icon'></div>";
    echo "<h4>Duplicates to be Removed</h4>";
    echo "</div>";
    
    $duplicates_query = "
        SELECT employee_no, name, school, division, COUNT(*) as duplicate_count,
               MAX(created_at) as latest_date, MIN(created_at) as earliest_date
        FROM leave_forms
        GROUP BY employee_no, name, school, division
        HAVING COUNT(*) > 1
        ORDER BY division, employee_no
    ";
    
    $duplicates_result = $conn->query($duplicates_query);
    
    echo "<div class='table-responsive'>";
    echo "<table>";
    echo "<tr><th>Employee No</th><th>Name</th><th>School</th><th>Division</th><th>Duplicates</th><th>Date Range</th></tr>";
    
    $total_to_remove = 0;
    while ($row = $duplicates_result->fetch_assoc()) {
        $remove_count = $row['duplicate_count'] - 1;
        $total_to_remove += $remove_count;
        
        echo "<tr style='background: #fff3cd;'>";
        echo "<td>" . htmlspecialchars($row['employee_no']) . "</td>";
        echo "<td>" . htmlspecialchars($row['name']) . "</td>";
        echo "<td>" . htmlspecialchars($row['school']) . "</td>";
        echo "<td>" . htmlspecialchars($row['division']) . "</td>";
        echo "<td><strong>" . $row['duplicate_count'] . "</strong> → <span style='color: red;'>" . $remove_count . " to remove</span></td>";
        echo "<td>" . $row['earliest_date'] . " → " . $row['latest_date'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
    echo "</div>";
    
    echo "<div class='alert alert-warning'>";
    echo "<strong>Summary:</strong> Found " . $duplicates_result->num_rows . " employees with duplicates, totaling <strong>" . $total_to_remove . "</strong> records that will be removed.";
    echo "</div>";
    
    // Step 3: Perform automatic removal if confirmed
    if (isset($_GET['confirm']) && $_GET['confirm'] == 'yes') {
        echo "<div class='card-header'>";
        echo "<div class='card-icon'></div>";
        echo "<h4>Removing All Duplicates...</h4>";
        echo "</div>";
        
        echo "<div class='card'>";
        echo "<div class='card-header'>";
        echo "<div class='card-icon'></div>";
        echo "<h5>Progress</h5>";
        echo "</div>";
        echo "<div class='progress-bar' style='background: #e9ecef; border-radius: 10px; overflow: hidden; height: 20px; margin: 20px 0;'>";
        echo "<div id='progress-fill' style='height: 100%; background: linear-gradient(90deg, #28a745, #20c997); transition: width 0.3s ease; width: 0%;'></div>";
        echo "</div>";
        echo "<p id='progress-text'>Starting...</p>";
        echo "</div>";
        
        echo "<div class='card'>";
        echo "<div class='card-header'>";
        echo "<div class='card-icon'></div>";
        echo "<h5>Processing Log</h5>";
        echo "</div>";
        echo "<div id='log-container' style='background: #f8f9fa; border: 1px solid #dee2e6; border-radius: 8px; padding: 15px; max-height: 300px; overflow-y: auto; font-family: monospace; font-size: 12px;'>";
        echo "<strong>Processing started...</strong><br>";
        echo "</div>";
        echo "</div>";
        
        // Get all records to delete (keep only the newest for each employee)
        $delete_query = "
            SELECT id, employee_no, name, division FROM leave_forms
            WHERE id NOT IN (
                SELECT MAX(id) FROM leave_forms GROUP BY employee_no
            )
            ORDER BY division, employee_no
        ";
        
        $delete_result = $conn->query($delete_query);
        $records_to_delete = array();
        
        while ($row = $delete_result->fetch_assoc()) {
            $records_to_delete[] = $row;
        }
        
        if (!empty($records_to_delete)) {
            $conn->begin_transaction();
            $deleted_count = 0;
            $errors = array();
            $total_records = count($records_to_delete);
            
            foreach ($records_to_delete as $index => $record) {
                $id = $record['id'];
                $employee_no = $record['employee_no'];
                $name = $record['name'];
                $division = $record['division'];
                
                // Update progress
                $percent = round(($index / $total_records) * 100);
                echo "<script>
                    document.getElementById('progress-fill').style.width = '{$percent}%';
                    document.getElementById('progress-text').textContent = 'Processing records... ({$index}/{$total_records})';
                </script>";
                ob_flush();
                flush();
                
                // Delete period services first
                $delete_periods = "DELETE FROM period_services WHERE leave_form_id = ?";
                $stmt = $conn->prepare($delete_periods);
                $stmt->bind_param('i', $id);
                if (!$stmt->execute()) {
                    $errors[] = "Error deleting periods for ID $id (Employee: $employee_no): " . $stmt->error;
                    echo "<script>
                        var logContainer = document.getElementById('log-container');
                        logContainer.innerHTML += '<span style=\"color: red;\">[' + new Date().toLocaleTimeString() + '] ❌ Error deleting periods for ID $id (Employee: $employee_no): " . $stmt->error . "</span><br>';
                        logContainer.scrollTop = logContainer.scrollHeight;
                    </script>";
                } else {
                    $periods_deleted = $stmt->affected_rows;
                    echo "<script>
                        var logContainer = document.getElementById('log-container');
                        logContainer.innerHTML += '<span style=\"color: green;\">[' + new Date().toLocaleTimeString() + '] ✓ Deleted $periods_deleted period services for ID $id (Employee: $employee_no)</span><br>';
                        logContainer.scrollTop = logContainer.scrollHeight;
                    </script>";
                }
                $stmt->close();
                
                // Delete leave form
                $delete_form = "DELETE FROM leave_forms WHERE id = ?";
                $stmt = $conn->prepare($delete_form);
                $stmt->bind_param('i', $id);
                if (!$stmt->execute()) {
                    $errors[] = "Error deleting leave form ID $id (Employee: $employee_no): " . $stmt->error;
                    echo "<script>
                        var logContainer = document.getElementById('log-container');
                        logContainer.innerHTML += '<span style=\"color: red;\">[' + new Date().toLocaleTimeString() + '] ❌ Error deleting leave form ID $id (Employee: $employee_no): " . $stmt->error . "</span><br>';
                        logContainer.scrollTop = logContainer.scrollHeight;
                    </script>";
                } else {
                    $deleted_count++;
                    echo "<script>
                        var logContainer = document.getElementById('log-container');
                        logContainer.innerHTML += '<span style=\"color: green;\">[' + new Date().toLocaleTimeString() + '] ✓ Deleted duplicate record ID $id (Employee: $employee_no, Name: $name, Division: $division)</span><br>';
                        logContainer.scrollTop = logContainer.scrollHeight;
                    </script>";
                }
                $stmt->close();
                
                // Small delay to show progress
                usleep(10000); // 10ms delay
            }
            
            // Complete the transaction
            if (empty($errors)) {
                $conn->commit();
                echo "<script>
                    document.getElementById('progress-fill').style.width = '100%';
                    document.getElementById('progress-text').textContent = 'Completed! Deleted $deleted_count duplicate records.';
                    var logContainer = document.getElementById('log-container');
                    logContainer.innerHTML += '<span style=\"color: green; font-weight: bold;\">[' + new Date().toLocaleTimeString() + '] ✅ Transaction committed successfully!</span><br>';
                    logContainer.innerHTML += '<span style=\"color: green; font-weight: bold;\">[' + new Date().toLocaleTimeString() + '] 🎉 Successfully deleted $deleted_count duplicate records!</span><br>';
                    logContainer.scrollTop = logContainer.scrollHeight;
                </script>";
            } else {
                $conn->rollback();
                echo "<script>
                    document.getElementById('progress-text').textContent = 'Failed! Errors encountered.';
                    var logContainer = document.getElementById('log-container');
                    logContainer.innerHTML += '<span style=\"color: red; font-weight: bold;\">[' + new Date().toLocaleTimeString() + '] ❌ Transaction rolled back due to errors!</span><br>';
                    logContainer.innerHTML += '<span style=\"color: red; font-weight: bold;\">[' + new Date().toLocaleTimeString() + '] ❌ Errors encountered: " . count($errors) . "</span><br>';
                    logContainer.scrollTop = logContainer.scrollHeight;
                </script>";
            }
            
            // Show final statistics
            echo "<div class='card-header'>";
            echo "<div class='card-icon'>📊</div>";
            echo "<h4>Final Database Status</h4>";
            echo "</div>";
            
            $final_stats_query = "
                SELECT 
                    COUNT(DISTINCT employee_no) as unique_employees,
                    COUNT(*) as total_records,
                    COUNT(*) - COUNT(DISTINCT employee_no) as duplicate_count
                FROM leave_forms
            ";
            
            $final_result = $conn->query($final_stats_query);
            $final_stats = $final_result->fetch_assoc();
            
            echo "<div class='stats-grid'>";
            echo "<div class='stat-card'>";
            echo "<div class='stat-number' style='color: #28a745;'>" . $final_stats['unique_employees'] . "</div>";
            echo "<div class='stat-label'>Unique Employees</div>";
            echo "</div>";
            echo "<div class='stat-card'>";
            echo "<div class='stat-number'>" . $final_stats['total_records'] . "</div>";
            echo "<div class='stat-label'>Total Records</div>";
            echo "</div>";
            echo "<div class='stat-card' style='background: " . ($final_stats['duplicate_count'] > 0 ? 'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)' : 'linear-gradient(135deg, #28a745 0%, #20c997 100%)') . ";'>";
            echo "<div class='stat-number'>" . $final_stats['duplicate_count'] . "</div>";
            echo "<div class='stat-label'>Remaining Duplicates</div>";
            echo "</div>";
            echo "<div class='stat-card' style='background: linear-gradient(135deg, #28a745 0%, #20c997 100%);'>";
            echo "<div class='stat-number'>" . $deleted_count . "</div>";
            echo "<div class='stat-label'>Records Deleted</div>";
            echo "</div>";
            echo "</div>";
            
            if ($final_stats['duplicate_count'] == 0) {
                echo "<div class='alert alert-success'>";
                echo "<strong><span class='icon'>🎉</span>Success!</strong> All duplicates have been successfully removed! Your database is now clean.";
                echo "</div>";
            } else {
                echo "<div class='alert alert-warning'>";
                echo "<strong><span class='icon'>⚠️</span>Warning:</strong> " . $final_stats['duplicate_count'] . " duplicates still remain. This may be due to different employee details for the same employee number.";
                echo "</div>";
            }
            
        } else {
            echo "<div class='alert alert-success'>";
            echo "<strong><span class='icon'>✅</span>No duplicates found to remove!</strong>";
            echo "</div>";
        }
        
    } else {
        // Show confirmation dialog
        echo "<div class='alert alert-warning'>";
        echo "<h4><span class='icon'>⚠️</span>Important Confirmation Required</h4>";
        echo "<p>You are about to permanently delete <strong>" . $total_to_remove . "</strong> duplicate records.</p>";
        echo "<p><strong>This action will:</strong></p>";
        echo "<ul>";
        echo "<li>Keep only the newest record for each employee</li>";
        echo "<li>Delete all older duplicate records</li>";
        echo "<li>Remove associated period services</li>";
        echo "<li>Cannot be undone</li>";
        echo "</ul>";
        echo "<p><strong>Are you absolutely sure you want to continue?</strong></p>";
        echo "</div>";
        
        echo "<div class='text-center'>";
        echo "<a href='?confirm=yes' class='btn btn-danger' style='font-size: 18px; padding: 15px 30px; margin-right: 15px;'><span class='icon'>🗑️</span>Yes, Remove All Duplicates</a>";
        echo "<a href='index.php' class='btn btn-primary' style='font-size: 18px; padding: 15px 30px;'><span class='icon'>❌</span>Cancel</a>";
        echo "</div>";
    }
}

echo "</div>";
echo "</div>";

// Tab 2: Record Deletion (existing code)
echo "<div class='tab-content " . ($active_tab == 'delete' ? 'active' : '') . "'>";

echo "<div class='card-header'>";
echo "<div class='card-icon'></div>";
echo "<h3>Delete Specific Records</h3>";
echo "</div>";

// Show database statistics first
$total_query = "SELECT COUNT(*) as total_records FROM leave_forms";
$total_result = $conn->query($total_query);
$total_count = $total_result->fetch_assoc()['total_records'];

echo "<div class='stats-grid'>";
echo "<div class='stat-card'>";
echo "<div class='stat-number'>" . $total_count . "</div>";
echo "<div class='stat-label'>Total Records</div>";
echo "</div>";
echo "</div>";

// Handle search and deletion
$search_term = $_GET['search'] ?? '';
$division_filter = $_GET['division_filter'] ?? '';
$delete_id = $_GET['delete_id'] ?? '';

// Get all divisions for filter
$divisions_query = "SELECT DISTINCT division FROM leave_forms WHERE division IS NOT NULL AND division != '' ORDER BY division";
$divisions_result = $conn->query($divisions_query);
$divisions = array();
while ($row = $divisions_result->fetch_assoc()) {
    $divisions[] = $row['division'];
}

// Search box
echo "<div class='search-box'>";
echo "<form method='GET' class='search-form'>";
echo "<input type='hidden' name='tab' value='delete'>";
echo "<input type='text' name='search' class='form-control' placeholder='Search by Employee No, Name, or Special Order...' value='" . htmlspecialchars($search_term) . "'>";
echo "<select name='division_filter' class='form-control'>";
echo "<option value=''>All Divisions</option>";
foreach ($divisions as $div) {
    $selected = $division_filter == $div ? 'selected' : '';
    echo "<option value='" . htmlspecialchars($div) . "' $selected>" . htmlspecialchars($div) . "</option>";
}
echo "</select>";
echo "<button type='submit' class='btn btn-primary'>Search</button>";
echo "<a href='?tab=delete' class='btn btn-secondary'>Reset</a>";
echo "</form>";
echo "</div>";

// Handle deletion
if (!empty($delete_id)) {
    // Get record details before deletion for the popup message
    $record_query = "SELECT employee_no, name, school, division FROM leave_forms WHERE id = ?";
    $stmt = $conn->prepare($record_query);
    $stmt->bind_param('i', $delete_id);
    $stmt->execute();
    $record_result = $stmt->get_result();
    $record = $record_result->fetch_assoc();
    $stmt->close();
    
    $conn->begin_transaction();
    
    try {
        // Delete period services first
        $delete_periods = "DELETE FROM period_services WHERE leave_form_id = ?";
        $stmt = $conn->prepare($delete_periods);
        $stmt->bind_param('i', $delete_id);
        $stmt->execute();
        $periods_deleted = $stmt->affected_rows;
        $stmt->close();
        
        // Delete leave form
        $delete_form = "DELETE FROM leave_forms WHERE id = ?";
        $stmt = $conn->prepare($delete_form);
        $stmt->bind_param('i', $delete_id);
        $stmt->execute();
        $form_deleted = $stmt->affected_rows;
        $stmt->close();
        
        if ($form_deleted > 0) {
            $conn->commit();
            
            // Build redirect URL with success parameters
            $redirect_params = array(
                'tab' => 'delete',
                'deleted' => $delete_id,
                'details' => "Employee: " . htmlspecialchars($record['employee_no']) . "|" . 
                           "Name: " . htmlspecialchars($record['name']) . "|" .
                           "School: " . htmlspecialchars($record['school']) . "|" .
                           "Division: " . htmlspecialchars($record['division']) . "|" .
                           "Period Services Deleted: " . $periods_deleted
            );
            
            // Preserve search and filter parameters
            if (!empty($search_term)) {
                $redirect_params['search'] = $search_term;
            }
            if (!empty($division_filter)) {
                $redirect_params['division_filter'] = $division_filter;
            }
            
            $redirect_url = '?' . http_build_query($redirect_params);
            header("Location: $redirect_url");
            exit();
            
        } else {
            $conn->rollback();
            
            // Build redirect URL with error parameters
            $redirect_params = array(
                'tab' => 'delete',
                'error' => 'Record not found',
                'details' => "Record ID $delete_id was not found in the database"
            );
            
            // Preserve search and filter parameters
            if (!empty($search_term)) {
                $redirect_params['search'] = $search_term;
            }
            if (!empty($division_filter)) {
                $redirect_params['division_filter'] = $division_filter;
            }
            
            $redirect_url = '?' . http_build_query($redirect_params);
            header("Location: $redirect_url");
            exit();
        }
    } catch (Exception $e) {
        $conn->rollback();
        
        // Build redirect URL with error parameters
        $redirect_params = array(
            'tab' => 'delete',
            'error' => 'Database error',
            'details' => $e->getMessage()
        );
        
        // Preserve search and filter parameters
        if (!empty($search_term)) {
            $redirect_params['search'] = $search_term;
        }
        if (!empty($division_filter)) {
            $redirect_params['division_filter'] = $division_filter;
        }
        
        $redirect_url = '?' . http_build_query($redirect_params);
        header("Location: $redirect_url");
        exit();
    }
    
} else {
    // Search results - Show all records by default
    $where_conditions = array();
    $params = array();
    
    if (!empty($search_term)) {
        $where_conditions[] = "(employee_no LIKE ? OR name LIKE ? OR special_order_no LIKE ?)";
        $search_param = "%$search_term%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if (!empty($division_filter)) {
        $where_conditions[] = "division = ?";
        $params[] = $division_filter;
    }
    
    $where_clause = !empty($where_conditions) ? 'WHERE ' . implode(' AND ', $where_conditions) : '';
    
    $search_query = "
        SELECT id, employee_no, name, school, division, earned_leave, enjoyed_leave, 
               special_order_no, created_at, status
        FROM leave_forms
        $where_clause
        ORDER BY created_at DESC
        LIMIT 500
    ";
    
    if (!empty($params)) {
        $stmt = $conn->prepare($search_query);
        if ($stmt === false) {
            echo "<div class='alert alert-danger'>";
            echo "<strong><span class='icon'>❌</span>Query Error:</strong> " . $conn->error;
            echo "</div>";
            $search_result = false;
        } else {
            $types = str_repeat('s', count($params));
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $search_result = $stmt->get_result();
            $stmt->close();
        }
    } else {
        $search_result = $conn->query($search_query);
    }
    
    echo "<h4>All Records";
    if (!empty($search_term) || !empty($division_filter)) {
        echo " <span class='badge badge-warning'>(Filtered)</span>";
    }
    echo "</h4>";
    
    if ($search_result === false) {
        echo "<div class='alert alert-danger'>";
        echo "<strong>Database Error:</strong> Could not execute query.";
        echo "</div>";
    } elseif ($search_result->num_rows == 0) {
        if (empty($search_term) && empty($division_filter)) {
            echo "<div class='alert alert-warning'>";
            echo "<strong>No records found</strong> in the database. The leave_forms table appears to be empty.";
            echo "</div>";
        } else {
            echo "<div class='alert alert-warning'>";
            echo "<strong>No records found";
            if (!empty($search_term)) echo " for search term: " . htmlspecialchars($search_term);
            if (!empty($division_filter)) echo " in division: " . htmlspecialchars($division_filter);
            echo ".</strong>";
            echo "</div>";
        }
    } else {
        echo "<p style='margin-bottom: 20px;'>Showing <strong>" . $search_result->num_rows . "</strong> records";
        if (!empty($search_term) || !empty($division_filter)) {
            echo " <span class='badge badge-info'>(filtered from " . $total_count . " total)</span>";
        }
        echo ":</p>";
        
        echo "<div class='table-responsive'>";
        echo "<table>";
        echo "<tr><th>ID</th><th>Employee No</th><th>Name</th><th>School</th><th>Division</th><th>Earned</th><th>Enjoyed</th><th>Special Order</th><th>Status</th><th>Created</th><th>Action</th></tr>";
        
        while ($row = $search_result->fetch_assoc()) {
            echo "<tr>";
            echo "<td><strong>" . $row['id'] . "</strong></td>";
            echo "<td>" . htmlspecialchars($row['employee_no']) . "</td>";
            echo "<td>" . htmlspecialchars($row['name']) . "</td>";
            echo "<td>" . htmlspecialchars($row['school']) . "</td>";
            echo "<td>" . htmlspecialchars($row['division']) . "</td>";
            echo "<td>" . $row['earned_leave'] . "</td>";
            echo "<td>" . $row['enjoyed_leave'] . "</td>";
            echo "<td>" . htmlspecialchars($row['special_order_no']) . "</td>";
            echo "<td>";
            $status_class = $row['status'] == 'approved' ? 'badge-success' : ($row['status'] == 'rejected' ? 'badge-danger' : 'badge-warning');
            echo "<span class='badge " . $status_class . "'>" . htmlspecialchars($row['status']) . "</span>";
            echo "</td>";
            echo "<td><small>" . date('M j, Y', strtotime($row['created_at'])) . "</small></td>";
            echo "<td><a href='?tab=delete&delete_id=" . $row['id'] . "' class='btn btn-danger' style='padding: 8px 16px; font-size: 12px;' onclick='return confirm(\"Are you sure you want to delete this record? This action cannot be undone.\")'>Delete</a></td>";
            echo "</tr>";
        }
        echo "</table>";
        echo "</div>";
        
        echo "<div class='alert alert-warning mt-20'>";
        echo "<strong>Warning:</strong> Deleting records will permanently remove them and all associated period services. This action cannot be undone.";
        echo "</div>";
    }
}

echo "</div>";
echo "</div>";

echo "<div class='text-center' style='padding: 30px; background: #f8f9fa;'>";
echo "<a href='index.php' class='btn btn-primary' style='font-size: 16px; padding: 15px 30px;'>Back to Main Page</a>";
echo "</div>";

echo "</div>";

$conn->close();
?>
</body>
</html>
