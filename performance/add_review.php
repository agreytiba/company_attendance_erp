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

// Handle performance review submission
if (isset($_POST['add_review'])) {
    $employee_id = $_POST['employee_id'];
    $attendance_score = $_POST['attendance_score'];
    $task_score = $_POST['task_score'];
    $manager_feedback = $_POST['manager_feedback'];
    $review_date = $_POST['review_date'];
    $reviewer = $_POST['reviewer'];
    $comments = $_POST['comments'];
    
    // Calculate total score
    $total_score = ($attendance_score + $task_score + $manager_feedback) / 3;
    
    // Check if review already exists for this employee in the same month
    $query = "SELECT id FROM performance_reviews 
              WHERE employee_id = :employee_id AND DATE_FORMAT(review_date, '%Y-%m') = DATE_FORMAT(:review_date, '%Y-%m')";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':review_date', $review_date);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $message = 'Performance review already exists for this employee in the selected month!';
        $message_type = 'warning';
    } else {
        // Insert performance review
        $query = "INSERT INTO performance_reviews (employee_id, attendance_score, task_score, manager_feedback, total_score, review_date, reviewer, comments) 
                  VALUES (:employee_id, :attendance_score, :task_score, :manager_feedback, :total_score, :review_date, :reviewer, :comments)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':attendance_score', $attendance_score);
        $stmt->bindParam(':task_score', $task_score);
        $stmt->bindParam(':manager_feedback', $manager_feedback);
        $stmt->bindParam(':total_score', $total_score);
        $stmt->bindParam(':review_date', $review_date);
        $stmt->bindParam(':reviewer', $reviewer);
        $stmt->bindParam(':comments', $comments);
        
        if ($stmt->execute()) {
            $message = 'Performance review added successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error adding performance review!';
            $message_type = 'danger';
        }
    }
}

// Get all active employees
$query = "SELECT employee_id, name, department, position FROM employees WHERE status = 'active' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get existing reviews
$query = "SELECT pr.*, e.name, e.department FROM performance_reviews pr 
          JOIN employees e ON pr.employee_id = e.employee_id 
          ORDER BY pr.review_date DESC, e.name";
$stmt = $db->prepare($query);
$stmt->execute();
$reviews = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add Performance Review - HR Management System</title>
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
                    <h1 class="h2">Performance Reviews</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="performance_report.php" class="btn btn-outline-primary">
                            <i class="fas fa-chart-bar"></i> Performance Report
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Add Review Form -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-plus"></i> Add Performance Review</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="employee_id" class="form-label">Select Employee</label>
                                        <select class="form-select" id="employee_id" name="employee_id" required>
                                            <option value="">Select Employee</option>
                                            <?php foreach ($employees as $employee): ?>
                                                <option value="<?php echo $employee['employee_id']; ?>">
                                                    <?php echo htmlspecialchars($employee['name']); ?> (<?php echo $employee['employee_id']; ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="review_date" class="form-label">Review Date</label>
                                        <input type="date" class="form-control" id="review_date" name="review_date" value="<?php echo date('Y-m-d'); ?>" required>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="attendance_score" class="form-label">Attendance Score (0-100)</label>
                                        <input type="number" class="form-control" id="attendance_score" name="attendance_score" min="0" max="100" required>
                                        <small class="form-text text-muted">Based on punctuality and presence</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="task_score" class="form-label">Task Score (0-100)</label>
                                        <input type="number" class="form-control" id="task_score" name="task_score" min="0" max="100" required>
                                        <small class="form-text text-muted">Based on task completion and quality</small>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="manager_feedback" class="form-label">Manager Feedback Score (0-100)</label>
                                        <input type="number" class="form-control" id="manager_feedback" name="manager_feedback" min="0" max="100" required>
                                        <small class="form-text text-muted">Based on overall performance</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="reviewer" class="form-label">Reviewer Name</label>
                                        <input type="text" class="form-control" id="reviewer" name="reviewer" value="<?php echo htmlspecialchars($_SESSION['username']); ?>" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label class="form-label">Total Score (Auto-calculated)</label>
                                        <div class="form-control" id="total_score_display">-</div>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="comments" class="form-label">Comments</label>
                                <textarea class="form-control" id="comments" name="comments" rows="4" placeholder="Enter detailed feedback about the employee's performance..."></textarea>
                            </div>

                            <button type="submit" name="add_review" class="btn btn-primary">
                                <i class="fas fa-save"></i> Add Review
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Existing Reviews -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Recent Performance Reviews</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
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
                                                    <button type="button" class="btn btn-sm btn-outline-info" onclick="viewReview(<?php echo $review['id']; ?>)">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="9" class="text-center">No performance reviews found.</td>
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

    <script>
        // Calculate total score automatically
        function calculateTotalScore() {
            const attendance = parseFloat(document.getElementById('attendance_score').value) || 0;
            const task = parseFloat(document.getElementById('task_score').value) || 0;
            const manager = parseFloat(document.getElementById('manager_feedback').value) || 0;
            
            const total = ((attendance + task + manager) / 3).toFixed(1);
            document.getElementById('total_score_display').textContent = total;
        }

        // Add event listeners to score inputs
        document.getElementById('attendance_score').addEventListener('input', calculateTotalScore);
        document.getElementById('task_score').addEventListener('input', calculateTotalScore);
        document.getElementById('manager_feedback').addEventListener('input', calculateTotalScore);

        function viewReview(reviewId) {
            // This would typically open a modal or navigate to a detailed view
            alert('Review details view would be implemented here for review ID: ' + reviewId);
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
