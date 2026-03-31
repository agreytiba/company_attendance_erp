<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Handle promotion request creation
if (isset($_POST['create_request'])) {
    $employee_id = $_POST['employee_id'];
    $old_position = $_POST['old_position'];
    $new_position = $_POST['new_position'];
    $old_salary = $_POST['old_salary'];
    $new_salary = $_POST['new_salary'];
    $performance_score = $_POST['performance_score'];
    $comments = $_POST['comments'];
    
    // Insert promotion request
    $query = "INSERT INTO promotions (employee_id, old_position, new_position, old_salary, new_salary, performance_score, approval_status, comments) 
              VALUES (:employee_id, :old_position, :new_position, :old_salary, :new_salary, :performance_score, 'pending', :comments)";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':old_position', $old_position);
    $stmt->bindParam(':new_position', $new_position);
    $stmt->bindParam(':old_salary', $old_salary);
    $stmt->bindParam(':new_salary', $new_salary);
    $stmt->bindParam(':performance_score', $performance_score);
    $stmt->bindParam(':comments', $comments);
    
    if ($stmt->execute()) {
        $_SESSION['message'] = 'Promotion request created successfully!';
        $_SESSION['message_type'] = 'success';
    } else {
        $_SESSION['message'] = 'Error creating promotion request!';
        $_SESSION['message_type'] = 'danger';
    }
    
    header('Location: check_eligibility.php');
    exit();
}

// Get employee details from URL parameters
$employee_id = isset($_GET['employee_id']) ? $_GET['employee_id'] : '';
$performance_score = isset($_GET['score']) ? $_GET['score'] : '';

if (empty($employee_id)) {
    header('Location: check_eligibility.php');
    exit();
}

// Get employee information
$query = "SELECT name, department, position, salary FROM employees WHERE employee_id = :employee_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $employee_id);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$employee) {
    header('Location: check_eligibility.php');
    exit();
}

// Suggest new position and salary based on current role and performance
$suggested_positions = [
    'Software Developer' => 'Senior Software Developer',
    'Senior Software Developer' => 'Team Lead',
    'Team Lead' => 'Project Manager',
    'Accountant' => 'Senior Accountant',
    'Senior Accountant' => 'Finance Manager',
    'HR Manager' => 'Senior HR Manager',
    'Marketing Executive' => 'Marketing Manager',
    'Sales Executive' => 'Sales Manager'
];

$current_position = $employee['position'];
$suggested_position = isset($suggested_positions[$current_position]) ? $suggested_positions[$current_position] : $current_position . ' (Senior)';

// Calculate suggested salary increase
$salary_increase_percentage = $performance_score >= 80 ? 20 : 15;
$suggested_salary = $employee['salary'] * (1 + ($salary_increase_percentage / 100));
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Promotion Request - HR Management System</title>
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
                            <a class="nav-link active" href="check_eligibility.php">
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
                    <h1 class="h2">Create Promotion Request</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="check_eligibility.php" class="btn btn-outline-primary">
                            <i class="fas fa-arrow-left"></i> Back to Eligibility Check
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
                                <strong>Performance Score:</strong><br>
                                <span class="badge bg-<?php echo $performance_score >= 80 ? 'success' : ($performance_score >= 60 ? 'warning' : 'danger'); ?>">
                                    <?php echo number_format($performance_score, 1); ?>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Promotion Request Form -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-plus"></i> Promotion Details</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="employee_id" value="<?php echo $employee_id; ?>">
                            <input type="hidden" name="performance_score" value="<?php echo $performance_score; ?>">
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="old_position" class="form-label">Current Position</label>
                                        <input type="text" class="form-control" id="old_position" name="old_position" 
                                               value="<?php echo htmlspecialchars($employee['position']); ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="new_position" class="form-label">Proposed Position</label>
                                        <input type="text" class="form-control" id="new_position" name="new_position" 
                                               value="<?php echo htmlspecialchars($suggested_position); ?>" required>
                                        <small class="form-text text-muted">Suggested based on career progression</small>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="old_salary" class="form-label">Current Salary</label>
                                        <input type="number" class="form-control" id="old_salary" name="old_salary" 
                                               value="<?php echo $employee['salary']; ?>" readonly>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label for="new_salary" class="form-label">Proposed Salary</label>
                                        <input type="number" class="form-control" id="new_salary" name="new_salary" 
                                               value="<?php echo number_format($suggested_salary, 2, '.', ''); ?>" step="0.01" required>
                                        <small class="form-text text-muted">
                                            Suggested increase: <?php echo $salary_increase_percentage; ?>% 
                                            ($<?php echo number_format($suggested_salary - $employee['salary'], 2); ?>)
                                        </small>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="comments" class="form-label">Justification / Comments</label>
                                <textarea class="form-control" id="comments" name="comments" rows="4" required
                                          placeholder="Provide justification for this promotion based on performance, achievements, and contributions..."></textarea>
                            </div>

                            <!-- Promotion Summary -->
                            <div class="alert alert-info">
                                <h6><i class="fas fa-info-circle"></i> Promotion Summary</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>Position Change:</strong><br>
                                        <?php echo htmlspecialchars($employee['position']); ?> → <?php echo htmlspecialchars($suggested_position); ?>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>Salary Change:</strong><br>
                                        $<?php echo number_format($employee['salary'], 2); ?> → $<?php echo number_format($suggested_salary, 2); ?>
                                    </div>
                                </div>
                                <div class="row mt-2">
                                    <div class="col-md-12">
                                        <strong>Performance Basis:</strong><br>
                                        Score of <?php echo number_format($performance_score, 1); ?> qualifies for 
                                        <?php echo $performance_score >= 80 ? 'promotion eligibility' : 'salary increment'; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                <a href="check_eligibility.php" class="btn btn-secondary">Cancel</a>
                                <button type="submit" name="create_request" class="btn btn-primary">
                                    <i class="fas fa-paper-plane"></i> Submit Promotion Request
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
