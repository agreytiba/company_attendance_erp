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

// Handle check-in
if (isset($_POST['checkin'])) {
    $employee_id = $_POST['employee_id'];
    $date = date('Y-m-d');
    $check_in = date('H:i:s');
    
    // Check if already checked in today
    $query = "SELECT id FROM attendance WHERE employee_id = :employee_id AND date = :date";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $message = 'Employee already checked in today!';
        $message_type = 'warning';
    } else {
        $query = "INSERT INTO attendance (employee_id, date, status, check_in) VALUES (:employee_id, :date, 'present', :check_in)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':date', $date);
        $stmt->bindParam(':check_in', $check_in);
        
        if ($stmt->execute()) {
            $message = 'Check-in successful!';
            $message_type = 'success';
        } else {
            $message = 'Error checking in!';
            $message_type = 'danger';
        }
    }
}

// Handle check-out
if (isset($_POST['checkout'])) {
    $employee_id = $_POST['employee_id'];
    $date = date('Y-m-d');
    $check_out = date('H:i:s');
    
    // Get check-in time and calculate total hours
    $query = "SELECT check_in FROM attendance WHERE employee_id = :employee_id AND date = :date";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $check_in = $row['check_in'];
        
        // Calculate total hours
        $check_in_time = strtotime($check_in);
        $check_out_time = strtotime($check_out);
        $total_hours = ($check_out_time - $check_in_time) / 3600;
        
        $query = "UPDATE attendance SET check_out = :check_out, total_hours = :total_hours WHERE employee_id = :employee_id AND date = :date";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':check_out', $check_out);
        $stmt->bindParam(':total_hours', $total_hours);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':date', $date);
        
        if ($stmt->execute()) {
            $message = 'Check-out successful!';
            $message_type = 'success';
        } else {
            $message = 'Error checking out!';
            $message_type = 'danger';
        }
    } else {
        $message = 'Employee has not checked in today!';
        $message_type = 'warning';
    }
}

// Handle manual attendance marking
if (isset($_POST['mark_attendance'])) {
    $employee_id = $_POST['employee_id'];
    $date = $_POST['date'];
    $status = $_POST['status'];
    $notes = $_POST['notes'];
    
    // Check if attendance already exists
    $query = "SELECT id FROM attendance WHERE employee_id = :employee_id AND date = :date";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $query = "UPDATE attendance SET status = :status, notes = :notes WHERE employee_id = :employee_id AND date = :date";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':notes', $notes);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':date', $date);
        
        if ($stmt->execute()) {
            $message = 'Attendance updated successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error updating attendance!';
            $message_type = 'danger';
        }
    } else {
        $query = "INSERT INTO attendance (employee_id, date, status, notes) VALUES (:employee_id, :date, :status, :notes)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':date', $date);
        $stmt->bindParam(':status', $status);
        $stmt->bindParam(':notes', $notes);
        
        if ($stmt->execute()) {
            $message = 'Attendance marked successfully!';
            $message_type = 'success';
        } else {
            $message = 'Error marking attendance!';
            $message_type = 'danger';
        }
    }
}

// Get all employees
$query = "SELECT employee_id, name FROM employees WHERE status = 'active' ORDER BY name";
$stmt = $db->prepare($query);
$stmt->execute();
$employees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get today's attendance
$today = date('Y-m-d');
$query = "SELECT a.*, e.name FROM attendance a JOIN employees e ON a.employee_id = e.employee_id WHERE a.date = :today ORDER BY e.name";
$stmt = $db->prepare($query);
$stmt->bindParam(':today', $today);
$stmt->execute();
$today_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mark Attendance - HR Management System</title>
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
                            <a class="nav-link active" href="mark_attendance.php">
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
                    <h1 class="h2">Mark Attendance</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="attendance_report.php" class="btn btn-outline-primary">
                            <i class="fas fa-chart-bar"></i> Attendance Report
                        </a>
                    </div>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <div class="row">
                    <!-- Check-in/Check-out Section -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-clock"></i> Check-in / Check-out</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="employee_id" class="form-label">Select Employee</label>
                                        <select class="form-select" id="employee_id" name="employee_id" required>
                                            <option value="">Select Employee</option>
                                            <?php foreach ($employees as $employee): ?>
                                                <option value="<?php echo $employee['employee_id']; ?>"><?php echo htmlspecialchars($employee['name']); ?> (<?php echo $employee['employee_id']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" name="checkin" class="btn btn-success">
                                            <i class="fas fa-sign-in-alt"></i> Check In
                                        </button>
                                        <button type="submit" name="checkout" class="btn btn-warning">
                                            <i class="fas fa-sign-out-alt"></i> Check Out
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Manual Attendance Section -->
                    <div class="col-md-6 mb-4">
                        <div class="card">
                            <div class="card-header">
                                <h5><i class="fas fa-calendar-check"></i> Manual Attendance</h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="">
                                    <div class="mb-3">
                                        <label for="employee_id_manual" class="form-label">Select Employee</label>
                                        <select class="form-select" id="employee_id_manual" name="employee_id" required>
                                            <option value="">Select Employee</option>
                                            <?php foreach ($employees as $employee): ?>
                                                <option value="<?php echo $employee['employee_id']; ?>"><?php echo htmlspecialchars($employee['name']); ?> (<?php echo $employee['employee_id']; ?>)</option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="date" class="form-label">Date</label>
                                        <input type="date" class="form-control" id="date" name="date" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="status" class="form-label">Status</label>
                                        <select class="form-select" id="status" name="status" required>
                                            <option value="present">Present</option>
                                            <option value="absent">Absent</option>
                                            <option value="leave">Leave</option>
                                            <option value="half_day">Half Day</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="notes" class="form-label">Notes</label>
                                        <textarea class="form-control" id="notes" name="notes" rows="2"></textarea>
                                    </div>
                                    <button type="submit" name="mark_attendance" class="btn btn-primary w-100">
                                        <i class="fas fa-save"></i> Mark Attendance
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Today's Attendance -->
                <div class="card">
                    <div class="card-header">
                        <h5><i class="fas fa-list"></i> Today's Attendance (<?php echo date('M d, Y'); ?>)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped">
                                <thead>
                                    <tr>
                                        <th>Employee</th>
                                        <th>Employee ID</th>
                                        <th>Status</th>
                                        <th>Check In</th>
                                        <th>Check Out</th>
                                        <th>Total Hours</th>
                                        <th>Notes</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (count($today_attendance) > 0): ?>
                                        <?php foreach ($today_attendance as $attendance): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($attendance['name']); ?></td>
                                                <td><?php echo htmlspecialchars($attendance['employee_id']); ?></td>
                                                <td>
                                                    <span class="badge bg-<?php 
                                                        echo $attendance['status'] == 'present' ? 'success' : 
                                                             ($attendance['status'] == 'absent' ? 'danger' : 
                                                             ($attendance['status'] == 'leave' ? 'info' : 'warning')); 
                                                    ?>">
                                                        <?php echo ucfirst($attendance['status']); ?>
                                                    </span>
                                                </td>
                                                <td><?php echo $attendance['check_in'] ? date('h:i A', strtotime($attendance['check_in'])) : '-'; ?></td>
                                                <td><?php echo $attendance['check_out'] ? date('h:i A', strtotime($attendance['check_out'])) : '-'; ?></td>
                                                <td><?php echo $attendance['total_hours'] ? number_format($attendance['total_hours'], 2) . ' hrs' : '-'; ?></td>
                                                <td><?php echo htmlspecialchars($attendance['notes'] ?: '-'); ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="7" class="text-center">No attendance records for today.</td>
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
