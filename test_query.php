<?php
require_once 'config/database.php';

try {
    $stmt = $pdo->query('SELECT e.id, e.name, d.name as department_name FROM employees e LEFT JOIN departments d ON e.department_id = d.id ORDER BY d.name, e.name LIMIT 1');
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    echo 'Query successful: ' . ($result ? 'Data retrieved' : 'No data') . PHP_EOL;
} catch (Exception $e) {
    echo 'Error: ' . $e->getMessage() . PHP_EOL;
}
?>
