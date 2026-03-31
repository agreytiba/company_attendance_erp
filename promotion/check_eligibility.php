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

// Handle promotion approval
if (isset($_POST['approve_promotion'])) {
    $promotion_id = $_POST['promotion_id'];
    $new_position = $_POST['new_position'];
    $new_salary = $_POST['new_salary'];
    $effective_date = $_POST['effective_date'];
    $comments = $_POST['comments'];
    
    // Get promotion details
    $query = "SELECT * FROM promotions WHERE id = :promotion_id";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':promotion_id', $promotion_id);
    $stmt->execute();
    $promotion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($promotion) {
        // Update promotion record
        $query = "UPDATE promotions SET new_position = :new_position, new_salary = :new_salary, 
                  approval_status = 'approved', approval_date = CURDATE(), approved_by = :approved_by, 
                  effective_date = :effective_date, comments = :comments WHERE id = :promotion_id";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':new_position', $new_position);
        $stmt->bindParam(':new_salary', $new_salary);
        $stmt->bindParam(':approved_by', $_SESSION['username']);
        $stmt->bindParam(':effective_date', $effective_date);
        $stmt->bindParam(':comments', $comments);
        $stmt->bindParam(':promotion_id', $promotion_id);
        
        if ($stmt->execute()) {
            // Update employee record
            $query = "UPDATE employees SET position = :new_position, salary = :new_salary WHERE employee_id = :employee_id";
            $stmt = $db->prepare($query);
            $stmt->bindParam(':new_position', $new_position);
            $stmt->bindParam(':new_salary', $new_salary);
            $stmt->bindParam(':employee_id', $promotion['employee_id']);
            $stmt->execute();
            
            $message = 'Promotion approved and employee updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error approving promotion!';
            $message_type = 'danger';
        }
    }
}

// Get latest performance reviews for all active employees
$query = "SELECT pr.*, e.name, e.department, e.position, e.salary, e.employee_id 
          FROM performance_reviews pr 
          JOIN employees e ON pr.employee_id = e.employee_id 
          WHERE e.status = 'active' 
          AND pr.review_date >= DATE_SUB(NOW(), INTERVAL 60 DAY)
          AND pr.id IN (
              SELECT MAX(id) FROM performance_reviews 
              WHERE employee_id = pr.employee_id 
              GROUP BY employee_id
          )
          ORDER BY pr.total_score DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$performance_data = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Check for existing promotion requests
$query = "SELECT p.*, e.name FROM promotions p 
          JOIN employees e ON p.employee_id = e.employee_id 
          WHERE p.approval_status = 'pending'
          ORDER BY p.created_at DESC";
$stmt = $db->prepare($query);
$stmt->execute();
$pending_promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get approved promotions
$query = "SELECT p.*, e.name FROM promotions p 
          JOIN employees e ON p.employee_id = e.employee_id 
          WHERE p.approval_status = 'approved'
          ORDER BY p.approval_date DESC
          LIMIT 10";
$stmt = $db->prepare($query);
$stmt->execute();
$approved_promotions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Promotion Eligibility - HR Management System</title>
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
                    <h1 class="h2">Promotion Management</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="promotion_list.php" class="btn btn-outline-primary">
                            <i class="fas fa-list"></i> All Promotions
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Promotion Rules -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-info-circle"></i> Promotion Rules</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-4">
                                <div class="alert alert-success">
                                    <h6><i class="fas fa-arrow-up"></i> Promotion Eligible</h6>
                                    <strong>Score ≥ 80</strong><br>
                                    Eligible for promotion and salary increase
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="alert alert-warning">
                                    <h6><i class="fas fa-dollar-sign"></i> Salary Increment</h6>
                                    <strong>Score 60-79</strong><br>
                                    Eligible for salary increment only
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="alert alert-danger">
                                    <h6><i class="fas fa-graduation-cap"></i> Training Required</h6>
                                    <strong>Score < 60</strong><br>
                                    Requires performance improvement plan
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Eligibility Check Results -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-check-circle"></i> Current Performance-Based Eligibility</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th>Employee</th>
                                        <th>Department</th>
                                        <th>Current Position</th>
                                        <th>Current Salary</th>
                                        <th>Performance Score</th>
                                        <th>Eligibility Status</th>
                                        <th>Recommended Action</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($performance_data) > 0): ?>
                                        <?php foreach ($performance_data as $data): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($data['name']); ?></td>
                                                <td><?php echo htmlspecialchars($data['department']); ?></td>
                                                <td><?php echo htmlspecialchars($data['position']); ?></td>
                                                <td>$<?php echo number_format($data['salary'], 2); ?></td>
                                                <td><strong><?php echo number_format($data['total_score'], 1); ?></strong></td>
                                                <td>
                                                    <?php if ($data['total_score'] >= 80): ?>
                                                        <span class="badge bg-success">Promotion Eligible</span>
                                                    <?php elseif ($data['total_score'] >= 60): ?>
                                                        <span class="badge bg-warning">Salary Increment</span>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger">Training Required</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($data['total_score'] >= 80): ?>
                                                        <small class="text-success">Consider for promotion</small>
                                                    <?php elseif ($data['total_score'] >= 60): ?>
                                                        <small class="text-warning">10-15% salary increase</small>
                                                    <?php else: ?>
                                                        <small class="text-danger">Performance improvement plan</small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($data['total_score'] >= 60): ?>
                                                        <button type="button" class="btn btn-sm btn-outline-primary" 
                                                                onclick="createPromotion('<?php echo $data['employee_id']; ?>', '<?php echo htmlspecialchars($data['name']); ?>', '<?php echo htmlspecialchars($data['position']); ?>', '<?php echo $data['salary']; ?>', '<?php echo $data['total_score']; ?>')">
                                                            <i class="fas fa-plus"></i> Create Request
                                                        </button>
                                                    <?php else: ?>
                                                        <button type="button" class="btn btn-sm btn-outline-info" 
                                                                onclick="viewDetails('<?php echo $data['employee_id']; ?>')">
                                                            <i class="fas fa-eye"></i> Details
                                                        </button>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="8" class="text-center">No recent performance data found.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Pending Promotion Requests -->
                <div class="card mb-4">
                    <div class="card-header">
                        <h5><i class="fas fa-clock"></i> Pending Promotion Requests</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($pending_promotions) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Employee</th>
                                            <th>From Position</th>
                                            <th>To Position</th>
                                            <th>Current Salary</th>
                                            <th>Proposed Salary</th>
                                            <th>Performance Score</th>
                                            <th>Request Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pending_promotions as $promotion): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($promotion['name']); ?></td>
                                                <td><?php echo htmlspecialchars($promotion['old_position']); ?></td>
                                                <td><?php echo htmlspecialchars($promotion['new_position']); ?></td>
                                                <td>$<?php echo number_format($promotion['old_salary'], 2); ?></td>
                                                <td>$<?php echo number_format($promotion['new_salary'], 2); ?></td>
                                                <td><?php echo number_format($promotion['performance_score'], 1); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($promotion['created_at'])); ?></td>
                                                <td>
                                                    <button type="button" class="btn btn-sm btn-success" 
                                                            onclick="approvePromotionModal(<?php echo $promotion['id']; ?>, '<?php echo htmlspecialchars($promotion['name']); ?>', '<?php echo htmlspecialchars($promotion['old_position']); ?>', '<?php echo htmlspecialchars($promotion['new_position']); ?>', '<?php echo $promotion['old_salary']; ?>', '<?php echo $promotion['new_salary']; ?>')">
                                                        <i class="fas fa-check"></i> Approve
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-info-circle fa-3x mb-3"></i>
                                <p>No pending promotion requests.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Approved Promotions -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-check-circle"></i> Recent Approved Promotions</h5>
                    </div>
                    <div class="card-body">
                        <?php if (count($approved_promotions) > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-striped">
                                    <thead class="table-dark">
                                        <tr>
                                            <th>Employee</th>
                                            <th>From Position</th>
                                            <th>To Position</th>
                                            <th>Old Salary</th>
                                            <th>New Salary</th>
                                            <th>Approval Date</th>
                                            <th>Effective Date</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($approved_promotions as $promotion): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($promotion['name']); ?></td>
                                                <td><?php echo htmlspecialchars($promotion['old_position']); ?></td>
                                                <td><?php echo htmlspecialchars($promotion['new_position']); ?></td>
                                                <td>$<?php echo number_format($promotion['old_salary'], 2); ?></td>
                                                <td>$<?php echo number_format($promotion['new_salary'], 2); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($promotion['approval_date'])); ?></td>
                                                <td><?php echo date('M d, Y', strtotime($promotion['effective_date'])); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="text-center text-muted">
                                <i class="fas fa-info-circle fa-3x mb-3"></i>
                                <p>No approved promotions found.</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Approval Modal -->
    <div class="modal fade" id="approvalModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Approve Promotion</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" id="promotion_id" name="promotion_id">
                        <div class="mb-3">
                            <label class="form-label">Employee</label>
                            <input type="text" class="form-control" id="modal_employee_name" readonly>
                        </div>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="modal_new_position" class="form-label">New Position</label>
                                    <input type="text" class="form-control" id="modal_new_position" name="new_position" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="modal_new_salary" class="form-label">New Salary</label>
                                    <input type="number" class="form-control" id="modal_new_salary" name="new_salary" step="0.01" required>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label for="effective_date" class="form-label">Effective Date</label>
                            <input type="date" class="form-control" id="effective_date" name="effective_date" required>
                        </div>
                        <div class="mb-3">
                            <label for="approval_comments" class="form-label">Comments</label>
                            <textarea class="form-control" id="approval_comments" name="comments" rows="3"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="approve_promotion" class="btn btn-success">Approve Promotion</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        function createPromotion(employeeId, name, currentPosition, currentSalary, score) {
            // This would open a modal to create a new promotion request
            alert('Create promotion request for ' + name + ' (Score: ' + score + ')');
        }

        function viewDetails(employeeId) {
            // This would show detailed performance information
            alert('View performance details for employee: ' + employeeId);
        }

        function approvePromotionModal(id, name, oldPosition, newPosition, oldSalary, newSalary) {
            document.getElementById('promotion_id').value = id;
            document.getElementById('modal_employee_name').value = name;
            document.getElementById('modal_new_position').value = newPosition;
            document.getElementById('modal_new_salary').value = newSalary;
            document.getElementById('effective_date').value = new Date().toISOString().split('T')[0];
            
            new bootstrap.Modal(document.getElementById('approvalModal')).show();
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
