<?php
require_once 'functions.php';

echo "Testing overtime calculations:\n";

// Test overtime calculation function
$overtime = calculateOvertime('06:00:00', '18:00:00', 1); // 12 hours worked, 8 hour shift
echo "Overtime for 12 hours on 8-hour shift: " . $overtime . " hours\n";

$overtime = calculateOvertime('14:00:00', '22:00:00', 3); // 8 hours worked, 7 hour shift
echo "Overtime for 8 hours on 7-hour shift: " . $overtime . " hours\n";

$overtime = calculateOvertime('21:00:00', '05:00:00', 4); // 8 hours worked, 8 hour shift (overnight)
echo "Overtime for 8 hours on 8-hour overnight shift: " . $overtime . " hours\n";

// Test department shift rotation
echo "\nTesting department shift rotation:\n";
$result = rotateDepartmentShifts();
echo "Shift rotation result: " . ($result ? 'Success' : 'Failed') . "\n";

// Get all department shifts for next week
$nextWeek = getCurrentWeekNumber() + 1;
$deptShifts = getAllDepartmentShifts($nextWeek);
echo "Department shifts for week $nextWeek:\n";
foreach ($deptShifts as $shift) {
    echo json_encode($shift) . "\n";
}

// Test performance calculations
echo "\nTesting performance calculations:\n";
$performance = getEmployeePerformance(1, 2023, 10);
echo "Employee performance for October 2023: " . json_encode($performance) . "\n";

$absenteeism = calculateAbsenteeism(1, 2023, 10);
echo "Absenteeism for Administration department in October 2023: " . json_encode($absenteeism) . "\n";
?>
