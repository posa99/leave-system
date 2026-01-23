<?php
include 'config.php';
require_once 'vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Inches;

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

// Calculate balance
$balance = $record['earned_leave'] - $record['enjoyed_leave'];

// Handle export requests
if ($export_format == 'csv') {
    exportToCSV($record, $balance);
} elseif ($export_format == 'docx') {
    exportToDocx($record, $balance);
}

// Display report in HTML
displayHTMLReport($record, $balance);

/**
 * Export to CSV format
 */
function exportToCSV($record, $balance) {
    $filename = "leave_certification_" . $record['employee_no'] . "_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    
    $output = fopen('php://output', 'w');
    fputcsv($output, ['LEAVE CERTIFICATION REPORT']);
    fputcsv($output, []);
    fputcsv($output, ['Republic of the Philippines']);
    fputcsv($output, ['Department of Education']);
    fputcsv($output, ['REGION IV-A CALABARZON']);
    fputcsv($output, ['CITY SCHOOLS DIVISION OF CABUYAO']);
    fputcsv($output, []);
    fputcsv($output, ['CERTIFICATION']);
    fputcsv($output, []);
    
    fputcsv($output, ["This is to certify that as per records filed in this office, " . 
                      strtoupper($record['name']) . ", Teacher of " . $record['school'] . 
                      " has 0 day unused service credits as of this date."]);
    fputcsv($output, []);
    
    fputcsv($output, ['LEAVE CREDIT DETAILS']);
    fputcsv($output, ['Field', 'Details']);
    fputcsv($output, ['Employee Name', $record['name']]);
    fputcsv($output, ['Employee No.', $record['employee_no']]);
    fputcsv($output, ['School/Department', $record['school']]);
    fputcsv($output, ['Division', $record['division']]);
    fputcsv($output, ['Period of Service', $record['period_service']]);
    fputcsv($output, ['Special Order No.', $record['special_order_no']]);
    fputcsv($output, []);
    
    fputcsv($output, ['LEAVE SUMMARY']);
    fputcsv($output, ['Period', 'Earned', 'Enjoyed', 'Balance']);
    fputcsv($output, ['Total', $record['earned_leave'], $record['enjoyed_leave'], $balance]);
    fputcsv($output, []);
    
    fputcsv($output, ['Issued this ' . date('jS \d\a\y \o\f F Y')]);
    fputcsv($output, ['For the Schools Division Superintendent:']);
    fputcsv($output, ['']);
    fputcsv($output, ['JHOANNA M. MANZANERO']);
    fputcsv($output, ['Administrative Officer IV']);
    
    fclose($output);
    exit;
}

/**
 * Export to DOCX format
 */
function exportToDocx($record, $balance) {
    $phpWord = new PhpWord();
    $section = $phpWord->addSection();
    
    // Set margins
    $section->setMarginTop(Inches(0.5));
    $section->setMarginBottom(Inches(0.5));
    $section->setMarginLeft(Inches(0.75));
    $section->setMarginRight(Inches(0.75));
    
    // Header
    $header = $section->addHeader();
    $headerTable = $header->addTable();
    $headerTable->setWidth(new \PhpOffice\PhpWord\Shared\TblWidth(100, \PhpOffice\PhpWord\Shared\TblWidth::PERCENT));
    $row = $headerTable->addRow();
    $row->addCell(Inches(1))->addText("DepED", ['size' => 10, 'bold' => true]);
    $cell = $row->addCell(Inches(3.5));
    $cell->addText("DEPARTMENT OF EDUCATION", ['size' => 11, 'bold' => true, 'align' => 'center']);
    $cell->addText("REGION IV-A CALABARZON", ['size' => 10, 'align' => 'center']);
    $cell->addText("CITY SCHOOLS DIVISION OF CABUYAO", ['size' => 10, 'align' => 'center']);
    $row->addCell(Inches(1))->addText("PH", ['size' => 10, 'bold' => true]);
    
    // Title
    $section->addText("CERTIFICATION", 
        ['size' => 14, 'bold' => true, 'align' => 'center']);
    $section->addText("");
    
    // Body text
    $bodyText = "This is to certify that as per records filed in this office, " . 
                strtoupper($record['name']) . ", Teacher of " . $record['school'] . 
                " has 0 day unused service credits as of this date.";
    $section->addText($bodyText, ['size' => 11, 'align' => 'justify']);
    $section->addText("");
    
    // Leave Details Table
    $table = $section->addTable(['borderSize' => 6, 'borderColor' => '000000']);
    $table->setWidth(new \PhpOffice\PhpWord\Shared\TblWidth(100, \PhpOffice\PhpWord\Shared\TblWidth::PERCENT));
    
    // Table headers
    $row = $table->addRow();
    $row->addCell(Inches(1.5))->addText('Special Order Number', ['bold' => true, 'align' => 'center']);
    $row->addCell(Inches(1.5))->addText('Period of Service', ['bold' => true, 'align' => 'center']);
    $row->addCell(Inches(1.5))->addText('Earned', ['bold' => true, 'align' => 'center']);
    $row->addCell(Inches(1.5))->addText('Enjoyed', ['bold' => true, 'align' => 'center']);
    $row->addCell(Inches(1))->addText('Balance', ['bold' => true, 'align' => 'center']);
    
    // Table data
    $row = $table->addRow();
    $row->addCell(Inches(1.5))->addText($record['special_order_no'], ['align' => 'center']);
    $row->addCell(Inches(1.5))->addText($record['period_service'], ['align' => 'center']);
    $row->addCell(Inches(1.5))->addText($record['earned_leave'], ['align' => 'center']);
    $row->addCell(Inches(1.5))->addText($record['enjoyed_leave'], ['align' => 'center']);
    $row->addCell(Inches(1))->addText($balance, ['align' => 'center']);
    
    // Add total row
    $row = $table->addRow();
    $row->addCell(Inches(1.5))->addText('TOTAL', ['bold' => true]);
    $row->addCell(Inches(1.5))->addText('');
    $row->addCell(Inches(1.5))->addText($record['earned_leave'], ['bold' => true, 'align' => 'center']);
    $row->addCell(Inches(1.5))->addText($record['enjoyed_leave'], ['bold' => true, 'align' => 'center']);
    $row->addCell(Inches(1))->addText($balance, ['bold' => true, 'align' => 'center']);
    
    $section->addText("");
    
    // Issue date and signature
    $section->addText("Issued this " . date('jS \d\a\y \o\f F Y') . " for whatever legal purposes it may serve her.", 
        ['size' => 11]);
    $section->addText("");
    $section->addText("Certified Correct:", ['size' => 11, 'bold' => true]);
    $section->addText("For the Schools Division Superintendent:", ['size' => 11]);
    $section->addText("");
    $section->addText("");
    $section->addText("JHOANNA M. MANZANERO", ['size' => 11, 'bold' => true]);
    $section->addText("Administrative Officer IV", ['size' => 11]);
    
    // Save and download
    $filename = "leave_certification_" . $record['employee_no'] . "_" . date('Y-m-d') . ".docx";
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    $phpWord->save('php://output');
    exit;
}

/**
 * Display HTML report
 */
function displayHTMLReport($record, $balance) {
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
            .report-header {
                text-align: center;
                border-bottom: 2px solid #333;
                padding-bottom: 20px;
                margin-bottom: 30px;
            }
            .report-header-item {
                font-size: 12px;
                margin: 5px 0;
            }
            .report-header-title {
                font-size: 14px;
                font-weight: bold;
                margin: 10px 0;
            }
            .certification-title {
                text-align: center;
                font-size: 16px;
                font-weight: bold;
                margin: 30px 0;
                text-decoration: underline;
            }
            .certification-body {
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
            .report-table th {
                background-color: #f0f0f0;
                font-weight: bold;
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
            }
            .btn-export {
                display: inline-block;
                padding: 10px 20px;
                margin: 5px;
                background-color: #3498db;
                color: white;
                text-decoration: none;
                border-radius: 4px;
                font-weight: bold;
                cursor: pointer;
                border: none;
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
            .btn-export.docx:hover {
                background-color: #1f618d;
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
            <!-- Export Buttons -->
            <div class="export-buttons">
                <a href="report.php?id=<?php echo $record['id']; ?>&export=csv" class="btn-export csv">Download CSV</a>
                <a href="report.php?id=<?php echo $record['id']; ?>&export=docx" class="btn-export docx">Download DOCX</a>
                <button class="btn-export" onclick="window.print()">Print Report</button>
                <a href="index.php" class="btn-export" style="background-color: #95a5a6;">Back to Records</a>
            </div>

            <!-- Report Header -->
            <div class="report-header">
                <div class="report-header-item">Republic of the Philippines</div>
                <div class="report-header-item">Department of Education</div>
                <div class="report-header-title">REGION IV-A CALABARZON</div>
                <div class="report-header-item">CITY SCHOOLS DIVISION OF CABUYAO</div>
            </div>

            <!-- Certification Title -->
            <div class="certification-title">CERTIFICATION</div>

            <!-- Certification Body -->
            <div class="certification-body">
                This is to certify that as per records filed in this office, 
                <strong><?php echo strtoupper(htmlspecialchars($record['name'])); ?>, 
                Teacher of <?php echo htmlspecialchars($record['school']); ?></strong> 
                has 0 day unused service credits as of this date.
            </div>

            <!-- Leave Details Table -->
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Special Order Number</th>
                        <th>Period of Service</th>
                        <th>Earned</th>
                        <th>Enjoyed</th>
                        <th>Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><?php echo htmlspecialchars($record['special_order_no']); ?></td>
                        <td><?php echo htmlspecialchars($record['period_service']); ?></td>
                        <td><?php echo htmlspecialchars($record['earned_leave']); ?></td>
                        <td><?php echo htmlspecialchars($record['enjoyed_leave']); ?></td>
                        <td><?php echo htmlspecialchars($balance); ?></td>
                    </tr>
                    <tr>
                        <td colspan="2"><strong>TOTAL</strong></td>
                        <td><strong><?php echo htmlspecialchars($record['earned_leave']); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($record['enjoyed_leave']); ?></strong></td>
                        <td><strong><?php echo htmlspecialchars($balance); ?></strong></td>
                    </tr>
                </tbody>
            </table>

            <!-- Footer -->
            <div class="report-footer">
                <p>Issued this <?php echo date('jS \d\a\y \o\f F Y'); ?> for whatever legal purposes it may serve her.</p>
                
                <div style="margin-top: 50px;">
                    <p><strong>Certified Correct:</strong></p>
                    <p>For the Schools Division Superintendent:</p>
                </div>

                <div class="signature-block">
                    <div style="border-top: 1px solid #000; width: 100%; margin-top: 30px;"></div>
                    <p><strong>JHOANNA M. MANZANERO</strong></p>
                    <p>Administrative Officer IV</p>
                </div>
            </div>
        </div>
    </body>
    </html>
    <?php
}
?>
