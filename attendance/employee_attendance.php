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
$employee_id = '';
$employee_name = '';
$today_attendance = null;

// Get employee info (for demo, we'll use the first employee)
// In a real system, this would be based on logged-in employee
$query = "SELECT employee_id, name FROM employees WHERE status = 'active' LIMIT 1";
$stmt = $db->prepare($query);
$stmt->execute();
$employee = $stmt->fetch(PDO::FETCH_ASSOC);

if ($employee) {
    $employee_id = $employee['employee_id'];
    $employee_name = $employee['name'];
}

// Handle check-in
if (isset($_POST['checkin']) && $employee_id) {
    $date = date('Y-m-d');
    $check_in = date('H:i:s');
    
    // Check if already checked in today
    $query = "SELECT id, check_in, check_out FROM attendance WHERE employee_id = :employee_id AND date = :date";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':date', $date);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $record = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($record['check_out']) {
            $message = 'You have already checked out today!';
            $message_type = 'warning';
        } else {
            $message = 'You are already checked in today at ' . date('h:i A', strtotime($record['check_in']));
            $message_type = 'info';
        }
    } else {
        // Insert new attendance record
        $query = "INSERT INTO attendance (employee_id, date, status, check_in) VALUES (:employee_id, :date, 'present', :check_in)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':employee_id', $employee_id);
        $stmt->bindParam(':date', $date);
        $stmt->bindParam(':check_in', $check_in);
        
        if ($stmt->execute()) {
            $message = 'Check-in successful! Time: ' . date('h:i A');
            $message_type = 'success';
        } else {
            $message = 'Error checking in!';
            $message_type = 'danger';
        }
    }
}

// Handle check-out
if (isset($_POST['checkout']) && $employee_id) {
    $date = date('Y-m-d');
    $check_out = date('H:i:s');
    
    // Get check-in time and calculate total hours
    $query = "SELECT check_in FROM attendance WHERE employee_id = :employee_id AND date = :date AND check_out IS NULL";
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
            $message = 'Check-out successful! Time: ' . date('h:i A') . ' | Total hours: ' . number_format($total_hours, 2);
            $message_type = 'success';
        } else {
            $message = 'Error checking out!';
            $message_type = 'danger';
        }
    } else {
        $message = 'You need to check in first!';
        $message_type = 'warning';
    }
}

// Get today's attendance status
if ($employee_id) {
    $today = date('Y-m-d');
    $query = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date = :today";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':today', $today);
    $stmt->execute();
    $today_attendance = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get this week's attendance
if ($employee_id) {
    $week_start = date('Y-m-d', strtotime('monday this week'));
    $week_end = date('Y-m-d', strtotime('sunday this week'));
    
    $query = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date BETWEEN :week_start AND :week_end ORDER BY date DESC";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':employee_id', $employee_id);
    $stmt->bindParam(':week_start', $week_start);
    $stmt->bindParam(':week_end', $week_end);
    $stmt->execute();
    $week_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Employee Attendance - HR Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .attendance-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 15px;
            padding: 2rem;
            text-align: center;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .time-display {
            font-size: 3rem;
            font-weight: bold;
            margin: 1rem 0;
        }
        .status-badge {
            font-size: 1.2rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
        }
        .action-button {
            padding: 1rem 2rem;
            font-size: 1.1rem;
            border-radius: 50px;
            border: none;
            margin: 0.5rem;
            transition: all 0.3s ease;
        }
        .action-button:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.3);
        }
        .check-in-btn {
            background: linear-gradient(135deg, #28a745, #20c997);
            color: white;
        }
        .check-out-btn {
            background: linear-gradient(135deg, #ffc107, #fd7e14);
            color: white;
        }
        .week-stats {
            background: white;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body class="bg-light">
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

    <div class="container mt-4">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <!-- Employee Info Card -->
                <div class="attendance-card mb-4">
                    <h2><i class="fas fa-user-circle"></i> Employee Attendance</h2>
                    <h3><?php echo htmlspecialchars($employee_name); ?></h3>
                    <p class="mb-1">Employee ID: <?php echo htmlspecialchars($employee_id); ?></p>
                    <p class="mb-0">Date: <?php echo date('l, F d, Y'); ?></p>
                    <div class="time-display" id="currentTime"><?php echo date('h:i:s A'); ?></div>
                    
                    <?php if ($today_attendance): ?>
                        <?php if ($today_attendance['check_out']): ?>
                            <span class="badge bg-danger status-badge">Already Checked Out</span>
                            <p class="mt-2">
                                Check-in: <?php echo date('h:i A', strtotime($today_attendance['check_in'])); ?><br>
                                Check-out: <?php echo date('h:i A', strtotime($today_attendance['check_out'])); ?><br>
                                Total Hours: <?php echo number_format($today_attendance['total_hours'], 2); ?>
                            </p>
                        <?php else: ?>
                            <span class="badge bg-success status-badge">Checked In</span>
                            <p class="mt-2">Check-in Time: <?php echo date('h:i A', strtotime($today_attendance['check_in'])); ?></p>
                        <?php endif; ?>
                    <?php else: ?>
                        <span class="badge bg-warning status-badge">Not Checked In Yet</span>
                    <?php endif; ?>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $message_type; ?> alert-dismissible fade show" role="alert">
                        <?php echo $message; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <!-- Action Buttons -->
                <div class="text-center mb-4">
                    <?php if (!$today_attendance): ?>
                        <form method="POST" action="" class="d-inline-block">
                            <button type="submit" name="checkin" class="action-button check-in-btn">
                                <i class="fas fa-sign-in-alt"></i> Check In
                            </button>
                        </form>
                    <?php elseif (!$today_attendance['check_out']): ?>
                        <form method="POST" action="" class="d-inline-block">
                            <button type="submit" name="checkout" class="action-button check-out-btn">
                                <i class="fas fa-sign-out-alt"></i> Check Out
                            </button>
                        </form>
                    <?php else: ?>
                        <button class="action-button btn-secondary" disabled>
                            <i class="fas fa-check"></i> Attendance Complete for Today
                        </button>
                    <?php endif; ?>
                </div>

                <!-- This Week's Attendance -->
                <div class="week-stats">
                    <h4><i class="fas fa-calendar-week"></i> This Week's Attendance</h4>
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>Date</th>
                                    <th>Day</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Total Hours</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (isset($week_attendance) && count($week_attendance) > 0): ?>
                                    <?php foreach ($week_attendance as $attendance): ?>
                                        <tr>
                                            <td><?php echo date('M d', strtotime($attendance['date'])); ?></td>
                                            <td><?php echo date('l', strtotime($attendance['date'])); ?></td>
                                            <td><?php echo $attendance['check_in'] ? date('h:i A', strtotime($attendance['check_in'])) : '-'; ?></td>
                                            <td><?php echo $attendance['check_out'] ? date('h:i A', strtotime($attendance['check_out'])) : '-'; ?></td>
                                            <td><?php echo $attendance['total_hours'] ? number_format($attendance['total_hours'], 2) . ' hrs' : '-'; ?></td>
                                            <td>
                                                <span class="badge bg-<?php 
                                                    echo $attendance['status'] == 'present' ? 'success' : 
                                                         ($attendance['status'] == 'absent' ? 'danger' : 'warning'); 
                                                ?>">
                                                    <?php echo ucfirst($attendance['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted">No attendance records for this week</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-calendar-check fa-2x text-success mb-2"></i>
                                <h5>This Week</h5>
                                <h3><?php echo isset($week_attendance) ? count($week_attendance) : 0; ?></h3>
                                <p class="mb-0">Days Present</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-clock fa-2x text-primary mb-2"></i>
                                <h5>Avg Hours</h5>
                                <h3>
                                    <?php 
                                    if (isset($week_attendance) && count($week_attendance) > 0) {
                                        $total_hours = 0;
                                        $days_with_hours = 0;
                                        foreach ($week_attendance as $att) {
                                            if ($att['total_hours']) {
                                                $total_hours += $att['total_hours'];
                                                $days_with_hours++;
                                            }
                                        }
                                        echo $days_with_hours > 0 ? number_format($total_hours / $days_with_hours, 1) : '0';
                                    } else {
                                        echo '0';
                                    }
                                    ?>
                                </h3>
                                <p class="mb-0">Hours per Day</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="fas fa-trophy fa-2x text-warning mb-2"></i>
                                <h5>Status</h5>
                                <h3>
                                    <?php 
                                    if (isset($week_attendance) && count($week_attendance) > 0) {
                                        $present_days = 0;
                                        foreach ($week_attendance as $att) {
                                            if ($att['status'] == 'present') $present_days++;
                                        }
                                        echo $present_days . '/' . count($week_attendance);
                                    } else {
                                        echo '0/0';
                                    }
                                    ?>
                                </h3>
                                <p class="mb-0">Present/Total</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Update current time every second
        function updateTime() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('en-US', { 
                hour12: true, 
                hour: '2-digit', 
                minute: '2-digit', 
                second: '2-digit' 
            });
            document.getElementById('currentTime').textContent = timeString;
        }
        
        setInterval(updateTime, 1000);
        updateTime(); // Initial call
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            });
        }, 5000);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
