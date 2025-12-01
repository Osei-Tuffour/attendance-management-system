<?php
require_once 'functions.php';

echo "Testing check-in for employee 1:\n";
$date = date('Y-m-d');
$time = date('H:i:s'); // Use current time

echo "Date: $date, Time: $time\n";

$result = checkInEmployee(1, $date, $time);
echo "Check-in result: ";
var_dump($result);

echo "\nChecking attendance record:\n";
global $pdo;
$stmt = $pdo->prepare("SELECT * FROM attendance WHERE employee_id = ? AND date = ?");
$stmt->execute([1, $date]);
$attendance = $stmt->fetch();
var_dump($attendance);
?>
