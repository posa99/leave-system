// ===========================
// Modern Application Form JavaScript
// Clean, Professional Government Form
// ===========================

document.addEventListener('DOMContentLoaded', function() {
    initializeForm();
});

function initializeForm() {
    setupLeaveTypeSelection();
    setupConditionalFields();
    setupDateValidation();
    setupFormValidation();
    setupAutoCalculation();
    setupFormInteractions();
    setupSalaryHandling();
}

// ===========================
// Leave Type Selection
// ===========================
function setupLeaveTypeSelection() {
    const leaveTypeCards = document.querySelectorAll('.leave-type-card');
    const othersField = document.querySelector('.leave-type-other');
    const othersRadio = document.getElementById('leave_others');
    
    leaveTypeCards.forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            const leaveType = this.dataset.leaveType;
            
            // Remove selected class from all cards
            leaveTypeCards.forEach(c => c.classList.remove('selected'));
            
            // Add selected class to clicked card
            this.classList.add('selected');
            
            // Check the radio button
            radio.checked = true;
            
            // Show/hide others field
            if (leaveType === 'Others') {
                othersField.classList.add('show');
            } else {
                othersField.classList.remove('show');
            }
            
            // Trigger conditional fields update
            updateConditionalFields(leaveType);
        });
    });
    
    // Handle others field input
    const othersInput = othersField.querySelector('input');
    if (othersInput) {
        othersInput.addEventListener('input', function() {
            if (this.value.trim()) {
                othersRadio.value = 'Others: ' + this.value.trim();
            } else {
                othersRadio.value = 'Others';
            }
        });
    }
    
    // Initialize selected state based on checked radio
    const checkedRadio = document.querySelector('input[name="leave_type"]:checked');
    if (checkedRadio) {
        const selectedCard = document.querySelector(`[data-leave-type="${checkedRadio.value}"]`);
        if (selectedCard) {
            selectedCard.classList.add('selected');
        }
        if (checkedRadio.value === 'Others') {
            othersField.classList.add('show');
        }
        updateConditionalFields(checkedRadio.value);
    }
}

// ===========================
// Conditional Fields Management
// ===========================
function updateConditionalFields(leaveType) {
    // Hide all conditional fields first
    const allConditionalFields = document.querySelectorAll('.conditional-fields');
    allConditionalFields.forEach(field => {
        if (field.id !== 'other-purpose-fields') {
            field.classList.remove('show');
        }
    });
    
    // Show relevant fields based on leave type
    switch (leaveType) {
        case 'Vacation Leave':
        case 'Mandatory/Forced Leave':
        case 'Special Privilege Leave':
            showConditionalField('vacation-fields');
            break;
        case 'Sick Leave':
        case 'Maternity Leave':
            showConditionalField('sick-fields');
            break;
        case 'Special Leave Benefits for Women':
            showConditionalField('women-fields');
            break;
        case 'Study Leave':
            showConditionalField('study-fields');
            break;
    }
    
    // Always show other purpose fields
    showConditionalField('other-purpose-fields');
}

function showConditionalField(fieldId) {
    const field = document.getElementById(fieldId);
    if (field) {
        field.classList.add('show');
    }
}

function setupConditionalFields() {
    // Additional setup for conditional fields if needed
    const vacationWithin = document.getElementById('vacation_within');
    const vacationAbroad = document.getElementById('vacation_abroad');
    const sickHospital = document.getElementById('sick_hospital');
    const sickOutpatient = document.getElementById('sick_outpatient');
    
    // Clear mutually exclusive fields
    if (vacationWithin && vacationAbroad) {
        vacationWithin.addEventListener('input', function() {
            if (this.value.trim()) {
                vacationAbroad.value = '';
            }
        });
        
        vacationAbroad.addEventListener('input', function() {
            if (this.value.trim()) {
                vacationWithin.value = '';
            }
        });
    }
    
    if (sickHospital && sickOutpatient) {
        sickHospital.addEventListener('input', function() {
            if (this.value.trim()) {
                sickOutpatient.value = '';
            }
        });
        
        sickOutpatient.addEventListener('input', function() {
            if (this.value.trim()) {
                sickHospital.value = '';
            }
        });
    }
}

// ===========================
// Date Validation and Auto-Calculation
// ===========================
function setupDateValidation() {
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const numberOfDays = document.getElementById('number_of_days');
    
    // Set minimum date to today
    const today = new Date().toISOString().split('T')[0];
    if (startDate) {
        startDate.min = today;
    }
    if (endDate) {
        endDate.min = today;
    }
    
    // Auto-calculate working days when dates change
    if (startDate && endDate && numberOfDays) {
        [startDate, endDate].forEach(dateInput => {
            dateInput.addEventListener('change', function() {
                if (startDate.value && endDate.value) {
                    const calculatedDays = calculateWorkingDays(startDate.value, endDate.value);
                    if (calculatedDays > 0) {
                        numberOfDays.value = calculatedDays;
                    }
                }
            });
        });
        
        // Validate end date is not before start date
        endDate.addEventListener('change', function() {
            if (startDate.value && endDate.value && endDate.value < startDate.value) {
                showError(endDate, 'End date cannot be before start date');
                endDate.value = startDate.value;
            } else {
                clearError(endDate);
            }
        });
    }
}

function calculateWorkingDays(startDate, endDate) {
    const start = new Date(startDate);
    const end = new Date(endDate);
    
    if (end < start) return 0;
    
    let workingDays = 0;
    const currentDate = new Date(start);
    
    while (currentDate <= end) {
        const dayOfWeek = currentDate.getDay();
        if (dayOfWeek !== 0 && dayOfWeek !== 6) { // Exclude weekends
            workingDays++;
        }
        currentDate.setDate(currentDate.getDate() + 1);
    }
    
    return workingDays;
}

function setupAutoCalculation() {
    // Additional auto-calculation features can be added here
    const numberOfDays = document.getElementById('number_of_days');
    const startDate = document.getElementById('start_date');
    
    if (numberOfDays && startDate) {
        numberOfDays.addEventListener('input', function() {
            const days = parseInt(this.value);
            if (days && days > 0 && startDate.value) {
                const endDate = new Date(startDate.value);
                let workingDaysAdded = 0;
                
                while (workingDaysAdded < days) {
                    endDate.setDate(endDate.getDate() + 1);
                    const dayOfWeek = endDate.getDay();
                    if (dayOfWeek !== 0 && dayOfWeek !== 6) {
                        workingDaysAdded++;
                    }
                }
                
                const endDateInput = document.getElementById('end_date');
                if (endDateInput) {
                    endDateInput.value = endDate.toISOString().split('T')[0];
                }
            }
        });
    }
}

// ===========================
// Form Validation
// ===========================
function setupFormValidation() {
    const form = document.getElementById('leaveApplicationForm');
    
    if (form) {
        form.addEventListener('submit', function(e) {
            if (!validateForm()) {
                e.preventDefault();
                scrollToFirstError();
            }
        });
        
        // Real-time validation
        const requiredFields = form.querySelectorAll('[required]');
        requiredFields.forEach(field => {
            field.addEventListener('blur', function() {
                validateField(this);
            });
            
            field.addEventListener('input', function() {
                clearError(this);
            });
        });
    }
}

function validateForm() {
    const form = document.getElementById('leaveApplicationForm');
    let isValid = true;
    
    // Validate required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!validateField(field)) {
            isValid = false;
        }
    });
    
    // Validate leave type selection
    const leaveTypeSelected = document.querySelector('input[name="leave_type"]:checked');
    if (!leaveTypeSelected) {
        showError(document.querySelector('.leave-types'), 'Please select a leave type');
        isValid = false;
    }
    
    // Validate conditional fields
    if (!validateConditionalFields()) {
        isValid = false;
    }
    
    // Validate dates
    if (!validateDates()) {
        isValid = false;
    }
    
    return isValid;
}

function validateField(field) {
    const value = field.value.trim();
    
    if (field.hasAttribute('required') && !value) {
        showError(field, 'This field is required');
        return false;
    }
    
    // Email validation
    if (field.type === 'email' && value && !isValidEmail(value)) {
        showError(field, 'Please enter a valid email address');
        return false;
    }
    
    // Number validation
    if (field.type === 'number' && value) {
        const num = parseInt(value);
        if (isNaN(num) || num < 0) {
            showError(field, 'Please enter a valid positive number');
            return false;
        }
    }
    
    // Date validation
    if (field.type === 'date' && value) {
        const date = new Date(value);
        if (isNaN(date.getTime())) {
            showError(field, 'Please enter a valid date');
            return false;
        }
    }
    
    clearError(field);
    return true;
}

function validateConditionalFields() {
    const leaveType = document.querySelector('input[name="leave_type"]:checked')?.value;
    let isValid = true;
    
    if (!leaveType) return true;
    
    switch (leaveType) {
        case 'Vacation Leave':
        case 'Mandatory/Forced Leave':
        case 'Special Privilege Leave':
            const vacationWithin = document.getElementById('vacation_within');
            const vacationAbroad = document.getElementById('vacation_abroad');
            if (!vacationWithin.value.trim() && !vacationAbroad.value.trim()) {
                showError(vacationWithin, 'Please specify vacation location');
                isValid = false;
            }
            break;
            
        case 'Sick Leave':
        case 'Maternity Leave':
            const sickHospital = document.getElementById('sick_hospital');
            const sickOutpatient = document.getElementById('sick_outpatient');
            if (!sickHospital.value.trim() && !sickOutpatient.value.trim()) {
                showError(sickHospital, 'Please specify illness details');
                isValid = false;
            }
            break;
            
        case 'Special Leave Benefits for Women':
            const womenIllness = document.getElementById('women_illness');
            if (!womenIllness.value.trim()) {
                showError(womenIllness, 'Please specify illness');
                isValid = false;
            }
            break;
            
        case 'Study Leave':
            const studyPurposes = document.querySelectorAll('input[name="study_purpose[]"]:checked');
            if (studyPurposes.length === 0) {
                showError(document.getElementById('study-fields'), 'Please select at least one study purpose');
                isValid = false;
            }
            break;
    }
    
    return isValid;
}

function validateDates() {
    const startDate = document.getElementById('start_date');
    const endDate = document.getElementById('end_date');
    const numberOfDays = document.getElementById('number_of_days');
    
    if (startDate.value && endDate.value) {
        if (endDate.value < startDate.value) {
            showError(endDate, 'End date cannot be before start date');
            return false;
        }
        
        const calculatedDays = calculateWorkingDays(startDate.value, endDate.value);
        const inputDays = parseInt(numberOfDays.value);
        
        if (inputDays && calculatedDays !== inputDays) {
            showError(numberOfDays, `Number of working days should be ${calculatedDays} based on the selected dates`);
            return false;
        }
    }
    
    return true;
}

// ===========================
// Error Handling
// ===========================
function showError(field, message) {
    clearError(field);
    
    field.classList.add('error');
    
    const errorElement = document.createElement('div');
    errorElement.className = 'error-message';
    errorElement.textContent = message;
    
    if (field.type === 'radio' || field.type === 'checkbox') {
        const container = field.closest('.leave-types, .conditional-fields, .checkbox-group, .radio-group');
        if (container) {
            container.appendChild(errorElement);
        }
    } else {
        field.parentNode.appendChild(errorElement);
    }
}

function clearError(field) {
    field.classList.remove('error');
    
    const errorElement = field.parentNode.querySelector('.error-message');
    if (errorElement) {
        errorElement.remove();
    }
    
    // Also check parent containers for radio/checkbox errors
    const container = field.closest('.leave-types, .conditional-fields, .checkbox-group, .radio-group');
    if (container) {
        const containerError = container.querySelector('.error-message');
        if (containerError) {
            containerError.remove();
        }
    }
}

function scrollToFirstError() {
    const firstError = document.querySelector('.error');
    if (firstError) {
        firstError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        firstError.focus();
    }
}

// ===========================
// Form Interactions
// ===========================
function setupFormInteractions() {
    // Auto-fill date of filing with today's date
    const dateOfFiling = document.getElementById('date_of_filing');
    if (dateOfFiling && !dateOfFiling.value) {
        dateOfFiling.value = new Date().toISOString().split('T')[0];
    }
    
    // Handle office dropdown "Others" option
    const officeSelect = document.getElementById('office');
    if (officeSelect) {
        officeSelect.addEventListener('change', function() {
            if (this.value === 'Others') {
                const input = document.createElement('input');
                input.type = 'text';
                input.name = 'office_other';
                input.className = 'form-input';
                input.placeholder = 'Please specify your office/department';
                input.required = true;
                this.parentNode.appendChild(input);
                this.required = false;
            } else {
                const otherInput = this.parentNode.querySelector('input[name="office_other"]');
                if (otherInput) {
                    otherInput.remove();
                }
                this.required = true;
            }
        });
    }
    
    // Handle position dropdown "Others" option
    const positionSelect = document.getElementById('position');
    if (positionSelect) {
        positionSelect.addEventListener('change', function() {
            if (this.value === 'Others') {
                const input = document.createElement('input');
                input.type = 'text';
                input.name = 'position_other';
                input.className = 'form-input';
                input.placeholder = 'Please specify your position';
                input.required = true;
                this.parentNode.appendChild(input);
                this.required = false;
            } else {
                const otherInput = this.parentNode.querySelector('input[name="position_other"]');
                if (otherInput) {
                    otherInput.remove();
                }
                this.required = true;
            }
        });
    }
    
    // Format salary input
    const salaryInput = document.getElementById('salary');
    if (salaryInput) {
        salaryInput.addEventListener('input', function() {
            // Remove non-numeric characters except decimal point
            this.value = this.value.replace(/[^0-9.]/g, '');
            
            // Ensure only one decimal point
            const parts = this.value.split('.');
            if (parts.length > 2) {
                this.value = parts[0] + '.' + parts.slice(1).join('');
            }
        });
    }
    
    // Add loading state to form submission
    const form = document.getElementById('leaveApplicationForm');
    if (form) {
        form.addEventListener('submit', function() {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span>⏳</span><span>Processing...</span>';
                submitBtn.classList.add('loading');
            }
        });
    }
}

// ===========================
// Utility Functions
// ===========================
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('en-PH', {
        style: 'currency',
        currency: 'PHP'
    }).format(amount);
}

function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-PH', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// ===========================
// Auto-save functionality
// ===========================
function setupAutoSave() {
    const form = document.getElementById('leaveApplicationForm');
    const inputs = form.querySelectorAll('input, select, textarea');
    
    // Load saved data
    const savedData = localStorage.getItem('leaveApplicationDraft');
    if (savedData) {
        try {
            const data = JSON.parse(savedData);
            inputs.forEach(input => {
                if (data[input.name]) {
                    if (input.type === 'radio' || input.type === 'checkbox') {
                        input.checked = data[input.name];
                    } else {
                        input.value = data[input.name];
                    }
                }
            });
            
            // Trigger change events to update UI
            const leaveTypeRadio = document.querySelector('input[name="leave_type"]:checked');
            if (leaveTypeRadio) {
                updateConditionalFields(leaveTypeRadio.value);
            }
        } catch (error) {
            console.error('Error loading saved data:', error);
        }
    }
    
    // Auto-save on input change
    let saveTimeout;
    inputs.forEach(input => {
        input.addEventListener('input', function() {
            clearTimeout(saveTimeout);
            saveTimeout = setTimeout(() => {
                const formData = new FormData(form);
                const data = {};
                formData.forEach((value, key) => {
                    if (input.type === 'radio' || input.type === 'checkbox') {
                        if (!data[key]) data[key] = [];
                        if (input.checked) data[key].push(value);
                    } else {
                        data[key] = value;
                    }
                });
                localStorage.setItem('leaveApplicationDraft', JSON.stringify(data));
            }, 1000);
        });
    });
}

// Initialize auto-save
setupAutoSave();

// ===========================
// Performance Optimizations
// ===========================
function setupPerformanceOptimizations() {
    // Lazy loading for form sections
    const lazyElements = document.querySelectorAll('.lazy-load');
    
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('loaded');
                observer.unobserve(entry.target);
            }
        });
    }, {
        rootMargin: '50px 0px',
        threshold: 0.1
    });
    
    lazyElements.forEach(el => observer.observe(el));
    
    // Optimize form submissions
    const form = document.getElementById('leaveApplicationForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Show loading state immediately
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Submitting...';
            }
            
            // Add loading class to form
            form.classList.add('loading');
        });
    }
    
    // Debounce input events for better performance
    const inputs = document.querySelectorAll('.form-input');
    inputs.forEach(input => {
        let timeout;
        input.addEventListener('input', function() {
            clearTimeout(timeout);
            timeout = setTimeout(() => {
                // Process input after user stops typing
                this.dispatchEvent(new Event('inputDebounced'));
            }, 300);
        });
    });
    
    // Preload critical resources
    preloadCriticalResources();
}

function preloadCriticalResources() {
    // Preload CSS and JS files
    const criticalResources = [
        'application-form.css',
        'navigation-throttle.js'
    ];
    
    criticalResources.forEach(resource => {
        const link = document.createElement('link');
        link.rel = 'preload';
        link.href = resource;
        if (resource.endsWith('.css')) {
            link.as = 'style';
        } else if (resource.endsWith('.js')) {
            link.as = 'script';
        }
        document.head.appendChild(link);
    });
}

// Initialize performance optimizations
setupPerformanceOptimizations();

// ===========================
// Navigation Throttle Integration
// ===========================
function setupNavigationThrottle() {
    // Reset throttle before form submission
    const form = document.getElementById('leaveApplicationForm');
    if (form) {
        form.addEventListener('submit', function(e) {
            // Reset any existing throttle state
            if (window.navigationThrottle) {
                window.navigationThrottle.reset();
            }
        });
    }
    
    // Add throttle reset on navigation
    const navLinks = document.querySelectorAll('.form-nav a');
    navLinks.forEach(link => {
        link.addEventListener('click', function() {
            if (window.navigationThrottle) {
                window.navigationThrottle.reset();
            }
        });
    });
}

// Initialize throttle integration
setupNavigationThrottle();

// ===========================
// Salary Handling
// ===========================
function setupSalaryHandling() {
    const salarySelect = document.getElementById('salary');
    const customSalaryInput = document.getElementById('custom_salary');
    
    if (salarySelect && customSalaryInput) {
        salarySelect.addEventListener('change', function() {
            if (this.value === 'custom') {
                customSalaryInput.style.display = 'block';
                customSalaryInput.required = true;
                customSalaryInput.focus();
            } else {
                customSalaryInput.style.display = 'none';
                customSalaryInput.required = false;
                customSalaryInput.value = '';
            }
        });
        
        // Format custom salary input
        customSalaryInput.addEventListener('input', function() {
            // Remove non-numeric characters except decimal point
            this.value = this.value.replace(/[^0-9.]/g, '');
            
            // Ensure only one decimal point
            const parts = this.value.split('.');
            if (parts.length > 2) {
                this.value = parts[0] + '.' + parts.slice(1).join('');
            }
            
            // Limit to 2 decimal places
            if (parts.length === 2 && parts[1].length > 2) {
                this.value = parts[0] + '.' + parts[1].substring(0, 2);
            }
        });
    }
}

// Global function for salary selection
function updateCustomSalary() {
    const salarySelect = document.getElementById('salary');
    const customSalaryInput = document.getElementById('custom_salary');
    
    if (salarySelect && customSalaryInput) {
        if (salarySelect.value === 'custom') {
            customSalaryInput.style.display = 'block';
            customSalaryInput.required = true;
            customSalaryInput.focus();
        } else {
            customSalaryInput.style.display = 'none';
            customSalaryInput.required = false;
            customSalaryInput.value = '';
        }
    }
}
