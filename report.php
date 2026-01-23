<?php
include 'config.php';
include 'export-functions.php';

// Get leave record by ID
$leave_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$export_format = isset($_GET['export']) ? $_GET['export'] : '';

if (!$leave_id) {
    die("Invalid leave record ID.");
}

// Fetch leave record
$query = "SELECT * FROM leave_forms WHERE id = $leave_id";
$result = $conn->query($query);

if (!$result || $result->num_rows == 0) {
    die("Leave record not found.");
}

$record = $result->fetch_assoc();

// Get all period services for this employee
$employee_records = [];
$emp_query = "SELECT ps.*, lf.name, lf.school, lf.division 
              FROM period_services ps 
              JOIN leave_forms lf ON ps.leave_form_id = lf.id 
              WHERE lf.employee_no = ? 
              ORDER BY ps.created_at ASC";
$stmt = $conn->prepare($emp_query);
$stmt->bind_param("s", $record['employee_no']);
$stmt->execute();
$emp_result = $stmt->get_result();
while ($row = $emp_result->fetch_assoc()) {
    $employee_records[] = $row;
}
$stmt->close();

// Calculate totals
$total_earned = 0;
$total_enjoyed = 0;
foreach ($employee_records as $emp_record) {
    $total_earned += $emp_record['earned_leave'];
    $total_enjoyed += $emp_record['enjoyed_leave'];
}
$total_balance = $total_earned - $total_enjoyed;

// Handle export requests
if ($export_format == 'csv') {
    exportLeaveToCSV($record);
} elseif ($export_format == 'docx') {
    generateSimpleDOCX($record);
} elseif ($export_format == 'pdf') {
    exportLeaveToPDF($conn, $record['employee_no']);
}

// Display report in HTML
displayHTMLReport($record, $employee_records, $total_earned, $total_enjoyed, $total_balance);

/**
 * Display HTML report
 */
function displayHTMLReport($record, $employee_records, $total_earned, $total_enjoyed, $total_balance) {
    $current_date = date('Y-m-d');
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Leave Certification Report</title>
        <link rel="stylesheet" href="styles.css">
        <style>
            .report-container {
                max-width: 800px;
                margin: 30px auto;
                padding: 40px;
                background: white;
                box-shadow: 0 2px 10px rgba(0,0,0,0.1);
                font-family: Arial, sans-serif;
            }
            .system-header {
                text-align: left;
                margin-bottom: 30px;
                padding-left: 20px;
            }
            .system-title {
                font-size: 18px;
                font-weight: bold;
                color: #2c3e50;
                margin: 0;
            }
            .system-subtitle {
                font-size: 14px;
                color: #7f8c8d;
                margin: 5px 0 0 0;
            }
            .report-header {
                text-align: center;
                border-bottom: 2px solid #333;
                padding-bottom: 15px;
                margin-bottom: 15px;
            }
            .report-header-item {
                font-size: 12px;
                margin: 0px 0;
            }
            .report-header-title {
                font-size: 14px;
                font-weight: bold;
                margin: 5px 0;
            }
            .certification-title {
                text-align: center;
                font-family: 'Times New Roman', Times, serif;
                font-size: 18px;
                font-weight: bold;
                margin: 20px 0;
                text-decoration: underline;
                letter-spacing: 6px;
            }
            .certification-body {
                font-family: 'Bookman Old Style', Arial, sans-serif;
                font-size: 12px;
                line-height: 1.8;
                margin: 30px 0;
                text-align: justify;
            }
            .report-table {
                width: 100%;
                margin: 30px 0;
                border-collapse: collapse;
            }
            .report-table th,
            .report-table td {
                border: 1px solid #333;
                padding: 10px;
                text-align: center;
                font-size: 11px;
            }
            .report-table th:nth-child(1),
            .report-table td:nth-child(1) {
                width: 20%;
            }
            .report-table th:nth-child(2),
            .report-table td:nth-child(2) {
                width: 25%;
            }
            .report-table th:nth-child(3),
            .report-table td:nth-child(3) {
                width: 15%;
            }
            .report-table th:nth-child(4),
            .report-table td:nth-child(4) {
                width: 15%;
            }
            .report-table th:nth-child(5),
            .report-table td:nth-child(5) {
                width: 25%;
            }
            .report-table th {
                background-color: #f0f0f0;
                font-weight: bold;
            }
            .report-table thead tr:first-child th:nth-child(1),
            .report-table thead tr:first-child th:nth-child(2),
            .report-table thead tr:first-child th:nth-child(5) {
                border-bottom: none;
            }
            .report-table tr:last-child {
                font-weight: bold;
                background-color: #f9f9f9;
            }
            .report-footer {
                margin-top: 50px;
                font-size: 11px;
            }
            .signature-block {
                display: inline-block;
                width: 40%;
                text-align: center;
                margin-top: 30px;
            }
            .export-buttons {
                text-align: center;
                margin: 20px 0;
                display: flex;
                justify-content: center;
                gap: 10px;
                flex-wrap: wrap;
            }
            .report-logo-container {
                text-align: center;
                margin-bottom: 0px;
            }
            .report-logo-placeholder {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 50px;
                height: 50px;
                background: rgba(44, 62, 80, 0.1);
                border-radius: 50%;
                border: 2px solid rgba(44, 62, 80, 0.2);
                backdrop-filter: blur(10px);
            }
            .report-logo {
                width: 35px;
                height: 35px;
                border-radius: 50%;
                object-fit: cover;
            }
            .report-logo-fallback {
                font-size: 1.5rem;
                display: none;
                color: rgba(44, 62, 80, 0.6);
            }
            .btn-export {
                display: inline-block;
                padding: 12px 24px;
                margin: 0;
                background-color: #3498db;
                color: white;
                text-decoration: none;
                border-radius: 4px;
                font-weight: bold;
                cursor: pointer;
                border: none;
                font-size: 14px;
                transition: all 0.3s ease;
                min-width: 120px;
                text-align: center;
            }
            .btn-export:hover {
                background-color: #2980b9;
            }
            .btn-export.csv {
                background-color: #27ae60;
            }
            .btn-export.csv:hover {
                background-color: #229954;
            }
            .btn-export.docx {
                background-color: #2980b9;
            }
            .btn-export.pdf {
                background-color: #e74c3c;
            }
            .btn-export.pdf:hover {
                background-color: #c0392b;
            }
            .btn-export.back {
                background-color: #95a5a6;
            }
            .btn-export.back:hover {
                background-color: #7f8c8d;
            }
            @media print {
                .export-buttons {
                    display: none;
                }
            }
        </style>
    </head>
    <body>
        <div class="report-container">
            <!-- Report Logo -->
            <div class="report-logo-container">
                <div class="report-logo-placeholder">
                    <img src="logo.png" alt="DepEd Logo" class="report-logo" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <div class="report-logo-fallback">🏛️</div>
                </div>
            </div>
            
            <!-- Export Buttons -->
            <div class="export-buttons">
                <a href="report.php?id=<?php echo $record['id']; ?>&export=pdf" class="btn-export pdf">Download PDF</a>
                <a href="report.php?id=<?php echo $record['id']; ?>&export=csv" class="btn-export csv">Download CSV</a>
                <a href="report.php?id=<?php echo $record['id']; ?>&export=docx" class="btn-export docx">Download DOCX</a>
                <button class="btn-export" onclick="window.print()">Print Report</button>
                <a href="index.php" class="btn-export back">Back to Records</a>
            </div>

            <!-- Report Header -->
            <div class="report-header">
                <div class="report-header-item" style="font-family: 'Old English Text MT', 'Engravers Old English', 'Cloister Black', 'Blackletter MT', serif; font-size: 16px; font-weight: bold;">Republic of the Philippines</div>
                <div class="report-header-item" style="font-family: 'Old English Text MT', 'Engravers Old English', 'Cloister Black', 'Blackletter MT', serif; font-size: 16px; font-weight: bold;">Department of Education</div>
                <div class="report-header-title" style="font-family: 'Tahoma', 'Trajan Pro', Arial, sans-serif; font-size: 12px; font-weight: bold;">REGION IV-A CALABARZON</div>
                <div class="report-header-item" style="font-family: 'Tahoma', 'Trajan Pro', Arial, sans-serif; font-size: 12px; font-weight: bold;">CITY SCHOOLS DIVISION OF CABUYAO</div>
            </div>

            <!-- Certification Title -->
            <div class="certification-title">CERTIFICATION</div>

            <!-- Certification Body -->
            <div class="certification-body">
                This is to certify that as per records filed in this office, 
                <strong><?php echo strtoupper(htmlspecialchars($record['name'])); ?>, 
                Teacher I of <?php echo htmlspecialchars($record['school']); ?></strong> 
                has <?php echo htmlspecialchars($total_balance); ?> unused service credits as of this date.
            </div>

            <!-- Leave Details Table -->
            <table class="report-table">
                <thead>
                    <tr>
                        <th rowspan="2">Special Order Number</th>
                        <th rowspan="2">Period of Service</th>
                        <th colspan="2">Total Number of Days</th>
                        <th rowspan="2">Balance</th>
                    </tr>
                    <tr>
                        <th>Earned</th>
                        <th>Enjoyed</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($employee_records as $emp_record): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($emp_record['special_order_no']); ?></td>
                            <td><?php echo htmlspecialchars($emp_record['period_service']); ?></td>
                            <td><?php echo htmlspecialchars($emp_record['earned_leave']); ?></td>
                            <td><?php echo htmlspecialchars($emp_record['enjoyed_leave']); ?></td>
                            <td><?php echo htmlspecialchars($emp_record['earned_leave'] - $emp_record['enjoyed_leave']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <tr>
                        <td colspan="2"><strong>TOTAL</strong></td>
                        <td><strong><?php echo htmlspecialchars($total_earned); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($total_enjoyed); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($total_balance); ?></strong></td>
                    </tr>
                </tbody>
            </table>

            <!-- Issued Date - Bottom Left -->
            <div style="text-align: left; margin-top: 20px;">
                <p class="certification-body" style="text-align: left;">Issued this <?php echo date('jS \d\a\y \o\f F Y'); ?> for whatever legal purposes it may serve her.</p>
            </div>

            <!-- Footer -->
            <div class="report-footer" style="margin-top: 50px;">
                <div style="text-align: left; padding-left: 65%;">
                    <p style="margin: 0; font-size: 12px; font-family: 'Times New Roman', Times, serif;">Certified Correct:</p>
                    <p style="margin: 5px 0 0 0; font-size: 12px; font-family: 'Times New Roman', Times, serif;">For the Schools Division Superintendent:</p>
                </div>
                
                <div style="margin-top: 30px; text-align: center; padding-left: 59%;">
                    <p style="margin-bottom: 0; font-size: 12px; font-family: 'Times New Roman', Times, serif;"><strong><u>JHOANNA M. MANZANERO</u></strong></p>
                    <p style="margin-top: 5px; font-size: 12px; font-family: 'Times New Roman', Times, serif;">Administrative Officer IV</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
