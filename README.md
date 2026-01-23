# Leave Management System

A professional Leave Management System for educational institutions based on the DepED (Department of Education) certification format. Features employee leave tracking, report generation, and multi-format export capabilities.

## ✨ Features

- ✅ **Employee Leave Form** - Submit and track leave requests
- ✅ **Division-based Filtering** - View records by organizational division
- ✅ **Professional Report Generation** - Matches official DepED certification format
- ✅ **CSV Export** - Export data for spreadsheet analysis
- ✅ **DOCX Export** - Export as formatted Word documents
- ✅ **Print Support** - Print-friendly report layout
- ✅ **Input Validation** - Comprehensive error checking
- ✅ **Security** - SQL injection and XSS protection
- ✅ **Responsive Design** - Mobile, tablet, and desktop support
## System Requirements

- **PHP**: 7.2 or higher
- **MySQL/MariaDB**: 5.7 or higher
- **Server**: XAMPP, WAMP, or LAMP stack
- **Composer**: For PHP dependency management (optional)

## Quick Start

### 1. Database Setup
```bash
# Import the database schema
mysql -u root < database.sql
```

### 2. Install Dependencies (Optional)
```bash
cd /path/to/leave-system
composer install
```

### 3. Configure Database
Edit `config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'leave_management');
```

### 4. Access Application
```
http://localhost/leave-system/
```

## Project Files

```
leave-system/
├── index.php                 # Main application interface
├── report.php                # Report generation & export
├── config.php                # Database configuration
├── export-functions.php      # Export utility functions
├── install-dependencies.php  # Composer helper
├── database.sql              # Database schema
├── styles.css                # Application styling
├── composer.json             # PHP dependencies
├── SETUP_GUIDE.md           # Detailed setup instructions
└── README.md                # This file
```

## Usage Guide

### Submit Leave Request
1. Fill in Employee Name
2. Select School/Department
3. Enter Employee Number
4. Choose Division
5. Enter Special Order Number (optional)
6. Input Earned Leave days
7. Input Enjoyed Leave days
8. Enter Period of Service
9. Click "Submit Leave Request"

### View Leave Records
1. Select a Division from dropdown
2. Click "View Records"
3. All records for that division display in table
4. Click "View Report" to generate certification

### Generate & Export Reports

**HTML Report**
- Professional formatted report in browser
- Matches DepED certification layout

**Download CSV**
- Comma-separated values format
- Compatible with Excel, Google Sheets
- Easy for data analysis

**Download DOCX**
- Microsoft Word format
- Professional document with branding
- Ready to print or sign

**Print Report**
- Optimized print layout
- Professional appearance

## Fixed Issues

1. ✅ **Unvalidated POST Data** - Added `isset()` checks on all inputs
2. ✅ **Missing Error Handling** - Proper error messages and validation
3. ✅ **XSS Vulnerabilities** - All outputs properly escaped
4. ✅ **Database Errors** - Improved SQL error handling
5. ✅ **Missing Report Functionality** - Complete report generation system
6. ✅ **No Export Options** - CSV and DOCX export implemented

## Security Features

- SQL Injection Prevention: Uses `real_escape_string()`
- XSS Prevention: All outputs escaped with `htmlspecialchars()`
- Input Validation: Required fields checked before processing
- Error Handling: Graceful error messages without exposing details
- No File Storage: Exports generated on-the-fly

## Export Formats

### CSV Format
- Compatible with Excel, Google Sheets, Numbers
- Includes all employee and leave information
- Ready for data analysis

### DOCX Format
- Professional Word document
- DepED header and formatting
- Signature block included
- Ready to print or email

## Troubleshooting

### "Connection failed" Error
- Check if MySQL is running
- Verify database credentials in config.php
- Ensure database exists: leave_management

### Report Download Issues
- Clear browser cache
- Check PHP memory limit
- Verify write permissions

### "Class not found" Error
```bash
# Install dependencies
composer install
```

## Database Tables

**employees** - Employee information
**leave_forms** - Leave request submissions
**divisions** - Organizational divisions

## Support

Check SETUP_GUIDE.md for detailed instructions or review error messages for specific issues.

## License

This project is proprietary software. All rights reserved.
