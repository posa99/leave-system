ﬁ# Leave Management System - PDF Export Feature

## Overview
The Leave Management System now supports PDF export for leave certifications, matching the official DepED format as shown in the certification image.

## Features
- **PDF Export**: Generate official leave certifications in PDF format
- **Proper Formatting**: Matches the official DepED certification layout
- **Multiple Export Options**: CSV, DOCX, and PDF formats available
- **Improved UI**: Better button alignment and left-side spacing for system title

## Installation

### Option 1: Automatic TCPDF Installation (Recommended)
1. Navigate to the leave system directory
2. Run the TCPDF installer:
   ```bash
   http://your-domain/leave-system/install-tcpdf.php
   ```
3. Follow the on-screen instructions

### Option 2: Manual TCPDF Installation
1. Download TCPDF from: https://github.com/tecnickcom/TCPDF/releases
2. Extract to `vendor/tecnickcom/tcpdf/`
3. Ensure `tcpdf.php` is accessible at `vendor/tecnickcom/tcpdf/tcpdf.php`

### Option 3: Fallback Mode
If TCPDF is not available, the system will automatically use HTML-based PDF generation with print functionality.

## Usage

### Generating PDF Certifications
1. View leave records by selecting a division
2. Click "View Report" for any record
3. Click "Download PDF" to generate the certification

### Export Options Available
- **PDF**: Official certification format (recommended)
- **CSV**: Data format for spreadsheets
- **DOCX**: Word document format
- **Print**: Browser print option

## PDF Format Features
The generated PDF includes:
- Official DepED header (Republic of the Philippines, Department of Education)
- Region IV-A CALABARZON and City Schools Division of Cabuyao
- Employee certification text with leave balance
- Detailed leave table with Special Order Number, Period of Service, Earned/Enjoyed days
- Total and Balance calculations
- Official signature block (JHOANNA M. MANZANERO, Administrative Officer IV)
- Reference number and contact information
- DepED Cabuyao Enterprise Park address and contact details

## File Structure
```
leave-system/
├── export-functions.php     # Export functions (PDF, CSV, DOCX)
├── report.php              # Report viewing with PDF export
├── install-tcpdf.php       # TCPDF installation script
├── vendor/tecnickcom/tcpdf/ # TCPDF library (after installation)
└── index.php               # Main system interface
```

## Troubleshooting

### PDF Not Working
1. Run the TCPDF installer: `install-tcpdf.php`
2. Check if `vendor/tecnickcom/tcpdf/tcpdf.php` exists
3. Verify PHP has ZIP extension enabled
4. Check file permissions in vendor directory

### Button Alignment Issues
The export buttons are now properly aligned using flexbox layout with consistent spacing and sizing.

### System Title Spacing
The "Leave Management System Employee Leave Request & Tracking" title now has proper left-side padding for better visual hierarchy.

## Dependencies
- PHP 7.0 or higher
- ZIP extension (for TCPDF installation)
- TCPDF library (optional, fallback available)

## Support
For issues or questions:
1. Check the installation logs
2. Verify file permissions
3. Ensure all dependencies are met
4. Test with different browsers if needed
