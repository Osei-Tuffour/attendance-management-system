<?php
require_once 'functions.php';

echo "Testing Fixed Shifts Implementation\n\n";

// Test 1: Add a new department
echo "Test 1: Adding a new department\n";
try {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO departments (name) VALUES (?)");
    $stmt->execute(['Test Department']);
    $deptId = $pdo->lastInsertId();
    echo "✓ Department added successfully (ID: $deptId)\n\n";
} catch (Exception $e) {
    echo "✗ Failed to add department: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 2: Set fixed shift for department
echo "Test 2: Setting fixed shift for department\n";
try {
    $shifts = getShifts();
    if (empty($shifts)) {
        echo "✗ No shifts available for testing\n\n";
        exit(1);
    }
    $shiftId = $shifts[0]['id']; // Use first available shift

    $stmt = $pdo->prepare("UPDATE departments SET is_fixed_shift = 1, fixed_shift_id = ? WHERE id = ?");
    $stmt->execute([$shiftId, $deptId]);
    echo "✓ Fixed shift set successfully\n\n";
} catch (Exception $e) {
    echo "✗ Failed to set fixed shift: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 3: Verify getDepartments includes fixed shift info
echo "Test 3: Verifying getDepartments includes fixed shift info\n";
$departments = getDepartments();
$testDept = null;
foreach ($departments as $dept) {
    if ($dept['id'] == $deptId) {
        $testDept = $dept;
        break;
    }
}
if ($testDept && $testDept['is_fixed_shift'] && $testDept['fixed_shift_name']) {
    echo "✓ getDepartments correctly includes fixed shift info\n";
    echo "  - Department: " . $testDept['name'] . "\n";
    echo "  - Fixed Shift: " . $testDept['fixed_shift_name'] . " (" . $testDept['fixed_start_time'] . " - " . $testDept['fixed_end_time'] . ")\n\n";
} else {
    echo "✗ getDepartments does not include fixed shift info correctly\n\n";
}

// Test 4: Add employee to test department
echo "Test 4: Adding employee to test department\n";
try {
    $employeeId = addEmployee('Test Employee', $deptId);
    if ($employeeId) {
        echo "✓ Employee added successfully (ID: $employeeId)\n\n";
    } else {
        echo "✗ Failed to add employee\n\n";
        exit(1);
    }
} catch (Exception $e) {
    echo "✗ Failed to add employee: " . $e->getMessage() . "\n\n";
    exit(1);
}

// Test 5: Verify getEmployeeShift returns fixed shift
echo "Test 5: Verifying getEmployeeShift returns fixed shift\n";
$employeeShift = getEmployeeShift($employeeId, date('Y-m-d'));
if ($employeeShift && $employeeShift['id'] == $shiftId) {
    echo "✓ getEmployeeShift correctly returns fixed shift\n";
    echo "  - Shift: " . $employeeShift['name'] . " (" . $employeeShift['start_time'] . " - " . $employeeShift['end_time'] . ")\n\n";
} else {
    echo "✗ getEmployeeShift does not return fixed shift correctly\n\n";
}

// Test 6: Test check-in with fixed shift
echo "Test 6: Testing check-in with fixed shift\n";
$checkInResult = checkInEmployee($employeeId, date('Y-m-d'), $employeeShift['start_time']);
if ($checkInResult['success']) {
    echo "✓ Check-in successful: " . $checkInResult['message'] . "\n\n";
} else {
    echo "✗ Check-in failed: " . $checkInResult['message'] . "\n\n";
}

// Test 7: Remove fixed shift
echo "Test 7: Removing fixed shift\n";
try {
    $stmt = $pdo->prepare("UPDATE departments SET is_fixed_shift = 0, fixed_shift_id = NULL WHERE id = ?");
    $stmt->execute([$deptId]);
    echo "✓ Fixed shift removed successfully\n\n";
} catch (Exception $e) {
    echo "✗ Failed to remove fixed shift: " . $e->getMessage() . "\n\n";
}

// Test 8: Verify rotation affects department after removing fixed shift
echo "Test 8: Verifying rotation affects department after removing fixed shift\n";
$departments = getDepartments();
$testDept = null;
foreach ($departments as $dept) {
    if ($dept['id'] == $deptId) {
        $testDept = $dept;
        break;
    }
}
if ($testDept && !$testDept['is_fixed_shift']) {
    echo "✓ Department no longer has fixed shift\n\n";
} else {
    echo "✗ Department still has fixed shift after removal\n\n";
}

// Test 9: Verify shift rotation works for non-fixed departments
echo "Test 9: Testing shift rotation for non-fixed departments\n";
$rotationResult = rotateDepartmentShifts();
if ($rotationResult) {
    echo "✓ Shift rotation completed successfully\n\n";
} else {
    echo "✗ Shift rotation failed\n\n";
}

// Cleanup: Remove test data
echo "Cleanup: Removing test data\n";
try {
    $stmt = $pdo->prepare("DELETE FROM attendance WHERE employee_id = ?");
    $stmt->execute([$employeeId]);

    $stmt = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt->execute([$employeeId]);

    $stmt = $pdo->prepare("DELETE FROM departments WHERE id = ?");
    $stmt->execute([$deptId]);

    echo "✓ Test data cleaned up successfully\n\n";
} catch (Exception $e) {
    echo "✗ Failed to clean up test data: " . $e->getMessage() . "\n\n";
}

echo "All tests completed!\n";
?>
