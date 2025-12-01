<?php
session_start();
require_once 'functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Get department from GET parameters
$department_id = $_GET['department_id'] ?? null;

// Get current month/year or use defaults
$currentYear = isset($_GET['year']) ? (int)$_GET['year'] : date('Y');
$currentMonth = isset($_GET['month']) ? (int)$_GET['month'] : date('n');

// Default to selected month
$start_date = date('Y-m-01', mktime(0, 0, 0, $currentMonth, 1, $currentYear));
$end_date = date('Y-m-t', mktime(0, 0, 0, $currentMonth, 1, $currentYear));

// Get departments
$departments = $pdo->query("SELECT id, name FROM departments ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);

// If a department is selected, get absent employees in the date range
$weekly_absences = [];
$monthly_absences = [];
$daily_absences = [];
if ($department_id) {
    // Weekly absences per employee
    $weekly_stmt = $pdo->prepare("
        SELECT
            e.name as employee_name,
            YEARWEEK(a.date, 1) as week,
            COUNT(DISTINCT a.date) as days_absent
        FROM employees e
        LEFT JOIN attendance a ON e.id = a.employee_id AND a.date BETWEEN ? AND ?
        WHERE e.department_id = ? AND (a.id IS NULL OR (a.present = 0 AND (a.remark IS NULL OR a.remark != 'Permission')))
        GROUP BY e.id, e.name, YEARWEEK(a.date, 1)
        HAVING days_absent > 0
        ORDER BY e.name, week
    ");
    $weekly_stmt->execute([$start_date, $end_date, $department_id]);
    $weekly_absences = $weekly_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly absences per employee
    $monthly_stmt = $pdo->prepare("
        SELECT
            e.name as employee_name,
            DATE_FORMAT(a.date, '%Y-%m') as month,
            COUNT(DISTINCT a.date) as days_absent
        FROM employees e
        LEFT JOIN attendance a ON e.id = a.employee_id AND a.date BETWEEN ? AND ?
        WHERE e.department_id = ? AND (a.id IS NULL OR (a.present = 0 AND (a.remark IS NULL OR a.remark != 'Permission')))
        GROUP BY e.id, e.name, DATE_FORMAT(a.date, '%Y-%m')
        HAVING days_absent > 0
        ORDER BY e.name, month
    ");
    $monthly_stmt->execute([$start_date, $end_date, $department_id]);
    $monthly_absences = $monthly_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Monthly totals for chart
    $monthly_totals_stmt = $pdo->prepare("
        SELECT
            DATE_FORMAT(a.date, '%Y-%m') as month,
            COUNT(DISTINCT a.date) as total_absences
        FROM attendance a
        JOIN employees e ON a.employee_id = e.id
        WHERE e.department_id = ? AND a.date BETWEEN ? AND ?
            AND (a.present = 0 AND (a.remark IS NULL OR a.remark != 'Permission'))
        GROUP BY DATE_FORMAT(a.date, '%Y-%m')
        ORDER BY month
    ");
    $monthly_totals_stmt->execute([$department_id, $start_date, $end_date]);
    $monthly_totals = $monthly_totals_stmt->fetchAll(PDO::FETCH_ASSOC);

    // Daily absences per employee (detailed absence records with raw times)
    $daily_stmt = $pdo->prepare("
        SELECT
            e.name as employee_name,
            a.date,
            a.check_in,
            a.check_out,
            a.remark
        FROM employees e
        LEFT JOIN attendance a ON e.id = a.employee_id AND a.date BETWEEN ? AND ?
        WHERE e.department_id = ? AND (a.id IS NULL OR (a.present = 0 AND (a.remark IS NULL OR a.remark != 'Permission')))
        ORDER BY e.name, a.date
    ");
    $daily_stmt->execute([$start_date, $end_date, $department_id]);
    $daily_absences = $daily_stmt->fetchAll(PDO::FETCH_ASSOC);
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Absence Report - Attendance Tracker</title>
    <link rel="stylesheet" href="assets/attan.css">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>Employee Absence Report</h1>
            <nav>
                <a href="index.php">Attendance</a>
                <?php if ($_SESSION['role'] === 'admin'): ?>
                    <a href="dashboard.php">Dashboard</a>
                    <a href="shift_management.php">Shift Management</a>
                    <a href="reports.php">Reports</a>
                    <a href="absence_report.php">Absence Report</a>
                <?php endif; ?>
                <a href="logout.php">Logout</a>
            </nav>
        </header>

        <div class="reports">
            <!-- Department Selection -->
            <div class="section">
                <h2>Choose Department</h2>
                <div class="department-buttons">
                    <?php foreach ($departments as $dept): ?>
                        <a href="?department_id=<?php echo $dept['id']; ?>&year=<?php echo $currentYear; ?>&month=<?php echo $currentMonth; ?>" class="btn department-btn <?php echo ($department_id == $dept['id']) ? 'active' : ''; ?>">
                            <?php echo htmlspecialchars($dept['name']); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Month Selection -->
            <div class="section">
                <h2>Select Month</h2>
                <div class="month-selector">
                    <label for="month">Select Month:</label>
                    <input type="month" id="month" value="<?php echo sprintf('%04d-%02d', $currentYear, $currentMonth); ?>" required>
                    <button id="loadMonth">Load</button>
                </div>
            </div>

            <!-- Absence Report -->
            <?php if ($department_id): ?>
                <?php
                $selected_dept = array_filter($departments, fn($d) => $d['id'] == $department_id)[0] ?? null;
                ?>
                <div class="section">
                    <h2><?php echo htmlspecialchars($selected_dept['name'] ?? 'Unknown'); ?> Department Absence Report</h2>
                    <p>Report for: <?php echo date('M j, Y', strtotime($start_date)); ?> to <?php echo date('M j, Y', strtotime($end_date)); ?></p>
                    <p>Total absences: <?php echo count($daily_absences); ?></p>

                    <!-- Summary -->
                    <div class="summary">
                        <div class="summary-item">
                            <strong>Weeks with absences:</strong> <?php echo count($weekly_absences); ?>
                        </div>
                        <div class="summary-item">
                            <strong>Months tracked:</strong> <?php echo count($monthly_absences); ?>
                        </div>
                        <div class="summary-item">
                            <strong>Absence cases:</strong> <?php echo count($daily_absences); ?>
                        </div>
                    </div>

                    <!-- Weekly Absences -->
                    <h3>Weekly Absences</h3>
                    <?php if (empty($weekly_absences)): ?>
                        <p>No absences this period.</p>
                    <?php else: ?>
                        <table class="absence-table">
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Week</th>
                                    <th>Days Absent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($weekly_absences as $absence): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($absence['employee_name']); ?></td>
                                        <td><?php echo htmlspecialchars($absence['week']); ?></td>
                                        <td><?php echo htmlspecialchars($absence['days_absent']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <!-- Monthly Absences -->
                    <h3>Monthly Absences</h3>
                    <?php if (empty($monthly_absences)): ?>
                        <p>No absences this period.</p>
                    <?php else: ?>
                        <table class="absence-table">
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Month</th>
                                    <th>Days Absent</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($monthly_absences as $absence): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($absence['employee_name']); ?></td>
                                        <td><?php echo date('F Y', strtotime($absence['month'] . '-01')); ?></td>
                                        <td><?php echo htmlspecialchars($absence['days_absent']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <!-- Daily Absences -->
                    <h3>Employee Absences</h3>
                    <?php if (empty($daily_absences)): ?>
                        <p>No absences this period.</p>
                    <?php else: ?>
                        <table class="absence-table">
                            <thead>
                                <tr>
                                    <th>Employee Name</th>
                                    <th>Date</th>
                                    <th>Check In</th>
                                    <th>Check Out</th>
                                    <th>Remark</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($daily_absences as $absence): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($absence['employee_name']); ?></td>
                                        <td><?php echo htmlspecialchars($absence['date']); ?></td>
                                        <td><?php echo htmlspecialchars($absence['check_in'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($absence['check_out'] ?? 'N/A'); ?></td>
                                        <td><?php echo htmlspecialchars($absence['remark'] ?? 'N/A'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>

                    <!-- Chart -->
                    <?php if (!empty($monthly_totals)): ?>
                        <h3>Monthly Absence Trends</h3>
                        <canvas id="absenceChart" width="400" height="200"></canvas>
                    <?php endif; ?>

                    <!-- Download Buttons -->
                    <div class="actions">
                        <button id="generatePdf" class="btn pdf-btn">Download PDF</button>
                        <button id="exportCsv" class="btn csv-btn">Download CSV</button>
                    </div>
                </div>
            <?php else: ?>
                <div class="section">
                    <h2>Pick a department above to see the absence report.</h2>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.getElementById('loadMonth').addEventListener('click', () => {
            const monthValue = document.getElementById('month').value;
            const [year, month] = monthValue.split('-').map(n => parseInt(n, 10));
            const departmentId = <?php echo json_encode($department_id); ?>;
            window.location.href = `?department_id=${departmentId}&year=${year}&month=${month}`;
        });

        // Automatically load report when month is changed
        document.getElementById('month').addEventListener('change', () => {
            const monthValue = document.getElementById('month').value;
            const [year, month] = monthValue.split('-').map(n => parseInt(n, 10));
            const departmentId = <?php echo json_encode($department_id); ?>;
            if (departmentId) {
                window.location.href = `?department_id=${departmentId}&year=${year}&month=${month}`;
            }
        });

        // Chart initialization
        <?php if (!empty($monthly_totals)): ?>
        const ctx = document.getElementById('absenceChart').getContext('2d');
        const chartData = {
            labels: [
                <?php foreach ($monthly_totals as $month): ?>
                    '<?php echo date('M Y', strtotime($month['month'] . '-01')); ?>',
                <?php endforeach; ?>
            ],
            datasets: [{
                label: 'Monthly Absences',
                data: [
                    <?php foreach ($monthly_totals as $month): ?>
                        <?php echo $month['total_absences']; ?>,
                    <?php endforeach; ?>
                ],
                backgroundColor: 'rgba(255, 99, 132, 0.2)',
                borderColor: 'rgba(255, 99, 132, 1)',
                borderWidth: 2,
                fill: true,
                tension: 0.4
            }]
        };

        new Chart(ctx, {
            type: 'line',
            data: chartData,
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'Monthly Absence Trends'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                }
            }
        });
        <?php endif; ?>

        // PDF Generation
        document.getElementById('generatePdf').addEventListener('click', function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();

            // Title
            doc.setFontSize(18);
            doc.text('Employee Absence Report', 20, 20);

            // Department and Date Range
            doc.setFontSize(12);
            doc.text('Department: <?php echo htmlspecialchars($selected_dept['name'] ?? 'Unknown'); ?>', 20, 35);
            doc.text('Period: <?php echo date('M j, Y', strtotime($start_date)); ?> - <?php echo date('M j, Y', strtotime($end_date)); ?>', 20, 45);

            let yPosition = 60;

            // Weekly Absences
            doc.setFontSize(14);
            doc.text('Weekly Absences', 20, yPosition);
            yPosition += 10;

            const weeklyData = [
                ['Employee Name', 'Week', 'Days Absent'],
                <?php foreach ($weekly_absences as $week): ?>
                    ['<?php echo addslashes($week['employee_name']); ?>', '<?php echo addslashes($week['week']); ?>', '<?php echo addslashes($week['days_absent']); ?>'],
                <?php endforeach; ?>
            ];

            doc.autoTable({
                startY: yPosition,
                head: [weeklyData[0]],
                body: weeklyData.slice(1),
                theme: 'grid',
                styles: { fontSize: 8 },
                headStyles: { fillColor: [41, 128, 185] },
            });

            yPosition = doc.lastAutoTable.finalY + 20;

            // Monthly Absences
            doc.setFontSize(14);
            doc.text('Monthly Absences', 20, yPosition);
            yPosition += 10;

            const monthlyData = [
                ['Employee Name', 'Month', 'Days Absent'],
                <?php foreach ($monthly_absences as $month): ?>
                    ['<?php echo addslashes($month['employee_name']); ?>', '<?php echo addslashes(date('F Y', strtotime($month['month'] . '-01'))); ?>', '<?php echo addslashes($month['days_absent']); ?>'],
                <?php endforeach; ?>
            ];

            doc.autoTable({
                startY: yPosition,
                head: [monthlyData[0]],
                body: monthlyData.slice(1),
                theme: 'grid',
                styles: { fontSize: 8 },
                headStyles: { fillColor: [41, 128, 185] },
            });

            yPosition = doc.lastAutoTable.finalY + 20;

            // Daily Absences
            doc.setFontSize(14);
            doc.text('Employee Absences', 20, yPosition);
            yPosition += 10;

            const dailyData = [
                ['Employee Name', 'Date', 'Check In', 'Check Out', 'Remark'],
                <?php foreach ($daily_absences as $absence): ?>
                    ['<?php echo addslashes($absence['employee_name']); ?>', '<?php echo addslashes($absence['date']); ?>', '<?php echo addslashes($absence['check_in'] ?? 'N/A'); ?>', '<?php echo addslashes($absence['check_out'] ?? 'N/A'); ?>', '<?php echo addslashes($absence['remark'] ?? 'N/A'); ?>'],
                <?php endforeach; ?>
            ];

            doc.autoTable({
                startY: yPosition,
                head: [dailyData[0]],
                body: dailyData.slice(1),
                theme: 'grid',
                styles: { fontSize: 8 },
                headStyles: { fillColor: [41, 128, 185] },
            });

            // Save the PDF
            doc.save('absence_report_<?php echo htmlspecialchars($selected_dept['name'] ?? 'unknown'); ?>_<?php echo date('Y-m-d', strtotime($start_date)); ?>_to_<?php echo date('Y-m-d', strtotime($end_date)); ?>.pdf');
        });

        // CSV Export
        document.getElementById('exportCsv').addEventListener('click', function() {
            let csvContent = 'data:text/csv;charset=utf-8,';

            // Add headers
            csvContent += 'Employee Name,Date,Check In,Check Out,Remark\n';

            // Add data
            <?php foreach ($daily_absences as $absence): ?>
                csvContent += '<?php echo addslashes($absence['employee_name']); ?>,<?php echo addslashes($absence['date']); ?>,<?php echo addslashes($absence['check_in'] ?? 'N/A'); ?>,<?php echo addslashes($absence['check_out'] ?? 'N/A'); ?>,<?php echo addslashes($absence['remark'] ?? 'N/A'); ?>\n';
            <?php endforeach; ?>

            // Create download link
            const encodedUri = encodeURI(csvContent);
            const link = document.createElement('a');
            link.setAttribute('href', encodedUri);
            link.setAttribute('download', 'absence_report_<?php echo htmlspecialchars($selected_dept['name'] ?? 'unknown'); ?>.csv');
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        });
    </script>
</body>
</html>

    <style>
        .department-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 20px;
        }

        .department-btn {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s;
        }

        .department-btn:hover {
            background-color: #0056b3;
        }

        .department-btn.active {
            background-color: #28a745;
        }

        .department-btn.active:hover {
            background-color: #218838;
        }

        .month-selector {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 20px;
        }

        .month-selector label {
            font-weight: 500;
            color: #333;
        }

        .month-selector input[type="month"] {
            padding: 8px 12px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }

        .month-selector button {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .month-selector button:hover {
            background-color: #0056b3;
        }

        .absence-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
            background: #fff;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            overflow: hidden;
        }

        .absence-table th, .absence-table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #dee2e6;
        }

        .absence-table th {
            background: #f8f9fa;
            font-weight: 600;
            color: #333;
        }

        .absence-table tr:hover {
            background: #f8f9fa;
        }

        .btn {
            background-color: #007bff;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            background-color: #0056b3;
        }

        .pdf-section {
            margin-top: 20px;
        }

        .pdf-btn {
            background-color: #28a745;
        }

        .pdf-btn:hover {
            background-color: #218838;
        }
    </style>
</body>
</html>
