<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get dashboard statistics
$total_employees = 0;
$today_attendance = 0;
$pending_payroll = 0;
$promotion_candidates = 0;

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
$today_attendance = $row['count'];

// Pending Payroll
$current_month = date('Y-m-01');
$query = "SELECT COUNT(*) as count FROM payroll WHERE pay_month = :current_month AND status = 'pending'";
$stmt = $db->prepare($query);
$stmt->bindParam(':current_month', $current_month);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$pending_payroll = $row['count'];

// Promotion Candidates (Score >= 80)
$query = "SELECT COUNT(*) as count FROM performance_reviews pr 
          JOIN employees e ON pr.employee_id = e.employee_id 
          WHERE pr.total_score >= 80 AND pr.review_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$stmt = $db->prepare($query);
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);
$promotion_candidates = $row['count'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HR Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="#">HR Management System</a>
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
                            <a class="nav-link active" href="#">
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
                    <h1 class="h2">HR Dashboard</h1>
                </div>

                <!-- Dashboard Cards -->
                <div class="row">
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
                                            Today's Attendance
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $today_attendance; ?></div>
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
                                            Pending Payroll
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $pending_payroll; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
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
                                            Promotion Candidates
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $promotion_candidates; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-award fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="row">
                    <div class="col-12">
                        <h3>Quick Actions</h3>
                        <div class="row">
                            <div class="col-md-3 mb-3">
                                <a href="../employees/add_employee.php" class="btn btn-primary btn-block">
                                    <i class="fas fa-user-plus"></i> Add Employee
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../attendance/mark_attendance.php" class="btn btn-success btn-block">
                                    <i class="fas fa-clock"></i> Mark Attendance
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../payroll/generate_payroll.php" class="btn btn-warning btn-block">
                                    <i class="fas fa-dollar-sign"></i> Generate Payroll
                                </a>
                            </div>
                            <div class="col-md-3 mb-3">
                                <a href="../performance/add_review.php" class="btn btn-info btn-block">
                                    <i class="fas fa-chart-line"></i> Add Review
                                </a>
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
