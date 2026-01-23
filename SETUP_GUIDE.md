# Leave Management System - Setup Guide

## Features
✅ Employee leave request form submission
✅ Leave records management by division
✅ Professional certification report generation (matching DepED format)
✅ Export reports as **CSV** format
✅ Export reports as **DOCX** (Word document) format
✅ Print-friendly report layout
✅ Input validation and error handling

## Prerequisites
- PHP 7.2 or higher
- MySQL/MariaDB
- Composer (for PHP package management)
- XAMPP or similar local server

## Installation Steps

### 1. Database Setup
```bash
# Import the database schema
# Open phpMyAdmin and run the SQL from database.sql
# OR use command line:
mysql -u root < database.sql
```

### 2. Install PHP Dependencies
```bash
# Navigate to the project directory
cd /Applications/XAMPP/xamppfiles/htdocs/leave-system

# Install Composer dependencies
composer install

# OR use the helper script
php install-dependencies.php
```

### 3. Configure Database
Edit `config.php` and update database credentials if needed:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'leave_management');
```

### 4. Access the Application
Open your browser and navigate to:
```
http://localhost/leave-system/
```

## File Structure
```
leave-system/
├── index.php                 # Main application page
├── config.php               # Database configuration
├── report.php               # Report generation & export
├── database.sql             # Database schema
├── styles.css               # Styling
├── composer.json            # PHP dependencies
└── install-dependencies.php # Helper script
```

## How to Use

### Submit Leave Form
1. Fill in the employee information
2. Select division
3. Enter leave details (earned, enjoyed)
4. Submit the form

### View Leave Records
1. Select a division from the dropdown
2. Click "View Records"
3. Records matching the division will be displayed

### Generate & Export Reports
1. Click "View Report" in the Actions column
2. On the report page, you can:
   - **View HTML Report** - Display in browser
   - **Download CSV** - Export data for spreadsheets
   - **Download DOCX** - Export as Word document
   - **Print Report** - Print directly to printer

## Export Formats

### CSV Format
- Contains all leave details in comma-separated values
- Compatible with Excel, Google Sheets, and other spreadsheet applications
- File naming: `leave_certification_[employee_no]_[date].csv`

### DOCX Format
- Professional Word document with DepED certification format
- Includes header with department information
- Formatted leave details table
- Signature block area
- File naming: `leave_certification_[employee_no]_[date].docx`

## Fixes Applied
✅ Fixed unvalidated POST request data (added isset() checks)
✅ Added proper input validation for required fields
✅ Added error handling for failed database queries
✅ Escaped all database output to prevent XSS attacks
✅ Added action column to records table for easy report access
✅ Improved error messages with proper HTML escaping

## Troubleshooting

### "Connection failed" Error
- Check if MySQL is running
- Verify database credentials in config.php
- Ensure database exists: `leave_management`

### "Class not found" Error
- Run: `composer install`
- Verify `vendor/` directory exists

### Report Download Issues
- Check browser download settings
- Ensure PHP script has write permissions
- Clear browser cache and try again

## Security Notes
- All user inputs are escaped using `real_escape_string()`
- All outputs are escaped using `htmlspecialchars()`
- Database uses parameterized queries where applicable
- File exports are generated dynamically with no storage

## Support
For issues or questions, please check:
1. Database connectivity
2. File permissions
3. PHP version compatibility
4. Composer installation status
