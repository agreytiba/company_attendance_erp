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
$department = isset($_GET['department']) ? $_GET['department'] : '';
$period = isset($_GET['period']) ? $_GET['period'] : 'current';

// Build query based on filters
$query = "SELECT pr.*, e.name, e.department, e.position FROM performance_reviews pr 
          JOIN employees e ON pr.employee_id = e.employee_id 
          WHERE 1=1";
$params = [];

if (!empty($department)) {
    $query .= " AND e.department = :department";
    $params[':department'] = $department;
}

if ($period == 'current') {
    $query .= " AND pr.review_date >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
} elseif ($period == 'quarter') {
    $query .= " AND pr.review_date >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
} elseif ($period == 'year') {
    $query .= " AND pr.review_date >= DATE_SUB(NOW(), INTERVAL 1 YEAR)";
}

$query .= " ORDER BY pr.review_date DESC, pr.total_score DESC";

$stmt = $db->prepare($query);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get departments for filter
$query = "SELECT DISTINCT department FROM employees WHERE status = 'active' ORDER BY department";
$stmt = $db->prepare($query);
$stmt->execute();
$departments = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Calculate statistics
$total_reviews = count($reviews);
$excellent_count = 0;
$good_count = 0;
$needs_improvement_count = 0;
$average_score = 0;

foreach ($reviews as $review) {
    if ($review['total_score'] >= 80) {
        $excellent_count++;
    } elseif ($review['total_score'] >= 60) {
        $good_count++;
    } else {
        $needs_improvement_count++;
    }
    $average_score += $review['total_score'];
}

if ($total_reviews > 0) {
    $average_score = $average_score / $total_reviews;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Performance Report - HR Management System</title>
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
                    <h1 class="h2">Performance Report</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="add_review.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left"></i> Back to Reviews
                        </a>
                    </div>
                </div>

                <!-- Filters -->
                <div class="card mb-4">
                    <div class="card-body">
                        <form method="GET" action="">
                            <div class="row">
                                <div class="col-md-4">
                                    <label for="department" class="form-label">Department</label>
                                    <select class="form-select" id="department" name="department">
                                        <option value="">All Departments</option>
                                        <?php foreach ($departments as $dept): ?>
                                            <option value="<?php echo $dept; ?>" <?php echo $department == $dept ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($dept); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label for="period" class="form-label">Period</label>
                                    <select class="form-select" id="period" name="period">
                                        <option value="current" <?php echo $period == 'current' ? 'selected' : ''; ?>>Last 30 Days</option>
                                        <option value="quarter" <?php echo $period == 'quarter' ? 'selected' : ''; ?>>Last Quarter</option>
                                        <option value="year" <?php echo $period == 'year' ? 'selected' : ''; ?>>Last Year</option>
                                        <option value="all" <?php echo $period == 'all' ? 'selected' : ''; ?>>All Time</option>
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

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-primary">Total Reviews</h5>
                                <h2><?php echo $total_reviews; ?></h2>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-success">Excellent (≥80)</h5>
                                <h2><?php echo $excellent_count; ?></h2>
                                <small><?php echo $total_reviews > 0 ? round(($excellent_count / $total_reviews) * 100, 1) : 0; ?>%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-warning">Good (60-79)</h5>
                                <h2><?php echo $good_count; ?></h2>
                                <small><?php echo $total_reviews > 0 ? round(($good_count / $total_reviews) * 100, 1) : 0; ?>%</small>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <h5 class="card-title text-danger">Needs Improvement (<60)</h5>
                                <h2><?php echo $needs_improvement_count; ?></h2>
                                <small><?php echo $total_reviews > 0 ? round(($needs_improvement_count / $total_reviews) * 100, 1) : 0; ?>%</small>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Average Score Card -->
                <div class="card mb-4">
                    <div class="card-body text-center">
                        <h5 class="card-title">Average Performance Score</h5>
                        <h1 class="display-4 <?php echo $average_score >= 80 ? 'text-success' : ($average_score >= 60 ? 'text-warning' : 'text-danger'); ?>">
                            <?php echo number_format($average_score, 1); ?>
                        </h1>
                        <p class="lead">
                            Overall average across all <?php echo $total_reviews; ?> reviews
                        </p>
                    </div>
                </div>

                <!-- Performance Reviews Table -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-table"></i> Performance Reviews</h5>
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
                                        <th>Position</th>
                                        <th>Review Date</th>
                                        <th>Attendance</th>
                                        <th>Task</th>
                                        <th>Manager</th>
                                        <th>Total Score</th>
                                        <th>Performance Level</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($reviews) > 0): ?>
                                        <?php foreach ($reviews as $review): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($review['name']); ?></td>
                                                <td><?php echo htmlspecialchars($review['department']); ?></td>
                                                <td><?php echo htmlspecialchars($review['position']); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($review['review_date'])); ?></td>
                                                <td><?php echo number_format($review['attendance_score'], 1); ?></td>
                                                <td><?php echo number_format($review['task_score'], 1); ?></td>
                                                <td><?php echo number_format($review['manager_feedback'], 1); ?></td>
                                                <td><strong><?php echo number_format($review['total_score'], 1); ?></strong></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $review['total_score'] >= 80 ? 'success' : 
                                                             ($review['total_score'] >= 60 ? 'warning' : 'danger'); 
                                                    ?>">
                                                        <?php 
                                                        echo $review['total_score'] >= 80 ? 'Excellent' : 
                                                             ($review['total_score'] >= 60 ? 'Good' : 'Needs Improvement'); 
                                                        ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="calculate_score.php?employee_id=<?php echo $review['employee_id']; ?>" class="btn btn-sm btn-outline-info">
                                                            <i class="fas fa-calculator"></i> Calculate
                                                        </a>
                                                        <a href="add_review.php?employee_id=<?php echo $review['employee_id']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-edit"></i> Edit
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="10" class="text-center">No performance reviews found for the selected criteria.</td>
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
