<?php

class CSForm6Renderer {
    private $record;
    
    public function __construct($record) {
        $this->record = $record;
    }
    
    public function renderForm() {
        $name_parts = explode(', ', $this->record['name'] ?? '');
        $last_name = $name_parts[0] ?? '';
        $first_middle = isset($name_parts[1]) ? explode(' ', $name_parts[1]) : [];
        $first_name = $first_middle[0] ?? '';
        $middle_name = isset($first_middle[1]) ? implode(' ', array_slice($first_middle, 1)) : '';
        
        $dates = explode(' To: ', str_replace(['From: ', 'To: '], ['', 'To: '], $this->record['inclusive_dates'] ?? ''));
        $start_date = $dates[0] ?? '';
        $end_date = $dates[1] ?? '';
        
        ob_start();
        ?>
        <div class="cs-form-6" style="width: 100%; max-width: 800px; margin: 0 auto; font-family: Times New Roman, serif; font-size: 12pt; line-height: 1.2; border: 2px solid #000; background: white;">
            
            <!-- Header Section -->
            <div style="text-align: center; padding: 15px; border-bottom: 2px solid #000;">
                <div style="font-size: 16pt; font-weight: bold; margin-bottom: 5px;">APPLICATION FOR LEAVE</div>
                <div style="font-size: 10pt;">(CS Form No. 6 – Revised 2020)</div>
            </div>
            
            <!-- Section 1: Office/Department -->
            <div style="padding: 8px; border-bottom: 1px solid #000;">
                <div style="font-weight: bold; margin-bottom: 8px;">1. Office / Department</div>
                <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                    <?php echo htmlspecialchars($this->record['office'] ?? ''); ?>
                </div>
            </div>
            
            <!-- Section 2: Name -->
            <div style="padding: 8px; border-bottom: 1px solid #000;">
                <div style="font-weight: bold; margin-bottom: 8px;">2. Name</div>
                <div style="display: flex; gap: 15px; margin-bottom: 5px;">
                    <div style="flex: 1;">
                        <div style="font-size: 10pt; margin-bottom: 2px;">Last Name</div>
                        <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                            <?php echo htmlspecialchars($last_name); ?>
                        </div>
                    </div>
                    <div style="flex: 1;">
                        <div style="font-size: 10pt; margin-bottom: 2px;">First Name</div>
                        <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                            <?php echo htmlspecialchars($first_name); ?>
                        </div>
                    </div>
                    <div style="flex: 0.8;">
                        <div style="font-size: 10pt; margin-bottom: 2px;">Middle Name</div>
                        <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                            <?php echo htmlspecialchars($middle_name); ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Section 3: Date of Filing -->
            <div style="padding: 8px; border-bottom: 1px solid #000;">
                <div style="font-weight: bold; margin-bottom: 8px;">3. Date of Filing</div>
                <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                    <?php echo date('F d, Y', strtotime($this->record['date_of_filing'] ?? '')); ?>
                </div>
            </div>
            
            <!-- Section 4: Position -->
            <div style="padding: 8px; border-bottom: 1px solid #000;">
                <div style="font-weight: bold; margin-bottom: 8px;">4. Position</div>
                <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                    <?php echo htmlspecialchars($this->record['position'] ?? ''); ?>
                </div>
            </div>
            
            <!-- Section 5: Salary -->
            <div style="padding: 8px; border-bottom: 1px solid #000;">
                <div style="font-weight: bold; margin-bottom: 8px;">5. Salary</div>
                <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 20px;">
                    ₱<?php echo number_format($this->record['salary'] ?? 0, 2); ?>
                </div>
            </div>
            
            <!-- Section 6: Details of Application -->
            <div style="padding: 8px; border-bottom: 1px solid #000;">
                <div style="font-weight: bold; margin-bottom: 8px;">6. Details of Application</div>
                
                <!-- 6.A Type of Leave -->
                <div style="margin-bottom: 15px;">
                    <div style="font-weight: bold; margin-bottom: 8px; font-size: 11pt;">6.A Type of Leave to be Availed Of</div>
                    
                    <?php
                    $leave_types = [
                        'Vacation Leave',
                        'Mandatory/Forced Leave', 
                        'Sick Leave',
                        'Maternity Leave',
                        'Paternity Leave',
                        'Special Privilege Leave',
                        'Solo Parent Leave',
                        'Study Leave',
                        '10-Day VAWC Leave',
                        'Rehabilitation Privilege',
                        'Special Leave Benefits for Women',
                        'Special Emergency (Calamity) Leave',
                        'Adoption Leave',
                        'Others'
                    ];
                    
                    // Two-column layout for leave types
                    for ($i = 0; $i < count($leave_types); $i += 2) {
                        echo '<div style="display: flex; gap: 20px; margin-bottom: 3px;">';
                        
                        // First column
                        echo '<div style="flex: 1; display: flex; align-items: center;">';
                        echo '<div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px; display: flex; align-items: center; justify-content: center;">';
                        if ($this->record['leave_type'] === $leave_types[$i]) {
                            echo '<div style="width: 8px; height: 8px; background: #000;">✓</div>';
                        }
                        echo '</div>';
                        echo '<span style="font-size: 10pt;">' . $leave_types[$i] . '</span>';
                        echo '</div>';
                        
                        // Second column (if exists)
                        if (isset($leave_types[$i + 1])) {
                            echo '<div style="flex: 1; display: flex; align-items: center;">';
                            echo '<div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px; display: flex; align-items: center; justify-content: center;">';
                            if ($this->record['leave_type'] === $leave_types[$i + 1]) {
                                echo '<div style="width: 8px; height: 8px; background: #000;">✓</div>';
                            }
                            echo '</div>';
                            echo '<span style="font-size: 10pt;">' . $leave_types[$i + 1] . '</span>';
                            echo '</div>';
                        }
                        
                        echo '</div>';
                    }
                    ?>
                </div>
                
                <!-- 6.B Details of Leave -->
                <div style="margin-bottom: 15px;">
                    <div style="font-weight: bold; margin-bottom: 8px; font-size: 11pt;">6.B Details of Leave</div>
                    
                    <?php if (in_array($this->record['leave_type'], ['Vacation Leave', 'Mandatory/Forced Leave', 'Special Privilege Leave'])): ?>
                        <div style="margin-bottom: 8px;">
                            <div style="font-size: 10pt; margin-bottom: 5px; font-style: italic;">In case of Vacation/Special Privilege Leave:</div>
                            <div style="display: flex; gap: 15px;">
                                <div style="flex: 1;">
                                    <div style="font-size: 9pt; margin-bottom: 2px;">Within the Philippines</div>
                                    <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px; font-size: 10pt;">
                                        <?php echo htmlspecialchars($this->record['leave_details'] ?? ''); ?>
                                    </div>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-size: 9pt; margin-bottom: 2px;">Abroad (Specify)</div>
                                    <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px;"></div>
                                </div>
                            </div>
                        </div>
                    <?php elseif (in_array($this->record['leave_type'], ['Sick Leave', 'Maternity Leave'])): ?>
                        <div style="margin-bottom: 8px;">
                            <div style="font-size: 10pt; margin-bottom: 5px; font-style: italic;">In case of Sick Leave:</div>
                            <div style="display: flex; gap: 15px;">
                                <div style="flex: 1;">
                                    <div style="font-size: 9pt; margin-bottom: 2px;">In Hospital (Specify Illness)</div>
                                    <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px; font-size: 10pt;">
                                        <?php echo htmlspecialchars($this->record['leave_details'] ?? ''); ?>
                                    </div>
                                </div>
                                <div style="flex: 1;">
                                    <div style="font-size: 9pt; margin-bottom: 2px;">Out Patient (Specify Illness)</div>
                                    <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px;"></div>
                                </div>
                            </div>
                        </div>
                    <?php elseif ($this->record['leave_type'] === 'Special Leave Benefits for Women'): ?>
                        <div style="margin-bottom: 8px;">
                            <div style="font-size: 10pt; margin-bottom: 5px; font-style: italic;">In case of Special Leave Benefits for Women:</div>
                            <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px; font-size: 10pt;">
                                <?php echo htmlspecialchars($this->record['leave_details'] ?? ''); ?>
                            </div>
                        </div>
                    <?php elseif ($this->record['leave_type'] === 'Study Leave'): ?>
                        <div style="margin-bottom: 8px;">
                            <div style="font-size: 10pt; margin-bottom: 5px; font-style: italic;">In case of Study Leave:</div>
                            <div style="display: flex; gap: 20px;">
                                <div style="display: flex; align-items: center;">
                                    <div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px;"></div>
                                    <span style="font-size: 10pt;">Completion of Master's Degree</span>
                                </div>
                                <div style="display: flex; align-items: center;">
                                    <div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px;"></div>
                                    <span style="font-size: 10pt;">BAR/Board Examination Review</span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Other purpose checkboxes -->
                    <div style="margin-top: 10px;">
                        <div style="font-size: 10pt; margin-bottom: 5px; font-style: italic;">Other purpose:</div>
                        <div style="display: flex; gap: 20px;">
                            <div style="display: flex; align-items: center;">
                                <div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px;"></div>
                                <span style="font-size: 10pt;">Monetization of Leave Credits</span>
                            </div>
                            <div style="display: flex; align-items: center;">
                                <div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px;"></div>
                                <span style="font-size: 10pt;">Terminal Leave</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 6.C Number of Working Days -->
                <div style="margin-bottom: 15px;">
                    <div style="font-weight: bold; margin-bottom: 8px; font-size: 11pt;">6.C Number of Working Days Applied For</div>
                    <div style="display: flex; gap: 15px; align-items: flex-end;">
                        <div style="flex: 0.3;">
                            <div style="font-size: 9pt; margin-bottom: 2px;">Number of Days</div>
                            <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px; text-align: center; font-weight: bold;">
                                <?php echo htmlspecialchars($this->record['number_of_days'] ?? ''); ?>
                            </div>
                        </div>
                        <div style="flex: 0.1;">
                            <div style="text-align: center; font-size: 10pt;">to</div>
                        </div>
                        <div style="flex: 0.3;">
                            <div style="font-size: 9pt; margin-bottom: 2px;">Inclusive Dates</div>
                            <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px; text-align: center;">
                                <?php echo htmlspecialchars($start_date); ?>
                            </div>
                        </div>
                        <div style="flex: 0.1;">
                            <div style="text-align: center; font-size: 10pt;">to</div>
                        </div>
                        <div style="flex: 0.3;">
                            <div style="border-bottom: 1px solid #000; padding: 2px 0; min-height: 18px; text-align: center;">
                                <?php echo htmlspecialchars($end_date); ?>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- 6.D Commutation -->
                <div style="margin-bottom: 20px;">
                    <div style="font-weight: bold; margin-bottom: 8px; font-size: 11pt;">6.D Commutation</div>
                    <div style="display: flex; gap: 30px;">
                        <div style="display: flex; align-items: center;">
                            <div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px; display: flex; align-items: center; justify-content: center;">
                                <?php if ($this->record['commutation'] === 'Not Requested'): ?>
                                    <div style="width: 8px; height: 8px; background: #000;">✓</div>
                                <?php endif; ?>
                            </div>
                            <span style="font-size: 10pt;">Not Requested</span>
                        </div>
                        <div style="display: flex; align-items: center;">
                            <div style="width: 12px; height: 12px; border: 1px solid #000; margin-right: 8px; display: flex; align-items: center; justify-content: center;">
                                <?php if ($this->record['commutation'] === 'Requested'): ?>
                                    <div style="width: 8px; height: 8px; background: #000;">✓</div>
                                <?php endif; ?>
                            </div>
                            <span style="font-size: 10pt;">Requested</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Signature Section -->
            <div style="padding: 15px; text-align: center;">
                <div style="border-bottom: 1px solid #000; width: 250px; margin: 0 auto 5px auto;"></div>
                <div style="font-size: 9pt; color: #666;">Signature of Applicant</div>
            </div>
            
        </div>
        <?php
        return ob_get_clean();
    }
    
    public function renderForExcel() {
        return $this->renderForm();
    }
    
    public function renderForPDF() {
        return $this->renderForm();
    }
}

?>
