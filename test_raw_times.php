<?php
// Test script to verify raw times functionality
require_once 'functions.php';

// Test parameters
$employeeId = 1; // Test with employee ID 1
$year = 2024;
$month = 1;

// Simulate the POST request that the dashboard makes
$_POST['action'] = 'get_raw_times';
$_POST['employee_id'] = $employeeId;
$_POST['year'] = $year;
$_POST['month'] = $month;

// Include the dashboard logic (simplified)
header('Content-Type: application/json');

if (isset($_POST['action']) && $_POST['action'] === 'get_raw_times') {
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $year = (int)($_POST['year'] ?? date('Y'));
    $month = (int)($_POST['month'] ?? date('n'));

    if ($employeeId) {
        $attendance = getAttendance($employeeId, $year, $month);
        $employee = getEmployeeById($employeeId);

        if ($employee) {
            echo json_encode([
                'success' => true,
                'employee' => $employee,
                'attendance' => $attendance,
                'year' => $year,
                'month' => $month
            ]);
        } else {
            echo json_encode(['success' => false, 'error' => 'Employee not found']);
        }
    } else {
        echo json_encode(['success' => false, 'error' => 'Invalid employee ID']);
    }
    exit;
}
?>
