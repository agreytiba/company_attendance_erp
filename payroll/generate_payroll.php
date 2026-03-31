<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$message = '';
$message_type = '';

// Handle payroll generation
if (isset($_POST['generate_payroll'])) {
    $pay_month = $_POST['pay_month'];
    $employee_ids = $_POST['employee_ids'];
    
    $generated_count = 0;
    $error_count = 0;
    
    foreach ($employee_ids as $employee_id) {
        // Get employee details
        $query = "SELECT name, salary FROM employees WHERE employee_id = :employee_id AND status = 'active'";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->execute();
        $employee = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($employee) {
            // Calculate attendance-based allowance (bonus for good attendance)
            $start_date = $pay_month . '-01';
            $end_date = date('Y-m-t', strtotime($start_date));
            
            $query = "SELECT COUNT(*) as present_days FROM attendance 
                      WHERE employee_id = :employee_id AND date BETWEEN :start_date AND :end_date AND status = 'present'";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id);
            $stmt->bindParam(':start_date', $start_date);
            $stmt->bindParam(':end_date', $end_date);
            $stmt->execute();
            $attendance_data = $stmt->fetch(PDO::FETCH_ASSOC);
            
            $present_days = $attendance_data['present_days'];
            $working_days = date('t', strtotime($start_date));
            
            // Calculate allowance (10% of basic salary for perfect attendance)
            $attendance_bonus = 0;
            if ($present_days >= $working_days * 0.95) { // 95% or more attendance
                $attendance_bonus = $employee['salary'] * 0.10;
            }
            
            $basic_salary = $employee['salary'];
            $allowance = $attendance_bonus + 500; // Base allowance $500
            $deduction = $basic_salary * 0.05; // 5% tax deduction
            $overtime_pay = 0; // Can be calculated based on overtime records
            
            $net_salary = $basic_salary + $allowance + $overtime_pay - $deduction;
            
            // Check if payroll already exists
            $query = "SELECT id FROM payroll WHERE employee_id = :employee_id AND pay_month = :pay_month";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':employee_id', $employee_id);
            $stmt->bindParam(':pay_month', $pay_month);
            $stmt->execute();
            
            if ($stmt->rowCount() == 0) {
                // Insert new payroll record
                $query = "INSERT INTO payroll (employee_id, basic_salary, allowance, deduction, overtime_pay, net_salary, pay_month, status) 
                          VALUES (:employee_id, :basic_salary, :allowance, :deduction, :overtime_pay, :net_salary, :pay_month, 'pending')";
                $stmt = $db->prepare($query);
                $stmt->bindParam(':employee_id', $employee_id);
                $stmt->bindParam(':basic_salary', $basic_salary);
                $stmt->bindParam(':allowance', $allowance);
                $stmt->bindParam(':deduction', $deduction);
                $stmt->bindParam(':overtime_pay', $overtime_pay);
                $stmt->bindParam(':net_salary', $net_salary);
                $stmt->bindParam(':pay_month', $pay_month);
                
                if ($stmt->execute()) {
                    $generated_count++;
                } else {
                    $error_count++;
                }
            } else {
                $error_count++;
            }
        } else {
            $error_count++;
        }
    }
    
    if ($generated_count > 0) {
        $message = "Successfully generated payroll for $generated_count employees.";
        if ($error_count > 0) {
            $message .= " Failed for $error_count employees.";
        }
        $message_type = 'success';
    } else {
        $message = 'Failed to generate payroll. Please check if payroll already exists for selected month.';
        $message_type = 'danger';
    }
}

// Get all active employees
$query = "SELECT employee_id, name, department, position, salary FROM employees WHERE status = 'active' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get existing payroll records for current month
$current_month = date('Y-m');
$query = "SELECT p.*, e.name FROM payroll p JOIN employees e ON p.employee_id = e.employee_id WHERE p.pay_month = :current_month ORDER BY e.name";
$stmt = $db->prepare($query);
$stmt->bindParam(':current_month', $current_month);
$stmt->execute();
$existing_payroll = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Payroll - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="../dashboard/hr_dashboard.php">HR Management System</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?>
                </span>
                <a class="nav-link" href="../auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="../dashboard/hr_dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../employees/list_employees.php">
                                <i class="fas fa-users"></i> Employees
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../attendance/mark_attendance.php">
                                <i class="fas fa-clock"></i> Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="generate_payroll.php">
                                <i class="fas fa-dollar-sign"></i> Payroll
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../performance/add_review.php">
                                <i class="fas fa-chart-line"></i> Performance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../promotion/check_eligibility.php">
                                <i class="fas fa-award"></i> Promotions
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../reports/all_reports.php">
                                <i class="fas fa-file-alt"></i> Reports
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Generate Payroll</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="payroll_report.php" class="btn btn-outline-primary">
                            <i class="fas fa-chart-bar"></i> Payroll Report
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Payroll Generation Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-calculator"></i> Generate New Payroll</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="pay_month" class="form-label">Pay Month</label>
                                        <input type="month" class="form-control" id="pay_month" name="pay_month" value="<?php echo date('Y-m'); ?>" required>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label class="form-label">Select Employees</label>
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead>
                                            <tr>
                                                <th><input type="checkbox" id="selectAll" onchange="toggleAll()"></th>
                                                <th>Employee ID</th>
                                                <th>Name</th>
                                                <th>Department</th>
                                                <th>Position</th>
                                                <th>Basic Salary</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($employees as $employee): ?>
                                                <tr>
                                                    <td><input type="checkbox" name="employee_ids[]" value="<?php echo $employee['employee_id']; ?>" class="employee-checkbox"></td>
                                                    <td><?php echo htmlspecialchars($employee['employee_id']); ?></td>
                                                    <td><?php echo htmlspecialchars($employee['name']); ?></td>
                                                    <td><?php echo htmlspecialchars($employee['department']); ?></td>
                                                    <td><?php echo htmlspecialchars($employee['position']); ?></td>
                                                    <td>$<?php echo number_format($employee['salary'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <button type="submit" name="generate_payroll" class="btn btn-primary">
                                <i class="fas fa-calculator"></i> Generate Payroll
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Current Month Payroll -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Current Month Payroll (<?php echo date('F Y'); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($existing_payroll) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Employee</th>
                                            <th>Basic Salary</th>
                                            <th>Allowance</th>
                                            <th>Deduction</th>
                                            <th>Overtime</th>
                                            <th>Net Salary</th>
                                            <th>Status</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($existing_payroll as $payroll): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($payroll['name']); ?></td>
                                                <td>$<?php echo number_format($payroll['basic_salary'], 2); ?></td>
                                                <td>$<?php echo number_format($payroll['allowance'], 2); ?></td>
                                                <td>$<?php echo number_format($payroll['deduction'], 2); ?></td>
                                                <td>$<?php echo number_format($payroll['overtime_pay'], 2); ?></td>
                                                <td><strong>$<?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $payroll['status'] == 'paid' ? 'success' : 
                                                             ($payroll['status'] == 'processed' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst($payroll['status']); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <a href="salary_slip.php?id=<?php echo $payroll['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-file-pdf"></i> Slip
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-info-circle fa-3x mb-3"></i>
                                <p>No payroll records found for the current month.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function toggleAll() {
            const selectAll = document.getElementById('selectAll');
            const checkboxes = document.querySelectorAll('.employee-checkbox');
            checkboxes.forEach(checkbox => {
                checkbox.checked = selectAll.checked;
            });
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
