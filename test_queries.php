<?php
require_once 'config/database.php';

try {
    // Test weekly absentees query
    $weekly_stmt = $pdo->prepare("
        SELECT
            WEEK(a.date, 1) as week_number,
            s.name as shift_name,
            e.name as employee_name,
            COUNT(a.id) as absent_days
        FROM attendance a
        JOIN employees e ON a.employee_id = e.id
        JOIN department_shifts ds ON e.department_id = ds.department_id AND WEEK(a.date, 1) = ds.week_number
        JOIN shifts s ON ds.shift_id = s.id
        WHERE a.present = 0 AND e.department_id = ? AND a.date BETWEEN ? AND ?
        GROUP BY WEEK(a.date, 1), s.id, s.name, e.id, e.name
        ORDER BY week_number, s.name, e.name
    ");
    $weekly_stmt->execute([1, '2023-01-01', '2023-12-31']);
    $weekly_data = $weekly_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Weekly query executed successfully. Rows: " . count($weekly_data) . "\n";

    // Test monthly absentees query
    $monthly_stmt = $pdo->prepare("
        SELECT
            e.name as employee_name,
            COUNT(a.id) as absent_days
        FROM attendance a
        JOIN employees e ON a.employee_id = e.id
        WHERE a.present = 0 AND e.department_id = ? AND a.date BETWEEN ? AND ?
        GROUP BY e.id, e.name
        ORDER BY absent_days DESC, e.name
    ");
    $monthly_stmt->execute([1, '2023-01-01', '2023-12-31']);
    $monthly_data = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Monthly query executed successfully. Rows: " . count($monthly_data) . "\n";

    // Test daily absentees query
    $daily_stmt = $pdo->prepare("
        SELECT
            e.name as employee_name,
            CASE
                WHEN a.present = 0 AND LOWER(a.remark) LIKE '%permission%' THEN 'Permission'
                WHEN a.present = 0 THEN 'Absent'
                ELSE 'Present'
            END as status
        FROM employees e
        LEFT JOIN attendance a ON e.id = a.employee_id AND a.date = ?
        WHERE e.department_id = ?
        ORDER BY e.name
    ");
    $daily_stmt->execute(['2023-10-01', 1]);
    $daily_data = $daily_stmt->fetchAll(PDO::FETCH_ASSOC);
    echo "Daily query executed successfully. Rows: " . count($daily_data) . "\n";

    echo "All queries executed without errors.\n";

} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
