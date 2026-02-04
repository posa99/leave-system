<?php
include 'config.php';

// Get all leave records for display
$leave_records = [];
$query = "SELECT * FROM leave_forms ORDER BY created_at DESC";
$result = $conn->query($query);

if ($result) {
    while ($row = $result->fetch_assoc()) {
        $leave_records[] = $row;
    }
}

// Handle export requests
if (isset($_GET['export']) && isset($_GET['id'])) {
    $leave_id = (int)$_GET['id'];
    $export_format = $_GET['export'];
    
    // Get specific record
    $record_query = "SELECT * FROM leave_forms WHERE id = $leave_id";
    $record_result = $conn->query($record_query);
    
    if ($record_result && $record_result->num_rows > 0) {
        $record = $record_result->fetch_assoc();
        
        if ($export_format == 'csv') {
            exportToCSV($record);
        } elseif ($export_format == 'pdf') {
            exportToPDF($record);
        }
    }
}

function exportToCSV($record) {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="leave_application_' . $record['id'] . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Header
    fputcsv($output, ['Leave Application Report']);
    fputcsv($output, ['Civil Service Form No. 6 - Revised 2020']);
    fputcsv($output, []);
    
    // Applicant Information
    fputcsv($output, ['Applicant Information']);
    fputcsv($output, ['Office/Department', $record['office']]);
    fputcsv($output, ['Name', $record['name']]);
    fputcsv($output, ['Date of Filing', $record['date_of_filing']]);
    fputcsv($output, ['Position', $record['position']]);
    fputcsv($output, ['Salary', $record['salary']]);
    fputcsv($output, []);
    
    // Leave Details
    fputcsv($output, ['Leave Details']);
    fputcsv($output, ['Type of Leave', $record['leave_type']]);
    fputcsv($output, ['Leave Details', $record['leave_details']]);
    fputcsv($output, ['Number of Days', $record['number_of_days']]);
    fputcsv($output, ['Inclusive Dates', $record['inclusive_dates']]);
    fputcsv($output, ['Commutation', $record['commutation']]);
    fputcsv($output, ['Applicant Signature', $record['applicant_signature']]);
    fputcsv($output, []);
    
    // Status
    fputcsv($output, ['Application Status']);
    fputcsv($output, ['Status', ucfirst($record['status'])]);
    fputcsv($output, ['Date Created', $record['created_at']]);
    
    fclose($output);
    exit;
}

function exportToPDF($record) {
    // Simple HTML to PDF conversion
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="leave_application_' . $record['id'] . '.pdf"');
    
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <title>Leave Application Report</title>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .section { margin-bottom: 20px; }
            .label { font-weight: bold; width: 150px; display: inline-block; }
            .value { display: inline-block; }
        </style>
    </head>
    <body>
        <div class="header">
            <h1>Application for Leave</h1>
            <p>Civil Service Form No. 6 - Revised 2020</p>
        </div>
        
        <div class="section">
            <h2>Applicant Information</h2>
            <p><span class="label">Office/Department:</span> <span class="value">' . htmlspecialchars($record['office']) . '</span></p>
            <p><span class="label">Name:</span> <span class="value">' . htmlspecialchars($record['name']) . '</span></p>
            <p><span class="label">Date of Filing:</span> <span class="value">' . htmlspecialchars($record['date_of_filing']) . '</span></p>
            <p><span class="label">Position:</span> <span class="value">' . htmlspecialchars($record['position']) . '</span></p>
            <p><span class="label">Salary:</span> <span class="value">' . htmlspecialchars($record['salary']) . '</span></p>
        </div>
        
        <div class="section">
            <h2>Leave Details</h2>
            <p><span class="label">Type of Leave:</span> <span class="value">' . htmlspecialchars($record['leave_type']) . '</span></p>
            <p><span class="label">Leave Details:</span> <span class="value">' . htmlspecialchars($record['leave_details']) . '</span></p>
            <p><span class="label">Number of Days:</span> <span class="value">' . htmlspecialchars($record['number_of_days']) . '</span></p>
            <p><span class="label">Inclusive Dates:</span> <span class="value">' . htmlspecialchars($record['inclusive_dates']) . '</span></p>
            <p><span class="label">Commutation:</span> <span class="value">' . htmlspecialchars($record['commutation']) . '</span></p>
            <p><span class="label">Applicant Signature:</span> <span class="value">' . htmlspecialchars($record['applicant_signature']) . '</span></p>
        </div>
        
        <div class="section">
            <h2>Application Status</h2>
            <p><span class="label">Status:</span> <span class="value">' . ucfirst(htmlspecialchars($record['status'])) . '</span></p>
            <p><span class="label">Date Created:</span> <span class="value">' . htmlspecialchars($record['created_at']) . '</span></p>
        </div>
    </body>
    </html>';
    
    echo $html;
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Management Reports</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        .records-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }
        
        .records-table th,
        .records-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        
        .records-table th {
            background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
            color: white;
            font-weight: 600;
        }
        
        .records-table tr:hover {
            background: #f8fafc;
        }
        
        .status-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 500;
        }
        
        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }
        
        .status-approved {
            background: #d1fae5;
            color: #065f46;
        }
        
        .status-rejected {
            background: #fee2e2;
            color: #991b1b;
        }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .btn-small {
            padding: 6px 12px;
            font-size: 0.75rem;
            text-decoration: none;
            border-radius: 6px;
            transition: all 0.2s ease;
        }
        
        .btn-csv {
            background: #10b981;
            color: white;
        }
        
        .btn-csv:hover {
            background: #059669;
        }
        
        .btn-pdf {
            background: #3b82f6;
            color: white;
        }
        
        .btn-pdf:hover {
            background: #2563eb;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <!-- Header -->
        <header class="form-header">
            <div class="header-content">
                <h1>Leave Management Reports</h1>
                <p class="header-subtitle">View and Export Leave Applications</p>
                <div class="form-meta">
                    <div class="meta-item">
                        <span>Reports</span>
                        <span>Reports Dashboard</span>
                    </div>
                    <div class="meta-item">
                        <span>Records</span>
                        <span>Total Records: <?php echo count($leave_records); ?></span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="form-nav">
            <a href="application-form.php" class="nav-btn">Application Form</a>
            <a href="simple-report.php" class="nav-btn active">Reports</a>
            <a href="employee-report.php" class="nav-btn">Employee Reports</a>
            <a href="auto-remove-duplicates.php" class="nav-btn">Manage Records</a>
        </nav>

        <!-- Records Table -->
        <main>
            <section class="form-section">
                <div class="section-header">
                    <div class="section-number">1</div>
                    <h2 class="section-title">Leave Application Records</h2>
                </div>
                
                <?php if (empty($leave_records)): ?>
                    <div class="message message-info">
                        <span>Info</span>
                        <span>No leave applications found. Submit an application first to see records here.</span>
                    </div>
                <?php else: ?>
                    <table class="records-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Office</th>
                                <th>Leave Type</th>
                                <th>Days</th>
                                <th>Date Filed</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($leave_records as $record): ?>
                                <tr>
                                    <td><?php echo $record['id']; ?></td>
                                    <td><?php echo htmlspecialchars($record['name']); ?></td>
                                    <td><?php echo htmlspecialchars($record['office']); ?></td>
                                    <td><?php echo htmlspecialchars($record['leave_type']); ?></td>
                                    <td><?php echo $record['number_of_days']; ?></td>
                                    <td><?php echo date('M d, Y', strtotime($record['date_of_filing'])); ?></td>
                                    <td>
                                        <span class="status-badge status-<?php echo $record['status']; ?>">
                                            <?php echo ucfirst($record['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="simple-report.php?export=csv&id=<?php echo $record['id']; ?>" 
                                               class="btn-small btn-csv">CSV</a>
                                            <a href="simple-report.php?export=pdf&id=<?php echo $record['id']; ?>" 
                                               class="btn-small btn-pdf">PDF</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </section>
        </main>
    </div>
    <script src="navigation-throttle-silent.js"></script>
</body>
</html>
