<?php
require_once 'functions.php';

$conn = getDBConnection();

echo "Testing database connection...<br>";

// Test users table
$stmt = $conn->query("SELECT COUNT(*) as count FROM users");
$userCount = $stmt->fetch()['count'];
echo "Users in database: $userCount<br>";

// Test departments table
$stmt = $conn->query("SELECT COUNT(*) as count FROM departments");
$deptCount = $stmt->fetch()['count'];
echo "Departments in database: $deptCount<br>";

// Test employees table
$stmt = $conn->query("SELECT COUNT(*) as count FROM employees");
$empCount = $stmt->fetch()['count'];
echo "Employees in database: $empCount<br>";

// Test login with admin
$stmt = $conn->prepare("SELECT id, username, password, role, full_name FROM users WHERE username = ?");
$stmt->execute(['admin']);
$user = $stmt->fetch();

if ($user) {
    echo "<br>Admin user found:<br>";
    echo "Username: " . $user['username'] . "<br>";
    echo "Role: " . $user['role'] . "<br>";
    echo "Full Name: " . $user['full_name'] . "<br>";

    // Test password verification
    $passwordValid = password_verify('admin123', $user['password']);
    echo "Password 'admin123' valid: " . ($passwordValid ? 'YES' : 'NO') . "<br>";
} else {
    echo "Admin user not found!<br>";
}

// Test login with user1
$stmt->execute(['user1']);
$user1 = $stmt->fetch();

if ($user1) {
    echo "<br>User1 found:<br>";
    echo "Username: " . $user1['username'] . "<br>";
    echo "Role: " . $user1['role'] . "<br>";
    echo "Full Name: " . $user1['full_name'] . "<br>";

    // Test password verification
    $passwordValid = password_verify('user123', $user1['password']);
    echo "Password 'user123' valid: " . ($passwordValid ? 'YES' : 'NO') . "<br>";
} else {
    echo "User1 not found!<br>";
}
?>
