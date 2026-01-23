<?php
/**
 * Quick Installation Test
 * Run this file to verify all components are working
 */

echo "═══════════════════════════════════════════════════════════\n";
echo "  Leave Management System - Installation Test\n";
echo "═══════════════════════════════════════════════════════════\n\n";

$errors = [];
$warnings = [];
$success = [];

// Test 1: PHP Version
echo "[1/7] Checking PHP Version... ";
if (version_compare(PHP_VERSION, '7.2.0') >= 0) {
    echo "✓\n";
    $success[] = "PHP " . PHP_VERSION . " (Required: 7.2+)";
} else {
    echo "✗\n";
    $errors[] = "PHP version " . PHP_VERSION . " is too old. Required: 7.2+";
}

// Test 2: MySQL Extension
echo "[2/7] Checking MySQL Extension... ";
if (extension_loaded('mysqli')) {
    echo "✓\n";
    $success[] = "MySQLi extension loaded";
} else {
    echo "✗\n";
    $errors[] = "MySQLi extension not loaded";
}

// Test 3: Database Connection
echo "[3/7] Testing Database Connection... ";
require_once 'config.php';
$conn_test = @new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn_test->connect_error) {
    echo "✗\n";
    $errors[] = "Database connection failed: " . $conn_test->connect_error;
} else {
    echo "✓\n";
    $success[] = "Connected to database: " . DB_NAME;
    $conn_test->close();
}

// Test 4: Required Tables
echo "[4/7] Checking Database Tables... ";
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$tables = ['employees', 'leave_forms', 'divisions'];
$missing_tables = [];
foreach ($tables as $table) {
    $result = $conn->query("SHOW TABLES LIKE '$table'");
    if ($result->num_rows == 0) {
        $missing_tables[] = $table;
    }
}

if (empty($missing_tables)) {
    echo "✓\n";
    $success[] = "All required tables exist";
} else {
    echo "⚠\n";
    $warnings[] = "Missing tables: " . implode(", ", $missing_tables);
}

// Test 5: File Permissions
echo "[5/7] Checking File Permissions... ";
$files_ok = true;
$test_files = ['index.php', 'report.php', 'config.php', 'database.sql'];
foreach ($test_files as $file) {
    if (!file_exists($file)) {
        $files_ok = false;
        $errors[] = "Missing file: $file";
    }
}

if ($files_ok) {
    echo "✓\n";
    $success[] = "All required files present";
} else {
    echo "✗\n";
}

// Test 6: PHP Extensions for Export
echo "[6/7] Checking Export Dependencies... ";
$export_ok = true;
if (extension_loaded('zip')) {
    $success[] = "ZIP extension loaded (DOCX export ready)";
} else {
    $warnings[] = "ZIP extension not loaded (DOCX export requires Composer)";
}

if (class_exists('ZipArchive')) {
    $export_ok = true;
} else {
    $warnings[] = "ZipArchive class not available";
}

if ($export_ok) {
    echo "✓\n";
} else {
    echo "⚠\n";
}

// Test 7: Composer Dependencies
echo "[7/7] Checking Composer Packages... ";
if (file_exists('vendor/autoload.php')) {
    echo "✓\n";
    $success[] = "Composer packages installed";
} else {
    echo "⚠\n";
    $warnings[] = "Composer not installed (optional - use built-in functions)";
}

// Display Results
echo "\n═══════════════════════════════════════════════════════════\n";
echo "  TEST RESULTS\n";
echo "═══════════════════════════════════════════════════════════\n\n";

if (!empty($success)) {
    echo "✓ SUCCESS (" . count($success) . "):\n";
    foreach ($success as $msg) {
        echo "  • $msg\n";
    }
    echo "\n";
}

if (!empty($warnings)) {
    echo "⚠ WARNINGS (" . count($warnings) . "):\n";
    foreach ($warnings as $msg) {
        echo "  • $msg\n";
    }
    echo "\n";
}

if (!empty($errors)) {
    echo "✗ ERRORS (" . count($errors) . "):\n";
    foreach ($errors as $msg) {
        echo "  • $msg\n";
    }
    echo "\n";
}

// Final Status
echo "═══════════════════════════════════════════════════════════\n";
if (empty($errors)) {
    echo "  ✓ Installation test PASSED\n";
    echo "  Your system is ready to use the Leave Management System\n";
    echo "\n  Next Steps:\n";
    echo "  1. Open http://localhost/leave-system/ in your browser\n";
    echo "  2. Submit a leave request from the form\n";
    echo "  3. Filter by division to view records\n";
    echo "  4. Click 'View Report' to generate a certification\n";
    echo "  5. Use export buttons to download as CSV or DOCX\n";
} else {
    echo "  ✗ Installation test FAILED\n";
    echo "  Please fix the errors above before using the system\n";
}
echo "═══════════════════════════════════════════════════════════\n\n";
?>
