<?php
require_once 'functions.php';

// Test checkOutEmployee function
// Assume employee ID 1, date '2023-10-01', check-out time '17:00:00'
// First, simulate a check-in
$result = checkInEmployee(1, '2023-10-01', '09:00:00');
echo "Check-in result: " . json_encode($result) . "\n";

// Now check-out
$result = checkOutEmployee(1, '2023-10-01', '17:00:00');
echo "Check-out result: " . json_encode($result) . "\n";

// Verify database
global $pdo;
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Attendance record: " . json_encode($attendance) . "\n";

// Test with different shifts
$shifts = [
    ['id' => 1, 'name' => 'Morning Shift', 'start' => '06:00:00', 'end' => '14:00:00'],
    ['id' => 2, 'name' => 'Morning Shift 2', 'start' => '06:00:00', 'end' => '14:30:00'],
    ['id' => 3, 'name' => 'Afternoon Shift', 'start' => '14:00:00', 'end' => '21:00:00'],
    ['id' => 4, 'name' => 'Evening Shift', 'start' => '21:00:00', 'end' => '05:00:00']
];

foreach ($shifts as $shift) {
    if ($shift['id'] > 3) continue; // Skip invalid shift IDs

    // Assign shift to department 1
    assignShiftToDepartment(1, $shift['id']);

    // Clear previous attendance for test
    $stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
    $stmt->execute([1, '2023-10-01']);

    // Check-in at shift start time
    $result = checkInEmployee(1, '2023-10-01', $shift['start']);
    echo "Check-in for {$shift['name']} result: " . json_encode($result) . "\n";

    // Check-out at shift end time
    $result = checkOutEmployee(1, '2023-10-01', $shift['end']);
    echo "Check-out for {$shift['name']} result: " . json_encode($result) . "\n";

    // Verify database
    $stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
    $stmt->execute([1, '2023-10-01']);
    $attendance = $stmt->fetch();
    echo "Attendance record for {$shift['name']}: " . json_encode($attendance) . "\n\n";
}

// Test overtime scenario
echo "Testing overtime scenario:\n";
assignShiftToDepartment(1, 1); // Morning shift
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '06:00:00');
echo "Check-in for overtime test: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '18:00:00'); // 12 hours worked
echo "Check-out for overtime test: " . json_encode($result) . "\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Overtime attendance record: " . json_encode($attendance) . "\n\n";

// Test late arrival
echo "Testing late arrival:\n";
assignShiftToDepartment(1, 1); // Morning shift
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '07:30:00'); // 1.5 hours late
echo "Late check-in result: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '14:00:00');
echo "Check-out for late arrival: " . json_encode($result) . "\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Late arrival attendance record: " . json_encode($attendance) . "\n\n";

// Test edge case: no check-in
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkOutEmployee(1, '2023-10-01', '17:00:00');
echo "Check-out without check-in result: " . json_encode($result) . "\n";
?>
