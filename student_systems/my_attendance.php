<?php
session_start();

if (!isset($_SESSION['teacher_logged_in']) || $_SESSION['teacher_logged_in'] !== true) {
    header("Location: login.php");
    exit();
}

include 'db.php';

$teacher_id = $_SESSION['teacher_id'];
$teacher_name = $_SESSION['teacher_name'];

// Fetch teacher's attendance history
$query = "SELECT * FROM teacher_attendance WHERE teacher_id = $teacher_id ORDER BY attendance_date DESC";
$result = pg_query($conn, $query);
$count = pg_num_rows($result);

// Calculate stats
$total_days_this_month = date('t');
$present_days_this_month = pg_fetch_assoc(pg_query($conn, "SELECT COUNT(*) FROM teacher_attendance WHERE teacher_id = $teacher_id AND EXTRACT(MONTH FROM attendance_date) = EXTRACT(MONTH FROM CURRENT_DATE)"))['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Attendance - Student Management System</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="app-layout">
        <?php include 'sidebar.php'; ?>

        <main class="main-content">
            <div class="page-header">
                <div>
                    <h1>📅 My Attendance History</h1>
                    <p>Track your presence and work days</p>
                </div>
                <div class="header-actions">
                    <span class="badge badge-success" style="padding: 10px 15px;">Present this Month: <?php echo $present_days_this_month; ?> Days</span>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h2>📋 Attendance Log</h2>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Clock-in Time</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($count > 0): ?>
                                <?php while ($row = pg_fetch_assoc($result)): ?>
                                    <tr>
                                        <td><strong><?php echo date('M d, Y', strtotime($row['attendance_date'])); ?></strong></td>
                                        <td><?php echo date('h:i A', strtotime($row['clock_in'])); ?></td>
                                        <td><span class="badge" style="background:#dcfce7; color:#166534;">Present</span></td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="3" style="text-align:center; padding: 20px;">No attendance records found. Mark your attendance on the dashboard!</td>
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
