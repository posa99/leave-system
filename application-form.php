<?php
 session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

include 'config.php';

// Fetch offices for dropdown
$offices = array();
$offices_query = "SELECT DISTINCT office FROM leave_forms WHERE office IS NOT NULL AND office != '' 
                 UNION SELECT DISTINCT office FROM employees WHERE office IS NOT NULL AND office != '' 
                 ORDER BY office";
$offices_result = $conn->query($offices_query);
if ($offices_result) {
    while ($row = $offices_result->fetch_assoc()) {
        $offices[] = $row['office'];
    }
}

// Fetch positions for dropdown
$positions = array();
$positions_query = "SELECT DISTINCT position FROM leave_forms WHERE position IS NOT NULL AND position != '' ORDER BY position";
$positions_result = $conn->query($positions_query);
if ($positions_result) {
    while ($row = $positions_result->fetch_assoc()) {
        $positions[] = $row['position'];
    }
}

// Fetch salary choices
$salary_choices = array();
$salary_query = "SELECT DISTINCT category, position_level, min_salary, max_salary FROM salary_choices ORDER BY category, position_level";
$salary_result = $conn->query($salary_query);
if ($salary_result) {
    while ($row = $salary_result->fetch_assoc()) {
        $salary_choices[] = $row;
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // CSRF Protection
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("Security error: Invalid CSRF token");
    }

    // Collect and validate form data
    $office = isset($_POST['office']) ? trim($_POST['office']) : '';
    $name_last = isset($_POST['name_last']) ? trim($_POST['name_last']) : '';
    $name_first = isset($_POST['name_first']) ? trim($_POST['name_first']) : '';
    $name_middle = isset($_POST['name_middle']) ? trim($_POST['name_middle']) : '';
    $date_of_filing = isset($_POST['date_of_filing']) ? $_POST['date_of_filing'] : date('Y-m-d');
    $position = isset($_POST['position']) ? trim($_POST['position']) : '';
    $salary = isset($_POST['salary']) ? trim($_POST['salary']) : '';
    $custom_salary = isset($_POST['custom_salary']) ? trim($_POST['custom_salary']) : '';
    
    // Handle custom salary
    if ($salary === 'custom' && !empty($custom_salary)) {
        $salary = $custom_salary;
    }
    
    // Determine category and department
    $category = '';
    $department = $office;
    
    // Auto-categorize based on position
    if (stripos($position, 'teacher') !== false || stripos($position, 'instructor') !== false || stripos($position, 'professor') !== false) {
        $category = 'Teaching Staff';
    } elseif (stripos($position, 'head') !== false || stripos($position, 'principal') !== false || stripos($position, 'director') !== false || stripos($position, 'administrator') !== false) {
        $category = 'Administrative';
    } elseif (stripos($position, 'counselor') !== false || stripos($position, 'staff') !== false || stripos($position, 'clerk') !== false || stripos($position, 'assistant') !== false) {
        $category = 'Support Staff';
    } else {
        $category = 'Others';
    }
    
    // Leave details
    $leave_type = isset($_POST['leave_type']) ? $_POST['leave_type'] : '';
    $leave_type_others = isset($_POST['leave_type_others']) ? trim($_POST['leave_type_others']) : '';
    
    // Conditional leave details
    $vacation_within = isset($_POST['vacation_within']) ? trim($_POST['vacation_within']) : '';
    $vacation_abroad = isset($_POST['vacation_abroad']) ? trim($_POST['vacation_abroad']) : '';
    $sick_hospital = isset($_POST['sick_hospital']) ? trim($_POST['sick_hospital']) : '';
    $sick_outpatient = isset($_POST['sick_outpatient']) ? trim($_POST['sick_outpatient']) : '';
    $women_illness = isset($_POST['women_illness']) ? trim($_POST['women_illness']) : '';
    
    // Study leave purposes
    $study_purpose = isset($_POST['study_purpose']) ? implode(', ', $_POST['study_purpose']) : '';
    
    // Other purposes
    $other_purpose = isset($_POST['other_purpose']) ? implode(', ', $_POST['other_purpose']) : '';
    
    // Leave duration
    $number_of_days = isset($_POST['number_of_days']) ? intval($_POST['number_of_days']) : 0;
    $start_date = isset($_POST['start_date']) ? $_POST['start_date'] : '';
    $end_date = isset($_POST['end_date']) ? $_POST['end_date'] : '';
    $commutation = isset($_POST['commutation']) ? $_POST['commutation'] : 'Not Requested';
    $applicant_signature = isset($_POST['applicant_signature']) ? trim($_POST['applicant_signature']) : '';
    
    // Validation
    $errors = array();
    
    if (empty($office)) $errors[] = 'Office/Department is required';
    if (empty($name_last)) $errors[] = 'Last name is required';
    if (empty($name_first)) $errors[] = 'First name is required';
    if (empty($position)) $errors[] = 'Position is required';
    if (empty($salary)) $errors[] = 'Salary is required';
    if (empty($leave_type)) $errors[] = 'Leave type is required';
    if (empty($number_of_days)) $errors[] = 'Number of days is required';
    if (empty($start_date)) $errors[] = 'Start date is required';
    if (empty($end_date)) $errors[] = 'End date is required';
    if (empty($applicant_signature)) $errors[] = 'Applicant signature is required';

    // Date Range Validation
    if (!empty($start_date) && !empty($end_date)) {
        if (strtotime($start_date) > strtotime($end_date)) {
            $errors[] = 'Start date cannot be later than end date';
        }
    }
    
    // Validate conditional fields
    if (in_array($leave_type, ['Vacation Leave', 'Mandatory/Forced Leave', 'Special Privilege Leave'])) {
        if (empty($vacation_within) && empty($vacation_abroad)) {
            $errors[] = 'Please specify vacation location (Within Philippines or Abroad)';
        }
    }
    
    if (in_array($leave_type, ['Sick Leave', 'Maternity Leave'])) {
        if (empty($sick_hospital) && empty($sick_outpatient)) {
            $errors[] = 'Please specify illness details (In Hospital or Out Patient)';
        }
    }
    
    if ($leave_type === 'Special Leave Benefits for Women' && empty($women_illness)) {
        $errors[] = 'Please specify illness for Special Leave Benefits for Women';
    }
    
    if ($leave_type === 'Study Leave' && empty($study_purpose)) {
        $errors[] = 'Please select study leave purpose';
    }

    // Duplicate Submission Check
    if (empty($errors)) {
        $full_name_check = trim("$name_last, $name_first $name_middle");
        $full_name_check = $conn->real_escape_string($full_name_check);
        $inclusive_dates_check = $conn->real_escape_string("From: $start_date To: $end_date");
        
        $check_sql = "SELECT id FROM leave_forms WHERE name = '$full_name_check' AND inclusive_dates = '$inclusive_dates_check' LIMIT 1";
        $check_result = $conn->query($check_sql);
        if ($check_result && $check_result->num_rows > 0) {
            $errors[] = 'You have already submitted a leave application for these dates.';
        }
    }
    
    if (empty($errors)) {
        // Process successful submission
        $full_name = trim("$name_last, $name_first $name_middle");
        $full_name = $conn->real_escape_string($full_name);
        
        // Prepare leave details
        $leave_details = '';
        if ($leave_type === 'Others' && !empty($leave_type_others)) {
            $leave_type .= ': ' . $leave_type_others;
        }
        
        // Build leave details based on type
        if (in_array($leave_type, ['Vacation Leave', 'Mandatory/Forced Leave', 'Special Privilege Leave'])) {
            if (!empty($vacation_within)) {
                $leave_details = "Within the Philippines: " . $conn->real_escape_string($vacation_within);
            } elseif (!empty($vacation_abroad)) {
                $leave_details = "Abroad: " . $conn->real_escape_string($vacation_abroad);
            }
        } elseif (in_array($leave_type, ['Sick Leave', 'Maternity Leave'])) {
            if (!empty($sick_hospital)) {
                $leave_details = "In Hospital: " . $conn->real_escape_string($sick_hospital);
            } elseif (!empty($sick_outpatient)) {
                $leave_details = "Out Patient: " . $conn->real_escape_string($sick_outpatient);
            }
        } elseif ($leave_type === 'Special Leave Benefits for Women') {
            $leave_details = "Illness: " . $conn->real_escape_string($women_illness);
        } elseif ($leave_type === 'Study Leave') {
            $leave_details = "Purpose: " . $conn->real_escape_string($study_purpose);
        }
        
        // Sanitize data
        $office = $conn->real_escape_string($office);
        $position = $conn->real_escape_string($position);
        $salary = $conn->real_escape_string($salary);
        $category = $conn->real_escape_string($category);
        $department = $conn->real_escape_string($department);
        $leave_type = $conn->real_escape_string($leave_type);
        $leave_details = $conn->real_escape_string($leave_details);
        $commutation = $conn->real_escape_string($commutation);
        $applicant_signature = $conn->real_escape_string($applicant_signature);
        $study_purpose = $conn->real_escape_string($study_purpose);
        $other_purpose = $conn->real_escape_string($other_purpose);
        $inclusive_dates = $conn->real_escape_string("From: $start_date To: $end_date");
        
        // Insert into database
        $sql = "INSERT INTO leave_forms (
            office, name, date_of_filing, position, salary, category, department,
            leave_type, leave_details, number_of_days, inclusive_dates, 
            commutation, applicant_signature, study_purpose, other_purpose,
            created_at
        ) VALUES (
            '$office', '$full_name', '$date_of_filing', '$position', '$salary', '$category', '$department',
            '$leave_type', '$leave_details', $number_of_days, '$inclusive_dates',
            '$commutation', '$applicant_signature', '$study_purpose', '$other_purpose',
            NOW()
        )";
        
        if ($conn->query($sql)) {
            $success_message = "Application submitted successfully! Your leave application has been recorded.";
            // Clear form data
            $_POST = array();
        } else {
            $error_message = "Database error: " . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Application for Leave - CS Form No. 6</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="form-container">
        <!-- Header -->
        <header class="form-header">
            <div class="header-content">
                <h1>Application for Leave</h1>
                <p class="header-subtitle">Civil Service Form No. 6 – Revised 2020</p>
                <div class="form-meta">
                    <div class="meta-item">
                        <span>Department</span>
                        <span>Department of Education</span>
                    </div>
                    <div class="meta-item">
                        <span>Government</span>
                        <span>Republic of the Philippines</span>
                    </div>
                </div>
            </div>
        </header>

        <!-- Navigation -->
        <nav class="form-nav">
            <a href="application-form.php" class="nav-btn active">Application Form</a>
            <a href="simple-report.php" class="nav-btn">Reports</a>
            <a href="employee-report.php" class="nav-btn">Employee Reports</a>
            <a href="auto-remove-duplicates.php" class="nav-btn">Manage Records</a>
        </nav>

        <!-- Success/Error Messages -->
        <?php if (isset($success_message)): ?>
            <div class="message message-success">
                <span>Success</span>
                <span><?php echo htmlspecialchars($success_message); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (isset($error_message)): ?>
            <div class="message message-error">
                <span>Error</span>
                <span><?php echo htmlspecialchars($error_message); ?></span>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
            <div class="message message-error">
                <span>Warning</span>
                <div>
                    <strong>Please correct the following errors:</strong>
                    <ul style="margin: 0.5rem 0 0 0; padding-left: 1.5rem;">
                        <?php foreach ($errors as $error): ?>
                            <li><?php echo htmlspecialchars($error); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Form -->
        <form id="leaveApplicationForm" class="leave-form" method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
            
            <!-- Section 1: Office/Department -->
        <section class="form-section lazy-load">
            <div class="section-header">
                <div class="section-number">1</div>
                <h2 class="section-title">Office / Department</h2>
            </div>
            
            <div class="form-group">
                <label class="form-label" for="office">
                    Office / Department <span class="required">*</span>
                </label>
                <select name="office" id="office" class="form-input" required>
                    <option value="">Select Office/Department</option>
                    <?php foreach ($offices as $office): ?>
                        <option value="<?php echo htmlspecialchars($office); ?>" <?php echo (isset($_POST['office']) && $_POST['office'] === $office) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($office); ?>
                        </option>
                    <?php endforeach; ?>
                    <option value="Others">Others (Please specify)</option>
                </select>
            </div>
        </section>

            <!-- Section 2: Name -->
            <section class="form-section">
                <div class="section-header">
                    <div class="section-number">2</div>
                    <h2 class="section-title">Name</h2>
                </div>
                
                <div class="name-grid">
                    <div class="form-group">
                        <label class="form-label" for="name_last">
                            Last Name <span class="required">*</span>
                        </label>
                        <input type="text" name="name_last" id="name_last" class="form-input" 
                               value="<?php echo isset($_POST['name_last']) ? htmlspecialchars($_POST['name_last']) : ''; ?>" 
                               placeholder="Enter last name" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="name_first">
                            First Name <span class="required">*</span>
                        </label>
                        <input type="text" name="name_first" id="name_first" class="form-input" 
                               value="<?php echo isset($_POST['name_first']) ? htmlspecialchars($_POST['name_first']) : ''; ?>" 
                               placeholder="Enter first name" required>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label" for="name_middle">
                            Middle Name
                        </label>
                        <input type="text" name="name_middle" id="name_middle" class="form-input" 
                               value="<?php echo isset($_POST['name_middle']) ? htmlspecialchars($_POST['name_middle']) : ''; ?>" 
                               placeholder="Enter middle name">
                    </div>
                </div>
            </section>

            <!-- Section 3: Date of Filing -->
            <section class="form-section">
                <div class="section-header">
                    <div class="section-number">3</div>
                    <h2 class="section-title">Date of Filing</h2>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="date_of_filing">
                        Date of Filing <span class="required">*</span>
                    </label>
                    <input type="date" name="date_of_filing" id="date_of_filing" class="form-input" 
                           value="<?php echo isset($_POST['date_of_filing']) ? htmlspecialchars($_POST['date_of_filing']) : date('Y-m-d'); ?>" 
                           required>
                </div>
            </section>

            <!-- Section 4: Position -->
            <section class="form-section">
                <div class="section-header">
                    <div class="section-number">4</div>
                    <h2 class="section-title">Position</h2>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="position">
                        Position <span class="required">*</span>
                    </label>
                    <select name="position" id="position" class="form-input" required>
                        <option value="">Select Position</option>
                        <?php foreach ($positions as $position): ?>
                            <option value="<?php echo htmlspecialchars($position); ?>" <?php echo (isset($_POST['position']) && $_POST['position'] === $position) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($position); ?>
                            </option>
                        <?php endforeach; ?>
                        <option value="Others">Others (Please specify)</option>
                    </select>
                </div>
            </section>

            <!-- Section 5: Salary -->
            <section class="form-section">
                <div class="section-header">
                    <div class="section-number">5</div>
                    <h2 class="section-title">Salary</h2>
                </div>
                
                <div class="form-group">
                    <label class="form-label" for="salary">
                        Monthly Salary <span class="required">*</span>
                    </label>
                    <select name="salary" id="salary" class="form-input" required onchange="updateCustomSalary()">
                        <option value="">Select salary range...</option>
                        <?php 
                        $current_category = '';
                        foreach ($salary_choices as $choice): 
                            if ($current_category !== $choice['category']):
                                if ($current_category !== '') echo '</optgroup>';
                                $current_category = $choice['category'];
                                echo '<optgroup label="' . htmlspecialchars($current_category) . '">';
                            endif;
                        ?>
                            <option value="<?php echo $choice['min_salary']; ?>" 
                                    <?php echo (isset($_POST['salary']) && $_POST['salary'] == $choice['min_salary']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($choice['position_level']); ?>: 
                                ₱<?php echo number_format($choice['min_salary'], 2); ?> - ₱<?php echo number_format($choice['max_salary'], 2); ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($current_category !== '') echo '</optgroup>'; ?>
                        <option value="custom">Custom Amount</option>
                    </select>
                    <input type="text" name="custom_salary" id="custom_salary" class="form-input" 
                           style="display: none; margin-top: 10px;" 
                           placeholder="Enter custom salary amount"
                           value="<?php echo isset($_POST['custom_salary']) ? htmlspecialchars($_POST['custom_salary']) : ''; ?>">
                </div>
            </section>

            <!-- Section 6: Details of Application -->
            <section class="form-section">
                <div class="section-header">
                    <div class="section-number">6</div>
                    <h2 class="section-title">Details of Application</h2>
                </div>
                
                <!-- 6.A Type of Leave -->
                <div class="subsection">
                    <h3 class="subsection-title">6.A Type of Leave to be Availed Of</h3>
                    
                    <div class="leave-types">
                        <div class="leave-type-card" data-leave-type="Vacation Leave">
                            <input type="radio" name="leave_type" value="Vacation Leave" id="leave_vacation" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Vacation Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Vacation Leave</h4>
                                    <p>For rest and recreation, travel, or personal matters</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Mandatory/Forced Leave">
                            <input type="radio" name="leave_type" value="Mandatory/Forced Leave" id="leave_forced" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Mandatory/Forced Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Mandatory/Forced Leave</h4>
                                    <p>Required leave for government employees</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Sick Leave">
                            <input type="radio" name="leave_type" value="Sick Leave" id="leave_sick" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Sick Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Sick Leave</h4>
                                    <p>For medical reasons and health-related matters</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Maternity Leave">
                            <input type="radio" name="leave_type" value="Maternity Leave" id="leave_maternity" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Maternity Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Maternity Leave</h4>
                                    <p>For female employees before and after childbirth</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Paternity Leave">
                            <input type="radio" name="leave_type" value="Paternity Leave" id="leave_paternity" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Paternity Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Paternity Leave</h4>
                                    <p>For male employees upon childbirth</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Special Privilege Leave">
                            <input type="radio" name="leave_type" value="Special Privilege Leave" id="leave_special" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Special Privilege Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Special Privilege Leave</h4>
                                    <p>For special circumstances as approved by management</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Solo Parent Leave">
                            <input type="radio" name="leave_type" value="Solo Parent Leave" id="leave_solo" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Solo Parent Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Solo Parent Leave</h4>
                                    <p>For solo parents as provided by law</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Study Leave">
                            <input type="radio" name="leave_type" value="Study Leave" id="leave_study" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Study Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Study Leave</h4>
                                    <p>For educational and professional development</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="10-Day VAWC Leave">
                            <input type="radio" name="leave_type" value="10-Day VAWC Leave" id="leave_vawc" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === '10-Day VAWC Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>10-Day VAWC Leave</h4>
                                    <p>For victims of violence against women and children</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Rehabilitation Privilege">
                            <input type="radio" name="leave_type" value="Rehabilitation Privilege" id="leave_rehab" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Rehabilitation Privilege') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Rehabilitation Privilege</h4>
                                    <p>For recovery from substance abuse</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Special Leave Benefits for Women">
                            <input type="radio" name="leave_type" value="Special Leave Benefits for Women" id="leave_women" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Special Leave Benefits for Women') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Special Leave Benefits for Women</h4>
                                    <p>For gynecological disorders and related conditions</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Special Emergency (Calamity) Leave">
                            <input type="radio" name="leave_type" value="Special Emergency (Calamity) Leave" id="leave_emergency" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Special Emergency (Calamity) Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Special Emergency (Calamity) Leave</h4>
                                    <p>For areas under state of calamity</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Adoption Leave">
                            <input type="radio" name="leave_type" value="Adoption Leave" id="leave_adoption" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Adoption Leave') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Adoption Leave</h4>
                                    <p>For adoptive parents as provided by law</p>
                                </div>
                            </div>
                        </div>
                        
                        <div class="leave-type-card" data-leave-type="Others">
                            <input type="radio" name="leave_type" value="Others" id="leave_others" 
                                   <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Others') ? 'checked' : ''; ?>>
                            <div class="leave-type-content">
                                <div class="leave-type-indicator"></div>
                                <div class="leave-type-text">
                                    <h4>Others</h4>
                                    <p>For other types of leave not listed above</p>
                                </div>
                            </div>
                            <div class="leave-type-other <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Others') ? 'show' : ''; ?>">
                                <input type="text" name="leave_type_others" placeholder="Please specify the type of leave" 
                                       value="<?php echo isset($_POST['leave_type_others']) ? htmlspecialchars($_POST['leave_type_others']) : ''; ?>">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6.B Details of Leave -->
                <div class="subsection">
                    <h3 class="subsection-title">6.B Details of Leave</h3>
                    
                    <!-- Vacation/Special Privilege Leave Fields -->
                    <div class="conditional-fields" id="vacation-fields" <?php echo (in_array(isset($_POST['leave_type']) ?? '', ['Vacation Leave', 'Mandatory/Forced Leave', 'Special Privilege Leave'])) ? 'style="display: block;"' : ''; ?>>
                        <h4 class="conditional-title">In case of Vacation/Special Privilege Leave:</h4>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="vacation_within">Within the Philippines</label>
                                <input type="text" name="vacation_within" id="vacation_within" class="form-input" 
                                       placeholder="Specify destination within the Philippines"
                                       value="<?php echo isset($_POST['vacation_within']) ? htmlspecialchars($_POST['vacation_within']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="vacation_abroad">Abroad (Specify)</label>
                                <input type="text" name="vacation_abroad" id="vacation_abroad" class="form-input" 
                                       placeholder="Specify destination abroad"
                                       value="<?php echo isset($_POST['vacation_abroad']) ? htmlspecialchars($_POST['vacation_abroad']) : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sick Leave Fields -->
                    <div class="conditional-fields" id="sick-fields" <?php echo (in_array(isset($_POST['leave_type']) ?? '', ['Sick Leave', 'Maternity Leave'])) ? 'style="display: block;"' : ''; ?>>
                        <h4 class="conditional-title">In case of Sick Leave:</h4>
                        <div class="form-grid">
                            <div class="form-group">
                                <label class="form-label" for="sick_hospital">In Hospital (Specify Illness)</label>
                                <input type="text" name="sick_hospital" id="sick_hospital" class="form-input" 
                                       placeholder="Specify illness and hospital details"
                                       value="<?php echo isset($_POST['sick_hospital']) ? htmlspecialchars($_POST['sick_hospital']) : ''; ?>">
                            </div>
                            <div class="form-group">
                                <label class="form-label" for="sick_outpatient">Out Patient (Specify Illness)</label>
                                <input type="text" name="sick_outpatient" id="sick_outpatient" class="form-input" 
                                       placeholder="Specify illness for outpatient treatment"
                                       value="<?php echo isset($_POST['sick_outpatient']) ? htmlspecialchars($_POST['sick_outpatient']) : ''; ?>">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Special Leave Benefits for Women Fields -->
                    <div class="conditional-fields" id="women-fields" <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Special Leave Benefits for Women') ? 'style="display: block;"' : ''; ?>>
                        <h4 class="conditional-title">In case of Special Leave Benefits for Women:</h4>
                        <div class="form-group">
                            <label class="form-label" for="women_illness">Specify Illness</label>
                            <input type="text" name="women_illness" id="women_illness" class="form-input" 
                                   placeholder="Specify gynecological disorder or related condition"
                                   value="<?php echo isset($_POST['women_illness']) ? htmlspecialchars($_POST['women_illness']) : ''; ?>">
                        </div>
                    </div>
                    
                    <!-- Study Leave Fields -->
                    <div class="conditional-fields" id="study-fields" <?php echo (isset($_POST['leave_type']) && $_POST['leave_type'] === 'Study Leave') ? 'style="display: block;"' : ''; ?>>
                        <h4 class="conditional-title">In case of Study Leave:</h4>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" name="study_purpose[]" value="Completion of Master's Degree" id="study_masters" 
                                       <?php echo (isset($_POST['study_purpose']) && in_array('Completion of Master\'s Degree', $_POST['study_purpose'])) ? 'checked' : ''; ?>>
                                <label for="study_masters">Completion of Master's Degree</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="study_purpose[]" value="BAR/Board Examination Review" id="study_bar" 
                                       <?php echo (isset($_POST['study_purpose']) && in_array('BAR/Board Examination Review', $_POST['study_purpose'])) ? 'checked' : ''; ?>>
                                <label for="study_bar">BAR/Board Examination Review</label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Other Purpose Fields -->
                    <div class="conditional-fields" id="other-purpose-fields">
                        <h4 class="conditional-title">Other purpose:</h4>
                        <div class="checkbox-group">
                            <div class="checkbox-item">
                                <input type="checkbox" name="other_purpose[]" value="Monetization of Leave Credits" id="monetization" 
                                       <?php echo (isset($_POST['other_purpose']) && in_array('Monetization of Leave Credits', $_POST['other_purpose'])) ? 'checked' : ''; ?>>
                                <label for="monetization">Monetization of Leave Credits</label>
                            </div>
                            <div class="checkbox-item">
                                <input type="checkbox" name="other_purpose[]" value="Terminal Leave" id="terminal" 
                                       <?php echo (isset($_POST['other_purpose']) && in_array('Terminal Leave', $_POST['other_purpose'])) ? 'checked' : ''; ?>>
                                <label for="terminal">Terminal Leave</label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6.C Number of Working Days -->
                <div class="subsection">
                    <h3 class="subsection-title">6.C Number of Working Days Applied For</h3>
                    
                    <div class="date-grid">
                        <div class="form-group">
                            <label class="form-label" for="number_of_days">
                                Number of Days <span class="required">*</span>
                            </label>
                            <input type="number" name="number_of_days" id="number_of_days" class="form-input" 
                                   min="1" max="365" 
                                   value="<?php echo isset($_POST['number_of_days']) ? htmlspecialchars($_POST['number_of_days']) : ''; ?>" 
                                   placeholder="Enter number of days" required>
                        </div>
                        
                        <div class="form-group">
                            <label class="form-label">Inclusive Dates <span class="required">*</span></label>
                            <div class="date-input-group">
                                <input type="date" name="start_date" id="start_date" class="form-input" 
                                       value="<?php echo isset($_POST['start_date']) ? htmlspecialchars($_POST['start_date']) : ''; ?>" 
                                       placeholder="Start date" required>
                                <span>to</span>
                                <input type="date" name="end_date" id="end_date" class="form-input" 
                                       value="<?php echo isset($_POST['end_date']) ? htmlspecialchars($_POST['end_date']) : ''; ?>" 
                                       placeholder="End date" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6.D Commutation -->
                <div class="subsection">
                    <h3 class="subsection-title">6.D Commutation</h3>
                    
                    <div class="radio-group">
                        <div class="radio-item">
                            <input type="radio" name="commutation" value="Not Requested" id="commutation_not" 
                                   <?php echo (!isset($_POST['commutation']) || $_POST['commutation'] === 'Not Requested') ? 'checked' : ''; ?>>
                            <label for="commutation_not">Not Requested</label>
                        </div>
                        <div class="radio-item">
                            <input type="radio" name="commutation" value="Requested" id="commutation_requested" 
                                   <?php echo (isset($_POST['commutation']) && $_POST['commutation'] === 'Requested') ? 'checked' : ''; ?>>
                            <label for="commutation_requested">Requested</label>
                        </div>
                    </div>
                    
                    <div class="signature-field">
                        <label class="signature-label" for="applicant_signature">
                            Signature of Applicant <span class="required">*</span>
                        </label>
                        <input type="text" name="applicant_signature" id="applicant_signature" class="signature-input" 
                               placeholder="Type your full name as digital signature"
                               value="<?php echo isset($_POST['applicant_signature']) ? htmlspecialchars($_POST['applicant_signature']) : ''; ?>" 
                               required>
                    </div>
                </div>
            </section>

            <!-- Form Actions -->
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    <span>Submit</span>
                    <span>Submit Application</span>
                </button>
                <button type="reset" class="btn btn-secondary">
                    <span>Clear</span>
                    <span>Clear Form</span>
                </button>
                <button type="button" class="btn btn-outline" onclick="window.print()">
                    <span>Print</span>
                    <span>Print Form</span>
                </button>
            </div>
        </form>
    </div>

    <script src="application-form.js"></script>
    <script src="navigation-throttle-silent.js"></script>
</body>
</html>
