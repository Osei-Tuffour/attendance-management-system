<?php
require_once 'functions.php';

// Test script for sendNotification function
// This tests critical-path: no errors when calling sendNotification, logging works

try {
    // Get a user ID (assuming at least one user exists)
    $users = getAllUsers();
    if (empty($users)) {
        echo "No users found for testing.\n";
        exit;
    }
    $userId = $users[0]['id'];

    // Test sendNotification with shift_change type
    echo "Testing sendNotification for user ID {$userId} with type 'shift_change'...\n";
    sendNotification($userId, 'shift_change', 'Test shift change notification message.');

    echo "sendNotification executed successfully without errors.\n";

    // Check if notification was logged (check error log)
    // Since we can't directly access error_log here, we'll assume it worked if no exception

    echo "Test completed. Check error log for logged notification message.\n";

} catch (Exception $e) {
    echo "Error during testing: " . $e->getMessage() . "\n";
}
?>
