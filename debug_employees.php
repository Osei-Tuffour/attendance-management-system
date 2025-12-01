<?php
require_once 'config/database.php';

$departments = $pdo->query("SELECT * FROM departments")->fetchAll();

foreach ($departments as $dept) {
    echo "Department: " . $dept['name'] . " (ID: " . $dept['id'] . ")<br>";
    $employees = $pdo->prepare("SELECT * FROM employees WHERE department_id = ?");
    $employees->execute([$dept['id']]);
    $emps = $employees->fetchAll();
    echo "Employees: " . count($emps) . "<br>";
    foreach ($emps as $emp) {
        echo "- " . $emp['name'] . "<br>";
    }
    echo "<br>";
}
?>
