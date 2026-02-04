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
    $period_service = isset($_POST['period_service']) ? $conn->real_escape_string($_POST['period_service']) : '';
    $special_order_no = isset($_POST['special_order_no']) ? $conn->real_escape_string($_POST['special_order_no']) : '';

    // Validate required fields
    if (empty($name) || empty($school) || empty($employee_no) || empty($division) || empty($period_service)) {
        echo "<div class='alert alert-danger'>Error: All required fields must be filled!</div>";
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
                $sql = "INSERT INTO leave_forms (name, school, employee_no, division, special_order_no, earned_leave, enjoyed_leave, period_service, created_at) 
                        VALUES ('$name', '$school', '$employee_no', '$division', '$special_order_no', $earned_leave, $enjoyed_leave, '$period_service', NOW())";
                
                if ($conn->query($sql) === TRUE) {
                    $last_id = $conn->insert_id;
                    echo "<div class='alert alert-success'>Leave form submitted successfully! Record ID: " . $last_id . "</div>";
                } else {
                    echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($conn->error) . "</div>";
                }
            } else {
                echo "<div class='alert alert-danger'>Error: " . htmlspecialchars($conn->error) . "</div>";
            }
        } else {
            // Employee exists, insert leave form directly
            $sql = "INSERT INTO leave_forms (name, school, employee_no, division, special_order_no, earned_leave, enjoyed_leave, period_service, created_at) 
                    VALUES ('$name', '$school', '$employee_no', '$division', '$special_order_no', $earned_leave, $enjoyed_leave, '$period_service', NOW())";
            
            if ($conn->query($sql) === TRUE) {
                $last_id = $conn->insert_id;
                echo "<div class='alert alert-success'>Leave form submitted successfully! Record ID: " . $last_id . "</div>";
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
                <h1>Leave Management System</h1>
                <p>Employee Leave Request & Tracking</p>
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

                    <!-- Special Order Number Field -->
                    <div class="form-group">
                        <label for="special_order_no">Special Order Number (Control Number)</label>
                        <input type="text" id="special_order_no" name="special_order_no" placeholder="Auto-generated when approved">
                    </div>

                    <!-- Earned Leave Field -->
                    <div class="form-group">
                        <label for="earned_leave">Earned/Naipon na Leave *</label>
                        <input type="number" id="earned_leave" name="earned_leave" required placeholder="0" min="0">
                    </div>

                    <!-- Enjoyed Leave Field -->
                    <div class="form-group">
                        <label for="enjoyed_leave">Enjoyed/Nagamit na Leave *</label>
                        <input type="number" id="enjoyed_leave" name="enjoyed_leave" required placeholder="0" min="0">
                    </div>

                    <!-- Period of Service Field -->
                    <div class="form-group">
                        <label for="period_service">Period of Service *</label>
                        <input type="text" id="period_service" name="period_service" required placeholder="e.g., 2 years 3 months">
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
</body>
</html>
