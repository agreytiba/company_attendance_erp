<?php
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h3>Creating Sample Users</h3>";

// Sample users to create
$sample_users = [
    [
        'username' => 'hr_manager',
        'password' => 'hr123',
        'role' => 'hr_manager',
        'description' => 'HR Manager - can manage employees, attendance, payroll, performance, and promotions'
    ],
    [
        'username' => 'EMP001',
        'password' => 'emp123',
        'role' => 'employee',
        'description' => 'Employee - John Doe (Software Developer)'
    ],
    [
        'username' => 'EMP002',
        'password' => 'emp123',
        'role' => 'employee',
        'description' => 'Employee - Jane Smith (HR Manager)'
    ],
    [
        'username' => 'EMP003',
        'password' => 'emp123',
        'role' => 'employee',
        'description' => 'Employee - Mike Johnson (Accountant)'
    ]
];

foreach ($sample_users as $user) {
    // Check if user already exists
    $query = "SELECT id FROM users WHERE username = :username";
    $stmt = $db->prepare($query);
    $stmt->bindParam(':username', $user['username']);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        echo "✅ User '{$user['username']}' already exists<br>";
    } else {
        // Create new user
        $hashed_password = password_hash($user['password'], PASSWORD_DEFAULT);
        
        $query = "INSERT INTO users (username, password, role) VALUES (:username, :password, :role)";
        $stmt = $db->prepare($query);
        $stmt->bindParam(':username', $user['username']);
        $stmt->bindParam(':password', $hashed_password);
        $stmt->bindParam(':role', $user['role']);
        
        if ($stmt->execute()) {
            echo "✅ Created user: {$user['username']} ({$user['role']}) - {$user['description']}<br>";
            echo "   Password: {$user['password']}<br>";
        } else {
            echo "❌ Failed to create user: {$user['username']}<br>";
        }
    }
}

echo "<br><h3>Test Login Credentials</h3>";
echo "<table class='table table-bordered'>";
echo "<tr><th>Username</th><th>Password</th><th>Role</th><th>Dashboard</th></tr>";

$test_credentials = [
    ['admin', 'password', 'Admin', 'Full HR Dashboard'],
    ['hr_manager', 'hr123', 'HR Manager', 'HR Dashboard'],
    ['EMP001', 'emp123', 'Employee', 'Employee Dashboard'],
    ['EMP002', 'emp123', 'Employee', 'Employee Dashboard'],
    ['EMP003', 'emp123', 'Employee', 'Employee Dashboard']
];

foreach ($test_credentials as $cred) {
    echo "<tr>";
    echo "<td>{$cred[0]}</td>";
    echo "<td>{$cred[1]}</td>";
    echo "<td>{$cred[2]}</td>";
    echo "<td>{$cred[3]}</td>";
    echo "</tr>";
}

echo "</table>";

echo "<br><h3>Role Permissions Summary</h3>";
echo "<div class='row'>";
echo "<div class='col-md-4'>";
echo "<div class='alert alert-danger'>";
echo "<strong>Admin</strong><br>";
echo "• Full system access<br>";
echo "• User management<br>";
echo "• All modules<br>";
echo "• System configuration";
echo "</div>";
echo "</div>";

echo "<div class='col-md-4'>";
echo "<div class='alert alert-success'>";
echo "<strong>HR Manager</strong><br>";
echo "• Employee management<br>";
echo "• Attendance tracking<br>";
echo "• Payroll processing<br>";
echo "• Performance reviews<br>";
echo "• Promotion management";
echo "</div>";
echo "</div>";

echo "<div class='col-md-4'>";
echo "<div class='alert alert-primary'>";
echo "<strong>Employee</strong><br>";
echo "• View own profile<br>";
echo "• Mark own attendance<br>";
echo "• View own salary slip<br>";
echo "• View own performance<br>";
echo "• Limited dashboard";
echo "</div>";
echo "</div>";
echo "</div>";

echo "<br><div class='alert alert-info'>";
echo "<strong>Next Steps:</strong><br>";
echo "1. Test different user logins<br>";
echo "2. Navigate to User Management as admin<br>";
echo "3. Create more users as needed<br>";
echo "4. Assign appropriate roles";
echo "</div>";
?>

<style>
body { font-family: Arial, sans-serif; padding: 20px; }
.table { border-collapse: collapse; width: 100%; }
.table th, .table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
.table th { background-color: #f2f2f2; }
.alert { padding: 15px; margin: 10px 0; border-radius: 4px; }
.alert-danger { background-color: #f8d7da; border: 1px solid #f5c6cb; }
.alert-success { background-color: #d4edda; border: 1px solid #c3e6cb; }
.alert-primary { background-color: #d1ecf1; border: 1px solid #bee5eb; }
.alert-info { background-color: #d1ecf1; border: 1px solid #bee5eb; }
</style>
