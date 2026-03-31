# HR Management System - Mini ERP

A comprehensive HR Management System built with Plain PHP and MySQL that manages employee attendance, payroll automation, performance appraisal, and promotion decisions.

## Features

### 🔐 Authentication Module
- Secure login system with session management
- Role-based access control (Admin, HR Manager, Employee)
- Logout functionality

### 👥 Employee Management
- Complete CRUD operations for employees
- Employee profile management
- Department and position tracking
- Salary and hire date management

### ⏰ Attendance Tracking
- Employee check-in/check-out functionality
- Manual attendance marking (Present, Absent, Leave, Half Day)
- Monthly attendance reports
- Attendance statistics for payroll calculation

### 💰 Payroll Automation
- Automatic salary calculation
- Allowances and deductions management
- Net salary calculation with formulas
- Payroll reports and salary slips
- Payment status tracking

### 📊 Performance Appraisal
- Multi-criteria performance evaluation
- Automated score calculation
- Performance history tracking
- Review management system

### 🏆 Promotion Decision System
- Performance-based promotion eligibility
- Automated promotion recommendations
- Promotion approval workflow
- Career progression tracking

### 📈 Reports Dashboard
- Comprehensive reporting system
- Department-wise statistics
- Real-time analytics
- Export and print functionality

## System Requirements

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache/Nginx web server
- Modern web browser

## Installation

### 1. Database Setup

1. Create a MySQL database named `erp_hr_system`
2. Import the provided `database_schema.sql` file
3. Update database credentials in `config/database.php`

```sql
CREATE DATABASE erp_hr_system;
USE erp_hr_system;
-- Import database_schema.sql
```

### 2. Configuration

1. Update database connection details in `config/database.php`:
```php
private $host = "localhost";
private $db_name = "erp_hr_system";
private $username = "root";
private $password = "";
```

### 3. Web Server Setup

1. Place the project files in your web server's document root
2. Ensure the `assets/` directory is writable by the web server
3. Configure your web server to point to the project directory

### 4. Access the System

1. Open your web browser and navigate to `http://localhost/attendance-ERP/`
2. Login with default credentials:
   - Username: `admin`
   - Password: `admin123`

## Project Structure

```
erp_hr_system/
├── config/
│   └── database.php          # Database configuration
├── auth/
│   ├── login.php             # Login page
│   └── logout.php            # Logout handler
├── dashboard/
│   └── hr_dashboard.php      # Main dashboard
├── employees/
│   ├── add_employee.php      # Add new employee
│   ├── edit_employee.php     # Edit employee details
│   └── list_employees.php    # Employee listing
├── attendance/
│   ├── mark_attendance.php   # Mark attendance
│   └── attendance_report.php # Attendance reports
├── payroll/
│   ├── generate_payroll.php  # Generate payroll
│   ├── payroll_report.php    # Payroll reports
│   ├── salary_slip.php       # Individual salary slip
│   └── update_payroll_status.php # Update payment status
├── performance/
│   ├── add_review.php        # Add performance review
│   ├── calculate_score.php   # Calculate performance scores
│   └── performance_report.php # Performance reports
├── promotion/
│   ├── check_eligibility.php # Check promotion eligibility
│   ├── approve_promotion.php # Approve promotions
│   └── promotion_list.php    # List all promotions
├── reports/
│   └── all_reports.php       # Reports dashboard
├── assets/
│   ├── css/
│   │   └── style.css         # Custom styles
│   └── js/                   # JavaScript files
├── index.php                 # Entry point
└── database_schema.sql       # Database schema
```

## Database Schema

The system uses the following main tables:

- **users** - Authentication and user management
- **employees** - Employee information and profiles
- **attendance** - Attendance records and tracking
- **payroll** - Payroll calculations and records
- **performance_reviews** - Performance evaluation data
- **promotions** - Promotion requests and approvals
- **leave_requests** - Leave management (additional feature)

## Key Features Explained

### Performance Score Calculation
The system calculates performance scores using the formula:
```
Total Score = (Attendance Score + Task Score + Manager Feedback) / 3
```

### Promotion Rules
- **Score ≥ 80**: Eligible for Promotion
- **Score 60–79**: Salary Increment (10-15%)
- **Score < 60**: Training Required

### Payroll Calculation
```
Net Salary = Basic Salary + Allowances - Deductions + Overtime Pay
```

## Security Features

- Prepared statements to prevent SQL injection
- Session-based authentication
- Input validation and sanitization
- Password hashing using PHP's built-in functions

## Browser Compatibility

The system is compatible with all modern web browsers:
- Google Chrome (Recommended)
- Mozilla Firefox
- Microsoft Edge
- Safari

## Support and Maintenance

### Regular Maintenance Tasks
1. Backup database regularly
2. Update PHP and MySQL versions
3. Monitor system logs
4. Review user access permissions

### Troubleshooting

**Common Issues:**

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL server is running
   - Verify database exists

2. **Session Issues**
   - Check PHP session configuration
   - Ensure proper file permissions
   - Clear browser cookies

3. **File Upload Issues**
   - Check `assets/` directory permissions
   - Verify PHP upload limits
   - Ensure sufficient disk space

## Future Enhancements

Potential features for future versions:
- Email notifications
- Advanced reporting with charts
- Mobile app compatibility
- API integration
- Multi-language support
- Advanced leave management
- Employee self-service portal

## License

This project is for educational and demonstration purposes. Please modify according to your organization's requirements.

## Credits

Developed using:
- PHP (Backend)
- MySQL (Database)
- Bootstrap 5 (UI Framework)
- Font Awesome (Icons)
- Vanilla JavaScript (Frontend interactions)

---

**Note**: This is a demonstration system. For production use, ensure proper security measures, regular backups, and compliance with data protection regulations.
