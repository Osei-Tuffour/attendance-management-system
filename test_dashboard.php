<?php
session_start();
require_once 'functions.php';

// Simulate admin login for testing
$_SESSION['user_id'] = 1;
$_SESSION['is_admin'] = true;

echo "Session set. Now testing dashboard functions...\n";

// Test some functions
try {
    $departments = getDepartments();
    echo "Departments: " . count($departments) . "\n";

    $users = getAllUsers();
    echo "Users: " . count($users) . "\n";

    echo "Functions working!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
