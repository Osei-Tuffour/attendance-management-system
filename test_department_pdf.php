<?php
require_once 'config/database.php';
require_once 'functions.php';

// Test department PDF data generation
$departmentId = 1; // Assuming department ID 1 exists
$currentYear = date('Y');
$currentMonth = date('n');

echo "Testing Department PDF Data Generation\n\n";

// Get departments
$departments = array_filter(getDepartments(), function($d) use ($departmentId) { return $d['id'] == $departmentId; });

if (empty($departments)) {
    echo "No department found with ID $departmentId\n";
    exit;
}

$dept = reset($departments);
echo "Department: " . $dept['name'] . "\n\n";

// Get employees
$allEmployees = [];
$employees = getEmployeesByDepartment($dept['id']);
foreach ($employees as $emp) {
    $emp['department_name'] = $dept['name'];
    $allEmployees[] = $emp;
}

echo "Found " . count($allEmployees) . " employees:\n";

if (empty($allEmployees)) {
    echo "No employees found in this department.\n";
} else {
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $currentMonth, $currentYear);
    echo "Month has $daysInMonth days\n\n";

    foreach ($allEmployees as $employee) {
        echo "Employee: " . $employee['name'] . "\n";

        $attendance = getAttendance($employee['id'], $currentYear, $currentMonth);
        $daysAttended = 0;
        $daysAbsent = 0;

        // Count working days (excluding Sundays)
        $workingDays = 0;
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
            $dayOfWeek = date('w', strtotime($date));
            if ($dayOfWeek != 0) { // Not Sunday
                $workingDays++;
                $record = $attendance[$date] ?? null;
                if ($record && $record['present']) {
                    $daysAttended++;
                } else {
                    $daysAbsent++;
                }
            }
        }

        // Generate remarks based on attendance percentage
        $attendanceRate = $workingDays > 0 ? ($daysAttended / $workingDays) * 100 : 0;
        if ($attendanceRate >= 95) {
            $remarks = 'Excellent Attendance';
        } elseif ($attendanceRate >= 85) {
            $remarks = 'Good Attendance';
        } elseif ($attendanceRate >= 75) {
            $remarks = 'Fair Attendance';
        } elseif ($attendanceRate >= 50) {
            $remarks = 'Poor Attendance';
        } else {
            $remarks = 'Very Poor Attendance';
        }

        echo "  Total Possible Days: $workingDays\n";
        echo "  Days Present: $daysAttended out of $workingDays\n";
        echo "  Days Absent: $daysAbsent\n";
        echo "  Remarks: $remarks\n";
        echo "  Attendance Rate: " . number_format($attendanceRate, 1) . "%\n\n";
    }
}

echo "Test completed.\n";
?>
