<?php
// Test script to verify admin user
require_once 'config/database.php';

$database = new Database();
$db = $database->getConnection();

echo "<h3>Database Connection Test</h3>";

// Test 1: Check if users table exists
$stmt = $db->query("SHOW TABLES LIKE 'users'");
if ($stmt->rowCount() > 0) {
    echo "✅ Users table exists<br>";
} else {
    echo "❌ Users table does not exist<br>";
}

// Test 2: Check admin user
$username = 'admin';
$stmt = $db->prepare("SELECT id, username, password, role FROM users WHERE username = :username");
$stmt->bindParam(':username', $username);
$stmt->execute();

if ($stmt->rowCount() > 0) {
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    echo "✅ Admin user found<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Password Hash: " . $user['password'] . "<br>";
    
    // Test password verification
    if (password_verify('admin123', $user['password'])) {
        echo "✅ Password verification for 'admin123' works<br>";
    } else {
        echo "❌ Password verification failed for 'admin123'<br>";
    }
    
    // Test with different passwords
    $test_passwords = ['admin', 'password', '123456'];
    foreach ($test_passwords as $pwd) {
        if (password_verify($pwd, $user['password'])) {
            echo "✅ Password '$pwd' works<br>";
        } else {
            echo "❌ Password '$pwd' failed<br>";
        }
    }
} else {
    echo "❌ Admin user not found<br>";
    
    // Create admin user if not exists
    echo "<br>Creating admin user...<br>";
    $hashed_password = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $db->prepare("INSERT INTO users (username, password, role) VALUES (:username, :password, :role)");
    $stmt->bindParam(':username', 'admin');
    $stmt->bindParam(':password', $hashed_password);
    $stmt->bindParam(':role', 'admin');
    
    if ($stmt->execute()) {
        echo "✅ Admin user created successfully<br>";
        echo "Username: admin<br>";
        echo "Password: admin123<br>";
    } else {
        echo "❌ Failed to create admin user<br>";
    }
}

echo "<br><h3>Test Login</h3>";
echo '<form method="POST" action="">
    Username: <input type="text" name="test_username" value="admin"><br>
    Password: <input type="password" name="test_password" value="admin123"><br>
    <input type="submit" value="Test Login">
</form>';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $test_username = $_POST['test_username'];
    $test_password = $_POST['test_password'];
    
    $stmt = $db->prepare("SELECT id, username, password, role FROM users WHERE username = :username");
    $stmt->bindParam(':username', $test_username);
    $stmt->execute();
    
    if ($stmt->rowCount() > 0) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($test_password, $user['password'])) {
            echo "✅ Login successful for $test_username<br>";
        } else {
            echo "❌ Invalid password for $test_username<br>";
        }
    } else {
        echo "❌ User $test_username not found<br>";
    }
}
?>
