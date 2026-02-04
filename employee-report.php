<?php
include 'config.php';
include 'pdf-generator.php';
include 'form-renderer.php';

// Performance optimizations
header('Cache-Control: public, max-age=300');
header('X-Content-Type: text/html; charset=UTF-8');

// Get parameters
$employee_id = isset($_GET['employee_id']) ? (int)$_GET['employee_id'] : 0;
$leave_id = isset($_GET['leave_id']) ? (int)$_GET['leave_id'] : 0;
$export_format = isset($_GET['export']) ? $_GET['export'] : '';
$category_filter = isset($_GET['category']) ? $_GET['category'] : '';

// Fast employee fetching with session caching
$employees_cache_key = 'employees_' . md5('employee_list');
$employees = [];

// Check if we have cached data in session
session_start();
if (isset($_SESSION[$employees_cache_key])) {
    $employees = $_SESSION[$employees_cache_key];
    // Check if cache is expired (5 minutes)
    if (isset($_SESSION[$employees_cache_key . '_time']) && (time() - $_SESSION[$employees_cache_key . '_time']) > 300) {
        // Refresh cache if expired
        unset($_SESSION[$employees_cache_key]);
        unset($_SESSION[$employees_cache_key . '_time']);
        $employees_query = "SELECT DISTINCT name, office, position, category, department FROM leave_forms WHERE name != '' ORDER BY department, category, name";
        $employees_result = $conn->query($employees_query);
        if ($employees_result) {
            while ($row = $employees_result->fetch_assoc()) {
                $employees[] = $row;
            }
        }
        $_SESSION[$employees_cache_key] = $employees;
        $_SESSION[$employees_cache_key . '_time'] = time();
    }
} else {
    $employees_query = "SELECT DISTINCT name, office, position, category, department FROM leave_forms WHERE name != '' ORDER BY department, category, name";
    $employees_result = $conn->query($employees_query);
    if ($employees_result) {
        while ($row = $employees_result->fetch_assoc()) {
            $employees[] = $row;
        }
    }
    // Cache in session for 5 minutes
    $_SESSION[$employees_cache_key] = $employees;
    $_SESSION[$employees_cache_key . '_time'] = time();
}

// Filter by category if specified
if (!empty($category_filter)) {
    $employees = array_filter($employees, function($emp) use ($category_filter) {
        return $emp['category'] === $category_filter;
    });
}

// Get selected employee's leave records
$leave_records = [];
$selected_employee = null;

if ($employee_id > 0 && isset($employees[$employee_id])) {
    $selected_employee = $employees[$employee_id];
    
    // Use prepared statement for security and performance
    $records_query = "SELECT * FROM leave_forms WHERE name = ? ORDER BY date_of_filing DESC LIMIT 10";
    $stmt = $conn->prepare($records_query);
    $stmt->bind_param("s", $selected_employee['name']);
    $stmt->execute();
    $records_result = $stmt->get_result();
    
    if ($records_result) {
        while ($row = $records_result->fetch_assoc()) {
            $leave_records[] = $row;
        }
    }
}

// Handle export requests
if ($export_format && $leave_id > 0) {
    $record_query = "SELECT * FROM leave_forms WHERE id = ? LIMIT 1";
    $stmt = $conn->prepare($record_query);
    $stmt->bind_param("i", $leave_id);
    $stmt->execute();
    $record_result = $stmt->get_result();
    
    if ($record_result && $record_result->num_rows > 0) {
        $record = $record_result->fetch_assoc();
        
        if ($export_format === 'excel') {
            exportToExcel($record);
        } elseif ($export_format === 'pdf') {
            $pdfGenerator = new SimplePDFGenerator();
            $pdfGenerator->generateLeaveApplicationPDF($record);
        }
    }
}

function exportToExcel($record) {
    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="leave_application_' . $record['id'] . '.xls"');
    
    echo <<<EXCEL
<html>
<head>
    <meta charset="UTF-8">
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
        @media print {
            body { -webkit-print-color-adjust: exact; }
        }
    </style>
</head>
<body>
EXCEL;

    // Use the new form renderer
    $renderer = new CSForm6Renderer($record);
    echo $renderer->renderForExcel();
    
    echo '</body></html>';
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Leave Report</title>
    <link rel="stylesheet" href="styles.css">
    <style>
        /* Performance optimizations */
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            font-family: 'Inter', sans-serif;
        }
        
        .form-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 1rem;
        }
        
        /* Fast loading styles */
        .employee-selector {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            animation: slideDown 0.3s ease;
        }
        
        @keyframes slideDown {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .form-grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .form-grid-3 {
            display: grid;
            grid-template-columns: 1fr 1fr 1fr;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .btn-refresh {
            padding: 0.75rem 1rem;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
        }
        
        .btn-refresh:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.3);
        }
        
        .form-group {
            margin-bottom: 1rem;
        }
        
        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #374151;
        }
        
        .form-input {
            width: 100%;
            padding: 0.75rem 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.875rem;
            transition: all 0.2s ease;
            background: white;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        .leave-records {
            background: white;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .record-item {
            padding: 1rem;
            border: 1px solid #e5e7eb;
            border-radius: 8px;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.2s ease;
            background: white;
        }
        
        .record-item:hover {
            border-color: #667eea;
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.15);
            transform: translateY(-2px);
        }
        
        .record-item.active {
            border-color: #667eea;
            background: linear-gradient(135deg, #f3f4f6 0%, #e5e7eb 100%);
            box-shadow: 0 4px 12px rgba(102, 126, 234, 0.2);
        }
        
        .record-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 0.5rem;
        }
        
        .record-title {
            font-weight: 600;
            color: #1f2937;
            font-size: 1rem;
        }
        
        .record-meta {
            color: #6b7280;
            font-size: 0.875rem;
        }
        
        .record-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-export {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
        }
        
        .btn-excel {
            background: #10b981;
            color: white;
        }
        
        .btn-excel:hover {
            background: #059669;
            transform: translateY(-1px);
        }
        
        .btn-pdf {
            background: #dc2626;
            color: white;
        }
        
        .btn-pdf:hover {
            background: #b91c1c;
            transform: translateY(-1px);
        }
        
        .report-viewer {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            min-height: 600px;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .export-buttons {
            display: flex;
            gap: 1rem;
            margin-bottom: 1.5rem;
            justify-content: center;
        }
        
        .btn-primary {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 8px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(102, 126, 234, 0.3);
        }
        
        .message {
            padding: 1rem 1.5rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }
        
        .message-info {
            background: #dbeafe;
            color: #1e40af;
            border: 1px solid #3b82f6;
        }
        
        .loading {
            opacity: 0.6;
            pointer-events: none;
            position: relative;
        }
        
        .loading::after {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 20px;
            height: 20px;
            border: 2px solid #667eea;
            border-top: 2px solid transparent;
            border-radius: 50%;
            animation: spin 1s linear infinite;
            transform: translate(-50%, -50%);
        }
        
        @keyframes spin {
            0% { transform: translate(-50%, -50%) rotate(0deg); }
            100% { transform: translate(-50%, -50%) rotate(360deg); }
        }
        
        /* Responsive design */
        @media (max-width: 768px) {
            .form-container {
                padding: 0.5rem;
            }
            
            .form-grid-2 {
                grid-template-columns: 1fr;
            }
            
            .record-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 0.5rem;
            }
            
            .record-actions {
                margin-top: 0.5rem;
            }
            
            .export-buttons {
                flex-direction: column;
            }
        }
        
        /* Performance metrics */
        .performance-info {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 1rem;
            margin: 1rem 0;
            font-family: monospace;
            font-size: 0.75rem;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <!-- Header -->
        <header class="form-header">
            <div class="header-content">
                <h1>Employee Leave Reports</h1>
                <p class="header-subtitle">Real-time Employee Data Management</p>
                <div class="form-meta">
                    <div class="meta-item">
                        <span>Reports</span>
                        <span>Employee Leave Management</span>
                    </div>
                    <div class="meta-item">
                        <span>Performance</span>
                        <span>Optimized & Fast</span>
                    </div>
                    <div class="meta-item">
                        <button onclick="location.reload()" style="background: #667eea; color: white; border: none; padding: 5px 10px; border-radius: 4px; cursor: pointer; font-size: 12px;">
                            🔄 Refresh
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="form-nav">
            <a href="application-form.php" class="nav-btn">Application Form</a>
            <a href="simple-report.php" class="nav-btn">Reports</a>
            <a href="employee-report.php" class="nav-btn active">Employee Reports</a>
            <a href="auto-remove-duplicates.php" class="nav-btn">Manage Records</a>
        </nav>

        <!-- Employee Selector -->
        <section class="employee-selector">
            <div class="section-header">
                <div class="section-number">1</div>
                <h2 class="section-title">Select Employee</h2>
            </div>
            
            <form method="GET" class="leave-form" id="employeeForm">
                <div class="form-grid-3">
                    <div class="form-group">
                        <label class="form-label" for="employee_id">Choose Employee</label>
                        <select name="employee_id" id="employee_id" class="form-input" onchange="loadEmployeeReports(this.value)">
                            <option value="">Select an employee...</option>
                            <?php 
                            $current_dept = '';
                            foreach ($employees as $index => $employee): 
                                if ($current_dept !== $employee['department']):
                                    if ($current_dept !== '') echo '</optgroup>';
                                    $current_dept = $employee['department'];
                                    echo '<optgroup label="' . htmlspecialchars($current_dept) . '">';
                                endif;
                            ?>
                                <option value="<?php echo $index; ?>" <?php echo ($employee_id === $index) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($employee['name']); ?> 
                                    (<?php echo htmlspecialchars($employee['category']); ?>)
                                </option>
                            <?php endforeach; ?>
                            <?php if ($current_dept !== '') echo '</optgroup>'; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="category_filter">Filter by Category</label>
                        <select id="category_filter" class="form-input" onchange="filterByCategory(this.value)">
                            <option value="">All Categories</option>
                            <?php 
                            $categories = array_unique(array_column($employees, 'category'));
                            foreach ($categories as $category): 
                            ?>
                                <option value="<?php echo htmlspecialchars($category); ?>" <?php echo ($category_filter === $category) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Actions</label>
                        <button type="button" onclick="location.reload()" class="btn-refresh">
                            🔄 Refresh Data
                        </button>
                    </div>
                </div>
            </form>
        </section>

        <?php if ($selected_employee && !empty($leave_records)): ?>
            <!-- Leave Records -->
            <section class="leave-records">
                <div class="section-header">
                    <div class="section-number">2</div>
                    <h2 class="section-title">Leave Applications for <?php echo htmlspecialchars($selected_employee['name']); ?></h2>
                </div>
                
                <div class="record-count">
                    <p><strong>Total Records:</strong> <?php echo count($leave_records); ?></p>
                </div>
                
                <?php foreach ($leave_records as $record): ?>
                    <div class="record-item <?php echo ($leave_id === $record['id']) ? 'active' : ''; ?>" 
                         onclick="selectRecord(<?php echo $record['id']; ?>)">
                        <div class="record-header">
                            <div>
                                <div class="record-title"><?php echo htmlspecialchars($record['leave_type']); ?></div>
                                <div class="record-meta">
                                    Filed: <?php echo date('M d, Y', strtotime($record['date_of_filing'])); ?> | 
                                    Days: <?php echo $record['number_of_days']; ?> | 
                                    Status: <?php echo ucfirst($record['status']); ?> |
                                    Salary: ₱<?php echo number_format($record['salary'], 2); ?>
                                </div>
                            </div>
                            <div class="record-actions">
                                <a href="employee-report.php?employee_id=<?php echo $employee_id; ?>&leave_id=<?php echo $record['id']; ?>&export=excel" 
                                   class="btn-export btn-excel" onclick="event.stopPropagation()">Excel</a>
                                <a href="employee-report.php?employee_id=<?php echo $employee_id; ?>&leave_id=<?php echo $record['id']; ?>&export=pdf" 
                                   class="btn-export btn-pdf" onclick="event.stopPropagation()">PDF</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </section>

            <?php if ($leave_id > 0): ?>
                <!-- Export Buttons -->
                <div class="export-buttons">
                    <a href="employee-report.php?employee_id=<?php echo $employee_id; ?>&leave_id=<?php echo $leave_id; ?>&export=excel" 
                       class="btn-primary">
                        <span>📊</span>
                        <span>Export to Excel</span>
                    </a>
                    <a href="employee-report.php?employee_id=<?php echo $employee_id; ?>&leave_id=<?php echo $leave_id; ?>&export=pdf" 
                       class="btn-primary">
                        <span>📄</span>
                        <span>Export to PDF</span>
                    </a>
                </div>

                <!-- Report Viewer -->
                <section class="report-viewer">
                    <div class="section-header">
                        <div class="section-number">3</div>
                        <h2 class="section-title">Application for Leave - Preview</h2>
                    </div>
                    
                    <?php
                    // Get the selected record
                    $selected_record = null;
                    foreach ($leave_records as $record) {
                        if ($record['id'] == $leave_id) {
                            $selected_record = $record;
                            break;
                        }
                    }
                    
                    if ($selected_record) {
                        $renderer = new CSForm6Renderer($selected_record);
                        echo $renderer->renderForm();
                    }
                    ?>
                </section>
            <?php endif; ?>
        <?php elseif ($selected_employee): ?>
            <div class="message message-info">
                <span>ℹ️</span>
                <span>No leave applications found for <?php echo htmlspecialchars($selected_employee['name']); ?>.</span>
            </div>
        <?php else: ?>
            <div class="message message-info">
                <span>ℹ️</span>
                <span>Please select an employee to view their leave applications.</span>
            </div>
        <?php endif; ?>

        <!-- Performance Metrics -->
        <div class="performance-info">
            <h4>Performance Metrics:</h4>
            <p>Load Time: <span id="load-time">Calculating...</span></p>
            <p>Memory Usage: <span id="memory-usage">Calculating...</span></p>
            <p>Records Loaded: <?php echo count($leave_records); ?></p>
            <p>Cache Status: <?php echo (isset($_SESSION[$employees_cache_key]) ? '✅ Active' : '❌ Inactive'); ?></p>
            <p>Cache Time: <?php echo isset($_SESSION[$employees_cache_key . '_time']) ? date('H:i:s', $_SESSION[$employees_cache_key . '_time']) : 'N/A'; ?></p>
        </div>
    </div>

    <script>
        // Performance monitoring
        const startTime = performance.now();
        
        // Fast employee loading
        function loadEmployeeReports(employeeId) {
            const form = document.getElementById('employeeForm');
            form.classList.add('loading');
            
            // Add loading state to form
            setTimeout(() => {
                form.submit();
            }, 100);
        }
        
        // Fast category filtering
        function filterByCategory(category) {
            const form = document.getElementById('employeeForm');
            const currentUrl = new URL(window.location);
            
            if (category) {
                currentUrl.searchParams.set('category', category);
            } else {
                currentUrl.searchParams.delete('category');
            }
            
            currentUrl.searchParams.delete('employee_id'); // Reset employee selection
            window.location.href = currentUrl.toString();
        }
        
        // Fast record selection
        function selectRecord(recordId) {
            const url = new URL(window.location);
            url.searchParams.set('leave_id', recordId);
            
            // Add loading state
            document.querySelectorAll('.record-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Show loading state
            event.currentTarget.classList.add('loading');
            
            setTimeout(() => {
                window.location.href = url.toString();
            }, 100);
        }
        
        // Performance tracking
        window.addEventListener('load', () => {
            const loadTime = performance.now() - startTime;
            document.getElementById('load-time').textContent = loadTime + 'ms';
            
            // Track memory usage
            if (performance.memory) {
                const memoryUsage = Math.round(performance.memory.usedJSHeapSize / 1048576);
                document.getElementById('memory-usage').textContent = memoryUsage + 'MB';
            }
        });
        
        // Auto-refresh disabled for better user experience
        // let refreshInterval;
        
        // function startAutoRefresh() {
        //     refreshInterval = setInterval(() => {
        //         if (!document.hidden) {
        //             window.location.reload();
        //         }
        //     }, 30000);
        // }
        
        // function stopAutoRefresh() {
        //     if (refreshInterval) {
        //         clearInterval(refreshInterval);
        //     }
        // }
        
        // // Start auto-refresh
        // startAutoRefresh();
        
        // // Stop auto-refresh when page is hidden
        // document.addEventListener('visibilitychange', () => {
        //     if (document.hidden) {
        //         stopAutoRefresh();
        //     } else {
        //         startAutoRefresh();
        //     }
        // });
        
        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            // Ctrl+R to refresh
            if (e.ctrlKey && e.key === 'r') {
                e.preventDefault();
                window.location.reload();
            }
            
            // Escape to clear selection
            if (e.key === 'Escape') {
                const url = new URL(window.location);
                url.searchParams.delete('employee_id');
                url.searchParams.delete('leave_id');
                window.location.href = url.toString();
            }
        });
        
        // Add smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth' });
                }
            });
        });
        
        // Initialize form
        document.addEventListener('DOMContentLoaded', function() {
            // Show employee details when selected
            const employeeSelect = document.getElementById('employee_id');
            if (employeeSelect && employeeSelect.value) {
                employeeSelect.dispatchEvent(new Event('change'));
            }
        });
    </script>
    
    <script src="navigation-throttle-silent.js"></script>
</body>
</html>
