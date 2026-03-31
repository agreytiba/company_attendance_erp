<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

// Check if user has employee role
if ($_SESSION['role'] != 'employee') {
    header('Location: ' . ($_SESSION['role'] == 'admin' ? 'hr_dashboard.php' : 'hr_dashboard.php'));
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get employee information linked to this user
$employee_info = null;
$query = "SELECT e.* FROM employees e WHERE e.employee_id = :username";
$stmt = $db->prepare($query);
$stmt->bindParam(':username', $_SESSION['username']);
$stmt->execute();
$employee_info = $stmt->fetch(PDO::FETCH_ASSOC);

// Get today's attendance
$today_attendance = null;
if ($employee_info) {
    $today = date('Y-m-d');
    $query = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date = :today";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_info['employee_id']);
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $today_attendance = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get current month payroll
$current_payroll = null;
if ($employee_info) {
    $current_month = date('Y-m-01');
    $query = "SELECT * FROM payroll WHERE employee_id = :employee_id AND pay_month = :current_month";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_info['employee_id']);
    $stmt->bindParam(':current_month', $current_month);
    $stmt->execute();
    $current_payroll = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get latest performance review
$latest_review = null;
if ($employee_info) {
    $query = "SELECT * FROM performance_reviews WHERE employee_id = :employee_id ORDER BY review_date DESC LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_info['employee_id']);
    $stmt->execute();
    $latest_review = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get this month attendance summary
$month_attendance = [];
if ($employee_info) {
    $current_month = date('Y-m');
    $query = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date LIKE :month ORDER BY date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_info['employee_id']);
    $stmt->bindParam(':month', $current_month . '%');
    $stmt->execute();
    $month_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Dashboard - HR System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container-fluid">
            <a class="navbar-brand" href="employee_dashboard.php">HR Management System</a>
            <div class="navbar-nav ms-auto">
                <span class="navbar-text me-3">
                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($_SESSION['username']); ?> (Employee)
                </span>
                <a class="nav-link" href="../auth/logout.php">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid">
        <div class="row">
            <!-- Employee Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block bg-light sidebar">
                <div class="position-sticky pt-3">
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="employee_dashboard.php">
                                <i class="fas fa-tachometer-alt"></i> My Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="../attendance/employee_attendance.php">
                                <i class="fas fa-clock"></i> My Attendance
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showProfile()">
                                <i class="fas fa-user"></i> My Profile
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showSalary()">
                                <i class="fas fa-dollar-sign"></i> My Salary
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="#" onclick="showPerformance()">
                                <i class="fas fa-chart-line"></i> My Performance
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main Content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">My Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="badge bg-success fs-6">
                            <?php echo date('l, F d, Y'); ?>
                        </span>
                    </div>
                </div>

                <?php if ($employee_info): ?>
                    <!-- Welcome Card -->
                    <div class="card mb-4 bg-gradient-primary text-white">
                        <div class="card-body">
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h3>Welcome, <?php echo htmlspecialchars($employee_info['name']); ?>! 👋</h3>
                                    <p class="mb-1">
                                        <i class="fas fa-id-badge"></i> <?php echo htmlspecialchars($employee_info['employee_id']); ?>
                                    </p>
                                    <p class="mb-1">
                                        <i class="fas fa-building"></i> <?php echo htmlspecialchars($employee_info['department']); ?> | 
                                        <i class="fas fa-briefcase"></i> <?php echo htmlspecialchars($employee_info['position']); ?>
                                    </p>
                                    <p class="mb-0">
                                        <i class="fas fa-calendar"></i> Joined: <?php echo date('M d, Y', strtotime($employee_info['hire_date'])); ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-center">
                                    <div class="display-4">
                                        <?php echo date('h:i A'); ?>
                                    </div>
                                    <small>Current Time</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Quick Actions -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <?php if ($today_attendance): ?>
                                        <?php if ($today_attendance['check_out']): ?>
                                            <i class="fas fa-check-circle fa-3x text-success mb-3"></i>
                                            <h5>Attendance Complete</h5>
                                            <p class="mb-2">You've completed today's attendance</p>
                                            <p class="mb-0">
                                                <small>Check-in: <?php echo date('h:i A', strtotime($today_attendance['check_in'])); ?></small><br>
                                                <small>Check-out: <?php echo date('h:i A', strtotime($today_attendance['check_out'])); ?></small>
                                            </p>
                                        <?php else: ?>
                                            <i class="fas fa-sign-out-alt fa-3x text-warning mb-3"></i>
                                            <h5>Time to Check Out</h5>
                                            <p class="mb-3">Don't forget to check out when leaving</p>
                                            <a href="../attendance/employee_attendance.php" class="btn btn-warning">
                                                <i class="fas fa-sign-out-alt"></i> Check Out Now
                                            </a>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <i class="fas fa-sign-in-alt fa-3x text-primary mb-3"></i>
                                        <h5>Check In Required</h5>
                                        <p class="mb-3">Mark your attendance for today</p>
                                        <a href="../attendance/employee_attendance.php" class="btn btn-primary">
                                            <i class="fas fa-sign-in-alt"></i> Check In Now
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="card h-100">
                                <div class="card-body text-center">
                                    <i class="fas fa-calendar-week fa-3x text-info mb-3"></i>
                                    <h5>This Month's Summary</h5>
                                    <div class="row text-center">
                                        <div class="col-4">
                                            <h4><?php echo count($month_attendance); ?></h4>
                                            <small>Days</small>
                                        </div>
                                        <div class="col-4">
                                            <h4>
                                                <?php 
                                                $present_days = 0;
                                                foreach ($month_attendance as $att) {
                                                    if ($att['status'] == 'present') $present_days++;
                                                }
                                                echo $present_days;
                                                ?>
                                            </h4>
                                            <small>Present</small>
                                        </div>
                                        <div class="col-4">
                                            <h4>
                                                <?php 
                                                $total_hours = 0;
                                                foreach ($month_attendance as $att) {
                                                    if ($att['total_hours']) $total_hours += $att['total_hours'];
                                                }
                                                echo number_format($total_hours, 1);
                                                ?>
                                            </h4>
                                            <small>Hours</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Information Cards -->
                    <div class="row">
                        <div class="col-md-4 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <i class="fas fa-dollar-sign text-success"></i> Current Salary
                                    </h6>
                                    <h4 class="text-success">$<?php echo number_format($employee_info['salary'], 2); ?></h4>
                                    <small class="text-muted">Monthly basic salary</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <i class="fas fa-chart-line text-primary"></i> Latest Performance
                                    </h6>
                                    <h4 class="text-primary">
                                        <?php echo $latest_review ? number_format($latest_review['total_score'], 1) : 'N/A'; ?>
                                    </h4>
                                    <small class="text-muted">
                                        <?php echo $latest_review ? date('M d, Y', strtotime($latest_review['review_date'])) : 'No review yet'; ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card">
                                <div class="card-body">
                                    <h6 class="card-title">
                                        <i class="fas fa-file-invoice-dollar text-warning"></i> Payroll Status
                                    </h6>
                                    <h4 class="text-warning">
                                        <?php 
                                        if ($current_payroll) {
                                            echo ucfirst($current_payroll['status']);
                                        } else {
                                            echo 'Pending';
                                        }
                                        ?>
                                    </h4>
                                    <small class="text-muted">
                                        <?php echo date('F Y'); ?>
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Attendance -->
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-history"></i> Recent Attendance</h5>
                        </div>
                        <div class="card-body">
                            <div class="table-responsive">
                                <table class="table table-sm">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>Check In</th>
                                            <th>Check Out</th>
                                            <th>Total Hours</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (count($month_attendance) > 0): ?>
                                            <?php 
                                            $recent_attendance = array_slice($month_attendance, 0, 7);
                                            foreach ($recent_attendance as $attendance): 
                                            ?>
                                            <tr>
                                                <td><?php echo date('M d', strtotime($attendance['date'])); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $attendance['status'] == 'present' ? 'success' : 
                                                             ($attendance['status'] == 'absent' ? 'danger' : 'warning'); 
                                                    ?>">
                                                        <?php echo ucfirst($attendance['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $attendance['check_in'] ? date('h:i A', strtotime($attendance['check_in'])) : '-'; ?></td>
                                                <td><?php echo $attendance['check_out'] ? date('h:i A', strtotime($attendance['check_out'])) : '-'; ?></td>
                                                <td><?php echo $attendance['total_hours'] ? number_format($attendance['total_hours'], 2) : '-'; ?></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No attendance records this month</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <!-- No Employee Linked -->
                    <div class="card">
                        <div class="card-body text-center">
                            <i class="fas fa-exclamation-triangle fa-3x text-warning mb-3"></i>
                            <h4>Profile Not Linked</h4>
                            <p>Your user account is not linked to an employee profile.</p>
                            <p class="text-muted">Please contact your HR administrator to link your account.</p>
                        </div>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <script>
        function showProfile() {
            alert('Profile feature would show detailed employee information');
        }

        function showSalary() {
            <?php if ($current_payroll): ?>
                window.open('../payroll/salary_slip.php?id=<?php echo $current_payroll['id']; ?>', '_blank');
            <?php else: ?>
                alert('No salary slip available for current month');
            <?php endif; ?>
        }

        function showPerformance() {
            <?php if ($latest_review): ?>
                alert('Latest Performance Score: <?php echo number_format($latest_review['total_score'], 1); ?>\nReview Date: <?php echo date('M d, Y', strtotime($latest_review['review_date'])); ?>');
            <?php else: ?>
                alert('No performance reviews available');
            <?php endif; ?>
        }

        // Update current time
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            document.querySelector('.display-4').textContent = timeString;
        }
        
        setInterval(updateTime, 60000); // Update every minute
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
