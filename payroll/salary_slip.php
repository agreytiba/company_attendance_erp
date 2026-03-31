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

// Get payroll details with employee information
$query = "SELECT p.*, e.name, e.employee_id, e.department, e.position, e.email, e.phone 
          FROM payroll p 
          JOIN employees e ON p.employee_id = e.employee_id 
          WHERE p.id = :payroll_id";
$stmt = $db->prepare($query);
$stmt->bindParam(':payroll_id', $payroll_id);
$stmt->execute();
$payroll = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$payroll) {
    header('Location: payroll_report.php');
    exit();
}

// Calculate YTD totals
$query = "SELECT SUM(net_salary) as ytd_total FROM payroll 
          WHERE employee_id = :employee_id AND pay_month <= :current_month";
$stmt = $db->prepare($query);
$stmt->bindParam(':employee_id', $payroll['employee_id']);
$stmt->bindParam(':current_month', $payroll['pay_month']);
$stmt->execute();
$ytd_data = $stmt->fetch(PDO::FETCH_ASSOC);
$ytd_total = $ytd_data['ytd_total'];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Salary Slip - <?php echo htmlspecialchars($payroll['name']); ?></title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 20px;
            background-color: #f5f5f5;
        }
        .slip-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .company-info {
            margin-bottom: 20px;
        }
        .employee-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .salary-details {
            margin-bottom: 30px;
        }
        .salary-table {
            width: 100%;
            border-collapse: collapse;
        }
        .salary-table th, .salary-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        .salary-table th {
            background-color: #f8f9fa;
            font-weight: bold;
        }
        .salary-table .total-row {
            background-color: #e9ecef;
            font-weight: bold;
        }
        .footer {
            margin-top: 40px;
            text-align: center;
            font-size: 12px;
            color: #666;
        }
        .no-print {
            margin-bottom: 20px;
        }
        @media print {
            body {
                background-color: white;
                padding: 0;
            }
            .no-print {
                display: none;
            }
            .slip-container {
                box-shadow: none;
                border-radius: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button onclick="window.print()" class="btn btn-primary">
            <i class="fas fa-print"></i> Print Salary Slip
        </button>
        <a href="payroll_report.php" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Back to Payroll Report
        </a>
    </div>

    <div class="slip-container">
        <!-- Header -->
        <div class="header">
            <div class="company-info">
                <h2>HR Management System</h2>
                <p>123 Business Avenue, City, State 12345</p>
                <p>Email: hr@company.com | Phone: (123) 456-7890</p>
            </div>
            <h3>Salary Slip</h3>
            <p>For the month of <?php echo date('F Y', strtotime($payroll['pay_month'] . '-01')); ?></p>
        </div>

        <!-- Employee Information -->
        <div class="employee-info">
            <div>
                <h4>Employee Information</h4>
                <p><strong>Employee ID:</strong> <?php echo htmlspecialchars($payroll['employee_id']); ?></p>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($payroll['name']); ?></p>
                <p><strong>Department:</strong> <?php echo htmlspecialchars($payroll['department']); ?></p>
                <p><strong>Position:</strong> <?php echo htmlspecialchars($payroll['position']); ?></p>
            </div>
            <div>
                <h4>Payment Information</h4>
                <p><strong>Pay Month:</strong> <?php echo date('F Y', strtotime($payroll['pay_month'] . '-01')); ?></p>
                <p><strong>Payment Date:</strong> <?php echo $payroll['payment_date'] ? date('M d, Y', strtotime($payroll['payment_date'])) : 'Pending'; ?></p>
                <p><strong>Status:</strong> <?php echo ucfirst($payroll['status']); ?></p>
                <p><strong>YTD Total:</strong> $<?php echo number_format($ytd_total, 2); ?></p>
            </div>
        </div>

        <!-- Salary Details -->
        <div class="salary-details">
            <h4>Salary Details</h4>
            <table class="salary-table">
                <thead>
                    <tr>
                        <th>Description</th>
                        <th>Amount ($)</th>
                        <th>Description</th>
                        <th>Amount ($)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><strong>Earnings</strong></td>
                        <td></td>
                        <td><strong>Deductions</strong></td>
                        <td></td>
                    </tr>
                    <tr>
                        <td>Basic Salary</td>
                        <td><?php echo number_format($payroll['basic_salary'], 2); ?></td>
                        <td>Tax Deduction (5%)</td>
                        <td><?php echo number_format($payroll['deduction'], 2); ?></td>
                    </tr>
                    <tr>
                        <td>House Rent Allowance</td>
                        <td><?php echo number_format($payroll['allowance'] * 0.4, 2); ?></td>
                        <td>Provident Fund</td>
                        <td>0.00</td>
                    </tr>
                    <tr>
                        <td>Medical Allowance</td>
                        <td><?php echo number_format($payroll['allowance'] * 0.3, 2); ?></td>
                        <td>Professional Tax</td>
                        <td>0.00</td>
                    </tr>
                    <tr>
                        <td>Special Allowance</td>
                        <td><?php echo number_format($payroll['allowance'] * 0.3, 2); ?></td>
                        <td>Other Deductions</td>
                        <td>0.00</td>
                    </tr>
                    <tr>
                        <td>Overtime Pay</td>
                        <td><?php echo number_format($payroll['overtime_pay'], 2); ?></td>
                        <td></td>
                        <td></td>
                    </tr>
                    <tr class="total-row">
                        <td><strong>Total Earnings</strong></td>
                        <td><strong><?php echo number_format($payroll['basic_salary'] + $payroll['allowance'] + $payroll['overtime_pay'], 2); ?></strong></td>
                        <td><strong>Total Deductions</strong></td>
                        <td><strong><?php echo number_format($payroll['deduction'], 2); ?></strong></td>
                    </tr>
                    <tr class="total-row">
                        <td colspan="3"><strong>Net Salary (Take Home)</strong></td>
                        <td><strong>$<?php echo number_format($payroll['net_salary'], 2); ?></strong></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Bank Information -->
        <div class="employee-info">
            <div>
                <h4>Bank Information</h4>
                <p><strong>Bank Name:</strong> ABC Bank</p>
                <p><strong>Account Number:</strong> XXXXXXXX1234</p>
                <p><strong>Account Type:</strong> Savings Account</p>
            </div>
            <div>
                <h4>Contact Information</h4>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($payroll['email']); ?></p>
                <p><strong>Phone:</strong> <?php echo htmlspecialchars($payroll['phone']); ?></p>
            </div>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p>This is a computer-generated salary slip and does not require signature.</p>
            <p>For any queries, please contact HR Department at hr@company.com</p>
            <p>Generated on: <?php echo date('M d, Y h:i A'); ?></p>
        </div>
    </div>
</body>
</html>
