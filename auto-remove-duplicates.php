<?php
include 'config.php';

// Handle form submissions
$action = isset($_POST['action']) ? $_POST['action'] : '';
$success_message = '';
$error_message = '';

if ($action == 'find_duplicates') {
    // Find duplicates based on name and leave details
    $duplicate_query = "
        SELECT name, leave_type, leave_details, COUNT(*) as count 
        FROM leave_forms 
        WHERE name != '' 
        GROUP BY name, leave_type, leave_details 
        HAVING COUNT(*) > 1
        ORDER BY count DESC
    ";
    $duplicates = $conn->query($duplicate_query);
    
} elseif ($action == 'remove_duplicates') {
    $name = isset($_POST['name']) ? $conn->real_escape_string($_POST['name']) : '';
    $leave_type = isset($_POST['leave_type']) ? $conn->real_escape_string($_POST['leave_type']) : '';
    $leave_details = isset($_POST['leave_details']) ? $conn->real_escape_string($_POST['leave_details']) : '';
    
    if ($name && $leave_type) {
        // Keep the latest record, delete older ones
        $delete_query = "
            DELETE FROM leave_forms 
            WHERE name = '$name' 
            AND leave_type = '$leave_type'
            AND id NOT IN (
                SELECT * FROM (
                    SELECT MAX(id) 
                    FROM leave_forms 
                    WHERE name = '$name' 
                    AND leave_type = '$leave_type'
                ) as temp
            )
        ";
        
        if ($conn->query($delete_query)) {
            $deleted_count = $conn->affected_rows;
            $success_message = "Successfully removed $deleted_count duplicate record(s) for $name.";
        } else {
            $error_message = "Error removing duplicates: " . $conn->error;
        }
    }
    
} elseif ($action == 'clear_all') {
    $confirmation = isset($_POST['confirmation']) ? $_POST['confirmation'] : '';
    
    if ($confirmation === 'CONFIRM') {
        if ($conn->query("DELETE FROM leave_forms")) {
            $success_message = "All records have been cleared from the database.";
        } else {
            $error_message = "Error clearing records: " . $conn->error;
        }
    } else {
        $error_message = "Please type 'CONFIRM' exactly to clear all records.";
    }
}

// Get database statistics
$total_query = "SELECT COUNT(*) as total FROM leave_forms";
$total_result = $conn->query($total_query);
$total_records = $total_result->fetch_assoc()['total'];

$unique_query = "SELECT COUNT(DISTINCT CONCAT(name, '|', leave_type, '|', leave_details)) as unique_records FROM leave_forms WHERE name != ''";
$unique_result = $conn->query($unique_query);
$unique_records = $unique_result->fetch_assoc()['unique_records'];

$duplicates_count = $total_records - $unique_records;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Record Management - Leave Management System</title>
    <link rel="stylesheet" href="application-form.css">
</head>
<body>
    <div class="form-container">
        <!-- Header -->
        <header class="form-header">
            <div class="header-content">
                <h1>Record Management</h1>
                <p class="header-subtitle">Database Statistics and Duplicate Removal</p>
                <div class="form-meta">
                    <div class="meta-item">
                        <span>Database</span>
                        <span>Leave Management System</span>
                    </div>
                    <div class="meta-item">
                        <span>Status</span>
                        <span>System Active</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="form-nav">
            <a href="application-form.php" class="nav-btn">Application Form</a>
            <a href="simple-report.php" class="nav-btn">Reports</a>
            <a href="employee-report.php" class="nav-btn">Employee Reports</a>
            <a href="auto-remove-duplicates.php" class="nav-btn active">Manage Records</a>
        </nav>

        <!-- Success/Error Messages -->
        <?php if ($success_message): ?>
            <div class="message message-success">
                <span>Success</span>
                <span><?php echo htmlspecialchars($success_message); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if ($error_message): ?>
            <div class="message message-error">
                <span>Error</span>
                <span><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>

        <!-- Database Statistics -->
        <section class="form-section">
            <div class="section-header">
                <div class="section-number">1</div>
                <h2 class="section-title">Database Statistics</h2>
            </div>
            
            <div class="form-grid">
                <div class="form-group">
                    <label class="form-label">Total Records</label>
                    <div style="font-size: 24px; font-weight: bold; color: var(--primary-color);">
                        <?php echo number_format($total_records); ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Unique Records</label>
                    <div style="font-size: 24px; font-weight: bold; color: var(--success-color);">
                        <?php echo number_format($unique_records); ?>
                    </div>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Duplicate Records</label>
                    <div style="font-size: 24px; font-weight: bold; color: var(--warning-color);">
                        <?php echo number_format($duplicates_count); ?>
                    </div>
                </div>
            </div>
        </section>

        <!-- Find Duplicates -->
        <section class="form-section">
            <div class="section-header">
                <div class="section-number">2</div>
                <h2 class="section-title">Find Duplicate Records</h2>
            </div>
            
            <form method="POST" class="leave-form">
                <input type="hidden" name="action" value="find_duplicates">
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <span>Search</span>
                        <span>Find Duplicate Records</span>
                    </button>
                </div>
            </form>
            
            <?php if (isset($duplicates) && $duplicates->num_rows > 0): ?>
                <div style="margin-top: 2rem;">
                    <h3 style="margin-bottom: 1rem; color: var(--gray-800);">Duplicate Records Found</h3>
                    
                    <table style="width: 100%; border-collapse: collapse; margin-top: 1rem;">
                        <thead>
                            <tr style="background: var(--gray-100);">
                                <th style="padding: 12px; text-align: left; border-bottom: 2px solid var(--gray-200);">Name</th>
                                <th style="padding: 12px; text-align: left; border-bottom: 2px solid var(--gray-200);">Leave Type</th>
                                <th style="padding: 12px; text-align: left; border-bottom: 2px solid var(--gray-200);">Count</th>
                                <th style="padding: 12px; text-align: left; border-bottom: 2px solid var(--gray-200);">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($row = $duplicates->fetch_assoc()): ?>
                                <tr style="border-bottom: 1px solid var(--gray-200);">
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($row['name']); ?></td>
                                    <td style="padding: 12px;"><?php echo htmlspecialchars($row['leave_type']); ?></td>
                                    <td style="padding: 12px; font-weight: bold;"><?php echo $row['count']; ?></td>
                                    <td style="padding: 12px;">
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="action" value="remove_duplicates">
                                            <input type="hidden" name="name" value="<?php echo htmlspecialchars($row['name']); ?>">
                                            <input type="hidden" name="leave_type" value="<?php echo htmlspecialchars($row['leave_type']); ?>">
                                            <button type="submit" class="btn btn-secondary" 
                                                    onclick="return confirm('Are you sure you want to remove duplicates for this record?')">
                                                Remove Duplicates
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif (isset($duplicates)): ?>
                <div class="message message-info">
                    <span>Info</span>
                    <span>No duplicate records found in the database.</span>
                </div>
            <?php endif; ?>
        </section>

        <!-- Clear All Records -->
        <section class="form-section">
            <div class="section-header">
                <div class="section-number">3</div>
                <h2 class="section-title">Clear All Records</h2>
            </div>
            
            <div class="message message-error">
                <span>Warning</span>
                <span>This action will permanently delete all leave application records from the database. This cannot be undone.</span>
            </div>
            
            <form method="POST" class="leave-form">
                <input type="hidden" name="action" value="clear_all">
                
                <div class="form-group">
                    <label class="form-label" for="confirmation">
                        Type "CONFIRM" to proceed
                    </label>
                    <input type="text" name="confirmation" id="confirmation" class="form-input" 
                           placeholder="Type CONFIRM exactly" required>
                </div>
                
                <div class="form-actions">
                    <button type="submit" class="btn btn-secondary">
                        <span>Delete</span>
                        <span>Clear All Records</span>
                    </button>
                </div>
            </form>
        </section>
    </div>
    <script src="navigation-throttle-silent.js"></script>
</body>
</html>
