<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
$total_employees = 0;
$present_today = 0;
$pending_payroll = 0;
$avg_performance = 0;
$total_promotions = 0;

// Total Employees
$query = "SELECT COUNT(*) as count FROM employees WHERE status = 'active'";
$stmt = $db->prepare($query);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$total_employees = $row['count'];

// Today's Attendance
$today = date('Y-m-d');
$query = "SELECT COUNT(*) as count FROM attendance WHERE date = :today AND status = 'present'";
$stmt = $db->prepare($query);
$stmt->bindParam(':today', $today);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$present_today = $row['count'];

// Pending Payroll
$current_month = date('Y-m-01');
$query = "SELECT COUNT(*) as count FROM payroll WHERE pay_month = :current_month AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':current_month', $current_month);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$pending_payroll = $row['count'];

// Average Performance Score
$query = "SELECT AVG(total_score) as avg_score FROM performance_reviews WHERE review_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $db->prepare($query);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_performance = $row['avg_score'] ? number_format($row['avg_score'], 1) : 0;

// Total Promotions (current month)
$query = "SELECT COUNT(*) as count FROM promotions WHERE approval_status = 'approved' AND approval_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $db->prepare($query);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$total_promotions = $row['count'];

// Department-wise statistics
$query = "SELECT department, 
                 COUNT(*) as total_employees,
                 (SELECT COUNT(*) FROM attendance a WHERE a.employee_id IN (SELECT employee_id FROM employees e2 WHERE e2.department = e.department) AND a.date = :today AND a.status = 'present') as present_today,
                 AVG(salary) as avg_salary
          FROM employees e 
          WHERE status = 'active' 
          GROUP BY department 
          ORDER BY total_employees DESC";
$stmt = $db->prepare($query);
$stmt->bindParam(':today', $today);
$stmt->execute();
$department_stats = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Recent activities
$query = "SELECT 'Employee Added' as activity, name as details, created_at as date 
          FROM employees WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          UNION ALL
          SELECT 'Performance Review' as activity, CONCAT(e.name, ' - ', pr.total_score) as details, pr.created_at as date 
          FROM performance_reviews pr JOIN employees e ON pr.employee_id = e.employee_id WHERE pr.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          UNION ALL
          SELECT 'Promotion Approved' as activity, CONCAT(e.name, ' - ', p.new_position) as details, p.approval_date as date 
          FROM promotions p JOIN employees e ON p.employee_id = e.employee_id WHERE p.approval_date >= DATE_SUB(NOW(), INTERVAL 7 DAY)
          ORDER BY date DESC 
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$recent_activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports Dashboard - HR Management System</title>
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
                            <a class="nav-link" href="../payroll/generate_payroll.php">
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
                            <a class="nav-link active" href="all_reports.php">
                                <i class="fas fa-file-alt"></i> Reports
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Reports Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button type="button" class="btn btn-sm btn-success" onclick="window.print()">
                            <i class="fas fa-print"></i> Print Reports
                        </button>
                    </div>
                </div>

                <!-- Key Statistics -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Employees
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_employees; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Present Today
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $present_today; ?></div>
                                        <div class="text-xs text-gray-500"><?php echo $total_employees > 0 ? round(($present_today / $total_employees) * 100, 1) : 0; ?>% attendance</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Avg Performance
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $avg_performance; ?></div>
                                        <div class="text-xs text-gray-500">Last 30 days</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Recent Promotions
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $total_promotions; ?></div>
                                        <div class="text-xs text-gray-500">Last 30 days</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-award fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Report Links -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-file-alt"></i> Quick Reports</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="../employees/list_employees.php" class="btn btn-outline-primary w-100 h-100 d-flex flex-column justify-content-center">
                                    <i class="fas fa-users fa-2x mb-2"></i>
                                    Employee List
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../attendance/attendance_report.php" class="btn btn-outline-success w-100 h-100 d-flex flex-column justify-content-center">
                                    <i class="fas fa-calendar-check fa-2x mb-2"></i>
                                    Attendance Report
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../payroll/payroll_report.php" class="btn btn-outline-warning w-100 h-100 d-flex flex-column justify-content-center">
                                    <i class="fas fa-dollar-sign fa-2x mb-2"></i>
                                    Payroll Report
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../performance/performance_report.php" class="btn btn-outline-info w-100 h-100 d-flex flex-column justify-content-center">
                                    <i class="fas fa-chart-line fa-2x mb-2"></i>
                                    Performance Report
                                </a>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Department Statistics -->
                <div class="row">
                    <div class="col-md-8 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-building"></i> Department Statistics</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-striped">
                                        <thead class="table-dark">
                                            <tr>
                                                <th>Department</th>
                                                <th>Total Employees</th>
                                                <th>Present Today</th>
                                                <th>Attendance %</th>
                                                <th>Avg Salary</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($department_stats as $dept): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($dept['department']); ?></td>
                                                    <td><?php echo $dept['total_employees']; ?></td>
                                                    <td><?php echo $dept['present_today']; ?></td>
                                                    <td>
                                                        <?php 
                                                        $attendance_pct = $dept['total_employees'] > 0 ? round(($dept['present_today'] / $dept['total_employees']) * 100, 1) : 0;
                                                        echo $attendance_pct . '%';
                                                        ?>
                                                    </td>
                                                    <td>$<?php echo number_format($dept['avg_salary'], 2); ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-4 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-history"></i> Recent Activities</h5>
                            </div>
                            <div class="card-body">
                                <?php if (count($recent_activities) > 0): ?>
                                    <div class="activity-list">
                                        <?php foreach ($recent_activities as $activity): ?>
                                            <div class="d-flex mb-3">
                                                <div class="flex-shrink-0">
                                                    <i class="fas fa-circle text-primary fa-xs"></i>
                                                </div>
                                                <div class="flex-grow-1 ms-2">
                                                    <div class="fw-bold"><?php echo htmlspecialchars($activity['activity']); ?></div>
                                                    <div class="small text-muted"><?php echo htmlspecialchars($activity['details']); ?></div>
                                                    <div class="small text-gray-500"><?php echo date('M d, Y h:i A', strtotime($activity['date'])); ?></div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <div class="text-center text-muted">
                                        <i class="fas fa-info-circle fa-2x mb-3"></i>
                                        <p>No recent activities found.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- System Summary -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-chart-pie"></i> System Summary</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-primary"><?php echo $total_employees; ?></h4>
                                    <p class="mb-0">Active Employees</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-success"><?php echo $present_today; ?></h4>
                                    <p class="mb-0">Present Today</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-warning"><?php echo $pending_payroll; ?></h4>
                                    <p class="mb-0">Pending Payroll</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h4 class="text-info"><?php echo $total_promotions; ?></h4>
                                    <p class="mb-0">Recent Promotions</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
