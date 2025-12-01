<?php
require_once 'functions.php';

echo "Testing searchEmployees function...\n";

$results = searchEmployees('john');
echo 'Found ' . count($results) . ' employees:' . PHP_EOL;
foreach($results as $emp) {
    echo $emp['name'] . ' (' . $emp['department_name'] . ')' . PHP_EOL;
}

echo "\nTesting with department restriction...\n";
$results2 = searchEmployees('john', 1); // Assuming department ID 1 exists
echo 'Found ' . count($results2) . ' employees in department 1:' . PHP_EOL;
foreach($results2 as $emp) {
    echo $emp['name'] . ' (' . $emp['department_name'] . ')' . PHP_EOL;
}
?>
