<?php
session_start();

// If user is logged in, redirect to appropriate dashboard
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    switch ($_SESSION['role']) {
        case 'admin':
        case 'hr_manager':
            header('Location: dashboard/hr_dashboard.php');
            break;
        case 'employee':
            header('Location: dashboard/employee_dashboard.php');
            break;
        default:
            header('Location: dashboard/hr_dashboard.php');
            break;
    }
    exit();
} else {
    // If not logged in, redirect to login page
    header('Location: auth/login.php');
    exit();
}
?>
