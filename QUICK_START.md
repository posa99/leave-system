# 🚀 Quick Start Guide

## 5-Minute Setup

### Step 1: Database
```bash
mysql -u root < database.sql
```

### Step 2: Verify Configuration
Edit `config.php` and ensure:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'leave_management');
```

### Step 3: Access Application
Open browser: `http://localhost/leave-system/`

### Step 4: Test Installation (Optional)
Open: `http://localhost/leave-system/test-installation.php`

---

## Basic Usage

### 1️⃣ Submit Leave Request
- Fill form on left side
- Click "Submit Leave Request"
- Confirmation message appears

### 2️⃣ View Records
- Select division from dropdown
- Click "View Records"
- See all leave records for that division

### 3️⃣ Generate Report
- Click "View Report" button
- Professional certification displays
- See export options

### 4️⃣ Export/Print
- **CSV**: Download for Excel/Sheets
- **DOCX**: Download Word document
- **Print**: Print from browser

---

## Report Format

The report matches the official DepED certification:
- Republic of the Philippines header
- Department of Education
- REGION IV-A CALABARZON
- CITY SCHOOLS DIVISION OF CABUYAO
- Formal certification text
- Leave summary table
- Authorized officer signature block

---

## Export Options

| Format | Use Case | Compatible With |
|--------|----------|-----------------|
| **CSV** | Data analysis, spreadsheets | Excel, Google Sheets, Numbers |
| **DOCX** | Official documentation, printing | Microsoft Word, Google Docs |
| **HTML** | Browser viewing, web sharing | All modern browsers |
| **Print** | Hardcopy documents | Any printer |

---

## File Structure
```
leave-system/
├── index.php              ← Main application
├── report.php             ← Report generation
├── config.php             ← Database settings
├── database.sql           ← Database setup
├── styles.css             ← Styling
└── [Documentation files]
```

---

## Key Features

✅ Employee leave form submission
✅ Division-based record filtering
✅ Professional report generation
✅ CSV export for analysis
✅ DOCX export for documentation
✅ Print-friendly layout
✅ Input validation
✅ Security protection

---

## Troubleshooting

| Issue | Solution |
|-------|----------|
| Database error | Check credentials in config.php |
| Form won't submit | Fill all required fields |
| Records not showing | Select division and click View |
| Download not working | Check browser download settings |

---

## Support Files

- 📖 **README.md** - Complete documentation
- 📋 **SETUP_GUIDE.md** - Detailed setup instructions
- 📝 **CHANGES.md** - All improvements and fixes

---

## Next Steps

1. ✅ Set up database
2. ✅ Configure database credentials
3. ✅ Access application
4. ✅ Submit a test leave request
5. ✅ Generate and export a report
6. ✅ Review generated files

---

**Ready to go!** 🎉

For detailed information, see README.md or SETUP_GUIDE.md
