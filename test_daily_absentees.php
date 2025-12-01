<?php
// Test script to verify the daily_absentees SQL query logic
require_once 'config/database.php';
require_once 'functions.php';

// Test parameters - simulate what would be passed to generate_pdf.php
$departmentId = 1; // Example department ID
$date = '2024-01-15'; // Example date

echo "Testing Daily Absentees Query Logic\n";
echo "===================================\n";
echo "Department ID: $departmentId\n";
echo "Date: $date\n";
echo "Department Name: " . getDepartmentById($departmentId)['name'] . "\n\n";

// The modified SQL query from generate_pdf.php
$sql = "
    SELECT
        e.name as employee_name,
        CASE
            WHEN a.present = 0 AND LOWER(a.remark) LIKE '%permission%' THEN 'Permission'
            WHEN a.present = 0 THEN 'Absent'
            ELSE 'Absent'
        END as status
    FROM employees e
    LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
    WHERE e.department_id = ? AND (a.present = 0 OR a.present IS NULL)
    ORDER BY e.name
";

echo "SQL Query:\n$sql\n\n";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$date, $departmentId]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo "Query executed successfully!\n";
    echo "Number of absent employees found: " . count($results) . "\n\n";

    if (!empty($results)) {
        echo "Absent Employees:\n";
        echo "-----------------\n";
        foreach ($results as $employee) {
            echo "- " . htmlspecialchars($employee['employee_name']) . " (" . $employee['status'] . ")\n";
        }
    } else {
        echo "No absentees found for this date and department.\n";
    }

    echo "\nTest completed successfully!\n";

} catch (PDOException $e) {
    echo "Error executing query: " . $e->getMessage() . "\n";
}
?>
