<?php
session_start();
require_once 'functions.php';

// Get current department and selected date (needed for POST requests too)
$currentDepartmentId = isset($_GET['department']) ? (int)$_GET['department'] : 1;
$selectedDate = isset($_GET['selected_date']) ? $_GET['selected_date'] : date('Y-m-d');
$selectedYear = date('Y', strtotime($selectedDate));
$selectedMonth = date('n', strtotime($selectedDate));

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Handle check-in/check-out toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');

    $action = $_POST['action'];
    $employeeId = (int)($_POST['employee_id'] ?? 0);
    $date = $_POST['date'] ?? '';

    if ($action === 'toggle_check_in' && $employeeId && $date) {
        $attendance = getAttendance($employeeId, date('Y', strtotime($date)), date('n', strtotime($date)));
        $existing = $attendance[$date] ?? [];

        if (empty($existing['check_in'])) {
            // Check in
            $time = date('H:i:s');
            $result = checkInEmployee($employeeId, $date, $time);
            if ($result['success']) {
                echo json_encode(['success' => true, 'action' => 'checked_in', 'time' => $time, 'message' => $result['message'], 'late_minutes' => $result['late_minutes'] ?? 0]);
            } else {
                echo json_encode(['success' => false, 'message' => $result['message']]);
            }
        } else {
            // Clear check in
            $conn = getDBConnection();
            $stmt = $conn->prepare("UPDATE attendance SET check_in = NULL, late_minutes = NULL, remark = NULL WHERE employee_id = ? AND date = ?");
            $stmt->execute([$employeeId, $date]);
            echo json_encode(['success' => true, 'action' => 'cleared', 'time' => '']);
        }
        exit;
    }

    if ($action === 'toggle_check_out' && $employeeId && $date) {
        $attendance = getAttendance($employeeId, date('Y', strtotime($date)), date('n', strtotime($date)));
        $existing = $attendance[$date] ?? [];

        if (empty($existing['check_out'])) {
            // Check out
            $time = date('H:i:s');
            $result = checkOutEmployee($employeeId, $date, $time);
            if (is_array($result) && isset($result['success']) && !$result['success']) {
                echo json_encode(['success' => false, 'message' => $result['message']]);
            } else {
                echo json_encode(['success' => true, 'action' => 'checked_out', 'time' => $time]);
            }
        } else {
            // Clear check out
            $conn = getDBConnection();
            $stmt = $conn->prepare("UPDATE attendance SET check_out = NULL WHERE employee_id = ? AND date = ?");
            $stmt->execute([$employeeId, $date]);
            echo json_encode(['success' => true, 'action' => 'cleared', 'time' => '']);
        }
        exit;
    }
}

$companyName = "Lawson Limited Company";

// Handle POST requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        switch ($action) {
            case 'add_employee':
                $name = trim($_POST['name'] ?? '');
                $departmentId = (int)($_POST['department_id'] ?? 0);
                if ($name && $departmentId) {
                    $result = addEmployee($name, $departmentId);
                    echo json_encode(['success' => $result !== false, 'id' => $result]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid data']);
                }
                exit;

            case 'remove_employee':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                if ($employeeId) {
                    $result = removeEmployee($employeeId);
                    echo json_encode(['success' => $result]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid employee ID']);
                }
                exit;

            case 'check_in':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                $date = $_POST['date'] ?? '';
                $time = $_POST['time'] ?? '';
                if ($employeeId && $date && $time) {
                    checkInEmployee($employeeId, $date, $time);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid data']);
                }
                exit;

            case 'check_out':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                $date = $_POST['date'] ?? '';
                $time = $_POST['time'] ?? '';
                if ($employeeId && $date && $time) {
                    checkOutEmployee($employeeId, $date, $time);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid data']);
                }
                exit;

            case 'save_attendance':
                $attendanceData = json_decode($_POST['attendance_data'] ?? '[]', true);
                foreach ($attendanceData as $record) {
                    saveAttendance($record['employee_id'], $record['date'], $record['data']);
                }
                echo json_encode(['success' => true]);
                exit;

            case 'get_raw_times':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                $year = (int)($_POST['year'] ?? date('Y'));
                $month = (int)($_POST['month'] ?? date('n'));
                if ($employeeId) {
                    $attendance = getAttendance($employeeId, $year, $month);
                    $employee = getEmployeeById($employeeId);
                    echo json_encode([
                        'success' => true,
                        'employee' => $employee,
                        'attendance' => $attendance,
                        'year' => $year,
                        'month' => $month
                    ]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid employee ID']);
                }
                exit;

            case 'search_employees':
                $name = trim($_POST['name'] ?? '');
                if ($name) {
                    // For admin, search across all departments; for users, restrict to their department
                    $departmentId = ($_SESSION['role'] === 'admin') ? null : $_SESSION['department_id'];
                    $employees = searchEmployees($name, $departmentId);
                    // Include attendance data for each employee
                    foreach ($employees as &$employee) {
                        $employee['attendance'] = getAttendance($employee['id'], $selectedYear, $selectedMonth);
                    }
                    echo json_encode(['success' => true, 'employees' => $employees]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Search term required']);
                }
                exit;

            case 'clear_month':
                $year = (int)($_POST['year'] ?? date('Y'));
                $month = (int)($_POST['month'] ?? date('n'));
                if ($year && $month) {
                    $result = clearAttendanceForMonth($year, $month);
                    echo json_encode(['success' => true, 'message' => 'Attendance data cleared for the month']);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid year or month']);
                }
                exit;

            case 'clear_attendance':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                $date = $_POST['date'] ?? '';
                if ($employeeId && $date) {
                    $conn = getDBConnection();
                    $stmt = $conn->prepare("UPDATE attendance SET check_in = NULL, check_out = NULL, present = 0, late_minutes = NULL, remark = NULL WHERE employee_id = ? AND date = ?");
                    $stmt->execute([$employeeId, $date]);
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid data']);
                }
                exit;

            case 'update_permission':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                $date = $_POST['date'] ?? '';
                $remark = $_POST['remark'] ?? null;
                if ($employeeId && $date) {
                    $conn = getDBConnection();
                    if ($remark === 'Permission') {
                        $stmt = $conn->prepare("INSERT INTO attendance (employee_id, date, present, remark) VALUES (?, ?, 1, ?) ON DUPLICATE KEY UPDATE present = VALUES(present), remark = VALUES(remark)");
                        $stmt->execute([$employeeId, $date, $remark]);
                    } else {
                        $stmt = $conn->prepare("UPDATE attendance SET remark = ? WHERE employee_id = ? AND date = ?");
                        $stmt->execute([$remark, $employeeId, $date]);
                    }
                    echo json_encode(['success' => true]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid data']);
                }
                exit;
        }
    }
}

// For regular users, restrict to their department
if ($_SESSION['role'] !== 'admin' && $_SESSION['department_id']) {
    $currentDepartmentId = $_SESSION['department_id'];
}

$departments = getDepartments();
$currentDepartment = getDepartmentById($currentDepartmentId);
$employees = getEmployeesByDepartment($currentDepartmentId);
$daysInMonth = getDaysInMonth($selectedYear, $selectedMonth);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Attendance Tracker</title>
  <link rel="stylesheet" href="assets/attan.css" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
  <style>
    /* Raw times modal */
    #rawTimesModal {
      position: fixed;left:0;right:0;top:0;bottom:0;background:rgba(0,0,0,0.45);display:none;align-items:center;justify-content:center;z-index:9999;
    }
    #rawTimesModal .panel {background:#fff;border-radius:8px;max-width:720px;width:94%;padding:16px;box-shadow:0 8px 30px rgba(0,0,0,0.2);}
    #rawTimesModal .panel header{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
    #rawTimesModal .panel .body{max-height:60vh;overflow:auto;font-size:13px}
    #rawTimesModal .close{background:#e53e3e;color:#fff;border:none;border-radius:6px;padding:6px 10px;cursor:pointer}
  </style>
</head>
<body>
  <header>
    <h1><?php echo escapeHtml($companyName); ?></h1>
    <h3>Attendance Tracker</h3>
    <nav style="margin-top: 15px;">
      <a href="index.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Attendance Tracker</a>
      <?php if ($_SESSION['role'] === 'admin'): ?>
        <a href="dashboard.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Dashboard</a>
        <a href="shift_management.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Shift Management</a>
        <a href="reports.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Reports</a>
      <?php endif; ?>
      <a href="logout.php" style="text-decoration: none; color: #dc3545;">Logout</a>
    </nav>
  </header>

  <!-- Toolbar -->
  <div class="toolbar">
    <div class="toolbar-item">
      <label for="departmentSelect">Department:</label>
      <select id="departmentSelect" <?php echo $_SESSION['role'] !== 'admin' ? 'disabled' : ''; ?>>
        <?php foreach ($departments as $dept): ?>
          <option value="<?php echo $dept['id']; ?>" <?php echo $dept['id'] == $currentDepartmentId ? 'selected' : ''; ?>>
            <?php echo escapeHtml($dept['name']); ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="toolbar-item">
      <label for="monthSelect">Month:</label>
      <select id="monthSelect">
        <?php for ($m = 1; $m <= 12; $m++): ?>
          <option value="<?php echo $m; ?>" <?php echo $m == $selectedMonth ? 'selected' : ''; ?>>
            <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
          </option>
        <?php endfor; ?>
      </select>
    </div>

    <div class="toolbar-item">
      <label for="dateSelect">Date:</label>
      <select id="dateSelect">
        <?php for ($d = 1; $d <= $daysInMonth; $d++): ?>
          <option value="<?php echo $d; ?>" <?php echo $d == date('j', strtotime($selectedDate)) ? 'selected' : ''; ?>>
            <?php echo $d; ?>
          </option>
        <?php endfor; ?>
      </select>
    </div>

    <div class="toolbar-item">
      <input type="text" id="filterInput" placeholder="🔍 Search employee..." style="padding: 8px; border: 1px solid #ccc; border-radius: 4px; width: 200px;">
    </div>

    <div class="toolbar-item">
      <?php if ($_SESSION['role'] === 'admin'): ?>
        <button id="viewDashboard" onclick="window.open('dashboard.php', '_blank')" style="padding: 8px 16px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
          📊 View Dashboard
        </button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Attendance Section -->
  <div class="attendance-section">
    <h2>Employee Attendance - <?php echo date('l, F j, Y', strtotime($selectedDate)); ?></h2>

    <div class="attendance-controls">
      <input type="text" id="employeeInput" placeholder="Enter employee name">
      <button id="addEmployee" class="btn btn-success">Add Employee</button>
      <button id="removeEmployee" class="btn btn-danger">Remove Employee</button>
    </div>

    <div class="attendance-table">
      <table id="attendanceTable">
        <thead>
          <tr>
            <th>Employee</th>
            <th>Present</th>
            <th>Time In</th>
            <th>Time Out</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php
          foreach ($employees as $employee):
            $attendance = getAttendance($employee['id'], $selectedYear, $selectedMonth);
            $dayData = $attendance[$selectedDate] ?? [];
            $checked = !empty($dayData['present']) ? 'checked' : '';
            $timeIn = $dayData['check_in'] ?? '';
            $timeOut = $dayData['check_out'] ?? '';
          ?>
            <tr>
              <td><?php echo escapeHtml($employee['name']); ?></td>
              <td><input type="checkbox" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>" <?php echo $checked; ?>></td>
              <td>
                <input type="text" class="time-input" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>" value="<?php echo escapeAttr($timeIn); ?>" readonly>
                <button class="btn btn-primary btn-sm time-btn" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>">Check-In</button>
              </td>
              <td>
                <input type="text" class="time-out-input" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>" value="<?php echo escapeAttr($timeOut); ?>" readonly>
                <button class="btn btn-success btn-sm checkout-btn" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>">Check-Out</button>
              </td>
              <td>
                <button class="btn <?php echo (($dayData['remark'] ?? null) === 'Permission') ? 'btn-warning' : 'btn-secondary'; ?> btn-sm permission-btn" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>">
                  <?php echo (($dayData['remark'] ?? null) === 'Permission') ? 'Permission ✓' : 'Permission'; ?>
                </button>
                <button class="btn btn-secondary btn-sm clear-btn" data-employee-id="<?php echo $employee['id']; ?>" data-date="<?php echo $selectedDate; ?>">Clear</button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="action-buttons">
      <button id="resetAttendance" class="btn btn-danger">🧹 Start New Month</button>
    </div>
  </div>

  <script src="assets/attan.js"></script>
  <script>
    // Update JavaScript to work with PHP backend
    const currentDepartmentId = <?php echo $currentDepartmentId; ?>;
    const currentYear = <?php echo $selectedYear; ?>;
    const currentMonth = <?php echo $selectedMonth; ?>;
    const currentDate = '<?php echo $selectedDate; ?>';
    const today = '<?php echo date('Y-m-d'); ?>';
    const isAdmin = <?php echo $_SESSION['role'] === 'admin' ? 'true' : 'false'; ?>;
  </script>

  <!-- Raw times modal (populated by attan.js) -->
  <div id="rawTimesModal" role="dialog" aria-hidden="true">
    <div class="panel">
      <header>
        <div id="rawTimesTitle"><strong>Raw Times</strong></div>
        <div><button class="close" id="rawTimesClose">Close</button></div>
      </header>
      <div class="body" id="rawTimesBody"></div>
    </div>
  </div>
</body>
</html>
