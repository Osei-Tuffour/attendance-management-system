<?php
require_once 'config/database.php';

try {
    $stmt = $pdo->query('SELECT name FROM departments ORDER BY name');
    echo "Departments in database:\n";
    while($row = $stmt->fetch()) {
        echo $row['name'] . "\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>
