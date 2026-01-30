1<?php
/**
 * Simple CSV/DOCX Export Functions - No External Dependencies Required
 * This file can be used as an alternative to composer dependencies
 */

/**
 * Generate CSV content from leave record
 */
function generateCSVContent($record) {
    $balance = $record['earned_leave'] - $record['enjoyed_leave'];
    
    $csv = "LEAVE CERTIFICATION REPORT\n";
    $csv .= "\n";
    $csv .= "Republic of the Philippines\n";
    $csv .= "Department of Education\n";
    $csv .= "REGION IV-A CALABARZON\n";
    $csv .= "CITY SCHOOLS DIVISION OF CABUYAO\n";
    $csv .= "\n";
    $csv .= "CERTIFICATION\n";
    $csv .= "\n";
    $csv .= "\"This is to certify that as per records filed in this office, " . 
            strtoupper($record['name']) . ", Teacher of " . $record['school'] . 
            " has 0 day unused service credits as of this date.\"\n";
    $csv .= "\n";
    $csv .= "LEAVE CREDIT DETAILS\n";
    $csv .= "Employee Name," . $record['name'] . "\n";
    $csv .= "Employee No.," . $record['employee_no'] . "\n";
    $csv .= "School/Department," . $record['school'] . "\n";
    $csv .= "Division," . $record['division'] . "\n";
    $csv .= "Period of Service," . $record['period_service'] . "\n";
    $csv .= "Special Order No.," . $record['special_order_no'] . "\n";
    $csv .= "\n";
    $csv .= "LEAVE SUMMARY\n";
    $csv .= "Period,Earned,Enjoyed,Balance\n";
    $csv .= "Total," . $record['earned_leave'] . "," . $record['enjoyed_leave'] . "," . $balance . "\n";
    $csv .= "\n";
    $csv .= "\"Issued this " . date('jS \d\a\y \o\f F Y') . "\"\n";
    $csv .= "\"For the Schools Division Superintendent:\"\n";
    $csv .= "\n";
    $csv .= "JHOANNA M. MANZANERO\n";
    $csv .= "Administrative Officer IV\n";
    
    return $csv;
}

/**
 * Export leave record to CSV file
 */
function exportLeaveToCSV($record) {
    $filename = "leave_certification_" . $record['employee_no'] . "_" . date('Y-m-d') . ".csv";
    
    header('Content-Type: text/csv; charset=utf-8');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    
    echo generateCSVContent($record);
    exit;
}

/**
 * Generate simple HTML to DOCX conversion
 * This creates a basic DOCX file structure
 */
function generateSimpleDOCX($record) {
    $balance = $record['earned_leave'] - $record['enjoyed_leave'];
    
    // Create ZIP file (DOCX is a ZIP file)
    $filename = "leave_certification_" . $record['employee_no'] . "_" . date('Y-m-d') . ".docx";
    $temp_dir = dirname(__FILE__) . '/temp_docx_' . uniqid();
    @mkdir($temp_dir);
    @mkdir($temp_dir . '/word');
    @mkdir($temp_dir . '/_rels');
    @mkdir($temp_dir . '/word/_rels');
    
    // Create document.xml with content
    $document_xml = createDocumentXML($record, $balance);
    file_put_contents($temp_dir . '/word/document.xml', $document_xml);
    
    // Create relationships
    file_put_contents($temp_dir . '/word/_rels/document.xml.rels', createRelsXML());
    file_put_contents($temp_dir . '/_rels/.rels', createMainRelsXML());
    
    // Create content types
    file_put_contents($temp_dir . '/[Content_Types].xml', createContentTypesXML());
    
    // Create ZIP file
    createZipFile($temp_dir, $filename);
    
    // Clean up
    deleteDirectory($temp_dir);
    
    header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
    header("Content-Disposition: attachment; filename=\"$filename\"");
    readfile($filename);
    unlink($filename);
    exit;
}

/**
 * Create DOCX document.xml content
 */
function createDocumentXML($record, $balance) {
    $date_issued = date('jS \d\a\y \o\f F Y');
    
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<w:document xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main" 
    xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <w:body>
        <w:p>
            <w:pPr><w:center/></w:pPr>
            <w:r><w:t>Republic of the Philippines</w:t></w:r>
        </w:p>
        <w:p>
            <w:pPr><w:center/></w:pPr>
            <w:r><w:t>Department of Education</w:t></w:r>
        </w:p>
        <w:p>
            <w:pPr><w:center/></w:pPr>
            <w:r><w:rPr><w:b/></w:rPr><w:t>REGION IV-A CALABARZON</w:t></w:r>
        </w:p>
        <w:p>
            <w:pPr><w:center/></w:pPr>
            <w:r><w:t>CITY SCHOOLS DIVISION OF CABUYAO</w:t></w:r>
        </w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p>
            <w:pPr><w:center/></w:pPr>
            <w:r><w:rPr><w:b/><w:sz w:val="28"/></w:rPr><w:t>CERTIFICATION</w:t></w:r>
        </w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p>
            <w:pPr><w:jc w:val="both"/></w:pPr>
            <w:r><w:t>This is to certify that as per records filed in this office, </w:t></w:r>
            <w:r><w:rPr><w:b/></w:rPr><w:t>{$record['name']}, Teacher of {$record['school']}</w:t></w:r>
            <w:r><w:t> has 0 day unused service credits as of this date.</w:t></w:r>
        </w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:tbl>
            <w:tblPr>
                <w:tblW w:w="5000" w:type="auto"/>
                <w:tblBorders>
                    <w:top w:val="single" w:sz="12" w:space="0" w:color="000000"/>
                    <w:left w:val="single" w:sz="12" w:space="0" w:color="000000"/>
                    <w:bottom w:val="single" w:sz="12" w:space="0" w:color="000000"/>
                    <w:right w:val="single" w:sz="12" w:space="0" w:color="000000"/>
                    <w:insideH w:val="single" w:sz="12" w:space="0" w:color="000000"/>
                    <w:insideV w:val="single" w:sz="12" w:space="0" w:color="000000"/>
                </w:tblBorders>
            </w:tblPr>
            <w:tr>
                <w:trPr><w:trHeight w:val="400" w:type="auto"/></w:trPr>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Special Order Number</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Period of Service</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Earned</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Enjoyed</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>Balance</w:t></w:r></w:p></w:tc>
            </w:tr>
            <w:tr>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:t>{$record['special_order_no']}</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:t>{$record['period_service']}</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:t>{$record['earned_leave']}</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:t>{$record['enjoyed_leave']}</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:t>{$balance}</w:t></w:r></w:p></w:tc>
            </w:tr>
            <w:tr>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>TOTAL</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:t></w:t></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>{$record['earned_leave']}</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>{$record['enjoyed_leave']}</w:t></w:r></w:p></w:tc>
                <w:tc><w:p><w:pPr><w:center/></w:pPr><w:r><w:rPr><w:b/></w:rPr><w:t>{$balance}</w:t></w:r></w:p></w:tc>
            </w:tr>
        </w:tbl>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p><w:r><w:t>Issued this {$date_issued} for whatever legal purposes it may serve her.</w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>Certified Correct:</w:t></w:r></w:p>
        <w:p><w:r><w:t>For the Schools Division Superintendent:</w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p><w:r><w:t></w:t></w:r></w:p>
        <w:p><w:r><w:rPr><w:b/></w:rPr><w:t>JHOANNA M. MANZANERO</w:t></w:r></w:p>
        <w:p><w:r><w:t>Administrative Officer IV</w:t></w:r></w:p>
    </w:body>
</w:document>
XML;
}

function createRelsXML() {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
</Relationships>
XML;
}

function createMainRelsXML() {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>
</Relationships>
XML;
}

function createContentTypesXML() {
    return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>
</Types>
XML;
}

function createZipFile($source, $destination) {
    if (extension_loaded('zip') === false) {
        return false;
    }
    
    $zip = new ZipArchive();
    if (!$zip->open($destination, ZIPARCHIVE::CREATE)) {
        return false;
    }
    
    $source = str_replace('\\', '/', realpath($source));
    
    if (is_dir($source) === true) {
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source), RecursiveIteratorIterator::SELF_FIRST);
        foreach ($files as $file) {
            $file = str_replace('\\', '/', realpath($file));
            if (is_dir($file) === true) {
                $zip->addEmptyDir(str_replace($source . '/', '', $file . '/'));
            } else if (is_file($file) === true) {
                $zip->addFile($file, str_replace($source . '/', '', $file));
            }
        }
    } else if (is_file($source) === true) {
        $zip->addFile($source, basename($source));
    }
    
    return $zip->close();
}

/**
 * Get all leave records for a given employee
 */
function getEmployeeLeaveRecords($conn, $employee_no) {
    $records = [];
    $sql = "SELECT ps.*, lf.name, lf.school, lf.division 
            FROM period_services ps 
            JOIN leave_forms lf ON ps.leave_form_id = lf.id 
            WHERE lf.employee_no = ? 
            ORDER BY ps.created_at ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $employee_no);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }
    $stmt->close();
    return $records;
}

/**
 * Generate PDF content from leave records using TCPDF
 */
function generatePDFContent($employee_name, $employee_school, $leave_records) {
    // Check if TCPDF is available
    if (!class_exists('TCPDF')) {
        // Try to include TCPDF if it exists in common locations
        $tcpdf_paths = [
            '../vendor/tecnickcom/tcpdf/tcpdf.php',
            'vendor/tecnickcom/tcpdf/tcpdf.php',
            '../tcpdf/tcpdf.php',
            'tcpdf/tcpdf.php',
            '/usr/share/php/tcpdf/tcpdf.php'
        ];
        
        $tcpdf_loaded = false;
        foreach ($tcpdf_paths as $path) {
            if (file_exists($path)) {
                require_once($path);
                $tcpdf_loaded = true;
                break;
            }
        }
        
        if (!$tcpdf_loaded) {
            // Fallback to HTML-based PDF generation
            return generateHTMLPDF($employee_name, $employee_school, $leave_records);
        }
    }
    
    // Create new PDF document
    $pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    
    // Set document information
    $pdf->SetCreator('Leave Management System');
    $pdf->SetAuthor('DepED Cabuyao');
    $pdf->SetTitle('Leave Certification');
    
    // Remove default header/footer
    $pdf->setPrintHeader(false);
    $pdf->setPrintFooter(false);
    
    // Set margins
    $pdf->SetMargins(15, 15, 15);
    
    // Add a page
    $pdf->AddPage();
    
    // Set font
    $pdf->SetFont('times', '', 12);
    
    // Add header content
    $pdf->Cell(0, 8, 'Republic of the Philippines', 0, 1, 'C');
    $pdf->Cell(0, 8, 'Department of Education', 0, 1, 'C');
    $pdf->SetFont('times', 'B', 12);
    $pdf->Cell(0, 8, 'REGION IV-A CALABARZON', 0, 1, 'C');
    $pdf->SetFont('times', '', 12);
    $pdf->Cell(0, 8, 'CITY SCHOOLS DIVISION OF CABUYAO', 0, 1, 'C');
    $pdf->Ln(10);
    
    // Certification title
    $pdf->SetFont('times', 'B', 16);
    $pdf->Cell(0, 10, 'CERTIFICATION', 0, 1, 'C');
    $pdf->Ln(10);
    
    // Calculate totals
    $total_earned = 0;
    $total_enjoyed = 0;
    foreach ($leave_records as $record) {
        $total_earned += $record['earned_leave'];
        $total_enjoyed += $record['enjoyed_leave'];
    }
    $balance = $total_earned - $total_enjoyed;
    
    // Certification text
    $pdf->SetFont('times', '', 12);
    $certification_text = "This is to certify that as per records filed in this office, " . 
                         strtoupper($employee_name) . ", Teacher I of " . $employee_school . 
                         " has " . $balance . " unused service credits as of this date.";
    
    $pdf->MultiCell(0, 8, $certification_text, 0, 'J');
    $pdf->Ln(10);
    
    // Create table header
    $pdf->SetFont('times', 'B', 10);
    $pdf->Cell(50, 8, 'Special Order Number', 1, 0, 'C');
    $pdf->Cell(50, 8, 'Period of Service', 1, 0, 'C');
    $pdf->Cell(45, 8, 'Total Number of Days', 1, 0, 'C');
    $pdf->Ln();
    
    $pdf->Cell(100, 8, '', 0, 0, 'C');
    $pdf->SetFont('times', 'B', 10);
    $pdf->Cell(22, 8, 'Earned', 1, 0, 'C');
    $pdf->Cell(23, 8, 'Enjoyed', 1, 0, 'C');
    $pdf->Ln();
    
    // Table data rows
    $pdf->SetFont('times', '', 10);
    foreach ($leave_records as $record) {
        $pdf->Cell(50, 8, $record['special_order_no'], 1, 0, 'C');
        $pdf->Cell(50, 8, $record['period_service'], 1, 0, 'C');
        $pdf->Cell(22, 8, $record['earned_leave'], 1, 0, 'C');
        $pdf->Cell(23, 8, $record['enjoyed_leave'], 1, 0, 'C');
        $pdf->Ln();
    }
    
    // Total row
    $pdf->SetFont('times', 'B', 10);
    $pdf->Cell(50, 8, 'TOTAL', 1, 0, 'C');
    $pdf->Cell(50, 8, '', 1, 0, 'C');
    $pdf->Cell(22, 8, $total_earned, 1, 0, 'C');
    $pdf->Cell(23, 8, $total_enjoyed, 1, 0, 'C');
    $pdf->Ln();
    
    // Balance row
    $pdf->Cell(100, 8, 'Balance', 1, 0, 'C');
    $pdf->Cell(45, 8, $balance, 1, 0, 'C');
    $pdf->Ln(20);
    
    // Issue date and certification - aligned to the right
    $pdf->SetFont('times', '', 12);
    $pdf->Cell(0, 8, 'Issued this ' . date('jS \d\a\y \o\f F Y') . ' for whatever legal purposes it may serve her.', 0, 1, 'R');
    $pdf->Ln(5);
    
    $pdf->Cell(0, 8, 'Certified Correct:', 0, 1, 'R');
    $pdf->Cell(0, 8, 'For the Schools Division Superintendent:', 0, 1, 'R');
    $pdf->Ln(20);
    
    $pdf->SetFont('times', 'B', 12);
    $pdf->Cell(0, 8, 'JHOANNA M. MANZANERO', 0, 1, 'R');
    $pdf->SetFont('times', '', 12);
    $pdf->Cell(0, 8, 'Administrative Officer IV', 0, 1, 'R');
    $pdf->Ln(15);
    
    // Reference number and contact info
    $pdf->SetFont('times', '', 9);
    $pdf->Cell(0, 5, 'Reference No.: 2026-0122-36-OSDS-PEU SAB', 0, 1, 'C');
    $pdf->Ln(5);
    
    // Contact information
    $pdf->SetFont('times', '', 8);
    $pdf->Cell(0, 4, 'DepED Cabuyao Enterprise Park, Brgy. Banay-Banay, Cabuyao City, Laguna 4025', 0, 1, 'C');
    $pdf->Cell(0, 4, 'Tel. Nos.: (049) 531-4905 / 0919-842-6035 / 0917-628-4756', 0, 1, 'C');
    $pdf->Cell(0, 4, 'Email Address: cabuyao@deped.gov.ph', 0, 1, 'C');
    $pdf->Cell(0, 4, 'Website: www.depedcabuyao.com', 0, 1, 'C');
    
    return $pdf;
}

/**
 * Fallback HTML-based PDF generation
 */
function generateHTMLPDF($employee_name, $employee_school, $leave_records) {
    // Calculate totals
    $total_earned = 0;
    $total_enjoyed = 0;
    foreach ($leave_records as $record) {
        $total_earned += $record['earned_leave'];
        $total_enjoyed += $record['enjoyed_leave'];
    }
    $balance = $total_earned - $total_enjoyed;
    $current_date = date('jS \d\a\y \o\f F Y');
    
    // Generate table rows
    $table_rows = '';
    foreach ($leave_records as $record) {
        $record_balance = $record['earned_leave'] - $record['enjoyed_leave'];
        $table_rows .= <<<HTML
        <tr>
            <td>{$record['special_order_no']}</td>
            <td>{$record['period_service']}</td>
            <td>{$record['earned_leave']}</td>
            <td>{$record['enjoyed_leave']}</td>
            <td>{$record_balance}</td>
        </tr>
HTML;
    }
    
    $html = <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Leave Certification</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 40px; }
        .header { text-align: center; margin-bottom: 30px; }
        .title { font-size: 16px; font-weight: bold; margin: 10px 0; }
        .certification { text-align: center; font-size: 18px; font-weight: bold; margin: 30px 0; }
        .content { text-align: justify; margin: 20px 0; line-height: 1.6; }
        .table { width: 100%; border-collapse: collapse; margin: 20px 0; }
        .table th, .table td { border: 1px solid #000; padding: 8px; text-align: center; }
        .table th { background-color: #f0f0f0; font-weight: bold; }
        .footer { margin-top: 40px; }
        .signature { margin-top: 30px; }
        @media print { body { margin: 20px; } }
    </style>
</head>
<body>
    <div class="header">
        <div>Republic of the Philippines</div>
        <div>Department of Education</div>
        <div class="title">REGION IV-A CALABARZON</div>
        <div>CITY SCHOOLS DIVISION OF CABUYAO</div>
    </div>
    
    <div class="certification">CERTIFICATION</div>
    
    <div class="content">
        This is to certify that as per records filed in this office, 
        <strong>{$employee_name}, Teacher I of {$employee_school}</strong> 
        has {$balance} unused service credits as of this date.
    </div>
    
    <table class="table">
        <tr>
            <th>Special Order Number</th>
            <th>Period of Service</th>
            <th colspan="2">Total Number of Days</th>
            <th>Balance</th>
        </tr>
        <tr>
            <th colspan="2"></th>
            <th>Earned</th>
            <th>Enjoyed</th>
            <th></th>
        </tr>
        {$table_rows}
        <tr>
            <td><strong>TOTAL</strong></td>
            <td></td>
            <td><strong>{$total_earned}</strong></td>
            <td><strong>{$total_enjoyed}</strong></td>
            <td><strong>{$balance}</strong></td>
        </tr>
    </table>
    
    <div style="text-align: right;">
        <p>Issued this {$current_date} for whatever legal purposes it may serve her.</p>
        <p>Certified Correct:</p>
        <p>For the Schools Division Superintendent:</p>
        
        <div class="signature" style="display: inline-block; text-align: center;">
            <p><strong>JHOANNA M. MANZANERO</strong></p>
            <p>Administrative Officer IV</p>
        </div>
    </div>    
        <p style="text-align: center; font-size: 9px; margin-top: 20px;">
            Reference No.: 2026-0122-36-OSDS-PEU SAB
        </p>
        <p style="text-align: center; font-size: 8px;">
            DepED Cabuyao Enterprise Park, Brgy. Banay-Banay, Cabuyao City, Laguna 4025<br>
            Tel. Nos.: (049) 531-4905 / 0919-842-6035 / 0917-628-4756<br>
            Email Address: cabuyao@deped.gov.ph<br>
            Website: www.depedcabuyao.com
        </p>
    </div>
</body>
</html>
HTML;
    
    // Output HTML with print-friendly headers
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="leave_certification_' . $leave_records[0]['employee_no'] . '_' . date('Y-m-d') . '.pdf"');
    
    // Try to use a simple HTML to PDF conversion if available
    if (class_exists('DomPDF')) {
        $dompdf = new DomPDF();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        $dompdf->stream();
    } else {
        // Fallback: output as HTML with print dialog
        echo '<script>window.print();</script>';
        echo $html;
    }
    exit;
}

/**
 * Export leave record to PDF file
 */
function exportLeaveToPDF($conn, $employee_no) {
    // Get all leave records for the employee
    $leave_records = getEmployeeLeaveRecords($conn, $employee_no);
    
    if (empty($leave_records)) {
        die("No leave records found for employee.");
    }
    
    // Get employee info from first record
    $employee_name = $leave_records[0]['name'];
    $employee_school = $leave_records[0]['school'];
    
    $pdf = generatePDFContent($employee_name, $employee_school, $leave_records);
    $filename = "leave_certification_" . $employee_no . "_" . date('Y-m-d') . ".pdf";
    
    // Close and output PDF document
    $pdf->Output($filename, 'D');
    exit;
}

function deleteDirectory($dir) {
    if (is_dir($dir)) {
        $objects = scandir($dir);
        foreach ($objects as $object) {
            if ($object != "." && $object != "..") {
                if (is_dir($dir . "/" . $object)) {
                    deleteDirectory($dir . "/" . $object);
                } else {
                    unlink($dir . "/" . $object);
                }
            }
        }
        rmdir($dir);
    }
}
?>
