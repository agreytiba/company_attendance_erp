<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../auth/login.php');
    exit();
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$payroll_id = $_GET['id'];
$new_status = $_GET['status'];

// Validate status
if (!in_array($new_status, ['processed', 'paid'])) {
    header('Location: payroll_report.php');
    exit();
}

// Update payroll status
$query = "UPDATE payroll SET status = :status";
if ($new_status == 'paid') {
    $query .= ", payment_date = CURDATE()";
}
$query .= " WHERE id = :id";

$stmt = $db->prepare($query);
$stmt->bindParam(':status', $new_status);
$stmt->bindParam(':id', $payroll_id);

if ($stmt->execute()) {
    $_SESSION['message'] = "Payroll status updated to $new_status successfully!";
    $_SESSION['message_type'] = 'success';
} else {
    $_SESSION['message'] = 'Error updating payroll status!';
    $_SESSION['message_type'] = 'danger';
}

header('Location: payroll_report.php');
exit();
?>
