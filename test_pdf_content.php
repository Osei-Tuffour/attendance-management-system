<?php
require_once 'config/database.php';
require_once 'functions.php';

// Simulate department PDF generation and output HTML content for testing
$departmentId = 1; // Test with department ID 1 (to check with employees)
$currentYear = 2024;
$currentMonth = 11;

echo "Testing Department PDF Content Generation\n\n";

// Get departments
$departments = array_filter(getDepartments(), function($d) use ($departmentId) { return $d['id'] == $departmentId; });

if (empty($departments)) {
    echo "No department found with ID $departmentId\n";
    exit;
}



$dept = reset($departments);
echo "Department: " . $dept['name'] . "\n\n";

// Department summaries table
$summaryData = [];
$summaryData[$dept['name']] = calculateAbsenteeism($dept['id'], $currentYear, $currentMonth);

echo "<h3>Department Summary</h3>\n";
echo "<table border='1' cellpadding='4' cellspacing='0' style='width:100%;'>\n";
echo "<thead><tr style='background-color:#f0f0f0;'><th>Department</th><th>Total Possible Days</th><th>Days Present</th><th>Days Absent</th><th>Absenteeism Rate</th></tr></thead><tbody>\n";

foreach ($summaryData as $deptName => $data) {
    echo "<tr>\n";
    echo "<td>" . htmlspecialchars($deptName) . "</td>\n";
    echo "<td>" . $data['totalPossible'] . "</td>\n";
    echo "<td>" . $data['totalPresent'] . "</td>\n";
    echo "<td>" . $data['totalAbsences'] . "</td>\n";
    echo "<td>" . number_format($data['percentAbsent'], 2) . "%</td>\n";
    echo "</tr>\n";
}

echo "</tbody></table>\n\n";

// Employee performance details table
$allEmployees = [];
$employees = getEmployeesByDepartment($dept['id']);
foreach ($employees as $emp) {
    $emp['department_name'] = $dept['name'];
    $allEmployees[] = $emp;
}

echo "<h3>Employee Attendance Details</h3>\n";
$daysInMonth = cal_days_in_month(CAL_GREGORIAN, $currentMonth, $currentYear);
// Calculate working days (excluding Sundays)
$workingDays = 0;
for ($day = 1; $day <= $daysInMonth; $day++) {
    $date = sprintf('%04d-%02d-%02d', $currentYear, $currentMonth, $day);
    if (date('w', strtotime($date)) != 0) {
        $workingDays++;
    }
}

echo "<table border='1' cellpadding='4' cellspacing='0' style='width:100%;'>\n";
echo "<thead><tr style='background-color:#f0f0f0;'><th>Employee Name</th><th>Total Attendance (Present/Working Days)</th><th>Productive Hours</th><th>Unproductive Hours</th><th>Remarks</th></tr></thead><tbody>\n";

foreach ($allEmployees as $employee) {
    $attendance = getAttendance($employee['id'], $currentYear, $currentMonth);
    $daysAttended = 0;
    $productiveHours = 0;
    $unproductiveHours = 0;
    $remarks = [];

    foreach ($attendance as $date => $record) {
        if ($record['present']) {
            $daysAttended++;
            $productiveHours += $record['productive_hours'] ?? 0;
            $unproductiveHours += $record['unproductive_hours'] ?? 0;
            if (!empty($record['remark'])) {
                $remarks[] = date('M j', strtotime($date)) . ': ' . $record['remark'];
            }
        }
    }

    $attendanceRate = $workingDays > 0 ? ($daysAttended / $workingDays) * 100 : 0;
    $remarksText = !empty($remarks) ? implode('; ', $remarks) : '';

    // Generate default remarks based on attendance rate if no remarks
    if (empty($remarksText)) {
        if ($attendanceRate >= 95) {
            $remarksText = 'Excellent Attendance';
        } elseif ($attendanceRate >= 80) {
            $remarksText = 'Good Attendance';
        } elseif ($attendanceRate >= 60) {
            $remarksText = 'Average Attendance';
        } else {
            $remarksText = 'Poor Attendance';
        }
    }

    echo "<tr>\n";
    echo "<td>" . htmlspecialchars($employee['name']) . "</td>\n";
    echo "<td>" . $daysAttended . "/" . $workingDays . "</td>\n";
    echo "<td>" . number_format($productiveHours, 1) . "</td>\n";
    echo "<td>" . number_format($unproductiveHours, 1) . "</td>\n";
    echo "<td>" . htmlspecialchars($remarksText) . "</td>\n";
    echo "</tr>\n";
}

echo "</tbody></table>\n";

echo "\nTest completed. HTML content above represents what would be in the PDF.\n";
?>
