-- ERP HR Management System Database Schema
-- Create Database
CREATE DATABASE IF NOT EXISTS erp_hr_system;
USE erp_hr_system;

-- Users Table for Authentication
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'hr_manager', 'employee') NOT NULL DEFAULT 'employee',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Employees Table
CREATE TABLE employees (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    department VARCHAR(50) NOT NULL,
    position VARCHAR(50) NOT NULL,
    salary DECIMAL(10,2) NOT NULL,
    hire_date DATE NOT NULL,
    email VARCHAR(100),
    phone VARCHAR(20),
    address TEXT,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Attendance Table
CREATE TABLE attendance (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    date DATE NOT NULL,
    status ENUM('present', 'absent', 'leave', 'half_day') NOT NULL DEFAULT 'present',
    check_in TIME,
    check_out TIME,
    total_hours DECIMAL(4,2),
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE,
    UNIQUE KEY unique_attendance (employee_id, date)
);

-- Payroll Table
CREATE TABLE payroll (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    basic_salary DECIMAL(10,2) NOT NULL,
    allowance DECIMAL(10,2) DEFAULT 0.00,
    deduction DECIMAL(10,2) DEFAULT 0.00,
    overtime_pay DECIMAL(10,2) DEFAULT 0.00,
    net_salary DECIMAL(10,2) NOT NULL,
    pay_month DATE NOT NULL,
    payment_date DATE,
    status ENUM('pending', 'processed', 'paid') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE,
    UNIQUE KEY unique_payroll (employee_id, pay_month)
);

-- Performance Reviews Table
CREATE TABLE performance_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    attendance_score DECIMAL(5,2) NOT NULL,
    task_score DECIMAL(5,2) NOT NULL,
    manager_feedback DECIMAL(5,2) NOT NULL,
    total_score DECIMAL(5,2) NOT NULL,
    review_date DATE NOT NULL,
    reviewer VARCHAR(100),
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE
);

-- Promotions Table
CREATE TABLE promotions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    old_position VARCHAR(50) NOT NULL,
    new_position VARCHAR(50) NOT NULL,
    old_salary DECIMAL(10,2) NOT NULL,
    new_salary DECIMAL(10,2) NOT NULL,
    performance_score DECIMAL(5,2) NOT NULL,
    approval_status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approval_date DATE,
    approved_by VARCHAR(100),
    effective_date DATE,
    comments TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE
);

-- Leave Requests Table (Additional for better HR management)
CREATE TABLE leave_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    employee_id VARCHAR(20) NOT NULL,
    leave_type ENUM('sick', 'casual', 'annual', 'maternity', 'paternity') NOT NULL,
    start_date DATE NOT NULL,
    end_date DATE NOT NULL,
    total_days INT NOT NULL,
    reason TEXT,
    status ENUM('pending', 'approved', 'rejected') DEFAULT 'pending',
    approved_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (employee_id) REFERENCES employees(employee_id) ON DELETE CASCADE
);

-- Insert Default Admin User (Password: admin123)
INSERT INTO users (username, password, role) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- Insert Sample Data for Testing
INSERT INTO employees (employee_id, name, department, position, salary, hire_date, email, phone) VALUES 
('EMP001', 'John Doe', 'IT', 'Software Developer', 50000.00, '2023-01-15', 'john@company.com', '1234567890'),
('EMP002', 'Jane Smith', 'HR', 'HR Manager', 60000.00, '2022-06-20', 'jane@company.com', '0987654321'),
('EMP003', 'Mike Johnson', 'Finance', 'Accountant', 45000.00, '2023-03-10', 'mike@company.com', '1122334455');

-- Insert Sample Attendance Data
INSERT INTO attendance (employee_id, date, status, check_in, check_out, total_hours) VALUES 
('EMP001', '2024-03-25', 'present', '09:00:00', '18:00:00', 9.00),
('EMP002', '2024-03-25', 'present', '08:30:00', '17:30:00', 9.00),
('EMP003', '2024-03-25', 'present', '09:15:00', '18:15:00', 9.00);

-- Insert Sample Performance Review
INSERT INTO performance_reviews (employee_id, attendance_score, task_score, manager_feedback, total_score, review_date, reviewer) VALUES 
('EMP001', 85.00, 90.00, 88.00, 87.67, '2024-03-20', 'Jane Smith'),
('EMP002', 95.00, 92.00, 94.00, 93.67, '2024-03-20', 'Admin'),
('EMP003', 78.00, 82.00, 80.00, 80.00, '2024-03-20', 'Jane Smith');
