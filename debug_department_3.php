<?php
require_once 'config/database.php';
require_once 'functions.php';

// Debug department 3 employees
$departmentId = 3; // Packaging 3

echo "Debugging Department ID $departmentId\n\n";

$departments = getDepartments();
$dept = null;
foreach ($departments as $d) {
    if ($d['id'] == $departmentId) {
        $dept = $d;
        break;
    }
}

if (!$dept) {
    echo "Department not found\n";
    exit;
}

echo "Department: " . $dept['name'] . "\n";

$employees = getEmployeesByDepartment($departmentId);
echo "Number of employees: " . count($employees) . "\n";

if (!empty($employees)) {
    foreach ($employees as $emp) {
        echo "- " . $emp['name'] . "\n";
    }
} else {
    echo "No employees found in this department.\n";
}

echo "\nDebug completed.\n";
?>
