<?php
require_once 'config/database.php';
require_once 'functions.php';

// Debug department HTML generation
$departmentId = isset($_GET['department_id']) ? (int)$_GET['department_id'] : 1;
$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$currentMonth = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

$departments = array_filter(getDepartments(), function($d) use ($departmentId) { return $d['id'] == $departmentId; });

if (empty($departments)) {
    echo "No department found with ID $departmentId\n";
    exit;
}

$dept = reset($departments);
echo "<h1>Department Report - " . htmlspecialchars($dept['name']) . "</h1>";
echo "<p>Report Period: " . date('F Y', mktime(0, 0, 0, $currentMonth, 1, $currentYear)) . "</p>";

// Department summaries table
$summaryData = calculateAbsenteeism($dept['id'], $currentYear, $currentMonth);
echo "<h3>Department Summary</h3>";
echo '<table border="1" cellpadding="4" cellspacing="0" style="width:100%;">';
echo '<thead><tr style="background-color:#f0f0f0;"><th>Department</th><th>Total Possible Days</th><th>Days Present</th><th>Days Absent</th><th>Absenteeism Rate</th></tr></thead><tbody>';
echo '<tr>';
echo '<td>' . htmlspecialchars($dept['name']) . '</td>';
echo '<td>' . $summaryData['totalPossible'] . '</td>';
echo '<td>' . $summaryData['totalPresent'] . '</td>';
echo '<td>' . $summaryData['totalAbsences'] . '</td>';
echo '<td>' . number_format($summaryData['percentAbsent'], 2) . '%</td>';
echo '</tr>';
echo '</tbody></table>';

// Employee performance details table
$allEmployees = [];
$employees = getEmployeesByDepartment($dept['id']);
foreach ($employees as $emp) {
    $emp['department_name'] = $dept['name'];
    $allEmployees[] = $emp;
}

echo '<h3>Employee Attendance Details</h3>';
if (empty($allEmployees)) {
    echo '<p>No employees found in this department.</p>';
} else {
    $daysInMonth = cal_days_in_month(CAL_GREGORIAN, $currentMonth, $currentYear);
    echo '<table border="1" cellpadding="4" cellspacing="0" style="width:100%;">';
    echo '<thead><tr style="background-color:#f0f0f0;"><th>Employee Name</th><th>Total Possible Days</th><th>Days Present</th><th>Days Absent</th><th>Remarks</th></tr></thead><tbody>';

    foreach ($allEmployees as $employee) {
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

        echo '<tr>';
        echo '<td>' . htmlspecialchars($employee['name']) . '</td>';
        echo '<td>' . $workingDays . '</td>';
        echo '<td>' . $daysAttended . ' out of ' . $workingDays . '</td>';
        echo '<td>' . $daysAbsent . '</td>';
        echo '<td>' . $remarks . '</td>';
        echo '</tr>';
    }

    echo '</tbody></table>';
}
?>
