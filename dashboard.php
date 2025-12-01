<?php
session_start();
require_once 'functions.php';

// Check if user is logged in and is admin
if (!isset($_SESSION['user_id']) || !isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: index.php');
    exit();
}

$companyName = "Lawson Limited Company";

// Get current month/year or use defaults
$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$currentMonth = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

// Departments and summaries will be loaded via AJAX
$departments = getDepartments();

// Handle POST requests for raw times
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');

    if (isset($_POST['action'])) {
        $action = $_POST['action'];

        switch ($action) {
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
            case 'delete_user':
                $userId = (int)($_POST['user_id'] ?? 0);
                if ($userId && $userId !== $_SESSION['user_id']) { // Prevent self-deletion
                    $success = deleteUser($userId);
                    echo json_encode([
                        'success' => $success,
                        'message' => $success ? 'User deleted successfully' : 'Failed to delete user'
                    ]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid user ID or cannot delete yourself']);
                }
                exit;
            case 'submit_time_off':
                $employeeId = (int)($_POST['employee_id'] ?? 0);
                $type = $_POST['type'] ?? '';
                $startDate = $_POST['start_date'] ?? '';
                $endDate = $_POST['end_date'] ?? '';
                $reason = $_POST['reason'] ?? null;

                if (!$employeeId) {
                    echo json_encode(['success' => false, 'error' => 'Please select an employee']);
                    exit;
                }

                $result = submitTimeOffRequest($employeeId, $type, $startDate, $endDate, $reason);
                echo json_encode($result);
                exit;
            case 'approve_request':
                $requestId = (int)($_POST['request_id'] ?? 0);
                $result = approveTimeOffRequest($requestId, $_SESSION['user_id'], 'approved');
                echo json_encode($result);
                exit;
            case 'reject_request':
                $requestId = (int)($_POST['request_id'] ?? 0);
                $reason = $_POST['reason'] ?? null;
                $result = approveTimeOffRequest($requestId, $_SESSION['user_id'], 'rejected', $reason);
                echo json_encode($result);
                exit;
            case 'get_summaries':
                $year = (int)($_POST['year'] ?? $currentYear);
                $month = (int)($_POST['month'] ?? $currentMonth);
                $summaryData = [];
                foreach ($departments as $dept) {
                    $employees = array_filter(getEmployees(), fn($e) => $e['department_id'] == $dept['id']);
                    $totalPossible = 0;
                    $totalPresent = 0;
                    $totalAbsences = 0;
                    $deptPerf = getDepartmentPerformance($dept['id'], $year, $month);
                    $totalProductive = array_sum(array_column($deptPerf, 'performance.total_productive_hours'));
                    $totalUnproductive = array_sum(array_column($deptPerf, 'performance.total_unproductive_hours'));
                    $avgProductive = count($deptPerf) > 0 ? $totalProductive / count($deptPerf) : 0;
                    foreach ($employees as $emp) {
                        $attendance = getAttendance($emp['id'], $year, $month);
                        $workingDays = 0;
                        $presentDays = 0;
                        foreach ($attendance as $date => $data) {
                            $dayOfWeek = date('w', strtotime($date));
                            if ($dayOfWeek != 0) { // not Sunday
                                $workingDays++;
                                if (!empty($data['present'])) $presentDays++;
                            }
                        }
                        $totalPossible += $workingDays;
                        $totalPresent += $presentDays;
                        $totalAbsences += $workingDays - $presentDays;
                    }
                    $percentAbsent = $totalPossible > 0 ? ($totalAbsences / $totalPossible) * 100 : 0;
                    $summaryData[$dept['name']] = [
                        'id' => $dept['id'],
                        'totalPossible' => $totalPossible,
                        'totalPresent' => $totalPresent,
                        'totalAbsences' => $totalAbsences,
                        'percentAbsent' => $percentAbsent,
                        'avgProductive' => $avgProductive,
                        'totalProductive' => $totalProductive,
                        'totalUnproductive' => $totalUnproductive
                    ];
                }
                // Overall
                $totalPossible = array_sum(array_column($summaryData, 'totalPossible'));
                $totalPresent = array_sum(array_column($summaryData, 'totalPresent'));
                $totalAbsences = array_sum(array_column($summaryData, 'totalAbsences'));
                $overallPercent = $totalPossible > 0 ? ($totalAbsences / $totalPossible) * 100 : 0;
                $allDeptPerf = [];
                foreach ($departments as $dept) {
                    $deptPerf = getDepartmentPerformance($dept['id'], $year, $month);
                    $allDeptPerf = array_merge($allDeptPerf, $deptPerf);
                }
                $companyTotalProductive = array_sum(array_column($allDeptPerf, 'performance.total_productive_hours'));
                $companyTotalUnproductive = array_sum(array_column($allDeptPerf, 'performance.total_unproductive_hours'));
                $companyAvgProductive = count($allDeptPerf) > 0 ? $companyTotalProductive / count($allDeptPerf) : 0;
                $overall = [
                    'totalPossible' => $totalPossible,
                    'totalPresent' => $totalPresent,
                    'totalAbsences' => $totalAbsences,
                    'overallPercent' => $overallPercent,
                    'companyAvgProductive' => $companyAvgProductive,
                    'companyTotalProductive' => $companyTotalProductive,
                    'companyTotalUnproductive' => $companyTotalUnproductive,
                    'title' => date('F Y', mktime(0, 0, 0, $month, 1, $year))
                ];
                echo json_encode(['summaryData' => $summaryData, 'overall' => $overall]);
                exit;
            case 'get_absentees':
                $departmentId = (int)($_POST['department_id'] ?? 0);
                $year = (int)($_POST['year'] ?? date('Y'));
                $month = (int)($_POST['month'] ?? date('n'));
                if ($departmentId) {
                    $stmt = $pdo->prepare("
                        SELECT e.name as employee_name, COUNT(a.id) as absent_days
                        FROM employees e
                        LEFT JOIN attendance a ON e.id = a.employee_id AND a.present = 0 AND DATE_FORMAT(a.date, '%Y-%m') = ?
                        WHERE e.department_id = ?
                        GROUP BY e.id, e.name
                        HAVING absent_days > 0
                        ORDER BY absent_days DESC
                    ");
                    $stmt->execute([sprintf('%04d-%02d', $year, $month), $departmentId]);
                    $absentees = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    echo json_encode(['success' => true, 'absentees' => $absentees]);
                } else {
                    echo json_encode(['success' => false, 'error' => 'Invalid department ID']);
                }
                exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?php echo escapeHtml($companyName); ?> | Attendance Dashboard</title>
  <link rel="stylesheet" href="assets/attan.css" />
  <style>
    .dashboard-container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 20px;
    }
    .dashboard-header {
      text-align: center;
      margin-bottom: 30px;
    }
    .month-selector {
      display: flex;
      justify-content: center;
      align-items: center;
      gap: 10px;
      margin-bottom: 20px;
      flex-wrap: wrap;
    }
    .summary-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 20px;
      margin-bottom: 30px;
    }
    .department-card {
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      background: #fff;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      cursor: pointer;
      transition: background-color 0.3s ease;
    }
    .department-card:hover {
      background-color: #f8f9fa;
    }
    .absentees-list {
      margin-top: 15px;
      padding: 10px;
      background: #f9f9f9;
      border: 1px solid #eee;
      border-radius: 6px;
      display: none;
    }
    .absentees-list h4 {
      margin: 0 0 10px 0;
      color: #333;
      font-size: 1em;
    }
    .absentees-list table {
      width: 100%;
      border-collapse: collapse;
      font-size: 12px;
    }
    .absentees-list th, .absentees-list td {
      padding: 6px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    .absentees-list th {
      background: #f0f0f0;
      font-weight: bold;
    }
    .department-name {
      font-size: 1.2em;
      font-weight: bold;
      margin-bottom: 15px;
      color: #2e8b57;
    }
    .metric {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
    }
    .metric-label {
      font-weight: 500;
    }
    .metric-value {
      font-weight: bold;
    }
    .absenteeism-bar {
      margin-top: 15px;
    }
    .bar-container {
      background: #eee;
      border-radius: 10px;
      height: 20px;
      overflow: hidden;
      position: relative;
      border: 1px solid #ddd;
    }
    .bar-fill {
      height: 100%;
      background: linear-gradient(90deg, #e74c3c, #ff7b6b);
      transition: width 0.3s ease;
    }
    .bar-text {
      position: absolute;
      top: 0;
      left: 0;
      right: 0;
      text-align: center;
      line-height: 20px;
      font-size: 12px;
      color: #fff;
      font-weight: bold;
    }
    .overall-summary {
      background: #f8f9fa;
      border: 1px solid #dee2e6;
      border-radius: 8px;
      padding: 20px;
      margin-top: 30px;
    }
    .overall-title {
      font-size: 1.3em;
      font-weight: bold;
      margin-bottom: 20px;
      text-align: center;
    }
    .back-link {
      display: inline-block;
      margin-bottom: 20px;
      padding: 10px 15px;
      background: #0069d9;
      color: #fff;
      text-decoration: none;
      border-radius: 6px;
    }
    .back-link:hover {
      background: #0056b3;
    }
    .pdf-link {
      display: inline-block;
      margin-left: 10px;
      padding: 10px 15px;
      background: #28a745;
      color: #fff;
      text-decoration: none;
      border-radius: 6px;
    }
    .pdf-link:hover {
      background: #218838;
    }

/* ====== RESPONSIVE DESIGN ====== */

/* Mobile: <768px */
@media (max-width: 767px) {
  .dashboard-container {
    max-width: 100%;
    padding: 10px;
  }

  .month-selector {
    flex-direction: column;
    gap: 10px;
  }

  .month-selector label {
    margin-bottom: 5px;
  }

  .month-selector input, .month-selector button, .month-selector a {
    width: 100%;
    padding: 12px;
    font-size: 16px; /* Prevent zoom on iOS */
  }

  .summary-grid {
    grid-template-columns: 1fr;
    gap: 15px;
  }

  .department-card {
    padding: 15px;
  }

  .department-name {
    font-size: 1.1em;
  }

  .metric {
    flex-direction: column;
    align-items: flex-start;
    gap: 5px;
  }

  .metric-label {
    font-weight: bold;
  }

  .absenteeism-bar {
    margin-top: 10px;
  }

  .overall-summary {
    padding: 15px;
  }

  .overall-title {
    font-size: 1.2em;
  }

  .back-link, .pdf-link {
    width: 100%;
    text-align: center;
    margin-bottom: 10px;
  }

  .users-section, .employee-performance-section {
    padding: 15px;
  }

  .users-table-container, .performance-table-container {
    overflow-x: auto;
  }

  .users-table, .performance-table {
    font-size: 12px;
  }

  .users-table th, .users-table td, .performance-table th, .performance-table td {
    padding: 8px;
  }

    .delete-user-btn, .raw-times-btn {
      padding: 6px 10px;
      font-size: 12px;
    }

    .time-off-section {
      margin-bottom: 30px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .time-off-section h3 {
      margin-top: 0;
      color: #333;
      font-size: 1.2em;
    }

    .time-off-section form {
      display: flex;
      flex-direction: column;
      gap: 10px;
    }

    .time-off-section label {
      font-weight: bold;
    }

    .time-off-section input, .time-off-section select, .time-off-section textarea {
      padding: 8px;
      border: 1px solid #ddd;
      border-radius: 4px;
    }

    .time-off-section textarea {
      resize: vertical;
    }

    .time-off-section button {
      padding: 10px;
      background: #28a745;
      color: #fff;
      border: none;
      border-radius: 4px;
      cursor: pointer;
    }

    .time-off-section button:hover {
      background: #218838;
    }

    .leave-balances-section {
      margin-bottom: 30px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .leave-balances-section h3 {
      margin-top: 0;
      color: #333;
      font-size: 1.2em;
    }

    .balances {
      display: flex;
      gap: 20px;
    }

    .balance-item {
      display: flex;
      flex-direction: column;
    }

    .balance-label {
      font-weight: bold;
    }

    .balance-value {
      font-size: 1.1em;
      color: #2e8b57;
    }

    /* Mobile responsive for balances */
    @media (max-width: 767px) {
      .balances {
        flex-direction: column;
        gap: 10px;
      }
    }
}

/* Tablet: 768px - 1023px */
@media (min-width: 768px) and (max-width: 1023px) {
  .dashboard-container {
    max-width: 95%;
    padding: 15px;
  }

  .summary-grid {
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 15px;
  }

  .month-selector {
    gap: 10px;
  }

  .month-selector input, .month-selector button, .month-selector a {
    flex: 1;
    min-width: 150px;
  }

  .users-section, .employee-performance-section {
    padding: 18px;
  }

  .users-table, .performance-table {
    font-size: 14px;
  }
}

/* Desktop: >1024px - No changes needed, default styles apply */

    .users-section {
      margin-bottom: 30px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .users-section h3 {
      margin-top: 0;
      color: #333;
      font-size: 1.2em;
    }

    .users-table-container {
      overflow-x: auto;
    }

    .users-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }

    .users-table th, .users-table td {
      padding: 10px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }

    .users-table th {
      background: #f8f9fa;
      font-weight: 600;
      color: #333;
    }

    .users-table tr:hover {
      background: #f8f9fa;
    }

    .employee-performance-section {
      margin-bottom: 30px;
      background: #fff;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }

    .employee-performance-section h3 {
      margin-top: 0;
      color: #333;
      font-size: 1.2em;
    }

    .performance-table-container {
      overflow-x: auto;
    }

    .performance-table {
      width: 100%;
      border-collapse: collapse;
      margin-top: 15px;
    }

    .performance-table th, .performance-table td {
      padding: 8px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }

    .performance-table th {
      background: #f8f9fa;
      font-weight: 600;
      color: #333;
    }

    .performance-table tr:hover {
      background: #f8f9fa;
    }

    .raw-times-link {
      color: #0069d9;
      text-decoration: none;
      font-size: 12px;
    }

    .raw-times-link:hover {
      text-decoration: underline;
    }

    /* Raw times modal */
    #rawTimesModal {
      position: fixed;left:0;right:0;top:0;bottom:0;background:rgba(0,0,0,0.5);display:none;align-items:center;justify-content:center;z-index:9999;
    }
    #rawTimesModal .panel {
      width: 90%;
      max-width: 800px;
      max-height: 80vh;
      background: #fff;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 4px 6px rgba(0,0,0,0.1);
      overflow: hidden;
    }
    #rawTimesModal .panel header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px}
    #rawTimesModal .panel header #rawTimesTitle{flex:1;min-width:0;max-width:calc(50% - 50px);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    #rawTimesModal .panel .body{max-height:60vh;overflow:auto;font-size:13px}
    #rawTimesModal .close{background:#e53e3e;color:#fff;border:none;border-radius:6px;padding:6px 10px;cursor:pointer}
    #rawTimesModal .download-pdf-btn{background:#28a745;color:#fff;border:none;border-radius:6px;padding:6px 10px;cursor:pointer;margin-right:5px}

    /* Responsive styles for raw times modal */
    @media (max-width: 767px) {
      #rawTimesModal .panel {
        width: 98%;
        padding: 10px;
        max-height: 90vh;
      }
      #rawTimesModal .panel header {
        flex-direction: column;
        align-items: flex-start;
        gap: 3px;
        margin-bottom: 15px;
      }
      #rawTimesModal .panel header #rawTimesTitle {
        font-size: 12px;
        width: 100%;
        max-width: none;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        line-height: 1.1;
      }
      #rawTimesModal .panel .body {
        max-height: 70vh;
        font-size: 11px;
        padding: 8px;
      }
      #rawTimesModal .panel .body table {
        font-size: 11px;
      }
      #rawTimesModal .panel .body table th, #rawTimesModal .panel .body table td {
        padding: 3px;
      }
      #rawTimesModal .close {
        align-self: center;
        padding: 6px 10px;
        font-size: 12px;
        margin-top: 5px;
      }
    }
  </style>
</head>
<body>
  <header>
    <h1><?php echo escapeHtml($companyName); ?></h1>
    <h3>Attendance Dashboard</h3>
    <nav style="margin-top: 15px;">
      <a href="dashboard.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Dashboard</a>
      <a href="shift_management.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Shift Management</a>

      <a href="reports.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Reports</a>
      <a href="absence_report.php" style="margin-right: 15px; text-decoration: none; color: #007bff;">Absence Report</a>
      <a href="logout.php" style="text-decoration: none; color: #dc3545;">Logout</a>
    </nav>
  </header>

  <div class="dashboard-container">
    <a href="index.php" class="back-link">← Back to Attendance Tracker</a>

    <?php if (isset($_SESSION['message'])): ?>
      <div class="alert success">
        <?php echo $_SESSION['message']; unset($_SESSION['message']); ?>
      </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
      <div class="alert error">
        <?php echo $_SESSION['error']; unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <div class="month-selector">
      <label for="month">Select Month:</label>
      <input type="month" id="month" value="<?php echo sprintf('%04d-%02d', $currentYear, $currentMonth); ?>" required>
      <button id="loadMonth">Load</button>
    </div>

    <!-- Users List Section -->
    <div class="users-section">
      <?php
      $usersPage = isset($_GET['users_page']) ? (int)$_GET['users_page'] : 1;
      $usersPerPage = 10;
      $totalUsers = getTotalUsers();
      $totalUsersPages = ceil($totalUsers / $usersPerPage);
      $users = getUsersPaginated($usersPage, $usersPerPage);
      ?>
      <h3>Registered Users (<?php echo $totalUsers; ?>)</h3>
      <div class="search-container" style="margin-bottom: 15px;">
        <input type="text" id="userSearch" placeholder="Search users by username, name, role, or department..." style="width: 90%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 11px;">
      </div>
      <div class="users-table-container">
        <table class="users-table">
          <thead>
            <tr>
              <th>Username</th>
              <th>Full Name</th>
              <th>Role</th>
              <th>Department</th>
              <th>Created</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($users as $user): ?>
              <tr>
                <td><?php echo escapeHtml($user['username']); ?></td>
                <td><?php echo escapeHtml($user['full_name']); ?></td>
                <td><?php echo escapeHtml($user['role']); ?></td>
                <td><?php echo $user['department_name'] ? escapeHtml($user['department_name']) : 'N/A'; ?></td>
                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                <td>
                  <?php if ($user['id'] !== $_SESSION['user_id']): ?>
                    <button class="delete-user-btn" data-user-id="<?php echo $user['id']; ?>" data-username="<?php echo escapeHtml($user['username']); ?>" style="background: #dc3545; color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">Delete</button>
                  <?php else: ?>
                    <span style="color: #6c757d; font-size: 12px;">Current User</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <!-- Users Pagination -->
      <?php if ($totalUsersPages > 1): ?>
        <div class="pagination" style="margin-top: 15px; text-align: center;">
          <?php if ($usersPage > 1): ?>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=1" class="pagination-link">First</a>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $usersPage - 1; ?>" class="pagination-link">Previous</a>
          <?php endif; ?>

          <?php
          $startPage = max(1, $usersPage - 2);
          $endPage = min($totalUsersPages, $usersPage + 2);
          for ($i = $startPage; $i <= $endPage; $i++): ?>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $i; ?>" class="pagination-link <?php echo $i === $usersPage ? 'active' : ''; ?>"><?php echo $i; ?></a>
          <?php endfor; ?>

          <?php if ($usersPage < $totalUsersPages): ?>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $usersPage + 1; ?>" class="pagination-link">Next</a>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $totalUsersPages; ?>" class="pagination-link">Last</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Employee Performance Section -->
    <div class="employee-performance-section">
      <h3>Employee Performance for <?php echo date('F Y', mktime(0, 0, 0, $currentMonth, 1, $currentYear)); ?></h3>
      <div class="search-container" style="margin-bottom: 15px;">
        <input type="text" id="employeeSearch" placeholder="Search employees by name or department..." style="width: 90%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 11px;">
      </div>
      <div class="performance-table-container">
        <?php
        $empPage = isset($_GET['emp_page']) ? (int)$_GET['emp_page'] : 1;
        $empPerPage = 15;
        $totalEmployees = getTotalEmployees();
        $totalEmpPages = ceil($totalEmployees / $empPerPage);
        $allEmployees = getEmployeesPaginated($empPage, $empPerPage);
        ?>
        <table class="performance-table">
          <thead>
            <tr>
              <th>Employee</th>
              <th>Department</th>
              <th>Days Attended</th>
              <th>Productive Hours</th>
              <th>Unproductive Hours</th>
              <th>Remarks</th>
              <th>Raw Times</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($allEmployees as $employee):
              $attendance = getAttendance($employee['id'], $currentYear, $currentMonth);
              $daysAttended = 0;
              $totalProductive = 0;
              $totalUnproductive = 0;

              foreach ($attendance as $date => $data) {
                if (!empty($data['present'])) {
                  $daysAttended++;
                  $totalProductive += $data['productive_hours'] ?? 0;
                  $totalUnproductive += $data['unproductive_hours'] ?? 0;
                }
              }

              // Generate remarks based on performance
              $remarks = 'Good';
              if ($totalProductive < 160) { // Less than 20 days * 8 hours
                $remarks = 'Needs Improvement';
              } elseif ($totalProductive >= 200) { // More than 25 days * 8 hours
                $remarks = 'Excellent';
              }
            ?>
              <tr>
                <td style="text-align:left;padding-left:8px">
                  <span><?php echo escapeHtml($employee['name']); ?></span>
                </td>
                <td><?php echo escapeHtml($employee['department_name']); ?></td>
                <td><?php echo $daysAttended; ?></td>
                <td><?php echo number_format($totalProductive, 1); ?>h</td>
                <td><?php echo number_format($totalUnproductive, 1); ?>h</td>
                <td><?php echo $remarks; ?></td>
                <td>
                  <button class="raw-times-btn" data-employee-id="<?php echo $employee['id']; ?>" data-employee-name="<?php echo escapeHtml($employee['name']); ?>" style="background: #007bff; color: #fff; border: none; padding: 6px 12px; border-radius: 4px; cursor: pointer; font-size: 12px;">View</button>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <!-- Employee Performance Pagination -->
      <?php if ($totalEmpPages > 1): ?>
        <div class="pagination" style="margin-top: 15px; text-align: center;">
          <?php if ($empPage > 1): ?>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $usersPage; ?>&emp_page=1" class="pagination-link">First</a>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $usersPage; ?>&emp_page=<?php echo $empPage - 1; ?>" class="pagination-link">Previous</a>
          <?php endif; ?>

          <?php
          $startPage = max(1, $empPage - 2);
          $endPage = min($totalEmpPages, $empPage + 2);
          for ($i = $startPage; $i <= $endPage; $i++): ?>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $usersPage; ?>&emp_page=<?php echo $i; ?>" class="pagination-link <?php echo $i === $empPage ? 'active' : ''; ?>"><?php echo $i; ?></a>
          <?php endfor; ?>

          <?php if ($empPage < $totalEmpPages): ?>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $usersPage; ?>&emp_page=<?php echo $empPage + 1; ?>" class="pagination-link">Next</a>
            <a href="?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&users_page=<?php echo $totalEmpPages; ?>" class="pagination-link">Last</a>
          <?php endif; ?>
        </div>
      <?php endif; ?>
    </div>

    <!-- Time-Off Request Section -->
    <div class="time-off-section">
      <h3>Request Time Off</h3>
      <form id="timeOffForm">
        <label for="employeeSelect">Select Employee:</label>
        <select id="employeeSelect" name="employee_id" required>
          <option value="">Select Employee</option>
          <?php
          $employees = getEmployees();
          foreach ($employees as $employee) {
            echo '<option value="' . $employee['id'] . '">' . escapeHtml($employee['name']) . ' (' . escapeHtml($employee['department_name']) . ')</option>';
          }
          ?>
        </select>

        <label for="timeOffType">Type of Leave:</label>
        <select id="timeOffType" name="type" required>
          <option value="">Select Type</option>
          <option value="vacation">Vacation</option>
          <option value="sick">Sick Leave</option>
          <option value="personal">Personal Leave</option>
          <option value="other">Other</option>
        </select>

        <label for="startDate">Start Date:</label>
        <input type="date" id="startDate" name="start_date" required>

        <label for="endDate">End Date:</label>
        <input type="date" id="endDate" name="end_date" required>

        <label for="reason">Reason (Optional):</label>
        <textarea id="reason" name="reason" rows="3" placeholder="Please provide a reason for your time-off request..."></textarea>

        <button type="submit">Submit Request</button>
      </form>
    </div>

    <!-- Leave Balances Section -->
    <div class="leave-balances-section">
      <h3>Your Leave Balances</h3>
      <?php
      $leaveBalances = getLeaveBalances($_SESSION['user_id']);
      ?>
      <div class="balances">
        <div class="balance-item">
          <span class="balance-label">Vacation Days:</span>
          <span class="balance-value"><?php echo $leaveBalances['vacation'] ?? 0; ?></span>
        </div>
        <div class="balance-item">
          <span class="balance-label">Sick Days:</span>
          <span class="balance-value"><?php echo $leaveBalances['sick'] ?? 0; ?></span>
        </div>
        <div class="balance-item">
          <span class="balance-label">Personal Days:</span>
          <span class="balance-value"><?php echo $leaveBalances['personal'] ?? 0; ?></span>
        </div>
      </div>
    </div>

    <!-- Time-Off Requests Management Section -->
    <div class="time-off-management-section">
      <h3>Time-Off Requests Management</h3>
      <?php
      $pendingRequests = getTimeOffRequests(null, 'pending');
      if (empty($pendingRequests)) {
        echo '<p>No pending time-off requests.</p>';
      } else {
        echo '<table class="time-off-table">';
        echo '<thead><tr><th>Employee</th><th>Type</th><th>Start Date</th><th>End Date</th><th>Reason</th><th>Actions</th></tr></thead><tbody>';
        foreach ($pendingRequests as $request) {
          echo '<tr>';
          echo '<td>' . escapeHtml($request['employee_name']) . '</td>';
          echo '<td>' . escapeHtml($request['type']) . '</td>';
          echo '<td>' . escapeHtml($request['start_date']) . '</td>';
          echo '<td>' . escapeHtml($request['end_date']) . '</td>';
          echo '<td>' . escapeHtml($request['reason'] ?? '') . '</td>';
          echo '<td>';
          echo '<button class="approve-btn" data-request-id="' . $request['id'] . '">Approve</button>';
          echo '<button class="reject-btn" data-request-id="' . $request['id'] . '">Reject</button>';
          echo '</td>';
          echo '</tr>';
        }
        echo '</tbody></table>';
      }
      ?>
    </div>

    <!-- Department PDF Cards -->
    <div class="section">
      <h2>Department Reports</h2>
      <div class="summary-grid">
        <?php foreach ($departments as $dept): ?>
          <div class="department-card">
            <div class="department-name"><?php echo escapeHtml($dept['name']); ?></div>
            <p>Generate monthly attendance report for this department.</p>
            <a href="generate_pdf.php?year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>&type=department&department_id=<?php echo $dept['id']; ?>" class="pdf-link" target="_blank">Generate PDF Report</a>
          </div>
        <?php endforeach; ?>
      </div>
    </div>

    <div id="summary-grid" class="summary-grid">
      <!-- Department summaries will be loaded here via AJAX -->
    </div>

    <div id="overall-summary" class="overall-summary">
      <!-- Overall summary will be loaded here via AJAX -->
    </div>
  </div>

  <footer>
    <p>© 2025 <?php echo escapeHtml($companyName); ?> | Attendance Dashboard</p>
  </footer>

  <!-- Raw times modal -->
  <div id="rawTimesModal" role="dialog" aria-hidden="true">
    <div class="panel">
      <header>
        <div id="rawTimesTitle"><strong>Raw Times</strong></div>
        <div>
          <button class="download-pdf-btn" id="downloadPdfBtn">Download PDF</button>
          <button class="close" id="rawTimesClose">Close</button>
        </div>
      </header>
      <div class="body" id="rawTimesBody"></div>
    </div>
  </div>

  <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Load Month button
      document.getElementById('loadMonth').addEventListener('click', () => {
        const monthValue = document.getElementById('month').value;
        const [year, month] = monthValue.split('-').map(n => parseInt(n, 10));
        window.location.href = `dashboard.php?year=${year}&month=${month}`;
      });

      // Live search functionality for employees
      document.getElementById('employeeSearch').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('.performance-table tbody tr');

        rows.forEach(row => {
          const employeeName = row.cells[0].textContent.toLowerCase();
          const departmentName = row.cells[1].textContent.toLowerCase();
          const isVisible = employeeName.includes(searchTerm) || departmentName.includes(searchTerm);
          row.style.display = isVisible ? '' : 'none';
        });
      });

      // Live search functionality for users
      document.getElementById('userSearch').addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        const rows = document.querySelectorAll('.users-table tbody tr');

        rows.forEach(row => {
          const username = row.cells[0].textContent.toLowerCase();
          const fullName = row.cells[1].textContent.toLowerCase();
          const role = row.cells[2].textContent.toLowerCase();
          const department = row.cells[3].textContent.toLowerCase();
          const isVisible = username.includes(searchTerm) || fullName.includes(searchTerm) ||
                           role.includes(searchTerm) || department.includes(searchTerm);
          row.style.display = isVisible ? '' : 'none';
        });
      });

      // Attach event listeners for raw times buttons
      const buttons = document.querySelectorAll('.raw-times-btn');
      buttons.forEach(btn => {
        btn.addEventListener('click', function() {
          const employeeId = this.getAttribute('data-employee-id');
          const employeeName = this.getAttribute('data-employee-name');
          if (!employeeId || !employeeName) {
            return;
          }
          showRawTimes(employeeId, employeeName);
        });
      });

      // Delete user functionality
      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('delete-user-btn')) {
          const userId = e.target.getAttribute('data-user-id');
          const username = e.target.getAttribute('data-username');

          if (confirm(`Are you sure you want to delete the user "${username}"? This action cannot be undone.`)) {
            fetch('dashboard.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
              },
              body: `action=delete_user&user_id=${userId}`
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                alert(data.message);
                location.reload(); // Reload the page to update the user list
              } else {
                alert('Error: ' + data.error);
              }
            })
            .catch(error => {
              alert('An error occurred while deleting the user.');
              console.error('Error:', error);
            });
          }
        }
      });

      // Time-off form submission
      document.getElementById('timeOffForm').addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = new FormData(this);
        formData.append('action', 'submit_time_off');

        fetch('dashboard.php', {
          method: 'POST',
          body: formData
        })
        .then(response => response.json())
        .then(data => {
          if (data.success) {
            alert('Time-off request submitted successfully!');
            this.reset(); // Clear the form
            location.reload(); // Reload to update leave balances
          } else {
            alert('Error: ' + (data.error || 'Failed to submit request'));
          }
        })
        .catch(error => {
          alert('An error occurred while submitting the request.');
          console.error('Error:', error);
        });
      });

      // Approve/Reject time-off requests
      document.addEventListener('click', function(e) {
        if (e.target.classList.contains('approve-btn') || e.target.classList.contains('reject-btn')) {
          const requestId = e.target.getAttribute('data-request-id');
          const action = e.target.classList.contains('approve-btn') ? 'approve_request' : 'reject_request';
          const actionText = action === 'approve_request' ? 'approve' : 'reject';

          let reason = null;
          if (action === 'reject_request') {
            reason = prompt('Please provide a reason for rejection (optional):');
            if (reason === null) return; // User cancelled
          }

          if (confirm(`Are you sure you want to ${actionText} this time-off request?`)) {
            fetch('dashboard.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
              },
              body: `action=${action}&request_id=${requestId}${reason ? '&reason=' + encodeURIComponent(reason) : ''}`
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                alert(`Request ${actionText}d successfully!`);
                location.reload(); // Reload to update the list
              } else {
                alert('Error: ' + (data.message || `Failed to ${actionText} request`));
              }
            })
            .catch(error => {
              alert(`An error occurred while ${actionText}ing the request.`);
              console.error('Error:', error);
            });
          }
        }
      });

      // Load summaries on page load
      const urlParams = new URLSearchParams(window.location.search);
      const year = urlParams.get('year') || <?php echo $currentYear; ?>;
      const month = urlParams.get('month') || <?php echo $currentMonth; ?>;
      loadSummaries(year, month);
    });

    function showRawTimes(employeeId, employeeName) {
      console.log('showRawTimes called with:', employeeId, employeeName);
      const modal = document.getElementById('rawTimesModal');
      const title = document.getElementById('rawTimesTitle');
      const body = document.getElementById('rawTimesBody');
      const closeBtn = document.getElementById('rawTimesClose');

      console.log('Modal element:', modal);
      if (!modal) {
        console.error('Modal not found!');
        return;
      }

      const monthInput = document.getElementById('month');
      const monthValue = monthInput.value;
      const [year, month] = monthValue.split('-').map(Number);

      title.innerHTML = `<strong>Raw Times for ${employeeName} - ${monthValue}</strong>`;
      body.innerHTML = '<p>Loading...</p>';
      modal.style.display = 'flex';
      console.log('Modal display set to flex');

      // Set up download PDF button
      const downloadBtn = document.getElementById('downloadPdfBtn');
      downloadBtn.onclick = function() {
        const url = `generate_pdf.php?type=raw_times&employee_id=${employeeId}&year=${year}&month=${month}`;
        window.open(url, '_blank');
      };

      // Fetch raw times data
      fetch('dashboard.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=get_raw_times&employee_id=${employeeId}&year=${year}&month=${month}`
      })
      .then(response => response.json())
      .then(data => {
        if (data.success) {
          const year = data.year;
          const month = data.month;
          const daysInMonth = new Date(year, month, 0).getDate();

          let html = '<table style="width:100%; border-collapse:collapse;">';
          html += '<thead><tr><th style="border:1px solid #ddd; padding:8px;">Date</th><th style="border:1px solid #ddd; padding:8px;">Check In</th><th style="border:1px solid #ddd; padding:8px;">Check Out</th><th style="border:1px solid #ddd; padding:8px;">Productive Hours</th><th style="border:1px solid #ddd; padding:8px;">Unproductive Hours</th><th style="border:1px solid #ddd; padding:8px;">Remark</th></tr></thead><tbody>';

          for (let day = 1; day <= daysInMonth; day++) {
            const date = `${year}-${String(month).padStart(2,'0')}-${String(day).padStart(2,'0')}`;
            const dayOfWeek = new Date(date).getDay();
            if (dayOfWeek === 0) continue; // Skip Sundays (off-days)

            const record = data.attendance[date] || {};
            const checkIn = record.check_in || '-';
            const checkOut = record.check_out || '-';
            const productiveHours = record.productive_hours ? parseFloat(record.productive_hours).toFixed(1) + 'h' : '-';
            const unproductiveHours = record.unproductive_hours ? parseFloat(record.unproductive_hours).toFixed(1) + 'h' : '-';
            const remark = record.remark || (checkIn === '-' ? 'Absent' : '-');
            html += `<tr><td style="border:1px solid #ddd; padding:8px;">${date}</td><td style="border:1px solid #ddd; padding:8px;">${checkIn}</td><td style="border:1px solid #ddd; padding:8px;">${checkOut}</td><td style="border:1px solid #ddd; padding:8px;">${productiveHours}</td><td style="border:1px solid #ddd; padding:8px;">${unproductiveHours}</td><td style="border:1px solid #ddd; padding:8px;">${remark}</td></tr>`;
          }

          html += '</tbody></table>';
          body.innerHTML = html;
        } else {
          body.innerHTML = '<p>Error loading data.</p>';
        }
      })
      .catch(error => {
        body.innerHTML = '<p>Error loading data.</p>';
        console.error('Error:', error);
      });

      closeBtn.onclick = () => {
        modal.style.display = 'none';
      };

      modal.onclick = (e) => {
        if (e.target === modal) {
          modal.style.display = 'none';
        }
      };
    }

    function loadSummaries(year, month) {
      fetch('dashboard.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `action=get_summaries&year=${year}&month=${month}`
      })
      .then(response => response.json())
      .then(data => {
        renderSummaries(data.summaryData, data.overall, year, month);
      })
      .catch(error => {
        console.error('Error loading summaries:', error);
      });
    }

    function renderSummaries(summaryData, overall, year, month) {
      const grid = document.getElementById('summary-grid');
      const overallDiv = document.getElementById('overall-summary');
      grid.innerHTML = '';
      overallDiv.innerHTML = '';

      // Render department cards
      for (const [deptName, data] of Object.entries(summaryData)) {
        const card = document.createElement('div');
        card.className = 'department-card';
        card.innerHTML = `
          <div class="department-name">${deptName}</div>
          <div class="metric">
            <span class="metric-label">Total Possible Days:</span>
            <span class="metric-value">${data.totalPossible}</span>
          </div>
          <div class="metric">
            <span class="metric-label">Days Present:</span>
            <span class="metric-value">${data.totalPresent}</span>
          </div>
          <div class="metric">
            <span class="metric-label">Days Absent:</span>
            <span class="metric-value">${data.totalAbsences}</span>
          </div>
          <div class="absenteeism-bar">
            <div class="bar-container">
              <div class="bar-fill" style="width: ${data.percentAbsent}%"></div>
              <div class="bar-text">${data.percentAbsent.toFixed(1)}%</div>
            </div>
          </div>
          <div class="absentees-list"></div>
        `;
        card.onclick = function() {
          const list = card.querySelector('.absentees-list');
          if (list.style.display === 'none' || list.style.display === '') {
            fetch('dashboard.php', {
              method: 'POST',
              headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
              },
              body: `action=get_absentees&department_id=${data.id}&year=${year}&month=${month}`
            })
            .then(response => response.json())
            .then(data => {
              if (data.success) {
                let html = '<h4>Absentees</h4><table><thead><tr><th>Employee</th><th>Absent Days</th></tr></thead><tbody>';
                data.absentees.forEach(abs => {
                  html += `<tr><td>${abs.employee_name}</td><td>${abs.absent_days}</td></tr>`;
                });
                html += '</tbody></table>';
                list.innerHTML = html;
                list.style.display = 'block';
              } else {
                list.innerHTML = '<h4>Absentees</h4><p>No absentees found.</p>';
                list.style.display = 'block';
              }
            })
            .catch(error => {
              list.innerHTML = '<h4>Absentees</h4><p>Error loading data.</p>';
              list.style.display = 'block';
              console.error('Error:', error);
            });
          } else {
            list.style.display = 'none';
          }
        };
        grid.appendChild(card);
      }

      // Render overall summary
      overallDiv.innerHTML = `
        <div class="overall-title">${overall.title} - Company-Wide Summary</div>
        <div class="metric">
          <span class="metric-label">Total Possible Days:</span>
          <span class="metric-value">${overall.totalPossible}</span>
        </div>
        <div class="metric">
          <span class="metric-label">Total Days Present:</span>
          <span class="metric-value">${overall.totalPresent}</span>
        </div>
        <div class="metric">
          <span class="metric-label">Total Days Absent:</span>
          <span class="metric-value">${overall.totalAbsences}</span>
        </div>
        <div class="metric">
          <span class="metric-label">Overall Absenteeism Rate:</span>
          <span class="metric-value">${overall.overallPercent.toFixed(1)}%</span>
        </div>
        <div class="metric">
          <span class="metric-label">Avg Productive Hours:</span>
          <span class="metric-value">${overall.companyAvgProductive.toFixed(1)}h</span>
        </div>
        <a href="generate_pdf.php?year=${year}&month=${month}" class="pdf-link">Download Company PDF</a>
      `;
    }
  </script>
</body>
</html>
