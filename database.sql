-- Create Database
CREATE DATABASE IF NOT EXISTS leave_management;
USE leave_management;

-- Create Employees Table
CREATE TABLE IF NOT EXISTS employees (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    employee_no VARCHAR(50) UNIQUE NOT NULL,
    school VARCHAR(100),
    division VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Create Leave Forms Table
CREATE TABLE IF NOT EXISTS leave_forms (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    school VARCHAR(100),
    employee_no VARCHAR(50) NOT NULL,
    division VARCHAR(100),
    special_order_no VARCHAR(100),
    earned_leave INT DEFAULT 0,
    enjoyed_leave INT DEFAULT 0,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_no) REFERENCES employees(employee_no) ON DELETE CASCADE,
    INDEX idx_division (division),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
);

-- Create Period Service Table
CREATE TABLE IF NOT EXISTS period_services (
    id INT PRIMARY KEY AUTO_INCREMENT,
    leave_form_id INT NOT NULL,
    period_service VARCHAR(200) NOT NULL,
    earned_leave INT DEFAULT 0,
    enjoyed_leave INT DEFAULT 0,
    balance INT DEFAULT 0,
    special_order_no VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (leave_form_id) REFERENCES leave_forms(id) ON DELETE CASCADE,
    INDEX idx_leave_form_id (leave_form_id)
);

-- Create Divisions Table
CREATE TABLE IF NOT EXISTS divisions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    division_name VARCHAR(100) UNIQUE NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert sample divisions
INSERT INTO divisions (division_name, description) VALUES
('Academic Affairs', 'Academic-related division'),
('Administration', 'General administration'),
('Finance', 'Finance and budget'),
('Human Resources', 'HR department'),
('Student Services', 'Student support services');

-- Insert sample employees
INSERT INTO employees (name, employee_no, school, division) VALUES
('Juan Dela Cruz', 'EMP001', 'College of Education', 'Academic Affairs'),
('Maria Santos', 'EMP002', 'College of Engineering', 'Academic Affairs'),
('Pedro Reyes', 'EMP003', 'Main Office', 'Administration'),
('Ana Garcia', 'EMP004', 'Finance Office', 'Finance'),
('Carlos Lopez', 'EMP005', 'HR Office', 'Human Resources');

-- Create Leave Balance Table
CREATE TABLE IF NOT EXISTS leave_balance (
    id INT PRIMARY KEY AUTO_INCREMENT,
    employee_no VARCHAR(50) NOT NULL,
    year INT,
    total_leave INT DEFAULT 0,
    used_leave INT DEFAULT 0,
    remaining_leave INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_no) REFERENCES employees(employee_no) ON DELETE CASCADE,
    UNIQUE KEY unique_year (employee_no, year)
);

-- Create Approval Logs Table
CREATE TABLE IF NOT EXISTS approval_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    leave_form_id INT NOT NULL,
    approved_by VARCHAR(100),
    approval_status ENUM('approved', 'rejected') NOT NULL,
    remarks TEXT,
    approved_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (leave_form_id) REFERENCES leave_forms(id) ON DELETE CASCADE
);
