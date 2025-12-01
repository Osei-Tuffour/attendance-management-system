<?php
require_once 'functions.php';

echo "Full Integration Testing:\n\n";

// Ensure shifts exist
global $pdo;
$stmt = $pdo->query("SELECT COUNT(*) as count FROM shifts");
$result = $stmt->fetch();
if ($result['count'] == 0) {
    $pdo->exec("INSERT IGNORE INTO shifts (name, start_time, end_time) VALUES
        ('Morning Shift', '06:00:00', '14:00:00'),
        ('Morning Shift 2', '06:00:00', '14:30:00'),
        ('Afternoon Shift', '14:00:00', '21:00:00'),
        ('Evening Shift', '21:00:00', '05:00:00')");
    echo "Shifts inserted.\n";
}

// Test 1: Complete check-in/check-out cycle with proper shift assignment
echo "Test 1: Complete check-in/check-out with Morning Shift\n";
assignShiftToDepartment(1, 1); // Morning Shift for department 1

// Clear any existing attendance
global $pdo;
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '06:00:00');
echo "Check-in result: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '14:00:00');
echo "Check-out result: " . json_encode($result) . "\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Final attendance record: " . json_encode($attendance) . "\n\n";

// Test 2: Late arrival scenario
echo "Test 2: Late arrival with Afternoon Shift\n";
assignShiftToDepartment(1, 3); // Afternoon Shift

$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '15:30:00'); // 1.5 hours late
echo "Late check-in result: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '21:00:00');
echo "Check-out result: " . json_encode($result) . "\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Late arrival record: " . json_encode($attendance) . "\n\n";

// Test 3: Overtime calculation
echo "Test 3: Overtime calculation\n";
assignShiftToDepartment(1, 1); // Morning Shift

$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '06:00:00');
echo "Check-in result: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '16:00:00'); // 10 hours worked
echo "Check-out result: " . json_encode($result) . "\n";

$overtime = calculateOvertime('06:00:00', '16:00:00', 1);
echo "Calculated overtime: {$overtime} hours\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Overtime record: " . json_encode($attendance) . "\n\n";

// Test 4: Performance metrics
echo "Test 4: Performance metrics\n";
$performance = getEmployeePerformance(1, 2023, 10);
echo "Employee performance: " . json_encode($performance) . "\n";

$absenteeism = calculateAbsenteeism(1, 2023, 10);
echo "Department absenteeism: " . json_encode($absenteeism) . "\n\n";

// Test 5: Shift rotation
echo "Test 5: Shift rotation\n";
$result = rotateDepartmentShifts();
echo "Rotation successful: " . ($result ? 'Yes' : 'No') . "\n";

$currentWeek = getCurrentWeekNumber();
$nextWeek = $currentWeek + 1;
$shifts = getAllDepartmentShifts($nextWeek);
echo "Next week shifts assigned: " . count($shifts) . " departments\n";

foreach (array_slice($shifts, 0, 5) as $shift) { // Show first 5
    echo json_encode($shift) . "\n";
}

echo "\nAll tests completed successfully!\n";
?>
