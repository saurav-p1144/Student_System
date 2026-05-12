<?php
session_start();

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$month = isset($_GET['month']) ? $_GET['month'] : date('m');
$year = isset($_GET['year']) ? $_GET['year'] : date('Y');
$threshold = 75; // Attendance threshold percentage

// Get total working days in selected month/year (dates where at least one attendance was marked)
$days_query = "SELECT COUNT(DISTINCT attendance_date) as total_days 
               FROM attendance 
               WHERE EXTRACT(MONTH FROM attendance_date) = $month 
               AND EXTRACT(YEAR FROM attendance_date) = $year";
$days_res = pg_query($conn, $days_query);
$total_working_days = pg_fetch_assoc($days_res)['total_days'];

// Fetch attendance summary for all students
$report_query = "SELECT s.id, s.name, s.student_reg_id, s.course,
                 COUNT(CASE WHEN a.status = 'Present' THEN 1 END) as present_count,
                 COUNT(CASE WHEN a.status = 'Absent' THEN 1 END) as absent_count
                 FROM students s
                 LEFT JOIN attendance a ON s.id = a.student_id 
                 AND EXTRACT(MONTH FROM a.attendance_date) = $month 
                 AND EXTRACT(YEAR FROM a.attendance_date) = $year
                 GROUP BY s.id, s.name, s.student_reg_id, s.course
                 ORDER BY s.name ASC";
$report_result = pg_query($conn, $report_query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Attendance Report - Student Management System</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .warning-row { background-color: rgba(255, 71, 87, 0.1) !important; }
        .warning-text { color: var(--danger); font-weight: bold; }
        .success-text { color: var(--success); font-weight: bold; }
        .percentage-badge {
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 0.85em;
            font-weight: bold;
        }
        .bg-danger { background: var(--danger); color: white; }
        .bg-success { background: var(--success); color: white; }
        .bg-warning { background: var(--warning); color: white; }
    </style>
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📊 Attendance Report</h1>
                    <p>Monthly summary for <strong><?php echo date('F Y', strtotime("$year-$month-01")); ?></strong></p>
                </div>
                <div class="header-actions">
                    <form action="attendance_report.php" method="GET" style="display:flex; gap:10px;">
                        <select name="month" class="form-control" onchange="this.form.submit()" style="width:auto;">
                            <?php for($m=1; $m<=12; $m++): ?>
                                <option value="<?php echo sprintf('%02d', $m); ?>" <?php echo $month == $m ? 'selected' : ''; ?>>
                                    <?php echo date('F', mktime(0, 0, 0, $m, 1)); ?>
                                </option>
                            <?php endfor; ?>
                        </select>
                        <select name="year" class="form-control" onchange="this.form.submit()" style="width:auto;">
                            <?php for($y=date('Y'); $y>=date('Y')-5; $y--): ?>
                                <option value="<?php echo $y; ?>" <?php echo $year == $y ? 'selected' : ''; ?>><?php echo $y; ?></option>
                            <?php endfor; ?>
                        </select>
                    </form>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">📅</div>
                    <div class="stat-value"><?php echo $total_working_days; ?></div>
                    <div class="stat-label">Total Working Days</div>
                </div>
                <div class="stat-card">
                    <div class="stat-icon">⚠️</div>
                    <div class="stat-value"><?php echo $threshold; ?>%</div>
                    <div class="stat-label">Required Attendance</div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Student Attendance Summary</h2>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Reg ID</th>
                                <th>Student Name</th>
                                <th>Course</th>
                                <th>Present</th>
                                <th>Absent</th>
                                <th>Percentage</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (pg_num_rows($report_result) > 0): ?>
                                <?php while ($row = pg_fetch_assoc($report_result)): 
                                    $present = $row['present_count'];
                                    $percentage = ($total_working_days > 0) ? round(($present / $total_working_days) * 100, 2) : 0;
                                    $is_low = ($total_working_days > 0 && $percentage < $threshold);
                                ?>
                                    <tr class="<?php echo $is_low ? 'warning-row' : ''; ?>">
                                        <td><?php echo htmlspecialchars($row['student_reg_id']); ?></td>
                                        <td><strong><?php echo htmlspecialchars($row['name']); ?></strong></td>
                                        <td><span class="badge badge-primary"><?php echo htmlspecialchars($row['course']); ?></span></td>
                                        <td class="success-text"><?php echo $present; ?></td>
                                        <td class="warning-text"><?php echo $row['absent_count']; ?></td>
                                        <td>
                                            <span class="percentage-badge <?php echo ($percentage >= $threshold) ? 'bg-success' : ($percentage >= 50 ? 'bg-warning' : 'bg-danger'); ?>">
                                                <?php echo $percentage; ?>%
                                            </span>
                                        </td>
                                        <td>
                                            <?php if ($total_working_days == 0): ?>
                                                <span class="badge">No Data</span>
                                            <?php elseif ($is_low): ?>
                                                <span class="warning-text">⚠️ Shortage</span>
                                            <?php else: ?>
                                                <span class="success-text">✅ Satisfactory</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align:center;">No student records found.</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
<?php pg_close($conn); ?>
