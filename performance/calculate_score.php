<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get employee ID from URL
$employee_id = isset($_GET['employee_id']) ? $_GET['employee_id'] : '';

if (empty($employee_id)) {
    header('Location: add_review.php');
    exit();
}

// Get employee information
$query = "SELECT name, department, position, hire_date FROM employees WHERE employee_id = :employee_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header('Location: add_review.php');
    exit();
}

// Calculate attendance score for current month
$current_month = date('Y-m');
$query = "SELECT COUNT(*) as total_days, 
          SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
          SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days
          FROM attendance 
          WHERE employee_id = :employee_id AND date LIKE :month";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->bindParam(':month', $current_month . '%');
$stmt->execute();
$attendance_data = $stmt->fetch(PDO::FETCH_ASSOC);

$attendance_score = 0;
if ($attendance_data['total_days'] > 0) {
    $attendance_percentage = ($attendance_data['present_days'] / $attendance_data['total_days']) * 100;
    $attendance_score = min(100, $attendance_percentage);
}

// Get task completion score (this would typically come from a task management system)
// For demo purposes, we'll use a default score
$task_score = 85; // Default task score

// Get latest manager feedback score
$query = "SELECT manager_feedback FROM performance_reviews 
          WHERE employee_id = :employee_id 
          ORDER BY review_date DESC LIMIT 1";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->execute();
$latest_feedback = $stmt->fetch(PDO::FETCH_ASSOC);

$manager_feedback = $latest_feedback ? $latest_feedback['manager_feedback'] : 80; // Default feedback score

// Calculate total score
$total_score = ($attendance_score + $task_score + $manager_feedback) / 3;

// Get performance history
$query = "SELECT * FROM performance_reviews 
          WHERE employee_id = :employee_id 
          ORDER BY review_date DESC LIMIT 6";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->execute();
$performance_history = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Score Calculation - HR Management System</title>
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
                            <a class="nav-link active" href="add_review.php">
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
                    <h1 class="h2">Performance Score Calculation</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_review.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left"></i> Back to Reviews
                        </a>
                    </div>
                </div>

                <!-- Employee Information -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-user"></i> Employee Information</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-3">
                                <strong>Employee ID:</strong><br>
                                <?php echo htmlspecialchars($employee_id); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Name:</strong><br>
                                <?php echo htmlspecialchars($employee['name']); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Department:</strong><br>
                                <?php echo htmlspecialchars($employee['department']); ?>
                            </div>
                            <div class="col-md-3">
                                <strong>Position:</strong><br>
                                <?php echo htmlspecialchars($employee['position']); ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Score Calculation -->
                <div class="row mb-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-primary">Attendance Score</h5>
                                <h2><?php echo number_format($attendance_score, 1); ?></h2>
                                <p class="card-text">
                                    Based on <?php echo $attendance_data['present_days']; ?> present days out of <?php echo $attendance_data['total_days']; ?> days
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-success">Task Score</h5>
                                <h2><?php echo number_format($task_score, 1); ?></h2>
                                <p class="card-text">
                                    Based on task completion and quality metrics
                                </p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-warning">Manager Feedback</h5>
                                <h2><?php echo number_format($manager_feedback, 1); ?></h2>
                                <p class="card-text">
                                    Based on manager evaluation and feedback
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Total Score -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-calculator"></i> Total Performance Score</h5>
                    </div>
                    <div class="card-body text-center">
                        <h1 class="display-1 <?php echo $total_score >= 80 ? 'text-success' : ($total_score >= 60 ? 'text-warning' : 'text-danger'); ?>">
                            <?php echo number_format($total_score, 1); ?>
                        </h1>
                        <h3>
                            <span class="badge bg-<?php echo $total_score >= 80 ? 'success' : ($total_score >= 60 ? 'warning' : 'danger'); ?>">
                                <?php 
                                echo $total_score >= 80 ? 'Excellent Performance' : 
                                     ($total_score >= 60 ? 'Good Performance' : 'Needs Improvement'); 
                                ?>
                            </span>
                        </h3>
                        <p class="lead">
                            Formula: (Attendance Score + Task Score + Manager Feedback) ÷ 3
                        </p>
                    </div>
                </div>

                <!-- Performance History -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-history"></i> Performance History</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($performance_history) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Review Date</th>
                                            <th>Attendance Score</th>
                                            <th>Task Score</th>
                                            <th>Manager Feedback</th>
                                            <th>Total Score</th>
                                            <th>Performance Level</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($performance_history as $history): ?>
                                            <tr>
                                                <td><?php echo date('M d, Y', strtotime($history['review_date'])); ?></td>
                                                <td><?php echo number_format($history['attendance_score'], 1); ?></td>
                                                <td><?php echo number_format($history['task_score'], 1); ?></td>
                                                <td><?php echo number_format($history['manager_feedback'], 1); ?></td>
                                                <td><strong><?php echo number_format($history['total_score'], 1); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $history['total_score'] >= 80 ? 'success' : 
                                                             ($history['total_score'] >= 60 ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php 
                                                        echo $history['total_score'] >= 80 ? 'Excellent' : 
                                                             ($history['total_score'] >= 60 ? 'Good' : 'Needs Improvement'); 
                                                        ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-info-circle fa-3x mb-3"></i>
                                <p>No performance history found for this employee.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-4 text-center">
                    <a href="add_review.php?employee_id=<?php echo $employee_id; ?>&attendance_score=<?php echo $attendance_score; ?>&task_score=<?php echo $task_score; ?>&manager_feedback=<?php echo $manager_feedback; ?>" 
                       class="btn btn-primary btn-lg">
                        <i class="fas fa-plus"></i> Create Review with These Scores
                    </a>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
