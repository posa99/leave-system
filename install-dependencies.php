<?php
/**
 * Dependency Installation Helper
 * This script helps install required PHP packages for the leave system
 */

echo "Leave Management System - Dependency Installer\n";
echo "==============================================\n\n";

// Check if Composer is installed
if (!shell_exec('which composer')) {
    echo "ERROR: Composer is not installed. Please install Composer first.\n";
    echo "Visit: https://getcomposer.org/download/\n";
    exit(1);
}

// Get the current directory
$dir = __DIR__;

echo "Installing dependencies in: $dir\n\n";

// Run composer install
echo "Running 'composer install'...\n";
$output = [];
$return_var = 0;
exec("cd '$dir' && composer install 2>&1", $output, $return_var);

if ($return_var === 0) {
    echo "✓ Dependencies installed successfully!\n\n";
} else {
    echo "✗ Error installing dependencies:\n";
    echo implode("\n", $output) . "\n";
    exit(1);
}

echo "Setup Complete!\n";
echo "You can now use the leave system with export functionality.\n";
?>
