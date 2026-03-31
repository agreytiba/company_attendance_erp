<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Redirect based on user role
switch ($_SESSION['role']) {
    case 'admin':
        header('Location: ../dashboard/hr_dashboard.php');
        break;
    case 'hr_manager':
        header('Location: ../dashboard/hr_dashboard.php');
        break;
    case 'employee':
        header('Location: ../dashboard/employee_dashboard.php');
        break;
    default:
        // If role is not recognized, logout and show error
        session_destroy();
        header('Location: login.php?error=invalid_role');
        break;
}
exit();
?>
