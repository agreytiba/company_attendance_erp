<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');
$status = isset($_GET['status']) ? $_GET['status'] : '';

// Build payroll query
$query = "SELECT p.*, e.name, e.department FROM payroll p 
          JOIN employees e ON p.employee_id = e.employee_id 
          WHERE p.pay_month LIKE :month";
$params = [':month' => $month . '%'];

if (!empty($status)) {
    $query .= " AND p.status = :status";
    $params[':status'] = $status;
}

$query .= " ORDER BY e.name";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$payroll_records = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_basic = 0;
_total_allowance = 0;
$total_deduction = 0;
$total_overtime = 0;
$total_net = 0;

foreach ($payroll_records as $record) {
    $total_basic += $record['basic_salary'];
    $total_allowance += $record['allowance'];
    $total_deduction += $record['deduction'];
    $total_overtime += $record['overtime_pay'];
    $total_net += $record['net_salary'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payroll Report - HR Management System</title>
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
                    <h1 class="h2">Payroll Report</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="generate_payroll.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left"></i> Back to Generate Payroll
                        </a>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="month" class="form-label">Month</label>
                                    <input type="month" class="form-control" id="month" name="month" value="<?php echo htmlspecialchars($month); ?>">
                                </div>
                                <div class="col-md-4">
                                    <label for="status" class="form-label">Status</label>
                                    <select class="form-select" id="status" name="status">
                                        <option value="">All Status</option>
                                        <option value="pending" <?php echo $status == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                        <option value="processed" <?php echo $status == 'processed' ? 'selected' : ''; ?>>Processed</option>
                                        <option value="paid" <?php echo $status == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                    </select>
                                </div>
                                <div class="col-md-4 d-flex align-items-end">
                                    <button type="submit" class="btn btn-primary w-100">
                                        <i class="fas fa-filter"></i> Apply Filter
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-primary">Total Employees</h5>
                                <h2><?php echo count($payroll_records); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-info">Total Basic Salary</h5>
                                <h2>$<?php echo number_format($total_basic, 2); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-success">Total Allowances</h5>
                                <h2>$<?php echo number_format($total_allowance, 2); ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-warning">Total Net Salary</h5>
                                <h2>$<?php echo number_format($total_net, 2); ?></h2>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payroll Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-table"></i> Payroll Records</h5>
                        <button type="button" class="btn btn-sm btn-success" onclick="window.print()">
                            <i class="fas fa-print"></i> Print Report
                        </button>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Basic Salary</th>
                                        <th>Allowance</th>
                                        <th>Deduction</th>
                                        <th>Overtime</th>
                                        <th>Net Salary</th>
                                        <th>Status</th>
                                        <th>Payment Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($payroll_records) > 0): ?>
                                        <?php foreach ($payroll_records as $record): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($record['name']); ?></td>
                                                <td><?php echo htmlspecialchars($record['department']); ?></td>
                                                <td>$<?php echo number_format($record['basic_salary'], 2); ?></td>
                                                <td>$<?php echo number_format($record['allowance'], 2); ?></td>
                                                <td>$<?php echo number_format($record['deduction'], 2); ?></td>
                                                <td>$<?php echo number_format($record['overtime_pay'], 2); ?></td>
                                                <td><strong>$<?php echo number_format($record['net_salary'], 2); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $record['status'] == 'paid' ? 'success' : 
                                                             ($record['status'] == 'processed' ? 'warning' : 'secondary'); 
                                                    ?>">
                                                        <?php echo ucfirst($record['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $record['payment_date'] ? date('M d, Y', strtotime($record['payment_date'])) : '-'; ?></td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="salary_slip.php?id=<?php echo $record['id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-file-pdf"></i> Slip
                                                        </a>
                                                        <?php if ($record['status'] == 'pending'): ?>
                                                            <a href="update_payroll_status.php?id=<?php echo $record['id']; ?>&status=processed" class="btn btn-sm btn-outline-warning">
                                                                <i class="fas fa-check"></i> Process
                                                            </a>
                                                        <?php elseif ($record['status'] == 'processed'): ?>
                                                            <a href="update_payroll_status.php?id=<?php echo $record['id']; ?>&status=paid" class="btn btn-sm btn-outline-success">
                                                                <i class="fas fa-dollar-sign"></i> Pay
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <!-- Totals Row -->
                                        <tr class="table-primary fw-bold">
                                            <td colspan="2">TOTALS</td>
                                            <td>$<?php echo number_format($total_basic, 2); ?></td>
                                            <td>$<?php echo number_format($total_allowance, 2); ?></td>
                                            <td>$<?php echo number_format($total_deduction, 2); ?></td>
                                            <td>$<?php echo number_format($total_overtime, 2); ?></td>
                                            <td>$<?php echo number_format($total_net, 2); ?></td>
                                            <td colspan="3"></td>
                                        </tr>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" class="text-center">No payroll records found for the selected period.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
