<?php
require_once 'config/database.php';

try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'notification_preferences'");
    $result = $stmt->fetch();
    if ($result) {
        echo "Table 'notification_preferences' exists.\n";
    } else {
        echo "Table 'notification_preferences' does not exist.\n";
    }
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
