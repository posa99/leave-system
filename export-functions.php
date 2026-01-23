<?php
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
    $temp_dir = sys_get_temp_dir() . '/docx_' . uniqid();
    mkdir($temp_dir);
    mkdir($temp_dir . '/word');
    mkdir($temp_dir . '/_rels');
    mkdir($temp_dir . '/word/_rels');
    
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
