<?php
require_once 'config/database.php';
require_once 'functions.php';

// Get a sample department ID
$departments = getDepartments();
if (empty($departments)) {
    echo "No departments found. Please add departments first.\n";
    exit;
}
$departmentId = $departments[0]['id'];

// Get a sample shift ID
$shifts = getShifts();
if (empty($shifts)) {
    echo "No shifts found. Please add shifts first.\n";
    exit;
}
$shiftId = $shifts[0]['id'];

echo "Testing assignShiftToDepartment with department ID: $departmentId, shift ID: $shiftId\n";

// Call the function
$result = assignShiftToDepartment($departmentId, $shiftId);

if ($result) {
    echo "Function executed successfully. Shift assigned.\n";
} else {
    echo "Function failed to assign shift.\n";
}

// Check if notifications were attempted (by checking if users exist in department)
$users = getAllUsers();
$departmentUsers = array_filter($users, function($user) use ($departmentId) {
    return $user['department_id'] == $departmentId;
});

if (!empty($departmentUsers)) {
    echo "Notifications should have been sent to " . count($departmentUsers) . " user(s) in the department.\n";
    echo "Check email/SMS logs or notification preferences for delivery.\n";
} else {
    echo "No users found in the department to notify.\n";
}
?>
