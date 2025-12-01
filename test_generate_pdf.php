<?php
// Test script for generate_pdf.php
$_GET['type'] = 'department';
$_GET['department_id'] = '1';
$_GET['year'] = '2024';
$_GET['month'] = '11';

include 'generate_pdf.php';
?>
