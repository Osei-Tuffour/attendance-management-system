<?php
require_once 'functions.php';

echo "Testing Evening Shift (overnight) specifically:\n";

// Assign evening shift to department 1
assignShiftToDepartment(1, 4); // Evening Shift

// Clear previous attendance
global $pdo;
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

// Check-in at evening shift start (9pm)
$result = checkInEmployee(1, '2023-10-01', '21:00:00');
echo "Evening shift check-in result: " . json_encode($result) . "\n";

// Check-out at evening shift end (5am next day)
$result = checkOutEmployee(1, '2023-10-01', '05:00:00');
echo "Evening shift check-out result: " . json_encode($result) . "\n";

// Verify database
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Evening shift attendance record: " . json_encode($attendance) . "\n";

// Test overtime on evening shift
echo "\nTesting overtime on evening shift:\n";
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '21:00:00');
echo "Evening shift overtime check-in: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '08:00:00'); // 11 hours worked
echo "Evening shift overtime check-out: " . json_encode($result) . "\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Evening shift overtime record: " . json_encode($attendance) . "\n";

// Test late check-in on evening shift
echo "\nTesting late check-in on evening shift:\n";
$stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);

$result = checkInEmployee(1, '2023-10-01', '22:30:00'); // 1.5 hours late
echo "Evening shift late check-in: " . json_encode($result) . "\n";

$result = checkOutEmployee(1, '2023-10-01', '05:00:00');
echo "Evening shift late check-out: " . json_encode($result) . "\n";

$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, '2023-10-01']);
$attendance = $stmt->fetch();
echo "Evening shift late record: " . json_encode($attendance) . "\n";
?>
