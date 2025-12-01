<?php
session_start();
require_once 'functions.php';

// Simulate admin login
$_SESSION['user_id'] = 1;
$_SESSION['is_admin'] = true;
$_SESSION['role'] = 'admin';

echo "Testing dashboard access...\n";

// Test if dashboard can load departments
$departments = getDepartments();
echo "Departments loaded: " . count($departments) . "\n";

// Test if dashboard can load employees
$employees = getEmployees();
echo "Employees loaded: " . count($employees) . "\n";

// Test get_summaries action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'get_summaries') {
    $year = (int)($_POST['year'] ?? date('Y'));
    $month = (int)($_POST['month'] ?? date('n'));
    $summaryData = [];
    foreach ($departments as $dept) {
        $employees = array_filter($employees, fn($e) => $e['department_id'] == $dept['id']);
        $totalPossible = 0;
        $totalPresent = 0;
        $totalAbsences = 0;
        $deptPerf = getDepartmentPerformance($dept['id'], $year, $month);
        $totalProductive = array_sum(array_column($deptPerf, 'performance.total_productive_hours'));
        $totalUnproductive = array_sum(array_column($deptPerf, 'performance.total_unproductive_hours'));
        $avgProductive = count($deptPerf) > 0 ? $totalProductive / count($deptPerf) : 0;
        foreach ($employees as $emp) {
            $attendance = getAttendance($emp['id'], $year, $month);
            $workingDays = 0;
            $presentDays = 0;
            foreach ($attendance as $date => $data) {
                $dayOfWeek = date('w', strtotime($date));
                if ($dayOfWeek != 0) { // not Sunday
                    $workingDays++;
                    if (!empty($data['present'])) $presentDays++;
                }
            }
            $totalPossible += $workingDays;
            $totalPresent += $presentDays;
            $totalAbsences += $workingDays - $presentDays;
        }
        $percentAbsent = $totalPossible > 0 ? ($totalAbsences / $totalPossible) * 100 : 0;
        $summaryData[$dept['name']] = [
            'id' => $dept['id'],
            'totalPossible' => $totalPossible,
            'totalPresent' => $totalPresent,
            'totalAbsences' => $totalAbsences,
            'percentAbsent' => $percentAbsent,
            'avgProductive' => $avgProductive,
            'totalProductive' => $totalProductive,
            'totalUnproductive' => $totalUnproductive
        ];
    }
    // Overall
    $totalPossible = array_sum(array_column($summaryData, 'totalPossible'));
    $totalPresent = array_sum(array_column($summaryData, 'totalPresent'));
    $totalAbsences = array_sum(array_column($summaryData, 'totalAbsences'));
    $overallPercent = $totalPossible > 0 ? ($totalAbsences / $totalPossible) * 100 : 0;
    $allDeptPerf = [];
    foreach ($departments as $dept) {
        $deptPerf = getDepartmentPerformance($dept['id'], $year, $month);
        $allDeptPerf = array_merge($allDeptPerf, $deptPerf);
    }
    $companyTotalProductive = array_sum(array_column($allDeptPerf, 'performance.total_productive_hours'));
    $companyTotalUnproductive = array_sum(array_column($allDeptPerf, 'performance.total_unproductive_hours'));
    $companyAvgProductive = count($allDeptPerf) > 0 ? $companyTotalProductive / count($allDeptPerf) : 0;
    $overall = [
        'totalPossible' => $totalPossible,
        'totalPresent' => $totalPresent,
        'totalAbsences' => $totalAbsences,
        'overallPercent' => $overallPercent,
        'companyAvgProductive' => $companyAvgProductive,
        'companyTotalProductive' => $companyTotalProductive,
        'companyTotalUnproductive' => $companyTotalUnproductive,
        'title' => date('F Y', mktime(0, 0, 0, $month, 1, $year))
    ];
    echo json_encode(['summaryData' => $summaryData, 'overall' => $overall]);
    exit;
}

echo "Dashboard access test completed.\n";
?>
