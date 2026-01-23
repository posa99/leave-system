<?php
/**
 * TCPDF Installation Script
 * This script will download and install TCPDF library for PDF generation
 */

// Check if TCPDF is already installed
$tcpdf_paths = [
    'vendor/tecnickcom/tcpdf/tcpdf.php',
    'tcpdf/tcpdf.php',
    '../vendor/tecnickcom/tcpdf/tcpdf.php',
    '../tcpdf/tcpdf.php'
];

$tcpdf_found = false;
foreach ($tcpdf_paths as $path) {
    if (file_exists($path)) {
        $tcpdf_found = true;
        echo "<div class='alert alert-success'>TCPDF already found at: $path</div>";
        break;
    }
}

if (!$tcpdf_found) {
    echo "<div class='alert alert-info'>Installing TCPDF library...</div>";
    
    // Create vendor directory structure
    $vendor_dir = 'vendor/tecnickcom/tcpdf';
    if (!file_exists($vendor_dir)) {
        mkdir($vendor_dir, 0755, true);
    }
    
    // Download TCPDF (using a direct download link)
    $tcpdf_url = 'https://github.com/tecnickcom/TCPDF/archive/6.6.5.zip';
    $zip_file = 'tcpdf.zip';
    
    // Download the file
    if (file_put_contents($zip_file, file_get_contents($tcpdf_url))) {
        echo "<div class='alert alert-success'>TCPDF downloaded successfully</div>";
        
        // Extract the ZIP file
        $zip = new ZipArchive();
        if ($zip->open($zip_file) === TRUE) {
            // Extract to vendor directory
            $zip->extractTo('vendor/tecnickcom/');
            $zip->close();
            
            // Rename the extracted folder
            if (file_exists('vendor/tecnickcom/TCPDF-6.6.5')) {
                rename('vendor/tecnickcom/TCPDF-6.6.5', 'vendor/tecnickcom/tcpdf');
                echo "<div class='alert alert-success'>TCPDF installed successfully!</div>";
            }
            
            // Clean up
            unlink($zip_file);
            
        } else {
            echo "<div class='alert alert-danger'>Failed to extract TCPDF ZIP file</div>";
        }
    } else {
        echo "<div class='alert alert-danger'>Failed to download TCPDF. Please install manually.</div>";
        echo "<p>Manual installation steps:</p>";
        echo "<ol>";
        echo "<li>Download TCPDF from: <a href='https://github.com/tecnickcom/TCPDF/releases' target='_blank'>https://github.com/tecnickcom/TCPDF/releases</a></li>";
        echo "<li>Extract to vendor/tecnickcom/tcpdf/</li>";
        echo "<li>Ensure tcpdf.php is in vendor/tecnickcom/tcpdf/</li>";
        echo "</ol>";
    }
}

// Verify installation
$tcpdf_file = 'vendor/tecnickcom/tcpdf/tcpdf.php';
if (file_exists($tcpdf_file)) {
    echo "<div class='alert alert-success'>✓ TCPDF is ready for use!</div>";
    echo "<p>You can now generate PDF certificates from the report page.</p>";
} else {
    echo "<div class='alert alert-warning'>⚠ TCPDF installation incomplete. Please check the error above.</div>";
}

echo "<p><a href='index.php' class='btn btn-primary'>Back to Leave Management System</a></p>";
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TCPDF Installation</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; }
        .alert { padding: 15px; margin: 10px 0; border-radius: 4px; }
        .alert-success { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-info { background-color: #d1ecf1; color: #0c5460; border: 1px solid #bee5eb; }
        .alert-danger { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .alert-warning { background-color: #fff3cd; color: #856404; border: 1px solid #ffeaa7; }
        .btn { padding: 10px 20px; background-color: #007bff; color: white; text-decoration: none; border-radius: 4px; display: inline-block; }
        .btn:hover { background-color: #0056b3; }
    </style>
</head>
<body>
</body>
</html>
