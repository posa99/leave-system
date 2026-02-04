<?php

class SimplePDFGenerator {
    private $pdf;
    private $pageWidth = 595; // A4 width in points
    private $pageHeight = 842; // A4 height in points
    private $margin = 36; // 0.5 inch margin
    private $contentWidth;
    private $currentY;
    
    public function __construct() {
        $this->contentWidth = $this->pageWidth - (2 * $this->margin);
        $this->currentY = $this->margin;
    }
    
    public function generateLeaveApplicationPDF($record) {
        try {
            // Include the form renderer
            if (!class_exists('CSForm6Renderer')) {
                include 'form-renderer.php';
            }
            $renderer = new CSForm6Renderer($record);
            
            // Set headers
            header('Content-Type: application/pdf');
            header('Content-Disposition: attachment; filename="leave_application_' . $record['id'] . '.pdf"');
            
            // Generate HTML for PDF
            $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Application for Leave</title>
    <style>
        @page {
            size: A4;
            margin: 0.5in;
        }
        body {
            font-family: Times New Roman, serif;
            font-size: 12pt;
            margin: 0;
            padding: 0;
            line-height: 1.2;
        }
        .cs-form-6 {
            width: 100%;
            max-width: 800px;
            margin: 0 auto;
            border: 2px solid #000;
            background: white;
            page-break-inside: avoid;
        }
    </style>
</head>
<body>';
            
            $html .= $renderer->renderForPDF();
            $html .= '</body></html>';
            
            echo $html;
            exit;
        } catch (Exception $e) {
            // Fallback to simple HTML if PDF generation fails
            header('Content-Type: text/html');
            echo '<h2>PDF Generation Error</h2>';
            echo '<p>' . $e->getMessage() . '</p>';
            echo '<p><a href="javascript:history.back()">Go Back</a></p>';
        }
    }
}

?>
