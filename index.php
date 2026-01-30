<?php
include 'config.php';

$divisions = array();
$leave_data = array();

// Fetch divisions from database
$divisions_query = "SELECT DISTINCT division FROM employees WHERE division IS NOT NULL ORDER BY division";
$divisions_result = $conn->query($divisions_query);

if ($divisions_result) {
    while ($row = $divisions_result->fetch_assoc()) {
        $divisions[] = $row['division'];
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = isset($_POST['name']) ? $conn->real_escape_string($_POST['name']) : '';
    $school = isset($_POST['school']) ? $conn->real_escape_string($_POST['school']) : '';
    $employee_no = isset($_POST['employee_no']) ? $conn->real_escape_string($_POST['employee_no']) : '';
    $division = isset($_POST['division']) ? $conn->real_escape_string($_POST['division']) : '';
    $earned_leave = isset($_POST['earned_leave']) ? (int)$_POST['earned_leave'] : 0;
    $enjoyed_leave = isset($_POST['enjoyed_leave']) ? (int)$_POST['enjoyed_leave'] : 0;
    // Auto-generate special order number based on current date (day-year format)
$current_date = new DateTime();
$day_of_year = $current_date->format('z') + 1; // Day of year (1-366)
$year = $current_date->format('Y');
$special_order_no = sprintf("%03d-%s", $day_of_year, $year);
    
    // Handle multiple periods of service with enhanced validation
    $periods_service = isset($_POST['period_service']) ? $_POST['period_service'] : array();
    $leave_types = isset($_POST['leave_type']) ? $_POST['leave_type'] : array();
    $leave_days = isset($_POST['leave_days']) ? $_POST['leave_days'] : array();
    
    // Validate periods array
    if (empty($periods_service) || !is_array($periods_service)) {
        $period_service_error = true;
    } else {
        // Filter out empty values and validate each period
        $valid_periods = array();
        $total_earned = 0;
        $total_enjoyed = 0;
        
        foreach ($periods_service as $index => $period) {
            $period = trim($period);
            if (!empty($period)) {
                // Validate date format (YYYY-MM-DD from date input)
                if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $period)) {
                    $period_service_error = true;
                    echo "<div class='alert alert-danger'>Error: Invalid date format for period of service.</div>";
                    break;
                }
                
                // Validate date is not in the future
                $period_date = new DateTime($period);
                $today = new DateTime();
                $today->setTime(0, 0, 0);
                
                if ($period_date > $today) {
                    $period_service_error = true;
                    echo "<div class='alert alert-danger'>Error: Period of service date cannot be in the future.</div>";
                    break;
                }
                
                // Validate date is not too old (more than 50 years)
                $min_date = new DateTime();
                $min_date->modify('-50 years');
                if ($period_date < $min_date) {
                    $period_service_error = true;
                    echo "<div class='alert alert-danger'>Error: Period of service date cannot be more than 50 years old.</div>";
                    break;
                }
                
                // Check if corresponding leave type and days exist
                $leave_type = isset($leave_types[$index]) ? $leave_types[$index] : '';
                $days = isset($leave_days[$index]) ? (int)$leave_days[$index] : 0;
                
                // Validate leave type
                if (!in_array($leave_type, array('earned', 'enjoyed'))) {
                    $period_service_error = true;
                    echo "<div class='alert alert-danger'>Error: Invalid leave type selected.</div>";
                    break;
                }
                
                // Validate leave days
                if ($days < 0) {
                    $period_service_error = true;
                    echo "<div class='alert alert-danger'>Error: Leave days must be positive numbers.</div>";
                    break;
                }
                
                if ($days > 365) {
                    $period_service_error = true;
                    echo "<div class='alert alert-danger'>Error: Leave days cannot exceed 365 days per year.</div>";
                    break;
                }
                
                // Format date for display (convert YYYY-MM-DD to readable format)
                $formatted_date = date('F j, Y', strtotime($period));
                
                // Add to appropriate total
                if ($leave_type === 'earned') {
                    $total_earned += $days;
                } else {
                    $total_enjoyed += $days;
                }
                
                $valid_periods[] = array(
                    'period' => $formatted_date,
                    'type' => $leave_type,
                    'days' => $days
                );
            }
        }
        
        if (empty($valid_periods)) {
            $period_service_error = true;
        }
    }

    // Calculate total earned and enjoyed from periods
    // (Already calculated above as $total_earned and $total_enjoyed)

    // Validate required fields
    if (empty($name) || empty($school) || empty($employee_no) || empty($division) || isset($period_service_error)) {
        echo "<div class='alert alert-danger'>Error: All required fields must be filled!</div>";
        if (isset($period_service_error)) {
            echo "<div class='alert alert-danger'>Error: At least one valid period of service with earned and enjoyed values is required.</div>";
        }
    } else {
        // First, ensure the employee exists in the employees table
        $check_employee = $conn->query("SELECT * FROM employees WHERE employee_no = '$employee_no'");
        
        if ($check_employee === FALSE) {
            echo "<div class='alert alert-danger'>Error: Database query failed!</div>";
        } elseif ($check_employee->num_rows == 0) {
            // Employee doesn't exist, insert them first
            $insert_employee = "INSERT INTO employees (name, employee_no, school, division, created_at) 
                               VALUES ('$name', '$employee_no', '$school', '$division', NOW())";
            
            if ($conn->query($insert_employee) === TRUE) {
                // Now insert the leave form
                $sql = "INSERT INTO leave_forms (name, school, employee_no, division, special_order_no, earned_leave, enjoyed_leave, created_at) 
                        VALUES ('$name', '$school', '$employee_no', '$division', '$special_order_no', $total_earned, $total_enjoyed, NOW())";
                
                if ($conn->query($sql) === TRUE) {
                    $leave_form_id = $conn->insert_id;
                    
                    // Insert multiple period service records
                    $period_insert_success = true;
                    $period_counter = 1;
                    foreach ($valid_periods as $period_data) {
                        // Generate unique special order number for each period
                        $current_date = new DateTime();
                        $day_of_year = $current_date->format('z') + 1;
                        $year = $current_date->format('Y');
                        $period_special_order_no = sprintf("%03d-%s-%d", $day_of_year, $year, $period_counter);
                        
                        $period_sql = "INSERT INTO period_services (leave_form_id, period_service, earned_leave, enjoyed_leave, balance, special_order_no, created_at) 
                                     VALUES ($leave_form_id, '" . $conn->real_escape_string($period_data['period']) . "', " . $period_data['earned'] . ", " . $period_data['enjoyed'] . ", " . $period_data['balance'] . ", '" . $conn->real_escape_string($period_special_order_no) . "', NOW())";
                        
                        if (!$conn->query($period_sql)) {
                            $period_insert_success = false;
                            echo "<div class='alert alert-danger'>Error inserting period service: " . htmlspecialchars($conn->error) . "</div>";
                            break;
                        }
                        $period_counter++;
                    }
                    
                    if ($period_insert_success) {
                        echo "<script>
                            console.log('SUCCESS: Form submitted, creating modal popup...');
                            (function() {
                                function showPopup() {
                                    console.log('showPopup() called, document.body:', document.body);
                                    
                                    // Create overlay
                                    var overlay = document.createElement('div');
                                    overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 99998; display: flex; align-items: center; justify-content: center;';
                                    
                                    // Create modal popup
                                    var popup = document.createElement('div');
                                    popup.style.cssText = 'background: white; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3); z-index: 99999; position: relative; animation: modalSlideIn 0.3s ease-out;';
                                    
                                    popup.innerHTML = 
                                        '<div style=\"text-align: center;\">' +
                                            '<div style=\"width: 60px; height: 60px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;\">' +
                                                '<span style=\"color: white; font-size: 30px;\">✓</span>' +
                                            '</div>' +
                                            '<h2 style=\"color: #28a745; margin: 0 0 15px 0; font-size: 24px;\">Success!</h2>' +
                                            '<p style=\"color: #333; margin: 0 0 10px 0; font-size: 16px; line-height: 1.5;\">Leave form submitted successfully!</p>' +
                                            '<p style=\"color: #666; margin: 0 0 25px 0; font-size: 14px;\">Record ID: " . $leave_form_id . " with " . count($valid_periods) . " period(s) of service.</p>' +
                                            '<button onclick=\"this.closest(\\'div\\').parentElement.remove()\" style=\"background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 30px; border-radius: 6px; font-size: 16px; cursor: pointer; font-weight: 600;\">OK</button>' +
                                        '</div>';
                                    
                                    // Add animation styles
                                    var style = document.createElement('style');
                                    style.textContent = 
                                        '@keyframes modalSlideIn {' +
                                            'from {' +
                                                'opacity: 0;' +
                                                'transform: translate(-50%, -50%) scale(0.8);' +
                                            '}' +
                                            'to {' +
                                                'opacity: 1;' +
                                                'transform: translate(-50%, -50%) scale(1);' +
                                            '}' +
                                        '}';
                                    document.head.appendChild(style);
                                    
                                    console.log('Created modal elements');
                                    overlay.appendChild(popup);
                                    document.body.appendChild(overlay);
                                    console.log('Modal popup added to body');
                                    
                                    // Auto-remove after 5 seconds
                                    setTimeout(function() {
                                        console.log('Auto-removing modal...');
                                        if (overlay.parentElement) {
                                            overlay.remove();
                                            console.log('Modal removed');
                                        }
                                    }, 5000);
                                    
                                    // Close on overlay click
                                    overlay.addEventListener('click', function(e) {
                                        if (e.target === overlay) {
                                            overlay.remove();
                                        }
                                    });
                                }
                                
                                if (document.body) {
                                    console.log('Document body exists, showing modal immediately');
                                    showPopup();
                                } else {
                                    console.log('Document body not ready, waiting for DOMContentLoaded');
                                    document.addEventListener('DOMContentLoaded', function() {
                                        console.log('DOMContentLoaded fired, showing modal');
                                        showPopup();
                                    });
                                }
                            })();
                        </script>";
                    } else {
                        echo "<script>
                            console.log('ERROR: Form submission failed, creating error modal...');
                            (function() {
                                function showErrorPopup() {
                                    console.log('showErrorPopup() called');
                                    
                                    // Create overlay
                                    var overlay = document.createElement('div');
                                    overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 99998; display: flex; align-items: center; justify-content: center;';
                                    
                                    // Create modal popup
                                    var popup = document.createElement('div');
                                    popup.style.cssText = 'background: white; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3); z-index: 99999; position: relative; animation: modalSlideIn 0.3s ease-out;';
                                    
                                    popup.innerHTML = 
                                        '<div style=\"text-align: center;\">' +
                                            '<div style=\"width: 60px; height: 60px; background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;\">' +
                                                '<span style=\"color: white; font-size: 30px;\">✕</span>' +
                                            '</div>' +
                                            '<h2 style=\"color: #dc3545; margin: 0 0 15px 0; font-size: 24px;\">Error!</h2>' +
                                            '<p style=\"color: #333; margin: 0 0 25px 0; font-size: 16px; line-height: 1.5;\">Some period services could not be inserted.</p>' +
                                            '<button onclick=\"this.closest(\\'div\\').parentElement.remove()\" style=\"background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); color: white; border: none; padding: 12px 30px; border-radius: 6px; font-size: 16px; cursor: pointer; font-weight: 600;\">OK</button>' +
                                        '</div>';
                                    
                                    // Add animation styles
                                    var style = document.createElement('style');
                                    style.textContent = 
                                        '@keyframes modalSlideIn {' +
                                            'from {' +
                                                'opacity: 0;' +
                                                'transform: translate(-50%, -50%) scale(0.8);' +
                                            '}' +
                                            'to {' +
                                                'opacity: 1;' +
                                                'transform: translate(-50%, -50%) scale(1);' +
                                            '}' +
                                        '}';
                                    document.head.appendChild(style);
                                    
                                    overlay.appendChild(popup);
                                    document.body.appendChild(overlay);
                                    
                                    // Auto-remove after 7 seconds
                                    setTimeout(function() {
                                        if (overlay.parentElement) {
                                            overlay.remove();
                                        }
                                    }, 7000);
                                    
                                    // Close on overlay click
                                    overlay.addEventListener('click', function(e) {
                                        if (e.target === overlay) {
                                            overlay.remove();
                                        }
                                    });
                                }
                                
                                if (document.body) {
                                    showErrorPopup();
                                } else {
                                    document.addEventListener('DOMContentLoaded', showErrorPopup);
                                }
                            })();
                        </script>";
                    }
                } else {
                    echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($conn->error) . "</div>";
                }
            } else {
                echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($conn->error) . "</div>";
            }
        } else {
            // Employee exists, insert leave form directly
            $sql = "INSERT INTO leave_forms (name, school, employee_no, division, special_order_no, earned_leave, enjoyed_leave, created_at) 
                    VALUES ('$name', '$school', '$employee_no', '$division', '$special_order_no', $total_earned, $total_enjoyed, NOW())";
            
            if ($conn->query($sql) === TRUE) {
                $leave_form_id = $conn->insert_id;
                
                // Insert multiple period service records
                $period_insert_success = true;
                $period_counter = 1;
                foreach ($valid_periods as $period_data) {
                    // Generate unique special order number for each period
                    $current_date = new DateTime();
                    $day_of_year = $current_date->format('z') + 1;
                    $year = $current_date->format('Y');
                    $period_special_order_no = sprintf("%03d-%s-%d", $day_of_year, $year, $period_counter);
                    
                    $period_sql = "INSERT INTO period_services (leave_form_id, period_service, earned_leave, enjoyed_leave, balance, special_order_no, created_at) 
                                 VALUES ($leave_form_id, '" . $conn->real_escape_string($period_data['period']) . "', " . $period_data['earned'] . ", " . $period_data['enjoyed'] . ", " . $period_data['balance'] . ", '" . $conn->real_escape_string($period_special_order_no) . "', NOW())";
                    
                    if (!$conn->query($period_sql)) {
                        $period_insert_success = false;
                        echo "<div class='alert alert-danger'>Error inserting period service: " . htmlspecialchars($conn->error) . "</div>";
                        break;
                    }
                    $period_counter++;
                }
                
                if ($period_insert_success) {
                    echo "<script>
                        console.log('SUCCESS: Form submitted (existing employee), creating modal popup...');
                        (function() {
                            function showPopup() {
                                console.log('showPopup() called, document.body:', document.body);
                                
                                // Create overlay
                                var overlay = document.createElement('div');
                                overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 99998; display: flex; align-items: center; justify-content: center;';
                                
                                // Create modal popup
                                var popup = document.createElement('div');
                                popup.style.cssText = 'background: white; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3); z-index: 99999; position: relative; animation: modalSlideIn 0.3s ease-out;';
                                
                                popup.innerHTML = 
                                    '<div style=\"text-align: center;\">' +
                                        '<div style=\"width: 60px; height: 60px; background: linear-gradient(135deg, #28a745 0%, #20c997 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;\">' +
                                            '<span style=\"color: white; font-size: 30px;\">✓</span>' +
                                        '</div>' +
                                        '<h2 style=\"color: #28a745; margin: 0 0 15px 0; font-size: 24px;\">Success!</h2>' +
                                        '<p style=\"color: #333; margin: 0 0 10px 0; font-size: 16px; line-height: 1.5;\">Leave form submitted successfully!</p>' +
                                        '<p style=\"color: #666; margin: 0 0 25px 0; font-size: 14px;\">Record ID: " . $leave_form_id . " with " . count($valid_periods) . " period(s) of service.</p>' +
                                        '<button onclick=\"this.closest(\\'div\\').parentElement.remove()\" style=\"background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: white; border: none; padding: 12px 30px; border-radius: 6px; font-size: 16px; cursor: pointer; font-weight: 600;\">OK</button>' +
                                    '</div>';
                                
                                // Add animation styles if not already added
                                if (!document.querySelector('#modal-styles')) {
                                    var style = document.createElement('style');
                                    style.id = 'modal-styles';
                                    style.textContent = 
                                        '@keyframes modalSlideIn {' +
                                            'from {' +
                                                'opacity: 0;' +
                                                'transform: translate(-50%, -50%) scale(0.8);' +
                                            '}' +
                                            'to {' +
                                                'opacity: 1;' +
                                                'transform: translate(-50%, -50%) scale(1);' +
                                            '}' +
                                        '}';
                                    document.head.appendChild(style);
                                }
                                
                                console.log('Created modal elements');
                                overlay.appendChild(popup);
                                document.body.appendChild(overlay);
                                console.log('Modal popup added to body');
                                
                                // Auto-remove after 5 seconds
                                setTimeout(function() {
                                    console.log('Auto-removing modal...');
                                    if (overlay.parentElement) {
                                        overlay.remove();
                                        console.log('Modal removed');
                                    }
                                }, 5000);
                                
                                // Close on overlay click
                                overlay.addEventListener('click', function(e) {
                                    if (e.target === overlay) {
                                        overlay.remove();
                                    }
                                });
                            }
                            
                            if (document.body) {
                                console.log('Document body exists, showing modal immediately');
                                showPopup();
                            } else {
                                console.log('Document body not ready, waiting for DOMContentLoaded');
                                document.addEventListener('DOMContentLoaded', function() {
                                    console.log('DOMContentLoaded fired, showing modal');
                                    showPopup();
                                });
                            }
                        })();
                    </script>";
                } else {
                    echo "<script>
                        console.log('ERROR: Form submission failed (existing employee), creating error modal...');
                        (function() {
                            function showErrorPopup() {
                                console.log('showErrorPopup() called');
                                
                                // Create overlay
                                var overlay = document.createElement('div');
                                overlay.style.cssText = 'position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 99998; display: flex; align-items: center; justify-content: center;';
                                
                                // Create modal popup
                                var popup = document.createElement('div');
                                popup.style.cssText = 'background: white; border-radius: 12px; padding: 30px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3); z-index: 99999; position: relative; animation: modalSlideIn 0.3s ease-out;';
                                
                                popup.innerHTML = 
                                    '<div style=\"text-align: center;\">' +
                                        '<div style=\"width: 60px; height: 60px; background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 20px auto;\">' +
                                            '<span style=\"color: white; font-size: 30px;\">✕</span>' +
                                        '</div>' +
                                        '<h2 style=\"color: #dc3545; margin: 0 0 15px 0; font-size: 24px;\">Error!</h2>' +
                                        '<p style=\"color: #333; margin: 0 0 25px 0; font-size: 16px; line-height: 1.5;\">Some period services could not be inserted.</p>' +
                                        '<button onclick=\"this.closest(\\'div\\').parentElement.remove()\" style=\"background: linear-gradient(135deg, #dc3545 0%, #fd7e14 100%); color: white; border: none; padding: 12px 30px; border-radius: 6px; font-size: 16px; cursor: pointer; font-weight: 600;\">OK</button>' +
                                    '</div>';
                                
                                // Add animation styles if not already added
                                if (!document.querySelector('#modal-styles')) {
                                    var style = document.createElement('style');
                                    style.id = 'modal-styles';
                                    style.textContent = 
                                        '@keyframes modalSlideIn {' +
                                            'from {' +
                                                'opacity: 0;' +
                                                'transform: translate(-50%, -50%) scale(0.8);' +
                                            '}' +
                                            'to {' +
                                                'opacity: 1;' +
                                                'transform: translate(-50%, -50%) scale(1);' +
                                            '}' +
                                        '}';
                                    document.head.appendChild(style);
                                }
                                
                                overlay.appendChild(popup);
                                document.body.appendChild(overlay);
                                
                                // Auto-remove after 7 seconds
                                setTimeout(function() {
                                    if (overlay.parentElement) {
                                        overlay.remove();
                                    }
                                }, 7000);
                                
                                // Close on overlay click
                                overlay.addEventListener('click', function(e) {
                                    if (e.target === overlay) {
                                        overlay.remove();
                                    }
                                });
                            }
                            
                            if (document.body) {
                                showErrorPopup();
                            } else {
                                document.addEventListener('DOMContentLoaded', showErrorPopup);
                            }
                        })();
                    </script>";
                }
            } else {
                echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($conn->error) . "</div>";
            }
        }
    }
}

// Handle division filter
if (isset($_GET['filter_division'])) {
    $filter_division = $conn->real_escape_string($_GET['filter_division']);
    $query = "SELECT * FROM leave_forms WHERE division = '$filter_division' ORDER BY created_at DESC";
    $result = $conn->query($query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $leave_data[] = $row;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leave Management System</title>
    <link rel="stylesheet" href="styles.css">
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="header-content">
                <div class="header-text">
                    <h1>Leave Management System</h1>
                    <p>Employee Leave Request & Tracking</p>
                </div>
            </div>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Leave Form Section -->
            <div class="form-section">
                <h2>Leave Request Form</h2>
                
                <form method="POST" action="" class="leave-form">
                    <!-- Name Field -->
                    <div class="form-group">
                        <label for="name">Employee Name *</label>
                        <input type="text" id="name" name="name" required placeholder="Enter full name">
                    </div>

                    <!-- School Field -->
                    <div class="form-group">
                        <label for="school">School/Department *</label>
                        <input type="text" id="school" name="school" required placeholder="Enter school or department">
                    </div>

                    <!-- Employee No Field -->
                    <div class="form-group">
                        <label for="employee_no">Employee No. *</label>
                        <input type="text" id="employee_no" name="employee_no" required placeholder="Enter employee number">
                    </div>

                    <!-- Division Field -->
                    <div class="form-group">
                        <label for="division">Division *</label>
                        <select id="division" name="division" required>
                            <option value="">-- Select Division --</option>
                            <?php foreach ($divisions as $div): ?>
                                <option value="<?php echo htmlspecialchars($div); ?>"><?php echo htmlspecialchars($div); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Earned Leave Field -->
                    <!-- <div class="form-group">
                        <label for="earned_leave">Earned/Naipon na Leave *</label>
                        <input type="number" id="earned_leave" name="earned_leave" required placeholder="0" min="0">
                    </div> -->

                    <!-- Enjoyed Leave Field -->
                    <!-- <div class="form-group">
                        <label for="enjoyed_leave">Enjoyed/Nagamit na Leave *</label>
                        <input type="number" id="enjoyed_leave" name="enjoyed_leave" required placeholder="0" min="0">
                    </div> -->

                    <!-- Period of Service Fields -->
                    <div class="form-group">
                        <label>Period of Service *</label>
                        <div id="periods-container">
                            <div class="period-row">
                                <input type="date" name="period_service[]" required class="period-date-input" placeholder="Select date">
                                <select name="leave_type[]" class="leave-type-select" style="padding: 14px 18px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 14px; margin-right: 10px; min-width: 120px;" required onchange="updateLeavePlaceholder(this)">
                                    <option value="">Select Type</option>
                                    <option value="earned">📈 Earned Leave</option>
                                    <option value="enjoyed">📉 Enjoyed Leave</option>
                                </select>
                                <input type="number" name="leave_days[]" placeholder="Number of days" min="0" max="365" class="leave-days-input" style="width: 120px;">
                                <button type="button" class="btn btn-add" onclick="addPeriodField()">+</button>
                            </div>
                        </div>
                        <small style="display: block; margin-top: 10px; color: var(--text-light);">
                            📅 Add multiple periods by clicking the + button. Each period represents a different leave entry (either earned or enjoyed).
                        </small>
                        <div id="period-errors" class="error-messages" style="color: var(--danger-color); margin-top: 10px; font-size: 0.9em;"></div>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Submit Leave Request</button>
                        <button type="reset" class="btn btn-secondary">Clear Form</button>
                    </div>
                </form>
            </div>

            <!-- Division Reports Section -->
            <div class="reports-section">
                <h2>Leave Reports by Division</h2>
                
                <div class="filter-section">
                    <form method="GET" class="filter-form">
                        <select name="filter_division" required>
                            <option value="">-- Select Division to View --</option>
                            <?php foreach ($divisions as $div): ?>
                                <option value="<?php echo htmlspecialchars($div); ?>" <?php echo (isset($_GET['filter_division']) && $_GET['filter_division'] == $div) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($div); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-filter">View Records</button>
                    </form>
                </div>

                <!-- Records Table -->
                <?php if (isset($_GET['filter_division']) && !empty($leave_data)): ?>
                    <div class="records-table">
                        <table>
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Employee No.</th>
                                    <th>School/Dept</th>
                                    <th>Control No.</th>
                                    <th>Earned Leave</th>
                                    <th>Enjoyed Leave</th>
                                    <th>Period of Service</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leave_data as $record): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($record['name']); ?></td>
                                        <td><?php echo htmlspecialchars($record['employee_no']); ?></td>
                                        <td><?php echo htmlspecialchars($record['school']); ?></td>
                                        <td><?php echo htmlspecialchars($record['special_order_no']); ?></td>
                                        <td><?php echo htmlspecialchars($record['earned_leave']); ?></td>
                                        <td><?php echo htmlspecialchars($record['enjoyed_leave']); ?></td>
                                        <td><?php echo htmlspecialchars($record['period_service']); ?></td>
                                        <td><?php echo date('M d, Y', strtotime($record['created_at'])); ?></td>
                                        <td>
                                            <a href="report.php?id=<?php echo $record['id']; ?>" class="btn-action">View Report</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php elseif (isset($_GET['filter_division'])): ?>
                    <div class="alert alert-info">No records found for this division.</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        let periodCount = 1; // Track number of period fields
        
        function addPeriodField() {
            const container = document.getElementById('periods-container');
            const periodRow = document.createElement('div');
            periodRow.className = 'period-row';
            
            // Create unique IDs for this period field
            const periodId = `period_${periodCount++}`;
            const typeId = `type_${periodCount}`;
            const daysId = `days_${periodCount}`;
            
            periodRow.innerHTML = `
                <input type="date" 
                       name="period_service[]" 
                       id="${periodId}"
                       required 
                       class="period-date-input"
                       onchange="validatePeriodField(this)">
                <select name="leave_type[]" 
                        id="${typeId}"
                        class="leave-type-select"
                        style="padding: 14px 18px; border: 2px solid var(--border-color); border-radius: 8px; font-size: 14px; margin-right: 10px; min-width: 120px;"
                        required 
                        onchange="updateLeavePlaceholder(this); validateLeaveType(this)">
                    <option value="">Select Type</option>
                    <option value="earned">📈 Earned Leave</option>
                    <option value="enjoyed">📉 Enjoyed Leave</option>
                </select>
                <input type="number" 
                       name="leave_days[]" 
                       id="${daysId}"
                       placeholder="Number of days" 
                       min="0" 
                       max="365"
                       class="leave-days-input"
                       style="width: 120px;"
                       oninput="validateLeaveDays(this)">
                <button type="button" class="btn btn-remove" onclick="removePeriodField(this)" title="Remove this period">-</button>
            `;
            container.appendChild(periodRow);
            
            // Focus on the new period field
            document.getElementById(periodId).focus();
        }
        
        function updateLeavePlaceholder(selectElement) {
            const daysInput = selectElement.nextElementSibling;
            const leaveType = selectElement.value;
            
            if (leaveType === 'earned') {
                daysInput.placeholder = 'Days earned';
            } else if (leaveType === 'enjoyed') {
                daysInput.placeholder = 'Days used';
            } else {
                daysInput.placeholder = 'Number of days';
            }
        }
        
        function validateLeaveType(selectElement) {
            const errorDiv = document.getElementById('period-errors');
            
            if (selectElement.value === '') {
                selectElement.style.borderColor = 'var(--danger-color)';
                errorDiv.innerHTML = '⚠️ Please select whether this is earned or enjoyed leave.';
                return false;
            }
            
            selectElement.style.borderColor = 'var(--success-color)';
            if (errorDiv.innerHTML.includes('Please select whether this is earned or enjoyed leave')) {
                errorDiv.innerHTML = '';
            }
            return true;
        }
        
        function validateLeaveDays(input) {
            const errorDiv = document.getElementById('period-errors');
            const value = parseInt(input.value);
            
            // Clear previous errors
            input.style.borderColor = '';
            
            if (input.value !== '') {
                if (isNaN(value) || value < 0) {
                    input.style.borderColor = 'var(--danger-color)';
                    errorDiv.innerHTML = '⚠️ Leave days must be a positive number.';
                    return false;
                }
                
                if (value > 365) {
                    input.style.borderColor = 'var(--danger-color)';
                    errorDiv.innerHTML = '⚠️ Leave days cannot exceed 365 per year.';
                    return false;
                }
                
                input.style.borderColor = 'var(--success-color)';
                errorDiv.innerHTML = '';
                return true;
            }
            
            return true;
        }

        function removePeriodField(button) {
            const container = document.getElementById('periods-container');
            if (container.children.length > 1) {
                // Add fade out effect
                const row = button.parentElement;
                row.style.opacity = '0.5';
                row.style.transition = 'opacity 0.3s';
                
                setTimeout(() => {
                    row.remove();
                }, 300);
            } else {
                alert('At least one period of service is required.');
            }
        }
        
        function validatePeriodField(field) {
            const errorDiv = document.getElementById('period-errors');
            const selectedDate = new Date(field.value);
            const today = new Date();
            today.setHours(0, 0, 0, 0); // Set to start of day for fair comparison
            
            // Clear previous errors for this field
            field.style.borderColor = '';
            
            if (field.value) {
                // Check if date is not in the future
                if (selectedDate > today) {
                    field.style.borderColor = 'var(--danger-color)';
                    errorDiv.innerHTML = '⚠️ Period of service date cannot be in the future.';
                    return false;
                }
                
                // Check if date is not too old (more than 50 years)
                const minDate = new Date();
                minDate.setFullYear(minDate.getFullYear() - 50);
                if (selectedDate < minDate) {
                    field.style.borderColor = 'var(--danger-color)';
                    errorDiv.innerHTML = '⚠️ Period of service date cannot be more than 50 years old.';
                    return false;
                }
                
                field.style.borderColor = 'var(--success-color)';
                errorDiv.innerHTML = '';
                return true;
            } else {
                field.style.borderColor = '';
                return false;
            }
        }
        
        document.addEventListener('DOMContentLoaded', function() {
            // Add form validation on submit
            const leaveForm = document.querySelector('.leave-form');
            if (leaveForm) {
                leaveForm.addEventListener('submit', function(e) {
                    const errorDiv = document.getElementById('period-errors');
                    let isValid = true;
                    let errorMessage = '';
                    
                    // Validate all period fields
                    const periodInputs = document.querySelectorAll('.period-date-input');
                    const typeSelects = document.querySelectorAll('.leave-type-select');
                    const daysInputs = document.querySelectorAll('.leave-days-input');
                    
                    // Check if at least one period is filled
                    let hasValidPeriod = false;
                    
                    periodInputs.forEach((input, index) => {
                        if (input.value) {
                            hasValidPeriod = true;
                            
                            // Validate date
                            const selectedDate = new Date(input.value);
                            const today = new Date();
                            today.setHours(0, 0, 0, 0);
                            
                            if (selectedDate > today) {
                                isValid = false;
                                errorMessage = '⚠️ Period of service date cannot be in the future.';
                                input.style.borderColor = 'var(--danger-color)';
                            }
                            
                            // Validate leave type selection
                            if (!typeSelects[index].value) {
                                isValid = false;
                                errorMessage = '⚠️ Please select whether this is earned or enjoyed leave.';
                                typeSelects[index].style.borderColor = 'var(--danger-color)';
                            }
                            
                            // Validate leave days
                            const daysValue = parseInt(daysInputs[index].value) || 0;
                            
                            if (daysValue > 365) {
                                isValid = false;
                                errorMessage = '⚠️ Leave days cannot exceed 365 per year.';
                                daysInputs[index].style.borderColor = 'var(--danger-color)';
                            }
                        }
                    });
                    
                    if (!hasValidPeriod) {
                        isValid = false;
                        errorMessage = '⚠️ At least one period of service with a valid date and leave type is required.';
                    }
                    
                    if (!isValid) {
                        e.preventDefault();
                        errorDiv.innerHTML = errorMessage;
                        errorDiv.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                    } else {
                        errorDiv.innerHTML = '';
                    }
                });
            }
            
            // Define popup functions globally
            window.showSuccessPopup = function(message) {
                const popup = document.createElement('div');
                popup.className = 'popup-notification success';
                popup.innerHTML = `
                    <div class="popup-content">
                        <div class="popup-icon">✓</div>
                        <div class="popup-message">${message}</div>
                        <button class="popup-close" onclick="this.parentElement.parentElement.remove()">×</button>
                    </div>
                `;
                document.body.appendChild(popup);
                
                // Auto-remove after 5 seconds
                setTimeout(() => {
                    if (popup.parentElement) {
                        popup.remove();
                    }
                }, 5000);
            };
            
            window.showErrorPopup = function(message) {
                const popup = document.createElement('div');
                popup.className = 'popup-notification error';
                popup.innerHTML = `
                    <div class="popup-content">
                        <div class="popup-icon">✕</div>
                        <div class="popup-message">${message}</div>
                        <button class="popup-close" onclick="this.parentElement.parentElement.remove()">×</button>
                    </div>
                `;
                document.body.appendChild(popup);
                
                // Auto-remove after 7 seconds
                setTimeout(() => {
                    if (popup.parentElement) {
                        popup.remove();
                    }
                }, 7000);
            };
            
            const form = document.querySelector('.leave-form');
            if (form) {
                form.addEventListener('submit', function(e) {
                    const periodFields = document.querySelectorAll('input[name="period_service[]"]');
                    const earnedFields = document.querySelectorAll('input[name="earned_leave_period[]"]');
                    const enjoyedFields = document.querySelectorAll('input[name="enjoyed_leave_period[]"]');
                    
                    let hasValidPeriod = false;
                    let allFieldsValid = true;
                    
                    periodFields.forEach((field, index) => {
                        if (field.value.trim().length > 0) {
                            hasValidPeriod = true;
                            
                            // Check if corresponding earned and enjoyed fields have values
                            const earnedValue = earnedFields[index] ? earnedFields[index].value : '';
                            const enjoyedValue = enjoyedFields[index] ? enjoyedFields[index].value : '';
                            
                            if (earnedValue === '' || enjoyedValue === '') {
                                allFieldsValid = false;
                                alert('Please enter both earned and enjoyed leave values for each period.');
                                e.preventDefault();
                                return false;
                            }
                        }
                    });
                    
                    if (!hasValidPeriod) {
                        e.preventDefault();
                        alert('Please enter at least one period of service.');
                        return false;
                    }
                    
                    if (!allFieldsValid) {
                        e.preventDefault();
                        return false;
                    }
                });
            }
            
            // Initialize balance calculation
            calculateBalance();
        });
    </script>
</body>
</html>
