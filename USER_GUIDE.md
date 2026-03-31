# HR Management System - User Guide

## 📋 Table of Contents
1. [Getting Started](#getting-started)
2. [Login and Authentication](#login-and-authentication)
3. [Dashboard Overview](#dashboard-overview)
4. [Employee Management](#employee-management)
5. [Attendance Tracking](#attendance-tracking)
6. [Payroll Management](#payroll-management)
7. [Performance Reviews](#performance-reviews)
8. [Promotion Management](#promotion-management)
9. [Reports and Analytics](#reports-and-analytics)
10. [Employee Self-Service](#employee-self-service)
11. [Troubleshooting](#troubleshooting)

---

## 🚀 Getting Started

### System Requirements
- Modern web browser (Chrome, Firefox, Safari, Edge)
- Internet connection
- Valid login credentials

### Access URL
```
http://localhost/attendance-ERP/
```

### Default Login Credentials
```
Username: admin
Password: password
```

---

## 🔐 Login and Authentication

### Step 1: Access the Login Page
1. Open your web browser
2. Navigate to: `http://localhost/attendance-ERP/`
3. You will be redirected to the login page

### Step 2: Enter Credentials
1. **Username**: Enter your assigned username
2. **Password**: Enter your password
3. Click **Login** button

### Step 3: Dashboard Access
- Successful login redirects to the HR Dashboard
- If credentials are incorrect, you'll see an error message
- Use the **Logout** link to end your session

---

## 📊 Dashboard Overview

The dashboard provides a quick overview of key HR metrics:

### Key Statistics Cards
- **Total Employees**: Number of active employees
- **Today's Attendance**: Employees present today
- **Pending Payroll**: Payroll awaiting processing
- **Promotion Candidates**: Employees eligible for promotion

### Quick Actions
- **Add Employee**: Quick access to employee registration
- **Mark Attendance**: Navigate to attendance management
- **Generate Payroll**: Access payroll generation
- **Add Review**: Create performance reviews

### Navigation Menu
Left sidebar provides access to all modules:
- 🏠 **Dashboard**: Main overview page
- 👥 **Employees**: Employee management
- ⏰ **Attendance**: Attendance tracking
- 💰 **Payroll**: Salary and compensation
- 📈 **Performance**: Performance reviews
- 🏆 **Promotions**: Promotion management
- 📋 **Reports**: Analytics and reports

---

## 👥 Employee Management

### Add New Employee
1. Navigate to **Employees** → Click **Add Employee**
2. Fill in the required information:
   - **Employee ID**: Unique identifier (e.g., EMP001)
   - **Name**: Full name of the employee
   - **Department**: Select from dropdown (IT, HR, Finance, etc.)
   - **Position**: Job title/role
   - **Salary**: Monthly salary amount
   - **Hire Date**: Date of employment
   - **Contact Information**: Email, phone, address (optional)
3. Click **Add Employee** to save

### View Employee List
1. Navigate to **Employees** → **List Employees**
2. Use the search bar to find specific employees
3. Table shows all employee details with status indicators
4. **Actions** available:
   - ✏️ **Edit**: Modify employee information
   - 🗑️ **Delete**: Remove employee record

### Edit Employee
1. From employee list, click the **Edit** button
2. Modify any required fields
3. Click **Update Employee** to save changes

---

## ⏰ Attendance Tracking

### HR Admin - Mark Attendance
1. Navigate to **Attendance** → **Mark Attendance**
2. **Check-In/Check-Out Section**:
   - Select employee from dropdown
   - Click **Check In** to record arrival
   - Click **Check Out** to record departure
3. **Manual Attendance Section**:
   - Select employee and date
   - Choose status (Present, Absent, Leave, Half Day)
   - Add notes if needed
   - Click **Mark Attendance**

### Employee Self-Service
1. Navigate to: `attendance/employee_attendance.php`
2. View current time and attendance status
3. Click **Check In** when arriving
4. Click **Check Out** when leaving
5. View weekly attendance summary

### Attendance Reports
1. Navigate to **Attendance** → **Attendance Report**
2. Filter by month and/or employee
3. View statistics:
   - Total days, present days, absent days, leave days
   - Detailed attendance table with check-in/out times
4. Print or export reports as needed

---

## 💰 Payroll Management

### Generate Payroll
1. Navigate to **Payroll** → **Generate Payroll**
2. Select payroll month
3. Check employees to include in payroll
4. System automatically calculates:
   - **Basic Salary**: From employee record
   - **Allowances**: Based on attendance (10% bonus for 95%+ attendance)
   - **Deductions**: Standard 5% tax deduction
   - **Net Salary**: Final amount after calculations
5. Click **Generate Payroll** to create records

### View Payroll Reports
1. Navigate to **Payroll** → **Payroll Report**
2. Filter by month and status
3. View summary statistics:
   - Total employees, basic salary, allowances, net salary
4. Detailed payroll table with individual breakdowns
5. **Actions**:
   - 📄 **Salary Slip**: Generate individual salary slip
   - ⚙️ **Process**: Mark as processed
   - 💵 **Pay**: Mark as paid

### Salary Slip
1. From payroll report, click **Slip** for any employee
2. View detailed salary breakdown:
   - Earnings (Basic, HRA, Medical, Special)
   - Deductions (Tax, PF, Professional Tax)
   - Net salary calculation
3. Print or save the salary slip

---

## 📈 Performance Reviews

### Add Performance Review
1. Navigate to **Performance** → **Add Review**
2. Select employee and review date
3. Enter scores (0-100):
   - **Attendance Score**: Based on punctuality and presence
   - **Task Score**: Based on task completion and quality
   - **Manager Feedback**: Overall performance evaluation
4. **Total Score** is automatically calculated: `(Attendance + Task + Feedback) ÷ 3`
5. Add reviewer name and comments
6. Click **Add Review**

### Calculate Performance Score
1. Navigate to **Performance** → **Calculate Score**
2. Select employee from dropdown
3. System calculates:
   - **Attendance Score**: Based on current month's attendance
   - **Task Score**: Default 85 (from task management system)
   - **Manager Feedback**: Latest feedback score
   - **Total Score**: Weighted average
4. View performance history and trends

### Performance Reports
1. Navigate to **Performance** → **Performance Report**
2. Filter by department and time period
3. View statistics:
   - Total reviews, excellent/good/needs improvement counts
   - Average performance score
4. Detailed review table with performance levels
5. Export or print reports

---

## 🏆 Promotion Management

### Check Promotion Eligibility
1. Navigate to **Promotions** → **Check Eligibility**
2. **Promotion Rules**:
   - 🟢 **Score ≥ 80**: Eligible for promotion
   - 🟡 **Score 60-79**: Salary increment (10-15%)
   - 🔴 **Score < 60**: Training required
3. View current performance-based eligibility
4. **Actions**:
   - ➕ **Create Request**: Generate promotion request
   - 👁️ **Details**: View performance details

### Create Promotion Request
1. From eligibility check, click **Create Request**
2. Review employee information and performance score
3. Enter promotion details:
   - **New Position**: Suggested based on career path
   - **New Salary**: Calculated based on performance
   - **Justification**: Reason for promotion
4. Click **Submit Promotion Request**

### Approve Promotions
1. From eligibility page, view **Pending Promotion Requests**
2. Click **Approve** for any pending request
3. Review and modify details if needed
4. Set effective date and add comments
5. Click **Approve Promotion** to:
   - Update employee position and salary
   - Mark promotion as approved
   - Record approval details

### Promotion History
1. Navigate to **Promotions** → **Promotion List**
2. View all promotion requests with status
3. Filter by status and department
4. Export promotion reports

---

## 📋 Reports and Analytics

### Reports Dashboard
1. Navigate to **Reports** → **All Reports**
2. View key statistics:
   - Total employees, present today, pending payroll
   - Average performance score, recent promotions
3. **Quick Access** to all module reports
4. **Department Statistics** with attendance and salary data
5. **Recent Activities** timeline

### Module-Specific Reports
Each module provides detailed reports:
- **Employee List**: Complete employee directory
- **Attendance Report**: Monthly attendance summaries
- **Payroll Report**: Salary and compensation reports
- **Performance Report**: Performance analytics
- **Promotion Report**: Promotion tracking

### Export and Print
- All reports support printing functionality
- Use browser's print function for hard copies
- Reports are formatted for professional printing

---

## 👤 Employee Self-Service

### Attendance Portal
Employees can access their own attendance page:
```
http://localhost/attendance-ERP/attendance/employee_attendance.php
```

**Features:**
- Real-time clock display
- One-click check-in/check-out
- Today's attendance status
- Weekly attendance summary
- Personal attendance statistics

### Usage Instructions
1. **Check-In**: Click green "Check In" button when arriving
2. **Check-Out**: Click orange "Check Out" button when leaving
3. **View History**: See weekly attendance patterns
4. **Track Hours**: Monitor total work hours

---

## 🔧 Troubleshooting

### Common Issues

#### Login Problems
**Issue**: "Invalid username or password"
**Solution**:
1. Check credentials are correct
2. Ensure database is imported
3. Verify admin user exists in database

#### Attendance Issues
**Issue**: "Already checked in today"
**Solution**:
1. Check if you already checked in
2. Use employee attendance page for self-service
3. Contact HR to reset attendance if needed

#### Payroll Issues
**Issue**: Payroll not generating
**Solution**:
1. Ensure employee has salary data
2. Check attendance records for the month
3. Verify payroll doesn't already exist

#### Performance Issues
**Issue**: Cannot calculate performance score
**Solution**:
1. Ensure employee has attendance records
2. Check if performance review exists
3. Verify employee is active status

### Error Messages

| Error Message | Cause | Solution |
|---------------|-------|----------|
| Database connection failed | Database not running | Start MySQL/XAMPP |
| Invalid credentials | Wrong username/password | Use correct login details |
| Permission denied | File permissions issue | Check folder permissions |
| Page not found | Wrong URL | Verify correct path |

### Support Information

For additional help:
1. Check this user guide
2. Review error messages carefully
3. Verify database connection
4. Contact system administrator

---

## 📱 Quick Reference

### Default Credentials
```
Username: admin
Password: password
```

### Key URLs
- **Login**: `/auth/login.php`
- **Dashboard**: `/dashboard/hr_dashboard.php`
- **Employee Attendance**: `/attendance/employee_attendance.php`
- **Test Admin**: `/test_admin.php` (for troubleshooting)

### Performance Score Formula
```
Total Score = (Attendance Score + Task Score + Manager Feedback) ÷ 3
```

### Promotion Rules
- **≥ 80**: Promotion eligible
- **60-79**: Salary increment
- **< 60**: Training required

### Payroll Formula
```
Net Salary = Basic Salary + Allowances - Deductions + Overtime Pay
```

---

## 🎯 Best Practices

### For HR Administrators
1. Regularly update employee information
2. Monitor attendance patterns
3. Process payroll on time
4. Conduct regular performance reviews
5. Review promotion requests promptly

### For Employees
1. Check in/out daily and on time
2. Review attendance records regularly
3. Report any discrepancies to HR
4. Keep personal information updated

### System Maintenance
1. Regular database backups
2. Monitor system performance
3. Update software as needed
4. Review access permissions

---

**Last Updated**: March 2026  
**Version**: 1.0  
**System**: HR Management System v1.0

For technical support or questions, contact your system administrator.
