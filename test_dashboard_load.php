<?php
session_start();
require_once 'functions.php';

// Simulate admin login
$_SESSION['user_id'] = 1;
$_SESSION['is_admin'] = true;
$_SESSION['role'] = 'admin';

echo "Testing dashboard load...\n";

// Include dashboard.php logic without HTML output
ob_start();
include 'dashboard.php';
$content = ob_get_clean();

if (strpos($content, 'Dashboard') !== false) {
    echo "Dashboard loaded successfully.\n";
} else {
    echo "Dashboard failed to load.\n";
    echo "Content: " . substr($content, 0, 500) . "\n";
}
?>
